<?php
class MailController extends Controller {
    private $mailbox;

    public function __construct() {
        parent::__construct();
        Mailbox::ensureTables();
        $this->mailbox = new Mailbox();
    }

    /* ============================================================
       Page: /mail/accounts
       ============================================================ */

    public function accounts($params = []) {
        $mailboxes  = $this->mailbox->getAll();
        $diskByBox  = [];
        foreach ($mailboxes as $mb) {
            $diskByBox[$mb['id']] = $this->mailbox->diskUsage($mb['id']);
        }
        $sent = (new MailSystem())->sentSummary(30);
        $this->render('mail/accounts', [
            'pageTitle'       => 'Email',
            'sentSummary'     => $sent,
            'activeNav'       => 'mail',
            'mailboxes'       => $mailboxes,
            'aliases'         => $this->mailbox->getAliases(),
            'autoresponders'  => $this->mailbox->getAutoresponders(),
            'filters'         => $this->mailbox->getFilters(),
            'mailingLists'    => $this->mailbox->getMailingLists(),
            'mxEntries'       => $this->mailbox->getMxEntries(),
            'defaultAddresses'=> $this->mailbox->getDefaultAddresses(),
            'diskByBox'       => $diskByBox,
        ]);
    }

    /* ============================================================
       Mailboxes
       ============================================================ */

    public function apiCreate($params = []) {
        $this->json();
        $data     = $this->input();
        $local    = strtolower(trim($data['local_part'] ?? ''));
        $domain   = strtolower(trim($data['domain'] ?? ''));
        $password = $data['password'] ?? '';

        if ($local === '' || $domain === '' || $password === '' || !preg_match('/^\w[\w.\-]*$/', $local)) {
            return $this->err(400, 'Valid local part, domain and password are required');
        }
        if (strlen($password) < 6) {
            return $this->err(400, 'Password must be at least 6 characters');
        }
        if ($this->mailbox->getByAddress("$local@$domain")) {
            return $this->err(409, 'That email address already exists');
        }
        $id = $this->mailbox->create([
            'local_part' => $local,
            'domain'     => $domain,
            'password'   => $password,
            'quota_mb'   => (int)($data['quota_mb'] ?? 100),
            'enabled'    => !empty($data['enabled']),
        ]);
        $this->syncMail();
        echo json_encode(['success' => true, 'id' => $id]);
    }

    public function apiDelete($params = []) {
        $this->json();
        $id = $params['id'] ?? null;
        if (!$id) return $this->err(400, 'Mailbox ID required');
        $this->mailbox->deleteLocalMail($id);
        $ok = (bool)$this->mailbox->delete($id);
        $this->syncMail();
        echo json_encode(['success' => $ok]);
    }

    public function apiChangePassword($params = []) {
        $this->json();
        $data = $this->input();
        $id   = (int)($data['id'] ?? 0);
        $pass = $data['password'] ?? '';
        if (!$id) return $this->err(400, 'Mailbox ID required');
        if (strlen($pass) < 6) return $this->err(400, 'Password must be at least 6 characters');
        $ok = (bool)$this->mailbox->changePassword($id, $pass);
        $this->syncMail();
        echo json_encode(['success' => $ok]);
    }

    public function apiSetQuota($params = []) {
        $this->json();
        $data = $this->input();
        $id   = (int)($data['id'] ?? 0);
        $mb   = (int)($data['quota_mb'] ?? 0);
        if (!$id || $mb < 1) return $this->err(400, 'Valid mailbox ID and quota required');
        $ok = (bool)$this->mailbox->setQuota($id, $mb);
        $this->syncMail();
        echo json_encode(['success' => $ok]);
    }

    public function apiSetEnabled($params = []) {
        $this->json();
        $data = $this->input();
        $id    = (int)($data['id'] ?? 0);
        $state = !empty($data['enabled']);
        if (!$id) return $this->err(400, 'Mailbox ID required');
        $ok = (bool)$this->mailbox->setEnabled($id, $state);
        $this->syncMail();
        echo json_encode(['success' => $ok]);
    }

    public function apiDiskUsage($params = []) {
        $this->json();
        $mailboxes = $this->mailbox->getAll();
        $result    = [];
        foreach ($mailboxes as $mb) {
            $bytes = $this->mailbox->diskUsage($mb['id']);
            $result[] = [
                'id'      => $mb['id'],
                'address' => $mb['local_part'] . '@' . $mb['domain'],
                'bytes'   => $bytes,
                'label'   => $this->fmtBytes($bytes),
                'quota_mb'=> $mb['quota_mb'],
                'pct'     => $mb['quota_mb'] > 0 ? round($bytes / ($mb['quota_mb'] * 1048576) * 100) : 0,
            ];
        }
        echo json_encode($result);
    }

    /* ============================================================
       Aliases / Forwarders
       ============================================================ */

    public function apiAliasCreate($params = []) {
        $this->json();
        $data   = $this->input();
        $local  = strtolower(trim($data['local_part'] ?? ''));
        $domain = strtolower(trim($data['domain'] ?? ''));
        $dest   = trim($data['destination'] ?? '');
        if ($local === '' || $domain === '' || !filter_var($dest, FILTER_VALIDATE_EMAIL)) {
            return $this->err(400, 'Alias address and valid destination email required');
        }
        if ($this->mailbox->findAlias("$local@$domain")) {
            return $this->err(409, 'Alias already exists');
        }
        $id = $this->mailbox->addAlias(['local_part' => $local, 'domain' => $domain, 'destination' => $dest]);
        $this->syncMail();
        echo json_encode(['success' => true, 'id' => $id]);
    }

