<?php
class DnsController extends Controller {
    private $dns;

    public function __construct() {
        parent::__construct();
        DnsZone::ensureTables();
        $this->dns = new DnsZone();
    }

    public function index() {
        $this->dns->syncFromDomains();
        $zones = $this->dns->getZones();
        $signed = [];
        foreach ($zones as $z) {
            $signed[$z['domain']] = $this->dnssecInfo($z['domain']);
        }
        $this->render('dns/index', [
            'pageTitle' => 'DNS Zone Editor',
            'activeNav' => 'dns',
            'zones' => $zones,
            'signed' => $signed,
        ]);
    }

    public function dnssec() {
        $this->dns->syncFromDomains();
        $zones = $this->dns->getZones();
        $status = [];
        foreach ($zones as $z) $status[$z['domain']] = $this->dnssecInfo($z['domain']);
        $this->render('dns/dnssec', [
            'pageTitle' => 'DNSSEC',
            'activeNav' => 'dns',
            'zones' => $zones,
            'status' => $status,
            'caps' => Host::capabilities(),
        ]);
    }

    private function dnssecInfo($domain) {
        $out = Host::priv(['dnssec-status', $domain]);
        $info = ['signed' => false, 'ds' => '', 'available' => Host::binaryAvailable('dnssec-keygen')];
        if ($out['ok']) {
            if (preg_match('/^signed=(\d)/m', $out['output'], $m)) $info['signed'] = (bool)(int)$m[1];
            if (preg_match('/^ds=(.*)$/m', $out['output'], $m)) $info['ds'] = trim($m[1]);
        }
        return $info;
    }

    public function apiDnssec() {
        header('Content-Type: application/json');
        $d = $this->input();
        $domain = strtolower(trim($d['domain'] ?? ''));
        $action = $d['action'] ?? '';
        $zone = $this->dns->getZoneByDomain($domain);
        if (!$zone) {
            http_response_code(404);
            return print json_encode(['success' => false, 'error' => 'No DNS zone for this domain']);
        }
        if (!in_array($action, ['enable', 'disable'], true)) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Invalid action']);
        }
        $sync = (new Hosting())->syncDns($domain);
        if (!$sync['ok'] && Host::hasHelper()) {
            // Continue: DNSSEC needs BIND; report the sync error if it fails.
        }
        $out = Host::priv([$action === 'enable' ? 'dnssec-enable' : 'dnssec-disable', $domain], null, 120);
        echo json_encode([
            'success' => $out['ok'],
            'message' => $out['output'],
            'ds'      => $action === 'enable' ? $this->dnssecInfo($domain)['ds'] : '',
            'error'   => $out['ok'] ? null : $out['output'],
        ]);
    }

    public function zone($params = []) {
        $id = (int)($params['id'] ?? $_GET['id'] ?? 0);
        $zone = $this->dns->getZone($id);
        if (!$zone) {
            header('Location: ' . panel_baseurl() . '/dns');
            exit;
        }
        $this->render('dns/zone', [
            'pageTitle' => 'Zone: ' . $zone['domain'],
            'activeNav' => 'dns',
            'zone' => $zone,
            'records' => $this->dns->getRecords($id),
            'types' => DnsZone::TYPES
        ]);
    }

    private function input() {
        $data = json_decode(file_get_contents('php://input'), true);
        return $data ?: $_POST;
    }

    public function apiCreateRecord() {
        header('Content-Type: application/json');
        try {
            $d = $this->input();
            $id = $this->dns->addRecord([
                'zone_id' => (int)$d['zone_id'],
                'type' => $d['type'],
                'name' => $d['name'] ?? '@',
                'value' => $d['value'],
                'ttl' => $d['ttl'] ?? 3600,
                'priority' => $d['priority'] ?? null,
            ]);
            $this->syncZone((int)$d['zone_id']);
            echo json_encode(['success' => true, 'id' => $id]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiUpdateRecord($params = []) {
        header('Content-Type: application/json');
        try {
            $d = $this->input();
            $rows = $this->dns->updateRecord((int)$params['id'], [
                'type' => $d['type'],
                'name' => $d['name'] ?? '@',
                'value' => $d['value'],
                'ttl' => $d['ttl'] ?? 3600,
                'priority' => $d['priority'] ?? null,
            ]);
            $this->syncZone((int)($d['zone_id'] ?? 0));
            echo json_encode(['success' => true, 'updated' => $rows]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiDeleteRecord($params = []) {
        header('Content-Type: application/json');
        $rows = $this->dns->deleteRecord((int)$params['id']);
        echo json_encode(['success' => true, 'deleted' => $rows]);
    }

    private function syncZone($zoneId) {
        $zone = $zoneId ? $this->dns->getZone($zoneId) : null;
        if ($zone) (new Hosting())->syncDns($zone['domain']);
    }

    public function apiSync() {
        header('Content-Type: application/json');
        $added = $this->dns->syncFromDomains();
        $synced = (new Hosting())->syncAllDns();
        echo json_encode(['success' => true, 'created' => $added, 'synced' => $synced]);
    }

    public function zoneFile($params = []) {
        $id = (int)($_GET['id'] ?? 0);
        $zone = $this->dns->getZone($id);
        $content = $zone ? $this->dns->zoneFile($id) : null;
        if (!$content) {
            http_response_code(404);
            exit('Zone not found');
        }
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="db.' . $zone['domain'] . '.txt"');
        echo $content;
    }
}