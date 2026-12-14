<?php
/**
 * Host - thin wrapper around the operating system.
 *
 * All privileged operations go through /usr/local/bin/cpanel-helper (installed
 * by deploy/ubuntu/install.sh and whitelisted in /etc/sudoers.d/cpanel).
 * When the helper is not present (e.g. the Windows/WAMP development box) the
 * calls fail gracefully and the UI shows "not available on this host".
 */
class Host {
    private static $capabilities = null;

    public static function isLinux() {
        return PHP_OS_FAMILY === 'Linux';
    }

    public static function helperPath() {
        return getenv('PANEL_HELPER') ?: '/usr/local/bin/cpanel-helper';
    }

    public static function hasHelper() {
        if (!self::isLinux()) return false;
        $path = self::helperPath();
        return is_file($path) && is_executable($path);
    }

    /** Run an unprivileged command as the PHP user. */
    public static function run($command, $timeout = 30, $cwd = null, $input = null) {
        if (!function_exists('proc_open')) {
            return ['ok' => false, 'code' => -1, 'output' => 'proc_open() is disabled'];
        }
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $env = null;
        if (self::isLinux()) {
            $env = array_merge($_ENV, [
                'PATH' => '/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin',
                'LC_ALL' => 'C',
                'HOME' => getenv('HOME') ?: '/var/www',
            ]);
        }
        $proc = @proc_open($command, $descriptors, $pipes, $cwd, $env);
        if (!is_resource($proc)) {
            return ['ok' => false, 'code' => -1, 'output' => 'Unable to start command'];
        }
        if ($input !== null) {
            fwrite($pipes[0], $input);
        }
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $output = '';
        $start  = microtime(true);
        $timedOut = false;
        while (true) {
            $status = proc_get_status($proc);
            $output .= stream_get_contents($pipes[1]);
            $output .= stream_get_contents($pipes[2]);
            if (!$status['running']) {
                break;
            }
            if ($timeout > 0 && (microtime(true) - $start) > $timeout) {
                $timedOut = true;
                proc_terminate($proc, 9);
                break;
            }
            usleep(50000);
        }
        $output .= stream_get_contents($pipes[1]);
        $output .= stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($proc);
        if ($timedOut) {
            $output .= "\n[command timed out after {$timeout}s]";
            $code = 124;
        }
        return ['ok' => $code === 0, 'code' => $code, 'output' => trim($output)];
    }

    /** Run the privileged helper. Arguments are escaped, never a shell string. */
    public static function priv(array $args, $input = null, $timeout = 120) {
        if (!self::hasHelper()) {
            return ['ok' => false, 'code' => -1, 'output' => 'cpanel-helper is not installed on this server (run deploy/ubuntu/install.sh).'];
        }
        $cmd = 'sudo -n ' . escapeshellarg(self::helperPath());
        foreach ($args as $arg) {
            $cmd .= ' ' . escapeshellarg((string)$arg);
        }
        return self::run($cmd, $timeout, null, $input);
    }

    public static function which($binary) {
        static $cache = [];
        if (array_key_exists($binary, $cache)) return $cache[$binary];
        $out = self::run('command -v ' . escapeshellarg($binary) . ' 2>/dev/null', 5);
        $cache[$binary] = $out['ok'] && $out['output'] !== '' ? trim($out['output']) : null;
        return $cache[$binary];
    }

    public static function serviceStatus($service) {
        $out = self::run('systemctl is-active ' . escapeshellarg($service) . ' 2>/dev/null', 5);
        return $out['ok'] && trim($out['output']) === 'active';
    }

    public static function serviceAction($service, $action) {
        $allowed = ['start', 'stop', 'restart', 'reload', 'enable', 'disable'];
        if (!in_array($action, $allowed, true)) {
            return ['ok' => false, 'code' => -1, 'output' => 'Invalid service action'];
        }
        return self::priv(['service', $service, $action]);
    }

    public static function tail($path, $lines = 200, $maxBytes = 1048576) {
        $lines = max(1, min(5000, (int)$lines));
        if (self::hasHelper()) {
            $out = self::priv(['log-read', $path, (string)$lines]);
            if ($out['ok']) return $out['output'];
        }
        if (!is_file($path) || !is_readable($path)) {
            return '';
        }
        $size = filesize($path);
        $fh = fopen($path, 'rb');
        if ($size > $maxBytes) fseek($fh, -$maxBytes, SEEK_END);
        $data = stream_get_contents($fh);
        fclose($fh);
        $rows = preg_split('/\r?\n/', $data);
        return implode("\n", array_slice($rows, -$lines));
    }

