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
            'pageTitle' => $this->isAdmin() ? 'Panel Users' : 'My Customers',
            'activeNav' => 'panel_users',
            'users' => $users,
            'viewerRole' => $this->currentUser()['role'] ?? 'user',
            'isAdminViewer' => $this->isAdmin(),
        ]);
    }

    public function add($params = []) {
        $this->requireStaff();
        $viewerRole = $this->currentUser()['role'] ?? 'user';
        $this->render('panel_users/add', [
            'pageTitle' => 'Add New user',
            'activeNav' => 'panel_users',
            'user' => null,
            'viewerRole' => $viewerRole,
            'isAdminViewer' => $viewerRole === 'admin',
        ]);
    }

    public function edit($params = []) {
        $this->requireStaff();
        $id = $params['id'] ?? null;
        $target = $id ? $this->model->getById($id) : false;
        if (!$target || !$this->canManage($target)) {
            http_response_code(403);
            echo 'You cannot manage this account';
            return;
        }
        $viewerRole = $this->currentUser()['role'] ?? 'user';
        $this->render('panel_users/add', [
            'pageTitle' => 'Edit User',
            'activeNav' => 'panel_users',
            'user' => $target,
            'viewerRole' => $viewerRole,
            'isAdminViewer' => $viewerRole === 'admin',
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
        $status = $data['status'] ?? 'active';
        $isDemo = !empty($data['is_demo']) ? 1 : 0;
        $demoExpires = trim($data['demo_expires_at'] ?? '') ?: null;
        $emailSuspended = !empty($data['email_suspended']) ? 1 : 0;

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
            $id = $this->model->create($username, $password, $fullName, $email, $role, $ownerId, $status, $isDemo, $demoExpires, $emailSuspended);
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
        task_add('Create panel user: ' . $username, ['status' => 'Completed', 'progress' => 100, 'log' => 'User ID: ' . $id . ' Role: ' . $role]);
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
        $status = $data['status'] ?? null;
        $isDemo = array_key_exists('is_demo', $data) ? (!empty($data['is_demo']) ? 1 : 0) : null;
        $demoExpires = array_key_exists('demo_expires_at', $data) ? (trim($data['demo_expires_at'] ?? '') ?: null) : null;
        $emailSuspended = array_key_exists('email_suspended', $data) ? (!empty($data['email_suspended']) ? 1 : 0) : null;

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
            $this->model->updateProfile($id, $fullName, $email, $role, $username, $status, $isDemo, $demoExpires, $emailSuspended);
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

    private function ownerIdForList() {
        return $this->isAdmin() ? null : (int)$this->currentUser()['id'];
    }

    public function demoUsers($params = []) {
        $this->requireStaff();
        $users = $this->model->listDemo($this->ownerIdForList());
        $this->render('panel_users/demo', ['pageTitle' => 'Demo Users', 'activeNav' => 'panel_users', 'users' => $users, 'viewerRole' => $this->currentUser()['role'] ?? 'user', 'isAdminViewer' => $this->isAdmin()]);
    }

    public function suspendedUsers($params = []) {
        $this->requireStaff();
        $users = $this->model->listByStatus('suspended', $this->ownerIdForList());
        $this->render('panel_users/suspended', ['pageTitle' => 'Suspended Users', 'activeNav' => 'panel_users', 'users' => $users, 'viewerRole' => $this->currentUser()['role'] ?? 'user', 'isAdminViewer' => $this->isAdmin()]);
    }

    public function suspendedEmailUsers($params = []) {
        $this->requireStaff();
        $users = $this->model->listEmailSuspended($this->ownerIdForList());
        $this->render('panel_users/suspended_email', ['pageTitle' => 'Suspended Email Users', 'activeNav' => 'panel_users', 'users' => $users, 'viewerRole' => $this->currentUser()['role'] ?? 'user', 'isAdminViewer' => $this->isAdmin()]);
    }

    public function suspension($params = []) {
        $this->requireStaff();
        $users = $this->isAdmin() ? $this->model->listAll() : $this->model->listAll((int)$this->currentUser()['id']);
        $this->render('panel_users/suspension', ['pageTitle' => 'Manage Account Suspension', 'activeNav' => 'panel_users', 'users' => $users, 'viewerRole' => $this->currentUser()['role'] ?? 'user', 'isAdminViewer' => $this->isAdmin()]);
    }

    public function emailAllPage($params = []) {
        $this->requireStaff();
        $this->render('panel_users/email_all', ['pageTitle' => 'Email All Users', 'activeNav' => 'panel_users', 'viewerRole' => $this->currentUser()['role'] ?? 'user', 'isAdminViewer' => $this->isAdmin()]);
    }

    public function modifyMultiple($params = []) {
        $this->requireStaff();
        $users = $this->isAdmin() ? $this->model->listAll() : $this->model->listAll((int)$this->currentUser()['id']);
        $this->render('panel_users/modify_multiple', ['pageTitle' => 'Modify Multiple Accounts', 'activeNav' => 'panel_users', 'users' => $users, 'viewerRole' => $this->currentUser()['role'] ?? 'user', 'isAdminViewer' => $this->isAdmin()]);
    }

    public function apiSuspend($params = []) {
        $this->requireStaff();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        $target = $id ? $this->model->getById($id) : false;
        if (!$this->canManage($target)) { http_response_code(403); echo json_encode(['success'=>false,'error'=>'Cannot manage']); return; }
        $rows = $this->model->setStatus($id, 'suspended');
        echo json_encode(['success' => (bool)$rows]);
    }

    public function apiUnsuspend($params = []) {
        $this->requireStaff();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        $target = $id ? $this->model->getById($id) : false;
        if (!$this->canManage($target)) { http_response_code(403); echo json_encode(['success'=>false,'error'=>'Cannot manage']); return; }
        $rows = $this->model->setStatus($id, 'active');
        echo json_encode(['success' => (bool)$rows]);
    }

    public function apiEmailSuspend($params = []) {
        $this->requireStaff();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        $target = $id ? $this->model->getById($id) : false;
        if (!$this->canManage($target)) { http_response_code(403); echo json_encode(['success'=>false,'error'=>'Cannot manage']); return; }
        $rows = $this->model->setEmailSuspended($id, 1);
        echo json_encode(['success' => (bool)$rows]);
    }

    public function apiEmailUnsuspend($params = []) {
        $this->requireStaff();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        $target = $id ? $this->model->getById($id) : false;
        if (!$this->canManage($target)) { http_response_code(403); echo json_encode(['success'=>false,'error'=>'Cannot manage']); return; }
        $rows = $this->model->setEmailSuspended($id, 0);
        echo json_encode(['success' => (bool)$rows]);
    }

    public function apiDemoSet($params = []) {
        $this->requireStaff();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        $target = $id ? $this->model->getById($id) : false;
        if (!$this->canManage($target)) { http_response_code(403); echo json_encode(['success'=>false,'error'=>'Cannot manage']); return; }
        $data = json_decode(file_get_contents('php://input'), true);
        $isDemo = !empty($data['is_demo']) ? 1 : 0;
        $expires = trim($data['demo_expires_at'] ?? '') ?: null;
        $rows = $this->model->setDemo($id, $isDemo, $expires);
        echo json_encode(['success' => (bool)$rows]);
    }

    public function apiBulkUpdate($params = []) {
        $this->requireStaff();
        header('Content-Type: application/json');
        $data = json_decode(file_get_contents('php://input'), true);
        $ids = $data['ids'] ?? [];
        $payload = [];
        if (isset($data['role'])) $payload['role'] = $data['role'];
        if (isset($data['status'])) $payload['status'] = $data['status'];
        if (isset($data['email_suspended'])) $payload['email_suspended'] = (int)$data['email_suspended'];
        // Resellers cannot change roles.
        if ($this->isReseller()) unset($payload['role']);
        $rows = $this->model->bulkUpdate($ids, $payload);
        echo json_encode(['success' => true, 'updated' => $rows]);
    }

    public function apiEmailAll($params = []) {
        $this->requireStaff();
        header('Content-Type: application/json');
        $data = json_decode(file_get_contents('php://input'), true);
        $subject = trim($data['subject'] ?? '');
        $body = trim($data['body'] ?? '');
        if ($subject === '' || $body === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Subject and body are required']);
            return;
        }
        $users = $this->isAdmin() ? $this->model->listAll() : $this->model->listAll((int)$this->currentUser()['id']);
        $sent = 0;
        foreach ($users as $u) {
            $to = trim($u['email'] ?? '');
            if ($to === '') continue;
            $headers = "From: panel@localhost\r\nContent-Type: text/plain; charset=UTF-8";
            if (@mail($to, $subject, $body, $headers)) $sent++;
        }
        echo json_encode(['success' => true, 'sent' => $sent, 'total' => count($users)]);
    }

    public function shellAccess($params = []) {
        $this->requireStaff();
        $users = $this->isAdmin() ? $this->model->listAll() : $this->model->listAll((int)$this->currentUser()['id']);
        $this->render('panel_users/shell_access', ['pageTitle' => 'Manage Shell Access', 'activeNav' => 'panel_users', 'users' => $users, 'viewerRole' => $this->currentUser()['role'] ?? 'user', 'isAdminViewer' => $this->isAdmin()]);
    }

    public function skeleton($params = []) {
        $this->requireStaff();
        $file = DATA_DIR . '/skeleton_index.html';
        $content = is_file($file) ? file_get_contents($file) : "<html><body><h1>Welcome</h1></body></html>";
        $this->render('panel_users/skeleton', ['pageTitle' => 'Skeleton Directory', 'activeNav' => 'panel_users', 'content' => $content, 'viewerRole' => $this->currentUser()['role'] ?? 'user', 'isAdminViewer' => $this->isAdmin()]);
    }

    public function resourceUsage($params = []) {
        $this->requireStaff();
        $users = $this->isAdmin() ? $this->model->listAll() : $this->model->listAll((int)$this->currentUser()['id']);
        $this->render('panel_users/resource_usage', ['pageTitle' => 'Users Resource Usage', 'activeNav' => 'panel_users', 'users' => $users, 'viewerRole' => $this->currentUser()['role'] ?? 'user', 'isAdminViewer' => $this->isAdmin()]);
    }

    public function webTemplate($params = []) {
        $this->requireStaff();
        $file = DATA_DIR . '/web_template.html';
        $content = is_file($file) ? file_get_contents($file) : "<html><body><h1>Default Web Page</h1></body></html>";
        $this->render('panel_users/web_template', ['pageTitle' => 'Web Template Editor', 'activeNav' => 'panel_users', 'content' => $content, 'viewerRole' => $this->currentUser()['role'] ?? 'user', 'isAdminViewer' => $this->isAdmin()]);
    }

    public function quotaModification($params = []) {
        $this->requireStaff();
        $users = $this->isAdmin() ? $this->model->listAll() : $this->model->listAll((int)$this->currentUser()['id']);
        $this->render('panel_users/quota_modification', ['pageTitle' => 'Quota Modification', 'activeNav' => 'panel_users', 'users' => $users, 'viewerRole' => $this->currentUser()['role'] ?? 'user', 'isAdminViewer' => $this->isAdmin()]);
    }

    public function bandwidthUsage($params = []) {
        $this->requireStaff();
        $users = $this->isAdmin() ? $this->model->listAll() : $this->model->listAll((int)$this->currentUser()['id']);
        $this->render('panel_users/bandwidth_usage', ['pageTitle' => 'View Bandwidth Usage', 'activeNav' => 'panel_users', 'users' => $users, 'viewerRole' => $this->currentUser()['role'] ?? 'user', 'isAdminViewer' => $this->isAdmin()]);
    }

    public function resourceLimits($params = []) {
        $this->requireStaff();
        $users = $this->isAdmin() ? $this->model->listAll() : $this->model->listAll((int)$this->currentUser()['id']);
        $this->render('panel_users/resource_limits', ['pageTitle' => 'Resource Limits', 'activeNav' => 'panel_users', 'users' => $users, 'viewerRole' => $this->currentUser()['role'] ?? 'user', 'isAdminViewer' => $this->isAdmin()]);
    }

    public function convertDomain($params = []) {
        $this->requireStaff();
        require_once __DIR__ . '/../model/Domain.php';
        $domainModel = new Domain();
        $domains = $domainModel->getAll();
        $this->render('panel_users/convert_domain', ['pageTitle' => 'Convert Domain to User', 'activeNav' => 'panel_users', 'domains' => $domains, 'viewerRole' => $this->currentUser()['role'] ?? 'user', 'isAdminViewer' => $this->isAdmin()]);
    }

    public function rearrange($params = []) {
        $this->requireStaff();
        $users = $this->isAdmin() ? $this->model->listAll() : $this->model->listAll((int)$this->currentUser()['id']);
        $owners = $this->isAdmin() ? $this->model->listAll() : [];
        $this->render('panel_users/rearrange', ['pageTitle' => 'Rearrange User Account', 'activeNav' => 'panel_users', 'users' => $users, 'owners' => $owners, 'viewerRole' => $this->currentUser()['role'] ?? 'user', 'isAdminViewer' => $this->isAdmin()]);
    }

    public function resetBandwidthPage($params = []) {
        $this->requireStaff();
        $users = $this->isAdmin() ? $this->model->listAll() : $this->model->listAll((int)$this->currentUser()['id']);
        $this->render('panel_users/reset_bandwidth', ['pageTitle' => 'Reset User Bandwidth Limit', 'activeNav' => 'panel_users', 'users' => $users, 'viewerRole' => $this->currentUser()['role'] ?? 'user', 'isAdminViewer' => $this->isAdmin()]);
    }

    // APIs
    public function apiShellToggle($params = []) {
        $this->requireStaff();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        $target = $id ? $this->model->getById($id) : false;
        if (!$this->canManage($target)) { http_response_code(403); echo json_encode(['success'=>false,'error'=>'Cannot manage']); return; }
        $data = json_decode(file_get_contents('php://input'), true);
        $flag = !empty($data['shell_access']) ? 1 : 0;
        $rows = $this->model->setShellAccess($id, $flag);
        echo json_encode(['success' => (bool)$rows]);
    }

    public function apiQuotaSave($params = []) {
        $this->requireStaff();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        $target = $id ? $this->model->getById($id) : false;
        if (!$this->canManage($target)) { http_response_code(403); echo json_encode(['success'=>false,'error'=>'Cannot manage']); return; }
        $data = json_decode(file_get_contents('php://input'), true);
        $mb = (int)($data['disk_quota_mb'] ?? 0);
        $rows = $this->model->setQuota($id, $mb);
        echo json_encode(['success' => (bool)$rows]);
    }

    public function apiLimitsSave($params = []) {
        $this->requireStaff();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        $target = $id ? $this->model->getById($id) : false;
        if (!$this->canManage($target)) { http_response_code(403); echo json_encode(['success'=>false,'error'=>'Cannot manage']); return; }
        $data = json_decode(file_get_contents('php://input'), true);
        $rows = $this->model->setLimits($id, (int)($data['max_domains'] ?? 0), (int)($data['max_emails'] ?? 0), (int)($data['max_databases'] ?? 0));
        echo json_encode(['success' => (bool)$rows]);
    }

    public function apiResetBandwidth($params = []) {
        $this->requireStaff();
        header('Content-Type: application/json');
        $id = $params['id'] ?? null;
        $target = $id ? $this->model->getById($id) : false;
        if (!$this->canManage($target)) { http_response_code(403); echo json_encode(['success'=>false,'error'=>'Cannot manage']); return; }
        $rows = $this->model->resetBandwidth($id);
        echo json_encode(['success' => (bool)$rows]);
    }

    public function apiConvertDomain($params = []) {
        $this->requireStaff();
        header('Content-Type: application/json');
        $data = json_decode(file_get_contents('php://input'), true);
        $domainId = $data['domain_id'] ?? null;
        require_once __DIR__ . '/../model/Domain.php';
        $domainModel = new Domain();
        $domain = $domainModel->getById($domainId);
        if (!$domain) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'Domain not found']); return; }
        $username = strtolower(preg_replace('/[^a-z0-9]/', '', $domain['name']));
        if ($username === '') $username = 'user' . $domain['id'];
        $password = bin2hex(random_bytes(6));
        try {
            $id = $this->model->create($username, $password, $domain['name'], '', 'user', $this->isAdmin() ? null : (int)$this->currentUser()['id']);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Could not create user (username may already exist)']);
            return;
        }
        echo json_encode(['success' => true, 'id' => $id, 'username' => $username, 'password' => $password]);
    }

    public function apiRearrange($params = []) {
        $this->requireStaff();
        header('Content-Type: application/json');
        $data = json_decode(file_get_contents('php://input'), true);
        $userId = $data['user_id'] ?? null;
        $ownerId = array_key_exists('owner_id', $data) ? $data['owner_id'] : null;
        $target = $userId ? $this->model->getById($userId) : false;
        if (!$this->canManage($target)) { http_response_code(403); echo json_encode(['success'=>false,'error'=>'Cannot manage']); return; }
        $rows = $this->model->changeOwner($userId, $ownerId);
        echo json_encode(['success' => true, 'updated' => $rows]);
    }

    public function apiFileSave($params = []) {
        $this->requireStaff();
        header('Content-Type: application/json');
        $data = json_decode(file_get_contents('php://input'), true);
        $which = $data['which'] ?? '';
        $content = $data['content'] ?? '';
        $file = $which === 'skeleton' ? (DATA_DIR . '/skeleton_index.html') : (DATA_DIR . '/web_template.html');
        if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0777, true);
        file_put_contents($file, $content);
        echo json_encode(['success' => true]);
    }
}
?>
