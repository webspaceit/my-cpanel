<?php
class LogController extends Controller {
    private static $sources = [
        'apache' => ['E:/wamp64/logs/apache_error.log', 'E:/wamp64/logs/error.log', '/var/log/apache2/error.log', '/var/log/httpd/error_log'],
        'php'    => ['E:/wamp64/logs/php_error.log', '/var/log/apache2/error.log', '/var/log/php_errors.log'],
        'access' => ['E:/wamp64/logs/access.log', '/var/log/nginx/access.log', '/var/log/apache2/access.log', '/var/log/httpd/access_log'],
        'mysql'  => ['E:/wamp64/logs/mysql.log', 'E:/wamp64/logs/mariadb.log', '/var/log/mysql/error.log'],
        'system' => ['E:/wamp64/logs/wamptrace.log', 'E:/wamp64/logs/custom.log', '/var/log/syslog'],
    ];

    public static function detectFile($key) {
        $cfg = $GLOBALS['panelConfig']['logs'][$key] ?? null;
        if ($cfg && is_readable($cfg)) return $cfg;
        foreach (self::$sources[$key] ?? [] as $p) {
            if (is_readable($p)) return $p;
        }
        return null;
    }

    public static function sources() {
        $out = [];
        foreach (array_keys(self::$sources) as $key) {
            $file = self::detectFile($key);
            $out[] = [
                'key' => $key,
                'label' => ucfirst($key),
                'path' => $file,
                'exists' => $file !== null,
                'size' => $file ? filesize($file) : 0,
                'mtime' => $file ? date('Y-m-d H:i', filemtime($file)) : null,
            ];
        }
        return $out;
    }

    public static function loadSource($key, $lines = 200, $q = '') {
        $file = self::detectFile($key);
        if (!$file) return null;
        $size = filesize($file);
        if ($size <= 3145728) {
            $data = file_get_contents($file);
            $arr = preg_split('/\r?\n/', $data);
        } else {
            $fp = fopen($file, 'rb');
            fseek($fp, -3145728, SEEK_END);
            $data = fread($fp, 3145728);
            fclose($fp);
            $arr = preg_split('/\r?\n/', $data);
            array_shift($arr);
        }
        if ($q !== '') {
            $arr = array_values(array_filter($arr, fn($l) => stripos($l, $q) !== false));
        }
        $arr = array_slice($arr, -$lines);
        return [
            'file' => $file,
            'size' => $size,
            'size_h' => number_format($size / 1024, 1) . ' KB',
            'mtime' => date('Y-m-d H:i:s', filemtime($file)),
            'lines' => $arr,
            'filter' => $q,
        ];
    }

    public function index() {
        $src = self::sources();
        $stats = null;
        $access = self::detectFile('access');
        if ($access) {
            $stats = $this->accessStats($access);
        }
        $initial = null;
        foreach ($src as $s) {
            if ($s['exists']) {
                $initial = self::loadSource($s['key'], 200);
                break;
            }
        }
        $this->render('log/index', [
            'pageTitle' => 'Logs & Metrics',
            'activeNav' => 'logs',
            'sources' => $src,
            'stats' => $stats,
            'initial' => $initial
        ]);
    }

    private function accessStats($file) {
        $data = is_readable($file) ? file_get_contents($file) : '';
        $users = [];
        $status = [];
        $methods = [];
        $day = date('d/M/Y');
        $dayCount = 0;
        foreach (preg_split('/\r?\n/', $data) as $line) {
            if ($line === '') continue;
            if (strpos($line, $day.' ') === false && strpos($line, '[' . $day) === false && strpos($line, $day) === false) continue;
            $dayCount++;
            if (preg_match('/^[\S:]+ - - \[([^]]+)\] "([A-Z]+) (\S+)[^"]*" (\d{3})/', $line, $m)) {
                $status[$m[4]] = ($status[$m[4]] ?? 0) + 1;
                $methods[$m[2]] = ($methods[$m[2]] ?? 0) + 1;
                $path = preg_replace('/\?.*$/', '', $m[3]);
                $users[$path] = ($users[$path] ?? 0) + 1;
            }
        }
        arsort($users);
        arsort($status);
        arsort($methods);
        return [
            'day' => date('l, j F Y'),
            'requests_today' => $dayCount,
            'top_paths' => array_slice($users, 0, 10, true),
            'status' => $status,
            'methods' => $methods,
        ];
    }

    public function view() {
        header('Content-Type: application/json');
        $key = $_GET['log'] ?? 'apache';
        $lines = max(10, min(2000, (int)($_GET['lines'] ?? 300)));
        $q = trim($_GET['q'] ?? '');
        $data = self::loadSource($key, $lines, $q);
        if (!$data) {
            echo json_encode(['success' => false, 'error' => 'No log file found for ' . $key]);
            return;
        }
        echo json_encode(['success' => true] + $data);
    }
}