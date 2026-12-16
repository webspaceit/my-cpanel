<?php
class PlanController extends Controller {
    protected $model;

    public function __construct() {
        parent::__construct();
        HostingPlan::ensureTables();
        $this->model = new HostingPlan();
    }

    private function staffOnly() {
        if (empty($_SESSION['panel_user']) || !in_array($_SESSION['panel_user']['role'] ?? '', ['admin', 'reseller'], true)) {
            http_response_code(403);
            echo 'Admin or reseller access required';
            exit;
        }
    }

    private function isAdmin() {
        return ($_SESSION['panel_user']['role'] ?? '') === 'admin';
    }

    /* ---------- Pages ---------- */
    public function index($params = []) {
        $this->staffOnly();
        $plans = $this->model->listAll();
        $sets = $this->loadFeatureSets();
        $this->render('plans/index', [
            'pageTitle' => 'List Plans',
            'activeNav' => 'plans',
            'plans'     => $plans,
            'sets'      => $sets,
        ]);
    }

    public function add($params = []) {
        $this->staffOnly();
        $sets = $this->loadFeatureSets();
        $this->render('plans/add', [
            'pageTitle' => 'Add Plan',
            'activeNav' => 'plans',
            'plan'      => null,
            'sets'      => $sets,
            'features'  => $this->allFeatures(),
        ]);
    }

    public function edit($params = []) {
        $this->staffOnly();
        $id = $params['id'] ?? null;
        $plan = $id ? $this->model->getById($id) : false;
        if (!$plan) { http_response_code(404); echo 'Plan not found'; return; }
        $sets = $this->loadFeatureSets();
        $this->render('plans/add', [
            'pageTitle' => 'Edit Plan',
            'activeNav' => 'plans',
            'plan'      => $plan,
            'sets'      => $sets,
            'features'  => $this->allFeatures(),
        ]);
    }

    public function featureSets($params = []) {
        $this->staffOnly();
        $sets = $this->loadFeatureSets();
        $this->render('plans/feature_sets', [
            'pageTitle' => 'Feature Sets',
            'activeNav' => 'plans',
            'sets'      => $sets,
        ]);
    }

    public function featureSetAdd($params = []) {
        $this->staffOnly();
        $disabled = $this->disabledFeatures();
        $features = array_values(array_diff($this->allFeatures(), $disabled));
        $this->render('plans/feature_set_add', [
            'pageTitle' => 'Add Feature Set',
            'activeNav' => 'plans',
            'features'  => $features,
            'allFeatures' => $this->allFeatures(),
            'disabled'  => $disabled,
        ]);
    }

    public function featureSetDisable($params = []) {
        $this->staffOnly();
        $this->render('plans/disable_features', [
            'pageTitle' => 'Disable Features',
            'activeNav' => 'plans',
            'features'  => $this->allFeatures(),
            'disabled'  => $this->disabledFeatures(),
        ]);
    }

