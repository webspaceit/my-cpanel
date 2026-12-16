<?php
class DnsZone {
    private $pdo;
    const TYPES = ['A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS', 'SRV'];

    public function __construct($db = null) {
        $db = $db ?: Database::getInstance();
        $this->pdo = $db->getConnection();
    }

    public static function ensureTables($db = null) {
        $pdo = ($db ?: Database::getInstance())->getConnection();
        $pdo->exec("CREATE TABLE IF NOT EXISTS dns_zones (
            id INT AUTO_INCREMENT PRIMARY KEY,
            domain VARCHAR(191) NOT NULL UNIQUE,
            status ENUM('active','pending') NOT NULL DEFAULT 'active',
            serial INT NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS dns_records (
            id INT AUTO_INCREMENT PRIMARY KEY,
            zone_id INT NOT NULL,
            type VARCHAR(10) NOT NULL,
            name VARCHAR(191) NOT NULL DEFAULT '@',
            value VARCHAR(511) NOT NULL,
            ttl INT NOT NULL DEFAULT 3600,
            priority INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (zone_id) REFERENCES dns_zones(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function getZones() {
        return $this->pdo->query("
            SELECT z.*, (SELECT COUNT(*) FROM dns_records r WHERE r.zone_id = z.id) AS record_count
            FROM dns_zones z ORDER BY z.domain")->fetchAll();
    }

    public function getZone($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM dns_zones WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: false;
    }

    public function getZoneByDomain($domain) {
        $stmt = $this->pdo->prepare("SELECT * FROM dns_zones WHERE lower(domain) = ?");
        $stmt->execute([strtolower($domain)]);
        return $stmt->fetch() ?: false;
    }

    public function syncFromDomains() {
        $domains = ((new Domain())->getAll());
        $added = 0;
        foreach ($domains as $d) {
            if (!$this->getZoneByDomain($d['name'])) {
                $this->createZone($d['name']);
                $added++;
            }
        }
        return $added;
    }

    public function createZone($domain) {
        $stmt = $this->pdo->prepare("INSERT INTO dns_zones (domain, status) VALUES (?, 'active')");
        $stmt->execute([strtolower(trim($domain))]);
        $zoneId = $this->pdo->lastInsertId();
        $this->addSeedRecords($zoneId, $domain);
        return $zoneId;
    }

    /* Settings from Panel Configuration (nameservers, primary IP, admin email). */
    private function panelCfg() {
        try {
            $cfg = (new FeatureStore())->get('panel_config', []);
            return is_array($cfg) ? $cfg : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    private function serverIp() {
        $cfg = $this->panelCfg();
        $ip = trim((string)($cfg['primary_ip'] ?? ''));
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $ip = getenv('PANEL_PUBLIC_IP') ?: ($_SERVER['SERVER_ADDR'] ?? '');
            if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                $ip = @gethostbyname(gethostname() ?: 'localhost');
            }
        }
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
    }

    private function panelNameservers() {
        $cfg = $this->panelCfg();
        $out = [];
        foreach (['ns1', 'ns2', 'ns3', 'ns4'] as $k) {
            $v = strtolower(trim((string)($cfg[$k] ?? '')));
            if ($v !== '' && preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/', $v) && strpos($v, '..') === false) {
                $out[] = $v;
            }
        }
        return array_values(array_unique($out));
    }

    private function addSeedRecords($zoneId, $domain) {
        $domain = strtolower(trim($domain));
        $ip = $this->serverIp();
        $cfg = $this->panelCfg();
        $ip6 = trim((string)($cfg['primary_ipv6'] ?? ''));
        $ns = $this->panelNameservers();
        if (!$ns) $ns = ['ns1.' . $domain, 'ns2.' . $domain];
        foreach ($ns as $host) {
            $this->addRecord(['zone_id' => $zoneId, 'type' => 'NS', 'name' => '@', 'value' => $host, 'ttl' => 86400]);
        }
        $this->addRecord(['zone_id' => $zoneId, 'type' => 'A', 'name' => '@', 'value' => $ip, 'ttl' => 3600]);
        if (filter_var($ip6, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $this->addRecord(['zone_id' => $zoneId, 'type' => 'AAAA', 'name' => '@', 'value' => $ip6, 'ttl' => 3600]);
        }
        $this->addRecord(['zone_id' => $zoneId, 'type' => 'A', 'name' => 'www', 'value' => $ip, 'ttl' => 3600]);
        $this->addRecord(['zone_id' => $zoneId, 'type' => 'A', 'name' => 'mail', 'value' => $ip, 'ttl' => 3600]);
        /* Glue A records only for nameservers that live inside this zone. */
        $suffix = '.' . $domain;
        foreach ($ns as $host) {
            if (substr($host, -strlen($suffix)) !== $suffix) continue;
            $label = substr($host, 0, -strlen($suffix));
            if ($label === '' || strpos($label, '.') !== false) continue;
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM dns_records WHERE zone_id = ? AND type = 'A' AND name = ?");
            $stmt->execute([$zoneId, $label]);
            if ((int)$stmt->fetchColumn() > 0) continue;
            $this->addRecord(['zone_id' => $zoneId, 'type' => 'A', 'name' => $label, 'value' => $ip, 'ttl' => 86400]);
        }
        $this->addRecord(['zone_id' => $zoneId, 'type' => 'MX', 'name' => '@', 'value' => 'mail.' . $domain, 'ttl' => 3600, 'priority' => 10]);
        $this->addRecord(['zone_id' => $zoneId, 'type' => 'TXT', 'name' => '@', 'value' => 'v=spf1 a mx ~all', 'ttl' => 3600]);
    }

    public function getRecords($zoneId) {
        $stmt = $this->pdo->prepare("SELECT * FROM dns_records WHERE zone_id = ? ORDER BY FIELD(type,'A','AAAA','CNAME','MX','TXT','NS','SRV'), name");
        $stmt->execute([$zoneId]);
        return $stmt->fetchAll();
    }

    public function addRecord($data) {
        $type = strtoupper($data['type']);
        if (!in_array($type, self::TYPES)) {
            throw new RuntimeException('Unsupported record type');
        }
        $name = trim($data['name'] === '' ? '@' : $data['name']);
        $value = trim($data['value']);
        $ttl = max(60, (int)($data['ttl'] ?? 3600));
        $priority = ($type === 'MX' || $type === 'SRV') ? (int)($data['priority'] ?? 10) : null;

        $this->validateValue($type, $value);

        $stmt = $this->pdo->prepare("INSERT INTO dns_records (zone_id, type, name, value, ttl, priority) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$data['zone_id'], $type, strtolower($name), $value, $ttl, $priority]);
        $this->bumpSerial($data['zone_id']);
        return $this->pdo->lastInsertId();
    }

    public function updateRecord($id, $data) {
        $type = strtoupper($data['type']);
        if (!in_array($type, self::TYPES)) {
            throw new RuntimeException('Unsupported record type');
        }
        $value = trim($data['value']);
        $this->validateValue($type, $value);
        $stmt = $this->pdo->prepare("UPDATE dns_records SET type=?, name=?, value=?, ttl=?, priority=? WHERE id=?");
        $stmt->execute([
            $type,
            strtolower(trim($data['name'] === '' ? '@' : $data['name'])),
            $value,
            max(60, (int)($data['ttl'] ?? 3600)),
            ($type === 'MX' || $type === 'SRV') ? (int)($data['priority'] ?? 10) : null,
            $id
        ]);
        if ($stmt->rowCount()) {
            $row = $this->pdo->query("SELECT zone_id FROM dns_records WHERE id = $id")->fetch();
            if ($row) $this->bumpSerial($row['zone_id']);
        }
        return $stmt->rowCount();
    }

    public function deleteRecord($id) {
        $stmt = $this->pdo->prepare("SELECT zone_id FROM dns_records WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        $stmt = $this->pdo->prepare("DELETE FROM dns_records WHERE id = ?");
        $stmt->execute([$id]);
        if ($row) $this->bumpSerial($row['zone_id']);
        return $stmt->rowCount();
    }

    public function deleteZone($id) {
        $stmt = $this->pdo->prepare("DELETE FROM dns_zones WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }

    private function validateValue($type, $value) {
        switch ($type) {
            case 'A':
                if (!filter_var($value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) throw new RuntimeException('Valid IPv4 address required');
                break;
            case 'AAAA':
                if (!filter_var($value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) throw new RuntimeException('Valid IPv6 address required');
                break;
            case 'MX':
            case 'NS':
            case 'CNAME':
                if (!preg_match('/^[a-zA-Z0-9._*-]+$/', $value)) throw new RuntimeException('Invalid target hostname');
                break;
        }
    }

    private function bumpSerial($zoneId) {
        $this->pdo->prepare("UPDATE dns_zones SET serial = serial + 1 WHERE id = ?")->execute([$zoneId]);
    }

    private static function absoluteName($value) {
        $value = trim($value);
        if ($value === '' || substr($value, -1) === '.') {
            return $value;
        }
        // A bare label stays relative so BIND can qualify it with $ORIGIN.
        return strpos($value, '.') !== false ? $value . '.' : $value;
    }

    public function zoneFile($zoneId) {
        $zone = $this->getZone($zoneId);
        $records = $this->getRecords($zoneId);
        if (!$zone) return null;
        $domain = $zone['domain'];
        $out = [];
        $out[] = '; Zone file for ' . $domain . ' (generated by Web Control Panel)';
        $out[] = '$TTL 3600';
        $out[] = '$ORIGIN ' . $domain . '.';
        $out[] = '';
        $nsList = $this->panelNameservers();
        $soaNs = ($nsList[0] ?? ('ns1.' . $domain)) . '.';
        $cfg = $this->panelCfg();
        $rname = 'hostmaster.' . $domain . '.';
        $adminMail = strtolower(trim((string)($cfg['admin_email'] ?? '')));
        if ($adminMail !== '' && filter_var($adminMail, FILTER_VALIDATE_EMAIL)) {
            $rname = str_replace('@', '.', $adminMail) . '.';
        }
        $out[] = $domain . ".\tIN\tSOA\t" . $soaNs . ' ' . $rname . " (\n\t\t\t" . $zone['serial'] . "\n\t\t\t7200\n\t\t\t3600\n\t\t\t1209600\n\t\t\t86400 )";
        $out[] = '';
        foreach ($records as $r) {
            $name = $r['name'] === '@' ? '@' : $r['name'];
            $prio = $r['priority'] !== null ? $r['priority'] . "\t" : '';
            if (in_array($r['type'], ['NS', 'CNAME', 'MX', 'SRV'], true)) {
                // Hostname targets must be absolute, otherwise BIND appends
                // $ORIGIN again (ns1.example.com -> ns1.example.com.example.com).
                $value = self::absoluteName($r['value']);
            } elseif ($r['type'] === 'TXT') {
                $value = '"' . str_replace('"', '\\"', $r['value']) . '"';
            } else {
                $value = $r['value'];
            }
            $out[] = $name . "\t" . $r['ttl'] . "\tIN\t" . $r['type'] . "\t" . $prio . $value;
        }
        return implode("\n", $out) . "\n";
    }
}