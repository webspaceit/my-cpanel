<?php
class SslController extends Controller {
    private $certs;
    private $domains;
    private $hosting;

    public function __construct() {
        parent::__construct();
        SslCert::ensureTables();
        Domain::ensureTables();
        $this->certs = new SslCert();
        $this->domains = (new Domain())->getAll();
        $this->hosting = new Hosting();
    }

    public function index() {
        $list = $this->certs->list();
        foreach ($list as &$c) {
            $c['status'] = $this->certs->status($c);
            $c['size_h'] = round(strlen($c['cert_pem']) / 1024, 1);
        }
        unset($c);
        $auto = [];
        foreach ($this->domains as $d) {
            $meta = $this->hosting->meta($d['name']);
            $auto[$d['name']] = [
                'domain' => $d['name'],
                'ssl'    => !empty($meta['ssl']),
                'auto'   => !empty($meta['ssl_auto']),
                'provisioned' => !empty($meta['provisioned_at']),
            ];
        }
        $tab = preg_replace('/[^a-z]/', '', $_GET['tab'] ?? 'certs');
        $this->render('ssl/index', [
            'pageTitle' => 'SSL / TLS Certificates',
            'activeNav' => 'ssl',
            'certs' => $list,
            'domains' => $this->domains,
            'keys' => $this->certs->listKeys(),
            'csrs' => $this->certs->listCsrs(),
            'auto' => $auto,
            'tab' => $tab,
            'hosting' => $this->hosting->status(),
        ]);
    }

    private function input() {
        $data = json_decode(file_get_contents('php://input'), true);
        return $data ?: $_POST;
    }

    public function apiGenerate() {
        header('Content-Type: application/json');
        try {
            $d = $this->input();
            $domain = strtolower(trim($d['domain'] ?? ''));
            if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9.-]*\.[a-zA-Z]{2,}$/', $domain)) {
                throw new RuntimeException('Invalid domain name');
            }
            list($certPem, $keyPem) = $this->certs->generateSelfSigned($domain);
            $id = $this->certs->save($domain, $certPem, $keyPem, 'self-signed');
            $deployed = null;
            if (!empty($d['deploy'])) {
                $deployed = $this->hosting->installSsl($domain, $certPem, $keyPem);
                if (!$deployed['ok']) throw new RuntimeException($deployed['message']);
            }
            echo json_encode(['success' => true, 'id' => $id, 'message' => 'Self-signed certificate generated for ' . $domain]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiInstall() {
        header('Content-Type: application/json');
        try {
            $d = $this->input();
            $domain = strtolower(trim($d['domain'] ?? ''));
            $certPem = trim($d['cert_pem'] ?? '');
            $keyPem = trim($d['key_pem'] ?? '');
            if ($domain === '' || !str_starts_with($certPem, '-----BEGIN')) {
                throw new RuntimeException('A domain and a full PEM certificate are required');
            }
            if ($keyPem === '' && !empty($d['deploy'])) {
                throw new RuntimeException('The private key is required to install a certificate on the web server');
            }
            $id = $this->certs->save($domain, $certPem, $keyPem, 'custom');
            if (!empty($d['deploy'])) {
                $out = $this->hosting->installSsl($domain, $certPem, $keyPem);
                if (!$out['ok']) throw new RuntimeException($out['message']);
            }
            echo json_encode(['success' => true, 'id' => $id, 'message' => 'Certificate installed']);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiDelete() {
        header('Content-Type: application/json');
        $d = $this->input();
        $rows = $this->certs->delete((int)($d['id'] ?? 0));
        echo json_encode(['success' => true, 'deleted' => $rows]);
    }

    public function apiDeployCert() {
        header('Content-Type: application/json');
        $d = $this->input();
        $cert = $this->certs->get((int)($d['id'] ?? 0));
        if (!$cert) {
            http_response_code(404);
            return print json_encode(['success' => false, 'error' => 'Certificate not found']);
        }
        if (empty($cert['key_pem'])) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'This certificate has no private key stored']);
        }
        $out = $this->hosting->installSsl($cert['domain_name'], $cert['cert_pem'], $cert['key_pem']);
        echo json_encode(['success' => $out['ok'], 'message' => $out['message'], 'error' => $out['ok'] ? null : $out['message']]);
    }

