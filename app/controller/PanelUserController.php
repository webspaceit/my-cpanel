<?php
class PanelUserController extends Controller {
    protected $model;

    private function requireAdmin() {
        if (empty($_SESSION['panel_user']) || (($_SESSION['panel_user']['role'] ?? 'user') !== 'admin')) {
            http_response_code(403);
            echo 'Admin access required';
            exit;
        }
    }

    public function __construct() {
        parent::__construct();
        PanelUser::ensureTables();
        $this->model = new PanelUser();
    }

    public function index($params = []) {
        $this->requireAdmin();
        $users = $this->model->listAll();
        $this->render('panel_users/index', [
            'pageTitle' => 'Panel Users',
            'activeNav' => 'panel_users',
            'users' => $users
        ]);
    }

    public function apiList($params = []) {
        $this->requireAdmin();
        header('Content-Type: application/json');
        echo json_encode($this->model->listAll());
    }

    public function apiCreate($params = []) {
        $this->requireAdmin();
        header('Content-Type: application/json');
        $data = json_decode(file_get_contents('php://input'), true);
        $username = trim($data['username'] ?? '');
        $password = $data['password'] ?? '';
        $fullName = trim($data['full_name'] ?? '');
        $email = trim($data['email'] ?? '');
        $role = $data['role'] ?? 'user';

        if ($username === '' || strlen($password) < 8) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Username and password (8+ chars) are required']);
            return;
        }
        try {
            $id = $this->model->create($username, $password, $fullName, $email, $role);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Could not create user (username may already exist)']);
            return;
        }
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Could not create user']);
            return;
        }
        echo json_encode(['success' => true, 'id' => $id]);
    }

    public function apiDelete($params = []) {
        $this->requireAdmin();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        if (!$id) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'User ID required']); return; }
        // Prevent deleting yourself
        if ((int)$id === (int)($_SESSION['panel_user']['id'] ?? 0)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'You cannot delete your own account']);
            return;
        }
        $rows = $this->model->delete($id);
        echo json_encode(['success' => (bool)$rows]);
    }

    public function apiResetPassword($params = []) {
        $this->requireAdmin();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        $data = json_decode(file_get_contents('php://input'), true);
        $new = $data['password'] ?? '';
        if (!$id || strlen($new) < 8) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'User ID and new password (8+ chars) required']);
            return;
        }
        $rows = $this->model->changePassword($id, $new);
        echo json_encode(['success' => (bool)$rows]);
    }

    public function apiUpdate($params = []) {
        $this->requireAdmin();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'User ID required']);
            return;
        }
        $data = json_decode(file_get_contents('php://input'), true);
        $username = trim($data['username'] ?? '');
        $fullName = trim($data['full_name'] ?? '');
        $email = trim($data['email'] ?? '');
        $role = $data['role'] ?? null;
        $password = $data['password'] ?? '';

        if ($username === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Username is required']);
            return;
        }
        if ($role !== null && !in_array($role, ['admin', 'user'], true)) {
            $role = 'user';
        }
        // Prevent an admin from demoting their own account and locking themselves out.
        if ((int)$id === (int)($_SESSION['panel_user']['id'] ?? 0) && $role !== null) {
            $role = 'admin';
        }
        // Prevent removing the last admin.
        if ($role === 'user') {
            $target = $this->model->getById($id);
            if ($target && ($target['role'] ?? '') === 'admin') {
                $admins = 0;
                foreach ($this->model->listAll() as $u) {
                    if (($u['role'] ?? '') === 'admin') $admins++;
                }
                if ($admins <= 1) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Cannot demote the last admin']);
                    return;
                }
            }
        }

        try {
            $this->model->updateProfile($id, $fullName, $email, $role, $username);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Could not update user (username may already exist)']);
            return;
        }
        if ($password !== '' && strlen($password) >= 8) {
            $this->model->changePassword($id, $password);
        } elseif ($password !== '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Password must be at least 8 characters']);
            return;
        }

        // Refresh the session if the admin edited their own account.
        if ((int)$id === (int)($_SESSION['panel_user']['id'] ?? 0)) {
            $user = $this->model->getById($id);
            if ($user) {
                unset($user['password_hash']);
                $_SESSION['panel_user'] = $user;
            }
        }
        echo json_encode(['success' => true]);
    }
}
?>