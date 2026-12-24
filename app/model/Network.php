<?php
/**
 * Network - IP address pool, resolver configuration and IP usage.
 *
 * The panel keeps its own list of IPs in data/features/network_ips.json.
 * Local server addresses are read from the operating system when available.
 */
class Network {
    private $store;

    public function __construct() {
        $this->store = new FeatureStore();
    }

    /* ---------------- Server addresses ---------------- */

    public function serverIp() {
        $ip = (string)($_SERVER['SERVER_ADDR'] ?? '');
        if ($ip === '' || $ip === '127.0.0.1' || $ip === '::1') {
            $env = getenv('PANEL_PUBLIC_IP');
            if ($env) $ip = $env;
        }
        if ($ip === '') $ip = '127.0.0.1';
        return $ip;
    }

    public function localIps() {
        $out = [];
        $ip = $this->serverIp();
        if (filter_var($ip, FILTER_VALIDATE_IP)) $out[] = $ip;
        if (Host::isLinux()) {
            $r = Host::run('hostname -I 2>/dev/null', 5);
            if (!empty($r['ok'])) {
                foreach (preg_split('/\s+/', trim((string)$r['output'])) as $x) {
                    if ($x !== '' && filter_var($x, FILTER_VALIDATE_IP)) $out[] = $x;
                }
            }
        }
        return array_values(array_unique($out));
    }

    /* ---------------- Stored IP pool ---------------- */

    private function stored() {
        $s = $this->store->get('network_ips', []);
        return is_array($s) ? $s : [];
    }

    private function saveStored(array $s) {
        $this->store->put('network_ips', $s);
    }

    private function patchEntry($ip, array $patch) {
        $s = $this->stored();
        $cur = is_array($s[$ip] ?? null) ? $s[$ip] : [];
        $s[$ip] = array_merge(['ip' => $ip, 'dedicated' => false, 'status' => true, 'reserved' => false, 'created' => time()], $cur, $patch);
        $this->saveStored($s);
        return $s[$ip];
    }

    /** Full IP list: main server IP, domain IPs and stored IPs. */
    public function allIps($domains = null) {
        $saved = $this->stored();
        $main  = $this->serverIp();
        $map   = [];

        $ensure = function ($ip, $dedicated = false) use (&$map, $saved, $main) {
            if (!isset($map[$ip])) {
                $s = is_array($saved[$ip] ?? null) ? $saved[$ip] : [];
                $map[$ip] = [
                    'id'        => substr(md5($ip), 0, 8),
                    'ip'        => $ip,
                    'type'      => strpos($ip, ':') !== false ? 'IPv6' : 'IPv4',
                    'ip_type'   => !empty($s['dedicated']) ? 'Dedicated' : ($ip === $main ? 'Shared (Main)' : 'Shared'),
                    'status'    => array_key_exists('status', $s) ? (bool)$s['status'] : true,
                    'reserved'  => !empty($s['reserved']),
                    'created'   => (int)($s['created'] ?? time()),
                    'users'     => [],
                ];
            } elseif ($dedicated) {
                $map[$ip]['ip_type'] = 'Dedicated';
            }
        };

        $ensure($main);
        foreach ($this->localIps() as $lip) $ensure($lip);

        foreach ($saved as $ip => $s) {
            if (!filter_var($ip, FILTER_VALIDATE_IP)) continue;
            $ensure($ip, !empty($s['dedicated']));
        }

        $user = $_SESSION['panel_user']['username'] ?? 'root';
        try {
            if ($domains === null) $domains = (new Domain())->getAll();
            foreach ($domains as $d) {
                $ip = trim((string)($d['ip'] ?? ''));
                if ($ip === '') $ip = $main;
                if (!filter_var($ip, FILTER_VALIDATE_IP)) $ip = $main;
                $ensure($ip);
                if (!in_array($user, $map[$ip]['users'], true)) $map[$ip]['users'][] = $user;
            }
        } catch (Throwable $e) {}

        /* Main server IP first, then IPv4, then IPv6 */
        $list = array_values($map);
        usort($list, function ($a, $b) use ($main) {
            if ($a['ip'] === $main) return -1;
            if ($b['ip'] === $main) return 1;
            $v = ($a['type'] === 'IPv4' ? 0 : 1) <=> ($b['type'] === 'IPv4' ? 0 : 1);
            return $v !== 0 ? $v : strcmp($a['ip'], $b['ip']);
        });
        return $list;
    }

    public function findById($id) {
        foreach ($this->allIps() as $row) {
            if ($row['id'] === $id) return $row;
        }
        return null;
    }

