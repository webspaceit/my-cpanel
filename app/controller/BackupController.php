<?php
class BackupController extends Controller {
    private $backups;

    public function __construct() {
        parent::__construct();
        $this->backups = new BackupAdmin();
    }

    private function isAdmin() {
        return (($_SESSION['panel_user']['role'] ?? '') === 'admin');
    }

    private function requireAdmin() {
        if (!$this->isAdmin()) {
            http_response_code(403);
            echo 'Admin access required';
            exit;
        }
    }

    private function input() {
        $data = json_decode(file_get_contents('php://input'), true);
        return (is_array($data) && $data) ? $data : $_POST;
    }

    private function jsonOut($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
    }

    private function enduserEnabled() {
        if ($this->isAdmin()) return true;
        $s = $this->backups->enduserSettings();
        return !empty($s['enabled']);
    }

    private function canRestore() {
        if ($this->isAdmin()) return true;
        $s = $this->backups->enduserSettings();
        return !empty($s['enabled']) && !empty($s['allow_restore']);
    }

    private function canDownload() {
        if ($this->isAdmin()) return true;
        $s = $this->backups->enduserSettings();
        return !empty($s['enabled']) && !empty($s['allow_download']);
    }

    private function denyIfDisabled() {
        if ($this->enduserEnabled()) return;
        http_response_code(403);
        $this->render('backup/disabled', [
            'pageTitle' => 'Backup and Restore',
            'activeNav' => 'backups',
        ]);
        exit;
    }

    /* ---------- Pages ---------- */

    public function index() {
        $this->denyIfDisabled();
        $this->render('backup/index', [
            'pageTitle' => 'Restore and Download',
            'activeNav' => 'backups',
            'backups' => $this->backups->list(),
            'dbs' => (new DbAdmin())->listDatabases(),
            'canRestore' => $this->canRestore(),
            'canDownload' => $this->canDownload(),
            'isAdmin' => $this->isAdmin(),
        ]);
    }

    public function restore() {
        $this->index();
    }

    public function jobs() {
        $this->requireAdmin();
        $this->render('backup/jobs', [
            'pageTitle' => 'List Backup Jobs',
            'activeNav' => 'backups',
            'jobs' => $this->backups->jobs(),
            'servers' => $this->backups->servers(),
        ]);
    }

    public function jobAdd() {
        $this->requireAdmin();
        $this->render('backup/job_add', [
            'pageTitle' => 'Add Backup Job',
            'activeNav' => 'backups',
            'servers' => $this->backups->servers(),
            'backupDir' => $this->backups->dir(),
        ]);
    }

    public function servers() {
        $this->requireAdmin();
        $dir = $this->backups->dir();
        $free = (is_dir($dir) && function_exists('disk_free_space')) ? @disk_free_space($dir) : false;
        $total = (is_dir($dir) && function_exists('disk_total_space')) ? @disk_total_space($dir) : false;
        $local = [
            'path' => $dir,
            'free_h' => $free !== false ? $this->backups->humansize((float)$free) : '',
            'total_h' => $total !== false ? $this->backups->humansize((float)$total) : '',
            'backups' => count($this->backups->list()),
        ];
        $servers = array_map(function ($s) {
            unset($s['pass']);
            return $s;
        }, $this->backups->servers());
        $panelCfg = [];
        try { $panelCfg = (new FeatureStore())->get('panel_config', []); } catch (Throwable $e) {}
        $localHost = trim((string)($panelCfg['hostname'] ?? '')) ?: (gethostname() ?: 'localhost');
        $this->render('backup/servers', [
            'pageTitle' => 'List Backup Servers',
            'activeNav' => 'backups',
            'servers' => $servers,
            'local' => $local,
            'localHost' => $localHost,
        ]);
    }

    public function serverAdd() {
        $this->requireAdmin();
        $this->render('backup/server_add', [
            'pageTitle' => 'Add Backup Server',
            'activeNav' => 'backups',
        ]);
    }

    public function settings() {
        $this->requireAdmin();
        $this->render('backup/settings', [
            'pageTitle' => 'Backuply Settings',
            'activeNav' => 'backups',
            'settings' => $this->backups->settings(),
            'backupDir' => $this->backups->dir(),
        ]);
    }

    public function enduserSettings() {
        $this->requireAdmin();
        $this->render('backup/enduser_settings', [
            'pageTitle' => 'Enduser Backup Settings',
            'activeNav' => 'backups',
            'settings' => $this->backups->enduserSettings(),
        ]);
    }

    /* ---------- Archives ---------- */