    public function apiAliasDelete($params = []) {
        $this->json();
        $id = $params['id'] ?? null;
        if (!$id) return $this->err(400, 'Alias ID required');
        $ok = (bool)$this->mailbox->deleteAlias($id);
        $this->syncMail();
        echo json_encode(['success' => $ok]);
    }

    /* ============================================================
       Autoresponders
       ============================================================ */

    public function apiAutoresponderSave($params = []) {
        $this->json();
        $data   = $this->input();
        $local  = strtolower(trim($data['local_part'] ?? ''));
        $domain = strtolower(trim($data['domain'] ?? ''));
        if ($local === '' || $domain === '') {
            return $this->err(400, 'Local part and domain are required');
        }
        if (empty($data['body'])) {
            return $this->err(400, 'Autoresponder body is required');
        }
        $this->mailbox->saveAutoresponder($data);
        $this->syncMail();
        echo json_encode(['success' => true]);
    }

    public function apiAutoresponderDelete($params = []) {
        $this->json();
        $id = $params['id'] ?? null;
        if (!$id) return $this->err(400, 'Autoresponder ID required');
        $ok = (bool)$this->mailbox->deleteAutoresponder($id);
        $this->syncMail();
        echo json_encode(['success' => $ok]);
    }

    /* ============================================================
       Email Filters
       ============================================================ */

    public function apiFilterCreate($params = []) {
        $this->json();
        $data = $this->input();
        if (empty($data['mailbox_id']) || empty($data['name']) || empty($data['condition']) || empty($data['action'])) {
            return $this->err(400, 'mailbox_id, name, condition and action are required');
        }
        $id = $this->mailbox->addFilter($data);
        echo json_encode(['success' => true, 'id' => $id]);
    }

    public function apiFilterDelete($params = []) {
        $this->json();
        $id = $params['id'] ?? null;
        if (!$id) return $this->err(400, 'Filter ID required');
        echo json_encode(['success' => (bool)$this->mailbox->deleteFilter($id)]);
    }

    /* ============================================================
       Mailing Lists
       ============================================================ */

    public function apiMailingListCreate($params = []) {
        $this->json();
        $data = $this->input();
        if (empty($data['list_name']) || empty($data['domain'])) {
            return $this->err(400, 'List name and domain are required');
        }
        if ($this->mailbox->findMailingList($data['list_name'], $data['domain'])) {
            return $this->err(409, 'A list named ' . $data['list_name'] . '@' . $data['domain'] . ' already exists');
        }
        try {
            $id = $this->mailbox->addMailingList($data);
        } catch (Throwable $e) {
            return $this->err(409, 'A list named ' . $data['list_name'] . '@' . $data['domain'] . ' already exists');
        }
        $this->syncMail();
        echo json_encode(['success' => true, 'id' => $id]);
    }

    public function apiMailingListUpdate($params = []) {
        $this->json();
        $id   = $params['id'] ?? null;
        $data = $this->input();
        if (!$id) return $this->err(400, 'List ID required');
        $ok = (bool)$this->mailbox->updateMailingListMembers($id, $data['members'] ?? '');
        $this->syncMail();
        echo json_encode(['success' => $ok]);
    }

    public function apiMailingListDelete($params = []) {
        $this->json();
        $id = $params['id'] ?? null;
        if (!$id) return $this->err(400, 'List ID required');
        $ok = (bool)$this->mailbox->deleteMailingList($id);
        $this->syncMail();
        echo json_encode(['success' => $ok]);
    }

    /* ============================================================
       MX Entries
       ============================================================ */

    public function apiMxCreate($params = []) {
        $this->json();
        $data = $this->input();
        if (empty($data['domain']) || empty($data['destination'])) {
            return $this->err(400, 'Domain and destination are required');
        }
        $id = $this->mailbox->addMxEntry($data);
        echo json_encode(['success' => true, 'id' => $id]);
    }

    public function apiMxDelete($params = []) {
        $this->json();
        $id = $params['id'] ?? null;
        if (!$id) return $this->err(400, 'MX entry ID required');
        echo json_encode(['success' => (bool)$this->mailbox->deleteMxEntry($id)]);
    }

    /* ============================================================
       Default Address
       ============================================================ */

    public function apiDefaultAddressSave($params = []) {
        $this->json();
        $data   = $this->input();
        $domain = strtolower(trim($data['domain'] ?? ''));
        $action = $data['action'] ?? '';
        if ($domain === '' || !in_array($action, ['discard', 'forward', 'fail'], true)) {
            return $this->err(400, 'Domain and valid action (discard|forward|fail) are required');
        }
        if ($action === 'forward' && !filter_var($data['forward_to'] ?? '', FILTER_VALIDATE_EMAIL)) {
            return $this->err(400, 'A valid forwarding address is required');
        }
        $this->mailbox->setDefaultAddress($domain, $action, $data['forward_to'] ?? '');
        $this->syncMail();
        echo json_encode(['success' => true]);
    }

    public function apiDefaultAddressDelete($params = []) {
        $this->json();
        $id = $params['id'] ?? null;
        if (!$id) return $this->err(400, 'Default address ID required');
        $ok = (bool)$this->mailbox->deleteDefaultAddress($id);
        $this->syncMail();
        echo json_encode(['success' => $ok]);
    }

    /* ============================================================
       Helpers
       ============================================================ */

    private function syncMail() {
        try { (new MailSystem())->sync(); } catch (Throwable $e) { /* saved in panel DB */ }
    }

    private function json()  { header('Content-Type: application/json'); }

    private function input() { return json_decode(file_get_contents('php://input'), true) ?? []; }

    private function err($code, $msg) {
        http_response_code($code);
        echo json_encode(['success' => false, 'error' => $msg]);
    }

    private function fmtBytes($bytes) {
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024)    return number_format($bytes / 1024, 1) . ' KB';
        return $bytes . ' B';
    }
}
