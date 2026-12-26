<?php
class DbAdmin {
    private $pdo;
    private static $systemDbs = ['information_schema', 'mysql', 'performance_schema', 'sys'];

    public function __construct() {
        $cfg = $GLOBALS['panelConfig']['database'] ?? ['admin_user' => 'root', 'admin_pass' => '', 'admin_host' => 'localhost'];
        $saved = [];
        try {
            $saved = (new FeatureStore())->get('mysql_settings', []);
        } catch (Throwable $e) {}
        $host = $saved['host'] ?? ($cfg['admin_host'] ?? 'localhost');
        $port = (int)($saved['port'] ?? ($cfg['admin_port'] ?? 3306));
        $user = $saved['user'] ?? ($cfg['admin_user'] ?? 'root');
        $pass = array_key_exists('pass', $saved) ? (string)$saved['pass'] : ($cfg['admin_pass'] ?? '');
        try {
            $this->pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException('Unable to connect as MySQL administrator: ' . $e->getMessage());
        }
    }

    /* ---------------- Databases ---------------- */

    public function listDatabases() {
        $dbs = [];
        foreach ($this->pdo->query('SHOW DATABASES')->fetchAll(PDO::FETCH_COLUMN) as $db) {
            if (in_array(strtolower($db), self::$systemDbs)) continue;
            $dbs[$db] = ['name' => $db];
        }
        $sizes = $this->sizes();
        $users = $this->usersWithAccess();
        foreach ($dbs as $name => &$info) {
            $info['size'] = $sizes[$name] ?? 0;
            $info['users'] = $users[$name] ?? [];
        }
        return array_values($dbs);
    }

    public function countDatabases() {
        $count = 0;
        foreach ($this->pdo->query('SHOW DATABASES')->fetchAll(PDO::FETCH_COLUMN) as $db) {
            if (!in_array(strtolower($db), self::$systemDbs)) $count++;
        }
        return $count;
    }

