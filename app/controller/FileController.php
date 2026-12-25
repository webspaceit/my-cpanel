<?php
class FileController extends Controller {
    private $fm;

    public function __construct() {
        parent::__construct();
        $this->fm = new FileManager();
    }

    /* ============================================================
       Page — GET /files
       ============================================================ */
    public function list($params = []) {
        $dir   = $_GET['dir'] ?? '.';
        $files = $this->fm->getAllFiles($dir);
        $tree  = $this->fm->getTree('.');
        $this->render('file/list', [
            'pageTitle'  => 'File Manager',
            'activeNav'  => 'files',
            'files'      => $files,
            'currentDir' => $dir,
            'tree'       => $tree,
            'rootPath'   => $this->fm->basePath(),
        ]);
    }

    /* ============================================================
       Inline editor page — GET /files/view
       ============================================================ */
    public function viewFile($params = []) {
        $path = $_GET['file'] ?? null;
        try {
            $content = $this->fm->readFile($path);
            $this->render('file/view', [
                'pageTitle'  => 'Edit — ' . basename($path),
                'activeNav'  => 'files',
                'path'       => $path,
                'content'    => $content,
                'currentDir' => dirname($path),
            ]);
        } catch (Throwable $e) {
            http_response_code(404);
            echo htmlspecialchars($e->getMessage());
        }
    }

