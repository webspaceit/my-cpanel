<?php
class WebmailController extends Controller {
    private $store;

    public function __construct() {
        parent::__construct();
        $config = $GLOBALS['panelConfig']['webmail'] ?? ['mode' => 'local'];
        $this->store = new MailStore($config, new Mailbox());
    }

    private function session() {
        return $_SESSION['webmail_user'] ?? null;
    }

    private function flash($data = []) {
        $flash = $_SESSION['webmail_flash'] ?? null;
        unset($_SESSION['webmail_flash']);
        if ($flash) $data['flash'] = $flash;
        return $data;
    }

    private function requireLogin() {
        if (!$this->session()) {
            header('Location: ' . $this->base() . '/webmail');
            exit;
        }
    }

    private function base() {
        return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    }

    public function login($params = []) {
        if ($this->session()) {
            header('Location: ' . $this->base() . '/webmail/inbox');
            exit;
        }
        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $rawAddress = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $parts = explode('@', $rawAddress, 2);
            $address = strtolower($rawAddress);

            if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '' || !filter_var($address, FILTER_VALIDATE_EMAIL)) {
                $error = 'Enter a valid email address';
            } elseif ($password === '') {
                $error = 'Enter your password';
            } elseif ($this->store->auth($address, $password)) {
                $box = $this->store->mode() === 'local'
                    ? (new Mailbox())->getByAddress($address)
                    : ['local_part' => $parts[0], 'domain' => $parts[1]];
                $_SESSION['webmail_user'] = [
                    'address' => $address,
                    'local' => strtolower($box['local_part']),
                    'domain' => strtolower($box['domain']),
                    'name' => $box['local_part'],
                    'password' => $password
                ];
                $_SESSION['webmail_flash'] = ['type' => 'ok', 'msg' => 'Welcome, ' . $address];
                header('Location: ' . $this->base() . '/webmail/inbox');
                exit;
            } else {
                $error = 'Invalid email or password';
            }
        }
        $this->render('webmail/login', [
            'pageTitle' => 'Webmail Login',
            'layout' => 'none',
            'error' => $error,
            'defaultEmail' => $_POST['email'] ?? (isset($_GET['email']) ? strtolower(trim($_GET['email'])) : '')
        ]);
    }

    public function inbox($params = []) {
        $this->requireLogin();
        $folder = trim($_GET['folder'] ?? 'INBOX');
        $session = $this->session();
        $messages = $this->store->listMessages($session, $folder);
        $this->render('webmail/inbox', $this->flash([
            'pageTitle' => 'Webmail - Inbox',
            'layout' => 'webmail',
            'folder' => $folder,
            'messages' => $messages,
            'error' => isset($messages['error']) ? $messages['error'] : null
        ]));
    }

    public function read($params = []) {
        $this->requireLogin();
        $folder = trim($_GET['folder'] ?? 'INBOX');
        $uid = (int)($_GET['uid'] ?? 0);
        $session = $this->session();
        $message = $this->store->getMessage($session, $folder, $uid);
        if (!$message || isset($message['error'])) {
            http_response_code(404);
            $this->render('webmail/inbox', $this->flash([
                'pageTitle' => 'Webmail',
                'layout' => 'webmail',
                'folder' => $folder,
                'messages' => [],
                'error' => 'Message not found'
            ]));
            return;
        }
        if (!$message['seen']) {
            $this->store->markSeen($session, $folder, $uid);
            $message['seen'] = true;
        }
        $this->render('webmail/read', $this->flash([
            'pageTitle' => 'Webmail - ' . $message['subject'],
            'layout' => 'webmail',
            'folder' => $folder,
            'message' => $message
        ]));
    }

    public function compose($params = []) {
        $this->requireLogin();
        $session = $this->session();
        $this->render('webmail/compose', $this->flash([
            'pageTitle' => 'Webmail - Compose',
            'layout' => 'webmail',
            'from' => $session['address'],
            'replyTo' => trim($_GET['to'] ?? '')
        ]));
    }

    public function send($params = []) {
        $this->requireLogin();
        $session = $this->session();
        $to = trim($_POST['to'] ?? '');
        $cc = trim($_POST['cc'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $body = $_POST['body'] ?? '';

        $result = $this->store->sendMail($session, $session['address'], $to, $cc, $subject, $body);
        if (isset($result['success']) && $result['success']) {
            $_SESSION['webmail_flash'] = ['type' => 'ok', 'msg' => 'Message sent to ' . implode(', ', $result['sent'])];
            header('Location: ' . $this->base() . '/webmail/inbox?folder=Sent');
        } else {
            $_SESSION['webmail_flash'] = ['type' => 'err', 'msg' => $result['error'] ?? 'Failed to send message'];
            header('Location: ' . $this->base() . '/webmail/compose');
        }
        exit;
    }

    public function delete($params = []) {
        $this->requireLogin();
        $folder = trim($_POST['folder'] ?? 'INBOX');
        $uid = (int)($_POST['uid'] ?? 0);
        $this->store->deleteMessage($this->session(), $folder, $uid);
        $_SESSION['webmail_flash'] = ['type' => 'ok', 'msg' => 'Message deleted'];
        header('Location: ' . $this->base() . '/webmail/inbox?folder=' . urlencode($folder));
        exit;
    }

    public function logout($params = []) {
        unset($_SESSION['webmail_user']);
        $_SESSION['webmail_flash'] = ['type' => 'ok', 'msg' => 'Logged out'];
        header('Location: ' . $this->base() . '/webmail');
        exit;
    }
}