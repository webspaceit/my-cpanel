<?php
class SecurityController extends Controller {
    private $security;

    public function __construct() {
        parent::__construct();
        $this->security = new Security();
    }

    public function index($params = []) {
        $firewall = $this->security->firewall();
        $fail2ban = $this->security->fail2ban();
        $this->render('security/index', [
            'pageTitle'  => 'Security Center',
            'activeNav'  => 'security',
            'audit'      => $this->security->audit(),
            'firewall'   => $firewall,
            'fail2ban'   => $fail2ban,
            'ssh'        => $this->security->ssh(),
            'failures'   => $this->security->loginFailures(100),
            'logins'     => $this->security->recentLogins(50),
            'certs'      => (new SslCert())->list(),
            'fail2ban_ok'=> $fail2ban['active'],
        ]);
    }

    public function firewall($params = []) {
        $this->render('security/index', [
            'pageTitle' => 'Firewall',
            'activeNav' => 'security',
            'audit'     => $this->security->audit(),
            'firewall'  => $this->security->firewall(),
            'fail2ban'  => $this->security->fail2ban(),
            'ssh'       => $this->security->ssh(),
            'failures'  => $this->security->loginFailures(100),
            'logins'    => $this->security->recentLogins(50),
            'certs'     => (new SslCert())->list(),
            'section'   => 'firewall',
        ]);
    }

    public function fail2ban($params = []) {
        $this->render('security/index', [
            'pageTitle' => 'Fail2ban',
            'activeNav' => 'security',
            'audit'     => $this->security->audit(),
            'firewall'  => $this->security->firewall(),
            'fail2ban'  => $this->security->fail2ban(),
            'ssh'       => $this->security->ssh(),
            'failures'  => $this->security->loginFailures(100),
            'logins'    => $this->security->recentLogins(50),
            'certs'     => (new SslCert())->list(),
            'section'   => 'fail2ban',
        ]);
    }

    public function ssh($params = []) {
        $this->render('security/index', [
            'pageTitle' => 'SSH Access',
            'activeNav' => 'security',
            'audit'     => $this->security->audit(),
            'firewall'  => $this->security->firewall(),
            'fail2ban'  => $this->security->fail2ban(),
            'ssh'       => $this->security->ssh(),
            'failures'  => $this->security->loginFailures(100),
            'logins'    => $this->security->recentLogins(50),
            'certs'     => (new SslCert())->list(),
            'section'   => 'ssh',
        ]);
    }

    public function ipBlocker($params = []) {
        $this->render('security/index', [
            'pageTitle' => 'IP Blocker',
            'activeNav' => 'security',
            'audit'     => $this->security->audit(),
            'firewall'  => $this->security->firewall(),
            'fail2ban'  => $this->security->fail2ban(),
            'ssh'       => $this->security->ssh(),
            'failures'  => $this->security->loginFailures(100),
            'logins'    => $this->security->recentLogins(50),
            'certs'     => (new SslCert())->list(),
            'section'   => 'ip-blocker',
        ]);
    }

    public function apiFirewall($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        $action = $d['action'] ?? 'status';
        if (!in_array($action, ['allow', 'deny', 'delete', 'enable', 'disable', 'status'], true)) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Invalid action']);
        }
        $out = $this->security->firewallAction($action, trim($d['target'] ?? ''), (int)($d['number'] ?? 0));
        echo json_encode(['success' => $out['ok'], 'message' => $out['message'], 'error' => $out['ok'] ? null : $out['message']]);
    }

    public function apiFail2ban($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        if (($d['action'] ?? '') !== 'unban') {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Unsupported action']);
        }
        $out = $this->security->unban(trim($d['jail'] ?? 'sshd'), trim($d['ip'] ?? ''));
        echo json_encode(['success' => $out['ok'], 'message' => $out['message'], 'error' => $out['ok'] ? null : $out['message']]);
    }

    public function apiSsh($params = []) {
        header('Content-Type: application/json');
        $out = $this->security->saveSsh($this->input());
        echo json_encode(['success' => $out['ok'], 'message' => $out['message'], 'error' => $out['ok'] ? null : $out['message']]);
    }

    public function apiBlockIp($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        $ip = trim($d['ip'] ?? '');
        if (!filter_var(explode('/', $ip)[0], FILTER_VALIDATE_IP)) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Enter a valid IPv4 or IPv6 address']);
        }
        $out = $this->security->firewallAction('deny', $ip);
        echo json_encode(['success' => $out['ok'], 'message' => $out['message'], 'error' => $out['ok'] ? null : $out['message']]);
    }

    private function input() {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }
}
