<?php
class TaskController extends Controller {
    protected $model;

    private function currentUser() {
        return $_SESSION['panel_user'] ?? null;
    }
    private function isAdmin() {
        return ($this->currentUser()['role'] ?? '') === 'admin';
    }
    private function requireAdmin() {
        if (!$this->currentUser() || !$this->isAdmin()) {
            http_response_code(403);
            echo 'Admin access required';
            exit;
        }
    }

    public function __construct() {
        parent::__construct();
        $this->model = new Task();
    }

    public function index($params = []) {
        $this->requireAdmin();
        $this->render('tasks/index', [
            'pageTitle' => 'Tasks',
            'activeNav' => 'tasks',
            'tasks' => $this->model->all(),
        ]);
    }

    public function apiList($params = []) {
        $this->requireAdmin();
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'tasks' => $this->model->all()]);
    }

    public function apiClear($params = []) {
        $this->requireAdmin();
        header('Content-Type: application/json');
        $this->model->clear();
        echo json_encode(['success' => true]);
    }

    public function apiDelete($params = []) {
        $this->requireAdmin();
        header('Content-Type: application/json');
        $id = $params['id'] ?? '';
        $this->model->delete($id);
        echo json_encode(['success' => true]);
    }

    public function apiLog($params = []) {
        $this->requireAdmin();
        header('Content-Type: application/json');
        $id = $params['id'] ?? '';
        $t = $this->model->find($id);
        if (!$t) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Task not found']);
            return;
        }
        echo json_encode(['success' => true, 'log' => $t['log'] ?? '', 'task' => $t]);
    }
}
?>