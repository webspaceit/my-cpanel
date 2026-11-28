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

    public function deliverability($domain) {
        $domain = strtolower($domain);
        $result = ['domain' => $domain, 'spf' => null, 'dmarc' => null, 'dkim' => null, 'mx' => []];
        foreach (@dns_get_record($domain, DNS_TXT) ?: [] as $r) {
            $txt = $r['txt'] ?? '';
            if ($txt === '' && !empty($r['entries'])) $txt = implode('', $r['entries']);
            if (stripos($txt, 'v=spf1') === 0) { $result['spf'] = $txt; break; }
        }
        foreach (@dns_get_record('_dmarc.' . $domain, DNS_TXT) ?: [] as $r) {
            $txt = $r['txt'] ?? '';
            if ($txt === '' && !empty($r['entries'])) $txt = implode('', $r['entries']);
            if (stripos($txt, 'v=DMARC1') === 0) { $result['dmarc'] = $txt; break; }
        }
        $out = Host::priv(['dkim-show', $domain]);
        if ($out['ok']) {
            $result['dkim'] = trim($out['output']);
        }
        $mxs = @dns_get_record($domain, DNS_MX) ?: [];
        usort($mxs, fn($a, $b) => ($a['pri'] ?? 0) - ($b['pri'] ?? 0));
        $result['mx'] = $mxs;
        $result['recommendations'] = [];
        if (!$result['spf']) $result['recommendations'][] = ['type' => 'TXT', 'name' => $domain, 'value' => 'v=spf1 mx ~all', 'purpose' => 'SPF'];
        if (!$result['dmarc']) $result['recommendations'][] = ['type' => 'TXT', 'name' => '_dmarc.' . $domain, 'value' => 'v=DMARC1; p=quarantine; rua=mailto:postmaster@' . $domain, 'purpose' => 'DMARC'];
        $result['expected_mx'] = 'mail.' . $domain;
        return $result;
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
