<?php
class DomainController extends Controller {
    private $domain;

    public function __construct() {
        parent::__construct();
        Domain::ensureTables();
        $this->domain = new Domain();
    }

    /* ============================================================
       Page
       ============================================================ */

    public function index($params = []) {
        $all = $this->domain->getAll();
        $hosting = new Hosting();
        $this->render('domain/index', [
            'pageTitle'  => 'Domains',
            'activeNav'  => 'domains',
            'domains'    => $all,
            'subdomains' => array_values(array_filter($all, fn($d) => $d['type'] === 'subdomain')),
            'addons'     => array_values(array_filter($all, fn($d) => $d['type'] === 'addon')),
            'aliases'    => array_values(array_filter($all, fn($d) => $d['type'] === 'parked')),
            'redirects'  => $this->domain->getRedirects(),
            'hostingStatus' => $hosting->status(),
            'hostingMeta'   => $hosting->meta(),
        ]);
    }

    /* Domains submenu list pages */
    public function parked($params = []) {
        $this->render('domain/list_domains', [
            'pageTitle' => 'List Parked Domains',
            'activeNav' => 'domains',
            'domains'   => $this->domain->getByType('parked'),
            'listIcon'  => '&#127760;',
            'addLabel'  => '+ Park a Domain',
            'addHref'   => '/domains/park',
        ]);
    }

    public function aliases($params = []) {
        $this->render('domain/list_domains', [
            'pageTitle' => 'List Aliases',
            'activeNav' => 'domains',
            'domains'   => $this->domain->getByType('parked'),
            'listIcon'  => '&#127760;',
            'addLabel'  => '+ Add Alias',
            'addHref'   => '/domains',
        ]);
    }

    public function addon($params = []) {
        $this->render('domain/list_domains', [
            'pageTitle' => 'List Addon Domains',
            'activeNav' => 'domains',
            'domains'   => $this->domain->getByType('addon'),
            'listIcon'  => '&#127760;',
            'addLabel'  => '+ Add Domain',
            'addAction' => 'openAddAddonDomain',
        ]);
    }

    public function subdomains($params = []) {
        $this->render('domain/list_domains', [
            'pageTitle' => 'List Sub Domains',
            'activeNav' => 'domains',
            'domains'   => $this->domain->getByType('subdomain'),
            'listIcon'  => '&#127760;',
            'addLabel'  => '+ Add Domain',
            'addHref'   => '/domains',
        ]);
    }

    public function redirects($params = []) {
        $this->render('domain/redirects', [
            'pageTitle' => 'Domain Redirects',
            'activeNav' => 'domains',
            'redirects' => $this->domain->getRedirects(),
        ]);
    }

    public function park($params = []) {
        $all = $this->domain->getAll();
        $this->render('domain/park', [
            'pageTitle' => 'Park a Domain',
            'activeNav' => 'domains',
            'parents'   => array_values(array_filter($all, fn($d) => in_array($d['type'], ['main', 'addon'], true))),
        ]);
    }

    public function forwarding($params = []) {
        $this->render('domain/forwarding', [
            'pageTitle' => 'Domain Forwarding',
            'activeNav' => 'domains',
            'domains'   => $this->domain->getAll(),
        ]);
    }

    public function changeIp($params = []) {
        $this->render('domain/change_ip', [
            'pageTitle' => 'Change Domain IP',
            'activeNav' => 'domains',
            'domains'   => $this->domain->getAll(),
            'serverIp'  => $_SERVER['SERVER_ADDR'] ?? '127.0.0.1',
        ]);
    }

    /* ============================================================
       Domain CRUD
       ============================================================ */