    public function apiCreate() {
        if (!$this->enduserEnabled()) {
            $this->jsonOut(['success' => false, 'error' => 'Backups are disabled for your account'], 403);
            return;
        }
        header('Content-Type: application/json');
        try {
            $d = $this->input();
            $name = $this->backups->create(
                trim($d['name'] ?? ''),
                !empty($d['with_mail']),
                !empty($d['with_dbs']),
                !empty($d['with_files'])
            );
            task_add('Backup created: ' . $name, ['status' => 'Completed', 'progress' => 100, 'log' => 'Backup file: ' . $name]);
            echo json_encode(['success' => true, 'name' => $name, 'size_h' => $this->backups->humansize(filesize($this->backups->dir() . '/' . $name))]);
        } catch (Throwable $e) {
            task_add('Backup failed', ['status' => 'Failed', 'progress' => 0, 'log' => $e->getMessage()]);
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiDelete() {
        header('Content-Type: application/json');
        $d = $this->input();
        $ok = $this->backups->delete($d['name'] ?? '');
        echo json_encode(['success' => $ok]);
    }

    public function download() {
        if (!$this->canDownload()) {
            http_response_code(403);
            exit('Download not allowed');
        }
        $name = basename($_GET['name'] ?? '');
        $file = $this->backups->dir() . '/' . $name;
        if (!is_file($file)) {
            http_response_code(404);
            exit('Backup not found');
        }
        header('Content-Type: application/zip');
        header('Content-Length: ' . filesize($file));
        header('Content-Disposition: attachment; filename="' . $name . '"');
        readfile($file);
    }

    public function apiRestore() {
        if (!$this->canRestore()) {
            $this->jsonOut(['success' => false, 'error' => 'Restore is not allowed for your account'], 403);
            return;
        }
        try {
            $d = $this->input();
            $name = basename((string)($d['name'] ?? ''));
            if ($name === '') throw new RuntimeException('Choose a backup archive');
            $withDbs = !array_key_exists('with_dbs', $d) || !empty($d['with_dbs']);
            $withMail = !array_key_exists('with_mail', $d) || !empty($d['with_mail']);
            $r = $this->backups->restoreArchive($name, $withDbs, $withMail);
            task_add('Restore from: ' . $name, ['status' => 'Completed', 'progress' => 100, 'log' => $r['message']]);
            $this->jsonOut(['success' => true, 'restored' => $r['dbs'], 'mail' => $r['mail'], 'message' => $r['message']]);
        } catch (Throwable $e) {
            task_add('Restore failed', ['status' => 'Failed', 'progress' => 0, 'log' => $e->getMessage()]);
            $this->jsonOut(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function apiRestoreDbs() {
        if (!$this->canRestore()) {
            $this->jsonOut(['success' => false, 'error' => 'Restore is not allowed for your account'], 403);
            return;
        }
        try {
            $d = $this->input();
            $r = $this->backups->restoreArchive((string)($d['name'] ?? ''), true, false);
            $this->jsonOut(['success' => true, 'restored' => $r['dbs'], 'message' => $r['message']]);
        } catch (Throwable $e) {
            $this->jsonOut(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function apiRestoreMail() {
        if (!$this->canRestore()) {
            $this->jsonOut(['success' => false, 'error' => 'Restore is not allowed for your account'], 403);
            return;
        }
        try {
            $d = $this->input();
            $r = $this->backups->restoreArchive((string)($d['name'] ?? ''), false, true);
            $this->jsonOut(['success' => true, 'message' => $r['message']]);
        } catch (Throwable $e) {
            $this->jsonOut(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    /* ---------- Backup jobs ---------- */

    public function apiJobSave() {
        $this->requireAdmin();
        try {
            $job = $this->backups->saveJob($this->input());
            task_add('Backup job added: ' . $job['name'], ['status' => 'Completed', 'progress' => 100, 'log' => 'Schedule: ' . $job['scheme'] . ' ' . $job['time']]);
            $this->jsonOut(['success' => true, 'job' => $job]);
        } catch (Throwable $e) {
            $this->jsonOut(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function apiJobDelete() {
        $this->requireAdmin();
        $d = $this->input();
        $ids = $d['ids'] ?? ($d['id'] ?? []);
        $this->backups->deleteJob($ids);
        $this->jsonOut(['success' => true]);
    }

    public function apiJobToggle() {
        $this->requireAdmin();
        $d = $this->input();
        $ids = $d['ids'] ?? ($d['id'] ?? []);
        $this->backups->setJobEnabled($ids, !empty($d['enabled']));
        $this->jsonOut(['success' => true]);
    }

    public function apiJobRun() {
        $this->requireAdmin();
        $id = (string)($this->input()['id'] ?? '');
        $job = $this->backups->jobFind($id);
        try {
            $r = $this->backups->runJob($id);
            task_add('Backup job ran: ' . ($job['name'] ?? 'Backup'), [
                'status' => 'Completed',
                'progress' => 100,
                'log' => 'Backup file: ' . $r['name'] . ($r['uploaded'] ? ' (uploaded to backup server)' : ''),
            ]);
            $this->jsonOut(['success' => true] + $r);
        } catch (Throwable $e) {
            task_add('Backup job failed: ' . ($job['name'] ?? 'Backup'), ['status' => 'Failed', 'progress' => 0, 'log' => $e->getMessage()]);
            $this->jsonOut(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    /* ---------- Backup servers ---------- */

    public function apiServerSave() {
        $this->requireAdmin();
        try {
            $s = $this->backups->saveServer($this->input());
            unset($s['pass']);
            task_add('Backup server added: ' . $s['name'], ['status' => 'Completed', 'progress' => 100, 'log' => strtoupper($s['type']) . ' ' . $s['host'] . ':' . $s['port']]);
            $this->jsonOut(['success' => true, 'server' => $s]);
        } catch (Throwable $e) {
            $this->jsonOut(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function apiServerDelete() {
        $this->requireAdmin();
        $d = $this->input();
        $this->backups->deleteServer((string)($d['id'] ?? ''));
        $this->jsonOut(['success' => true]);
    }

    /* ---------- Settings ---------- */

    public function apiSettingsSave() {
        $this->requireAdmin();
        try {
            $s = $this->backups->saveSettings($this->input());
            $this->jsonOut(['success' => true, 'settings' => $s]);
        } catch (Throwable $e) {
            $this->jsonOut(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    public function apiEnduserSave() {
        $this->requireAdmin();
        try {
            $s = $this->backups->saveEnduserSettings($this->input());
            $this->jsonOut(['success' => true, 'settings' => $s]);
        } catch (Throwable $e) {
            $this->jsonOut(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }
}
