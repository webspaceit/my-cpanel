<?php
/**
 * Minimal WebDAV endpoint used by the Web Disk feature.
 * Supports OPTIONS, PROPFIND, GET, HEAD, PUT, DELETE, MKCOL, COPY, MOVE,
 * PROPPATCH, LOCK and UNLOCK with HTTP Basic authentication.
 */
class WebdavController extends Controller {
    private $store;
    private $root;

    public function __construct() {
        parent::__construct();
        $this->store = new FeatureStore();
        $this->root = '/var/www/webdisk';
    }

    public function handle() {
        $user = $this->authenticate();
        if (!$user) {
            header('WWW-Authenticate: Basic realm="Web Disk"');
            http_response_code(401);
            echo 'Authentication required';
            return;
        }
        $path = $this->requestPath();
        $full = $this->root . '/' . $user['username'] . ($path === '' ? '' : '/' . $path);
        if (str_contains($full, '..')) {
            http_response_code(400);
            echo 'Bad path';
            return;
        }
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        switch ($method) {
            case 'OPTIONS':
                header('DAV: 1, 2');
                header('Allow: OPTIONS, GET, HEAD, PUT, DELETE, PROPFIND, PROPPATCH, MKCOL, COPY, MOVE, LOCK, UNLOCK');
                header('MS-Author-Via: DAV');
                http_response_code(200);
                break;
            case 'PROPFIND':
                $this->propfind($full, $path);
                break;
            case 'GET':
            case 'HEAD':
                $this->get($full, $method === 'HEAD');
                break;
            case 'PUT':
                $this->put($full);
                break;
            case 'DELETE':
                $this->delete($full);
                break;
            case 'MKCOL':
                if (is_dir($full)) { http_response_code(405); break; }
                if (is_file($full)) { http_response_code(409); break; }
                if (@mkdir($full, 0775, true)) { http_response_code(201); }
                else { http_response_code(403); }
                break;
            case 'COPY':
            case 'MOVE':
                $this->copyMove($full, $method === 'MOVE');
                break;
            case 'PROPPATCH':
                http_response_code(207);
                header('Content-Type: application/xml; charset=utf-8');
                echo '<?xml version="1.0" encoding="utf-8"?><d:multistatus xmlns:d="DAV:"><d:response><d:href>' . e($this->href($path)) . '</d:href><d:propstat><d:status>HTTP/1.1 200 OK</d:status></d:propstat></d:response></d:multistatus>';
                break;
            case 'LOCK':
                header('Content-Type: application/xml; charset=utf-8');
                header('Lock-Token: <opaquelocktoken:' . bin2hex(random_bytes(8)) . '>');
                http_response_code(200);
                echo '<?xml version="1.0" encoding="utf-8"?><d:prop xmlns:d="DAV:"><d:lockdiscovery><d:activelock><d:locktype><d:write/></d:locktype><d:lockscope><d:exclusive/></d:lockscope><d:depth>infinity</d:depth><d:timeout>Second-3600</d:timeout></d:activelock></d:lockdiscovery></d:prop>';
                break;
            case 'UNLOCK':
                http_response_code(204);
                break;
            default:
                http_response_code(405);
                header('Allow: OPTIONS, GET, HEAD, PUT, DELETE, PROPFIND, PROPPATCH, MKCOL, COPY, MOVE, LOCK, UNLOCK');
        }
    }

    private function authenticate() {
        $user = $_SERVER['PHP_AUTH_USER'] ?? '';
        $pass = $_SERVER['PHP_AUTH_PW'] ?? '';
        if ($user === '' || $pass === '') {
            // Some FastCGI setups do not populate PHP_AUTH_*; fall back to Authorization.
            $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
            if (stripos($auth, 'Basic ') === 0) {
                [$user, $pass] = explode(':', base64_decode(substr($auth, 6)), 2) + ['', ''];
            }
        }
        $all = $this->store->get('webdisk', ['users' => []]);
        $record = $all['users'][$user] ?? null;
        if (!$record || !password_verify($pass, $record['hash'] ?? '')) return null;
        return ['username' => $user] + $record;
    }

    private function requestPath() {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        if ($base !== '' && $base !== '/' && str_starts_with($uri, $base)) $uri = substr($uri, strlen($base));
        $pos = strpos($uri, '/webdav');
        if ($pos !== false) $uri = substr($uri, $pos + 7);
        $uri = rawurldecode($uri);
        return trim(str_replace('\\', '/', $uri), '/');
    }

    private function href($path) {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        return $base . '/webdav/' . implode('/', array_map('rawurlencode', array_filter(explode('/', $path), 'strlen')));
    }

