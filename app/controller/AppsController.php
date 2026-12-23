<?php
class AppsController extends Controller {
    private $store;
    private $hosting;

    public function __construct() {
        parent::__construct();
        Domain::ensureTables();
        $this->store = new FeatureStore();
        $this->hosting = new Hosting();
    }

    public function index($params = []) {
        $this->renderSection('overview');
    }

    public function listApps($params = []) {
        $this->renderSection('list');
    }

    public function wordpress($params = []) {
        $this->renderSection('wordpress');
    }

    public function softaculous($params = []) {
        $this->renderSection('softaculous');
    }

    public function node($params = []) {
        $this->renderSection('node');
    }

    public function backuply($params = []) {
        $this->renderSection('backuply');
    }

    private function renderSection($section) {
        $domains = (new Domain())->getAll();
        $wp = $this->wordpressSites();
        $node = $this->nodeApps();
        $data = [
            'pageTitle' => 'Applications',
            'activeNav' => 'apps',
            'section'   => $section,
            'domains'   => $domains,
            'wp'        => $wp,
            'node'      => $node,
            'apps'      => $this->scanApps(),
            'softaculous' => $this->softaculousStatus(),
            'backuply'  => $this->backuplyStatus($wp),
            'caps'      => Host::capabilities(),
        ];
        $this->render('apps/index', $data);
    }

    /* ============================================================
       Discovery
       ============================================================ */

    private function wpCli() {
        return Host::binaryAvailable('wp');
    }

    private function wordpressSites() {
        $sites = [];
        $candidates = array_merge(
            glob('/var/www/*/public_html/wp-config.php') ?: [],
            glob('/var/www/*/public_html/*/wp-config.php') ?: []
        );
        foreach ($candidates as $config) {
            $dir = dirname($config);
            $rel = ltrim(substr($dir, strlen('/var/www/')), '/');
            $parts = explode('/', $rel);
            $domain = $parts[0] ?? '';
            $sub = '';
            $pubIndex = array_search('public_html', $parts, true);
            if ($pubIndex !== false && isset($parts[$pubIndex + 1])) {
                $sub = implode('/', array_slice($parts, $pubIndex + 1));
            }
            $version = '';
            $plugins = [];
            if ($this->wpCli()) {
                $v = Host::run('wp --path=' . escapeshellarg($dir) . ' core version 2>/dev/null', 15);
                if ($v['ok']) $version = trim($v['output']);
                $p = Host::run('wp --path=' . escapeshellarg($dir) . ' plugin list --format=csv --fields=name,status 2>/dev/null', 15);
                if ($p['ok']) {
                    foreach (preg_split('/\r?\n/', trim($p['output'])) as $i => $line) {
                        if ($i === 0 || $line === '') continue;
                        [$name, $status] = array_pad(explode(',', $line), 2, '');
                        $plugins[] = ['name' => $name, 'status' => $status];
                    }
                }
            }
            $backupDir = $dir . '/wp-content/backuply';
            $sites[] = [
                'name'      => $domain . ($sub !== '' ? '/' . $sub : ''),
                'domain'    => $domain,
                'path'      => $dir,
                'url'       => 'https://' . $domain . ($sub !== '' ? '/' . $sub : ''),
                'version'   => $version,
                'plugins'   => $plugins,
                'backuply'  => is_dir($backupDir),
                'backups'   => is_dir($backupDir) ? count(glob($backupDir . '/*') ?: []) : 0,
                'backup_size'=> $this->hosting->dirSize($backupDir),
            ];
        }
        return $sites;
    }

    private function nodeApps() {
        $apps = $this->store->get('node_apps', []);
        $pm2 = [];
        $list = Host::run('pm2 jlist 2>/dev/null', 15);
        if ($list['ok'] && str_starts_with(trim($list['output']), '[')) {
            $decoded = json_decode($list['output'], true);
            foreach (($decoded ?: []) as $p) {
                $pm2[$p['name'] ?? ''] = [
                    'status' => $p['pm2_env']['status'] ?? 'unknown',
                    'pid'    => $p['pid'] ?? 0,
                    'cpu'    => $p['monit']['cpu'] ?? 0,
                    'memory' => $p['monit']['memory'] ?? 0,
                    'restarts'=> $p['pm2_env']['restart_time'] ?? 0,
                ];
            }
        }
        foreach ($apps as $name => &$app) {
            $app['name'] = $name;
            $app['pm2'] = $pm2[$app['pm2_name'] ?? ('cpanel-' . $name)] ?? null;
            $app['dir_size'] = $this->hosting->dirSize($app['dir'] ?? '');
        }
        return array_values($apps);
    }