    /* ---------- Feature sets (JSON) ---------- */
    private function featureSetsFile() {
        return dirname(__DIR__, 2) . '/data/features/feature_sets.json';
    }
    private function loadFeatureSets() {
        $f = $this->featureSetsFile();
        if (!is_file($f)) return [];
        $d = json_decode((string)@file_get_contents($f), true);
        return is_array($d) ? $d : [];
    }
    private function saveFeatureSets($sets) {
        $dir = dirname($this->featureSetsFile());
        if (!is_dir($dir)) @mkdir($dir, 0750, true);
        @file_put_contents($this->featureSetsFile(), json_encode(array_values($sets), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /* ---------- Disabled features (JSON) ---------- */
    private function disabledFeaturesFile() {
        return dirname(__DIR__, 2) . '/data/features/disabled_features.json';
    }
    private function disabledFeatures() {
        $f = $this->disabledFeaturesFile();
        if (!is_file($f)) return [];
        $d = json_decode((string)@file_get_contents($f), true);
        return is_array($d) ? array_values($d) : [];
    }
    private function saveDisabledFeatures($arr) {
        $dir = dirname($this->disabledFeaturesFile());
        if (!is_dir($dir)) @mkdir($dir, 0750, true);
        @file_put_contents($this->disabledFeaturesFile(), json_encode(array_values(array_unique($arr)), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /* ---------- All panel features ---------- */
    private function allFeatures() {
        $file = dirname(__DIR__, 2) . '/app/view/layout/panel_tools.php';
        $tools = is_file($file) ? require $file : [];
        $out = [];
        foreach ($tools as $t) {
            if (isset($t[1]) && $t[1] !== '') $out[$t[1]] = true;
        }
        $list = array_keys($out);
        sort($list);
        return $list;
    }

    /* ---------- Plans API ---------- */
    public function apiList($params = []) {
        $this->staffOnly();
        header('Content-Type: application/json');
        echo json_encode($this->model->listAll());
    }
    public function apiShow($params = []) {
        $this->staffOnly();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        $p = $id ? $this->model->getById($id) : false;
        if (!$p) { http_response_code(404); echo json_encode(['success'=>false,'error'=>'Not found']); return; }
        echo json_encode($p);
    }
    public function apiCreate($params = []) {
        $this->staffOnly();
        header('Content-Type: application/json');
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        if (trim($d['name'] ?? '') === '') { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Plan name is required']); return; }
        $id = $this->model->create($d);
        echo json_encode(['success'=>true,'id'=>$id]);
    }
    public function apiUpdate($params = []) {
        $this->staffOnly();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Plan ID required']); return; }
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $this->model->update($id, $d);
        echo json_encode(['success'=>true]);
    }
    public function apiDelete($params = []) {
        $this->staffOnly();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Plan ID required']); return; }
        $this->model->delete($id);
        echo json_encode(['success'=>true]);
    }

    /* ---------- Feature sets API ---------- */
    public function apiFeatureSetList($params = []) {
        $this->staffOnly();
        header('Content-Type: application/json');
        echo json_encode($this->featureSets());
    }
    public function apiFeatureSetCreate($params = []) {
        $this->staffOnly();
        header('Content-Type: application/json');
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $name = trim($d['name'] ?? '');
        if ($name === '') { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Feature set name is required']); return; }
        $sets = $this->loadFeatureSets();
        $set = ['id' => bin2hex(random_bytes(6)), 'name' => $name, 'features' => array_values($d['features'] ?? []), 'disabled' => (bool)($d['disabled'] ?? false)];
        $sets[] = $set;
        $this->saveFeatureSets($sets);
        echo json_encode(['success'=>true,'set'=>$set]);
    }
    public function apiFeatureSetUpdate($params = []) {
        $this->staffOnly();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'ID required']); return; }
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $sets = $this->loadFeatureSets();
        foreach ($sets as &$s) {
            if (($s['id'] ?? '') === $id) {
                if (isset($d['name'])) $s['name'] = trim($d['name']);
                if (isset($d['features'])) $s['features'] = array_values($d['features']);
                if (isset($d['disabled'])) $s['disabled'] = (bool)$d['disabled'];
            }
        }
        unset($s);
        $this->saveFeatureSets($sets);
        echo json_encode(['success'=>true]);
    }
    public function apiFeatureSetDelete($params = []) {
        $this->staffOnly();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'ID required']); return; }
        $sets = array_values(array_filter($this->loadFeatureSets(), fn($s) => ($s['id'] ?? '') !== $id));
        $this->saveFeatureSets($sets);
        echo json_encode(['success'=>true]);
    }

    /* ---------- Disabled features API ---------- */
    public function apiDisabledFeaturesGet($params = []) {
        $this->staffOnly();
        header('Content-Type: application/json');
        echo json_encode($this->disabledFeatures());
    }
    public function apiDisabledFeaturesSave($params = []) {
        $this->staffOnly();
        header('Content-Type: application/json');
        $d = json_decode(file_get_contents('php://input'), true) ?? [];
        $this->saveDisabledFeatures($d['features'] ?? []);
        echo json_encode(['success'=>true]);
    }
    public function apiFeaturesList($params = []) {
        $this->staffOnly();
        header('Content-Type: application/json');
        echo json_encode($this->allFeatures());
    }
}
?>