    public function apiCreate($params = []) {
        $this->json();
        $data = $this->input();
        $name = strtolower(trim($data['name'] ?? ''));
        $type = $data['type'] ?? 'parked';

        if ($name === '' || !preg_match('/^[a-z0-9][a-z0-9.\-]+\.[a-z]{2,}$/i', $name)) {
            return $this->err(400, 'Enter a valid domain name');
        }
        if ($this->domain->getByName($name)) {
            return $this->err(409, 'Domain already registered');
        }
        $id   = $this->domain->create($data);

        /* Create the DNS zone immediately so the domain is usable. */
        try {
            DnsZone::ensureTables();
            $dns = new DnsZone();
            if (!$dns->getZoneByDomain($name)) $dns->createZone($name);
        } catch (Throwable $e) {}

        /* Provision files, vhost, DNS and mail. On a dev box this reports
           that the hosting engine is not installed but still saves the domain. */
        $provision = null;
        $sslResult = null;
        try {
            $hosting = new Hosting();
            $provision = $hosting->provision($name, $type, $data['document_root'] ?? '', $data['php_version'] ?? '');
            if (!empty($provision['ok']) && !empty($provision['docroot'])) {
                $this->domain->update($id, ['document_root' => $provision['docroot']]);
            }
            if (!empty($data['auto_ssl']) && !empty($provision['ok'])) {
                try {
                    $sslResult = $hosting->issueSsl($name, $data['email'] ?? '');
                } catch (Throwable $e) {
                    $sslResult = ['ok' => false, 'message' => $e->getMessage()];
                }
            }
            try { (new MailSystem())->sync(); } catch (Throwable $e) {}
        } catch (Throwable $e) {
            $provision = ['ok' => false, 'message' => $e->getMessage()];
        }

        $message = $provision['message'] ?? '';
        if ($sslResult !== null && empty($sslResult['ok'])) {
            $message .= ' SSL certificate not issued: ' . ($sslResult['message'] ?? 'unknown error');
        }
        $node = $this->domain->getById($id);
        echo json_encode([
            'success'    => true,
            'id'         => $id,
            'domain'     => $node,
            'provisioned'=> !empty($provision['ok']),
            'ssl'        => $sslResult === null ? null : !empty($sslResult['ok']),
            'message'    => trim($message),
        ]);
    }

    public function apiUpdate($params = []) {
        $this->json();
        $id = $params['id'] ?? null;
        if (!$id) return $this->err(400, 'Domain ID required');
        $data = $this->input();
        $node = $this->domain->getById($id);
        if (!$node) return $this->err(404, 'Domain not found');
        $rows = $this->domain->update($id, $data);

        $hosting = new Hosting();
        $message = '';
        if (isset($data['document_root']) || isset($data['php_version'])) {
            $updated = $this->domain->getById($id);
            $prov = $hosting->provision($updated['name'], $updated['type'], $updated['document_root'], $data['php_version'] ?? '');
            $message = $prov['message'] ?? '';
            if (!empty($prov['ok']) && !empty($prov['docroot'])) {
                $this->domain->update($id, ['document_root' => $prov['docroot']]);
            }
        }
        if (!empty($data['auto_ssl'])) {
            $ssl = $hosting->issueSsl($node['name'], $data['email'] ?? '');
            $message .= ' ' . ($ssl['message'] ?? '');
        }
        echo json_encode(['success' => true, 'rows' => $rows, 'message' => trim($message)]);
    }

    public function apiDelete($params = []) {
        $this->json();
        $id = $params['id'] ?? null;
        if (!$id) return $this->err(400, 'Domain ID required');
        $data = $this->input();
        $node = $this->domain->getById($id);
        if ($node) {
            try {
                $hosting = new Hosting();
                $hosting->deprovision($node['name'], !empty($data['remove_files']));
            } catch (Throwable $e) {}
        }
        $rows = $this->domain->delete($id);
        if (!$rows) {
            $exists = $this->domain->getById($id);
            return $this->err(400, $exists ? 'The main domain cannot be deleted' : 'Domain not found');
        }
        echo json_encode(['success' => true]);
    }

    /** Make a domain the primary (main) domain. */
    public function apiSetPrimary($params = []) {
        $this->json();
        $id = $params['id'] ?? null;
        if (!$id) return $this->err(400, 'Domain ID required');
        $node = $this->domain->getById($id);
        if (!$node) return $this->err(404, 'Domain not found');
        if (!$this->domain->setPrimary($id)) {
            return $this->err(500, 'Could not change the primary domain');
        }
        echo json_encode(['success' => true, 'message' => $node['name'] . ' is now the primary domain']);
    }