    /* ============================================================
       Download — GET /files/download
       ============================================================ */
    public function download($params = []) {
        $path = $_GET['file'] ?? null;
        $full = $this->fm->resolve($path);
        if ($full && is_file($full)) {
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . addslashes(basename($full)) . '"');
            header('Content-Length: ' . filesize($full));
            readfile($full);
        } else {
            http_response_code(404); echo 'File not found';
        }
    }

    /* ============================================================
       API helpers
       ============================================================ */
    private function json()  { header('Content-Type: application/json'); }
    private function input() { return json_decode(file_get_contents('php://input'), true) ?? []; }
    private function ok($data = [])  { echo json_encode(['success' => true]  + $data); }
    private function err($code, $msg) {
        http_response_code($code);
        echo json_encode(['success' => false, 'error' => $msg]);
    }

    /* ============================================================
       Upload — POST /files/upload  (multipart)
       ============================================================ */
    public function upload($params = []) {
        $this->json();
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            return $this->err(400, 'No file uploaded or upload error');
        }
        $dir    = trim($_POST['directory'] ?? '.');
        $result = $this->fm->uploadFile($_FILES['file']['tmp_name'], $_FILES['file']['name'], $dir);
        if ($result['success']) $this->ok(['path' => $result['path'], 'file' => $result['file']]);
        else $this->err(400, $result['error']);
    }

    /* ============================================================
       List (JSON) — GET /api/files/list
       ============================================================ */
    public function apiList($params = []) {
        $this->json();
        $dir = $_GET['dir'] ?? '.';
        try {
            $files = $this->fm->getAllFiles($dir);
            $this->ok(['files' => $files, 'dir' => $dir]);
        } catch (Throwable $e) { $this->err(400, $e->getMessage()); }
    }

    /* ============================================================
       Tree — GET /api/files/tree
       ============================================================ */
    public function apiTree($params = []) {
        $this->json();
        $dir = $_GET['dir'] ?? '.';
        try {
            echo json_encode($this->fm->getTree($dir, 4));
        } catch (Throwable $e) { $this->err(400, $e->getMessage()); }
    }

    /* ============================================================
       Create directory — POST /api/files/mkdir
       ============================================================ */
    public function apiMkdir($params = []) {
        $this->json();
        $d = $this->input();
        try {
            $rel = $this->fm->createDir(trim($d['path'] ?? ''));
            $this->ok(['path' => $rel]);
        } catch (Throwable $e) { $this->err(400, $e->getMessage()); }
    }

    /* ============================================================
       Create file — POST /api/files/touch
       ============================================================ */
    public function apiTouch($params = []) {
        $this->json();
        $d = $this->input();
        try {
            $rel = $this->fm->createFile(trim($d['path'] ?? ''), $d['content'] ?? '');
            $this->ok(['path' => $rel]);
        } catch (Throwable $e) { $this->err(400, $e->getMessage()); }
    }

    /* ============================================================
       Read file content — GET /api/files/read
       ============================================================ */
    public function apiRead($params = []) {
        $this->json();
        $path = $_GET['path'] ?? '';
        try {
            $content = $this->fm->readFile($path);
            $this->ok(['content' => $content, 'path' => $path]);
        } catch (Throwable $e) { $this->err(400, $e->getMessage()); }
    }

    /* ============================================================
       Save file — POST /api/files/save
       ============================================================ */
    public function apiSave($params = []) {
        $this->json();
        $d = $this->input();
        try {
            $this->fm->saveFile($d['path'] ?? '', $d['content'] ?? '');
            $this->ok();
        } catch (Throwable $e) { $this->err(400, $e->getMessage()); }
    }

    /* ============================================================
       Rename — POST /api/files/rename
       ============================================================ */
    public function apiRename($params = []) {
        $this->json();
        $d = $this->input();
        try {
            $rel = $this->fm->rename($d['path'] ?? '', $d['name'] ?? '');
            $this->ok(['path' => $rel]);
        } catch (Throwable $e) { $this->err(400, $e->getMessage()); }
    }

    /* ============================================================
       Copy — POST /api/files/copy
       ============================================================ */
    public function apiCopy($params = []) {
        $this->json();
        $d = $this->input();
        try {
            $paths  = (array)($d['paths'] ?? []);
            $dest   = $d['dest'] ?? '.';
            $copied = [];
            foreach ($paths as $p) $copied[] = $this->fm->copy($p, $dest);
            $this->ok(['copied' => $copied]);
        } catch (Throwable $e) { $this->err(400, $e->getMessage()); }
    }

    /* ============================================================
       Move — POST /api/files/move
       ============================================================ */
    public function apiMove($params = []) {
        $this->json();
        $d = $this->input();
        try {
            $paths  = (array)($d['paths'] ?? []);
            $dest   = $d['dest'] ?? '.';
            $moved  = [];
            foreach ($paths as $p) $moved[] = $this->fm->move($p, $dest);
            $this->ok(['moved' => $moved]);
        } catch (Throwable $e) { $this->err(400, $e->getMessage()); }
    }

    /* ============================================================
       Delete — POST /api/files/delete  (replaces old /files/delete)
       ============================================================ */
    public function delete($params = []) {
        $this->json();
        /* support both JSON body (new) and form POST (legacy) */
        $raw = file_get_contents('php://input');
        $d   = json_decode($raw, true) ?? [];
        $paths = $d['paths'] ?? (isset($_POST['path']) ? [$_POST['path']] : []);
        if (empty($paths)) return $this->err(400, 'No paths provided');
        $errors = $this->fm->deleteMultiple($paths);
        if (empty($errors)) $this->ok(['deleted' => count($paths)]);
        else $this->err(400, implode('; ', $errors));
    }

    /* ============================================================
       chmod — POST /api/files/chmod
       ============================================================ */
    public function apiChmod($params = []) {
        $this->json();
        $d = $this->input();
        try {
            foreach ((array)($d['paths'] ?? []) as $p)
                $this->fm->chmod($p, $d['mode'] ?? '0755');
            $this->ok();
        } catch (Throwable $e) { $this->err(400, $e->getMessage()); }
    }

    /* ============================================================
       Search — GET /api/files/search
       ============================================================ */
    public function apiSearch($params = []) {
        $this->json();
        $q   = trim($_GET['q'] ?? '');
        $dir = $_GET['dir'] ?? '.';
        if ($q === '') return $this->err(400, 'Query required');
        try {
            $results = $this->fm->search($q, $dir);
            $this->ok(['results' => $results, 'count' => count($results)]);
        } catch (Throwable $e) { $this->err(400, $e->getMessage()); }
    }

    /* ============================================================
       Zip — POST /api/files/zip
       ============================================================ */
    public function apiZip($params = []) {
        $this->json();
        $d = $this->input();
        try {
            $rel = $this->fm->compress(
                (array)($d['paths'] ?? []),
                $d['name'] ?? '',
                $d['dir'] ?? '.'
            );
            $this->ok(['path' => $rel]);
        } catch (Throwable $e) { $this->err(400, $e->getMessage()); }
    }

    /* ============================================================
       Unzip — POST /api/files/unzip
       ============================================================ */
    public function apiUnzip($params = []) {
        $this->json();
        $d = $this->input();
        try {
            $res = $this->fm->extract(
                $d['path'] ?? '',
                $d['dir'] ?? '.',
                $d['folder'] ?? ''
            );
            $this->ok($res);
        } catch (Throwable $e) { $this->err(400, $e->getMessage()); }
    }
}