    public function addIp($ip, $dedicated = false, $reserved = false, $status = true) {
        $ip = trim((string)$ip);
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return ['ok' => false, 'error' => 'Enter a valid IPv4 or IPv6 address'];
        }
        $this->patchEntry($ip, ['dedicated' => (bool)$dedicated, 'status' => (bool)$status, 'reserved' => (bool)$reserved]);
        return ['ok' => true, 'ip' => $ip];
    }

    public function removeIp($id) {
        $row = $this->findById($id);
        if (!$row) return ['ok' => false, 'error' => 'IP address not found'];
        if ($row['ip'] === $this->serverIp()) {
            return ['ok' => false, 'error' => 'The main server IP address cannot be removed'];
        }
        $s = $this->stored();
        unset($s[$row['ip']]);
        $this->saveStored($s);
        return ['ok' => true];
    }

    public function updateIp($id, array $data) {
        $row = $this->findById($id);
        if (!$row) return ['ok' => false, 'error' => 'IP address not found'];
        $patch = [];
        if (array_key_exists('dedicated', $data)) $patch['dedicated'] = !empty($data['dedicated']);
        if (array_key_exists('status', $data))    $patch['status']    = !empty($data['status']);
        if (array_key_exists('reserved', $data))  $patch['reserved']  = !empty($data['reserved']);
        if ($patch) $this->patchEntry($row['ip'], $patch);
        return ['ok' => true];
    }

    public function setFlag($id, $key) {
        $row = $this->findById($id);
        if (!$row || !in_array($key, ['status', 'reserved'], true)) return ['ok' => false, 'error' => 'IP address not found'];
        $val = !$row[$key];
        $this->patchEntry($row['ip'], [$key => $val]);
        return ['ok' => true, 'value' => $val];
    }

    /** Add all local server addresses to the pool. */
    public function rebuildPool() {
        $added = 0;
        $s = $this->stored();
        foreach ($this->localIps() as $ip) {
            if (!isset($s[$ip])) {
                $s[$ip] = ['ip' => $ip, 'dedicated' => false, 'status' => true, 'reserved' => false, 'created' => time()];
                $added++;
            }
        }
        $this->saveStored($s);
        return $added;
    }

    /** Parse a list of IPs / CIDR blocks and add them to the pool. */
    public function migrate($text) {
        $tokens = preg_split('/[\s,]+/', trim((string)$text), -1, PREG_SPLIT_NO_EMPTY);
        if (!$tokens) return ['ok' => false, 'error' => 'Enter at least one IP address'];
        $ips = [];
        foreach ($tokens as $tok) {
            if (strpos($tok, '/') !== false) {
                [$base, $bits] = explode('/', $tok, 2);
                if (!filter_var($base, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || !ctype_digit($bits)) {
                    return ['ok' => false, 'error' => 'Invalid CIDR block: ' . $tok];
                }
                $bits = (int)$bits;
                if ($bits < 24 || $bits > 32) {
                    return ['ok' => false, 'error' => 'Only /24 to /32 IPv4 CIDR blocks are accepted: ' . $tok];
                }
                $start = ip2long($base);
                $count = 1 << (32 - $bits);
                if ($bits < 31) { $start++; $count = max(1, $count - 2); }
                if (count($ips) + $count > 1024) return ['ok' => false, 'error' => 'Too many addresses in one request'];
                for ($i = 0; $i < $count; $i++) $ips[] = long2ip($start + $i);
            } elseif (filter_var($tok, FILTER_VALIDATE_IP)) {
                $ips[] = $tok;
            } else {
                return ['ok' => false, 'error' => 'Invalid IP address: ' . $tok];
            }
        }
        $s = $this->stored();
        $added = 0;
        foreach (array_unique($ips) as $ip) {
            if (!isset($s[$ip])) {
                $s[$ip] = ['ip' => $ip, 'dedicated' => true, 'status' => true, 'reserved' => false, 'created' => time()];
                $added++;
            }
        }
        $this->saveStored($s);
        return ['ok' => true, 'added' => $added, 'total' => count(array_unique($ips))];
    }

    /* ---------------- Resolver ---------------- */

    public function resolverGet() {
        $saved = $this->store->get('network_resolver', []);
        $ns = [];
        if (is_array($saved) && !empty($saved['primary'])) {
            $ns = [$saved['primary'] ?? '', $saved['secondary'] ?? '', $saved['tertiary'] ?? ''];
        } else {
            $raw = Host::isLinux() ? Host::tail('/etc/resolv.conf', 100) : '';
            if ($raw !== '') {
                foreach (preg_split('/\r?\n/', $raw) as $line) {
                    if (preg_match('/^\s*nameserver\s+(\S+)/', $line, $m)) $ns[] = $m[1];
                }
            }
            while (count($ns) < 3) $ns[] = '';
        }
        return [
            'primary'   => $ns[0] ?? '',
            'secondary' => $ns[1] ?? '',
            'tertiary'  => $ns[2] ?? '',
        ];
    }

    public function resolverSet($primary, $secondary, $tertiary) {
        $primary = trim((string)$primary);
        $secondary = trim((string)$secondary);
        $tertiary = trim((string)$tertiary);
        if (!filter_var($primary, FILTER_VALIDATE_IP)) {
            return ['ok' => false, 'error' => 'Enter a valid Primary Resolver IP address'];
        }
        foreach ([$secondary, $tertiary] as $v) {
            if ($v !== '' && !filter_var($v, FILTER_VALIDATE_IP)) {
                return ['ok' => false, 'error' => 'Enter valid IP addresses for the resolvers'];
            }
        }
        $this->store->put('network_resolver', ['primary' => $primary, 'secondary' => $secondary, 'tertiary' => $tertiary]);
        $note = '';
        if (Host::hasHelper()) {
            $args = ['resolver-set', $primary];
            if ($secondary !== '') $args[] = $secondary;
            if ($tertiary !== '')  $args[] = $tertiary;
            $out = Host::priv($args);
            if (empty($out['ok'])) $note = ' (saved in the panel, but /etc/resolv.conf was not updated: ' . ($out['output'] ?: 'helper error') . ')';
        }
        return ['ok' => true, 'message' => 'Resolver configuration saved' . $note];
    }
}
