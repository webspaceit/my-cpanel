<?php
class SystemController extends Controller {
    public function __construct() {
        parent::__construct();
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

        $planCount = 0;
        try { HostingPlan::ensureTables(); $planCount = count((new HostingPlan())->listAll()); } catch (Exception $e) {}
        $resellerCount = 0;
        try { PanelUser::ensureTables(); $resellerCount = count(array_filter((new PanelUser())->listAll(), fn($u) => ($u['role'] ?? '') === 'reseller')); } catch (Exception $e) {}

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
            'domainCount'    => $domainCount,
            'subdomainCount' => $subdomainCount,
            'addonCount'     => $addonCount,
            'parkedCount'    => $parkedCount,
            'mainDomain'     => $mainDomain ?? 'localhost',
            'dbCount'        => $dbCount,
            'mailboxCount'   => $mailboxCount,
            'planCount'      => $planCount,
            'resellerCount'  => $resellerCount,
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
            'statistics'     => $this->statisticsData(),
        ]);
    }

    /* ============================================================
       Live statistics (CPU, RAM, disk and server details)
       ============================================================ */

    private function statisticsData() {
        $cpu = SystemInfo::cpu();
        $ram = SystemInfo::ram();

        $root      = dirname(__DIR__);
        $diskTotal = @disk_total_space($root) ?: 0;
        $diskFree  = @disk_free_space($root) ?: 0;
        $diskUsed  = max(0, $diskTotal - $diskFree);

        $mysqlVersion = 'N/A';
        try {
            $dbPdo = Database::getInstance()->getConnection();
            $mysqlVersion = $dbPdo ? (string)$dbPdo->query('SELECT VERSION()')->fetchColumn() : 'N/A';
        } catch (Throwable $e) {}

        $serverIp = $_SERVER['SERVER_ADDR'] ?? (@gethostbyname(gethostname()) ?: '127.0.0.1');

        return [
            'cpu' => [
                'available' => !empty($cpu['available']),
                'pct'       => round((float)($cpu['util'] ?? 0), 1),
                'cores'     => (int)($cpu['count'] ?? 0),
            ],
            'ram' => [
                'available' => !empty($ram['available']),
                'pct'       => round((float)($ram['util'] ?? 0), 1),
                'used'      => (int)($ram['used'] ?? 0) * 1024,
                'total'     => (int)($ram['total'] ?? 0) * 1024,
            ],
            'disk' => [
                'available' => $diskTotal > 0,
                'pct'       => $diskTotal > 0 ? round($diskUsed / $diskTotal * 100, 1) : 0.0,
                'used'      => (int)$diskUsed,
                'total'     => (int)$diskTotal,
            ],
            'rows' => [
                'Panel'            => 'Web Control Panel',
                'Panel Version'    => defined('PANEL_VERSION') ? PANEL_VERSION : '1.0.0',
                'Server IP'        => $serverIp,
                'Operating System' => php_uname('s') . ' ' . php_uname('r'),
                'PHP Version'      => phpversion(),
                'MySQL Version'    => explode('-', $mysqlVersion)[0],
                'Server Uptime'    => $this->serverUptime(),
            ],
            'time'    => date('Y-m-d H:i:s T'),
            'updated' => time(),
        ];
    }

    public function apiStatistics($params = []) {
        header('Content-Type: application/json');
        echo json_encode($this->statisticsData());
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
       Panel Configuration
       ============================================================ */

    public function panelConfig($params = []) {
        $this->render('config/panel', [
            'pageTitle'   => 'Panel Configuration',
            'activeNav'   => 'server',
            'cfg'         => $this->panelConfigState(),
            'recommended' => $this->panelRecommended(),
            'helperOk'    => Host::hasHelper(),
        ]);
    }

    private function panelRecommended() {
        return [
            'php_max_execution_time'        => 600,
            'php_max_post_size'             => 1024,
            'php_max_upload_size'           => 1024,
            'php_max_input_vars'            => 1000,
            'client_max_body_size'          => 128,
            'fpm_max_children'              => 10,
            'fpm_start_servers'             => 3,
            'fpm_min_spare_servers'         => 2,
            'fpm_max_spare_servers'         => 4,
            'fpm_max_requests'              => 500,
            'fpm_request_terminate_timeout' => 300,
            'php_memory_limit'              => 1024,
        ];
    }

    private function panelConfigLive() {
        if (!Host::hasHelper()) return [];
        $out = Host::priv(['panel-config-get']);
        if (!$out['ok']) return [];
        $data = json_decode($out['output'], true);
        return is_array($data) ? $data : [];
    }

    private function panelIniMb($key, $default) {
        $v = trim((string)ini_get($key));
        if ($v === '' || !is_numeric($v[0] ?? '')) return $default;
        $bytes = $this->parseBytes($v);
        $mb = (int)round($bytes / 1048576);
        return $mb > 0 ? $mb : $default;
    }

    private function panelConfigState() {
        $saved = (new FeatureStore())->get('panel_config', []);
        $live  = $this->panelConfigLive();
        $rec   = $this->panelRecommended();

        $appUrl = getenv('APP_URL') ?: ('http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $fallbackHost = parse_url($appUrl, PHP_URL_HOST) ?: ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $names = array_values(array_filter($live['server_name'] ?? []));
        $hostname = $names[0] ?? $fallbackHost;

        $ip = (string)($live['primary_ip'] ?? '');
        if ($ip === '') {
            $ip = (string)($_SERVER['SERVER_ADDR'] ?? '');
            if ($ip === '' || $ip === '127.0.0.1' || $ip === '::1') {
                $ip = getenv('PANEL_PUBLIC_IP') ?: ($ip ?: '127.0.0.1');
            }
        }

        $bodyMb = $rec['client_max_body_size'];
        if (!empty($live['client_max_body_size'])) {
            $n = (int)preg_replace('/[^0-9]/', '', $live['client_max_body_size']);
            if ($n > 0) $bodyMb = $n;
        }
        $fpm = $live['fpm'] ?? [];

        $exec = (int)ini_get('max_execution_time');
        $inputVars = (int)ini_get('max_input_vars');

        $state = [
            'hostname'                      => $hostname,
            'enable_quota'                  => true,
            'primary_ip'                    => $ip,
            'primary_ipv6'                  => '',
            'ns1' => '', 'ns2' => '', 'ns3' => '', 'ns4' => '',
            'admin_email'                   => 'admin@' . $hostname,
            'from_email'                    => 'noreply@' . $hostname,
            'php_max_execution_time'        => $exec > 0 ? $exec : $rec['php_max_execution_time'],
            'php_max_post_size'             => $this->panelIniMb('post_max_size', $rec['php_max_post_size']),
            'php_max_upload_size'           => $this->panelIniMb('upload_max_filesize', $rec['php_max_upload_size']),
            'php_max_input_vars'            => $inputVars >= 1000 ? $inputVars : $rec['php_max_input_vars'],
            'client_max_body_size'          => $bodyMb,
            'fpm_max_children'              => (int)($fpm['pm.max_children'] ?? $rec['fpm_max_children']),
            'fpm_start_servers'             => (int)($fpm['pm.start_servers'] ?? $rec['fpm_start_servers']),
            'fpm_min_spare_servers'         => (int)($fpm['pm.min_spare_servers'] ?? $rec['fpm_min_spare_servers']),
            'fpm_max_spare_servers'         => (int)($fpm['pm.max_spare_servers'] ?? $rec['fpm_max_spare_servers']),
            'fpm_max_requests'              => (int)($fpm['pm.max_requests'] ?? $rec['fpm_max_requests']),
            'fpm_request_terminate_timeout' => (int)($fpm['request_terminate_timeout'] ?? $rec['fpm_request_terminate_timeout']),
            'php_memory_limit'              => $this->panelIniMb('memory_limit', $rec['php_memory_limit']),
            'redirect_ssl'                  => false,
            'redirect_hostname'             => true,
            'disable_panel_alias'           => false,
            'admin_port_ssl'                => 0,
            'admin_port_non_ssl'            => 0,
            'enduser_port_ssl'              => 0,
            'enduser_port_non_ssl'          => 0,
            'enduser_alias'                 => implode(', ', array_slice($names, 1)),
            'admin_alias'                   => '',
        ];

        foreach ($saved as $k => $v) {
            if (array_key_exists($k, $state)) $state[$k] = $v;
        }
        foreach (['enable_quota','redirect_ssl','redirect_hostname','disable_panel_alias'] as $k) {
            $state[$k] = !empty($state[$k]);
        }
        foreach (['hostname','primary_ip','primary_ipv6','ns1','ns2','ns3','ns4','admin_email','from_email','enduser_alias','admin_alias'] as $k) {
            $state[$k] = (string)$state[$k];
        }
        return $state;
    }

    private function panelDomainValid($name) {
        return (bool)preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/i', $name)
            && strlen($name) <= 191
            && strpos($name, '..') === false;
    }

    private function panelAliasList($text) {
        $out = [];
        foreach (preg_split('/[\s,]+/', (string)$text) as $a) {
            $a = strtolower(trim($a));
            if ($a === '') continue;
            if (!$this->panelDomainValid($a)) return null;
            $out[] = $a;
        }
        return array_values(array_unique($out));
    }

    private function panelServerNames($state) {
        $names = [strtolower(trim((string)$state['hostname']))];
        if (empty($state['disable_panel_alias'])) {
            foreach (['enduser_alias', 'admin_alias'] as $k) {
                foreach (preg_split('/[\s,]+/', (string)($state[$k] ?? '')) as $a) {
                    $a = strtolower(trim($a));
                    if ($a !== '' && $this->panelDomainValid($a)) $names[] = $a;
                }
            }
        }
        return array_values(array_unique($names));
    }

    private function writePanelUserIni(array $values) {
        $file = dirname(__DIR__, 2) . '/.user.ini';
        $lines = is_file($file) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
        foreach ($values as $k => $v) {
            $lines = array_filter($lines, fn($l) => !preg_match('/^\s*' . preg_quote($k, '/') . '\s*=/', $l));
            $lines[] = $k . ' = ' . $v;
        }
        @file_put_contents($file, implode("\n", $lines) . "\n");
    }

    public function apiPanelConfigSave($params = []) {
        header('Content-Type: application/json');
        try {
            $d = json_decode(file_get_contents('php://input'), true) ?? [];
            $section = (string)($d['section'] ?? 'info');
            $state = $this->panelConfigState();
            $apply = [];

            $bool = fn($k) => !empty($d[$k]) && $d[$k] !== '0' && $d[$k] !== 'false';
            $int  = function ($k, $min, $max) use ($d) {
                $raw = trim((string)($d[$k] ?? ''));
                $label = ucfirst(str_replace('_', ' ', $k));
                if ($raw === '' || !preg_match('/^\d+$/', $raw)) throw new RuntimeException($label . ' must be a whole number');
                $v = (int)$raw;
                if ($v < $min || $v > $max) throw new RuntimeException($label . " must be between $min and $max");
                return $v;
            };

            if ($section === 'info') {
                $host = strtolower(trim((string)($d['hostname'] ?? '')));
                if ($host === '' || !$this->panelDomainValid($host)) {
                    throw new RuntimeException('Enter a valid hostname, for example cpanel.example.com');
                }
                $state['hostname'] = $host;
                $state['enable_quota'] = $bool('enable_quota');

                $ip = trim((string)($d['primary_ip'] ?? ''));
                if ($ip !== '' && !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    throw new RuntimeException('Primary IPv4 address is not valid');
                }
                $state['primary_ip'] = $ip;

                $ip6 = trim((string)($d['primary_ipv6'] ?? ''));
                if ($ip6 !== '' && !filter_var($ip6, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                    throw new RuntimeException('Primary IPv6 address is not valid');
                }
                $state['primary_ipv6'] = $ip6;

                foreach (['ns1', 'ns2', 'ns3', 'ns4'] as $k) {
                    $v = strtolower(trim((string)($d[$k] ?? '')));
                    if ($v !== '' && !$this->panelDomainValid($v)) {
                        throw new RuntimeException('Nameserver ' . strtoupper($k) . ' is not a valid hostname');
                    }
                    $state[$k] = $v;
                }
                foreach (['admin_email', 'from_email'] as $k) {
                    $v = trim((string)($d[$k] ?? ''));
                    if ($v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                        throw new RuntimeException(ucfirst(str_replace('_', ' ', $k)) . ' is not a valid email address');
                    }
                    $state[$k] = $v;
                }
                $apply['server_name'] = $this->panelServerNames($state);
                $apply['enable_quota'] = !empty($state['enable_quota']);
            } elseif ($section === 'php') {
                $state['php_max_execution_time']        = $int('php_max_execution_time', 30, 86400);
                $state['php_max_post_size']             = $int('php_max_post_size', 128, 16384);
                $state['php_max_upload_size']           = $int('php_max_upload_size', 128, 16384);
                $state['php_max_input_vars']            = $int('php_max_input_vars', 1000, 100000);
                $state['client_max_body_size']          = $int('client_max_body_size', 1, 65536);
                $state['fpm_max_children']              = $int('fpm_max_children', 1, 10000);
                $state['fpm_start_servers']             = $int('fpm_start_servers', 1, 10000);
                $state['fpm_min_spare_servers']         = $int('fpm_min_spare_servers', 1, 10000);
                $state['fpm_max_spare_servers']         = $int('fpm_max_spare_servers', 1, 10000);
                $state['fpm_max_requests']              = $int('fpm_max_requests', 1, 10000000);
                $state['fpm_request_terminate_timeout'] = $int('fpm_request_terminate_timeout', 1, 86400);
                $state['php_memory_limit']              = $int('php_memory_limit', 128, 65536);

                if (!($state['fpm_min_spare_servers'] <= $state['fpm_start_servers']
                    && $state['fpm_start_servers'] <= $state['fpm_max_spare_servers']
                    && $state['fpm_max_spare_servers'] <= $state['fpm_max_children'])) {
                    throw new RuntimeException('PHP-FPM server counts must satisfy: min spare <= start servers <= max spare <= max children');
                }

                $apply['fpm'] = [
                    'pm.max_children'            => $state['fpm_max_children'],
                    'pm.start_servers'           => $state['fpm_start_servers'],
                    'pm.min_spare_servers'       => $state['fpm_min_spare_servers'],
                    'pm.max_spare_servers'       => $state['fpm_max_spare_servers'],
                    'pm.max_requests'            => $state['fpm_max_requests'],
                    'request_terminate_timeout'  => $state['fpm_request_terminate_timeout'],
                ];
                $apply['client_max_body_size'] = $state['client_max_body_size'] . 'm';
            } elseif ($section === 'ports') {
                $state['redirect_ssl']        = $bool('redirect_ssl');
                $state['redirect_hostname']   = $bool('redirect_hostname');
                $state['disable_panel_alias'] = $bool('disable_panel_alias');
                foreach (['admin_port_ssl', 'admin_port_non_ssl', 'enduser_port_ssl', 'enduser_port_non_ssl'] as $k) {
                    $raw = trim((string)($d[$k] ?? '0'));
                    if ($raw === '') $raw = '0';
                    if (!preg_match('/^\d+$/', $raw) || (int)$raw > 65535) {
                        throw new RuntimeException(ucfirst(str_replace('_', ' ', $k)) . ' must be between 0 and 65535');
                    }
                    $state[$k] = (int)$raw;
                }
                $eu = $this->panelAliasList($d['enduser_alias'] ?? '');
                $ad = $this->panelAliasList($d['admin_alias'] ?? '');
                if ($eu === null || $ad === null) {
                    throw new RuntimeException('Panel aliases must be valid hostnames separated by commas');
                }
                $state['enduser_alias'] = implode(', ', $eu);
                $state['admin_alias']   = implode(', ', $ad);
                $apply['server_name']   = $this->panelServerNames($state);
                $apply['hostname']      = $state['hostname'];
                $apply['redirect_ssl']  = !empty($state['redirect_ssl']);
                $apply['redirect_hostname'] = !empty($state['redirect_hostname']);
                $apply['ports'] = [
                    'admin_port_ssl'      => (int)$state['admin_port_ssl'],
                    'admin_port_non_ssl'  => (int)$state['admin_port_non_ssl'],
                    'enduser_port_ssl'    => (int)$state['enduser_port_ssl'],
                    'enduser_port_non_ssl'=> (int)$state['enduser_port_non_ssl'],
                ];
            } else {
                throw new RuntimeException('Unknown settings section');
            }

            (new FeatureStore())->put('panel_config', $state);

            $message = 'Settings saved.';
            if ($section === 'info' && $state['from_email'] !== '') {
                $this->writePanelUserIni(['sendmail_from' => $state['from_email']]);
            }

            if ($section === 'php') {
                $this->writePanelUserIni([
                    'max_execution_time' => $state['php_max_execution_time'],
                    'post_max_size'      => $state['php_max_post_size'] . 'M',
                    'upload_max_filesize'=> $state['php_max_upload_size'] . 'M',
                    'max_input_vars'     => $state['php_max_input_vars'],
                    'memory_limit'       => $state['php_memory_limit'] . 'M',
                ]);
            }

            if (Host::hasHelper() && $apply) {
                $out = Host::priv(['panel-config'], json_encode($apply));
                if (!$out['ok']) {
                    throw new RuntimeException('Settings saved, but the server rejected them: ' . $out['output']);
                }
                $message = 'Settings saved and applied. ' . $out['output'];
            } elseif ($section === 'php') {
                $message = 'Settings saved. PHP values written to .user.ini. Server values apply on the Linux server.';
            }

            echo json_encode(['success' => true, 'message' => $message]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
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