    /** Provision (or re-provision) an existing domain on the VPS. */
    public function apiProvision($params = []) {
        $this->json();
        $d = $this->input();
        $id = (int)($d['id'] ?? 0);
        $node = $this->domain->getById($id);
        if (!$node) return $this->err(404, 'Domain not found');
        $hosting = new Hosting();
        $out = $hosting->provision($node['name'], $node['type'], $d['document_root'] ?? $node['document_root'], $d['php_version'] ?? '');
        if (!empty($out['ok']) && !empty($out['docroot'])) {
            $this->domain->update($id, ['document_root' => $out['docroot']]);
        }
        try { (new MailSystem())->sync(); } catch (Throwable $e) {}
        echo json_encode(['success' => !empty($out['ok']), 'message' => $out['message'] ?? '', 'error' => empty($out['ok']) ? ($out['message'] ?? 'Provisioning failed') : null]);
    }

    /* ============================================================
       Redirects
       ============================================================ */

    public function apiRedirectCreate($params = []) {
        $this->json();
        $data = $this->input();
        if (empty($data['source_domain']) || empty($data['destination'])) {
            return $this->err(400, 'Source domain and destination URL are required');
        }
        if (!filter_var($data['destination'], FILTER_VALIDATE_URL)) {
            return $this->err(400, 'Destination must be a valid URL');
        }
        $id = $this->domain->addRedirect($data);
        echo json_encode(['success' => true, 'id' => $id]);
    }

    public function apiRedirectDelete($params = []) {
        $this->json();
        $id = $params['id'] ?? null;
        if (!$id) return $this->err(400, 'Redirect ID required');
        echo json_encode(['success' => (bool)$this->domain->deleteRedirect($id)]);
    }

    /* ============================================================
       Network Tools  (server-side DNS / ping / whois)
       ============================================================ */

