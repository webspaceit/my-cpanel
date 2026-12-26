<?php
/**
 * MailSystem - Postfix/Dovecot integration and mail diagnostics.
 */
class MailSystem {
    private $store;
    private $mailbox;

    public function __construct() {
        $this->store = new FeatureStore();
        $this->mailbox = new Mailbox();
    }

    public function status() {
        $caps = Host::capabilities();
        return [
            'postfix'    => Host::serviceStatus('postfix'),
            'dovecot'    => Host::serviceStatus('dovecot'),
            'spamassassin'=> Host::serviceStatus('spamassassin'),
            'opendkim'   => Host::serviceStatus('opendkim'),
            'vsftpd'     => Host::serviceStatus('vsftpd'),
            'available'  => Host::hasHelper(),
            'mail_log'   => is_file('/var/log/mail.log') ? '/var/log/mail.log' : '/var/log/maillog',
            'binaries'   => $caps['binaries'],
        ];
    }

    /** Rebuild Postfix/Dovecot maps from the panel database. */
    public function sync() {
        if (!Host::hasHelper()) {
            return ['ok' => false, 'message' => 'Mail engine is not installed on this host'];
        }
        $domains = [];
        foreach ((new Domain())->getAll() as $d) {
            $domains[] = strtolower($d['name']);
        }
        $mailboxes = [];
        foreach ($this->mailbox->getAll() as $mb) {
            if (empty($mb['enabled'])) continue;
            $mailboxes[] = [
                'email'    => strtolower($mb['local_part'] . '@' . $mb['domain']),
                'local'    => strtolower($mb['local_part']),
                'domain'   => strtolower($mb['domain']),
                'hash'     => $mb['mail_hash'] ?? '',
                'quota_mb' => (int)$mb['quota_mb'],
            ];
        }
        $aliases = [];
        foreach ($this->mailbox->getAliases() as $a) {
            $aliases[] = [
                'source' => strtolower($a['local_part'] . '@' . $a['domain']),
                'dest'   => $a['destination'],
            ];
        }
        foreach ($this->mailbox->getMailingLists() as $list) {
            $members = preg_split('/[\s,;]+/', (string)$list['members'], -1, PREG_SPLIT_NO_EMPTY);
            $members = array_values(array_filter($members, fn($m) => filter_var($m, FILTER_VALIDATE_EMAIL)));
            if ($members) {
                $aliases[] = [
                    'source' => strtolower($list['list_name'] . '@' . $list['domain']),
                    'dest'   => implode(',', $members),
                ];
            }
        }
        $defaults = [];
        foreach ($this->mailbox->getDefaultAddresses() as $d) {
            $defaults[] = ['domain' => strtolower($d['domain']), 'action' => $d['action'], 'dest' => $d['forward_to']];
        }
        $autoresponders = [];
        foreach ($this->mailbox->getAutoresponders() as $a) {
            if (empty($a['enabled'])) continue;
            $autoresponders[] = [
                'local'   => strtolower($a['local_part']),
                'domain'  => strtolower($a['domain']),
                'subject' => $a['subject'],
                'body'    => $a['body'],
            ];
        }
        $payload = json_encode([
            'domains'       => array_values(array_unique($domains)),
            'mailboxes'    => $mailboxes,
            'aliases'      => $aliases,
            'defaults'     => $defaults,
            'autoresponders'=> $autoresponders,
        ]);
        $out = Host::priv(['mail-sync'], $payload, 60);
        return ['ok' => $out['ok'], 'message' => $out['output']];
    }

    public function syncQuietly() {
        try { $this->sync(); } catch (Throwable $e) { /* panel DB still works */ }
    }

    /* --------------------------------------------------------------- queue */

    public function queue() {
        $out = Host::run('postqueue -p 2>&1', 15);
        $text = $out['output'];
        $entries = [];
        if (preg_match('/-- ([0-9]+) Kbytes in ([0-9]+) Requests?/', $text, $m)) {
            $summary = ['kb' => (int)$m[1], 'requests' => (int)$m[2]];
        } else {
            $summary = ['kb' => 0, 'requests' => 0];
        }
        foreach (preg_split('/\r?\n/', $text) as $line) {
            if (preg_match('/^([A-F0-9]{5,})\s+(\d+)\s+(\w{3}\s+\w{3}\s+\d+\s+\d+:\d+:\d+)\s+(.+)$/', $line, $m)) {
                $entries[] = [
                    'id'      => $m[1],
                    'size'    => (int)$m[2],
                    'arrival' => $m[3],
                    'sender'  => trim($m[4]),
                    'to'      => '',
                ];
            } elseif ($entries && preg_match('/^\s+\((.+)\)$/', $line, $m)) {
                $entries[count($entries) - 1]['to'] = $m[1];
            } elseif ($entries && preg_match('/^\s+(\S+@\S+)$/', $line, $m)) {
                $entries[count($entries) - 1]['to'] = $m[1];
            }
        }
        return ['raw' => $text, 'entries' => $entries, 'summary' => $summary];
    }