    public function apiAutoSsl() {
        header('Content-Type: application/json');
        $d = $this->input();
        $domain = strtolower(trim($d['domain'] ?? ''));
        $targets = [];
        if (!empty($d['all'])) {
            foreach ($this->domains as $dom) $targets[] = $dom['name'];
        } elseif ($domain !== '') {
            $targets[] = $domain;
        }
        if (!$targets) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Select a domain']);
        }
        $results = [];
        foreach ($targets as $target) {
            $out = $this->hosting->issueSsl($target, $d['email'] ?? '');
            $results[$target] = $out;
        }
        $ok = count(array_filter($results, fn($r) => !empty($r['ok'])));
        echo json_encode(['success' => $ok > 0, 'results' => $results, 'message' => $ok . '/' . count($targets) . ' certificate(s) issued']);
    }

    public function apiDisableSsl() {
        header('Content-Type: application/json');
        $d = $this->input();
        $out = $this->hosting->disableSsl(strtolower(trim($d['domain'] ?? '')));
        echo json_encode(['success' => $out['ok'], 'message' => $out['message'], 'error' => $out['ok'] ? null : $out['message']]);
    }

    /* ------------------------------------------------------------ keys */

    public function apiKeyGenerate() {
        header('Content-Type: application/json');
        try {
            $d = $this->input();
            $name = trim($d['name'] ?? ('key-' . date('Ymd-His')));
            $bits = (int)($d['bits'] ?? 2048);
            if (!in_array($bits, [2048, 3072, 4096], true)) throw new RuntimeException('Choose 2048, 3072 or 4096 bits');
            $pem = $this->certs->generateKey($bits);
            $id = $this->certs->saveKey($name, $pem, $bits);
            echo json_encode(['success' => true, 'id' => $id, 'message' => 'Private key generated']);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiKeyDelete() {
        header('Content-Type: application/json');
        $d = $this->input();
        echo json_encode(['success' => true, 'deleted' => $this->certs->deleteKey((int)($d['id'] ?? 0))]);
    }

    public function downloadKey() {
        $key = $this->certs->getKey((int)($_GET['id'] ?? 0));
        if (!$key) { http_response_code(404); exit('Key not found'); }
        header('Content-Type: application/x-pem-file');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9._-]/i', '_', $key['name']) . '.key"');
        echo $key['key_pem'];
    }

    /* ------------------------------------------------------------ CSR */

    public function apiCsrGenerate() {
        header('Content-Type: application/json');
        try {
            $d = $this->input();
            $domain = strtolower(trim($d['domain'] ?? ''));
            if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9.-]*\.[a-zA-Z]{2,}$/', $domain)) {
                throw new RuntimeException('Invalid domain name');
            }
            $keyPem = '';
            if (!empty($d['key_id'])) {
                $key = $this->certs->getKey((int)$d['key_id']);
                if (!$key) throw new RuntimeException('Private key not found');
                $keyPem = $key['key_pem'];
            } else {
                $keyPem = $this->certs->generateKey(2048);
            }
            $csr = $this->certs->generateCsr($domain, $keyPem, [
                'org' => $d['org'] ?? 'Web Control Panel',
                'unit' => $d['unit'] ?? 'Hosting',
                'country' => strtoupper(substr($d['country'] ?? 'US', 0, 2)),
                'state' => $d['state'] ?? '',
                'city' => $d['city'] ?? '',
                'email' => $d['email'] ?? ('admin@' . $domain),
            ]);
            $id = $this->certs->saveCsr($domain, $csr, $keyPem);
            echo json_encode(['success' => true, 'id' => $id, 'csr' => $csr, 'key' => $keyPem]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiCsrDelete() {
        header('Content-Type: application/json');
        $d = $this->input();
        echo json_encode(['success' => true, 'deleted' => $this->certs->deleteCsr((int)($d['id'] ?? 0))]);
    }

    public function downloadCsr() {
        $csr = $this->certs->getCsr((int)($_GET['id'] ?? 0));
        if (!$csr) { http_response_code(404); exit('CSR not found'); }
        header('Content-Type: application/pkcs10');
        header('Content-Disposition: attachment; filename="' . $csr['domain_name'] . '.csr"');
        echo $csr['csr_pem'];
    }

    public function downloadPem() {
        $id = (int)($_GET['id'] ?? 0);
        $cert = $this->certs->get($id);
        if (!$cert) {
            http_response_code(404);
            exit('Certificate not found');
        }
        $pem = $cert['cert_pem'] . "\n" . ($cert['key_pem'] ? $cert['key_pem'] . "\n" : '');
        header('Content-Type: application/x-pem-file');
        header('Content-Disposition: attachment; filename="' . $cert['domain_name'] . '.pem"');
        echo $pem;
    }
}