    private function scanApps() {
        $apps = [];
        foreach (glob('/var/www/*/public_html', GLOB_ONLYDIR) ?: [] as $root) {
            $domain = basename(dirname($root));
            if ($domain === 'cpanel') continue;
            $type = 'PHP / static';
            if (is_file($root . '/wp-config.php')) $type = 'WordPress';
            elseif (is_file($root . '/artisan')) $type = 'Laravel';
            elseif (is_file($root . '/package.json')) $type = 'Node.js';
            elseif (is_file($root . '/index.php')) $type = 'PHP';
            $apps[] = [
                'domain' => $domain,
                'name'   => $domain,
                'type'   => $type,
                'path'   => $root,
                'size'   => $this->hosting->dirSize($root),
            ];
        }
        return $apps;
    }

    private function softaculousStatus() {
        $paths = ['/usr/local/softaculous', '/usr/local/cpanel/softaculous', '/usr/local/enduser'];
        $installed = false;
        foreach ($paths as $p) if (is_dir($p)) { $installed = true; break; }
        return ['installed' => $installed, 'builtin' => true];
    }

    private function backuplyStatus(array $wpSites) {
        $out = [];
        foreach ($wpSites as $site) {
            $has = false;
            foreach ($site['plugins'] as $p) if ($p['name'] === 'backuply') $has = true;
            $out[] = [
                'site'    => $site['name'],
                'path'    => $site['path'],
                'installed'=> $has,
                'backups' => $site['backups'],
                'size'    => $site['backup_size'],
            ];
        }
        return $out;
    }

    /* ============================================================
       WordPress
       ============================================================ */