    private function propfind($full, $path) {
        if (!file_exists($full)) { http_response_code(404); return; }
        $depth = $_SERVER['HTTP_DEPTH'] ?? '1';
        $items = [['path' => $path, 'full' => $full]];
        if ($depth !== '0' && is_dir($full)) {
            foreach (scandir($full) ?: [] as $entry) {
                if ($entry === '.' || $entry === '..') continue;
                $items[] = ['path' => ltrim($path . '/' . $entry, '/'), 'full' => $full . '/' . $entry];
            }
        }
        header('Content-Type: application/xml; charset=utf-8');
        http_response_code(207);
        $out = '<?xml version="1.0" encoding="utf-8"?><d:multistatus xmlns:d="DAV:">';
        foreach ($items as $item) {
            $stat = @stat($item['full']);
            $isDir = is_dir($item['full']);
            $name = basename($item['full']);
            $out .= '<d:response><d:href>' . e($this->href($item['path']) . ($isDir && $item['path'] !== '' ? '/' : '')) . '</d:href>'
                . '<d:propstat><d:prop>'
                . '<d:displayname>' . e($name) . '</d:displayname>'
                . '<d:getlastmodified>' . gmdate('D, d M Y H:i:s', $stat['mtime'] ?? time()) . ' GMT</d:getlastmodified>'
                . '<d:creationdate>' . gmdate('Y-m-d\TH:i:s\Z', $stat['ctime'] ?? time()) . '</d:creationdate>'
                . ($isDir
                    ? '<d:resourcetype><d:collection/></d:resourcetype>'
                    : '<d:resourcetype/><d:getcontentlength>' . ($stat['size'] ?? 0) . '</d:getcontentlength><d:getcontenttype>' . e($this->mime($item['full'])) . '</d:getcontenttype>')
                . '</d:prop><d:status>HTTP/1.1 200 OK</d:status></d:propstat></d:response>';
        }
        $out .= '</d:multistatus>';
        echo $out;
    }

    private function get($full, $headOnly) {
        if (!is_file($full) || !is_readable($full)) { http_response_code(404); return; }
        header('Content-Type: ' . $this->mime($full));
        header('Content-Length: ' . filesize($full));
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', filemtime($full)) . ' GMT');
        if (!$headOnly) readfile($full);
    }

    private function put($full) {
        if (is_dir($full)) { http_response_code(409); return; }
        $dir = dirname($full);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) { http_response_code(409); return; }
        $exists = is_file($full);
        $in = fopen('php://input', 'rb');
        $out = fopen($full, 'wb');
        if (!$in || !$out) { http_response_code(507); return; }
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);
        @chmod($full, 0664);
        http_response_code($exists ? 204 : 201);
    }

    private function delete($full) {
        if (!file_exists($full)) { http_response_code(404); return; }
        if ($full === $this->root . '/' . ($_SERVER['PHP_AUTH_USER'] ?? '')) { http_response_code(403); return; }
        if (is_dir($full)) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($full, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($it as $f) { $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); }
            @rmdir($full);
        } else {
            @unlink($full);
        }
        http_response_code(204);
    }

    private function copyMove($full, $move) {
        $dest = $_SERVER['HTTP_DESTINATION'] ?? '';
        if ($dest === '') { http_response_code(400); return; }
        $destPath = parse_url($dest, PHP_URL_PATH) ?: '';
        $pos = strpos($destPath, '/webdav');
        if ($pos === false) { http_response_code(400); return; }
        $rel = trim(rawurldecode(substr($destPath, $pos + 7)), '/');
        $user = $_SERVER['PHP_AUTH_USER'] ?? '';
        $target = $this->root . '/' . $user . ($rel === '' ? '' : '/' . $rel);
        if (str_contains($target, '..')) { http_response_code(400); return; }
        if (!file_exists($full)) { http_response_code(404); return; }
        $exists = file_exists($target);
        if (!is_dir(dirname($target))) @mkdir(dirname($target), 0775, true);
        $ok = $move ? @rename($full, $target) : $this->copyRecursive($full, $target);
        http_response_code($ok ? ($exists ? 204 : 201) : 409);
    }

    private function copyRecursive($src, $dst) {
        if (is_dir($src)) {
            if (!@mkdir($dst, 0775, true) && !is_dir($dst)) return false;
            foreach (scandir($src) ?: [] as $entry) {
                if ($entry === '.' || $entry === '..') continue;
                if (!$this->copyRecursive($src . '/' . $entry, $dst . '/' . $entry)) return false;
            }
            return true;
        }
        return @copy($src, $dst);
    }

    private function mime($file) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $map = ['html' => 'text/html', 'htm' => 'text/html', 'css' => 'text/css', 'js' => 'application/javascript',
                'json' => 'application/json', 'txt' => 'text/plain', 'xml' => 'application/xml', 'pdf' => 'application/pdf',
                'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif',
                'svg' => 'image/svg+xml', 'zip' => 'application/zip', 'webp' => 'image/webp', 'mp4' => 'video/mp4'];
        return $map[$ext] ?? 'application/octet-stream';
    }
}
