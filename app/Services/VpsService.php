<?php

namespace App\Services;

use phpseclib3\Crypt\PublicKeyLoader;
use phpseclib3\Net\SSH2;

class VpsService
{
    protected ?SSH2 $ssh = null;

    public function connect(): SSH2
    {
        if ($this->ssh !== null) {
            return $this->ssh;
        }

        $host = config('vps.host');
        $port = config('vps.port');
        $username = config('vps.username');

        $ssh = new SSH2($host, $port);

        if ($keyPath = config('vps.key_path')) {
            $key = PublicKeyLoader::load(file_get_contents($keyPath), config('vps.key_password') ?: false);
            $ssh->login($username, $key);
        } else {
            $ssh->login($username, config('vps.password'));
        }

        $this->ssh = $ssh;

        return $ssh;
    }

    public function exec(string $command): string
    {
        $ssh = $this->connect();
        $output = $ssh->exec($command);
        if ($output === false) {
            throw new \RuntimeException("SSH command failed: $command");
        }

        return trim($output);
    }

    public function execLines(string $command): array
    {
        $output = $this->exec($command);

        return $output === '' ? [] : explode("\n", $output);
    }

    public function disconnect(): void
    {
        if ($this->ssh) {
            $this->ssh->disconnect();
            $this->ssh = null;
        }
    }

    // ─── System info ───────────────────────────────────────────

    public function diskUsage(): array
    {
        $output = $this->exec("df -BG / | tail -1 | awk '{print $2,$3,$4,$5}'");
        $parts = preg_split('/\s+/', $output);
        if (count($parts) < 4) {
            return ['total' => 0, 'used' => 0, 'free' => 0, 'percent' => '0%'];
        }

        return [
            'total' => (int) str_replace('G', '', $parts[0]),
            'used' => (int) str_replace('G', '', $parts[1]),
            'free' => (int) str_replace('G', '', $parts[2]),
            'percent' => $parts[3],
        ];
    }

    public function memoryUsage(): array
    {
        $output = $this->exec("free -m | awk '/Mem:/ {print $2,$3,$4}'");
        $parts = preg_split('/\s+/', $output);
        if (count($parts) < 3) {
            return ['total' => 0, 'used' => 0, 'free' => 0];
        }

        return [
            'total' => (int) $parts[0],
            'used' => (int) $parts[1],
            'free' => (int) $parts[2],
        ];
    }

    public function cpuUsage(): int
    {
        $output = $this->exec("top -bn1 | grep 'Cpu(s)' | awk '{print $2}' | cut -d'%' -f1");

        return (int) round((float) $output);
    }

    public function uptime(): string
    {
        return $this->exec("uptime -p | sed 's/up //'");
    }

    public function phpVersion(): string
    {
        $version = config('vps.php_version');
        try {
            $version = $this->exec("php -v | head -1 | awk '{print $2}'");
        } catch (\Exception) {
        }

        return $version;
    }

    public function mysqlVersion(): string
    {
        try {
            return $this->exec("mysql --version | awk '{print $5}' | tr -d ','");
        } catch (\Exception) {
            return 'N/A';
        }
    }

    // ─── File Manager ──────────────────────────────────────────

    public function listDirectory(?string $path = null): array
    {
        $path = $path ?? config('vps.user_home').'/public_html';
        $lines = $this->execLines("ls -la $path 2>&1");
        $files = [];
        foreach ($lines as $line) {
            if (preg_match('/^([\-ld]).{9}\s+\d+\s+\S+\s+\S+\s+(\d+)\s+(\w+\s+\d+\s+[\d:]+)\s+(.+)$/', $line, $m)) {
                $name = $m[4];
                if ($name === '.' || $name === '..') {
                    continue;
                }
                $files[] = [
                    'name' => $name,
                    'type' => $m[1] === 'd' ? 'directory' : 'file',
                    'size' => $m[1] === 'd' ? '—' : $this->formatBytes((int) $m[2]),
                    'modified' => $m[3],
                ];
            }
        }

        return $files;
    }

    public function deleteFile(string $path): string
    {
        return $this->exec('rm -rf '.escapeshellarg($path));
    }

    public function createDirectory(string $path): string
    {
        return $this->exec('mkdir -p '.escapeshellarg($path));
    }

    // ─── Databases ─────────────────────────────────────────────

    protected function mysqlExec(string $query): string
    {
        $user = config('vps.mysql_root_user');
        $pass = config('vps.mysql_root_password');
        if ($pass) {
            return $this->exec("mysql -u$user -p'$pass' -e ".escapeshellarg($query).' 2>&1');
        }

        return $this->exec("mysql -u$user -e ".escapeshellarg($query).' 2>&1');
    }

