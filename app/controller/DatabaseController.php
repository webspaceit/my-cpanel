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
        $this->render('database/index', [
            'pageTitle' => 'MySQL Databases',
            'activeNav' => 'databases',
            'databases' => $databases,
            'users' => $users,
            'error' => $error
        ]);
    }

    public function apiCreateDb($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        $name = $data['name'] ?? '';
        try {
            $this->admin->createDatabase($name);
            echo json_encode(['success' => true, 'name' => $name]);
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