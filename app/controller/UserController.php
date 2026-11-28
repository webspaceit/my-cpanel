<?php
class UserController extends Controller {
    private $userModel;

    public function __construct() {
        parent::__construct();
        $this->userModel = new User();
    }

    public function index($params = []) {
        $users = $this->userModel->getAll();
        $this->render('user/index', [
            'pageTitle' => 'User Management',
            'activeNav' => 'users',
            'users' => $users
        ]);
    }

    public function show($params = []) {
        $id = $params['id'] ?? null;
        if ($id) {
            $user = $this->userModel->getById($id);
            if ($user) {
                $this->render('user/show', [
                    'pageTitle' => 'User Details',
                    'activeNav' => 'users',
                    'user' => $user
                ]);
            } else {
                http_response_code(404);
                echo "User not found";
            }
        } else {
            http_response_code(400);
            echo "User ID required";
        }
    }

    public function apiList($params = []) {
        header('Content-Type: application/json');
        echo json_encode($this->userModel->getAll());
    }

    public function apiCreate($params = []) {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data || empty($data['name']) || empty($data['email'])) {
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Name and email are required']);
            return;
        }
        $id = $this->userModel->create($data);
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'id' => $id]);
    }

    public function apiUpdate($params = []) {
        $id = $params['id'] ?? null;
        $data = json_decode(file_get_contents('php://input'), true);
        header('Content-Type: application/json');
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'User ID required']);
            return;
        }
        $rows = $this->userModel->update($id, $data);
        echo json_encode(['success' => (bool)$rows]);
    }

    public function apiDelete($params = []) {
        $id = $params['id'] ?? null;
        header('Content-Type: application/json');
        if (!$id) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'User ID required']);
            return;
        }
        $rows = $this->userModel->delete($id);
        echo json_encode(['success' => (bool)$rows]);
    }
}
?>