    public function apiWpInstall($params = []) {
        header('Content-Type: application/json');
        try {
            if (!$this->wpCli()) {
                throw new RuntimeException('WP-CLI is not installed. Run deploy/ubuntu/install.sh or install wp-cli manually.');
            }
            $d = $this->input();
            $domain = strtolower(trim($d['domain'] ?? ''));
            $sub = trim($d['path'] ?? '');
            $title = trim($d['title'] ?? 'My WordPress Site');
            $adminUser = preg_replace('/[^a-z0-9._-]/i', '', $d['admin_user'] ?? 'admin');
            $adminEmail = filter_var($d['admin_email'] ?? '', FILTER_VALIDATE_EMAIL);
            $adminPass = (string)($d['admin_password'] ?? '');
            if (!preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $domain)) throw new RuntimeException('Choose a valid domain');
            if (!$adminEmail) throw new RuntimeException('Enter a valid administrator email');
            if (strlen($adminPass) < 8) throw new RuntimeException('Administrator password must be at least 8 characters');
            if ($adminUser === '') $adminUser = 'admin';

            $meta = $this->hosting->meta($domain);
            $root = $meta['docroot'] ?? $this->hosting->defaultDocRoot($domain);
            if (!$meta) {
                $prov = $this->hosting->provision($domain, 'main', '', '');
                if (!$prov['ok']) throw new RuntimeException($prov['message']);
                $root = $prov['docroot'];
            }
            $sub = trim(str_replace('..', '', $sub), '/');
            $target = $sub === '' ? $root : $root . '/' . $sub;
            $mkdir = Host::priv(['site-mkdir', $domain, 'public_html' . ($sub ? '/' . $sub : '')]);
            if (!$mkdir['ok']) throw new RuntimeException($mkdir['output']);

            /* WordPress uses https URLs, so the domain needs a certificate. */
            $sslOk = !empty($meta['ssl']);
            $sslNote = '';
            if (!$sslOk) {
                $ssl = $this->hosting->issueSsl($domain, $adminEmail);
                $sslOk = !empty($ssl['ok']);
                if (!$sslOk) {
                    $sslNote = ' SSL certificate not issued: ' . ($ssl['message'] ?? 'unknown error');
                }
            }

            $suffix = preg_replace('/[^a-z0-9]/', '_', $domain . ($sub ? '_' . $sub : ''));
            $suffix = trim(substr($suffix, 0, 40), '_');
            $dbName = 'wp_' . $suffix;
            $dbUser = substr('wp_' . $suffix, 0, 32);
            $dbPass = Host::randomPassword(24);
            $admin = new DbAdmin();
            if ($admin->checkUserExists($dbUser)) throw new RuntimeException('Database user already exists: ' . $dbUser);
            $admin->createDatabase($dbName);
            $admin->createUser($dbUser, 'localhost', $dbPass);
            $admin->grantAll($dbName, $dbUser);

            $cmd = 'wp core download --path=' . escapeshellarg($target) . ' --quiet 2>&1';
            $r = Host::run($cmd, 300);
            if (!$r['ok']) throw new RuntimeException('WordPress download failed: ' . $r['output']);
            $baseCmd = 'wp --path=' . escapeshellarg($target);
            $r = Host::run($baseCmd . ' config create --dbname=' . escapeshellarg($dbName)
                . ' --dbuser=' . escapeshellarg($dbUser)
                . ' --dbpass=' . escapeshellarg($dbPass)
                . ' --dbhost=localhost --skip-check --quiet 2>&1', 60);
            if (!$r['ok']) throw new RuntimeException('wp-config creation failed: ' . $r['output']);
            $url = 'https://' . $domain . ($sub ? '/' . $sub : '');
            $r = Host::run($baseCmd . ' core install --url=' . escapeshellarg($url)
                . ' --title=' . escapeshellarg($title)
                . ' --admin_user=' . escapeshellarg($adminUser)
                . ' --admin_password=' . escapeshellarg($adminPass)
                . ' --admin_email=' . escapeshellarg($adminEmail)
                . ' --skip-email --quiet 2>&1', 180);
            if (!$r['ok']) throw new RuntimeException('WordPress install failed: ' . $r['output']);
            echo json_encode([
                'success' => true,
                'message' => 'WordPress installed at ' . $url . $sslNote,
                'url'     => $url,
                'ssl'     => $sslOk,
                'admin'   => $adminUser,
                'db'      => $dbName,
            ]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiWpAction($params = []) {
        header('Content-Type: application/json');
        try {
            $d = $this->input();
            $path = $d['path'] ?? '';
            if (!is_file($path . '/wp-config.php')) throw new RuntimeException('Not a WordPress installation');
            $allowedRoots = glob('/var/www/*/public_html', GLOB_ONLYDIR) ?: [];
            $ok = false;
            foreach ($allowedRoots as $root) if (str_starts_with($path, $root)) $ok = true;
            if (!$ok) throw new RuntimeException('Path is outside the hosting root');
            $action = $d['action'] ?? '';
            $base = 'wp --path=' . escapeshellarg($path);
            $map = [
                'update-core'      => $base . ' core update --quiet 2>&1',
                'update-plugins'   => $base . ' plugin update --all --quiet 2>&1',
                'install-backuply' => $base . ' plugin install backuply --activate 2>&1',
            ];
            if (!isset($map[$action])) throw new RuntimeException('Unknown action');
            $r = Host::run($map[$action], 300);
            echo json_encode(['success' => $r['ok'], 'message' => $r['output'] ?: 'Done', 'error' => $r['ok'] ? null : $r['output']]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /* ============================================================
       Generic installer (Laravel / PHP / Node)
       ============================================================ */

    public function apiAppInstall($params = []) {
        header('Content-Type: application/json');
        try {
            $d = $this->input();
            $type = $d['type'] ?? 'php';
            $domain = strtolower(trim($d['domain'] ?? ''));
            if (!preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $domain)) throw new RuntimeException('Choose a valid domain');
            $meta = $this->hosting->meta($domain);
            if (!$meta) {
                $prov = $this->hosting->provision($domain, 'main', '', '');
                if (!$prov['ok']) throw new RuntimeException($prov['message']);
                $meta = $this->hosting->meta($domain);
            }
            $root = $meta['docroot'];
            if ($type === 'node') {
                return $this->apiNodeCreate();
            }
            if ($type === 'php') {
                $file = $root . '/index.php';
                if (!is_file($file)) {
                    Host::priv(['site-write', $domain, 'public_html/index.php'], "<?php\necho '<h1>" . $domain . "</h1><p>Your application is ready.</p>';\n");
                }
                echo json_encode(['success' => true, 'message' => 'PHP application created', 'url' => 'https://' . $domain]);
                return;
            }
            if ($type === 'laravel') {
                if (!Host::binaryAvailable('composer')) throw new RuntimeException('Composer is not installed');
                $target = $root . '/laravel';
                $r = Host::run('composer create-project laravel/laravel ' . escapeshellarg($target) . ' --no-interaction --quiet 2>&1', 900);
                if (!$r['ok']) throw new RuntimeException('Composer failed: ' . $r['output']);
                echo json_encode(['success' => true, 'message' => 'Laravel installed in /laravel', 'url' => 'https://' . $domain . '/laravel/public']);
                return;
            }
            throw new RuntimeException('Unknown application type');
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /* ============================================================
       Node.js
       ============================================================ */

    public function apiNodeCreate($params = []) {
        header('Content-Type: application/json');
        try {
            if (!Host::binaryAvailable('node')) throw new RuntimeException('Node.js is not installed');
            if (!Host::binaryAvailable('pm2')) throw new RuntimeException('PM2 is not installed');
            $d = $this->input();
            $domain = strtolower(trim($d['domain'] ?? ''));
            $name = strtolower(trim($d['name'] ?? ''));
            $port = (int)($d['port'] ?? 0);
            $script = trim($d['script'] ?? 'server.js');
            if (!preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $domain)) throw new RuntimeException('Choose a valid domain');
            if (!preg_match('/^[a-z0-9][a-z0-9-]{1,31}$/', $name)) throw new RuntimeException('App name: 2-32 lowercase letters, numbers or dashes');
            if ($port < 1024 || $port > 65535) throw new RuntimeException('Choose an application port between 1024 and 65535');
            if (!preg_match('/^[A-Za-z0-9._-]+\.js$/', $script)) throw new RuntimeException('Invalid start script');
            $meta = $this->hosting->meta($domain);
            if (!$meta) {
                $prov = $this->hosting->provision($domain, 'main', '', '');
                if (!$prov['ok']) throw new RuntimeException($prov['message']);
            }
            $dir = '/var/www/' . $domain . '/node/' . $name;
            $mkdir = Host::priv(['site-mkdir', $domain, 'node/' . $name]);
            if (!$mkdir['ok']) throw new RuntimeException($mkdir['output']);
            $server = <<<'JS'
const http = require('http');
const port = process.env.PORT || 3000;
http.createServer((req, res) => {
  res.writeHead(200, {'Content-Type': 'text/html; charset=utf-8'});
  res.end('<h1>Node.js application is running</h1><p>Edit ' + __filename + ' to get started.</p>');
}).listen(port, '127.0.0.1', () => console.log('Listening on ' + port));
JS;
            $packageName = preg_replace('/[^a-z0-9-]/', '-', $name);
            $pkg = json_encode([
                'name' => $packageName,
                'version' => '1.0.0',
                'private' => true,
                'main' => $script,
                'scripts' => ['start' => 'node ' . $script],
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            Host::priv(['site-write', $domain, 'node/' . $name . '/' . $script], $server);
            Host::priv(['site-write', $domain, 'node/' . $name . '/package.json'], $pkg);
            $pm2Name = 'cpanel-' . $name;
            $cmd = 'PORT=' . $port . ' pm2 start ' . escapeshellarg($dir . '/' . $script)
                . ' --name ' . escapeshellarg($pm2Name)
                . ' --cwd ' . escapeshellarg($dir)
                . ' --update-env 2>&1 && pm2 save 2>&1';
            $r = Host::run($cmd, 120);
            if (!$r['ok']) throw new RuntimeException('PM2 failed: ' . $r['output']);
            $proxy = $this->hosting->writeProxyVhost($domain, $port);
            if (!$proxy['ok']) throw new RuntimeException('Node started but proxy vhost failed: ' . $proxy['output']);
            $apps = $this->store->get('node_apps', []);
            $apps[$name] = [
                'domain'   => $domain,
                'dir'      => $dir,
                'script'   => $script,
                'port'     => $port,
                'pm2_name' => $pm2Name,
                'created'  => date('c'),
            ];
            $this->store->put('node_apps', $apps);
            echo json_encode(['success' => true, 'message' => 'Node.js app started on port ' . $port, 'url' => 'https://' . $domain]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiNodeAction($params = []) {
        header('Content-Type: application/json');
        try {
            $d = $this->input();
            $name = strtolower(trim($d['name'] ?? ''));
            $apps = $this->store->get('node_apps', []);
            if (!isset($apps[$name])) throw new RuntimeException('Unknown application');
            $action = $d['action'] ?? '';
            if (!in_array($action, ['start', 'stop', 'restart', 'delete', 'logs'], true)) throw new RuntimeException('Unknown action');
            $pm2 = $apps[$name]['pm2_name'];
            $cmd = $action === 'logs'
                ? 'pm2 logs ' . escapeshellarg($pm2) . ' --lines 80 --nostream 2>&1'
                : 'pm2 ' . $action . ' ' . escapeshellarg($pm2) . ' 2>&1';
            if ($action === 'delete') $cmd .= '; pm2 save 2>&1';
            $r = Host::run($cmd, 60);
            if ($action === 'delete' && $r['ok']) {
                unset($apps[$name]);
                $this->store->put('node_apps', $apps);
            }
            echo json_encode(['success' => $r['ok'], 'message' => $r['output'], 'error' => $r['ok'] ? null : $r['output']]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    private function input() {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }
}
