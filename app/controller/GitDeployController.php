<?php
class GitDeployController extends Controller {
    private $deploy;

    public function __construct() {
        parent::__construct();
        $this->deploy = new GitDeploy();
    }

    private function jsonOut(array $data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
    }

    private function input() {
        $data = json_decode(file_get_contents('php://input'), true);
        return is_array($data) ? $data : [];
    }

    public function index($params = []) {
        $rows = $this->deploy->all();
        usort($rows, fn($a, $b) => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
        $root = $this->deploy->pathRoot();
        $this->render('gitdeploy/index', [
            'pageTitle'     => 'Git Deployment',
            'activeNav'     => 'gitdeploy',
            'deployments'   => $rows,
            'pathRoot'      => $root,
            'helper'        => Host::hasHelper(),
            'gitOk'         => $this->deploy->gitAvailable(),
            'deployUser'    => (Host::isLinux() && Host::hasHelper()) ? 'www-data' : (get_current_user() ?: 'PHP user'),
        ]);
    }

    public function apiSave($params = []) {
        $in = $this->input();
        $res = $this->deploy->save($in);
        if (empty($res['ok'])) {
            $msg = implode(' ', $res['errors'] ?? ['Could not save the deployment.']);
            return $this->jsonOut(['success' => false, 'error' => $msg, 'errors' => $res['errors'] ?? []], 422);
        }
        $this->jsonOut(['success' => true, 'message' => $res['message'] ?? 'Saved', 'record' => $res['record'] ?? null]);
    }

    public function apiShow($params = []) {
        $id = (string)($params['id'] ?? '');
        $row = $this->deploy->find($id);
        if (!$row) {
            return $this->jsonOut(['success' => false, 'error' => 'Deployment not found.'], 404);
        }
        $this->jsonOut(['success' => true, 'record' => $row]);
    }

    public function apiRun($params = []) {
        $id = (string)($params['id'] ?? '');
        if ($id === '') {
            $in = $this->input();
            $id = (string)($in['id'] ?? '');
        }
        if ($id === '') {
            return $this->jsonOut(['success' => false, 'error' => 'Deployment id required.'], 400);
        }
        @set_time_limit(330);
        $res = $this->deploy->deploy($id);
        if (isset($res['error']) && ($res['error'] ?? '') === 'Deployment not found') {
            return $this->jsonOut(['success' => false, 'error' => 'Deployment not found.'], 404);
        }
        $this->jsonOut([
            'success'  => !empty($res['ok']),
            'status'   => $res['status'] ?? 'failed',
            'commit'   => $res['commit'] ?? '',
            'output'   => $res['output'] ?? '',
            'duration' => $res['duration'] ?? 0,
            'time'     => $res['time'] ?? '',
            'record'   => $res['record'] ?? null,
            'error'    => !empty($res['ok']) ? null : ($res['error'] ?? 'Deploy failed.'),
        ]);
    }

    public function apiDelete($params = []) {
        $in = $this->input();
        $id = (string)($params['id'] ?? ($in['id'] ?? ''));
        if ($id === '' || !$this->deploy->delete($id)) {
            return $this->jsonOut(['success' => false, 'error' => 'Deployment not found.'], 404);
        }
        $this->jsonOut(['success' => true, 'message' => 'Deployment removed']);
    }
}
