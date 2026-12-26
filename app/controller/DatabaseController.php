<?php
class DatabaseController extends Controller {
    private $admin;

    public function __construct() {
        parent::__construct();
        $this->admin = new DbAdmin();
    }

    public function index($params = []) {
        $databases = [];
        $users = [];
        $error = null;
        try {
            $databases = $this->admin->listDatabases();
            $users = $this->admin->listUsers();
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
        $pwdMeta = [];
        try { $pwdMeta = $this->store()->get('db_password_meta', []); } catch (Throwable $e) {}
        if (!is_array($pwdMeta)) $pwdMeta = [];
        $this->render('database/index', [
            'pageTitle'  => 'MySQL Databases',
            'activeNav'  => 'databases',
            'databases'  => $databases,
            'users'      => $users,
            'error'      => $error,
            'serverName' => $this->mysqlHostName(),
            'pwdMeta'    => $pwdMeta,
        ]);
    }

    public function advanced($params = []) {
        $databases = [];
        $users = [];
        $error = null;
        try {
            $databases = $this->admin->listDatabases();
            $users = $this->admin->listUsers();
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
        $this->render('database/advanced', [
            'pageTitle' => 'Database Tools',
            'activeNav' => 'databases',
            'databases' => $databases,
            'users' => $users,
            'error' => $error
        ]);
    }

    public function apiCreateDb($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $name = trim((string)($data['name'] ?? ''));
        try {
            $res = $this->admin->createDatabaseWithUser($name);
            echo json_encode(['success' => true] + $res);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiDbPassword($params = []) {
        $this->json();
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $db = trim((string)($d['db'] ?? ''));
        $user = trim((string)($d['user'] ?? ''));
        $host = trim((string)($d['host'] ?? 'localhost'));
        if ($host === '') $host = 'localhost';
        $pass = (string)($d['password'] ?? '');
        if ($db === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Database is required.']);
            return;
        }
        if ($user === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'This database has no user to change.']);
            return;
        }
        if (strlen($pass) < 8) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Password must be at least 8 characters.']);
            return;
        }
        try {
            $exists = false;
            foreach ($this->admin->listDatabases() as $dbRow) {
                if (($dbRow['name'] ?? '') === $db) { $exists = true; break; }
            }
            if (!$exists) throw new RuntimeException('Database "' . $db . '" was not found.');
            if (!$this->admin->hasAccess($db, $user, $host)) {
                throw new RuntimeException('User "' . $user . '" is not attached to this database.');
            }
            $this->admin->changeUserPassword($user, $host, $pass);
            $meta = $this->store()->get('db_password_meta', []);
            if (!is_array($meta)) $meta = [];
            $meta[$db] = ['user' => $user, 'host' => $host, 'changed' => time()];
            $this->store()->put('db_password_meta', $meta);
            echo json_encode(['success' => true, 'changed_label' => gmdate('d/m/Y', time() + 6 * 3600)]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiDropDb($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        $name = $data['name'] ?? '';
        try {
            $this->admin->dropDatabase($name);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiDropDbs($params = []) {
        $this->json();
        $data  = json_decode(file_get_contents('php://input'), true);
        $names = $data['names'] ?? [];
        if (!is_array($names) || empty($names)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'No database names provided']);
            return;
        }
        try {
            $dropped = $this->admin->dropDatabases($names);
            echo json_encode(['success' => true, 'dropped' => $dropped]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiRepairDb($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        $name = $data['name'] ?? '';
        try {
            $results = $this->admin->repairDatabase($name);
            echo json_encode(['success' => true, 'results' => $results]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiCreateUser($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        try {
            $this->admin->createUser($data['username'] ?? '', $data['host'] ?? 'localhost', $data['password'] ?? '');
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiDropUser($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        try {
            $this->admin->dropUser($data['username'] ?? '', $data['host'] ?? 'localhost');
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiChangeUserPassword($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        $user = $data['username'] ?? '';
        $host = $data['host'] ?? 'localhost';
        $pass = $data['password'] ?? '';
        if (!preg_match('/^[a-zA-Z0-9_]{1,32}$/', $user)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid username.']);
            return;
        }
        if (strlen($pass) < 6) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Password must be at least 6 characters.']);
            return;
        }
        try {
            $this->admin->changeUserPassword($user, $host, $pass);
            try {
                $meta = $this->store()->get('db_password_meta', []);
                if (!is_array($meta)) $meta = [];
                foreach ($this->admin->listDatabases() as $dbRow) {
                    if ($this->admin->hasAccess($dbRow['name'], $user, $host)) {
                        $meta[$dbRow['name']] = ['user' => $user, 'host' => $host, 'changed' => time()];
                    }
                }
                $this->store()->put('db_password_meta', $meta);
            } catch (Throwable $e) {}
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiListUsers($params = []) {
        $this->json();
        $db = $_GET['db'] ?? null;
        try {
            $users = $this->admin->listUsers();
            if ($db) {
                foreach ($users as &$u) {
                    $u['access'] = $this->admin->hasAccess($db, $u['user'], $u['host']);
                }
                unset($u);
            }
            echo json_encode($users);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiGrant($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        try {
            $this->admin->grantAll($data['database'] ?? '', $data['username'] ?? '', $data['host'] ?? 'localhost');
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiRevoke($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        try {
            $this->admin->revokeAll($data['database'] ?? '', $data['username'] ?? '', $data['host'] ?? 'localhost');
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiHasAccess($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        echo json_encode([
            'access' => $this->admin->hasAccess($data['database'] ?? '', $data['username'] ?? '', $data['host'] ?? 'localhost')
        ]);
    }

    /* ---- Remote MySQL Access ---- */

    public function apiListRemote($params = []) {
        $this->json();
        try {
            echo json_encode($this->admin->listRemoteHosts());
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiAddRemote($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        try {
            $this->admin->addRemoteHost($data['username'] ?? '', $data['host'] ?? '', $data['password'] ?? '');
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiRemoveRemote($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        try {
            $this->admin->removeRemoteHost($data['username'] ?? '', $data['host'] ?? '');
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /* ============================================================
       Database Services pages (Webuzo-style)
       ============================================================ */

    public function settings($params = []) {
        $this->render('database/settings', [
            'pageTitle' => 'MySQL Settings',
            'activeNav' => 'databases',
            'settings'  => $this->mysqlSettings(),
        ]);
    }

    public function rootPassword($params = []) {
        $s = $this->mysqlSettings();
        $this->render('database/root_password', [
            'pageTitle' => 'MySQL Root Password',
            'activeNav' => 'databases',
            'adminUser' => $s['user'],
        ]);
    }

    public function userPassword($params = []) {
        $users = [];
        $error = null;
        try { $users = $this->admin->listUsers(); } catch (Exception $e) { $error = $e->getMessage(); }
        $this->render('database/user_password', [
            'pageTitle' => 'Change MySQL User Password',
            'activeNav' => 'databases',
            'users'     => $users,
            'error'     => $error,
        ]);
    }

    public function manage($params = []) {
        $databases = [];
        $error = null;
        try { $databases = $this->admin->listDatabases(); } catch (Exception $e) { $error = $e->getMessage(); }
        [$dbMap, $userMap] = $this->ownerMap();
        $usernames = $this->panelUsernames();
        foreach ($databases as &$d) {
            $d['owner'] = $this->ownerForDb($d['name'], $dbMap, $usernames);
        }
        unset($d);
        $this->render('database/manage', [
            'pageTitle' => 'Manage Databases',
            'activeNav' => 'databases',
            'databases' => $databases,
            'error'     => $error,
        ]);
    }

    public function users($params = []) {
        $users = [];
        $error = null;
        try { $users = $this->admin->listUsers(); } catch (Exception $e) { $error = $e->getMessage(); }
        [$dbMap, $userMap] = $this->ownerMap();
        $usernames = $this->panelUsernames();
        foreach ($users as &$u) {
            $u['owner'] = $this->ownerForUser($u['user'], $u['host'], $userMap, $usernames);
        }
        unset($u);
        $this->render('database/users', [
            'pageTitle' => 'Manage Database Users',
            'activeNav' => 'databases',
            'users'     => $users,
            'error'     => $error,
        ]);
    }

    public function accessHosts($params = []) {
        $s = $this->mysqlSettings();
        $this->render('database/access_hosts', [
            'pageTitle' => 'Additional MySQL Access Hosts',
            'activeNav' => 'databases',
            'hosts'     => $s['additional_hosts'],
        ]);
    }

    public function processes($params = []) {
        $rows = [];
        $error = null;
        try { $rows = $this->admin->processList(); } catch (Exception $e) { $error = $e->getMessage(); }
        $this->render('database/processes', [
            'pageTitle' => 'Show MySQL Processes',
            'activeNav' => 'databases',
            'processes' => $rows,
            'error'     => $error,
        ]);
    }

    public function repair($params = []) {
        $databases = [];
        $error = null;
        try {
            foreach ($this->admin->listDatabases() as $d) $databases[] = $d['name'];
        } catch (Exception $e) { $error = $e->getMessage(); }
        $this->render('database/repair', [
            'pageTitle' => 'Repair MySQL Database',
            'activeNav' => 'databases',
            'databases' => $databases,
            'error'     => $error,
        ]);
    }

    public function map($params = []) {
        $usernames = $this->panelUsernames();
        $databases = [];
        $users = [];
        $error = null;
        try {
            foreach ($this->admin->listDatabases() as $d) $databases[] = $d['name'];
            $users = $this->admin->listUsers();
        } catch (Exception $e) { $error = $e->getMessage(); }
        [$dbMap, $userMap] = $this->ownerMap();
        $this->render('database/map', [
            'pageTitle'  => 'Database Map Tool',
            'activeNav'  => 'databases',
            'panelUsers' => $usernames,
            'databases'  => $databases,
            'users'      => $users,
            'dbMap'      => $dbMap,
            'userMap'    => $userMap,
            'error'      => $error,
        ]);
    }

    /* ============================================================
       phpMyAdmin (MySQL Host Selection + direct sign-in)
       ============================================================ */

    public function phpMyAdmin($params = []) {
        $this->renderPhpMyAdmin();
    }

    public function phpMyAdminSignin($params = []) {
        $db = trim((string)($_GET['db'] ?? ''));
        if ($db !== '' && !preg_match('/^[A-Za-z0-9_.$\-]{1,64}$/', $db)) $db = '';

        $cfg = trim((string)($GLOBALS['panelConfig']['phpmyadmin']['url'] ?? ''));
        if ($cfg === '') {
            $this->renderPhpMyAdmin('phpMyAdmin URL is not configured.');
            return;
        }
        $abs = $this->pmaAbsolute($cfg);
        $browser = strpos($cfg, '://') !== false ? rtrim($cfg, '/') : '/' . trim($cfg, '/');

        // phpMyAdmin on another domain cannot share cookies. Open its login page.
        $targetHost = strtolower((string)parse_url($abs, PHP_URL_HOST));
        $thisHost = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
        if ($targetHost !== '' && $thisHost !== '' && $targetHost !== $thisHost) {
            $this->redirect($browser . '/index.php' . ($db !== '' ? '?db=' . rawurlencode($db) : ''));
        }

        if (!function_exists('curl_init')) {
            $this->renderPhpMyAdmin('The PHP cURL extension is required for phpMyAdmin sign-in.');
            return;
        }

        $s = $this->mysqlSettings();
        $pmaUser = $s['user'];
        $pmaPass = $s['pass'];
        if ($db !== '') {
            // Sign in with a restricted MySQL user so phpMyAdmin shows only this database.
            $exists = false;
            try {
                foreach ($this->admin->listDatabases() as $d) {
                    if (($d['name'] ?? '') === $db) { $exists = true; break; }
                }
            } catch (Exception $e) {}
            if (!$exists) {
                $this->renderPhpMyAdmin('Database not found: ' . $db);
                return;
            }
            try {
                $cred = $this->pmaRestrictedCredentials($db, $s);
                $pmaUser = $cred['user'];
                $pmaPass = $cred['pass'];
            } catch (Throwable $e) {
                $this->renderPhpMyAdmin('Could not prepare phpMyAdmin access for this database: ' . $e->getMessage());
                return;
            }
        }
        $res = $this->pmaLogin($abs, $pmaUser, $pmaPass);
        if (empty($res['ok'])) {
            $this->renderPhpMyAdmin($res['error'] ?? 'phpMyAdmin sign-in failed.');
            return;
        }

        $pmaPath = '/' . trim((string)(parse_url($abs, PHP_URL_PATH) ?: ''), '/');
        $cookiePath = rtrim($pmaPath, '/') . '/';
        $secure = parse_url($abs, PHP_URL_SCHEME) === 'https';
        foreach ($res['cookies'] as $c) {
            $h = 'Set-Cookie: ' . $c['name'] . '=' . $c['value']
               . '; path=' . $cookiePath
               . (!empty($c['expires']) ? '; expires=' . gmdate('D, d M Y H:i:s', (int)$c['expires']) . ' GMT' : '')
               . ($secure ? '; secure' : '')
               . '; HttpOnly; SameSite=Strict';
            header($h, false);
        }
        $this->redirect($browser . '/index.php' . ($db !== '' ? '?route=/database/structure&db=' . rawurlencode($db) : ''));
    }

    private function renderPhpMyAdmin($error = null) {
        $databases = [];
        $dbError = null;
        try {
            foreach ($this->admin->listDatabases() as $d) $databases[] = $d['name'];
        } catch (Exception $e) {
            $dbError = $e->getMessage();
        }
        $s = $this->mysqlSettings();
        $hostName = trim((string)$s['host']);
        if (in_array(strtolower($hostName), ['localhost', '127.0.0.1', '::1'], true)) {
            $panelCfg = [];
            try { $panelCfg = (new FeatureStore())->get('panel_config', []); } catch (Throwable $e) {}
            $hostName = trim((string)($panelCfg['hostname'] ?? '')) ?: (gethostname() ?: 'localhost');
        }
        $cfg = trim((string)($GLOBALS['panelConfig']['phpmyadmin']['url'] ?? ''));
        $pmaLoginUrl = '';
        if ($cfg !== '') {
            $pmaLoginUrl = strpos($cfg, '://') !== false ? rtrim($cfg, '/') . '/index.php' : '/' . trim($cfg, '/') . '/index.php';
        }
        $this->render('database/phpmyadmin', [
            'pageTitle' => 'MySQL Host Selection',
            'activeNav' => 'databases',
            'hostName' => $hostName,
            'databases' => $databases,
            'error' => $error ?: $dbError,
            'pmaLoginUrl' => $pmaLoginUrl,
        ]);
    }

    private function pmaAbsolute($cfg) {
        if (strpos($cfg, '://') !== false) return rtrim($cfg, '/');
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return ($https ? 'https' : 'http') . '://' . $host . '/' . trim($cfg, '/');
    }

    private function pmaRestrictedCredentials($db, array $s) {
        $user = 'pma_' . substr(sha1($db), 0, 12);
        $pass = bin2hex(random_bytes(16));
        $dsn = 'mysql:host=' . $s['host'] . ';port=' . (int)$s['port'] . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $s['user'], $s['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $hosts = in_array(strtolower((string)$s['host']), ['localhost', '127.0.0.1', '::1'], true)
            ? ['localhost', '127.0.0.1'] : ['%'];
        $dbSafe = str_replace('`', '', $db);
        foreach ($hosts as $h) {
            $pdo->exec("CREATE USER IF NOT EXISTS `$user`@`$h` IDENTIFIED BY '$pass'");
            $pdo->exec("ALTER USER `$user`@`$h` IDENTIFIED BY '$pass'");
            try { $pdo->exec("REVOKE ALL PRIVILEGES, GRANT OPTION FROM `$user`@`$h`"); } catch (Throwable $e) {}
            $pdo->exec("GRANT ALL PRIVILEGES ON `$dbSafe`.* TO `$user`@`$h`");
        }
        $pdo->exec('FLUSH PRIVILEGES');
        return ['user' => $user, 'pass' => $pass];
    }

    private function pmaLogin($abs, $user, $pass) {
        $jar = tempnam(sys_get_temp_dir(), 'pmajar');
        if ($jar === false) {
            return ['ok' => false, 'error' => 'Could not create a temporary file for phpMyAdmin sign-in.'];
        }

        $ch = curl_init();
        $verify = true;
        $req = function ($url, $post = null) use (&$ch, $jar, &$verify) {
            $opts = [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_COOKIEJAR => $jar,
                CURLOPT_COOKIEFILE => $jar,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_USERAGENT => 'ControlPanel phpMyAdmin SSO',
                CURLOPT_SSL_VERIFYPEER => $verify,
                CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0,
            ];
            if ($post === null) {
                $opts[CURLOPT_HTTPGET] = true;
            } else {
                $opts[CURLOPT_POST] = true;
                $opts[CURLOPT_POSTFIELDS] = http_build_query($post);
            }
            curl_setopt_array($ch, $opts);
            $body = curl_exec($ch);
            $errno = curl_errno($ch);
            $error = curl_error($ch);
            // Retry once without certificate checks on a local TLS problem.
            if ($body === false && $verify && in_array($errno, [35, 51, 53, 54, 58, 59, 60, 64, 66, 77, 80, 82, 83, 90, 91], true)) {
                $verify = false;
                curl_setopt_array($ch, [CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 0]);
                $body = curl_exec($ch);
                $errno = curl_errno($ch);
                $error = curl_error($ch);
            }
            return [$body, $error];
        };

        try {
            [$html, $err] = $req($abs . '/index.php');
            if ($html === false) {
                return ['ok' => false, 'error' => 'Could not reach phpMyAdmin: ' . $err];
            }
            $token = preg_match('/name="token"\s+value="([^"]+)"/', $html, $m) ? html_entity_decode($m[1], ENT_QUOTES) : '';
            $setSession = preg_match('/name="set_session"\s+value="([^"]+)"/', $html, $m) ? html_entity_decode($m[1], ENT_QUOTES) : '';
            $server = preg_match('/<select[^>]*name="server".*?<option[^>]*value="([^"]+)"/s', $html, $m) ? $m[1] : '1';
            if ($token === '') {
                return ['ok' => false, 'error' => 'phpMyAdmin did not return a login form. Check the phpMyAdmin URL.'];
            }

            $post = [
                'pma_username' => $user,
                'pma_password' => $pass,
                'server' => $server,
                'lang' => 'en',
                'token' => $token,
            ];
            if ($setSession !== '') $post['set_session'] = $setSession;
            [$after, $err] = $req($abs . '/index.php?route=/', $post);
            if ($after === false) {
                return ['ok' => false, 'error' => 'Could not reach phpMyAdmin: ' . $err];
            }

            [$check, $err] = $req($abs . '/index.php?route=/');
            if ($check === false) {
                return ['ok' => false, 'error' => 'Could not reach phpMyAdmin: ' . $err];
            }
            if (strpos($check, 'id="login_form"') !== false || strpos($check, 'name="pma_username"') !== false) {
                return ['ok' => false, 'error' => 'phpMyAdmin sign-in failed. Check the MySQL admin user and password under Database Services > MySQL Settings.'];
            }

            unset($req);
            $ch = null; // closes the handle and writes the cookie jar
            $cookies = [];
            $lines = @file($jar, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            foreach ($lines as $ln) {
                if ($ln === '') continue;
                if ($ln[0] === '#') {
                    if (strpos($ln, '#HttpOnly_') !== 0) continue;
                    $ln = substr($ln, strlen('#HttpOnly_'));
                }
                $parts = explode("\t", $ln);
                if (count($parts) < 7) continue;
                $name = $parts[5];
                if (!preg_match('/^(?:__Secure-|__Host-)?(phpMyAdmin|pma)/', $name)) continue;
                $cookies[] = ['name' => $name, 'value' => $parts[6], 'expires' => (int)$parts[4]];
            }
            if (empty($cookies)) {
                return ['ok' => false, 'error' => 'phpMyAdmin did not start a session.'];
            }
            return ['ok' => true, 'cookies' => $cookies];
        } finally {
            $req = null;
            $ch = null;
            @unlink($jar);
        }
    }

    /* ---- Database Services API ---- */

    public function apiSaveSettings($params = []) {
        $this->json();
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $host = trim((string)($d['host'] ?? ''));
        $port = (int)($d['port'] ?? 0);
        $user = trim((string)($d['user'] ?? ''));
        $passIn = (string)($d['password'] ?? '');
        if ($host === '' || preg_match('/\s/', $host)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Host is required.']);
            return;
        }
        if ($port < 1 || $port > 65535) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Port must be between 1 and 65535.']);
            return;
        }
        if ($user === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'MySQL Super User is required.']);
            return;
        }
        $cur = $this->mysqlSettings();
        $pass = $passIn !== '' ? $passIn : $cur['pass'];
        try {
            new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        } catch (PDOException $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Connection failed: ' . $e->getMessage()]);
            return;
        }
        try {
            $saved = $this->store()->get('mysql_settings', []);
            $saved['host'] = $host;
            $saved['port'] = $port;
            $saved['user'] = $user;
            $saved['pass'] = $pass;
            $this->store()->put('mysql_settings', $saved);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiRootPassword($params = []) {
        $this->json();
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $pass = (string)($d['password'] ?? '');
        $confirm = (string)($d['confirm'] ?? '');
        if (strlen($pass) < 8) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Password must be at least 8 characters.']);
            return;
        }
        if ($pass !== $confirm) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Passwords do not match.']);
            return;
        }
        try {
            $cur = $this->mysqlSettings();
            $old = $cur['pass'];
            $who = $this->admin->changeAdminPassword($pass);
            try {
                $saved = $this->store()->get('mysql_settings', []);
                $saved['pass'] = $pass;
                $this->store()->put('mysql_settings', $saved);
            } catch (Exception $e) {
                try {
                    $revert = new DbAdmin();
                    $revert->changeAdminPassword($old);
                } catch (Exception $e2) {}
                throw new RuntimeException('Could not save the new password: ' . $e->getMessage());
            }
            echo json_encode(['success' => true, 'user' => $who[0] . '@' . $who[1]]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiRenameDb($params = []) {
        $this->json();
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $old = trim((string)($d['old'] ?? ''));
        $new = trim((string)($d['name'] ?? ''));
        if ($old === '' || $new === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Database names are required.']);
            return;
        }
        if ($old === $new) {
            echo json_encode(['success' => true]);
            return;
        }
        try {
            $this->admin->renameDatabase($old, $new);
            try {
                $map = $this->store()->get('db_map', []);
                if (isset($map['databases'][$old])) {
                    $map['databases'][$new] = $map['databases'][$old];
                    unset($map['databases'][$old]);
                    $this->store()->put('db_map', $map);
                }
            } catch (Throwable $e) {}
            echo json_encode(['success' => true, 'name' => $new]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiUpdateUser($params = []) {
        $this->json();
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $user = (string)($d['user'] ?? '');
        $host = (string)($d['host'] ?? 'localhost');
        $newUser = trim((string)($d['new_user'] ?? ''));
        $newPass = (string)($d['new_password'] ?? '');
        try {
            $this->admin->updateUser($user, $host, $newUser, $newPass);
            $final = $newUser === '' ? $user : $newUser;
            if ($final !== $user) {
                try {
                    $map = $this->store()->get('db_map', []);
                    $changed = false;
                    foreach ([$user . '@' . $host, $user] as $k) {
                        if (isset($map['users'][$k])) {
                            $map['users'][$final . '@' . $host] = $map['users'][$k];
                            unset($map['users'][$k]);
                            $changed = true;
                        }
                    }
                    if ($changed) $this->store()->put('db_map', $map);
                } catch (Throwable $e) {}
            }
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiSaveAccessHosts($params = []) {
        $this->json();
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $text = (string)($d['hosts'] ?? '');
        $lines = preg_split('/\r\n|\r|\n/', $text);
        $hosts = [];
        foreach ($lines as $ln) {
            $ln = trim($ln);
            if ($ln === '') continue;
            if (!preg_match('/^[a-zA-Z0-9_.%:\-\[\]]{1,253}$/', $ln)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Invalid host: ' . $ln]);
                return;
            }
            if (!in_array($ln, $hosts, true)) $hosts[] = $ln;
        }
        if (count($hosts) > 200) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Too many hosts (maximum 200).']);
            return;
        }
        try {
            $saved = $this->store()->get('mysql_settings', []);
            $saved['additional_hosts'] = $hosts;
            $this->store()->put('mysql_settings', $saved);
            echo json_encode(['success' => true, 'hosts' => $hosts]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiSaveMap($params = []) {
        $this->json();
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $user = trim((string)($d['user'] ?? ''));
        $database = trim((string)($d['database'] ?? ''));
        $dbuser = trim((string)($d['dbuser'] ?? ''));
        $usernames = $this->panelUsernames();
        if ($user === '' || !in_array($user, $usernames, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Select a valid panel user.']);
            return;
        }
        if ($database === '' && $dbuser === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Select a database or a MySQL user.']);
            return;
        }
        try {
            if ($database !== '') {
                $names = array_column($this->admin->listDatabases(), 'name');
                if (!in_array($database, $names, true)) throw new RuntimeException('Database "' . $database . '" was not found.');
            }
            if ($dbuser !== '') {
                $found = false;
                foreach ($this->admin->listUsers() as $u) {
                    if ($u['user'] . '@' . $u['host'] === $dbuser) { $found = true; break; }
                }
                if (!$found) throw new RuntimeException('MySQL user "' . $dbuser . '" was not found.');
            }
            $map = $this->store()->get('db_map', []);
            if (!isset($map['databases']) || !is_array($map['databases'])) $map['databases'] = [];
            if (!isset($map['users']) || !is_array($map['users'])) $map['users'] = [];
            if ($database !== '') $map['databases'][$database] = $user;
            if ($dbuser !== '') $map['users'][$dbuser] = $user;
            $this->store()->put('db_map', $map);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /* ---- Database Services helpers ---- */

    private function store() {
        return new FeatureStore();
    }

    private function mysqlSettings() {
        $cfg = $GLOBALS['panelConfig']['database'] ?? [];
        $saved = [];
        try { $saved = $this->store()->get('mysql_settings', []); } catch (Throwable $e) {}
        $hosts = isset($saved['additional_hosts']) && is_array($saved['additional_hosts'])
            ? array_values(array_filter($saved['additional_hosts'], 'is_string')) : [];
        return [
            'host'             => $saved['host'] ?? ($cfg['admin_host'] ?? 'localhost'),
            'port'             => (int)($saved['port'] ?? ($cfg['admin_port'] ?? 3306)),
            'user'             => $saved['user'] ?? ($cfg['admin_user'] ?? 'root'),
            'pass'             => array_key_exists('pass', $saved) ? (string)$saved['pass'] : (string)($cfg['admin_pass'] ?? ''),
            'additional_hosts' => $hosts,
        ];
    }

    private function mysqlHostName() {
        $s = $this->mysqlSettings();
        $hostName = trim((string)$s['host']);
        if (in_array(strtolower($hostName), ['localhost', '127.0.0.1', '::1'], true)) {
            $panelCfg = [];
            try { $panelCfg = $this->store()->get('panel_config', []); } catch (Throwable $e) {}
            $hostName = trim((string)($panelCfg['hostname'] ?? '')) ?: (gethostname() ?: 'localhost');
        }
        return $hostName;
    }

    private function panelUsernames() {
        try {
            return Database::getInstance()->getConnection()
                ->query('SELECT username FROM panel_users ORDER BY username')
                ->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable $e) {
            return [];
        }
    }

    private function ownerMap() {
        $map = [];
        try { $map = $this->store()->get('db_map', []); } catch (Throwable $e) {}
        $dbs = (isset($map['databases']) && is_array($map['databases'])) ? $map['databases'] : [];
        $usr = (isset($map['users']) && is_array($map['users'])) ? $map['users'] : [];
        return [$dbs, $usr];
    }

    private function ownerForDb($db, $dbMap, $usernames) {
        if (isset($dbMap[$db]) && $dbMap[$db] !== '') return (string)$dbMap[$db];
        foreach ($usernames as $u) {
            if ($u !== '' && strpos($db, $u . '_') === 0) return (string)$u;
        }
        return '';
    }

    private function ownerForUser($user, $host, $userMap, $usernames) {
        $key = $user . '@' . $host;
        if (isset($userMap[$key]) && $userMap[$key] !== '') return (string)$userMap[$key];
        if (isset($userMap[$user]) && $userMap[$user] !== '') return (string)$userMap[$user];
        foreach ($usernames as $u) {
            if ($u !== '' && strpos($user, $u . '_') === 0) return (string)$u;
        }
        return '';
    }

    private function json() {
        header('Content-Type: application/json');
    }
}