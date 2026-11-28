<?php
class SslCert {
    private $pdo;

    public function __construct($db = null) {
        $db = $db ?: Database::getInstance();
        $this->pdo = $db->getConnection();
    }

    public static function ensureTables($db = null) {
        $pdo = ($db ?: Database::getInstance())->getConnection();
        $pdo->exec("CREATE TABLE IF NOT EXISTS ssl_certs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            domain_name VARCHAR(191) NOT NULL,
            issuer VARCHAR(255) NOT NULL DEFAULT '',
            valid_from DATETIME NULL,
            valid_to DATETIME NULL,
            cert_pem MEDIUMTEXT NOT NULL,
            key_pem MEDIUMTEXT NOT NULL,
            source ENUM('self-signed','custom') NOT NULL DEFAULT 'self-signed',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS ssl_private_keys (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(191) NOT NULL,
            key_pem MEDIUMTEXT NOT NULL,
            bits INT NOT NULL DEFAULT 2048,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS ssl_csrs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            domain_name VARCHAR(191) NOT NULL,
            csr_pem MEDIUMTEXT NOT NULL,
            key_pem MEDIUMTEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function list() {
        return $this->pdo->query("SELECT * FROM ssl_certs ORDER BY domain_name")->fetchAll();
    }

    public function generateKey($bits = 2048) {
        if (!function_exists('openssl_pkey_new')) throw new RuntimeException('PHP openssl extension is not available');
        $config = $this->opensslConfig();
        $opts = ['private_key_bits' => (int)$bits, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        if ($config) $opts['config'] = $config;
        $key = openssl_pkey_new($opts);
        if (!$key) throw new RuntimeException('Unable to generate key: ' . $this->opensslErrors());
        openssl_pkey_export($key, $pem, null, $config ? ['config' => $config] : []);
        return $pem;
    }

    public function saveKey($name, $pem, $bits = 2048) {
        $stmt = $this->pdo->prepare("INSERT INTO ssl_private_keys (name, key_pem, bits) VALUES (?, ?, ?)");
        $stmt->execute([trim($name), $pem, (int)$bits]);
        return (int)$this->pdo->lastInsertId();
    }

    public function listKeys() {
        return $this->pdo->query("SELECT id, name, bits, created_at, LENGTH(key_pem) AS key_size FROM ssl_private_keys ORDER BY id DESC")->fetchAll();
    }

    public function getKey($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM ssl_private_keys WHERE id = ?");
        $stmt->execute([(int)$id]);
        return $stmt->fetch() ?: false;
    }

    public function deleteKey($id) {
        $stmt = $this->pdo->prepare("DELETE FROM ssl_private_keys WHERE id = ?");
        $stmt->execute([(int)$id]);
        return $stmt->rowCount();
    }

    public function generateCsr($domain, $keyPem, $subject = []) {
        if (!function_exists('openssl_csr_new')) throw new RuntimeException('PHP openssl extension is not available');
        $config = $this->opensslConfig();
        $dn = [
            'commonName' => $domain,
            'organizationName' => $subject['org'] ?? 'Web Control Panel',
            'organizationalUnitName' => $subject['unit'] ?? 'Hosting',
            'countryName' => $subject['country'] ?? 'US',
            'stateOrProvinceName' => $subject['state'] ?? '',
            'localityName' => $subject['city'] ?? '',
            'emailAddress' => $subject['email'] ?? ('admin@' . $domain),
        ];
        $opts = $config ? ['config' => $config, 'digest_alg' => 'sha256'] : ['digest_alg' => 'sha256'];
        $key = openssl_pkey_get_private($keyPem);
        if (!$key) throw new RuntimeException('Could not read the private key');
        $csr = openssl_csr_new($dn, $key, $opts);
        if (!$csr) throw new RuntimeException('Unable to create signing request: ' . $this->opensslErrors());
        openssl_csr_export($csr, $csrPem);
        return $csrPem;
    }

    public function saveCsr($domain, $csrPem, $keyPem) {
        $stmt = $this->pdo->prepare("INSERT INTO ssl_csrs (domain_name, csr_pem, key_pem) VALUES (?, ?, ?)");
        $stmt->execute([strtolower($domain), $csrPem, $keyPem]);
        return (int)$this->pdo->lastInsertId();
    }

    public function listCsrs() {
        return $this->pdo->query("SELECT id, domain_name, created_at, csr_pem, key_pem FROM ssl_csrs ORDER BY id DESC")->fetchAll();
    }

    public function getCsr($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM ssl_csrs WHERE id = ?");
        $stmt->execute([(int)$id]);
        return $stmt->fetch() ?: false;
    }

    public function deleteCsr($id) {
        $stmt = $this->pdo->prepare("DELETE FROM ssl_csrs WHERE id = ?");
        $stmt->execute([(int)$id]);
        return $stmt->rowCount();
    }

    public function get($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM ssl_certs WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: false;
    }

    public function getByDomain($domain) {
        $stmt = $this->pdo->prepare("SELECT * FROM ssl_certs WHERE lower(domain_name) = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([strtolower($domain)]);
        return $stmt->fetch() ?: false;
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM ssl_certs WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }

    public function save($domain, $certPem, $keyPem, $source) {
        $info = @openssl_x509_parse($certPem);
        $issuer = $info['issuer']['O'] ?? $info['issuer']['CN'] ?? '';
        $validFrom = isset($info['validFrom_time_t']) ? date('Y-m-d H:i:s', $info['validFrom_time_t']) : null;
        $validTo = isset($info['validTo_time_t']) ? date('Y-m-d H:i:s', $info['validTo_time_t']) : null;

        $stmt = $this->pdo->prepare("INSERT INTO ssl_certs (domain_name, issuer, valid_from, valid_to, cert_pem, key_pem, source) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([strtolower(trim($domain)), $issuer, $validFrom, $validTo, $certPem, $keyPem, $source]);
        return $this->pdo->lastInsertId();
    }

    public function generateSelfSigned($domain) {
        if (!function_exists('openssl_pkey_new')) {
            throw new RuntimeException('PHP openssl extension is not available');
        }
        $config = $this->opensslConfig();
        $opts = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        if ($config) $opts['config'] = $config;
        $key = openssl_pkey_new($opts);
        if (!$key) throw new RuntimeException('Unable to generate RSA key: ' . $this->opensslErrors());
        $csrOpts = $config ? ['config' => $config, 'digest_alg' => 'sha256'] : ['digest_alg' => 'sha256'];
        $csr = openssl_csr_new(["commonName" => $domain], $key, $csrOpts);
        if (!$csr) throw new RuntimeException('Unable to create signing request: ' . $this->opensslErrors());
        $x509 = openssl_csr_sign($csr, null, $key, 365, $csrOpts);
        if (!$x509) throw new RuntimeException('Unable to sign certificate: ' . $this->opensslErrors());

        openssl_x509_export($x509, $certPem);
        openssl_pkey_export($key, $keyPem, null, $config ? ['config' => $config] : []);
        return [$certPem, $keyPem];
    }

    private function opensslConfig() {
        $cands = [
            dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf',
            'E:/wamp64/bin/php/php8.5.0/extras/ssl/openssl.cnf',
            'C:/wamp64/bin/php/php8.5.0/extras/ssl/openssl.cnf',
            '/etc/ssl/openssl.cnf',
            '/usr/local/etc/openssl/openssl.cnf',
        ];
        foreach ($cands as $c) {
            if ($c && is_file($c)) return $c;
        }
        $env = getenv('OPENSSL_CONF');
        return ($env && is_file($env)) ? $env : null;
    }

    private function opensslErrors() {
        $out = [];
        while ($err = openssl_error_string()) $out[] = $err;
        return implode(' | ', $out);
    }

    public function status($cert) {
        $to = strtotime($cert['valid_to'] ?: 'now');
        $days = (int)ceil(($to - time()) / 86400);
        if ($days < 0) return ['label' => 'Expired', 'class' => 'badge badge-danger', 'days' => $days];
        if ($days <= 30) return ['label' => 'Expiring in ' . $days . 'd', 'class' => 'badge badge-warning', 'days' => $days];
        return ['label' => 'Valid (' . $days . 'd)', 'class' => 'badge badge-success', 'days' => $days];
    }
}