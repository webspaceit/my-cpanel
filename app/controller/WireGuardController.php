<?php
class WireGuardController extends Controller {
    private $wg;

    public function __construct() {
        parent::__construct();
        $this->wg = new WireGuard();
    }

    public function index($params = []) {
        $this->render('network/wireguard', [
            'pageTitle' => 'WireGuard VPN',
            'activeNav' => 'network',
            'wg'        => $this->wg->status(),
            'endpoint'  => $this->endpointIp(),
        ]);
    }

    public function apiAdd() {
        $this->json();
        $d = $this->input();
        $allowed = trim((string)($d['allowed_ips'] ?? '0.0.0.0/0'));
        if ($allowed === '') $allowed = '0.0.0.0/0';
        $dns = trim((string)($d['dns'] ?? ''));
        $out = $this->wg->addPeer($d['name'] ?? '', $allowed, $dns, $this->endpointIp());
        if (empty($out['ok'])) return $this->err(400, $out['error']);
        echo json_encode([
            'success' => true,
            'message' => 'Peer added: ' . $out['name'],
            'name'    => $out['name'],
            'config'  => $out['config'] ?? '',
        ]);
    }

    public function apiConfig() {
        $this->json();
        $d = $this->input();
        $out = $this->wg->clientConfig($d['name'] ?? '');
        if (empty($out['ok'])) return $this->err(400, $out['error']);
        echo json_encode(['success' => true, 'config' => $out['config']]);
    }

    public function apiDelete($params = []) {
        $this->json();
        $name = strtolower(trim((string)($params['name'] ?? '')));
        $out = $this->wg->deletePeer($name);
        if (empty($out['ok'])) return $this->err(400, $out['error']);
        echo json_encode(['success' => true, 'message' => 'Peer deleted: ' . $name]);
    }

    public function apiToggle() {
        $this->json();
        $d = $this->input();
        $on = !empty($d['active']);
        $out = $this->wg->setActive($on);
        if (empty($out['ok'])) return $this->err(400, $out['error']);
        echo json_encode(['success' => true, 'message' => $on ? 'WireGuard started' : 'WireGuard stopped']);
    }

    private function endpointIp() {
        $ip = (string)($_SERVER['SERVER_ADDR'] ?? '');
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        return '';
    }

    private function json() { header('Content-Type: application/json'); }
    private function input() { return json_decode(file_get_contents('php://input'), true) ?? []; }
    private function err($code, $msg) {
        http_response_code($code);
        echo json_encode(['success' => false, 'error' => $msg]);
    }
}
