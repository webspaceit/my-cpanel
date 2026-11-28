<?php
class SystemController extends Controller {
    private $userModel;

    public function __construct() {
        parent::__construct();
        $this->userModel = new User();
    }

    public function dashboard($params = []) {
        $dbPdo = Database::getInstance()->getConnection();
        $mysqlVersion = 'N/A';
        try { $mysqlVersion = $dbPdo->query('SELECT VERSION()')->fetchColumn(); } catch (Exception $e) {}

        $domainModel = new Domain();
        $domainCount = 0;
        $subdomainCount = 0;
        $addonCount = 0;
        $parkedCount = 0;
        try {
            $allDomains   = $domainModel->getAll();
            $domainCount  = count($allDomains);
            $subdomainCount = count(array_filter($allDomains, fn($d) => $d['type'] === 'subdomain'));
            $addonCount     = count(array_filter($allDomains, fn($d) => $d['type'] === 'addon'));
            $parkedCount    = count(array_filter($allDomains, fn($d) => $d['type'] === 'parked'));
            $mainDomain     = array_values(array_filter($allDomains, fn($d) => $d['type'] === 'main'))[0]['name'] ?? 'localhost';
        } catch (Exception $e) { $mainDomain = 'localhost'; }

        $dbCount = 0;
        try { $dbCount = (new DbAdmin())->countDatabases(); } catch (Exception $e) {}

        $mailboxCount = 0;
        try { Mailbox::ensureTables(); $mailboxCount = count((new Mailbox())->getAll()); } catch (Exception $e) {}

        $diskTotal   = @disk_total_space(dirname(__DIR__)) ?: 0;
        $diskFree    = @disk_free_space(dirname(__DIR__))  ?: 0;
        $diskUsed    = $diskTotal - $diskFree;
        $diskPercent = $diskTotal ? round($diskUsed / $diskTotal * 100, 1) : 0;

        $serverIp = $_SERVER['SERVER_ADDR'] ?? @gethostbyname(gethostname()) ?: '127.0.0.1';

        /* Bandwidth — read last 30 days from access log if available */
        $bandwidth = $this->estimateBandwidth();

        $this->render('system/dashboard', [
            'pageTitle'      => 'Home',
            'activeNav'      => 'home',
            'users'          => $this->userModel->countAll(),
            'domainCount'    => $domainCount,
            'subdomainCount' => $subdomainCount,
            'addonCount'     => $addonCount,
            'parkedCount'    => $parkedCount,
            'mainDomain'     => $mainDomain ?? 'localhost',
            'dbCount'        => $dbCount,
            'mailboxCount'   => $mailboxCount,
            'phpVersion'     => phpversion(),
            'serverSoftware' => $_SERVER['SERVER_SOFTWARE'] ?? 'N/A',
            'mysqlVersion'   => $mysqlVersion,
            'uptime'         => $this->serverUptime(),
            'diskTotal'      => $diskTotal,
            'diskFree'       => $diskFree,
            'diskUsed'       => $diskUsed,
            'diskPercent'    => $diskPercent,
            'memoryLimit'    => ini_get('memory_limit'),
            'currentTime'    => date('Y-m-d H:i:s T'),
            'serverIp'       => $serverIp,
            'homeDir'        => str_replace('\\', '/', dirname(__DIR__, 2)),
            'bandwidth'      => $bandwidth,
        ]);
    }

    private function estimateBandwidth() {
        /* Returns array of ['day'=>int, 'bytes'=>int] for last 30 days */
        $data = [];
        for ($i = 29; $i >= 0; $i--) {
            $data[] = ['day' => $i, 'bytes' => 0];
        }
        return $data;
    }

