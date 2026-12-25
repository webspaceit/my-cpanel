<?php
class ServerController extends Controller {
    private $store;
    private $hosting;

    public function __construct() {
        parent::__construct();
        Domain::ensureTables();
        $this->store = new FeatureStore();
        $this->hosting = new Hosting();
    }

    /* ============================================================
       Pages
       ============================================================ */

    public function index($params = []) {
        $this->render('server/tools', [
            'pageTitle' => 'Server Utilities',
            'activeNav' => 'server',
            'tab'       => 'overview',
            'caps'      => Host::capabilities(),
        ]);
    }

    public function terminal($params = []) {
        $this->renderTools('terminal');
    }

    public function loginLogs($params = []) {
        $security = new Security();
        $this->renderTools('login-logs', [
            'failures' => $security->loginFailures(150),
            'logins'   => $security->recentLogins(100),
        ]);
    }

    public function bandwidth($params = []) {
        $this->renderTools('bandwidth', ['bandwidth' => $this->bandwidthData()]);
    }

    public function diskUsage($params = []) {
        $this->renderTools('disk', ['disk' => $this->diskData()]);
    }

    public function mimeTypes($params = []) {
        $this->renderTools('mime', ['mime' => $this->mimeData()]);
    }

    public function errorPages($params = []) {
        $domains = (new Domain())->getAll();
        $selected = strtolower(trim($_GET['domain'] ?? ($domains[0]['name'] ?? '')));
        $pages = [];
        if ($selected !== '') {
            $pages = $this->hosting->errorPages($selected);
            if (!array_filter($pages)) {
                $pages = [
                    403 => '<!doctype html><html><head><meta charset="utf-8"><title>Forbidden</title></head><body style="font-family:system-ui;text-align:center;padding:4rem"><h1>403</h1><p>Access denied.</p></body></html>',
                    404 => '<!doctype html><html><head><meta charset="utf-8"><title>Not found</title></head><body style="font-family:system-ui;text-align:center;padding:4rem"><h1>404</h1><p>The page you requested was not found.</p></body></html>',
                    500 => '<!doctype html><html><head><meta charset="utf-8"><title>Server error</title></head><body style="font-family:system-ui;text-align:center;padding:4rem"><h1>500</h1><p>The server encountered an error.</p></body></html>',
                ];
            }
        }
        $this->renderTools('error-pages', [
            'domains'  => $domains,
            'selected' => $selected,
            'pages'    => $pages,
        ]);
    }

    public function visitors($params = []) {
        $domains = (new Domain())->getAll();
        $selected = strtolower(trim($_GET['domain'] ?? ($domains[0]['name'] ?? '')));
        $this->renderTools('visitors', [
            'domains'  => $domains,
            'selected' => $selected,
            'report'   => $this->visitorReport($selected),
        ]);
    }

    public function git($params = []) {
        $this->renderTools('git', ['repos' => $this->gitRepos()]);
    }

    public function webDisk($params = []) {
        $this->renderTools('webdisk', [
            'accounts' => $this->webdiskAccounts(),
            'url'      => $this->webdiskUrl(),
        ]);
    }

    public function imports($params = []) {
        $manager = new ImportManager();
        $source = trim($_GET['source'] ?? '');
        $this->renderTools('imports', [
            'histories' => $manager->histories(),
            'source'    => $source,
        ]);
    }

    public function downloadLog($params = []) {
        $key = $_GET['key'] ?? 'nginx_access';
        $paths = Host::logPaths();
        if (!is_file($paths[$key] ?? '') && $key === 'nginx_access' && is_file($paths['apache_access'] ?? '')) {
            $key = 'apache_access';
        }
        $path = $paths[$key] ?? '';
        if ($path === '' || !is_file($path)) {
            http_response_code(404);
            exit('Log not found');
        }
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        if (Host::hasHelper()) {
            echo Host::priv(['log-read', $path, '50000'])['output'];
        } else {
            readfile($path);
        }
    }

    /* ============================================================
       Server Utilities (Webuzo style)
       ============================================================ */

    public function cpu($params = []) {
        $this->render('server/cpu', ['pageTitle' => 'CPU Information', 'activeNav' => 'server', 'cpu' => SystemInfo::cpu()]);
    }

    public function ram($params = []) {
        $this->render('server/ram', ['pageTitle' => 'RAM', 'activeNav' => 'server', 'ram' => SystemInfo::ram()]);
    }