    public static function searchLog($path, $needle, $limit = 300) {
        $needle = trim((string)$needle);
        if ($needle === '') return '';
        if (self::hasHelper()) {
            $out = self::priv(['log-search', $path, $needle, (string)$limit]);
            if ($out['ok']) return $out['output'];
        }
        if (!is_file($path) || !is_readable($path)) return '';
        $matches = [];
        $fh = @fopen($path, 'rb');
        if (!$fh) return '';
        while (($line = fgets($fh)) !== false) {
            if (stripos($line, $needle) !== false) {
                $matches[] = rtrim($line);
                if (count($matches) >= $limit) break;
            }
        }
        fclose($fh);
        return implode("\n", $matches);
    }

    public static function logPaths() {
        return [
            'nginx_access' => '/var/log/nginx/access.log',
            'nginx_error'  => '/var/log/nginx/error.log',
            'apache_access'=> '/var/log/apache2/access.log',
            'apache_error' => '/var/log/apache2/error.log',
            'php'          => '/var/log/php' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '-fpm.log',
            'mysql'        => '/var/log/mysql/error.log',
            'mail'         => '/var/log/mail.log',
            'auth'         => '/var/log/auth.log',
            'syslog'       => '/var/log/syslog',
        ];
    }

    public static function formatBytes($bytes, $precision = 2) {
        $bytes = (float)$bytes;
        if ($bytes <= 0) return '0 B';
        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
        $i = (int)floor(log($bytes, 1024));
        $i = min($i, count($units) - 1);
        return round($bytes / pow(1024, $i), $precision) . ' ' . $units[$i];
    }

    public static function formatUptime($seconds) {
        $seconds = (int)$seconds;
        $d = floor($seconds / 86400);
        $h = floor(($seconds % 86400) / 3600);
        $m = floor(($seconds % 3600) / 60);
        return "{$d}d {$h}h {$m}m";
    }

    public static function capabilities($refresh = false) {
        if (self::$capabilities !== null && !$refresh) return self::$capabilities;

        /* On a non-Linux host (the Windows dev box) none of the helper,
           service or binary probes can succeed. Running them anyway costs
           seconds, so report the empty set straight away. */
        if (!self::isLinux()) {
            self::$capabilities = [
                'os'          => PHP_OS_FAMILY,
                'linux'       => false,
                'helper'      => false,
                'webserver'   => 'none',
                'php_sockets' => [],
                'php_version' => PHP_VERSION,
                'services'    => [],
                'binaries'    => [],
                'hostname'    => gethostname() ?: 'localhost',
            ];
            return self::$capabilities;
        }

        $web = 'none';
        if (self::which('nginx')) $web = 'nginx';
        elseif (self::which('apache2ctl') || self::which('apachectl')) $web = 'apache';

        $phpSockets = [];
        foreach (glob('/run/php/php*-fpm.sock') ?: [] as $sock) {
            if (preg_match('#php([0-9.]+)-fpm\.sock#', $sock, $m)) {
                $phpSockets[$m[1]] = $sock;
            }
        }
        ksort($phpSockets, SORT_NATURAL);

        $services = [];
        foreach (['nginx', 'apache2', 'mysql', 'mariadb', 'postfix', 'dovecot', 'vsftpd', 'named', 'bind9', 'spamassassin', 'spamass-milter', 'opendkim', 'fail2ban', 'ufw', 'certbot'] as $svc) {
            if (self::which('systemctl')) {
                $services[$svc] = self::serviceStatus($svc);
            }
        }

        $bins = [];
        foreach (['wp', 'composer', 'node', 'npm', 'pm2', 'git', 'certbot', 'doveadm', 'postqueue', 'postsuper', 'postconf', 'mysql', 'mysqldump', 'openssl', 'ufw', 'fail2ban-client', 'named-checkzone', 'rndc', 'dnssec-keygen', 'opendkim-genkey', 'tar', 'unzip'] as $b) {
            $bins[$b] = self::which($b);
        }

        self::$capabilities = [
            'os'         => self::isLinux() ? trim(@file_get_contents('/etc/os-release') ?: 'Linux') : PHP_OS_FAMILY,
            'linux'      => self::isLinux(),
            'helper'     => self::hasHelper(),
            'webserver'  => $web,
            'php_sockets'=> $phpSockets,
            'php_version'=> PHP_VERSION,
            'services'   => $services,
            'binaries'   => $bins,
            'hostname'   => gethostname() ?: 'localhost',
        ];
        return self::$capabilities;
    }

    public static function binaryAvailable($binary) {
        $caps = self::capabilities();
        return !empty($caps['binaries'][$binary]);
    }

    public static function randomPassword($length = 20) {
        $alphabet = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789!@#%+=';
        $max = strlen($alphabet) - 1;
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }
        return $out;
    }
}
