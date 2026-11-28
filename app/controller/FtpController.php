<?php
class FtpController extends Controller {
    public function __construct() {
        parent::__construct();
        FtpAccount::ensureTables();
        $this->model = new FtpAccount();
    }

    private function input() {
        $data = json_decode(file_get_contents('php://input'), true);
        return $data ?: $_POST;
    }

    public function index() {
        $accounts = $this->model->all();
        $sessions = $this->model->activeSessions();
        $domains = (new Domain())->getAll();
        $this->render('ftp/index', [
            'pageTitle' => 'FTP Accounts',
            'activeNav'  => 'ftp',
            'accounts'   => $accounts,
            'sessions'   => $sessions,
            'live'       => $this->liveConnections(),
            'ftp_active' => Host::serviceStatus('vsftpd'),
            'domains'    => $domains
        ]);
    }

    private function liveConnections() {
        $out = Host::run('ftpwho 2>/dev/null', 10);
        $rows = [];
        if ($out['ok'] && trim($out['output']) !== '') {
            foreach (preg_split('/\r?\n/', $out['output']) as $line) {
                // ftpwho: PID User Local Remote State ...
                if (preg_match('/^(\d+)\s+(\S+)\s+(\S+)\s+(\S+)\s+(.+)$/', trim($line), $m)) {
                    $rows[] = ['user' => $m[2], 'pid' => $m[1], 'client' => $m[3], 'ip' => $m[4], 'status' => trim($m[5])];
                }
            }
        }
        return $rows;
    }

    public function apiCreate() {
        header('Content-Type: application/json');
        try {
            $d = $this->input();
            $username = strtolower(trim($d['username'] ?? ''));
            $domain   = strtolower(trim($d['domain'] ?? ''));
            $password = $d['password'] ?? '';
            $homePath = $d['home_path'] ?? 'public_html';
            $quota    = $d['quota_mb'] ?? 100;

            if ($username === '' || !preg_match('/^[a-z0-9][a-z0-9._-]*$/', $username))
                throw new RuntimeException('Username must be alphanumeric with dots/hyphens/underscores');
            if (strlen($username) > 32)
                throw new RuntimeException('Username too long (max 32)');
            if ($domain === '')
                throw new RuntimeException('Domain is required');
            if (strlen($password) < 6)
                throw new RuntimeException('Password must be at least 6 characters');
            if ($this->model->getByUser($username, $domain))
                throw new RuntimeException('Account already exists for ' . $username . '@' . $domain);

            $homePath = preg_replace('#/+#', '/', '/' . ltrim($homePath, '/'));
            $home = '/var/www/' . $domain . '/' . ltrim($homePath, '/');
            if (!is_dir($home)) @mkdir($home, 0775, true);
            $id = $this->model->create($username, $domain, $password, $homePath, $quota);
            $this->model->syncSystem();
            echo json_encode(['success' => true, 'id' => $id]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiUpdate($params = []) {
        header('Content-Type: application/json');
        try {
            $id = (int)$params['id'];
            $acct = $this->model->get($id);
            if (!$acct) throw new RuntimeException('Account not found');

            $d = $this->input();
            $fields = [];
            if (array_key_exists('enabled', $d))
                $fields['enabled'] = (int)!empty($d['enabled']);
            if (!empty($d['password'])) {
                if (strlen($d['password']) < 6) throw new RuntimeException('Password must be at least 6 characters');
                $fields['password'] = $d['password'];
            }
            if (array_key_exists('quota_mb', $d))
                $fields['quota_mb'] = max(0, (int)$d['quota_mb']);
            if (array_key_exists('home_path', $d))
                $fields['home_path'] = preg_replace('#/+#', '/', '/' . ltrim($d['home_path'], '/'));

            $rows = $this->model->update($id, $fields);
            $this->model->syncSystem();
            echo json_encode(['success' => true, 'updated' => $rows]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiDelete($params = []) {
        header('Content-Type: application/json');
        $rows = $this->model->delete((int)$params['id']);
        $this->model->syncSystem();
        echo json_encode(['success' => true, 'deleted' => $rows]);
    }

    public function apiConnect($params = []) {
        header('Content-Type: application/json');
        try {
            $id = (int)$params['id'];
            $acct = $this->model->get($id);
            if (!$acct) throw new RuntimeException('Account not found');
            $host = $_SERVER['HTTP_HOST'] ?? gethostname();
            $host = preg_replace('/:\d+$/', '', $host);
            $home = '/var/www/' . $acct['domain'] . '/' . ltrim($acct['home_path'], '/');
            echo json_encode([
                'success' => true,
                'host'    => $host,
                'port'    => 21,
                'user'    => $acct['username'] . '@' . $acct['domain'],
                'home'    => $home,
                'message' => 'Connect with FileZilla/WinSCP using these details and the account password.',
            ]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiDisconnect() {
        header('Content-Type: application/json');
        $d = $this->input();
        $sid = (int)($d['session_id'] ?? 0);
        if ($sid < 1) { http_response_code(400); echo json_encode(['success'=>false,'error'=>'session_id required']); return; }
        $rows = $this->model->disconnect($sid);
        echo json_encode(['success' => true, 'disconnected' => $rows]);
    }
}