    public function queueAction($action, $id = '') {
        $args = ['queue', $action];
        if ($id !== '') $args[] = $id;
        return Host::priv($args, null, 60);
    }

    /* --------------------------------------------------------------- logs */

    private function mailLogPath() {
        if (is_file('/var/log/mail.log')) return '/var/log/mail.log';
        if (is_file('/var/log/maillog')) return '/var/log/maillog';
        return '/var/log/mail.log';
    }

    public function track($query, $limit = 200) {
        $query = trim($query);
        if ($query === '') return ['ok' => false, 'message' => 'Enter a recipient, sender or queue ID'];
        $out = Host::priv(['log-search', $this->mailLogPath(), $query, (string)$limit]);
        if (!$out['ok'] && !Host::hasHelper()) {
            return ['ok' => false, 'message' => 'Mail log is not readable without cpanel-helper'];
        }
        return ['ok' => true, 'output' => $out['output'], 'lines' => $out['output'] === '' ? [] : preg_split('/\r?\n/', $out['output'])];
    }

    public function sentSummary($days = 7) {
        $path = $this->mailLogPath();
        $lines = [];
        if (Host::hasHelper()) {
            $out = Host::priv(['log-read', $path, '20000']);
            if ($out['ok']) $lines = preg_split('/\r?\n/', $out['output']);
        } elseif (is_readable($path)) {
            $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        }
        $days = max(1, min(60, (int)$days));
        $cutoff = strtotime('-' . $days . ' days');
        $byDay = [];
        $bySender = [];
        $total = 0;
        foreach ($lines as $line) {
            if (strpos($line, 'status=sent') === false) continue;
            $ts = strtotime(substr($line, 0, 15));
            if ($ts && $ts < $cutoff) continue;
            $day = $ts ? date('Y-m-d', $ts) : 'unknown';
            $byDay[$day] = ($byDay[$day] ?? 0) + 1;
            if (preg_match('/from=<([^>]*)>/', $line, $m) && $m[1] !== '') {
                $bySender[$m[1]] = ($bySender[$m[1]] ?? 0) + 1;
            }
            $total++;
        }
        krsort($byDay);
        arsort($bySender);
        return ['total' => $total, 'by_day' => $byDay, 'by_sender' => array_slice($bySender, 0, 20, true)];
    }

    /* ---------------------------------------------------------- spamassassin */

    public function spamConfig() {
        return $this->store->get('spam', [
            'enabled'   => false,
            'score'     => 5.0,
            'rewrite'   => true,
            'whitelist' => [],
            'blacklist' => [],
        ]);
    }

    public function saveSpam(array $data) {
        $cfg = [
            'enabled'   => !empty($data['enabled']),
            'score'     => max(0.5, min(20, (float)($data['score'] ?? 5))),
            'rewrite'   => !empty($data['rewrite']),
            'whitelist' => $this->cleanAddressList($data['whitelist'] ?? ''),
            'blacklist' => $this->cleanAddressList($data['blacklist'] ?? ''),
        ];
        $lines = [
            '# Managed by Web Control Panel',
            'required_score ' . number_format($cfg['score'], 1),
            $cfg['rewrite'] ? 'rewrite_header Subject [SPAM]' : '# rewrite disabled',
        ];
        foreach ($cfg['whitelist'] as $w) $lines[] = 'whitelist_from ' . $w;
        foreach ($cfg['blacklist'] as $b) $lines[] = 'blacklist_from ' . $b;
        $body = implode("\n", $lines) . "\n";
        $out = Host::priv(['spam-set'], $body);
        if ($out['ok'] && Host::hasHelper()) {
            Host::priv(['spam-toggle', $cfg['enabled'] ? 'on' : 'off']);
        }
        $this->store->put('spam', $cfg);
        return ['ok' => $out['ok'] || !Host::hasHelper(), 'message' => $out['output'] ?: 'Saved'];
    }

