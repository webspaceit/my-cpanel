<?php
class HostingPlan {
    private $pdo;

    public function __construct($db = null) {
        $db = $db ?: Database::getInstance();
        $this->pdo = $db->getConnection();
        self::ensureTables($db);
    }

    public static function ensureTables($db = null) {
        $pdo = ($db ?: Database::getInstance())->getConnection();
        $pdo->exec("CREATE TABLE IF NOT EXISTS hosting_plans (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(191) NOT NULL,
            disk_mb INT NOT NULL DEFAULT 1024,
            bandwidth_mb INT NOT NULL DEFAULT 10240,
            domains INT NOT NULL DEFAULT 0,
            subdomains INT NOT NULL DEFAULT 0,
            emails INT NOT NULL DEFAULT 0,
            databases_count INT NOT NULL DEFAULT 0,
            ftp_accounts INT NOT NULL DEFAULT 0,
            feature_set VARCHAR(191) NOT NULL DEFAULT '',
            settings TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        // migrate: settings column
        try {
            $cols = $pdo->query("SHOW COLUMNS FROM hosting_plans LIKE 'settings'")->fetchAll();
            if (empty($cols)) {
                $pdo->exec("ALTER TABLE hosting_plans ADD COLUMN settings TEXT NULL");
            }
        } catch (\Throwable $e) { /* ignore */ }
    }

    public function listAll() {
        $stmt = $this->pdo->query("SELECT * FROM hosting_plans ORDER BY id");
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM hosting_plans WHERE id = ?");
        $stmt->execute([(int)$id]);
        return $stmt->fetch() ?: false;
    }

    public function create($data) {
        $settings = $data['settings'] ?? null;
        if (is_array($settings)) $settings = json_encode($settings, JSON_UNESCAPED_SLASHES);
        $stmt = $this->pdo->prepare("INSERT INTO hosting_plans (name, disk_mb, bandwidth_mb, domains, subdomains, emails, databases_count, ftp_accounts, feature_set, settings) VALUES (?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            trim($data['name'] ?? ''),
            (int)($data['disk_mb'] ?? 1024),
            (int)($data['bandwidth_mb'] ?? 10240),
            (int)($data['domains'] ?? 0),
            (int)($data['subdomains'] ?? 0),
            (int)($data['emails'] ?? 0),
            (int)($data['databases_count'] ?? 0),
            (int)($data['ftp_accounts'] ?? 0),
            trim($data['feature_set'] ?? ''),
            $settings,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update($id, $data) {
        $settings = $data['settings'] ?? null;
        if (is_array($settings)) $settings = json_encode($settings, JSON_UNESCAPED_SLASHES);
        $stmt = $this->pdo->prepare("UPDATE hosting_plans SET name=?, disk_mb=?, bandwidth_mb=?, domains=?, subdomains=?, emails=?, databases_count=?, ftp_accounts=?, feature_set=?, settings=? WHERE id=?");
        $stmt->execute([
            trim($data['name'] ?? ''),
            (int)($data['disk_mb'] ?? 1024),
            (int)($data['bandwidth_mb'] ?? 10240),
            (int)($data['domains'] ?? 0),
            (int)($data['subdomains'] ?? 0),
            (int)($data['emails'] ?? 0),
            (int)($data['databases_count'] ?? 0),
            (int)($data['ftp_accounts'] ?? 0),
            trim($data['feature_set'] ?? ''),
            $settings,
            (int)$id,
        ]);
        return $stmt->rowCount();
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM hosting_plans WHERE id = ?");
        $stmt->execute([(int)$id]);
        return $stmt->rowCount();
    }
}