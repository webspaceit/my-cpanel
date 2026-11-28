<?php
class FtpAccount {
    private $pdo;

    public function __construct($db = null) {
        $db = $db ?: Database::getInstance();
        $this->pdo = $db->getConnection();
    }

    public static function ensureTables() {
        $pdo = Database::getInstance()->getConnection();
        $pdo->exec("CREATE TABLE IF NOT EXISTS ftp_accounts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(191) NOT NULL,
            domain VARCHAR(191) NOT NULL,
            home_path VARCHAR(255) NOT NULL DEFAULT '/',
            quota_mb INT NOT NULL DEFAULT 100,
            enabled TINYINT(1) NOT NULL DEFAULT 1,
            password_hash VARCHAR(255) NOT NULL,
            ftp_hash VARCHAR(255) NOT NULL DEFAULT '',
            last_connected_at DATETIME NULL,
            last_ip VARCHAR(64) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_ftp_user (username, domain)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        try { $pdo->exec("ALTER TABLE ftp_accounts ADD COLUMN ftp_hash VARCHAR(255) NOT NULL DEFAULT '' AFTER password_hash"); } catch (Throwable $e) {}
        $pdo->exec("CREATE TABLE IF NOT EXISTS ftp_sessions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            account_id INT NOT NULL,
            ip VARCHAR(64) NOT NULL,
            port INT NOT NULL DEFAULT 21,
            client VARCHAR(191) NOT NULL,
            started_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            last_active_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function all() {
        return $this->pdo->query("SELECT * FROM ftp_accounts ORDER BY domain, username")->fetchAll();
    }

    public function get($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM ftp_accounts WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: false;
    }

    public function getByUser($username, $domain) {
        $stmt = $this->pdo->prepare("SELECT * FROM ftp_accounts WHERE username = ? AND domain = ?");
        $stmt->execute([$username, $domain]);
        return $stmt->fetch() ?: false;
    }

    public function create($username, $domain, $password, $homePath = '/', $quota = 100) {
        $stmt = $this->pdo->prepare("INSERT INTO ftp_accounts
            (username, domain, home_path, quota_mb, enabled, password_hash, ftp_hash)
            VALUES (?, ?, ?, ?, 1, ?, ?)");
        $stmt->execute([$username, $domain, $homePath, (int)$quota, password_hash($password, PASSWORD_DEFAULT), self::ftpHash($password)]);
        return (int)$this->pdo->lastInsertId();
    }

    public static function ftpHash($password) {
        return crypt((string)$password, '$6$rounds=5000$' . bin2hex(random_bytes(8)) . '$');
    }

    public function syncSystem() {
        if (!Host::hasHelper()) return ['ok' => false, 'message' => 'FTP engine not installed'];
        $users = [];
        foreach ($this->all() as $a) {
            if (empty($a['enabled']) || empty($a['ftp_hash'])) continue;
            $home = '/var/www/' . $a['domain'] . '/' . ltrim($a['home_path'], '/');
            $real = realpath($home) ?: $home;
            if (!str_starts_with($real, '/var/www/' . $a['domain'])) $real = '/var/www/' . $a['domain'];
            if (!is_dir($real)) @mkdir($real, 0775, true);
            $users[] = [
                'user' => $a['username'] . '@' . $a['domain'],
                'hash' => $a['ftp_hash'],
                'home' => $real,
            ];
        }
        $out = Host::priv(['ftp-sync'], json_encode(['users' => $users]), 60);
        return ['ok' => $out['ok'], 'message' => $out['output']];
    }

    public function update($id, $fields) {
        $sets = [];
        $vals = [];
        foreach (['enabled' => 'enabled', 'quota_mb' => 'quota_mb', 'home_path' => 'home_path'] as $col) {
            if (array_key_exists($col, $fields)) {
                $sets[] = "$col = ?";
                $vals[] = $fields[$col];
            }
        }
        if (!empty($fields['password'])) {
            $sets[] = "password_hash = ?";
            $vals[] = password_hash($fields['password'], PASSWORD_DEFAULT);
            $sets[] = "ftp_hash = ?";
            $vals[] = self::ftpHash($fields['password']);
        }
        if (!$sets) return 0;
        $vals[] = $id;
        $stmt = $this->pdo->prepare("UPDATE ftp_accounts SET " . implode(', ', $sets) . " WHERE id = ?");
        $stmt->execute($vals);
        return $stmt->rowCount();
    }

    public function delete($id) {
        $this->pdo->prepare("DELETE FROM ftp_sessions WHERE account_id = ?")->execute([$id]);
        $stmt = $this->pdo->prepare("DELETE FROM ftp_accounts WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }

    public function recordConnect($id, $ip) {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare("UPDATE ftp_accounts SET last_connected_at = ?, last_ip = ? WHERE id = ?");
        $stmt->execute([$now, $ip, $id]);
    }

    public function activeSessions() {
        return $this->pdo->query(
            "SELECT s.id AS session_id, s.account_id, s.ip, s.port, s.client, s.started_at, s.last_active_at,
                    a.username, a.domain
             FROM ftp_sessions s
             LEFT JOIN ftp_accounts a ON a.id = s.account_id
             ORDER BY s.started_at DESC"
        )->fetchAll();
    }

    public function connect($id, $ip, $client) {
        $stmt = $this->pdo->prepare("INSERT INTO ftp_sessions (account_id, ip, port, client) VALUES (?, ?, 21, ?)");
        $stmt->execute([$id, $ip, $client]);
        $sessionId = (int)$this->pdo->lastInsertId();
        $this->recordConnect($id, $ip);
        return $sessionId;
    }

    public function disconnect($sessionId) {
        $stmt = $this->pdo->prepare("DELETE FROM ftp_sessions WHERE id = ?");
        $stmt->execute([$sessionId]);
        return $stmt->rowCount();
    }
}