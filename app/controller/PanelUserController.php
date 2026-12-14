<?php
class PanelUserController extends Controller {
    protected $model;

    private function currentUser() {
        return $_SESSION['panel_user'] ?? null;
    }

    private function isAdmin() {
        return ($this->currentUser()['role'] ?? '') === 'admin';
    }

    private function isReseller() {
        return ($this->currentUser()['role'] ?? '') === 'reseller';
    }

    private function requireStaff() {
        if (!$this->currentUser() || (!$this->isAdmin() && !$this->isReseller())) {
            http_response_code(403);
            echo 'Admin or reseller access required';
            exit;
        }
    }

    /**
     * Can the current user manage this target account?
     * Admin: any account except deleting another admin (model enforces).
     * Reseller: only "user" accounts they own.
     */
    private function canManage($target) {
        if (!$target) return false;
        if ($this->isAdmin()) return true;
        if ($this->isReseller()) {
            return ($target['role'] ?? '') === 'user'
                && (int)($target['owner_id'] ?? 0) === (int)($this->currentUser()['id'] ?? 0);
        }
        return false;
    }

    public function __construct() {
        parent::__construct();
        PanelUser::ensureTables();
        $this->model = new PanelUser();
    }

    public function index($params = []) {
        $this->requireStaff();
        $users = $this->isAdmin() ? $this->model->listAll() : $this->model->listAll((int)$this->currentUser()['id']);
        $this->render('panel_users/index', [
            'pageTitle' => 'Panel Users',
            'activeNav' => 'panel_users',
            'users' => $users,
            'viewerRole' => $this->currentUser()['role'] ?? 'user'
        ]);
    }

    public function apiList($params = []) {
        $this->requireStaff();
        header('Content-Type: application/json');
        $rows = $this->isAdmin() ? $this->model->listAll() : $this->model->listAll((int)$this->currentUser()['id']);

        $q = strtolower(trim($_GET['q'] ?? ''));
        if ($q !== '') {
            $rows = array_values(array_filter($rows, function ($u) use ($q) {
                $hay = strtolower(($u['username'] ?? '') . ' ' . ($u['full_name'] ?? '') . ' ' . ($u['email'] ?? '') . ' ' . ($u['role'] ?? ''));
                return strpos($hay, $q) !== false;
            }));
        }

        echo json_encode($rows);
    }

    public function apiCreate($params = []) {
        $this->requireStaff();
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

        if ($this->isReseller()) {
            // A reseller may only create plain end users under themselves.
            $role = 'user';
            $ownerId = (int)$this->currentUser()['id'];
        } else {
            if (!in_array($role, ['admin', 'reseller', 'user'], true)) $role = 'user';
            // Admin-created accounts are not owned by any reseller.
            $ownerId = null;
        }

        try {
            $id = $this->model->create($username, $password, $fullName, $email, $role, $ownerId);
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
        $this->requireStaff();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        if (!$id) { http_response_code(400); echo json_encode(['success' => false, 'error' => 'User ID required']); return; }
        // Prevent deleting yourself
        if ((int)$id === (int)($this->currentUser()['id'] ?? 0)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'You cannot delete your own account']);
            return;
        }
        $target = $this->model->getById($id);
        if (!$this->canManage($target)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'You cannot manage this account']);
            return;
        }
        $rows = $this->model->delete($id);
        echo json_encode(['success' => (bool)$rows]);
    }

    public function apiResetPassword($params = []) {
        $this->requireStaff();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        $data = json_decode(file_get_contents('php://input'), true);
        $new = $data['password'] ?? '';
        if (!$id || strlen($new) < 8) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'User ID and new password (8+ chars) required']);
            return;
        }
        $target = $this->model->getById($id);
        if (!$this->canManage($target)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'You cannot manage this account']);
            return;
        }
        $rows = $this->model->changePassword($id, $new);
        echo json_encode(['success' => (bool)$rows]);
    }

    public function apiUpdate($params = []) {
        $this->requireStaff();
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

        $target = $this->model->getById($id);
        if (!$this->canManage($target)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'You cannot manage this account']);
            return;
        }

        if ($this->isReseller()) {
            // Resellers cannot change the role of their end users.
            $role = 'user';
        } else {
            if ($role !== null && !in_array($role, ['admin', 'reseller', 'user'], true)) {
                $role = 'user';
            }
            // Prevent an admin from demoting their own account and locking themselves out.
            if ((int)$id === (int)($this->currentUser()['id'] ?? 0) && $role !== null) {
                $role = 'admin';
            }
            // Prevent removing the last admin.
            if ($role === 'user' || $role === 'reseller') {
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

        // Refresh the session if the user edited their own account.
        if ((int)$id === (int)($this->currentUser()['id'] ?? 0)) {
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