    public function status($params = []) {
        $dbPdo       = Database::getInstance()->getConnection();
        $mysqlVersion = 'N/A';
        try { $mysqlVersion = $dbPdo ? $dbPdo->query('SELECT VERSION()')->fetchColumn() : 'N/A'; } catch (Exception $e) {}

        $diskTotal   = @disk_total_space(dirname(__DIR__)) ?: 0;
        $diskFree    = @disk_free_space(dirname(__DIR__))  ?: 0;
        $diskUsed    = $diskTotal - $diskFree;
        $diskPercent = $diskTotal ? round($diskUsed / $diskTotal * 100, 1) : 0;

        /* PHP extensions */
        $extensions = get_loaded_extensions();
        sort($extensions);

        /* Loaded php.ini settings of interest */
        $iniKeys = ['memory_limit','upload_max_filesize','post_max_size','max_execution_time',
                    'max_input_time','display_errors','error_reporting','session.gc_maxlifetime',
                    'date.timezone','default_charset'];
        $ini = [];
        foreach ($iniKeys as $k) { $ini[$k] = ini_get($k); }

        /* Service checks via socket */
        $services = $this->checkServices();

        /* Memory usage */
        $memUsed  = memory_get_peak_usage(true);
        $memLimit = $this->parseBytes(ini_get('memory_limit'));

        $domainCount = 0;
        $dbCount = 0;
        $mailboxCount = 0;
        try { $domainCount = (new Domain())->countAll(); } catch (Exception $e) {}
        try { $dbCount = (new DbAdmin())->countDatabases(); } catch (Exception $e) {}
        try { Mailbox::ensureTables(); $mailboxCount = count((new Mailbox())->getAll()); } catch (Exception $e) {}

        $this->render('system/status', [
            'pageTitle'    => 'System Status',
            'activeNav'    => 'status',
            'phpVersion'   => phpversion(),
            'mysqlVersion' => $mysqlVersion,
            'serverSoftware' => $_SERVER['SERVER_SOFTWARE'] ?? 'N/A',
            'osInfo'       => php_uname(),
            'uptime'       => $this->serverUptime(),
            'currentTime'  => date('Y-m-d H:i:s T'),
            'memoryLimit'  => ini_get('memory_limit'),
            'memUsed'      => $memUsed,
            'memLimit'     => $memLimit,
            'diskTotal'    => $diskTotal,
            'diskFree'     => $diskFree,
            'diskUsed'     => $diskUsed,
            'diskPercent'  => $diskPercent,
            'extensions'   => $extensions,
            'ini'          => $ini,
            'services'     => $services,
            'domainCount'  => $domainCount,
            'dbCount'      => $dbCount,
            'mailboxCount' => $mailboxCount,
        ]);
    }

    /* ============================================================
       Configuration pages
       ============================================================ */

    public function apiKeys($params = []) {
        /* Load API keys from a simple JSON file in data/ */
        $file = dirname(__DIR__, 2) . '/data/api_keys.json';
        $keys = is_file($file) ? json_decode(file_get_contents($file), true) ?? [] : [];
        $this->render('config/api_keys', [
            'pageTitle' => 'API Keys',
            'activeNav' => 'home',
            'keys'      => $keys,
        ]);
    }

    public function apiKeySave($params = []) {
        header('Content-Type: application/json');
        $data    = json_decode(file_get_contents('php://input'), true) ?? [];
        $file    = dirname(__DIR__, 2) . '/data/api_keys.json';
        $keys    = is_file($file) ? json_decode(file_get_contents($file), true) ?? [] : [];
        $newKey  = [
            'id'          => bin2hex(random_bytes(8)),
            'name'        => trim($data['name'] ?? 'Unnamed'),
            'key'         => bin2hex(random_bytes(32)),
            'permissions' => $data['permissions'] ?? 'read',
            'created_at'  => date('Y-m-d H:i:s'),
        ];
        $keys[] = $newKey;
        file_put_contents($file, json_encode($keys, JSON_PRETTY_PRINT));
        echo json_encode(['success' => true, 'key' => $newKey]);
    }

    public function apiKeyDelete($params = []) {
        header('Content-Type: application/json');
        $id   = $params['id'] ?? '';
        $file = dirname(__DIR__, 2) . '/data/api_keys.json';
        $keys = is_file($file) ? json_decode(file_get_contents($file), true) ?? [] : [];
        $keys = array_values(array_filter($keys, fn($k) => $k['id'] !== $id));
        file_put_contents($file, json_encode($keys, JSON_PRETTY_PRINT));
        echo json_encode(['success' => true]);
    }

    public function multiPhp($params = []) {
        $hosting = new Hosting();
        $domains = (new Domain())->getAll();
        $meta = $hosting->meta();
        $this->render('config/multiphp', [
            'pageTitle'      => 'MultiPHP Manager',
            'activeNav'      => 'home',
            'currentVersion' => phpversion(),
            'versions'       => $hosting->phpVersions(),
            'domains'        => $domains,
            'meta'           => $meta,
        ]);
    }

