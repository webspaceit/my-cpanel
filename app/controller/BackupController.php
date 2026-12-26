<?php
class BackupController extends Controller {
    private $backups;

    public function __construct() {
        parent::__construct();
        $this->backups = new BackupAdmin();
    }

    public function index() {
        $this->render('backup/index', [
            'pageTitle' => 'Backups & Restore',
            'activeNav' => 'backups',
            'backups' => $this->backups->list(),
            'dbs' => (new DbAdmin())->listDatabases()
        ]);
    }

    private function input() {
        $data = json_decode(file_get_contents('php://input'), true);
        return $data ?: $_POST;
    }

    public function apiCreate() {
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

    public function apiRestoreDbs() {
        header('Content-Type: application/json');
        try {
            $d = $this->input();
            $count = $this->backups->restoreDbs($d['name'] ?? '');
            echo json_encode(['success' => true, 'restored' => $count, 'message' => $count . ' database(s) imported from backup']);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiRestoreMail() {
        header('Content-Type: application/json');
        try {
            $d = $this->input();
            $this->backups->restoreMail($d['name'] ?? '');
            echo json_encode(['success' => true, 'message' => 'Mail data restored']);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }
}