    private function cleanAddressList($input) {
        if (is_array($input)) $input = implode("\n", $input);
        $out = [];
        foreach (preg_split('/[\s,;]+/', (string)$input, -1, PREG_SPLIT_NO_EMPTY) as $item) {
            if (filter_var($item, FILTER_VALIDATE_EMAIL) || preg_match('/^@?[a-z0-9.-]+\.[a-z]{2,}$/i', $item) || str_contains($item, '*')) {
                $out[] = $item;
            }
        }
        return array_values(array_unique($out));
    }

    /* --------------------------------------------------------- deliverability */

    private function validDomain($name) {
        $name = strtolower(trim((string)$name));
        return preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/', $name) ? $name : '';
    }

    private function panelConfig() {
        try {
            $cfg = $this->store->get('panel_config', []);
            return is_array($cfg) ? $cfg : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /** Hostname used by the Admin Email Deliverability wizard. */
    public function deliverabilityHost() {
        $cfg = $this->panelConfig();
        $host = $this->validDomain($cfg['hostname'] ?? '');
        if ($host === '') {
            $httpHost = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST) ?: '';
            $host = $this->validDomain($httpHost);
        }
        if ($host === '') $host = $this->validDomain(gethostname() ?: '');
        if ($host === '') {
            $domains = (new Domain())->getAll();
            $host = $this->validDomain($domains[0]['name'] ?? '');
        }
        return $host ?: 'localhost.localdomain';
    }

    private function serverIp4($host) {
        $cfg = $this->panelConfig();
        $candidates = [
            $cfg['primary_ip'] ?? '',
            getenv('PANEL_PUBLIC_IP') ?: '',
            $_SERVER['SERVER_ADDR'] ?? '',
            gethostbyname($host),
            gethostbyname(gethostname() ?: 'localhost'),
        ];
        foreach ($candidates as $ip) {
            $ip = trim((string)$ip);
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && $ip !== '127.0.0.1') return $ip;
        }
        return '127.0.0.1';
    }

    private function txtAt($name) {
        $out = [];
        foreach (@dns_get_record($name, DNS_TXT) ?: [] as $r) {
            $txt = $r['txt'] ?? '';
            if ($txt === '' && !empty($r['entries'])) $txt = implode('', $r['entries']);
            if ($txt !== '') $out[] = $txt;
        }
        return $out;
    }

    private function parseDkimTxt($raw) {
        if (preg_match_all('/"([^"]*)"/', (string)$raw, $m)) {
            return trim(implode('', $m[1]));
        }
        return '';
    }

    private function dkimValue($domain) {
        $out = Host::priv(['dkim-show', strtolower($domain)]);
        return $out['ok'] ? $this->parseDkimTxt($out['output']) : '';
    }

    private function nameserversFor($host) {
        $ns = [];
        foreach (@dns_get_record($host, DNS_NS) ?: [] as $r) {
            $t = rtrim(strtolower((string)($r['target'] ?? '')), '.');
            if ($t !== '') $ns[] = $t;
        }
        if (!$ns) {
            $cfg = $this->panelConfig();
            foreach (['ns1', 'ns2', 'ns3', 'ns4'] as $k) {
                $v = rtrim(strtolower(trim((string)($cfg[$k] ?? ''))), '.');
                if ($this->validDomain($v)) $ns[] = $v;
            }
        }
        return array_values(array_unique($ns));
    }

