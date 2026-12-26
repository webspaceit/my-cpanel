<?php
class EmailToolsController extends Controller {
    private $mailSystem;
    private $mailbox;

    public function __construct() {
        parent::__construct();
        Mailbox::ensureTables();
        $this->mailSystem = new MailSystem();
        $this->mailbox = new Mailbox();
    }

    public function tool($params = []) {
        $tab = preg_replace('/[^a-z-]/', '', $_GET['tab'] ?? 'spam');
        $allowed = ['spam', 'router', 'track', 'queue', 'deliverability', 'importer', 'relayers', 'sent', 'encryption', 'boxtrapper', 'split'];
        if (!in_array($tab, $allowed, true)) $tab = 'spam';
        $data = [
            'pageTitle' => 'Email Tools',
            'activeNav' => 'mail',
            'tab'       => $tab,
            'status'    => $this->mailSystem->status(),
            'domains'   => (new Domain())->getAll(),
            'routes'    => $this->mailSystem->routes(),
            'mailboxes' => $this->mailbox->getAll(),
            'caps'      => Host::capabilities(),
        ];
        if ($tab === 'spam') {
            $data['spam'] = $this->mailSystem->spamConfig();
        } elseif ($tab === 'track') {
            $q = trim($_GET['q'] ?? '');
            $data['query'] = $q;
            $data['track'] = $q !== '' ? $this->mailSystem->track($q) : null;
        } elseif ($tab === 'queue') {
            $data['queue'] = $this->mailSystem->queue();
        } elseif ($tab === 'deliverability') {
            $data['deliver'] = $this->mailSystem->deliverability();
        } elseif ($tab === 'relayers') {
            $data['relay'] = $this->mailSystem->routes()['relay'] ?? ['enabled' => false, 'host' => '', 'port' => 587, 'user' => ''];
        } elseif ($tab === 'sent') {
            $data['sent'] = $this->mailSystem->sentSummary((int)($_GET['days'] ?? 7));
            $data['days'] = (int)($_GET['days'] ?? 7);
        } elseif ($tab === 'encryption') {
            $data['tls'] = $this->mailSystem->tlsStatus();
            $data['dkim'] = [];
            foreach ($data['domains'] as $d) {
                $data['dkim'][$d['name']] = $this->mailSystem->dkimRecord($d['name']);
            }
        } elseif ($tab === 'boxtrapper') {
            $data['box'] = $this->mailSystem->boxtrapper();
        }
        $this->render('mail/tools', $data);
    }

    /* -------------------------------------------------------------- spam */

    public function apiSpamSave($params = []) {
        header('Content-Type: application/json');
        $out = $this->mailSystem->saveSpam($this->input());
        echo json_encode(['success' => $out['ok'], 'message' => $out['message'], 'error' => $out['ok'] ? null : $out['message']]);
    }

    /* ------------------------------------------------------------ routing */

    public function apiRouterAdd($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        $out = $this->mailSystem->addTransport($d['domain'] ?? '', $d['destination'] ?? '');
        echo json_encode(['success' => $out['ok'], 'message' => $out['message'], 'error' => $out['ok'] ? null : $out['message']]);
    }

    public function apiRouterDelete($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        $out = $this->mailSystem->removeTransport($d['domain'] ?? '');
        echo json_encode(['success' => $out['ok'], 'message' => $out['message'], 'error' => $out['ok'] ? null : $out['message']]);
    }

    public function apiSplitAdd($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        $out = $this->mailSystem->addSplit($d['domain'] ?? '', $d['host'] ?? '', (int)($d['port'] ?? 25));
        echo json_encode(['success' => $out['ok'], 'message' => $out['message'], 'error' => $out['ok'] ? null : $out['message']]);
    }

    public function apiSplitDelete($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        $out = $this->mailSystem->removeSplit($d['domain'] ?? '');
        echo json_encode(['success' => $out['ok'], 'message' => $out['message'], 'error' => $out['ok'] ? null : $out['message']]);
    }

