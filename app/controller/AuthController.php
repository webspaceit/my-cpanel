<?php
class AuthController extends Controller {
    private $users;

    public function __construct() {
        parent::__construct();
        PanelUser::ensureTables();
        $this->users = new PanelUser();
    }

    public function login($params = []) {
        if (!empty($_SESSION['panel_user'])) {
            header('Location: ' . panel_baseurl() . '/');
            exit;
        }

        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_check()) {
                $error = 'Security token mismatch, please try again.';
            } else {
                $username = trim($_POST['username'] ?? '');
                $password = $_POST['password'] ?? '';

                $attempts = $_SESSION['login_fails'] ?? 0;
                $lockedUntil = $_SESSION['login_lock_until'] ?? 0;
                if (time() < $lockedUntil) {
                    $error = 'Too many failed attempts. Try again in ' . max(1, ceil(($lockedUntil - time()) / 60)) . ' minute(s).';
                } elseif ($username === '' || $password === '') {
                    $error = 'Username and password are required';
                } else {
                    $user = $this->users->verify($username, $password);
                    if ($user) {
                        session_regenerate_id(true);
                        $_SESSION['panel_user'] = $user;
                        unset($_SESSION['login_fails'], $_SESSION['login_lock_until']);
                        $this->users->touchLogin($user['id']);
                        header('Location: ' . panel_baseurl() . '/');
                        exit;
                    } else {
                        $attempts++;
                        $_SESSION['login_fails'] = $attempts;
                        if ($attempts >= 5) {
                            $_SESSION['login_lock_until'] = time() + 300;
                        }
                        $error = 'Invalid username or password';
                    }
                }
            }
        }

        $this->render('auth/login', [
            'pageTitle' => 'Panel Login',
            'layout' => 'none',
            'error' => $error
        ]);
    }

    public function logout($params = []) {
        unset($_SESSION['panel_user']);
        header('Location: ' . panel_baseurl() . '/login');
        exit;
    }

    public function changePassword($params = []) {
        header('Content-Type: application/json');
        if (empty($_SESSION['panel_user'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Not logged in']);
            return;
        }
        if (!csrf_check()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Security token mismatch']);
            return;
        }
        $data = json_decode(file_get_contents('php://input'), true);
        $old = $data['current'] ?? '';
        $new = $data['new_password'] ?? '';

        if (!$this->users->verify($_SESSION['panel_user']['username'], $old)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Current password is incorrect']);
            return;
        }
        if (strlen($new) < 8) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'New password must be at least 8 characters']);
            return;
        }
        $this->users->changePassword($_SESSION['panel_user']['id'], $new);
        echo json_encode(['success' => true]);
    }
}