    /**
     * Webuzo-style Email Deliverability report for the server hostname.
     * Checks public DNS (SPF, DMARC, DKIM, PTR) and builds suggested records.
     */
    public function deliverability($domain = null) {
        $host = $domain ? ($this->validDomain($domain) ?: $this->deliverabilityHost()) : $this->deliverabilityHost();
        $ip = $this->serverIp4($host);
        $ns = $this->nameserversFor($host);
        $serverIps = array_values(array_filter(array_unique([$ip, (string)($_SERVER['SERVER_ADDR'] ?? '')]), fn($x) => filter_var($x, FILTER_VALIDATE_IP)));
        $controls = false;
        foreach ($ns as $n) {
            if (in_array(gethostbyname($n), $serverIps, true)) { $controls = true; break; }
        }

        $spfActual = '';
        foreach ($this->txtAt($host) as $txt) {
            if (stripos($txt, 'v=spf1') === 0) { $spfActual = $txt; break; }
        }
        $dmarcActual = '';
        foreach ($this->txtAt('_dmarc.' . $host) as $txt) {
            if (stripos($txt, 'v=DMARC1') === 0) { $dmarcActual = $txt; break; }
        }
        $dkimName = 'mail._domainkey';
        $dkimDns = '';
        foreach ($this->txtAt($dkimName . '.' . $host) as $txt) {
            if (stripos($txt, 'v=DKIM1') === 0) { $dkimDns = $txt; break; }
        }
        $dkimRawOut = Host::priv(['dkim-show', $host]);
        $dkimRaw = $dkimRawOut['ok'] ? trim($dkimRawOut['output']) : '';
        $dkimValue = $dkimRaw !== '' ? $this->parseDkimTxt($dkimRaw) : '';

        $revName = implode('.', array_reverse(explode('.', $ip))) . '.in-addr.arpa';
        $ptr = '';
        foreach (@dns_get_record($revName, DNS_PTR) ?: [] as $r) {
            $ptr = rtrim(strtolower((string)($r['target'] ?? '')), '.');
            if ($ptr !== '') break;
        }
        if ($ptr === '') {
            $g = @gethostbyaddr($ip);
            if ($g && $g !== $ip) $ptr = rtrim(strtolower($g), '.');
        }
        $ptrOk = $ptr !== '' && ($ptr === strtolower($host) || strpos($ptr, strtolower($host) . '.') === 0);

        return [
            'domain'          => $host,
            'server_ip'       => $ip,
            'controls_dns'    => $controls,
            'nameservers'     => $ns,
            'nameserver_text' => $ns ? implode(', ', $ns) : 'your DNS provider',
            'dkim'  => [
                'status' => $dkimDns !== '',
                'name'   => $dkimName,
                'value'  => $dkimValue,
                'dns'    => $dkimDns,
                'raw'    => $dkimRaw,
            ],
            'dmarc' => [
                'status' => $dmarcActual !== '',
                'name'   => '_dmarc',
                'value'  => 'v=DMARC1; p=none;',
                'dns'    => $dmarcActual,
            ],
            'spf'   => [
                'status' => $spfActual !== '',
                'name'   => '@',
                'value'  => 'v=spf1 a mx ip4:' . $ip . ' ~all',
                'dns'    => $spfActual,
            ],
            'ptr'   => [
                'status'  => $ptrOk,
                'name'    => $revName,
                'value'   => strtolower($host),
                'current' => $ptr,
            ],
        ];
    }

