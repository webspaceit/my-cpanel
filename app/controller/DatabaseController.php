<?php
class DatabaseController extends Controller {
    private $admin;

    public function __construct() {
        parent::__construct();
        $this->admin = new DbAdmin();
    }

    public function index($params = []) {
        $databases = [];
        $users = [];
        $error = null;
        try {
            $databases = $this->admin->listDatabases();
            $users = $this->admin->listUsers();
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
        $this->render('database/index', [
            'pageTitle' => 'MySQL Databases',
            'activeNav' => 'databases',
            'databases' => $databases,
            'users' => $users,
            'error' => $error
        ]);
    }

    public function apiCreateDb($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        $name = $data['name'] ?? '';
        try {
            $this->admin->createDatabase($name);
            echo json_encode(['success' => true, 'name' => $name]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiDropDb($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        $name = $data['name'] ?? '';
        try {
            $this->admin->dropDatabase($name);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiDropDbs($params = []) {
        $this->json();
        $data  = json_decode(file_get_contents('php://input'), true);
        $names = $data['names'] ?? [];
        if (!is_array($names) || empty($names)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'No database names provided']);
            return;
        }
        try {
            $dropped = $this->admin->dropDatabases($names);
            echo json_encode(['success' => true, 'dropped' => $dropped]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiRepairDb($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        $name = $data['name'] ?? '';
        try {
            $results = $this->admin->repairDatabase($name);
            echo json_encode(['success' => true, 'results' => $results]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiCreateUser($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        try {
            $this->admin->createUser($data['username'] ?? '', $data['host'] ?? 'localhost', $data['password'] ?? '');
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiDropUser($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        try {
            $this->admin->dropUser($data['username'] ?? '', $data['host'] ?? 'localhost');
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiChangeUserPassword($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        $user = $data['username'] ?? '';
        $host = $data['host'] ?? 'localhost';
        $pass = $data['password'] ?? '';
        if (!preg_match('/^[a-zA-Z0-9_]{1,32}$/', $user)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid username.']);
            return;
        }
        if (strlen($pass) < 6) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Password must be at least 6 characters.']);
            return;
        }
        try {
            $this->admin->changeUserPassword($user, $host, $pass);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiListUsers($params = []) {
        $this->json();
        $db = $_GET['db'] ?? null;
        try {
            $users = $this->admin->listUsers();
            if ($db) {
                foreach ($users as &$u) {
                    $u['access'] = $this->admin->hasAccess($db, $u['user'], $u['host']);
                }
                unset($u);
            }
            echo json_encode($users);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiGrant($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        try {
            $this->admin->grantAll($data['database'] ?? '', $data['username'] ?? '', $data['host'] ?? 'localhost');
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiRevoke($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        try {
            $this->admin->revokeAll($data['database'] ?? '', $data['username'] ?? '', $data['host'] ?? 'localhost');
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiHasAccess($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        echo json_encode([
            'access' => $this->admin->hasAccess($data['database'] ?? '', $data['username'] ?? '', $data['host'] ?? 'localhost')
        ]);
    }

    /* ---- Remote MySQL Access ---- */

    public function apiListRemote($params = []) {
        $this->json();
        try {
            echo json_encode($this->admin->listRemoteHosts());
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiAddRemote($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        try {
            $this->admin->addRemoteHost($data['username'] ?? '', $data['host'] ?? '', $data['password'] ?? '');
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiRemoveRemote($params = []) {
        $this->json();
        $data = json_decode(file_get_contents('php://input'), true);
        try {
            $this->admin->removeRemoteHost($data['username'] ?? '', $data['host'] ?? '');
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    private function json() {
        header('Content-Type: application/json');
    }
}