    public function diskInfo($params = []) {
        $this->render('server/disk_info', ['pageTitle' => 'Disk Information', 'activeNav' => 'server', 'disk' => SystemInfo::diskInfo()]);
    }

    public function bandwidthInfo($params = []) {
        $bw = $this->bandwidthData();
        $days = $bw['days'] ?? [];
        ksort($days);
        $used = array_sum($days);
        $monthStart = date('Y-m-01');
        $monthUsed = 0;
        foreach ($days as $day => $bytes) {
            if ($day >= $monthStart) $monthUsed += $bytes;
        }
        $cfg = $this->store->get('server_bandwidth', ['limit_gb' => 0]);
        $limitGb = max(0, (float)($cfg['limit_gb'] ?? 0));
        $limitBytes = $limitGb * 1073741824;
        $util = $limitBytes > 0 ? min(100, round($used / $limitBytes * 100, 1)) : 0;
        $this->render('server/bandwidth_info', [
            'pageTitle' => 'Bandwidth Usage',
            'activeNav' => 'server',
            'bw'        => $bw,
            'chartDays' => $days,
            'used'      => $used,
            'monthUsed' => $monthUsed,
            'limitGb'   => $limitGb,
            'limitBytes'=> $limitBytes,
            'util'      => $util,
        ]);
    }

    public function reboot($params = []) {
        $this->render('server/reboot', [
            'pageTitle' => 'Server Reboot',
            'activeNav' => 'server',
            'available' => Host::hasHelper(),
            'load'      => SystemInfo::loadAvg(),
        ]);
    }

    public function contact($params = []) {
        $cfg = $this->store->get('contact_manager', [
            'communication_type' => 'Email',
            'receives'           => 'None',
            'destinations'       => '',
            'alerts'             => [],
        ]);
        $alerts = $this->contactAlerts();
        $savedAlerts = $cfg['alerts'] ?? [];
        foreach ($alerts as $key => &$a) {
            $s = $savedAlerts[$key] ?? [];
            $a['importance'] = $s['importance'] ?? $a['importance'];
            $a['enabled'] = !empty($s['enabled']);
        }
        unset($a);
        $this->render('server/contact', [
            'pageTitle' => 'Contact Manager',
            'activeNav' => 'server',
            'contact'   => $cfg,
            'alerts'    => $alerts,
        ]);
    }

    public function notices($params = []) {
        $all = $this->noticesData();
        $type = trim((string)($_GET['type'] ?? 'All'));
        $q = trim((string)($_GET['q'] ?? ''));
        $per = (int)($_GET['per'] ?? 20);
        if (!in_array($per, [10, 20, 50, 100], true)) $per = 20;
        $filtered = array_values(array_filter($all, function ($n) use ($type, $q) {
            if ($type !== '' && $type !== 'All' && ($n['type'] ?? '') !== $type) return false;
            if ($q !== '') {
                $hay = ($n['key'] ?? '') . ' ' . ($n['title'] ?? '') . ' ' . ($n['text'] ?? '');
                if (stripos($hay, $q) === false) return false;
            }
            return true;
        }));
        $total = count($filtered);
        $pages = max(1, (int)ceil($total / $per));
        $page = max(1, min($pages, (int)($_GET['page'] ?? 1)));
        $slice = array_slice($filtered, ($page - 1) * $per, $per);
        $this->render('server/notices', [
            'pageTitle' => 'Notices',
            'activeNav' => 'server',
            'notices'   => $slice,
            'type'      => $type,
            'q'         => $q,
            'per'       => $per,
            'page'      => $page,
            'pages'     => $pages,
            'total'     => $total,
        ]);
    }

    public function info($params = []) {
        $this->render('server/info', [
            'pageTitle' => 'Server Information',
            'activeNav' => 'server',
            'cpu'       => SystemInfo::cpu(),
            'memTable'  => SystemInfo::memoryTable(),
            'system'    => SystemInfo::systemInfo(),
            'disks'     => SystemInfo::physicalDisks(),
            'diskRows'  => SystemInfo::diskRows(),
        ]);
    }

    public function news($params = []) {
        $news = $this->store->get('news', []);
        foreach (['global_enduser', 'global_reseller', 'reseller_customer', 'owner'] as $tab) {
            if (!isset($news[$tab])) $news[$tab] = ['text' => '', 'alert' => 'None', 'updated' => ''];
        }
        $this->render('server/news', [
            'pageTitle' => 'News',
            'activeNav' => 'server',
            'news'      => $news,
        ]);
    }

