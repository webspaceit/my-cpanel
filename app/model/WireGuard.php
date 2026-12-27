<?php
/**
 * WireGuard - VPN status and peer management through cpanel-helper.
 *
 * The helper owns /etc/wireguard/wg0.conf and /etc/wireguard/clients/*.conf.
 * This model only validates input and reads the helper output.
 */
class WireGuard {
    private $iface = 'wg0';

    public function available() {
        return Host::isLinux() && Host::hasHelper();
    }

    private function emptyStatus($available) {
        return [
            'installed'  => false,
            'active'     => false,
            'iface'      => $this->iface,
            'port'       => 51820,
            'address'    => '',
            'public_key' => '',
            'peers'      => [],
            'available'  => $available,
        ];
    }

    public function status() {
        if (!$this->available()) return $this->emptyStatus(false);
        $out = Host::priv(['wireguard', 'status'], null, 15);
        $data = is_array($out) ? json_decode((string)($out['output'] ?? ''), true) : null;
        if (!is_array($data)) return $this->emptyStatus(true);
        $status = $this->emptyStatus(true);
        foreach (['installed', 'active'] as $k) $status[$k] = !empty($data[$k]);
        foreach (['iface', 'address', 'public_key'] as $k) {
            if (isset($data[$k]) && is_string($data[$k])) $status[$k] = $data[$k];
        }
        $status['port'] = (int)($data['port'] ?? 51820);
        $status['peers'] = [];
        foreach ((array)($data['peers'] ?? []) as $p) {
            if (!is_array($p)) continue;
            $status['peers'][] = [
                'name'             => (string)($p['name'] ?? ''),
                'public_key'       => (string)($p['public_key'] ?? ''),
                'allowed_ips'      => (string)($p['allowed_ips'] ?? ''),
                'endpoint'         => (string)($p['endpoint'] ?? ''),
                'latest_handshake' => (int)($p['latest_handshake'] ?? 0),
                'rx'               => (int)($p['rx'] ?? 0),
                'tx'               => (int)($p['tx'] ?? 0),
                'has_config'       => !empty($p['has_config']),
            ];
        }
        return $status;
    }

    public function validName($name) {
        return (bool)preg_match('/^[a-z0-9][a-z0-9_-]{0,31}$/', (string)$name);
    }

    private function cleanError($output) {
        $text = trim((string)$output);
        $text = preg_replace('/^ERROR:\s*/i', '', $text);
        $text = preg_replace('/^cpanel-helper:\s*/i', '', $text);
        if ($text === '') $text = 'WireGuard command failed';
        return $text;
    }

    public function addPeer($name, $allowedIps = '0.0.0.0/0', $dns = '', $endpoint = '') {
        $name = strtolower(trim((string)$name));
        if (!$this->validName($name)) {
            return ['ok' => false, 'error' => 'Enter a peer name with lowercase letters, numbers, - or _ only (max 32).'];
        }
        $allowedIps = trim((string)$allowedIps);
        if ($allowedIps === '') $allowedIps = '0.0.0.0/0';
        $dns = trim((string)$dns);
        $endpoint = trim((string)$endpoint);
        if ($endpoint !== '' && !filter_var($endpoint, FILTER_VALIDATE_IP)) $endpoint = '';

        $out = Host::priv(['wireguard', 'add', $name, $allowedIps, $dns, $endpoint], null, 30);
        if (empty($out['ok'])) return ['ok' => false, 'error' => $this->cleanError($out['output'] ?? '')];

        $cfg = Host::priv(['wireguard', 'client-config', $name], null, 15);
        return ['ok' => true, 'name' => $name, 'config' => !empty($cfg['ok']) ? (string)$cfg['output'] : ''];
    }

    public function deletePeer($name) {
        $name = strtolower(trim((string)$name));
        if (!$this->validName($name)) return ['ok' => false, 'error' => 'Invalid peer name'];
        $out = Host::priv(['wireguard', 'delete', $name], null, 30);
        if (empty($out['ok'])) return ['ok' => false, 'error' => $this->cleanError($out['output'] ?? '')];
        return ['ok' => true];
    }

    public function clientConfig($name) {
        $name = strtolower(trim((string)$name));
        if (!$this->validName($name)) return ['ok' => false, 'error' => 'Invalid peer name'];
        $out = Host::priv(['wireguard', 'client-config', $name], null, 15);
        if (empty($out['ok'])) return ['ok' => false, 'error' => $this->cleanError($out['output'] ?? '')];
        return ['ok' => true, 'config' => (string)$out['output']];
    }

    public function setActive($active) {
        $out = Host::priv(['wireguard', $active ? 'start' : 'stop'], null, 30);
        if (empty($out['ok'])) return ['ok' => false, 'error' => $this->cleanError($out['output'] ?? '')];
        return ['ok' => true];
    }
}
