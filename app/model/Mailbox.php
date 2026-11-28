<?php
class Mailbox {
    private $pdo;

    public function __construct($db = null) {
        $db = $db ?: Database::getInstance();
        $this->pdo = $db->getConnection();
    }

    public static function ensureTables($db = null) {
        $pdo = ($db ?: Database::getInstance())->getConnection();

        $pdo->exec("CREATE TABLE IF NOT EXISTS mailboxes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            local_part VARCHAR(191) NOT NULL,
            domain VARCHAR(191) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            mail_hash VARCHAR(255) NOT NULL DEFAULT '',
            quota_mb INT NOT NULL DEFAULT 100,
            enabled TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_box (local_part, domain)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        try { $pdo->exec("ALTER TABLE mailboxes ADD COLUMN mail_hash VARCHAR(255) NOT NULL DEFAULT '' AFTER password_hash"); } catch (Throwable $e) {}

        $pdo->exec("CREATE TABLE IF NOT EXISTS mail_aliases (
            id INT AUTO_INCREMENT PRIMARY KEY,
            local_part VARCHAR(191) NOT NULL,
            domain VARCHAR(191) NOT NULL,
            destination VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_alias (local_part, domain)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS mail_autoresponders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            local_part VARCHAR(191) NOT NULL,
            domain VARCHAR(191) NOT NULL,
            subject VARCHAR(255) NOT NULL DEFAULT 'Out of Office',
            body TEXT NOT NULL,
            enabled TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_ar (local_part, domain)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS mail_filters (
            id INT AUTO_INCREMENT PRIMARY KEY,
            mailbox_id INT NOT NULL,
            name VARCHAR(191) NOT NULL,
            `condition` VARCHAR(255) NOT NULL,
            action VARCHAR(255) NOT NULL,
            enabled TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS mail_mailing_lists (
            id INT AUTO_INCREMENT PRIMARY KEY,
            list_name VARCHAR(191) NOT NULL,
            domain VARCHAR(191) NOT NULL,
            description VARCHAR(255) NOT NULL DEFAULT '',
            members TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_ml (list_name, domain)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS mail_mx_entries (
            id INT AUTO_INCREMENT PRIMARY KEY,
            domain VARCHAR(191) NOT NULL,
            priority INT NOT NULL DEFAULT 10,
            destination VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS mail_default_addresses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            domain VARCHAR(191) NOT NULL,
            action ENUM('discard','forward','fail') NOT NULL DEFAULT 'fail',
            forward_to VARCHAR(255) NOT NULL DEFAULT '',
            UNIQUE KEY uniq_da (domain)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $count = (int)$pdo->query("SELECT COUNT(*) FROM mailboxes")->fetchColumn();
        if ($count === 0 && getenv('PANEL_DEMO') !== '0') {
            $pdo->exec("INSERT INTO mailboxes (local_part, domain, password_hash, mail_hash, quota_mb) VALUES
                ('admin', 'cpanel.local', '" . password_hash('admin123', PASSWORD_DEFAULT) . "', '" . self::dovecotHash('admin123') . "', 100)");
            $pdo->exec("INSERT INTO mail_aliases (local_part, domain, destination) VALUES
                ('support', 'cpanel.local', 'admin@cpanel.local')");
        }
    }

    /* ==================== Mailboxes ==================== */

    public function getAll() {
        return $this->pdo->query("SELECT * FROM mailboxes ORDER BY domain, local_part")->fetchAll();
    }

    public function getByAddress($address) {
        $address = strtolower(trim($address));
        $parts = explode('@', $address, 2);
        if (count($parts) !== 2) return false;
        $stmt = $this->pdo->prepare("SELECT * FROM mailboxes WHERE lower(local_part)=? AND lower(domain)=?");
        $stmt->execute([$parts[0], $parts[1]]);
        return $stmt->fetch() ?: false;
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM mailboxes WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: false;
    }

    public function create($data) {
        $stmt = $this->pdo->prepare("INSERT INTO mailboxes (local_part, domain, password_hash, mail_hash, quota_mb, enabled)
            VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            strtolower(trim($data['local_part'])),
            strtolower(trim($data['domain'])),
            password_hash($data['password'], PASSWORD_DEFAULT),
            self::dovecotHash($data['password']),
            (int)($data['quota_mb'] ?? 100),
            !empty($data['enabled']) ? 1 : 0
        ]);
        return $this->pdo->lastInsertId();
    }

    /** Dovecot-compatible SHA512-CRYPT hash. */
    public static function dovecotHash($password) {
        $salt = '$6$rounds=5000$' . bin2hex(random_bytes(8)) . '$';
        $hash = crypt((string)$password, $salt);
        return '{SHA512-CRYPT}' . $hash;
    }

    public function changePassword($id, $password) {
        $stmt = $this->pdo->prepare("UPDATE mailboxes SET password_hash=?, mail_hash=? WHERE id=?");
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT), self::dovecotHash($password), $id]);
        return $stmt->rowCount();
    }

    public function setQuota($id, $quota_mb) {
        $stmt = $this->pdo->prepare("UPDATE mailboxes SET quota_mb=? WHERE id=?");
        $stmt->execute([(int)$quota_mb, $id]);
        return $stmt->rowCount();
    }

    public function setEnabled($id, $enabled) {
        $stmt = $this->pdo->prepare("UPDATE mailboxes SET enabled=? WHERE id=?");
        $stmt->execute([$enabled ? 1 : 0, $id]);
        return $stmt->rowCount();
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM mailboxes WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }

    public function deleteLocalMail($id) {
        $box = $this->getById($id);
        if ($box) {
            $dir = DATA_DIR . '/mail/' . $box['domain'] . '/' . $box['local_part'];
            $this->rmdirRecursive($dir);
        }
    }

    /** Compute disk usage for the real Maildir (or the local demo store). */
    public function diskUsage($id) {
        $box = $this->getById($id);
        if (!$box) return 0;
        $dir = '/var/mail/vhosts/' . $box['domain'] . '/' . $box['local_part'];
        if (!is_dir($dir)) {
            $dir = DATA_DIR . '/mail/' . $box['domain'] . '/' . $box['local_part'];
        }
        if (!is_dir($dir)) return 0;
        $bytes = 0;
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile()) $bytes += $f->getSize();
        }
        return $bytes;
    }

    private function rmdirRecursive($dir) {
        if (!is_dir($dir)) return;
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $f) {
            $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        @rmdir($dir);
    }

    /* ==================== Aliases / Forwarders ==================== */

    public function getAliases() {
        return $this->pdo->query("SELECT * FROM mail_aliases ORDER BY domain, local_part")->fetchAll();
    }

    public function findAlias($address) {
        $address = strtolower(trim($address));
        $parts = explode('@', $address, 2);
        if (count($parts) !== 2) return false;
        $stmt = $this->pdo->prepare("SELECT destination FROM mail_aliases WHERE lower(local_part)=? AND lower(domain)=?");
        $stmt->execute([$parts[0], $parts[1]]);
        $row = $stmt->fetch();
        return $row ? $row['destination'] : false;
    }

    public function addAlias($data) {
        $stmt = $this->pdo->prepare("INSERT INTO mail_aliases (local_part, domain, destination) VALUES (?, ?, ?)");
        $stmt->execute([
            strtolower(trim($data['local_part'])),
            strtolower(trim($data['domain'])),
            trim($data['destination'])
        ]);
        return $this->pdo->lastInsertId();
    }

    public function deleteAlias($id) {
        $stmt = $this->pdo->prepare("DELETE FROM mail_aliases WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }

    /* ==================== Autoresponders ==================== */

    public function getAutoresponders() {
        return $this->pdo->query("SELECT * FROM mail_autoresponders ORDER BY domain, local_part")->fetchAll();
    }

    public function getAutoresponder($local, $domain) {
        $stmt = $this->pdo->prepare("SELECT * FROM mail_autoresponders WHERE local_part=? AND domain=?");
        $stmt->execute([strtolower($local), strtolower($domain)]);
        return $stmt->fetch() ?: false;
    }

    public function saveAutoresponder($data) {
        $local  = strtolower(trim($data['local_part']));
        $domain = strtolower(trim($data['domain']));
        $stmt = $this->pdo->prepare(
            "INSERT INTO mail_autoresponders (local_part, domain, subject, body, enabled)
             VALUES (?, ?, ?, ?, 1)
             ON DUPLICATE KEY UPDATE subject=VALUES(subject), body=VALUES(body), enabled=1"
        );
        $stmt->execute([$local, $domain, trim($data['subject']), trim($data['body'])]);
        return $this->pdo->lastInsertId() ?: true;
    }

    public function deleteAutoresponder($id) {
        $stmt = $this->pdo->prepare("DELETE FROM mail_autoresponders WHERE id=?");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }

    /* ==================== Email Filters ==================== */

    public function getFilters($mailbox_id = null) {
        if ($mailbox_id !== null) {
            $stmt = $this->pdo->prepare("SELECT * FROM mail_filters WHERE mailbox_id=? ORDER BY id");
            $stmt->execute([(int)$mailbox_id]);
            return $stmt->fetchAll();
        }
        return $this->pdo->query("SELECT f.*, CONCAT(m.local_part,'@',m.domain) AS mailbox_address
            FROM mail_filters f LEFT JOIN mailboxes m ON m.id=f.mailbox_id ORDER BY f.id")->fetchAll();
    }

    public function addFilter($data) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO mail_filters (mailbox_id, name, `condition`, action, enabled)
             VALUES (?, ?, ?, ?, 1)"
        );
        $stmt->execute([
            (int)$data['mailbox_id'],
            trim($data['name']),
            trim($data['condition']),
            trim($data['action'])
        ]);
        return $this->pdo->lastInsertId();
    }

    public function deleteFilter($id) {
        $stmt = $this->pdo->prepare("DELETE FROM mail_filters WHERE id=?");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }

    /* ==================== Mailing Lists ==================== */

    public function getMailingLists() {
        return $this->pdo->query("SELECT * FROM mail_mailing_lists ORDER BY domain, list_name")->fetchAll();
    }

    public function findMailingList($list_name, $domain) {
        $stmt = $this->pdo->prepare("SELECT id FROM mail_mailing_lists WHERE lower(list_name)=? AND lower(domain)=?");
        $stmt->execute([strtolower(trim($list_name)), strtolower(trim($domain))]);
        return $stmt->fetch() ?: false;
    }

    public function addMailingList($data) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO mail_mailing_lists (list_name, domain, description, members)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([
            strtolower(trim($data['list_name'])),
            strtolower(trim($data['domain'])),
            trim($data['description'] ?? ''),
            trim($data['members'] ?? '')
        ]);
        return $this->pdo->lastInsertId();
    }

    public function updateMailingListMembers($id, $members) {
        $stmt = $this->pdo->prepare("UPDATE mail_mailing_lists SET members=? WHERE id=?");
        $stmt->execute([trim($members), (int)$id]);
        return $stmt->rowCount();
    }

    public function deleteMailingList($id) {
        $stmt = $this->pdo->prepare("DELETE FROM mail_mailing_lists WHERE id=?");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }

    /* ==================== MX Entries ==================== */

    public function getMxEntries($domain = null) {
        if ($domain) {
            $stmt = $this->pdo->prepare("SELECT * FROM mail_mx_entries WHERE domain=? ORDER BY priority");
            $stmt->execute([$domain]);
            return $stmt->fetchAll();
        }
        return $this->pdo->query("SELECT * FROM mail_mx_entries ORDER BY domain, priority")->fetchAll();
    }

    public function addMxEntry($data) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO mail_mx_entries (domain, priority, destination) VALUES (?, ?, ?)"
        );
        $stmt->execute([
            strtolower(trim($data['domain'])),
            (int)($data['priority'] ?? 10),
            strtolower(trim($data['destination']))
        ]);
        return $this->pdo->lastInsertId();
    }

    public function deleteMxEntry($id) {
        $stmt = $this->pdo->prepare("DELETE FROM mail_mx_entries WHERE id=?");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }

    /* ==================== Default Address ==================== */

    public function getDefaultAddresses() {
        return $this->pdo->query("SELECT * FROM mail_default_addresses ORDER BY domain")->fetchAll();
    }

    public function setDefaultAddress($domain, $action, $forward_to = '') {
        $stmt = $this->pdo->prepare(
            "INSERT INTO mail_default_addresses (domain, action, forward_to) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE action=VALUES(action), forward_to=VALUES(forward_to)"
        );
        $stmt->execute([strtolower(trim($domain)), $action, trim($forward_to)]);
        return true;
    }

    public function deleteDefaultAddress($id) {
        $stmt = $this->pdo->prepare("DELETE FROM mail_default_addresses WHERE id=?");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }
}
