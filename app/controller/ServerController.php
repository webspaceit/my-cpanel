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
        $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $base . '/webdav/';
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