    public function systemMail($params = []) {
        $cfg = $this->store->get('system_mail', []);
        $this->render('server/system_mail', [
            'pageTitle' => 'System Mail Preferences',
            'activeNav' => 'server',
            'prefs'     => $cfg,
            'users'     => $this->systemMailUsers(),
        ]);
    }

    /* ------------------------------------------------------------ APIs */

    private function jsonOut($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
    }

    public function apiServerReboot($params = []) {
        $d = $this->input();
        $mode = $d['mode'] ?? '';
        if (!in_array($mode, ['graceful', 'force'], true)) {
            return $this->jsonOut(['success' => false, 'error' => 'Invalid reboot mode'], 400);
        }
        if (!Host::hasHelper()) {
            return $this->jsonOut(['success' => false, 'error' => 'Server reboot needs the Linux helper on the VPS'], 400);
        }
        $out = Host::priv(['reboot', $mode]);
        $this->addNotice('reboot_' . date('YmdHis'), 'Server Reboot Requested', 'A ' . $mode . ' server reboot was requested from the panel.', 'system');
        $this->jsonOut(['success' => (bool)$out['ok'], 'message' => $out['ok'] ? 'Reboot command sent' : 'Reboot failed', 'error' => $out['ok'] ? null : $out['output']]);
    }

    public function apiServerBandwidth($params = []) {
        $d = $this->input();
        $limit = max(0, min(1000000, (float)($d['limit_gb'] ?? 0)));
        $this->store->put('server_bandwidth', ['limit_gb' => $limit]);
        $this->jsonOut(['success' => true, 'message' => 'Bandwidth settings saved']);
    }

    public function apiContactComm($params = []) {
        $d = $this->input();
        $cfg = $this->store->get('contact_manager', []);
        $cfg['communication_type'] = in_array($d['communication_type'] ?? '', ['Email'], true) ? $d['communication_type'] : 'Email';
        $cfg['receives'] = in_array($d['receives'] ?? '', ['None', 'Admin', 'Reseller', 'All Users'], true) ? $d['receives'] : 'None';
        $cfg['destinations'] = trim((string)($d['destinations'] ?? ''));
        $this->store->put('contact_manager', $cfg);
        $this->jsonOut(['success' => true, 'message' => 'Contact details saved']);
    }

    public function apiContactNotif($params = []) {
        $d = $this->input();
        $alerts = $this->contactAlerts();
        $in = is_array($d['alerts'] ?? null) ? $d['alerts'] : [];
        $saved = [];
        foreach ($alerts as $key => $def) {
            $row = is_array($in[$key] ?? null) ? $in[$key] : [];
            $imp = $row['importance'] ?? $def['importance'];
            if (!in_array($imp, ['Disabled', 'Low', 'Medium', 'High'], true)) $imp = 'Disabled';
            $saved[$key] = ['importance' => $imp, 'enabled' => !empty($row['enabled'])];
        }
        $cfg = $this->store->get('contact_manager', []);
        $cfg['alerts'] = $saved;
        $this->store->put('contact_manager', $cfg);
        $this->jsonOut(['success' => true, 'message' => 'Notification settings saved']);
    }

    public function apiNoticeDismiss($params = []) {
        $d = $this->input();
        $id = (int)($d['id'] ?? 0);
        $list = $this->store->get('server_notices', []);
        $found = false;
        foreach ($list as &$n) {
            if ((int)$n['id'] === $id) {
                $n['dismissed'] = !empty($d['dismissed']);
                $n['updated'] = date('c');
                $found = true;
                break;
            }
        }
        unset($n);
        if ($found) $this->store->put('server_notices', $list);
        $this->jsonOut(['success' => $found, 'error' => $found ? null : 'Notice not found']);
    }

    public function apiNoticeDelete($params = []) {
        $d = $this->input();
        $ids = array_map('intval', (array)($d['ids'] ?? []));
        $list = $this->store->get('server_notices', []);
        $deleted = $this->store->get('server_notices_deleted', []);
        $keep = [];
        $removed = 0;
        foreach ($list as $n) {
            if (in_array((int)$n['id'], $ids, true)) {
                $deleted[] = $n['key'];
                $removed++;
            } else {
                $keep[] = $n;
            }
        }
        $this->store->put('server_notices', $keep);
        $this->store->put('server_notices_deleted', array_values(array_unique($deleted)));
        $this->jsonOut(['success' => true, 'removed' => $removed, 'message' => $removed . ' notice(s) deleted']);
    }

