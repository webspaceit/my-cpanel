<?php
/**
 * Security - firewall, fail2ban, SSH and login-failure diagnostics.
 */
class Security {
    public function firewall() {
        // ufw needs root to read the rules, so use the helper when it is installed.
        $status = Host::hasHelper()
            ? Host::priv(['firewall', 'status'], null, 15)
            : Host::run('ufw status numbered 2>&1', 10);
        $active = stripos($status['output'], 'Status: active') !== false;
        $rules = [];
        foreach (preg_split('/\r?\n/', $status['output']) as $line) {
            if (preg_match('/^\[\s*(\d+)\]\s+(.+?)\s{2,}(.+)$/', trim($line), $m)) {
                $rules[] = ['number' => (int)$m[1], 'to' => trim($m[2]), 'action' => trim($m[3])];
            }
        }
        return [
            'installed' => Host::binaryAvailable('ufw'),
            'active'    => $active,
            'rules'     => $rules,
            'raw'       => $status['output'],
        ];
    }

    public function firewallAction($action, $target = '', $number = 0) {
        $args = ['firewall', $action];
        if ($action === 'delete') $args[] = (string)(int)$number;
        elseif ($target !== '') $args[] = $target;
        $out = Host::priv($args, null, 60);
        return ['ok' => $out['ok'], 'message' => $out['output']];
    }

    public function fail2ban() {
        $jails = [];
        // fail2ban-client needs root to read the jails, so use the helper when it is installed.
        $status = Host::hasHelper()
            ? Host::priv(['fail2ban', 'status'], null, 15)
            : Host::run('fail2ban-client status 2>&1', 10);
        if (preg_match('/Jail list:\s*(.+)$/i', $status['output'], $m)) {
            foreach (preg_split('/[\s,]+/', trim($m[1])) as $jail) {
                if ($jail === '') continue;
                $detail = Host::priv(['fail2ban', 'jail', $jail]);
                $info = ['name' => $jail, 'banned' => 0, 'banned_ips' => []];
                if ($detail['ok']) {
                    if (preg_match('/Currently banned:\s*(\d+)/', $detail['output'], $b)) $info['banned'] = (int)$b[1];
                    if (preg_match('/Banned IP list:\s*(.+)$/m', $detail['output'], $b)) {
                        $info['banned_ips'] = preg_split('/\s+/', trim($b[1]));
                    }
                }
                $jails[] = $info;
            }
        }
        return [
            'installed' => Host::binaryAvailable('fail2ban-client'),
            'active'    => Host::serviceStatus('fail2ban'),
            'jails'     => $jails,
            'raw'       => $status['output'],
        ];
    }

    public function unban($jail, $ip) {
        $out = Host::priv(['fail2ban', 'unban', $jail, $ip]);
        return ['ok' => $out['ok'], 'message' => $out['output']];
    }

    public function ssh() {
        $defaults = ['port' => 22, 'password' => 'yes', 'root' => 'yes'];
        if (Host::hasHelper()) {
            $out = Host::priv(['ssh-get']);
        } else {
            $out = Host::run('sshd -T 2>/dev/null | grep -E "^(port|passwordauthentication|permitrootlogin)"', 5);
        }
        if ($out['ok'] && $out['output'] !== '') {
            if (preg_match('/^port=(\d+)/m', $out['output'], $m)) $defaults['port'] = (int)$m[1];
            if (preg_match('/^password=(\w+)/m', $out['output'], $m)) $defaults['password'] = $m[1];
            if (preg_match('/^root=(\S+)/m', $out['output'], $m)) $defaults['root'] = $m[1];
        } else {
            $conf = @file_get_contents('/etc/ssh/sshd_config') ?: '';
            if (preg_match('/^\s*Port\s+(\d+)/mi', $conf, $m)) $defaults['port'] = (int)$m[1];
            if (preg_match('/^\s*PasswordAuthentication\s+(\w+)/mi', $conf, $m)) $defaults['password'] = $m[1];
            if (preg_match('/^\s*PermitRootLogin\s+(\S+)/mi', $conf, $m)) $defaults['root'] = $m[1];
        }
        return $defaults;
    }

    public function saveSsh(array $data) {
        $port = (int)($data['port'] ?? 22);
        if ($port < 1 || $port > 65535) return ['ok' => false, 'message' => 'Invalid SSH port'];
        $payload = json_encode([
            'port'          => $port,
            'password_auth' => !empty($data['password_auth']),
            'root_login'    => in_array($data['root_login'] ?? 'prohibit-password', ['yes', 'no', 'prohibit-password', 'forced-commands-only'], true)
                ? $data['root_login'] : 'prohibit-password',
        ]);
        $out = Host::priv(['ssh-set'], $payload);
        return ['ok' => $out['ok'], 'message' => $out['output']];
    }

