<?php
class Domain {
    private $pdo;

    const TYPES = ['main', 'parked', 'addon', 'subdomain'];

    public function __construct($db = null) {
        $db = $db ?: Database::getInstance();
        $this->pdo = $db->getConnection();
    }

    public static function ensureTables($db = null) {
        $pdo = ($db ?: Database::getInstance())->getConnection();

        $pdo->exec("CREATE TABLE IF NOT EXISTS domains (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(191) NOT NULL UNIQUE,
            type ENUM('main','parked','addon','subdomain') NOT NULL DEFAULT 'parked',
            document_root VARCHAR(255) NOT NULL DEFAULT '',
            redirect_url VARCHAR(255) NOT NULL DEFAULT '',
            ip VARCHAR(64) NOT NULL DEFAULT '',
            ipv6 VARCHAR(128) NOT NULL DEFAULT '',
            enabled TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS domain_redirects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            source_domain VARCHAR(191) NOT NULL,
            source_path VARCHAR(255) NOT NULL DEFAULT '/',
            destination VARCHAR(512) NOT NULL,
            redirect_type ENUM('301','302') NOT NULL DEFAULT '301',
            www_redirect TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        /* Add the IP columns to older installs */
        $cols = $pdo->query("SHOW COLUMNS FROM domains")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('ip', $cols, true))   $pdo->exec("ALTER TABLE domains ADD COLUMN ip VARCHAR(64) NOT NULL DEFAULT ''");
        if (!in_array('ipv6', $cols, true)) $pdo->exec("ALTER TABLE domains ADD COLUMN ipv6 VARCHAR(128) NOT NULL DEFAULT ''");

        $count = (int)$pdo->query("SELECT COUNT(*) FROM domains")->fetchColumn();
        if ($count === 0 && getenv('PANEL_DEMO') !== '0') {
            $rootUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
            $pdo->prepare("INSERT INTO domains (name, type, document_root) VALUES ('cpanel.local', 'main', ?)")->execute([$rootUrl . '/']);
            $pdo->prepare("INSERT INTO domains (name, type, document_root, redirect_url) VALUES ('example.com', 'parked', '/', 'https://cpanel.local')")->execute();
        }
    }

    /* ==================== Core domain CRUD ==================== */

    public function getAll() {
        return $this->pdo->query(
            "SELECT * FROM domains ORDER BY FIELD(type,'main','subdomain','addon','parked'), name"
        )->fetchAll();
    }

    public function getByType($type) {
        $stmt = $this->pdo->prepare("SELECT * FROM domains WHERE type = ? ORDER BY name");
        $stmt->execute([$type]);
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM domains WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: false;
    }

    public function getByName($name) {
        $stmt = $this->pdo->prepare("SELECT * FROM domains WHERE lower(name)=?");
        $stmt->execute([strtolower(trim($name))]);
        return $stmt->fetch() ?: false;
    }

    public function countAll() {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM domains")->fetchColumn();
    }

    public function create($data) {
        $name     = strtolower(trim($data['name']));
        $type     = in_array($data['type'] ?? '', self::TYPES) ? $data['type'] : 'parked';
        $docRoot  = trim($data['document_root'] ?? '');
        $redirect = trim($data['redirect_url'] ?? '');

        if ($type === 'subdomain' && $docRoot === '') {
            $docRoot = '/var/www/' . $name . '/public_html';
        }
        if ($type !== 'addon' && $docRoot === '') {
            $docRoot = '/';
        }

        $enabled = array_key_exists('enabled', $data) ? (!empty($data['enabled']) ? 1 : 0) : 1;
        $stmt = $this->pdo->prepare(
            "INSERT INTO domains (name, type, document_root, redirect_url, enabled) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$name, $type, $docRoot, $redirect, $enabled]);
        return $this->pdo->lastInsertId();
    }

    public function update($id, $data) {
        $fields = [];
        $values = [];
        foreach (['name', 'type', 'document_root', 'redirect_url', 'ip', 'ipv6'] as $f) {
            if (array_key_exists($f, $data)) {
                $fields[] = "$f = ?";
                $values[] = $data[$f];
            }
        }
        if (array_key_exists('enabled', $data)) {
            $fields[] = "enabled = ?";
            $values[] = $data['enabled'] ? 1 : 0;
        }
        if (empty($fields)) return 0;
        $values[] = $id;
        $stmt = $this->pdo->prepare("UPDATE domains SET " . implode(', ', $fields) . " WHERE id = ?");
        $stmt->execute($values);
        return $stmt->rowCount();
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM domains WHERE id = ? AND type != 'main'");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }

    /** Make this domain the primary (main) domain. The old primary becomes an addon domain. */
    public function setPrimary($id) {
        $node = $this->getById($id);
        if (!$node) return false;
        if ($node['type'] === 'main') return true;
        $this->pdo->beginTransaction();
        try {
            $this->pdo->exec("UPDATE domains SET type = 'addon' WHERE type = 'main'");
            $stmt = $this->pdo->prepare("UPDATE domains SET type = 'main' WHERE id = ?");
            $stmt->execute([$id]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            return false;
        }
        return true;
    }

    /* ==================== Redirects ==================== */

    public function getRedirects() {
        return $this->pdo->query(
            "SELECT * FROM domain_redirects ORDER BY source_domain, source_path"
        )->fetchAll();
    }

    public function addRedirect($data) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO domain_redirects (source_domain, source_path, destination, redirect_type, www_redirect)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            strtolower(trim($data['source_domain'])),
            '/' . ltrim(trim($data['source_path'] ?? '/'), '/'),
            trim($data['destination']),
            in_array($data['redirect_type'] ?? '301', ['301','302']) ? $data['redirect_type'] : '301',
            empty($data['www_redirect']) ? 0 : 1,
        ]);
        return $this->pdo->lastInsertId();
    }

    public function deleteRedirect($id) {
        $stmt = $this->pdo->prepare("DELETE FROM domain_redirects WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }
}