    /* -------------------------------------------------------------- queue */

    public function apiQueueAction($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        $action = $d['action'] ?? '';
        if (!in_array($action, ['flush', 'delete-all', 'delete', 'hold', 'release'], true)) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Invalid queue action']);
        }
        if (in_array($action, ['delete', 'hold', 'release'], true) && !preg_match('/^[A-Fa-f0-9]+$/', $d['id'] ?? '')) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Invalid queue ID']);
        }
        $out = $this->mailSystem->queueAction($action, $d['id'] ?? '');
        echo json_encode(['success' => $out['ok'], 'message' => $out['output'], 'error' => $out['ok'] ? null : $out['output']]);
    }

    /* ---------------------------------------------------------- deliverability */

    public function apiDkimEnable($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        $out = $this->mailSystem->dkimEnable($d['domain'] ?? '');
        echo json_encode(['success' => $out['ok'], 'message' => $out['message'], 'error' => $out['ok'] ? null : $out['message']]);
    }

    public function apiDeliverabilityAdd($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        $out = $this->mailSystem->addDeliverabilityRecord($d['domain'] ?? '', $d['type'] ?? '', $d['options'] ?? []);
        echo json_encode(['success' => $out['ok'], 'message' => $out['message'], 'error' => $out['ok'] ? null : $out['message']]);
    }

    public function apiRelaySave($params = []) {
        header('Content-Type: application/json');
        $d = $this->input();
        $out = $this->mailSystem->saveRelay(
            $d['host'] ?? '',
            (int)($d['port'] ?? 587),
            $d['user'] ?? '',
            $d['pass'] ?? '',
            !empty($d['enabled'])
        );
        echo json_encode(['success' => $out['ok'], 'message' => $out['message'], 'error' => $out['ok'] ? null : $out['message']]);
    }

    /* ---------------------------------------------------------- boxtrapper */

    public function apiBoxtrapperSave($params = []) {
        header('Content-Type: application/json');
        $out = $this->mailSystem->saveBoxtrapper($this->input());
        echo json_encode(['success' => $out['ok'], 'message' => $out['message']]);
    }

    /* ------------------------------------------------------------ importer */

    public function apiImportAddresses($params = []) {
        header('Content-Type: application/json');
        if (empty($_FILES['csv'])) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Choose a CSV file']);
        }
        $fh = fopen($_FILES['csv']['tmp_name'], 'r');
        if (!$fh) {
            http_response_code(400);
            return print json_encode(['success' => false, 'error' => 'Could not read CSV']);
        }
        $created = 0;
        $forwarders = 0;
        $skipped = [];
        $row = 0;
        $domain = strtolower(trim($_POST['domain'] ?? ''));
        while (($cols = fgetcsv($fh)) !== false) {
            $row++;
            $cols = array_map('trim', $cols);
            if ($row === 1 && preg_match('/^(email|address|mailbox)/i', $cols[0] ?? '')) continue;
            $email = strtolower($cols[0] ?? '');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { if ($email !== '') $skipped[] = $email; continue; }
            [$local, $dom] = explode('@', $email, 2);
            $password = $cols[1] ?? '';
            $quota = (int)($cols[2] ?? 100) ?: 100;
            if ($this->mailbox->getByAddress($email)) { $skipped[] = $email . ' (exists)'; continue; }
            try {
                $this->mailbox->create([
                    'local_part' => $local,
                    'domain'     => $dom,
                    'password'   => $password !== '' ? $password : Host::randomPassword(14),
                    'quota_mb'   => $quota,
                    'enabled'    => 1,
                ]);
                $created++;
            } catch (Throwable $e) {
                $skipped[] = $email . ' (' . $e->getMessage() . ')';
            }
        }
        fclose($fh);
        $this->mailSystem->sync();
        echo json_encode(['success' => true, 'created' => $created, 'skipped' => $skipped, 'message' => $created . ' mailbox(es) imported']);
    }

    private function input() {
        return json_decode(file_get_contents('php://input'), true) ?? [];
    }
}