    public function createDatabase($name) {
        if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/', $name)) {
            throw new RuntimeException('Database names may only contain letters, numbers and underscores.');
        }
        $this->pdo->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        return true;
    }

    /**
     * Create a database and a matching user (same name) with a random password.
     * If the user already exists, grant it access to the new database.
     */
    public function createDatabaseWithUser($name) {
        $name = trim((string)$name);
        if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/', $name)) {
            throw new RuntimeException('Database names may only contain letters, numbers and underscores.');
        }
        if (in_array(strtolower($name), self::$systemDbs, true)) {
            throw new RuntimeException('This name is reserved.');
        }
        $chk = $this->pdo->prepare('SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name = ?');
        $chk->execute([$name]);
        if ((int)$chk->fetchColumn() > 0) {
            throw new RuntimeException('Database "' . $name . '" already exists.');
        }
        $user = preg_match('/^[a-zA-Z0-9_]{1,32}$/', $name) ? $name : '';
        $exists = $user !== '' && $this->checkUserExists($user, 'localhost');
        $pass = '';
        $userCreated = false;
        $this->createDatabase($name);
        try {
            if ($user !== '') {
                if (!$exists) {
                    $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
                    for ($i = 0; $i < 16; $i++) {
                        $pass .= $chars[random_int(0, strlen($chars) - 1)];
                    }
                    $this->createUser($user, 'localhost', $pass);
                    $userCreated = true;
                }
                $this->grantAll($name, $user, 'localhost');
            }
        } catch (Exception $e) {
            if ($userCreated) {
                try { $this->dropUser($user, 'localhost'); } catch (Exception $e2) {}
            }
            try { $this->pdo->exec("DROP DATABASE IF EXISTS `$name`"); } catch (Exception $e2) {}
            throw new RuntimeException('Could not create the database user: ' . $e->getMessage());
        }
        return [
            'name'         => $name,
            'user'         => $user,
            'password'     => $pass,
            'user_created' => $userCreated,
            'user_exists'  => $exists,
        ];
    }

    public function dropDatabase($name) {
        if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/', $name)) {
            throw new RuntimeException('Invalid database name');
        }
        $this->pdo->exec("DROP DATABASE IF EXISTS `$name`");
        $this->revokeAllFromDb($name);
        return true;
    }

    public function repairDatabase($name) {
        if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/', $name)) {
            throw new RuntimeException('Invalid database name');
        }
        /* Get all tables in this database and run REPAIR TABLE on each */
        $tables = $this->pdo->query("SHOW TABLES FROM `$name`")->fetchAll(PDO::FETCH_COLUMN);
        if (empty($tables)) {
            return [['table' => '(none)', 'op' => 'repair', 'msg_type' => 'status', 'msg_text' => 'No tables to repair.']];
        }
        $results = [];
        foreach ($tables as $table) {
            $rows = $this->pdo->query("REPAIR TABLE `$name`.`$table`")->fetchAll();
            foreach ($rows as $row) {
                $results[] = [
                    'table'    => $row['Table']    ?? "$name.$table",
                    'op'       => $row['Op']       ?? 'repair',
                    'msg_type' => $row['Msg_type'] ?? 'status',
                    'msg_text' => $row['Msg_text'] ?? 'OK',
                ];
            }
        }
        return $results;
    }

    public function dropDatabases(array $names) {
        $dropped = [];
        foreach ($names as $name) {
            $this->dropDatabase($name);
            $dropped[] = $name;
        }
        return $dropped;
    }

    private function sizes() {
        $sizes = [];
        foreach ($this->pdo->query(
            "SELECT table_schema AS dbname, COALESCE(SUM(data_length + index_length), 0) AS sz
             FROM information_schema.tables GROUP BY table_schema"
        ) as $row) {
            $sizes[$row['dbname']] = (int)$row['sz'];
        }
        return $sizes;
    }

    /* ---------------- Users ---------------- */

    public function listUsers() {
        $users = [];
        foreach ($this->pdo->query("SELECT User, Host FROM mysql.user WHERE User <> '' ORDER BY User, Host") as $row) {
            if (preg_match('/^(root|mysql\.|sys\.)/', $row['User'])) continue;
            $users[] = ['user' => $row['User'], 'host' => $row['Host']];
        }
        return $users;
    }

    public function createUser($user, $host, $password) {
        if (!preg_match('/^[a-zA-Z0-9_]{1,32}$/', $user)) {
            throw new RuntimeException('User names may only contain letters, numbers and underscores.');
        }
        if (strlen($password) < 6) {
            throw new RuntimeException('Password must be at least 6 characters.');
        }
        $host = $host === '' ? 'localhost' : $host;
        $stmt = $this->pdo->prepare("CREATE USER ?@? IDENTIFIED BY ?");
        $stmt->execute([$user, $host, $password]);
        return true;
    }

    public function dropUser($user, $host = 'localhost') {
        $stmt = $this->pdo->prepare("DROP USER IF EXISTS ?@?");
        $stmt->execute([$user, $host]);
        return true;
    }

    public function changeUserPassword($user, $host, $password) {
        if (!preg_match('/^[a-zA-Z0-9_]{1,32}$/', $user)) {
            throw new RuntimeException('Invalid user name.');
        }
        if (strlen($password) < 6) {
            throw new RuntimeException('Password must be at least 6 characters.');
        }
        $stmt = $this->pdo->prepare("ALTER USER ?@? IDENTIFIED BY ?");
        $stmt->execute([$user, $host, $password]);
        $this->pdo->exec('FLUSH PRIVILEGES');
        return true;
    }

    public function checkUserExists($user, $host = 'localhost') {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM mysql.user WHERE User=? AND Host=?");
        $stmt->execute([$user, $host]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /* ---------------- Privileges ---------------- */

    public function grantAll($db, $user, $host = 'localhost') {
        $this->quoteIdentifiers($db, $user);
        $this->pdo->exec("GRANT ALL PRIVILEGES ON `$db`.* TO `$user`@`$host`");
        $this->pdo->exec('FLUSH PRIVILEGES');
        return true;
    }

    public function revokeAll($db, $user, $host = 'localhost') {
        $this->quoteIdentifiers($db, $user);
        $this->pdo->exec("REVOKE ALL PRIVILEGES ON `$db`.* FROM `$user`@`$host`");
        return true;
    }

    public function hasAccess($db, $user, $host = 'localhost') {
        try {
            $stmt = $this->pdo->prepare("SHOW GRANTS FOR `$user`@`$host`");
            $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $grant) {
            if (preg_match('/ON `?([^`.]+)`?\.[*]/', $grant, $m) && $m[1] === $db) {
                return true;
            }
        }
        return false;
    }

    private function revokeAllFromDb($db) {
        $this->quoteIdentifiers($db);
        $users = $this->usersWithAccess();
        if (isset($users[$db])) {
            foreach ($users[$db] as $u) {
                $this->pdo->exec("REVOKE ALL PRIVILEGES ON `$db`.* FROM `{$u['user']}`@`{$u['host']}`");
            }
        }
    }

    private function usersWithAccess() {
        $out = [];
        foreach ($this->pdo->query('SELECT User, Host FROM mysql.user WHERE User <> \'\'') as $row) {
            if (preg_match('/^(root|mysql\.|sys\.)/', $row['User'])) continue;
            try {
                $stmt = $this->pdo->prepare("SHOW GRANTS FOR `{$row['User']}`@`{$row['Host']}`");
                $stmt->execute();
            } catch (PDOException $e) {
                continue;
            }
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $grant) {
                if (preg_match('/ON `?([^`.]+)`?\.[*]/', $grant, $m)) {
                    $out[$m[1]][] = ['user' => $row['User'], 'host' => $row['Host']];
                }
            }
        }
        return $out;
    }

    /* ---------------- Database Services ---------------- */

    public function currentAdmin() {
        $row = $this->pdo->query('SELECT CURRENT_USER() AS cu')->fetch();
        return (string)($row['cu'] ?? '');
    }

    public function changeAdminPassword($password) {
        if (strlen((string)$password) < 8) {
            throw new RuntimeException('Password must be at least 8 characters.');
        }
        $cu = $this->currentAdmin();
        $pos = strrpos($cu, '@');
        if ($pos === false) {
            throw new RuntimeException('Unable to detect the MySQL administrator account.');
        }
        $u = trim(substr($cu, 0, $pos), "'`");
        $h = trim(substr($cu, $pos + 1), "'`");
        $stmt = $this->pdo->prepare('ALTER USER ?@? IDENTIFIED BY ?');
        $stmt->execute([$u, $h, $password]);
        $this->pdo->exec('FLUSH PRIVILEGES');
        return [$u, $h];
    }

    public function renameDatabase($old, $new) {
        if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/', $old) || !preg_match('/^[a-zA-Z0-9_]{1,64}$/', $new)) {
            throw new RuntimeException('Database names may only contain letters, numbers and underscores.');
        }
        if (in_array(strtolower($old), self::$systemDbs) || in_array(strtolower($new), self::$systemDbs)) {
            throw new RuntimeException('System databases cannot be renamed.');
        }
        if ($old === $new) return true;
        $chk = $this->pdo->prepare('SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name = ?');
        $chk->execute([$new]);
        if ((int)$chk->fetchColumn() > 0) {
            throw new RuntimeException('Database "' . $new . '" already exists.');
        }
        $chk->execute([$old]);
        if ((int)$chk->fetchColumn() === 0) {
            throw new RuntimeException('Database "' . $old . '" does not exist.');
        }
        $users = $this->usersWithAccess();
        $grants = $users[$old] ?? [];
        $tables = $this->pdo->query("SHOW TABLES FROM `$old`")->fetchAll(PDO::FETCH_COLUMN);
        $this->pdo->exec("CREATE DATABASE `$new` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $moved = [];
        try {
            foreach ($tables as $t) {
                $this->pdo->exec("RENAME TABLE `$old`.`$t` TO `$new`.`$t`");
                $moved[] = $t;
            }
        } catch (Exception $e) {
            foreach (array_reverse($moved) as $t) {
                try { $this->pdo->exec("RENAME TABLE `$new`.`$t` TO `$old`.`$t`"); } catch (Exception $e2) {}
            }
            try { $this->pdo->exec("DROP DATABASE IF EXISTS `$new`"); } catch (Exception $e2) {}
            throw new RuntimeException('Rename failed: ' . $e->getMessage());
        }
        $this->pdo->exec("DROP DATABASE `$old`");
        foreach ($grants as $g) {
            $gu = str_replace('`', '``', $g['user']);
            $gh = str_replace('`', '``', $g['host']);
            try {
                $this->pdo->exec("GRANT ALL PRIVILEGES ON `$new`.* TO `$gu`@`$gh`");
                $this->pdo->exec("REVOKE ALL PRIVILEGES ON `$old`.* FROM `$gu`@`$gh`");
            } catch (Exception $e) {}
        }
        $this->pdo->exec('FLUSH PRIVILEGES');
        return true;
    }

    public function updateUser($user, $host, $newUser = '', $newPass = '') {
        if (!preg_match('/^[a-zA-Z0-9_]{1,32}$/', $user)) {
            throw new RuntimeException('Invalid user name.');
        }
        $host = $host === '' ? 'localhost' : $host;
        $newUser = trim((string)$newUser);
        if ($newUser === '') $newUser = $user;
        if (!preg_match('/^[a-zA-Z0-9_]{1,32}$/', $newUser)) {
            throw new RuntimeException('User names may only contain letters, numbers and underscores.');
        }
        $newPass = (string)$newPass;
        if ($newPass !== '' && strlen($newPass) < 8) {
            throw new RuntimeException('Password must be at least 8 characters.');
        }
        if ($newUser !== $user) {
            $chk = $this->pdo->prepare('SELECT COUNT(*) FROM mysql.user WHERE User = ? AND Host = ?');
            $chk->execute([$newUser, $host]);
            if ((int)$chk->fetchColumn() > 0) {
                throw new RuntimeException('User "' . $newUser . '@' . $host . '" already exists.');
            }
            $stmt = $this->pdo->prepare('RENAME USER ?@? TO ?@?');
            $stmt->execute([$user, $host, $newUser, $host]);
        }
        if ($newPass !== '') {
            $stmt = $this->pdo->prepare('ALTER USER ?@? IDENTIFIED BY ?');
            $stmt->execute([$newUser, $host, $newPass]);
        }
        $this->pdo->exec('FLUSH PRIVILEGES');
        return true;
    }

    public function processList() {
        $rows = [];
        foreach ($this->pdo->query('SHOW FULL PROCESSLIST') as $r) {
            $rows[] = [
                'id'      => $r['Id'] ?? '',
                'user'    => $r['User'] ?? '',
                'host'    => $r['Host'] ?? '',
                'db'      => $r['db'] ?? '',
                'command' => $r['Command'] ?? '',
                'time'    => $r['Time'] ?? '',
                'state'   => $r['State'] ?? '',
                'info'    => $r['Info'] ?? '',
            ];
        }
        return $rows;
    }

    /* ---------------- Remote MySQL Access ---------------- */

    /**
     * Return all user@host rows where host is not 'localhost' and not '127.0.0.1'.
     * These represent users permitted to connect from remote hosts.
     */
    public function listRemoteHosts() {
        $rows = [];
        $stmt = $this->pdo->query(
            "SELECT User, Host FROM mysql.user WHERE User <> '' AND Host NOT IN ('localhost','127.0.0.1') ORDER BY User, Host"
        );
        foreach ($stmt->fetchAll() as $row) {
            if (preg_match('/^(root|mysql\.|sys\.)/', $row['User'])) continue;
            $rows[] = ['user' => $row['User'], 'host' => $row['Host']];
        }
        return $rows;
    }

    /**
     * Grant remote access: create (or update) a user entry for the given $host.
     * If the user already exists at 'localhost', the password is kept the same by
     * creating the remote entry IDENTIFIED BY the supplied password (which must be
     * provided by the caller).
     */
    public function addRemoteHost($user, $host, $password) {
        if (!preg_match('/^[a-zA-Z0-9_]{1,32}$/', $user)) {
            throw new RuntimeException('Invalid user name.');
        }
        if (!preg_match('/^[a-zA-Z0-9_%.\-]{1,253}$/', $host) || $host === 'localhost') {
            throw new RuntimeException('Invalid remote host. Use an IP address, hostname, or % for any.');
        }
        if (strlen($password) < 6) {
            throw new RuntimeException('Password must be at least 6 characters.');
        }
        $stmt = $this->pdo->prepare("CREATE USER IF NOT EXISTS ?@? IDENTIFIED BY ?");
        $stmt->execute([$user, $host, $password]);
        $this->pdo->exec('FLUSH PRIVILEGES');
        return true;
    }

    /**
     * Remove remote access for a specific user@host combination.
     */
    public function removeRemoteHost($user, $host) {
        if (!preg_match('/^[a-zA-Z0-9_]{1,32}$/', $user)) {
            throw new RuntimeException('Invalid user name.');
        }
        if ($host === 'localhost' || $host === '127.0.0.1') {
            throw new RuntimeException('Cannot remove the localhost entry via Remote MySQL Access.');
        }
        $stmt = $this->pdo->prepare("DROP USER IF EXISTS ?@?");
        $stmt->execute([$user, $host]);
        $this->pdo->exec('FLUSH PRIVILEGES');
        return true;
    }

    private function quoteIdentifiers($db, $user = null) {
        if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/', $db)) {
            throw new RuntimeException('Invalid database name');
        }
        if ($user !== null && !preg_match('/^[a-zA-Z0-9_]{1,32}$/', $user)) {
            throw new RuntimeException('Invalid user name');
        }
    }
}