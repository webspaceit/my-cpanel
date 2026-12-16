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

    public function index($params = []) {
        $this->staffOnly();
        $plans = $this->model->listAll();
        $sets = $this->featureSets();
        $this->render('plans/index', [
            'pageTitle' => 'Plans',
            'activeNav' => 'plans',
            'plans'     => $plans,
            'sets'      => $sets,
        ]);
    }

    /* ---------- Feature sets (JSON) ---------- */
    private function featureSetsFile() {
        return dirname(__DIR__, 2) . '/data/features/feature_sets.json';
    }
    private function featureSets() {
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

    /* ---------- Plans API ---------- */
    public function apiList($params = []) {
        $this->staffOnly();
        header('Content-Type: application/json');
        echo json_encode($this->model->listAll());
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
        $sets = $this->featureSets();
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
        $sets = $this->featureSets();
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
        $sets = array_values(array_filter($this->featureSets(), fn($s) => ($s['id'] ?? '') !== $id));
        $this->saveFeatureSets($sets);
        echo json_encode(['success'=>true]);
    }
}