    public function loginFailures($limit = 200) {
        $path = '/var/log/auth.log';
        $text = Host::tail($path, 5000);
        $ips = [];
        $users = [];
        $rows = [];
        foreach (preg_split('/\r?\n/', $text) as $line) {
            if (stripos($line, 'Failed password') === false && stripos($line, 'authentication failure') === false) continue;
            $ip = '';
            if (preg_match('/from\s+([0-9a-fA-F:.]+)/', $line, $m)) $ip = $m[1];
            elseif (preg_match('/rhost=([0-9a-fA-F:.]+)/', $line, $m)) $ip = $m[1];
            $user = '';
            if (preg_match('/for (?:invalid user )?(\S+) from/', $line, $m)) $user = $m[1];
            elseif (preg_match('/user=(\S+)/', $line, $m)) $user = $m[1];
            if ($ip) $ips[$ip] = ($ips[$ip] ?? 0) + 1;
            if ($user) $users[$user] = ($users[$user] ?? 0) + 1;
            $rows[] = ['line' => $line, 'ip' => $ip, 'user' => $user];
        }
        arsort($ips);
        arsort($users);
        return [
            'available' => $text !== '',
            'rows'      => array_slice(array_reverse($rows), 0, $limit),
            'by_ip'     => array_slice($ips, 0, 20, true),
            'by_user'   => array_slice($users, 0, 20, true),
            'total'     => count($rows),
        ];
    }

    public function recentLogins($limit = 100) {
        $text = Host::tail('/var/log/auth.log', 5000);
        $rows = [];
        foreach (preg_split('/\r?\n/', $text) as $line) {
            if (stripos($line, 'Accepted ') === false) continue;
            if (preg_match('/^(\w{3}\s+\d+\s+\d+:\d+:\d+).*Accepted (\S+) for (\S+) from ([0-9a-fA-F:.]+)/', $line, $m)) {
                $rows[] = ['time' => $m[1], 'method' => $m[2], 'user' => $m[3], 'ip' => $m[4]];
            }
        }
        $rows = array_reverse($rows);
        return array_slice($rows, 0, $limit);
    }

    public function audit() {
        $checks = [];
        $checks[] = [
            'name' => 'Firewall enabled',
            'ok'   => $this->firewall()['active'],
            'hint' => 'Enable UFW and allow 22, 80, 443, 25, 587, 993, 21.',
        ];
        $checks[] = [
            'name' => 'Fail2ban running',
            'ok'   => Host::serviceStatus('fail2ban'),
            'hint' => 'Install fail2ban to block brute-force login attempts.',
        ];
        $ssh = $this->ssh();
        $checks[] = [
            'name' => 'SSH root login restricted',
            'ok'   => in_array($ssh['root'], ['no', 'prohibit-password'], true),
            'hint' => 'Set PermitRootLogin to prohibit-password and use sudo.',
        ];
        $checks[] = [
            'name' => 'Panel served over HTTPS',
            'ok'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'hint' => 'Issue a certificate from SSL / TLS → Automatic SSL.',
        ];
        $checks[] = [
            'name' => 'Hosting helper installed',
            'ok'   => Host::hasHelper(),
            'hint' => 'Run deploy/ubuntu/install.sh on the VPS.',
        ];
        $expiring = 0;
        foreach ((new SslCert())->list() as $cert) {
            if (strtotime($cert['valid_to']) < time() + 30 * 86400) $expiring++;
        }
        $checks[] = [
            'name' => 'No certificates expiring in 30 days',
            'ok'   => $expiring === 0,
            'hint' => $expiring . ' certificate(s) expire soon. Use Automatic SSL to renew.',
        ];
        $updates = Host::run('apt-get -s upgrade 2>/dev/null | grep -c "^Inst"', 30);
        $pending = (int)trim($updates['output']);
        $checks[] = [
            'name' => 'Operating system up to date',
            'ok'   => $pending === 0,
            'hint' => $pending . ' package update(s) pending. Run apt-get upgrade.',
        ];
        $score = $checks ? (int)round(count(array_filter($checks, fn($c) => $c['ok'])) / count($checks) * 100) : 0;
        return ['score' => $score, 'checks' => $checks];
    }
}