    public function apiNetworkTool($params = []) {
        $this->json();
        $tool = trim($_GET['tool'] ?? '');
        $host = trim($_GET['host'] ?? '');

        if ($host === '') return $this->err(400, 'Host is required');
        /* Strip protocol if accidentally included */
        $host = preg_replace('#^https?://#i', '', $host);
        $host = rtrim($host, '/');

        /* Basic safety: only allow valid hostnames / IPs */
        if (!preg_match('/^[a-zA-Z0-9.\-_]+$/', $host)) {
            return $this->err(400, 'Invalid hostname or IP address');
        }

        try {
            switch ($tool) {

                case 'dns':
                    $types = ['A' => DNS_A, 'AAAA' => DNS_AAAA, 'CNAME' => DNS_CNAME,
                              'NS' => DNS_NS, 'TXT' => DNS_TXT, 'SOA' => DNS_SOA];
                    $lines = [];
                    foreach ($types as $label => $flag) {
                        $records = @dns_get_record($host, $flag);
                        if (!$records) continue;
                        foreach ($records as $r) {
                            $val = $r['ip'] ?? $r['ipv6'] ?? $r['target'] ?? $r['txt'] ?? $r['mname'] ?? '';
                            $ttl = isset($r['ttl']) ? '  TTL:' . str_pad((string)$r['ttl'], 6) : '';
                            $lines[] = str_pad($label, 6) . '  ' . str_pad($r['host'] ?? $host, 30) . $ttl . '  ' . $val;
                        }
                    }
                    $out = $lines ? implode("\n", $lines) : 'No DNS records found for ' . $host;
                    break;

                case 'mx':
                    $records = @dns_get_record($host, DNS_MX);
                    if (!$records) {
                        $out = 'No MX records found for ' . $host;
                    } else {
                        usort($records, fn($a, $b) => ($a['pri'] ?? 0) - ($b['pri'] ?? 0));
                        $lines = array_map(fn($r) =>
                            'Priority: ' . str_pad((string)($r['pri'] ?? '?'), 5) . '  Mail server: ' . ($r['target'] ?? '?'),
                            $records
                        );
                        $out = implode("\n", $lines);
                    }
                    break;

                case 'spf':
                    $records = @dns_get_record($host, DNS_TXT);
                    $spf = '';
                    foreach (($records ?: []) as $r) {
                        $txt = $r['txt'] ?? $r['entries'][0] ?? '';
                        if (str_starts_with($txt, 'v=spf')) { $spf = $txt; break; }
                    }
                    $out = $spf
                        ? "SPF record found:\n\n  " . $spf
                        : 'No SPF TXT record found for ' . $host . ".\n\nAdd a TXT record like:\n  v=spf1 mx ~all";
                    break;

                case 'ptr':
                    $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : @gethostbyname($host);
                    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                        $out = 'Could not resolve ' . $host . ' to an IP address for PTR lookup.';
                    } else {
                        $ptr = @gethostbyaddr($ip);
                        $out = $ptr && $ptr !== $ip
                            ? "IP:  " . $ip . "\nPTR: " . $ptr
                            : "IP:  " . $ip . "\nPTR: No reverse DNS record found.";
                    }
                    break;

                case 'ping':
                    /* Use PHP socket to test reachability (ICMP ping needs root;
                       fall back to TCP connect on port 80/443) */
                    $ip = @gethostbyname($host);
                    $resolved = filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;
                    if (!$resolved) {
                        $out = 'Could not resolve hostname: ' . $host;
                        break;
                    }
                    $lines   = ["Resolved: {$host} → {$ip}", ''];
                    $ports   = [80 => 'HTTP', 443 => 'HTTPS', 21 => 'FTP', 22 => 'SSH', 25 => 'SMTP'];
                    foreach ($ports as $port => $label) {
                        $start = microtime(true);
                        $fp    = @fsockopen($ip, $port, $errno, $errstr, 2);
                        $ms    = round((microtime(true) - $start) * 1000);
                        if ($fp) {
                            fclose($fp);
                            $lines[] = "  Port {$port} ({$label}): open  [{$ms} ms]";
                        } else {
                            $lines[] = "  Port {$port} ({$label}): closed / filtered";
                        }
                    }
                    $out = implode("\n", $lines);
                    break;

                case 'whois':
                    /* Use socket-based WHOIS query against whois.iana.org then TLD server */
                    $out = $this->whoisLookup($host);
                    break;

                default:
                    return $this->err(400, 'Unknown tool: ' . $tool);
            }

            echo json_encode(['success' => true, 'output' => $out]);

        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    /** Simple WHOIS socket query. Queries whois.iana.org first to find the TLD server. */
    private function whoisLookup($host) {
        /* Strip to registrable domain if it looks like a subdomain */
        $parts = explode('.', $host);
        $query = count($parts) > 2 ? implode('.', array_slice($parts, -2)) : $host;

        $raw = $this->whoisQuery('whois.iana.org', $query);
        if (!$raw) return 'WHOIS query failed. The WHOIS server may be unreachable.';

        /* Try to find a refer: line pointing to the TLD server */
        if (preg_match('/^refer:\s*(.+)$/im', $raw, $m)) {
            $tldServer = trim($m[1]);
            $detail    = $this->whoisQuery($tldServer, $query);
            if ($detail) return $detail;
        }

        return $raw;
    }

    private function whoisQuery($server, $query, $timeout = 8) {
        $fp = @fsockopen($server, 43, $errno, $errstr, $timeout);
        if (!$fp) return null;
        stream_set_timeout($fp, $timeout);
        fwrite($fp, $query . "\r\n");
        $out = '';
        while (!feof($fp)) $out .= fread($fp, 4096);
        fclose($fp);
        return trim($out) ?: null;
    }

    private function json()  { header('Content-Type: application/json'); }
    private function input() { return json_decode(file_get_contents('php://input'), true) ?? []; }
    private function err($code, $msg) {
        http_response_code($code);
        echo json_encode(['success' => false, 'error' => $msg]);
    }
}