    public function apiNewsSave($params = []) {
        $d = $this->input();
        $tabs = ['global_enduser', 'global_reseller', 'reseller_customer', 'owner'];
        $tab = $d['tab'] ?? '';
        if (!in_array($tab, $tabs, true)) return $this->jsonOut(['success' => false, 'error' => 'Invalid news tab'], 400);
        $alert = in_array($d['alert'] ?? '', ['None', 'Information', 'Warning', 'Danger'], true) ? $d['alert'] : 'None';
        $text = trim((string)($d['text'] ?? ''));
        if (strlen($text) > 5000) $text = substr($text, 0, 5000);
        $news = $this->store->get('news', []);
        $news[$tab] = ['text' => $text, 'alert' => $alert, 'updated' => date('c')];
        $this->store->put('news', $news);
        $this->jsonOut(['success' => true, 'message' => 'News saved']);
    }

    public function apiSystemMailSave($params = []) {
        $d = $this->input();
        $user = strtolower(trim((string)($d['user'] ?? '')));
        $users = $this->systemMailUsers();
        if (!in_array($user, array_map('strtolower', $users), true)) {
            return $this->jsonOut(['success' => false, 'error' => 'Unknown system user'], 400);
        }
        $raw = preg_split('/[\s,;]+/', trim((string)($d['forward'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);
        $emails = [];
        foreach ($raw as $item) {
            if (filter_var($item, FILTER_VALIDATE_EMAIL)) $emails[] = $item;
            else return $this->jsonOut(['success' => false, 'error' => 'Invalid email address: ' . $item], 400);
        }
        $cfg = $this->store->get('system_mail', []);
        $cfg[$user] = implode(', ', $emails);
        $this->store->put('system_mail', $cfg);
        $lines = [];
        foreach ($users as $u) {
            $dest = trim((string)($cfg[strtolower($u)] ?? ''));
            if ($dest !== '') $lines[] = strtolower($u) . ': ' . $dest;
        }
        $msg = 'System mail preference saved';
        if (Host::hasHelper()) {
            $out = Host::priv(['aliases-set'], $lines ? implode("\n", $lines) : '# no forwarding');
            if (!$out['ok']) return $this->jsonOut(['success' => false, 'error' => $out['output'] ?: 'Unable to update system aliases'], 500);
            $msg .= ' and applied';
        }
        $this->jsonOut(['success' => true, 'message' => $msg]);
    }

    /* ------------------------------------------------------------ helpers */

    private function systemMailUsers() {
        return ['Webuzo', 'nobody', 'Root', 'smmsp', 'smmta', 'www-data'];
    }

    private function contactAlerts() {
        return [
            'account_creation'     => ['label' => 'Account Creation', 'desc' => '', 'importance' => 'Disabled'],
            'account_deletion'     => ['label' => 'Account Deletion', 'desc' => '', 'importance' => 'Disabled'],
            'account_suspensions'  => ['label' => 'Account Suspensions', 'desc' => '', 'importance' => 'Disabled'],
            'account_unsuspensions'=> ['label' => 'Account Unsuspensions', 'desc' => '', 'importance' => 'Disabled'],
            'user_password'        => ['label' => 'User Account Password', 'desc' => 'This option indicates if Enduser Password changed.', 'importance' => 'Disabled'],
            'service_stopped'      => ['label' => 'Service Stopped !', 'desc' => 'This option indicates the service status, if its not running.', 'importance' => 'Disabled'],
            'backup_success'       => ['label' => 'Backup Success', 'desc' => 'This option indicates the Backup is successful.', 'importance' => 'High'],
            'backup_failed'        => ['label' => 'Backup Failed To Finish', 'desc' => 'This option indicates the Backup is failed.', 'importance' => 'High'],
            'disk_usage'           => ['label' => 'Disk Usage Warning', 'desc' => 'This option indicates the disk usage is above the warning limit.', 'importance' => 'Disabled'],
            'ssl_expiry'           => ['label' => 'SSL Expiry', 'desc' => 'This option indicates a certificate is near expiry.', 'importance' => 'Disabled'],
            'mail_queue'           => ['label' => 'Mail Queue High', 'desc' => 'This option indicates the mail queue is large.', 'importance' => 'Disabled'],
        ];
    }

    private function makeNotice(array &$list, $key, $title, $text, $type, $created = null) {
        $max = 0;
        foreach ($list as $n) $max = max($max, (int)$n['id']);
        $ts = $created ? date('c', strtotime($created) ?: time()) : date('c');
        return ['id' => $max + 1, 'key' => $key, 'type' => $type, 'title' => $title, 'text' => $text, 'dismissed' => false, 'created' => $ts, 'updated' => $ts];
    }

    private function addNotice($key, $title, $text, $type = 'system', $created = null) {
        $list = $this->store->get('server_notices', []);
        $deleted = $this->store->get('server_notices_deleted', []);
        if (in_array($key, $deleted, true)) return;
        foreach ($list as $n) if (($n['key'] ?? '') === $key) return;
        $list[] = $this->makeNotice($list, $key, $title, $text, $type, $created);
        $this->store->put('server_notices', $list);
    }

    private function noticesData() {
        $list = $this->store->get('server_notices', []);
        $deleted = $this->store->get('server_notices_deleted', []);
        $changed = false;
        try {
            $jobs = (new CronJob())->all();
            foreach ($jobs as $j) {
                $status = (string)($j['last_status'] ?? '');
                if ($status === '' || $status === 'OK') continue;
                $key = 'cron_fail_' . $j['id'] . '_' . substr(md5($status . ($j['last_run_at'] ?? '')), 0, 8);
                if (in_array($key, $deleted, true)) continue;
                $exists = false;
                foreach ($list as $n) if (($n['key'] ?? '') === $key) { $exists = true; break; }
                if ($exists) continue;
                $list[] = $this->makeNotice($list, $key, 'Cron job failed: ' . $j['name'], 'Cron job "' . $j['name'] . '" returned ' . $status . ' at ' . ($j['last_run_at'] ?? 'unknown time') . '.', 'cron', $j['last_run_at'] ?? null);
                $changed = true;
            }
        } catch (Throwable $e) { /* cron table may not exist yet */ }
        if (!$list && !in_array('panel_welcome', $deleted, true)) {
            $list[] = $this->makeNotice($list, 'panel_welcome', 'Control panel is ready', 'Server notices appear here when the panel records service, backup or security events.', 'system');
            $changed = true;
        }
        if ($changed) $this->store->put('server_notices', $list);
        usort($list, fn($a, $b) => (int)$b['id'] <=> (int)$a['id']);
        return $list;
    }

    private function renderTools($tab, array $data = []) {
        $defaults = [
            'selected'  => '',
            'pages'     => [],
            'domains'   => [],
            'repos'     => [],
            'accounts'  => [],
            'url'       => '',
            'histories' => [],
            'source'    => '',
            'failures'  => ['total' => 0, 'rows' => [], 'by_ip' => [], 'by_user' => []],
            'logins'    => [],
            'bandwidth' => ['total' => 0, 'domains' => [], 'days' => [], 'files' => []],
            'disk'      => ['filesystems' => [], 'sites' => [], 'mail' => [], 'databases' => []],
            'mime'      => ['map' => [], 'count' => 0, 'available' => false],
            'report'    => ['available' => false],
        ];
        $this->render('server/tools', array_merge($defaults, [
            'pageTitle' => 'Server Utilities',
            'activeNav' => 'server',
            'tab'       => $tab,
            'caps'      => Host::capabilities(),
        ], $data));
    }

    /* ============================================================
       Terminal
       ============================================================ */

    public function apiTerminal($params = []) {
        header('Content-Type: application/json');
        if (getenv('PANEL_TERMINAL') === '0') {
            http_response_code(403);
            return print json_encode(['success' => false, 'error' => 'Web terminal is disabled (PANEL_TERMINAL=0)']);
        }
        $data = $this->input();
        $command = trim((string)($data['command'] ?? ''));
        if ($command === '') {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Enter a command']);
        }
        if (strlen($command) > 8000) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Command is too long']);
        }
        $cwd = $data['cwd'] ?? '';
        $allowedCwds = [dirname(__DIR__, 2), '/var/www', '/tmp'];
        if (!in_array($cwd, $allowedCwds, true)) $cwd = dirname(__DIR__, 2);
        $start = microtime(true);
        $out = Host::run('bash -lc ' . escapeshellarg($command), 30, $cwd);
        $elapsed = round((microtime(true) - $start) * 1000);
        $audit = $this->store->get('terminal_audit', []);
        $audit[] = [
            'time'    => date('c'),
            'user'    => $_SESSION['panel_user']['username'] ?? 'unknown',
            'cwd'     => $cwd,
            'command' => $command,
            'code'    => $out['code'],
        ];
        $this->store->put('terminal_audit', array_slice($audit, -200));
        echo json_encode([
            'success' => $out['ok'],
            'output'  => $out['output'] === '' ? '(no output)' : $out['output'],
            'code'    => $out['code'],
            'ms'      => $elapsed,
            'cwd'     => $cwd,
        ]);
    }

    /* ============================================================
       MIME types
       ============================================================ */

    private function mimeData() {
        $raw = '';
        if (Host::hasHelper()) {
            $out = Host::priv(['mime-read']);
            if ($out['ok']) $raw = $out['output'];
        }
        if ($raw === '' && is_readable('/etc/mime.types')) $raw = (string)file_get_contents('/etc/mime.types');
        $map = [];
        foreach (preg_split('/\r?\n/', $raw) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') continue;
            $parts = preg_split('/\s+/', $line);
            $type = array_shift($parts);
            foreach ($parts as $ext) $map[$ext] = $type;
        }
        ksort($map);
        return ['map' => $map, 'count' => count($map), 'available' => $raw !== ''];
    }

    public function apiMimeAdd($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        $ext = strtolower(trim($d['ext'] ?? ''));
        $type = trim($d['type'] ?? '');
        $ext = ltrim($ext, '.');
        if (!preg_match('/^[a-z0-9+_-]{1,32}$/', $ext) || !preg_match('#^[a-z0-9.+-]+/[a-z0-9.+-]+$#i', $type)) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Enter a valid extension and MIME type']);
        }
        $out = Host::priv(['mime-add', $ext, $type]);
        echo json_encode(['success' => $out['ok'], 'message' => $out['output'], 'error' => $out['ok'] ? null : $out['output']]);
    }

    /* ============================================================
       Error pages
       ============================================================ */

    public function apiErrorPageSave($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        $domain = strtolower(trim($d['domain'] ?? ''));
        $code = (int)($d['code'] ?? 404);
        $html = (string)($d['html'] ?? '');
        if ($domain === '' || !preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $domain)) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Select a valid domain']);
        }
        $out = $this->hosting->saveErrorPage($domain, $code, $html);
        echo json_encode(['success' => $out['ok'], 'message' => $out['message'], 'error' => $out['ok'] ? null : $out['message']]);
    }

    /* ============================================================
       Bandwidth
       ============================================================ */

    private function bandwidthData() {
        $files = array_merge(glob('/var/log/nginx/*.access.log') ?: [], glob('/var/log/apache2/*.access.log') ?: []);
        $domains = [];
        $days = [];
        $total = 0;
        $cutoff = strtotime('-30 days');
        foreach ($files as $file) {
            $domain = basename($file);
            $domain = preg_replace('/\.access\.log$/', '', $domain);
            if (!preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/i', $domain)) $domain = 'panel';
            $domains[$domain] = $domains[$domain] ?? 0;
            $text = $this->tailBytes($file, 8 * 1024 * 1024);
            foreach (preg_split('/\r?\n/', $text) as $line) {
                if (!preg_match('/\[([^\]]+)\]\s+"[^"]*"\s+(\d{3})\s+(\d+)/', $line, $m)) continue;
                $ts = strtotime(str_replace('/', ' ', substr($m[1], 0, 20)));
                if ($ts && $ts < $cutoff) continue;
                $bytes = (int)$m[3];
                $day = $ts ? date('Y-m-d', $ts) : date('Y-m-d');
                $domains[$domain] += $bytes;
                $days[$day] = ($days[$day] ?? 0) + $bytes;
                $total += $bytes;
            }
        }
        ksort($days);
        arsort($domains);
        return ['total' => $total, 'domains' => $domains, 'days' => $days, 'files' => $files];
    }

    private function tailBytes($file, $max) {
        if (!is_file($file) || !is_readable($file)) return '';
        $size = filesize($file);
        $fh = fopen($file, 'rb');
        if ($size > $max) fseek($fh, -$max, SEEK_END);
        $data = stream_get_contents($fh);
        fclose($fh);
        return $data;
    }

    /* ============================================================
       Disk usage
       ============================================================ */

    private function diskData() {
        $df = Host::run('df -hP -x tmpfs -x devtmpfs 2>/dev/null', 10);
        $rows = [];
        foreach (preg_split('/\r?\n/', $df['output']) as $i => $line) {
            if ($i === 0 || trim($line) === '') continue;
            $parts = preg_split('/\s+/', trim($line));
            if (count($parts) >= 6) {
                $rows[] = ['fs' => $parts[0], 'size' => $parts[1], 'used' => $parts[2], 'avail' => $parts[3], 'pct' => $parts[4], 'mount' => $parts[5]];
            }
        }
        $sites = [];
        foreach (glob('/var/www/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $name = basename($dir);
            if ($name === 'cpanel') continue;
            $sites[] = ['name' => $name, 'path' => $dir, 'bytes' => $this->hosting->dirSize($dir)];
        }
        usort($sites, fn($a, $b) => $b['bytes'] <=> $a['bytes']);
        $mail = [];
        foreach (glob('/var/mail/vhosts/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $mail[] = ['name' => basename($dir), 'bytes' => $this->hosting->dirSize($dir)];
        }
        usort($mail, fn($a, $b) => $b['bytes'] <=> $a['bytes']);
        $dbs = [];
        try {
            foreach ((new DbAdmin())->listDatabases() as $db) $dbs[] = $db;
        } catch (Throwable $e) {}
        usort($dbs, fn($a, $b) => ($b['size'] ?? 0) <=> ($a['size'] ?? 0));
        return ['filesystems' => $rows, 'sites' => $sites, 'mail' => $mail, 'databases' => $dbs];
    }

    /* ============================================================
       Visitors
       ============================================================ */

    private function visitorReport($domain) {
        $files = [
            '/var/log/nginx/' . $domain . '.access.log',
            '/var/log/apache2/' . $domain . '.access.log',
            '/var/log/nginx/access.log',
        ];
        $log = '';
        foreach ($files as $f) {
            if (is_file($f)) { $log = $f; break; }
        }
        if ($log === '') return ['available' => false, 'log' => '', 'ips' => [], 'pages' => [], 'referrers' => [], 'agents' => [], 'visits' => []];
        $text = $this->tailBytes($log, 4 * 1024 * 1024);
        $ips = $pages = $refs = $agents = [];
        $visits = [];
        foreach (preg_split('/\r?\n/', $text) as $line) {
            if (!preg_match('/^(\S+) \S+ \S+ \[([^\]]+)\] "(\S+) ([^"]*?) [^"]*" (\d{3}) (\d+)(?: "([^"]*)" "([^"]*)")?/', $line, $m)) continue;
            $ip = $m[1]; $ts = $m[2]; $path = $m[4]; $status = (int)$m[5]; $bytes = (int)$m[6]; $ref = $m[7] ?? ''; $ua = $m[8] ?? '';
            $ips[$ip] = ($ips[$ip] ?? 0) + 1;
            $pages[$path] = ($pages[$path] ?? 0) + 1;
            if ($ref !== '' && $ref !== '-') $refs[$ref] = ($refs[$ref] ?? 0) + 1;
            if ($ua !== '') $agents[$ua] = ($agents[$ua] ?? 0) + 1;
            if (count($visits) < 100) $visits[] = ['ip' => $ip, 'time' => $ts, 'path' => $path, 'status' => $status, 'bytes' => $bytes, 'agent' => $ua];
        }
        arsort($ips); arsort($pages); arsort($refs); arsort($agents);
        return [
            'available' => true,
            'log'       => $log,
            'ips'       => array_slice($ips, 0, 25, true),
            'pages'     => array_slice($pages, 0, 25, true),
            'referrers' => array_slice($refs, 0, 20, true),
            'agents'    => array_slice($agents, 0, 15, true),
            'visits'    => array_reverse($visits),
        ];
    }

    /* ============================================================
       Git
       ============================================================ */

    private function gitRepos() {
        $repos = [];
        foreach (glob('/var/www/git/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $repos[] = $this->gitInfo($dir);
        }
        foreach (glob('/var/www/*/.git', GLOB_ONLYDIR) ?: [] as $gitDir) {
            $dir = dirname($gitDir);
            if (basename($dir) === 'git') continue;
            $repos[] = $this->gitInfo($dir);
        }
        return $repos;
    }

    private function gitInfo($dir) {
        $log = Host::run('git -C ' . escapeshellarg($dir) . ' log --oneline -5 2>&1', 10);
        $status = Host::run('git -C ' . escapeshellarg($dir) . ' status --porcelain 2>&1', 10);
        $branch = Host::run('git -C ' . escapeshellarg($dir) . ' rev-parse --abbrev-ref HEAD 2>&1', 10);
        return [
            'name'    => basename($dir),
            'path'    => $dir,
            'branch'  => trim($branch['output']),
            'changes' => trim($status['output']) === '' ? 0 : count(preg_split('/\r?\n/', trim($status['output']))),
            'log'     => trim($log['output']),
        ];
    }

    public function apiGitCreate($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        $name = strtolower(trim($d['name'] ?? ''));
        if (!preg_match('/^[a-z0-9][a-z0-9._-]{1,63}$/', $name)) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Use a slug like my-project']);
        }
        $dir = '/var/www/git/' . $name;
        if (is_dir($dir)) {
            http_response_code(409);
            return print json_encode(['success' => false, 'error' => 'Repository already exists']);
        }
        $out = Host::priv(['git-init', $name]);
        echo json_encode(['success' => $out['ok'], 'message' => $out['output'], 'path' => $dir, 'error' => $out['ok'] ? null : $out['output']]);
    }

    public function apiGitDelete($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        $name = basename(trim($d['name'] ?? ''));
        if ($name === '' || str_contains($name, '..')) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Invalid repository']);
        }
        $out = Host::priv(['git-delete', $name]);
        echo json_encode(['success' => $out['ok'], 'message' => $out['output'], 'error' => $out['ok'] ? null : $out['output']]);
    }

    /* ============================================================
       Web Disk (WebDAV accounts)
       ============================================================ */

    private function webdiskAccounts() {
        $all = $this->store->get('webdisk', ['users' => []]);
        $out = [];
        foreach (($all['users'] ?? []) as $name => $u) {
            $dir = '/var/www/webdisk/' . $name;
            $out[] = [
                'username' => $name,
                'path'     => $dir,
                'size'     => $this->hosting->dirSize($dir),
                'created'  => $u['created'] ?? '',
            ];
        }
        return $out;
    }

    private function webdiskUrl() {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        return 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $base . '/webdav/';
    }

    public function apiWebdiskCreate($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        $username = strtolower(trim($d['username'] ?? ''));
        $password = (string)($d['password'] ?? '');
        if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,31}$/', $username)) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Username must be 3-32 characters (letters, numbers, . _ -)']);
        }
        if (strlen($password) < 8) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Password must be at least 8 characters']);
        }
        $all = $this->store->get('webdisk', ['users' => []]);
        if (isset($all['users'][$username])) {
            http_response_code(409);
            return print json_encode(['success' => false, 'error' => 'That Web Disk account already exists']);
        }
        $dir = '/var/www/webdisk/' . $username;
        $out = Host::priv(['webdisk-create', $username]);
        if (!$out['ok'] && Host::hasHelper()) {
            http_response_code(500);
            return print json_encode(['success' => false, 'error' => $out['output']]);
        }
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $all['users'][$username] = ['hash' => password_hash($password, PASSWORD_DEFAULT), 'created' => date('c')];
        $this->store->put('webdisk', $all);
        echo json_encode(['success' => true, 'message' => 'Web Disk account created']);
    }

    public function apiWebdiskDelete($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        $username = strtolower(trim($d['username'] ?? ''));
        $all = $this->store->get('webdisk', ['users' => []]);
        unset($all['users'][$username]);
        $this->store->put('webdisk', $all);
        Host::priv(['webdisk-delete', $username]);
        echo json_encode(['success' => true]);
    }

    /* ============================================================
       Imports
       ============================================================ */

    public function apiImportUpload($params = []) {
        header('Content-Type: application/json');
        if (empty($_FILES['backup'])) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Choose a backup archive']);
        }
        $mgr = new ImportManager();
        $out = $mgr->upload($_FILES['backup']);
        if (!$out['ok']) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => $out['message']]);
        }
        echo json_encode([
            'success' => true,
            'id'      => $out['id'],
            'source'  => $out['source'],
            'domains' => $out['domains'],
            'sql'     => $out['sql'],
        ]);
    }

    public function apiImportRun($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        $id = preg_replace('/[^0-9a-zA-Z-]/', '', $d['id'] ?? '');
        if ($id === '') {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Import session required']);
        }
        $mgr = new ImportManager();
        $out = $mgr->runImport($id, $d);
        echo json_encode($out);
    }

    public function apiImportScan($params = []) {
        header('Content-Type: application/json');
        $mgr = new ImportManager();
        $out = $mgr->scan();
        echo json_encode($out);
    }

    /* ============================================================ */

    private function input() {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }
}