    public function listDatabases(): array
    {
        $lines = $this->execLines($this->mysqlExec('SHOW DATABASES'));
        $dbs = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line === 'Database' || in_array($line, ['information_schema', 'performance_schema', 'mysql', 'sys'])) {
                continue;
            }
            $size = $this->exec($this->mysqlExec(
                'SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 1) '.
                "FROM information_schema.TABLES WHERE table_schema = '$line' GROUP BY table_schema"
            ));
            $size = $size ?: '0.0';
            $dbs[] = [
                'name' => $line,
                'size' => $size.' MB',
            ];
        }

        return $dbs;
    }

    public function createDatabase(string $name): string
    {
        $safe = preg_replace('/[^a-zA-Z0-9_]/', '_', $name);

        return $this->mysqlExec("CREATE DATABASE `$safe` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    public function dropDatabase(string $name): string
    {
        $safe = preg_replace('/[^a-zA-Z0-9_]/', '_', $name);

        return $this->mysqlExec("DROP DATABASE IF EXISTS `$safe`");
    }

    public function listDatabaseUsers(): array
    {
        $lines = $this->execLines($this->mysqlExec("SELECT CONCAT(User, '@', Host) FROM mysql.user"));
        $users = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line === "CONCAT(User, '@', Host)" || str_contains($line, 'root') || str_contains($line, 'mysql.')) {
                continue;
            }
            $users[] = ['name' => $line];
        }

        return $users;
    }

    public function createDatabaseUser(string $username, string $password): string
    {
        $safe = preg_replace('/[^a-zA-Z0-9_]/', '_', $username);
        $pass = config('vps.mysql_root_password');
        if ($pass) {
            return $this->exec('mysql -u'.config('vps.mysql_root_user')." -p'$pass' -e ".escapeshellarg("CREATE USER '$safe'@'localhost' IDENTIFIED BY '$password'"));
        }

        return $this->exec('mysql -u'.config('vps.mysql_root_user').' -e '.escapeshellarg("CREATE USER '$safe'@'localhost' IDENTIFIED BY '$password'"));
    }

    public function grantPrivileges(string $user, string $database): string
    {
        $safeUser = preg_replace('/[^a-zA-Z0-9_]/', '_', $user);
        $safeDb = preg_replace('/[^a-zA-Z0-9_]/', '_', $database);
        $pass = config('vps.mysql_root_password');
        $query = "GRANT ALL PRIVILEGES ON `$safeDb`.* TO '$safeUser'@'localhost'; FLUSH PRIVILEGES;";
        if ($pass) {
            return $this->exec('mysql -u'.config('vps.mysql_root_user')." -p'$pass' -e ".escapeshellarg($query));
        }

        return $this->exec('mysql -u'.config('vps.mysql_root_user').' -e '.escapeshellarg($query));
    }

    // ─── Domains / Apache/Nginx ───────────────────────────────

    public function listDomains(): array
    {
        $mainDomain = config('vps.main_domain');
        $userHome = config('vps.user_home');
        $domains = [['name' => $mainDomain, 'type' => 'main', 'document_root' => "$userHome/public_html"]];

        // Check for Apache VirtualHosts or Nginx server blocks
        try {
            $vhosts = $this->execLines("grep -rh 'ServerName\\|server_name' /etc/apache2/sites-enabled/ /etc/nginx/sites-enabled/ 2>/dev/null | awk '{print \$2}' | sort -u");
            foreach ($vhosts as $v) {
                $v = trim($v);
                if ($v && $v !== $mainDomain) {
                    $domains[] = ['name' => $v, 'type' => 'subdomain', 'document_root' => "$userHome/public_html"];
                }
            }
        } catch (\Exception) {
        }

        return $domains;
    }

    public function createDomain(string $domain): string
    {
        $userHome = config('vps.user_home');
        $dir = "$userHome/public_html/$domain";
        $this->exec("mkdir -p $dir");
        $conf = "
<VirtualHost *:80>
    ServerName $domain
    DocumentRoot $dir
</VirtualHost>";
        $this->exec('echo '.escapeshellarg($conf)." > /etc/apache2/sites-available/$domain.conf");
        $this->exec("a2ensite $domain.conf 2>/dev/null; systemctl reload apache2 2>/dev/null || systemctl reload nginx 2>/dev/null || true");

        return "Domain $domain created";
    }

    // ─── SSL ───────────────────────────────────────────────────

    public function listSslCertificates(): array
    {
        $certs = [];
        try {
            $lines = $this->execLines("certbot certificates 2>/dev/null | grep -A2 'Certificate Name'");
            $domain = '';
            foreach ($lines as $line) {
                if (preg_match('/Certificate Name:\s+(.+)/', $line, $m)) {
                    $domain = trim($m[1]);
                }
                if (preg_match('/Expiry Date:\s+(.+)/', $line, $m)) {
                    $expiry = trim($m[1]);
                    $certs[] = [
                        'domain' => $domain,
                        'issuer' => "Let's Encrypt",
                        'type' => 'AutoSSL',
                        'expires' => $expiry,
                        'status' => 'active',
                    ];
                }
            }
        } catch (\Exception) {
        }
        if (empty($certs)) {
            $certs[] = ['domain' => config('vps.main_domain'), 'issuer' => 'Self-signed', 'type' => 'Manual', 'expires' => 'N/A', 'status' => 'inactive'];
        }

        return $certs;
    }

    public function installSsl(string $domain): string
    {
        return $this->exec("certbot --nginx -d $domain --non-interactive --agree-tos -m admin@$domain 2>&1 || certbot --apache -d $domain --non-interactive --agree-tos -m admin@$domain 2>&1 || true");
    }

    // ─── Backups ───────────────────────────────────────────────

    public function listBackups(): array
    {
        $backupDir = config('vps.user_home').'/backups';
        try {
            $lines = $this->execLines("ls -1t $backupDir 2>/dev/null | head -20");
            $backups = [];
            foreach ($lines as $file) {
                $file = trim($file);
                if (! $file) {
                    continue;
                }
                $size = $this->exec("du -h $backupDir/$file 2>/dev/null | cut -f1");
                $date = $this->exec("stat -c '%y' $backupDir/$file 2>/dev/null | cut -d. -f1");
                $backups[] = ['name' => $file, 'size' => $size, 'date' => $date, 'type' => str_contains($file, 'mysql') ? 'MySQL' : (str_contains($file, 'home') ? 'Home' : 'Full')];
            }

            return $backups;
        } catch (\Exception) {
            return [];
        }
    }

    public function createBackup(): string
    {
        $userHome = config('vps.user_home');
        $backupDir = "$userHome/backups";
        $date = date('Y_m_d_Hi');
        $this->exec("mkdir -p $backupDir");

        return $this->exec("tar -czf $backupDir/home_backup_$date.tar.gz -C $userHome public_html 2>&1");
    }

    // ─── FTP ───────────────────────────────────────────────────

    public function listFtpAccounts(): array
    {
        try {
            $lines = $this->execLines("cat /etc/vsftpd.userlist 2>/dev/null || cat /etc/pure-ftpd/pureftpd.passwd 2>/dev/null | cut -d: -f1 || echo ''");
            $accounts = [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line) {
                    $accounts[] = ['username' => $line, 'directory' => config('vps.user_home').'/public_html', 'status' => 'active'];
                }
            }

            return $accounts ?: [['username' => config('vps.username'), 'directory' => config('vps.user_home').'/public_html', 'status' => 'active']];
        } catch (\Exception) {
            return [];
        }
    }

    public function createFtpUser(string $username, string $password): string
    {
        $home = config('vps.user_home');

        return $this->exec("useradd -m -d $home/$username -s /bin/false $username && echo '$username:$password' | chpasswd");
    }

    // ─── Email ─────────────────────────────────────────────────

    public function listEmailAccounts(): array
    {
        $domain = config('vps.main_domain');
        try {
            $lines = $this->execLines("cat /etc/postfix/vmailbox 2>/dev/null | awk '{print \$1}'");
            $accounts = [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line) {
                    $accounts[] = ['email' => $line, 'status' => 'active'];
                }
            }

            return $accounts ?: [
                ['email' => "admin@$domain", 'disk_usage' => '—', 'status' => 'active'],
            ];
        } catch (\Exception) {
            return [];
        }
    }

    // ─── Service Status ────────────────────────────────────────

    public function serviceStatus(): array
    {
        $services = ['apache2', 'nginx', 'mysql', 'postfix', 'dovecot', 'vsftpd', 'pure-ftpd', 'sshd'];
        $status = [];
        foreach ($services as $svc) {
            try {
                $out = $this->exec("systemctl is-active $svc 2>/dev/null || echo inactive");
                if ($out === 'active') {
                    $status[] = ['name' => $svc, 'status' => 'active'];
                }
            } catch (\Exception) {
            }
        }

        return $status;
    }

    public function restartService(string $name): string
    {
        return $this->exec("systemctl restart $name 2>&1 || service $name restart 2>&1");
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return round($bytes / 1073741824, 1).' GB';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1).' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}