    public function apiMultiPhpSave($params = []) {
        header('Content-Type: application/json');
        try {
            $d = json_decode(file_get_contents('php://input'), true) ?? [];
            $domain = strtolower(trim($d['domain'] ?? ''));
            $version = preg_replace('/[^0-9.]/', '', $d['version'] ?? '');
            if ($domain === '') throw new RuntimeException('Choose a domain');
            $hosting = new Hosting();
            if (!$hosting->meta($domain)) throw new RuntimeException('Provision the domain first');
            $out = $hosting->setPhpVersion($domain, $version);
            if (!$out['ok']) throw new RuntimeException($out['message']);
            echo json_encode(['success' => true, 'message' => $out['message']]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function phpEditor($params = []) {
        $iniKeys = [
            'memory_limit', 'upload_max_filesize', 'post_max_size',
            'max_execution_time', 'max_input_time', 'display_errors',
            'error_reporting', 'date.timezone', 'default_charset',
            'session.gc_maxlifetime', 'max_file_uploads', 'allow_url_fopen',
        ];
        $current = [];
        foreach ($iniKeys as $k) $current[$k] = ini_get($k);
        $this->render('config/php_editor', [
            'pageTitle' => 'PHP INI Editor',
            'activeNav' => 'home',
            'iniKeys'   => $iniKeys,
            'current'   => $current,
        ]);
    }

    public function apiPhpEditorSave($params = []) {
        header('Content-Type: application/json');
        /* In a real hosting environment this would write to a .user.ini file */
        $data    = json_decode(file_get_contents('php://input'), true) ?? [];
        $setting = trim($data['key'] ?? '');
        $value   = trim($data['value'] ?? '');
        $file    = dirname(__DIR__, 2) . '/.user.ini';
        $lines   = is_file($file) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
        /* Remove existing entry for this key */
        $lines   = array_filter($lines, fn($l) => strpos($l, $setting . ' ') !== 0 && strpos($l, $setting . '=') !== 0);
        if ($value !== '') $lines[] = $setting . ' = ' . $value;
        file_put_contents($file, implode("\n", $lines) . "\n");
        echo json_encode(['success' => true]);
    }

    public function pearPackages($params = []) {
        $packages = $this->detectPearPackages();
        $this->render('config/pear', [
            'pageTitle' => 'PHP PEAR Packages',
            'activeNav' => 'home',
            'packages'  => $packages,
        ]);
    }

    public function phpExtensions($params = []) {
        $all = get_loaded_extensions();
        sort($all);
        $available = [];
        foreach (glob('/etc/php/*/mods-available/*.ini') ?: [] as $ini) {
            $available[] = basename($ini, '.ini');
        }
        $available = array_values(array_unique($available));
        sort($available);
        $this->render('config/extensions', [
            'pageTitle'  => 'PHP Extensions',
            'activeNav'  => 'home',
            'extensions' => $all,
            'available'  => $available,
        ]);
    }

    public function apiPhpExtension($params = []) {
        header('Content-Type: application/json');
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $ext = preg_replace('/[^A-Za-z0-9_]/', '', $d['ext'] ?? '');
        $action = $d['action'] ?? '';
        if ($ext === '' || !in_array($action, ['enable', 'disable'], true)) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Extension and action are required']);
        }
        $out = Host::priv(['php-ext', $action, $ext]);
        echo json_encode(['success' => $out['ok'], 'message' => $out['output'], 'error' => $out['ok'] ? null : $out['output']]);
    }

    /* ============================================================
       MCP Configuration
       ============================================================ */

    public function mcp($params = []) {
        $store = new FeatureStore();
        $tokens = $store->get('mcp_tokens', []);
        foreach ($tokens as &$t) unset($t['hash']);
        unset($t);
        $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        $this->render('config/mcp', [
            'pageTitle' => 'MCP Configuration',
            'activeNav' => 'home',
            'tokens'    => $tokens,
            'endpoint'  => ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $base . '/mcp',
        ]);
    }

    public function apiMcpTokenCreate($params = []) {
        header('Content-Type: application/json');
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $name = trim($d['name'] ?? 'MCP client');
        $token = 'mcp_' . bin2hex(random_bytes(24));
        $store = new FeatureStore();
        $tokens = $store->get('mcp_tokens', []);
        $record = [
            'id'      => bin2hex(random_bytes(6)),
            'name'    => $name,
            'prefix'  => substr($token, 0, 12),
            'hash'    => hash('sha256', $token),
            'created' => date('c'),
        ];
        $tokens[] = $record;
        $store->put('mcp_tokens', $tokens);
        unset($record['hash']);
        echo json_encode(['success' => true, 'token' => $token, 'record' => $record]);
    }

    public function apiMcpTokenDelete($params = []) {
        header('Content-Type: application/json');
        $id = $params['id'] ?? '';
        $store = new FeatureStore();
        $tokens = array_values(array_filter($store->get('mcp_tokens', []), fn($t) => ($t['id'] ?? '') !== $id));
        $store->put('mcp_tokens', $tokens);
        echo json_encode(['success' => true]);
    }

    private function detectPhpVersions() {
        $found = ['PHP ' . phpversion() . ' (current)'];
        /* Check for multiple PHP binaries (common on cPanel/Plesk) */
        $bins = ['/usr/bin/php', '/usr/local/bin/php', 'C:/php/php.exe'];
        foreach ($bins as $bin) {
            if (is_file($bin) && $bin !== PHP_BINARY) {
                $ver = @shell_exec(escapeshellarg($bin) . ' -r "echo PHP_VERSION;" 2>/dev/null');
                if ($ver) $found[] = 'PHP ' . trim($ver);
            }
        }
        return $found;
    }

    private function detectPearPackages() {
        $packages = [];
        $pearCmd  = @shell_exec('pear list 2>/dev/null');
        if ($pearCmd) {
            foreach (preg_split('/\r?\n/', $pearCmd) as $line) {
                if (preg_match('/^([A-Za-z_][A-Za-z0-9_]+)\s+([\d.]+)\s+(\w+)/i', trim($line), $m)) {
                    $packages[] = ['name' => $m[1], 'version' => $m[2], 'state' => $m[3]];
                }
            }
        }
        return $packages;
    }

    private function checkServices() {
        $checks = [
            'MySQL'  => ['127.0.0.1', 3306],
            'HTTP'   => ['127.0.0.1', 80],
            'HTTPS'  => ['127.0.0.1', 443],
            'SMTP'   => ['127.0.0.1', 25],
            'IMAP'   => ['127.0.0.1', 143],
            'FTP'    => ['127.0.0.1', 21],
        ];
        $results = [];
        foreach ($checks as $name => [$host, $port]) {
            $start = microtime(true);
            $fp    = @fsockopen($host, $port, $errno, $errstr, 1);
            $ms    = round((microtime(true) - $start) * 1000);
            if ($fp) {
                fclose($fp);
                $results[] = ['name' => $name, 'status' => 'up', 'ms' => $ms];
            } else {
                $results[] = ['name' => $name, 'status' => 'down', 'ms' => null];
            }
        }
        return $results;
    }

    private function parseBytes($val) {
        $val  = trim($val);
        $last = strtolower($val[strlen($val)-1]);
        $num  = (int)$val;
        return match($last) {
            'g' => $num * 1073741824,
            'm' => $num * 1048576,
            'k' => $num * 1024,
            default => $num,
        };
    }

    private function countFiles() {
        $dir = __DIR__ . '/..';
        $count = 0;
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->isFile()) $count++;
        }
        return $count;
    }

    private function serverUptime() {
        if (PHP_OS_FAMILY === 'Windows') {
            $out = shell_exec('wmic os get lastbootuptime /value');
            if ($out && preg_match('/LastBootUpTime=(\d{4})(\d{2})(\d{2})(\d{2})(\d{2})(\d{2})/', $out, $m)) {
                $since = gmmktime((int)$m[4], (int)$m[5], (int)$m[6], (int)$m[2], (int)$m[3], (int)$m[1]);
                if ($since && $since > 0) {
                    return $this->formatDuration(time() - $since);
                }
            }
            return 'N/A';
        }
        $content = @file_get_contents('/proc/uptime');
        if ($content) {
            $seconds = (float) explode(' ', $content)[0];
            return $this->formatDuration((int)$seconds);
        }
        return 'N/A';
    }

    private function formatDuration($seconds) {
        $days = floor($seconds / 86400);
        $hours = floor(($seconds % 86400) / 3600);
        $mins = floor(($seconds % 3600) / 60);
        return sprintf('%d days, %d hrs, %d min', $days, $hours, $mins);
    }
}