    /** Add DKIM, DMARC or a customized SPF record to the local DNS zone. */
    public function addDeliverabilityRecord($domain, $type, $options = []) {
        $host = $this->validDomain($domain) ?: $this->deliverabilityHost();
        $type = strtolower(trim((string)$type));
        if (!in_array($type, ['dkim', 'dmarc', 'spf'], true)) {
            return ['ok' => false, 'message' => 'Invalid record type'];
        }
        $label = ['dkim' => 'DKIM', 'dmarc' => 'DMARC', 'spf' => 'SPF'][$type];
        if ($type === 'dkim') {
            $name = 'mail._domainkey';
            $value = $this->dkimValue($host);
            if ($value === '') {
                $gen = $this->dkimEnable($host);
                $value = $this->dkimValue($host);
                if ($value === '') {
                    return ['ok' => false, 'message' => $gen['message'] ?: 'Could not generate the DKIM key on this host'];
                }
            }
            $prefix = 'v=DKIM1';
        } elseif ($type === 'dmarc') {
            $name = '_dmarc';
            $value = 'v=DMARC1; p=none;';
            $prefix = 'v=DMARC1';
        } else {
            $name = '@';
            $value = $this->buildSpfValue($this->serverIp4($host), $options);
            if ($value === '') return ['ok' => false, 'message' => 'Enter valid SPF values'];
            $prefix = 'v=spf1';
        }
        if (strlen($value) > 500 || preg_match('/[\r\n"]/', $value)) {
            return ['ok' => false, 'message' => 'Record value is not valid'];
        }
        $dnsZone = new DnsZone();
        $zone = $dnsZone->getZoneByDomain($host);
        if (!$zone) {
            return ['ok' => false, 'message' => 'No local DNS zone exists for ' . $host . '. Add this TXT record at your DNS provider: ' . $name . ' = ' . $value];
        }
        $existing = null;
        foreach ($dnsZone->getRecords($zone['id']) as $r) {
            if (strtoupper($r['type']) !== 'TXT') continue;
            if (strtolower($r['name']) === strtolower($name) && stripos($r['value'], $prefix) === 0) { $existing = $r; break; }
        }
        try {
            if ($existing) {
                if ($existing['value'] === $value) {
                    return ['ok' => true, 'message' => $label . ' record already exists'];
                }
                $dnsZone->updateRecord($existing['id'], ['type' => 'TXT', 'name' => $name, 'value' => $value, 'ttl' => (int)$existing['ttl']]);
            } else {
                $dnsZone->addRecord(['zone_id' => $zone['id'], 'type' => 'TXT', 'name' => $name, 'value' => $value, 'ttl' => 3600]);
            }
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
        $sync = (new Hosting())->syncDns($host);
        $msg = $label . ' record saved in the local DNS zone for ' . $host;
        if (Host::hasHelper() && empty($sync['ok'])) {
            $msg .= '. BIND sync failed: ' . ($sync['message'] ?? 'unknown error');
        }
        return ['ok' => true, 'message' => $msg];
    }

    private function buildSpfValue($ip, $options) {
        $parts = ['v=spf1', 'a', 'mx', 'ip4:' . $ip];
        $opt = is_array($options) ? $options : [];
        $list = function ($key) use ($opt) {
            $v = $opt[$key] ?? [];
            if (!is_array($v)) $v = preg_split('/[\s,;]+/', (string)$v, -1, PREG_SPLIT_NO_EMPTY);
            return array_values(array_filter(array_map(fn($x) => trim((string)$x), $v), fn($x) => $x !== ''));
        };
        $hostRe = '/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/i';
        foreach ($list('hosts') as $h) {
            if (!preg_match($hostRe, $h)) return '';
            $parts[] = 'a:' . strtolower($h);
        }
        foreach ($list('mxs') as $h) {
            if (!preg_match($hostRe, $h)) return '';
            $parts[] = 'mx:' . strtolower($h);
        }
        foreach ($list('ip4s') as $x) {
            if (!filter_var($x, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) return '';
            $parts[] = 'ip4:' . $x;
        }
        foreach ($list('ip6s') as $x) {
            if (!filter_var($x, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) return '';
            $parts[] = 'ip6:' . $x;
        }
        foreach ($list('includes') as $h) {
            if (!preg_match($hostRe, $h)) return '';
            $parts[] = 'include:' . strtolower($h);
        }
        $head = array_shift($parts);
        $parts = array_values(array_unique($parts));
        $parts[] = !empty($opt['exclude_all']) ? '-all' : '~all';
        return implode(' ', array_merge([$head], $parts));
    }

    public function dkimEnable($domain) {
        $out = Host::priv(['dkim-enable', strtolower($domain)], null, 60);
        return ['ok' => $out['ok'], 'message' => $out['output']];
    }

    public function dkimRecord($domain) {
        $out = Host::priv(['dkim-show', strtolower($domain)]);
        if (!$out['ok']) return '';
        // opendkim-genkey output: mail._domainkey IN TXT ( "v=DKIM1; h=sha256; k=rsa; " "p=..." )
        $value = preg_replace('/\s*;\s*/', ';', $out['output']);
        if (preg_match_all('/"([^"]*)"/', $out['output'], $m)) {
            $value = implode('', $m[1]);
        }
        return trim($value);
    }

    /* ------------------------------------------------------------- routing */

    public function routes() {
        return $this->store->get('mail_routes', ['transports' => [], 'split' => [], 'relay' => ['enabled' => false, 'host' => '', 'port' => 587, 'user' => '']]);
    }

    public function addTransport($domain, $destination) {
        $domain = strtolower(trim($domain));
        $destination = trim($destination);
        if (!preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $domain)) {
            return ['ok' => false, 'message' => 'Invalid domain'];
        }
        if (!preg_match('/^(smtp|relay|lmtp|uucp|local|virtual|discard|error):/', $destination) && !preg_match('/^\[[A-Za-z0-9.:-]+\](:[0-9]+)?$/', $destination)) {
            return ['ok' => false, 'message' => 'Destination must look like smtp:[mx.example.com]:25'];
        }
        $data = $this->routes();
        $data['transports'][$domain] = $destination;
        $this->store->put('mail_routes', $data);
        return $this->applyTransports();
    }

    public function removeTransport($domain) {
        $data = $this->routes();
        unset($data['transports'][$domain]);
        $this->store->put('mail_routes', $data);
        return $this->applyTransports();
    }

    public function addSplit($domain, $host, $port = 25) {
        $domain = strtolower(trim($domain));
        if (!preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $domain) || !preg_match('/^[A-Za-z0-9.-]+$/', $host)) {
            return ['ok' => false, 'message' => 'Invalid domain or host'];
        }
        $data = $this->routes();
        $data['split'][$domain] = 'smtp:[' . $host . ']:' . (int)$port;
        $this->store->put('mail_routes', $data);
        return $this->applyTransports();
    }

    public function removeSplit($domain) {
        $data = $this->routes();
        unset($data['split'][$domain]);
        $this->store->put('mail_routes', $data);
        return $this->applyTransports();
    }

    private function applyTransports() {
        $data = $this->routes();
        $lines = ['# Managed by Web Control Panel'];
        foreach (($data['transports'] ?? []) as $domain => $dest) {
            $lines[] = $domain . ' ' . $dest;
        }
        foreach (($data['split'] ?? []) as $domain => $dest) {
            $lines[] = $domain . ' ' . $dest;
        }
        $out = Host::priv(['postfix-transport'], implode("\n", $lines) . "\n");
        return ['ok' => $out['ok'] || !Host::hasHelper(), 'message' => $out['output'] ?: 'Saved'];
    }

    public function saveRelay($host, $port, $user, $pass, $enabled) {
        $host = trim($host);
        $port = (int)$port;
        if ($enabled && (!preg_match('/^[A-Za-z0-9.-]+$/', $host) || $port < 1 || $port > 65535)) {
            return ['ok' => false, 'message' => 'Enter a valid relay host and port'];
        }
        $payload = json_encode(['host' => $host, 'port' => $port, 'user' => $user, 'pass' => $pass, 'enabled' => (bool)$enabled]);
        $out = Host::priv(['postfix-relay'], $payload);
        $data = $this->routes();
        $data['relay'] = ['enabled' => (bool)$enabled, 'host' => $host, 'port' => $port, 'user' => $user, 'updated' => date('c')];
        $this->store->put('mail_routes', $data);
        return ['ok' => $out['ok'] || !Host::hasHelper(), 'message' => $out['output'] ?: 'Saved'];
    }

    /* ------------------------------------------------------------------ TLS */

    public function tlsStatus() {
        $certPath = '/etc/ssl/certs/ssl-cert-snakeoil.pem';
        foreach (['/etc/ssl/cpanel/' . (gethostname() ?: 'localhost') . '.crt', '/etc/letsencrypt/live/' . (gethostname() ?: 'localhost') . '/fullchain.pem', $certPath] as $c) {
            if (is_file($c)) { $certPath = $c; break; }
        }
        $info = [];
        if (is_file($certPath) && function_exists('openssl_x509_parse')) {
            $parsed = @openssl_x509_parse((string)@file_get_contents($certPath));
            if ($parsed) {
                $info = [
                    'subject' => $parsed['subject']['CN'] ?? '',
                    'issuer'  => $parsed['issuer']['O'] ?? ($parsed['issuer']['CN'] ?? ''),
                    'valid_to'=> date('Y-m-d', $parsed['validTo_time_t'] ?? time()),
                    'days'    => (int)ceil((($parsed['validTo_time_t'] ?? time()) - time()) / 86400),
                ];
            }
        }
        $postfixTls = Host::run('postconf -h smtpd_tls_security_level smtp_tls_security_level 2>/dev/null', 5);
        $dovecotTls = Host::run('doveconf -n ssl 2>/dev/null | head -5', 5);
        return [
            'cert_path' => $certPath,
            'cert'      => $info,
            'postfix'   => trim($postfixTls['output']),
            'dovecot'   => trim($dovecotTls['output']),
        ];
    }

    /* ------------------------------------------------------------ boxtrapper */

    public function boxtrapper() {
        return $this->store->get('boxtrapper', ['enabled' => false, 'mailboxes' => [], 'whitelist' => [], 'blacklist' => []]);
    }

    public function saveBoxtrapper(array $data) {
        $cfg = [
            'enabled'   => !empty($data['enabled']),
            'mailboxes' => array_values(array_filter(array_map('trim', (array)($data['mailboxes'] ?? [])))),
            'whitelist' => $this->cleanAddressList($data['whitelist'] ?? ''),
            'blacklist' => $this->cleanAddressList($data['blacklist'] ?? ''),
            'updated'   => date('c'),
        ];
        $this->store->put('boxtrapper', $cfg);
        return ['ok' => true, 'message' => 'BoxTrapper settings saved'];
    }
}
