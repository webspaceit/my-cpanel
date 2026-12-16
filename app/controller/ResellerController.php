<?php
class ResellerController extends Controller {
    protected $userModel;

    public function __construct() {
        parent::__construct();
        PanelUser::ensureTables();
        $this->userModel = new PanelUser();
    }

    private function adminOnly() {
        if (empty($_SESSION['panel_user']) || ($_SESSION['panel_user']['role'] ?? '') !== 'admin') {
            http_response_code(403);
            echo 'Admin access required';
            exit;
        }
    }

    private function staffOnly() {
        if (empty($_SESSION['panel_user']) || !in_array($_SESSION['panel_user']['role'] ?? '', ['admin', 'reseller'], true)) {
            http_response_code(403);
            echo 'Admin or reseller access required';
            exit;
        }
    }

    /* ---------- storage helpers ---------- */
    private function privFile() { return dirname(__DIR__, 2) . '/data/features/reseller_privileges.json'; }
    private function metaFile() { return dirname(__DIR__, 2) . '/data/features/reseller_meta.json'; }
    private function ipsFile() { return dirname(__DIR__, 2) . '/data/features/server_ips.json'; }

    private function loadJson($file, $default) {
        if (!is_file($file)) return $default;
        $d = json_decode((string)@file_get_contents($file), true);
        return is_array($d) ? $d : $default;
    }
    private function saveJson($file, $data) {
        $dir = dirname($file);
        if (!is_dir($dir)) @mkdir($dir, 0750, true);
        @file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    private function privileges() { return $this->loadJson($this->privFile(), []); }
    private function savePrivileges($d) { $this->saveJson($this->privFile(), array_values($d)); }
    private function meta() { return $this->loadJson($this->metaFile(), []); }
    private function saveMeta($d) { $this->saveJson($this->metaFile(), $d); }
    private function serverIps() { return $this->loadJson($this->ipsFile(), []); }

    public function index($params = []) {
        $this->staffOnly();
        $isAdmin = ($_SESSION['panel_user']['role'] ?? '') === 'admin';
        $resellers = [];
        $all = $this->userModel->listAll();
        foreach ($all as $u) {
            if (($u['role'] ?? '') === 'reseller') $resellers[] = $u;
        }
        // reseller sees only self
        if (!$isAdmin) {
            $uid = (int)($_SESSION['panel_user']['id'] ?? 0);
            $resellers = array_values(array_filter($resellers, fn($r) => (int)$r['id'] === $uid));
        }
        // accounts per reseller
        $accountsByOwner = [];
        foreach ($all as $u) {
            if (!empty($u['owner_id'])) $accountsByOwner[(int)$u['owner_id']][] = $u;
        }
        $meta = $this->meta();
        $privs = $this->privileges();
        $ips = $this->serverIps();

        // resource usage: customer count and plan counts
        $usage = [];
        foreach ($resellers as $r) {
            $rid = (int)$r['id'];
            $usage[$rid] = [
                'customers' => count($accountsByOwner[$rid] ?? []),
                'shared_ip' => $meta[$rid]['shared_ip'] ?? '',
                'privilege_set' => $meta[$rid]['privilege_set'] ?? '',
                'delegated_ips' => $meta[$rid]['delegated_ips'] ?? [],
            ];
        }

        $this->render('resellers/index', [
            'pageTitle' => 'Resellers',
            'activeNav' => 'resellers',
            'resellers' => $resellers,
            'accountsByOwner' => $accountsByOwner,
            'privileges' => $privs,
            'meta' => $meta,
            'ips' => $ips,
            'usage' => $usage,
            'allUsers' => $all,
            'isAdmin' => $isAdmin,
        ]);
    }

    /* ---------- Privileges API ---------- */
    public function apiPrivilegeList($params = []) {
        $this->adminOnly();
        header('Content-Type: application/json');
        echo json_encode($this->privileges());
    }
    public function apiPrivilegeCreate($params = []) {
        $this->adminOnly();
        header('Content-Type: application/json');
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $name = trim($d['name'] ?? '');
        if ($name === '') { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Name required']); return; }
        $privs = $this->privileges();
        $set = ['id' => bin2hex(random_bytes(6)), 'name' => $name, 'privileges' => array_values($d['privileges'] ?? [])];
        $privs[] = $set;
        $this->savePrivileges($privs);
        echo json_encode(['success'=>true,'set'=>$set]);
    }
    public function apiPrivilegeDelete($params = []) {
        $this->adminOnly();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'ID required']); return; }
        $privs = array_values(array_filter($this->privileges(), fn($p) => ($p['id'] ?? '') !== $id));
        $this->savePrivileges($privs);
        echo json_encode(['success'=>true]);
    }

    /* ---------- Reseller meta save ---------- */
    public function apiResellerMetaSave($params = []) {
        $this->adminOnly();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Reseller ID required']); return; }
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $meta = $this->meta();
        $meta[(int)$id] = [
            'shared_ip' => trim($d['shared_ip'] ?? ($meta[(int)$id]['shared_ip'] ?? '')),
            'delegated_ips' => array_values($d['delegated_ips'] ?? ($meta[(int)$id]['delegated_ips'] ?? [])),
            'privilege_set' => trim($d['privilege_set'] ?? ($meta[(int)$id]['privilege_set'] ?? '')),
        ];
        $this->saveMeta($meta);
        echo json_encode(['success'=>true]);
    }

    /* ---------- Change ownership bulk ---------- */
    public function apiChangeOwnership($params = []) {
        $this->adminOnly();
        header('Content-Type: application/json');
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $userIds = $d['user_ids'] ?? [];
        $newOwner = $d['owner_id']; // null or int
        if (!is_array($userIds) || empty($userIds)) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Select at least one account']); return; }
        $owner = ($newOwner === '' || $newOwner === null) ? null : (int)$newOwner;
        $pdo = Database::getInstance()->getConnection();
        $in = implode(',', array_map('intval', $userIds));
        $stmt = $pdo->prepare("UPDATE panel_users SET owner_id = ? WHERE id IN ($in) AND role = 'user'");
        $stmt->execute([$owner]);
        echo json_encode(['success'=>true,'updated'=>$stmt->rowCount()]);
    }

    /* ---------- Email all resellers ---------- */
    public function apiEmailAll($params = []) {
        $this->adminOnly();
        header('Content-Type: application/json');
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $subject = trim($d['subject'] ?? '');
        $body = trim($d['body'] ?? '');
        if ($subject === '' || $body === '') { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Subject and body are required']); return; }
        $resellers = array_filter($this->userModel->listAll(), fn($u) => ($u['role'] ?? '') === 'reseller');
        $sent = 0;
        foreach ($resellers as $r) {
            $to = $r['email'] ?? '';
            if ($to === '') continue;
            @mail($to, $subject, $body);
            $sent++;
        }
        echo json_encode(['success'=>true,'sent'=>$sent,'total'=>count($resellers)]);
    }

    /* ---------- Server IPs save ---------- */
    public function apiIpAdd($params = []) {
        $this->adminOnly();
        header('Content-Type: application/json');
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $ip = trim($d['ip'] ?? '');
        if ($ip === '') { http_response_code(400); echo json_encode(['success'=>false,'error'=>'IP required']); return; }
        $ips = $this->serverIps();
        if (!in_array($ip, $ips, true)) $ips[] = $ip;
        $this->saveJson($this->ipsFile(), $ips);
        echo json_encode(['success'=>true]);
    }
    public function apiIpDelete($params = []) {
        $this->adminOnly();
        header('Content-Type: application/json');
        $ip = $params['ip'] ?? '';
        $ips = array_values(array_filter($this->serverIps(), fn($i) => $i !== $ip));
        $this->saveJson($this->ipsFile(), $ips);
        echo json_encode(['success'=>true]);
    }
}