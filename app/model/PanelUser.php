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
            status ENUM('active','suspended') NOT NULL DEFAULT 'active',
            is_demo TINYINT(1) NOT NULL DEFAULT 0,
            demo_expires_at DATETIME NULL,
            email_suspended TINYINT(1) NOT NULL DEFAULT 0,
            shell_access TINYINT(1) NOT NULL DEFAULT 0,
            disk_quota_mb INT NOT NULL DEFAULT 0,
            bandwidth_used_mb INT NOT NULL DEFAULT 0,
            max_domains INT NOT NULL DEFAULT 0,
            max_emails INT NOT NULL DEFAULT 0,
            max_databases INT NOT NULL DEFAULT 0,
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

        try { $pdo->exec("ALTER TABLE panel_users ADD COLUMN status ENUM('active','suspended') NOT NULL DEFAULT 'active' AFTER last_login_at"); } catch (Throwable $e) {}
        try { $pdo->exec("ALTER TABLE panel_users ADD COLUMN is_demo TINYINT(1) NOT NULL DEFAULT 0 AFTER status"); } catch (Throwable $e) {}
        try { $pdo->exec("ALTER TABLE panel_users ADD COLUMN demo_expires_at DATETIME NULL AFTER is_demo"); } catch (Throwable $e) {}
        try { $pdo->exec("ALTER TABLE panel_users ADD COLUMN email_suspended TINYINT(1) NOT NULL DEFAULT 0 AFTER demo_expires_at"); } catch (Throwable $e) {}
        try { $pdo->exec("ALTER TABLE panel_users ADD COLUMN shell_access TINYINT(1) NOT NULL DEFAULT 0 AFTER email_suspended"); } catch (Throwable $e) {}
        try { $pdo->exec("ALTER TABLE panel_users ADD COLUMN disk_quota_mb INT NOT NULL DEFAULT 0 AFTER shell_access"); } catch (Throwable $e) {}
        try { $pdo->exec("ALTER TABLE panel_users ADD COLUMN bandwidth_used_mb INT NOT NULL DEFAULT 0 AFTER disk_quota_mb"); } catch (Throwable $e) {}
        try { $pdo->exec("ALTER TABLE panel_users ADD COLUMN max_domains INT NOT NULL DEFAULT 0 AFTER bandwidth_used_mb"); } catch (Throwable $e) {}
        try { $pdo->exec("ALTER TABLE panel_users ADD COLUMN max_emails INT NOT NULL DEFAULT 0 AFTER max_domains"); } catch (Throwable $e) {}
        try { $pdo->exec("ALTER TABLE panel_users ADD COLUMN max_databases INT NOT NULL DEFAULT 0 AFTER max_emails"); } catch (Throwable $e) {}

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
                       pu.last_login_at, pu.status, pu.is_demo, pu.demo_expires_at, pu.email_suspended,
                       pu.shell_access, pu.disk_quota_mb, pu.bandwidth_used_mb, pu.max_domains, pu.max_emails, pu.max_databases,
                       pu.created_at, o.username AS owner_name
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

    public function create($username, $password, $fullName = '', $email = '', $role = 'user', $ownerId = null, $status = 'active', $isDemo = 0, $demoExpires = null, $emailSuspended = 0) {
        $username = strtolower(trim($username));
        if ($username === '' || strlen($password) < 8) return false;
        if (!in_array($role, ['admin', 'reseller', 'user'], true)) $role = 'user';
        if (!in_array($status, ['active','suspended'], true)) $status = 'active';
        $stmt = $this->pdo->prepare("INSERT INTO panel_users (username, password_hash, full_name, email, role, owner_id, status, is_demo, demo_expires_at, email_suspended) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName, $email, $role, $ownerId !== null ? (int)$ownerId : null, $status, (int)$isDemo, $demoExpires, (int)$emailSuspended]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateProfile($id, $fullName, $email, $role = null, $username = null, $status = null, $isDemo = null, $demoExpires = null, $emailSuspended = null) {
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
        if ($status !== null && in_array($status, ['active','suspended'], true)) {
            $fields[] = 'status = ?';
            $values[] = $status;
        }
        if ($isDemo !== null) {
            $fields[] = 'is_demo = ?';
            $values[] = (int)$isDemo;
        }
        if ($demoExpires !== null) {
            $fields[] = 'demo_expires_at = ?';
            $values[] = $demoExpires === '' ? null : $demoExpires;
        }
        if ($emailSuspended !== null) {
            $fields[] = 'email_suspended = ?';
            $values[] = (int)$emailSuspended;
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

    public function setStatus($id, $status) {
        if (!in_array($status, ['active','suspended'], true)) return 0;
        $stmt = $this->pdo->prepare("UPDATE panel_users SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
        return $stmt->rowCount();
    }

    public function setEmailSuspended($id, $flag) {
        $stmt = $this->pdo->prepare("UPDATE panel_users SET email_suspended = ? WHERE id = ?");
        $stmt->execute([(int)$flag, $id]);
        return $stmt->rowCount();
    }

    public function setDemo($id, $isDemo, $expires = null) {
        $stmt = $this->pdo->prepare("UPDATE panel_users SET is_demo = ?, demo_expires_at = ? WHERE id = ?");
        $stmt->execute([(int)$isDemo, $expires === '' ? null : $expires, $id]);
        return $stmt->rowCount();
    }

    private function ownerClause($ownerId, &$sql, &$args) {
        if ($ownerId !== null) {
            $sql .= " AND pu.owner_id = ?";
            $args[] = (int)$ownerId;
        }
    }

    public function listByStatus($status, $ownerId = null) {
        $sql = "SELECT pu.id, pu.username, pu.full_name, pu.email, pu.role, pu.owner_id,
                       pu.last_login_at, pu.status, pu.is_demo, pu.demo_expires_at, pu.email_suspended,
                       pu.shell_access, pu.disk_quota_mb, pu.bandwidth_used_mb, pu.max_domains, pu.max_emails, pu.max_databases,
                       pu.created_at, o.username AS owner_name
                FROM panel_users pu
                LEFT JOIN panel_users o ON o.id = pu.owner_id
                WHERE pu.status = ?";
        $args = [$status];
        $this->ownerClause($ownerId, $sql, $args);
        $sql .= " ORDER BY pu.id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($args);
        return $stmt->fetchAll();
    }

    public function listDemo($ownerId = null) {
        $sql = "SELECT pu.id, pu.username, pu.full_name, pu.email, pu.role, pu.owner_id,
                       pu.last_login_at, pu.status, pu.is_demo, pu.demo_expires_at, pu.email_suspended,
                       pu.shell_access, pu.disk_quota_mb, pu.bandwidth_used_mb, pu.max_domains, pu.max_emails, pu.max_databases,
                       pu.created_at, o.username AS owner_name
                FROM panel_users pu
                LEFT JOIN panel_users o ON o.id = pu.owner_id
                WHERE pu.is_demo = 1";
        $args = [];
        $this->ownerClause($ownerId, $sql, $args);
        $sql .= " ORDER BY pu.id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($args);
        return $stmt->fetchAll();
    }

    public function listEmailSuspended($ownerId = null) {
        $sql = "SELECT pu.id, pu.username, pu.full_name, pu.email, pu.role, pu.owner_id,
                       pu.last_login_at, pu.status, pu.is_demo, pu.demo_expires_at, pu.email_suspended,
                       pu.shell_access, pu.disk_quota_mb, pu.bandwidth_used_mb, pu.max_domains, pu.max_emails, pu.max_databases,
                       pu.created_at, o.username AS owner_name
                FROM panel_users pu
                LEFT JOIN panel_users o ON o.id = pu.owner_id
                WHERE pu.email_suspended = 1";
        $args = [];
        $this->ownerClause($ownerId, $sql, $args);
        $sql .= " ORDER BY pu.id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($args);
        return $stmt->fetchAll();
    }

    public function bulkUpdate($ids, $data) {
        if (empty($ids)) return 0;
        $sets = [];
        $vals = [];
        if (isset($data['role']) && in_array($data['role'], ['admin','reseller','user'], true)) {
            $sets[] = 'role = ?'; $vals[] = $data['role'];
        }
        if (isset($data['status']) && in_array($data['status'], ['active','suspended'], true)) {
            $sets[] = 'status = ?'; $vals[] = $data['status'];
        }
        if (isset($data['email_suspended'])) {
            $sets[] = 'email_suspended = ?'; $vals[] = (int)$data['email_suspended'];
        }
        if (empty($sets)) return 0;
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = 'UPDATE panel_users SET ' . implode(', ', $sets) . ' WHERE id IN (' . $placeholders . ') AND role != "admin"';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge($vals, array_map('intval', $ids)));
        return $stmt->rowCount();
    }

    public function setShellAccess($id, $flag) {
        $stmt = $this->pdo->prepare("UPDATE panel_users SET shell_access = ? WHERE id = ?");
        $stmt->execute([(int)$flag, $id]);
        return $stmt->rowCount();
    }

    public function setQuota($id, $mb) {
        $stmt = $this->pdo->prepare("UPDATE panel_users SET disk_quota_mb = ? WHERE id = ?");
        $stmt->execute([(int)$mb, $id]);
        return $stmt->rowCount();
    }

    public function setLimits($id, $domains, $emails, $dbs) {
        $stmt = $this->pdo->prepare("UPDATE panel_users SET max_domains = ?, max_emails = ?, max_databases = ? WHERE id = ?");
        $stmt->execute([(int)$domains, (int)$emails, (int)$dbs, $id]);
        return $stmt->rowCount();
    }

    public function resetBandwidth($id) {
        $stmt = $this->pdo->prepare("UPDATE panel_users SET bandwidth_used_mb = 0 WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }

    public function changeOwner($id, $ownerId) {
        $stmt = $this->pdo->prepare("UPDATE panel_users SET owner_id = ? WHERE id = ? AND role != 'admin'");
        $stmt->execute([$ownerId !== null ? (int)$ownerId : null, $id]);
        return $stmt->rowCount();
    }
}
