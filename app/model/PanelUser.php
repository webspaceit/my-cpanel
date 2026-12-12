<?php
class PanelUser {
    private $pdo;

    public function __construct($db = null) {
        $db = $db ?: Database::getInstance();
        $this->pdo = $db->getConnection();
    }

    public static function ensureTables($db = null) {
        $pdo = ($db ?: Database::getInstance())->getConnection();
        $pdo->exec("CREATE TABLE IF NOT EXISTS panel_users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(191) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(191) NOT NULL DEFAULT '',
            email VARCHAR(191) NOT NULL DEFAULT '',
            role ENUM('admin','reseller','user') NOT NULL DEFAULT 'user',
            owner_id INT NULL,
            last_login_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Migrate older installs that predate the email column.
        try {
            $pdo->exec("ALTER TABLE panel_users ADD COLUMN email VARCHAR(191) NOT NULL DEFAULT '' AFTER full_name");
        } catch (Throwable $e) {
            // Column already exists (or unsupported); safe to ignore.
        }

        // Migrate older installs to the reseller-aware role list.
        try {
            $pdo->exec("ALTER TABLE panel_users MODIFY COLUMN role ENUM('admin','reseller','user') NOT NULL DEFAULT 'user'");
        } catch (Throwable $e) {
            // Safe to ignore.
        }

        // Owner (reseller) that created this account. NULL = owned by an admin.
        try {
            $pdo->exec("ALTER TABLE panel_users ADD COLUMN owner_id INT NULL AFTER role");
        } catch (Throwable $e) {
            // Column already exists; safe to ignore.
        }

        $count = (int)$pdo->query("SELECT COUNT(*) FROM panel_users")->fetchColumn();
        if ($count === 0) {
            $stmt = $pdo->prepare("INSERT INTO panel_users (username, password_hash, full_name, role) VALUES (?, ?, ?, 'admin')");
            $stmt->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'Administrator']);
        }
    }

    public function verify($username, $password) {
        $stmt = $this->pdo->prepare("SELECT * FROM panel_users WHERE username = ?");
        $stmt->execute([strtolower(trim($username))]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($password, $row['password_hash'])) {
            return false;
        }
        return $row;
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM panel_users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: false;
    }

    public function touchLogin($id) {
        $stmt = $this->pdo->prepare("UPDATE panel_users SET last_login_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function changePassword($id, $newPassword) {
        $stmt = $this->pdo->prepare("UPDATE panel_users SET password_hash = ? WHERE id = ?");
        $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $id]);
        return $stmt->rowCount();
    }

    /**
     * List panel users. When $ownerId is given, only accounts owned by that
     * reseller are returned. Admins pass null to see everyone.
     */
    public function listAll($ownerId = null) {
        $sql = "SELECT pu.id, pu.username, pu.full_name, pu.email, pu.role, pu.owner_id,
                       pu.last_login_at, pu.created_at, o.username AS owner_name
                FROM panel_users pu
                LEFT JOIN panel_users o ON o.id = pu.owner_id";
        $args = [];
        if ($ownerId !== null) {
            $sql .= " WHERE pu.owner_id = ?";
            $args[] = (int)$ownerId;
        }
        $sql .= " ORDER BY pu.id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($args);
        return $stmt->fetchAll();
    }

    public function create($username, $password, $fullName = '', $email = '', $role = 'user', $ownerId = null) {
        $username = strtolower(trim($username));
        if ($username === '' || strlen($password) < 8) return false;
        if (!in_array($role, ['admin', 'reseller', 'user'], true)) $role = 'user';
        $stmt = $this->pdo->prepare("INSERT INTO panel_users (username, password_hash, full_name, email, role, owner_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName, $email, $role, $ownerId !== null ? (int)$ownerId : null]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateProfile($id, $fullName, $email, $role = null, $username = null) {
        $fields = ['full_name = ?', 'email = ?'];
        $values = [$fullName, $email];
        if ($role !== null && in_array($role, ['admin', 'reseller', 'user'], true)) {
            $fields[] = 'role = ?';
            $values[] = $role;
        }
        if ($username !== null && trim($username) !== '') {
            $fields[] = 'username = ?';
            $values[] = strtolower(trim($username));
        }
        $values[] = $id;
        $stmt = $this->pdo->prepare('UPDATE panel_users SET ' . implode(', ', $fields) . ' WHERE id = ?');
        $stmt->execute($values);
        return $stmt->rowCount();
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM panel_users WHERE id = ? AND role != 'admin'");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }
}
