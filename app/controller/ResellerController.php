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
    private function settingsFile() { return dirname(__DIR__, 2) . '/data/features/reseller_privileges_settings.json'; }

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
    private function privilegeSettings() { return $this->loadJson($this->settingsFile(), ['global' => [], 'resellers' => []]); }

    public function index($params = []) {
        $this->staffOnly();
        $this->loadAndRender('list-resellers');
    }

    /* Render a single reseller subsection as its own page */
    public function section($params = []) {
        $this->staffOnly();
        $section = $params['section'] ?? 'list-resellers';
        $allowed = ['list-resellers','ip-pool','privileges','privilege-plan','add-privileges','shared-ip','ip-delegation','show-accounts','ownership','email-all','resource-usage'];
        if (!in_array($section, $allowed, true)) $section = 'list-resellers';
        $isAdmin = ($_SESSION['panel_user']['role'] ?? '') === 'admin';
        $adminOnly = ['ip-pool','privileges','privilege-plan','add-privileges','shared-ip','ip-delegation','ownership','email-all'];
        if (!$isAdmin && in_array($section, $adminOnly, true)) $section = 'list-resellers';
        $this->loadAndRender($section);
    }

    private function loadAndRender($activeSection) {
        $isAdmin = ($_SESSION['panel_user']['role'] ?? '') === 'admin';
        $resellers = [];
        $all = $this->userModel->listAll();
        foreach ($all as $u) {
            if (($u['role'] ?? '') === 'reseller') $resellers[] = $u;
        }
        if (!$isAdmin) {
            $uid = (int)($_SESSION['panel_user']['id'] ?? 0);
            $resellers = array_values(array_filter($resellers, fn($r) => (int)$r['id'] === $uid));
        }
        $accountsByOwner = [];
        foreach ($all as $u) {
            if (!empty($u['owner_id'])) $accountsByOwner[(int)$u['owner_id']][] = $u;
        }
        $meta = $this->meta();
        $privs = $this->privileges();
        $ips = $this->serverIps();
        $plans = [];
        try {
            $planModel = new HostingPlan();
            $plans = $planModel->listAll();
        } catch (Throwable $e) { $plans = []; }
        $usage = [];
        foreach ($resellers as $r) {
            $rid = (int)$r['id'];
            $diskUsed = 0; $bwUsed = 0;
            foreach (($accountsByOwner[$rid] ?? []) as $a) {
                $diskUsed += (int)($a['disk_quota_mb'] ?? 0);
                $bwUsed += (int)($a['bandwidth_used_mb'] ?? 0);
            }
            $usage[$rid] = [
                'customers' => count($accountsByOwner[$rid] ?? []),
                'shared_ip' => $meta[$rid]['shared_ip'] ?? '',
                'privilege_set' => $meta[$rid]['privilege_set'] ?? '',
                'delegated_ips' => $meta[$rid]['delegated_ips'] ?? [],
                'disk_used_mb' => $diskUsed,
                'bandwidth_used_mb' => $bwUsed,
            ];
        }
        $sectionTitles = [
            'list-resellers' => 'Resellers',
            'privileges' => 'Global Reseller Privileges',
            'privilege-plan' => 'List Reseller Privileges Plan',
            'add-privileges' => 'Add Reseller Privileges Plan',
            'email-all' => 'Send Email To All Resellers',
            'shared-ip' => 'Resellers Shared IPs',
            'ip-delegation' => "Reseller's IP Delegation",
            'ownership' => 'Change Ownership',
            'show-accounts' => 'Show Reseller Accounts',
            'resource-usage' => 'Reseller Resource Usage',
            'ip-pool' => 'Server IP Pool',
        ];
        $title = $sectionTitles[$activeSection] ?? 'Resellers';
        $selectedReseller = (int)($_GET['reseller'] ?? 0);
        $this->render('resellers/index', [
            'pageTitle' => $title,
            'activeNav' => 'resellers',
            'activeSection' => $activeSection,
            'resellers' => $resellers,
            'accountsByOwner' => $accountsByOwner,
            'privileges' => $privs,
            'meta' => $meta,
            'ips' => $ips,
            'usage' => $usage,
            'allUsers' => $all,
            'plans' => $plans,
            'privSettings' => $this->privilegeSettings(),
            'selectedReseller' => $selectedReseller,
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
        if ($name === '') { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Plan name required']); return; }
        $privs = $this->privileges();
        $set = [
            'id' => bin2hex(random_bytes(6)),
            'name' => $name,
            'owner' => 'root',
            'users' => [],
            'privileges' => array_values($d['privileges'] ?? []),
            'limits' => is_array($d['limits'] ?? null) ? $d['limits'] : [],
            'creation' => is_array($d['creation'] ?? null) ? $d['creation'] : [],
            'features' => array_values($d['features'] ?? []),
            'management' => is_array($d['management'] ?? null) ? $d['management'] : [],
            'created_at' => date('Y-m-d H:i:s'),
        ];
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

    /* ---------- Global reseller privileges save ---------- */
    public function apiGlobalPrivilegesSave($params = []) {
        $this->adminOnly();
        header('Content-Type: application/json');
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $rid = (int)($d['reseller_id'] ?? 0);
        $config = [
            'reseller_plan' => trim((string)($d['reseller_plan'] ?? '')),
            'limits' => is_array($d['limits'] ?? null) ? $d['limits'] : [],
            'creation' => is_array($d['creation'] ?? null) ? $d['creation'] : [],
            'features' => array_values($d['features'] ?? []),
            'management' => is_array($d['management'] ?? null) ? $d['management'] : [],
            'root_plans' => !empty($d['root_plans']),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $settings = $this->privilegeSettings();
        if (!isset($settings['resellers']) || !is_array($settings['resellers'])) $settings['resellers'] = [];
        if ($rid > 0) $settings['resellers'][(string)$rid] = $config;
        else $settings['global'] = $config;
        $this->saveJson($this->settingsFile(), $settings);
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
        $newOwner = $d['owner_id'] ?? null;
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
        $body = trim($d['content'] ?? $d['body'] ?? '');
        $sender = trim($d['sender'] ?? '');
        if ($subject === '' || $body === '') { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Subject and message body are required']); return; }
        $resellers = array_filter($this->userModel->listAll(), fn($u) => ($u['role'] ?? '') === 'reseller');
        $sent = 0;
        $headers = $sender !== '' ? ['From: ' . $sender] : [];
        foreach ($resellers as $r) {
            $to = $r['email'] ?? '';
            if ($to === '') continue;
            @mail($to, $subject, $body, $headers ? implode("\r\n", $headers) : '');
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
