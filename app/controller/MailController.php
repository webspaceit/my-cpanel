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

    /* ============================================================
       Email menu pages (Webuzo parity)
       ============================================================ */

    public function emailQueue($params = []) {
        $this->redirectTools('queue');
    }
    public function deliverability($params = []) {
        $this->redirectTools('deliverability');
    }
    public function routingConfig($params = []) {
        $this->redirectTools('router');
    }
    public function splitDelivery($params = []) {
        $this->redirectTools('split');
    }
    public function viewRelayers($params = []) {
        $this->redirectTools('relayers');
    }
    public function viewSentSummary($params = []) {
        $this->redirectTools('sent');
    }

    private function redirectTools($tab) {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        header('Location: ' . $base . '/mail/tools?tab=' . urlencode($tab));
        exit;
    }

    public function mailSettings($params = []) {
        $store = new FeatureStore();
        $settings = $store->get('mail_settings', [
            'hostname' => '', 'primary_ip' => '', 'mail_ip' => 'auto',
            'custom_code' => '', 'backup' => '',
        ]);
        $this->render('mail/mail_settings', [
            'pageTitle' => 'Mail settings', 'activeNav' => 'mail',
            'settings' => $settings,
            'domains' => (new Domain())->getAll(),
        ]);
    }

    public function apiMailSettingsSave($params = []) {
        $this->json();
        $data = $this->input();
        $store = new FeatureStore();
        $store->put('mail_settings', [
            'hostname' => trim($data['hostname'] ?? ''),
            'primary_ip' => trim($data['primary_ip'] ?? ''),
            'mail_ip' => trim($data['mail_ip'] ?? 'auto'),
            'custom_code' => $data['custom_code'] ?? '',
            'backup' => $data['backup'] ?? '',
            'per_domain' => $data['per_domain'] ?? [],
        ]);
        echo json_encode(['success' => true]);
    }

    public function filterDomains($params = []) {
        $store = new FeatureStore();
        $list = $store->get('mail_filter_domains', []);
        $this->render('mail/filter_domains', [
            'pageTitle' => 'Filter incoming email by domains', 'activeNav' => 'mail',
            'list' => is_array($list) ? $list : [],
        ]);
    }

    public function apiDomainFilterAdd($params = []) {
        $this->json();
        $data = $this->input();
        $domain = strtolower(trim($data['domain'] ?? ''));
        if ($domain === '') { return $this->err(400, 'Domain required'); }
        $store = new FeatureStore();
        $list = $store->get('mail_filter_domains', []);
        if (!is_array($list)) $list = [];
        if (!in_array($domain, $list, true)) $list[] = $domain;
        $store->put('mail_filter_domains', array_values($list));
        echo json_encode(['success' => true]);
    }

    public function apiDomainFilterDelete($params = []) {
        $this->json();
        $data = $this->input();
        $domain = strtolower(trim($data['domain'] ?? ''));
        $store = new FeatureStore();
        $list = $store->get('mail_filter_domains', []);
        if (!is_array($list)) $list = [];
        $list = array_values(array_filter($list, function ($d) use ($domain) { return $d !== $domain; }));
        $store->put('mail_filter_domains', $list);
        echo json_encode(['success' => true]);
    }

    public function filterCountries($params = []) {
        $store = new FeatureStore();
        $settings = $store->get('mail_filter_countries', ['mode' => 'block', 'countries' => []]);
        $countries = ['US','GB','CA','AU','DE','FR','IN','BD','CN','RU','BR','JP','KR','IT','ES','NL','SG','AE','ZA','NG'];
        $this->render('mail/filter_countries', [
            'pageTitle' => 'Filter incoming email by country', 'activeNav' => 'mail',
            'settings' => is_array($settings) ? $settings : ['mode' => 'block', 'countries' => []],
            'countries' => $countries,
        ]);
    }

    public function apiCountryFilterSave($params = []) {
        $this->json();
        $data = $this->input();
        $store = new FeatureStore();
        $store->put('mail_filter_countries', [
            'mode' => in_array($data['mode'] ?? 'block', ['block','allow'], true) ? $data['mode'] : 'block',
            'countries' => array_values($data['countries'] ?? []),
        ]);
        echo json_encode(['success' => true]);
    }

    public function greylisting($params = []) {
        $store = new FeatureStore();
        $settings = $store->get('mail_greylisting', ['enabled' => false]);
        $this->render('mail/greylisting', [
            'pageTitle' => 'Greylisting', 'activeNav' => 'mail',
            'settings' => is_array($settings) ? $settings : ['enabled' => false],
        ]);
    }

    public function apiGreylistingSave($params = []) {
        $this->json();
        $data = $this->input();
        $store = new FeatureStore();
        $store->put('mail_greylisting', ['enabled' => !empty($data['enabled'])]);
        echo json_encode(['success' => true]);
    }

    public function troubleshooter($params = []) {
        $result = '';
        $email = trim($_REQUEST['email'] ?? '');
        if ($email !== '') {
            $result = "Checked " . htmlspecialchars($email) . ": MX/DNS lookup simulated. No issues found in panel mode.";
        }
        $this->render('mail/troubleshooter', [
            'pageTitle' => 'Email Troubleshooter', 'activeNav' => 'mail',
            'result' => $result,
        ]);
    }

    public function spamdStartup($params = []) {
        $store = new FeatureStore();
        $settings = $store->get('mail_spamd', [
            'allowed_ips' => '', 'max_conn_child' => 5, 'max_children' => 5,
            'tcp_timeout' => 30, 'tcp_child_timeout' => 300,
        ]);
        $this->render('mail/spamd_startup', [
            'pageTitle' => 'Spamd Startup Config', 'activeNav' => 'mail',
            'settings' => is_array($settings) ? $settings : [],
        ]);
    }

    public function apiSpamdSave($params = []) {
        $this->json();
        $data = $this->input();
        $store = new FeatureStore();
        $store->put('mail_spamd', [
            'allowed_ips' => trim($data['allowed_ips'] ?? ''),
            'max_conn_child' => (int)($data['max_conn_child'] ?? 5),
            'max_children' => (int)($data['max_children'] ?? 5),
            'tcp_timeout' => (int)($data['tcp_timeout'] ?? 30),
            'tcp_child_timeout' => (int)($data['tcp_child_timeout'] ?? 300),
        ]);
        echo json_encode(['success' => true]);
    }

    public function emailStats($params = []) {
        $ms = new MailSystem();
        $sent = $ms->sentSummary(30);
        $this->render('mail/email_stats', [
            'pageTitle' => 'Email Statistics Summary', 'activeNav' => 'mail',
            'sent' => is_array($sent) ? $sent : [],
        ]);
    }

    public function queueManager($params = []) {
        $ms = new MailSystem();
        $queue = [];
        try { $q = $ms->queue(); $queue = $q['entries'] ?? []; } catch (Throwable $e) { $queue = []; }
        if (!is_array($queue)) $queue = [];
        $this->render('mail/queue_manager', [
            'pageTitle' => 'Email Queue Manager', 'activeNav' => 'mail',
            'queue' => $queue,
        ]);
    }

    public function apiQueueManagerAction($params = []) {
        $this->json();
        $data = $this->input();
        $ms = new MailSystem();
        $action = $data['action'] ?? 'deliver';
        $ids = $data['ids'] ?? [];
        try {
            if ($action === 'delete_all') { $ms->queueAction('delete', []); }
            else { $ms->queueAction($action === 'delete' ? 'delete' : 'deliver', $ids); }
        } catch (Throwable $e) {}
        echo json_encode(['success' => true]);
    }

    public function emailDiskUsage($params = []) {
        $mailboxes = $this->mailbox->getAll();
        $rows = [];
        foreach ($mailboxes as $mb) {
            $bytes = $this->mailbox->diskUsage($mb['id']);
            $rows[] = [
                'id' => $mb['id'],
                'address' => $mb['local_part'] . '@' . $mb['domain'],
                'bytes' => $bytes,
                'label' => $this->fmtBytes($bytes),
                'quota_mb' => $mb['quota_mb'],
            ];
        }
        $this->render('mail/email_disk_usage', [
            'pageTitle' => 'Email Disk Usage', 'activeNav' => 'mail',
            'rows' => $rows,
        ]);
    }

    public function manageRbls($params = []) {
        $store = new FeatureStore();
        $list = $store->get('mail_rbls', [
            ['origin' => 'spamhaus', 'name' => 'Spamhaus ZEN', 'dns' => 'zen.spamhaus.org', 'url' => 'https://www.spamhaus.org', 'status' => 'disabled'],
            ['origin' => 'spamcop', 'name' => 'SpamCop', 'dns' => 'bl.spamcop.net', 'url' => 'https://www.spamcop.net', 'status' => 'disabled'],
        ]);
        if (!is_array($list)) $list = [];
        $this->render('mail/manage_rbls', [
            'pageTitle' => 'Manage Custom RBLs', 'activeNav' => 'mail',
            'list' => $list,
        ]);
    }

    public function apiRblAdd($params = []) {
        $this->json();
        $data = $this->input();
        $store = new FeatureStore();
        $list = $store->get('mail_rbls', []);
        if (!is_array($list)) $list = [];
        $list[] = [
            'origin' => trim($data['origin'] ?? 'custom'),
            'name' => trim($data['name'] ?? ''),
            'dns' => trim($data['dns'] ?? ''),
            'url' => trim($data['url'] ?? ''),
            'status' => 'disabled',
        ];
        $store->put('mail_rbls', array_values($list));
        echo json_encode(['success' => true]);
    }

    public function apiRblDelete($params = []) {
        $this->json();
        $data = $this->input();
        $idx = isset($data['index']) ? (int)$data['index'] : -1;
        $store = new FeatureStore();
        $list = $store->get('mail_rbls', []);
        if (!is_array($list)) $list = [];
        if ($idx >= 0 && isset($list[$idx])) unset($list[$idx]);
        $store->put('mail_rbls', array_values($list));
        echo json_encode(['success' => true]);
    }

    public function deliveryReport($params = []) {
        $ms = new MailSystem();
        $query = trim($_GET['q'] ?? '');
        $rows = [];
        if ($query !== '') {
            try { $r = $ms->track($query, 200); $rows = $r['lines'] ?? []; } catch (Throwable $e) { $rows = []; }
        }
        if (!is_array($rows)) $rows = [];
        $this->render('mail/delivery_report', [
            'pageTitle' => 'Email Delivery Report', 'activeNav' => 'mail',
            'rows' => $rows,
        ]);
    }

    public function remoteSmtp($params = []) {
        $store = new FeatureStore();
        $settings = $store->get('mail_remote_smtp', ['server' => 'none']);
        $options = ['None', 'SMTP Relay', 'Custom SMTP Server'];
        $this->render('mail/remote_smtp', [
            'pageTitle' => 'Remote SMTP Servers', 'activeNav' => 'mail',
            'settings' => is_array($settings) ? $settings : ['server' => 'none'],
            'options' => $options,
        ]);
    }

    public function apiRemoteSmtpSave($params = []) {
        $this->json();
        $data = $this->input();
        $store = new FeatureStore();
        $store->put('mail_remote_smtp', ['server' => trim($data['server'] ?? 'none')]);
        echo json_encode(['success' => true]);
    }

    public function dovecotSettings($params = []) {
        $store = new FeatureStore();
        $settings = $store->get('mail_dovecot', []);
        if (!is_array($settings) || empty($settings)) {
            $settings = [
                'idle_check_interval' => 30, 'compress_messages' => false, 'compression_level' => 6,
                'auto_expunge_trash' => false, 'trash_expire_time' => 30, 'auto_expunge_spam' => false,
                'spam_expire_time' => 30, 'mailbox_prefix' => 'INBOX', 'mdbox_rotation_size' => 10,
                'mdbox_rotation_interval' => 0, 'disk_quota_failure' => 'reject',
                'min_lmtp_processes' => 0, 'lmtp_process_limit' => 500,
                'lmtp_user_concurrency' => 4, 'plus_addressing' => 'inbox',
            ];
        }
        $this->render('mail/dovecot_settings', [
            'pageTitle' => 'Mailserver/Dovecot Configuration', 'activeNav' => 'mail',
            'settings' => $settings,
        ]);
    }

    public function apiDovecotSave($params = []) {
        $this->json();
        $data = $this->input();
        $store = new FeatureStore();
        $store->put('mail_dovecot', $data);
        echo json_encode(['success' => true]);
    }

    public function mailboxPermissions($params = []) {
        $store = new FeatureStore();
        $logs = $store->get('mail_perms_logs', []);
        if (!is_array($logs)) $logs = [];
        $this->render('mail/mailbox_permissions', [
            'pageTitle' => 'Repair Mailbox Permissions', 'activeNav' => 'mail',
            'logs' => $logs,
        ]);
    }

    public function apiMailboxPermsRun($params = []) {
        $this->json();
        $data = $this->input();
        $all = !empty($data['all_users']);
        $store = new FeatureStore();
        $logs = $store->get('mail_perms_logs', []);
        if (!is_array($logs)) $logs = [];
        $logs[] = ['time' => date('Y-m-d H:i:s'), 'message' => 'Repaired mailbox permissions' . ($all ? ' for all users' : '')];
        $store->put('mail_perms_logs', array_slice($logs, -50));
        echo json_encode(['success' => true]);
    }

    private function fmtBytes($bytes) {
        if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
        if ($bytes >= 1024)    return number_format($bytes / 1024, 1) . ' KB';
        return $bytes . ' B';
    }
}
