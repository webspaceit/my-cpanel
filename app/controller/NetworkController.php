<?php
class NetworkController extends Controller {
    private $network;

    public function __construct() {
        parent::__construct();
        Domain::ensureTables();
        $this->network = new Network();
    }

    /* ============================================================
       Pages
       ============================================================ */

    public function ips($params = []) {
        $this->render('network/ips', [
            'pageTitle' => 'IP List',
            'activeNav' => 'network',
            'ips'       => $this->network->allIps(),
            'title'     => 'IP List',
            'mode'      => 'all',
        ]);
    }

    public function ipUsage($params = []) {
        $ips = array_values(array_filter($this->network->allIps(), fn($r) => !empty($r['users'])));
        $this->render('network/ips', [
            'pageTitle' => 'Show IP Address Usage',
            'activeNav' => 'network',
            'ips'       => $ips,
            'title'     => 'Show IP Address Usage',
            'mode'      => 'usage',
        ]);
    }

    public function reservedIps($params = []) {
        $ips = array_values(array_filter($this->network->allIps(), fn($r) => !empty($r['reserved'])));
        $this->render('network/ips', [
            'pageTitle' => 'Reserved/Locked IPs',
            'activeNav' => 'network',
            'ips'       => $ips,
            'title'     => 'Reserved/Locked IPs',
            'mode'      => 'reserved',
        ]);
    }

    public function addIp($params = []) {
        $this->render('network/add_ip', [
            'pageTitle' => 'Add IP',
            'activeNav' => 'network',
            'network'   => $this->network,
        ]);
    }

    public function resolver($params = []) {
        $this->render('network/resolver', [
            'pageTitle' => 'Resolver Configuration',
            'activeNav' => 'network',
            'cfg'       => $this->network->resolverGet(),
        ]);
    }

    public function ipMigration($params = []) {
        $this->render('network/ip_migration', [
            'pageTitle' => 'IP Migration',
            'activeNav' => 'network',
        ]);
    }

    /* ============================================================
       API
       ============================================================ */

    public function apiAddIp() {
        $this->json();
        $d = $this->input();
        $ip = trim((string)($d['ip'] ?? ''));
        $dedicated = !empty($d['dedicated']);
        $reserved  = !empty($d['reserved']);
        $status    = array_key_exists('status', $d) ? !empty($d['status']) : true;
        $out = $this->network->addIp($ip, $dedicated, $reserved, $status);
        if (empty($out['ok'])) return $this->err(400, $out['error']);
        echo json_encode(['success' => true, 'message' => 'IP address added: ' . $out['ip']]);
    }

    public function apiDeleteIp($params = []) {
        $this->json();
        $out = $this->network->removeIp($params['id'] ?? '');
        if (empty($out['ok'])) return $this->err(400, $out['error']);
        echo json_encode(['success' => true]);
    }

    public function apiUpdateIp($params = []) {
        $this->json();
        $out = $this->network->updateIp($params['id'] ?? '', $this->input());
        if (empty($out['ok'])) return $this->err(400, $out['error']);
        echo json_encode(['success' => true, 'message' => 'IP address updated']);
    }

    public function apiToggleIp($params = []) {
        $this->json();
        $d = $this->input();
        $key = ($d['key'] ?? '') === 'reserved' ? 'reserved' : 'status';
        $out = $this->network->setFlag($params['id'] ?? '', $key);
        if (empty($out['ok'])) return $this->err(400, $out['error']);
        echo json_encode(['success' => true, 'value' => $out['value']]);
    }

    public function apiRebuildPool() {
        $this->json();
        $added = $this->network->rebuildPool();
        echo json_encode(['success' => true, 'message' => 'IP pool rebuilt. ' . $added . ' new IP address(es) added.']);
    }

    public function apiResolver() {
        $this->json();
        $d = $this->input();
        $out = $this->network->resolverSet($d['primary'] ?? '', $d['secondary'] ?? '', $d['tertiary'] ?? '');
        if (empty($out['ok'])) return $this->err(400, $out['error']);
        echo json_encode(['success' => true, 'message' => $out['message']]);
    }

    public function apiIpMigration() {
        $this->json();
        $d = $this->input();
        $out = $this->network->migrate($d['ips'] ?? '');
        if (empty($out['ok'])) return $this->err(400, $out['error']);
        echo json_encode(['success' => true, 'message' => 'IP migration finished. ' . $out['added'] . ' new IP address(es) added to the pool.']);
    }

    private function json() { header('Content-Type: application/json'); }
    private function input() { return json_decode(file_get_contents('php://input'), true) ?? []; }
    private function err($code, $msg) {
        http_response_code($code);
        echo json_encode(['success' => false, 'error' => $msg]);
    }
}
