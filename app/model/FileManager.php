<?php
class FileManager {
    private $db;
    private $basePath;
    private $appPath;
    private $blockPanel = false;

    public function __construct($db = null, $root = null) {
        $this->db       = $db ?: Database::getInstance();
        $this->appPath  = rtrim(str_replace('\\', '/', dirname(__DIR__, 2)), '/');
        $this->basePath = $root !== null
            ? rtrim(str_replace('\\', '/', (string) $root), '/')
            : $this->rootForUser();
        if ($this->basePath === '') $this->basePath = $this->appPath;
        /* Never let a login browse the panel's own code and .env */
        $this->blockPanel = strcasecmp($this->basePath, $this->appPath) !== 0;
    }

    /**
     * Root folder for the logged-in panel user.
     *   admin / reseller -> hosting folders (/var/www)
     *   customer login   -> own site folder, else a private folder
     *   no login (CLI)   -> the panel folder, so local tools keep working
     */
    private function rootForUser() {
        $override = trim((string) getenv('FILES_ROOT'));
        if ($override !== '') return rtrim(str_replace('\\', '/', $override), '/');

        $user = $_SESSION['panel_user'] ?? null;
        if (!is_array($user) || empty($user['username'])) {
            return $this->appPath;
        }

        $role = $user['role'] ?? 'user';
        if ($role === 'admin' || $role === 'reseller') {
            $home = rtrim(str_replace('\\', '/', (string) (getenv('PANEL_HOME') ?: '/var/www')), '/');
            if ($home !== '' && @is_dir($home)) return $home;
            return $this->appPath;   // local Windows box
        }

        /* Customer: own site folder when it exists, else a private folder. */
        $name = strtolower(preg_replace('/[^a-z0-9._-]+/i', '', (string) $user['username']));
        if ($name !== '' && @is_dir('/var/www/' . $name)) return '/var/www/' . $name;

        $private = $this->appPath . '/data/homes/' . ($name !== '' ? $name : 'user');
        if (!@is_dir($private)) @mkdir($private, 0755, true);
        return $private;
    }

    /** True when $full points at the panel folder or inside it. */
    private function isBlocked($full) {
        if (!$this->blockPanel) return false;
        $p = rtrim(str_replace('\\', '/', (string) $full), '/');
        return strcasecmp($p, $this->appPath) === 0
            || stripos($p, $this->appPath . '/') === 0;
    }

    /* ============================================================
       Listing
       ============================================================ */

    public function getAllFiles($dir = '.') {
        $path = $this->resolve($dir);
        if (!$path || !is_dir($path)) return [];

        $entries = @scandir($path);
        if ($entries === false) return [];

        $files = [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') continue;
            $full = $path . DIRECTORY_SEPARATOR . $entry;
            if ($this->isBlocked($full)) continue;
            $files[] = $this->stat($full);
        }

        usort($files, function ($a, $b) {
            if ($a['type'] !== $b['type'])
                return $a['type'] === 'dir' ? -1 : 1;
            return strnatcasecmp($a['name'], $b['name']);
        });

        return $files;
    }

    /** Build a lightweight directory tree (names + paths only, no sizes). */
    public function getTree($dir = '.', $depth = 3) {
        $path = $this->resolve($dir);
        if (!$path || !is_dir($path)) return [];
        return $this->treeNodes($path, $depth);
    }

    private function treeNodes($path, $depth) {
        if ($depth <= 0) return [];
        $nodes = [];
        $entries = @scandir($path);
        if (!$entries) return [];
        foreach ($entries as $e) {
            if ($e === '.' || $e === '..') continue;
            $full = $path . DIRECTORY_SEPARATOR . $e;
            if (!is_dir($full) || $this->isBlocked($full)) continue;
            $rel      = $this->relative($full);
            $children = $this->treeNodes($full, $depth - 1);
            $nodes[]  = ['name' => $e, 'path' => $rel, 'children' => $children];
        }
        return $nodes;
    }

    private function stat($full) {
        $perms = @fileperms($full);
        return [
            'name'       => basename($full),
            'path'       => $this->relative($full),
            'size'       => is_file($full) ? filesize($full) : 0,
            'type'       => is_dir($full) ? 'dir' : 'file',
            'ext'        => is_file($full) ? strtolower(pathinfo($full, PATHINFO_EXTENSION)) : '',
            'modified'   => filemtime($full),
            'perms'      => $perms !== false ? $perms : 0,
            'perms_octal'=> $perms !== false ? substr(sprintf('%o', $perms), -4) : '----',
            'perms_str'  => $perms !== false ? $this->permsString($perms) : '----------',
            'is_writable'=> is_writable($full),
        ];
    }

    /* ============================================================
       Create
       ============================================================ */

    public function createDir($path) {
        /* Normalise: strip leading ./ so resolve() can find the real parent */
        $path   = ltrim(str_replace('\\', '/', $path), './');
        $path   = trim($path, '/');
        $name   = basename($path);
        $subDir = dirname($path);

        /* Resolve the parent — it must already exist */
        $parentResolved = $this->resolve($subDir === '.' || $subDir === '' ? '.' : $subDir);
        if (!$parentResolved)
            throw new RuntimeException('Parent directory not found or outside allowed root. (path: ' . htmlspecialchars($path) . ')');

        if (!$this->safeName($name))
            throw new RuntimeException('Invalid directory name: "' . htmlspecialchars($name) . '"');

        $full = $parentResolved . DIRECTORY_SEPARATOR . $name;
        if (file_exists($full))
            throw new RuntimeException('"' . htmlspecialchars($name) . '" already exists.');
        if (!@mkdir($full, 0755, true))
            throw new RuntimeException('Failed to create directory. Check server permissions.');
        return $this->relative($full);
    }

    public function createFile($path, $content = '') {
        $path   = ltrim(str_replace('\\', '/', $path), './');
        $path   = trim($path, '/');
        $name   = basename($path);
        $subDir = dirname($path);

        $parentResolved = $this->resolve($subDir === '.' || $subDir === '' ? '.' : $subDir);
        if (!$parentResolved)
            throw new RuntimeException('Parent directory not found or outside allowed root.');

        if (!$this->safeName($name))
            throw new RuntimeException('Invalid file name: "' . htmlspecialchars($name) . '"');

        $full = $parentResolved . DIRECTORY_SEPARATOR . $name;
        if (file_exists($full))
            throw new RuntimeException('"' . htmlspecialchars($name) . '" already exists.');
        if (file_put_contents($full, $content) === false)
            throw new RuntimeException('Failed to create file. Check server permissions.');
        return $this->relative($full);
    }

    /* ============================================================
       Read / Save
       ============================================================ */

    public function readFile($path) {
        $full = $this->resolve($path);
        if (!$full || !is_file($full))
            throw new RuntimeException('File not found.');
        if (filesize($full) > 2 * 1024 * 1024)
            throw new RuntimeException('File too large to edit (max 2 MB).');
        $content = file_get_contents($full);
        if ($content === false)
            throw new RuntimeException('Cannot read file.');
        return $content;
    }

    public function saveFile($path, $content) {
        $full = $this->resolve($path);
        if (!$full || !is_file($full))
            throw new RuntimeException('File not found.');
        if (file_put_contents($full, $content) === false)
            throw new RuntimeException('Cannot write file.');
        return true;
    }

    /* ============================================================
       Rename / Copy / Move / Delete
       ============================================================ */

    public function rename($path, $newName) {
        $full = $this->resolve($path);
        if (!$full || !file_exists($full))
            throw new RuntimeException('Source not found.');
        if (!$this->safeName($newName))
            throw new RuntimeException('Invalid name.');
        $dest = dirname($full) . DIRECTORY_SEPARATOR . $newName;
        if (file_exists($dest))
            throw new RuntimeException('"' . $newName . '" already exists.');
        if (!@rename($full, $dest))
            throw new RuntimeException('Rename failed.');
        return $this->relative($dest);
    }

    public function copy($srcPath, $destDir) {
        $src  = $this->resolve($srcPath);
        $dest = $this->resolve($destDir);
        if (!$src || !file_exists($src))
            throw new RuntimeException('Source not found.');
        if (!$dest || !is_dir($dest))
            throw new RuntimeException('Destination directory not found.');
        $name    = basename($src);
        $target  = $dest . DIRECTORY_SEPARATOR . $name;
        $counter = 0;
        while (file_exists($target)) {
            $counter++;
            $target = $dest . DIRECTORY_SEPARATOR . $this->copyName($name, $counter);
        }
        if (is_dir($src)) {
            $this->copyDir($src, $target);
        } else {
            if (!@copy($src, $target))
                throw new RuntimeException('Copy failed.');
        }
        return $this->relative($target);
    }

    public function move($srcPath, $destDir) {
        $src  = $this->resolve($srcPath);
        $dest = $this->resolve($destDir);
        if (!$src || !file_exists($src))
            throw new RuntimeException('Source not found.');
        if (!$dest || !is_dir($dest))
            throw new RuntimeException('Destination directory not found.');
        $name   = basename($src);
        $target = $dest . DIRECTORY_SEPARATOR . $name;
        if (file_exists($target))
            throw new RuntimeException('"' . $name . '" already exists in destination.');
        if (!@rename($src, $target))
            throw new RuntimeException('Move failed.');
        return $this->relative($target);
    }

    public function deleteFile($path) {
        $full = $this->resolve($path);
        if (!$full) return ['success' => false, 'error' => 'Invalid path'];
        if (realpath($full) === realpath($this->basePath)) {
            return ['success' => false, 'error' => 'Cannot delete the root folder'];
        }
        if (is_dir($full) && !is_link($full)) {
            $res = $this->deleteDir($full);
            return $res === true ? true : ['success' => false, 'error' => $res];
        }
        return @unlink($full) ? true : ['success' => false, 'error' => 'Permission denied'];
    }

    public function deleteMultiple(array $paths) {
        $errors = [];
        foreach ($paths as $p) {
            $r = $this->deleteFile($p);
            if ($r !== true) $errors[] = basename($p) . ': ' . ($r['error'] ?? 'failed');
        }
        return $errors;
    }

    /* ============================================================
       Permissions
       ============================================================ */

    public function chmod($path, $octal) {
        $full = $this->resolve($path);
        if (!$full || !file_exists($full))
            throw new RuntimeException('File not found.');
        $mode = octdec($octal);
        if (!@chmod($full, $mode))
            throw new RuntimeException('chmod failed (check server permissions).');
        return true;
    }

    /* ============================================================
       Upload
       ============================================================ */

    public function uploadFile($tmpPath, $fileName, $targetDir = '.') {
        $dir = $this->resolve($targetDir);
        if (!$dir) return ['success' => false, 'error' => 'Invalid target directory'];
        if (!is_dir($dir) && !@mkdir($dir, 0755, true))
            return ['success' => false, 'error' => 'Cannot create target directory'];
        if (!is_writable($dir))
            return ['success' => false, 'error' => 'This folder is not writable by the panel user: ' . $this->relative($dir)];
        $safeName   = basename($fileName);
        $targetPath = $dir . DIRECTORY_SEPARATOR . $safeName;
        if (move_uploaded_file($tmpPath, $targetPath))
            return ['success' => true, 'path' => $this->relative($targetPath), 'file' => $this->stat($targetPath)];
        return ['success' => false, 'error' => 'Failed to move uploaded file'];
    }

    /* ============================================================
       Search
       ============================================================ */

    public function search($query, $dir = '.', $maxResults = 200) {
        $path = $this->resolve($dir);
        if (!$path || !is_dir($path)) return [];
        $results = [];
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($it as $f) {
            if ($this->isBlocked($f->getPathname())) continue;
            if (stripos($f->getFilename(), $query) !== false) {
                $results[] = $this->stat($f->getPathname());
                if (count($results) >= $maxResults) break;
            }
        }
        return $results;
    }

    /* ============================================================
       Path helpers
       ============================================================ */

    public function resolve($path) {
        $path    = ltrim((string)$path, '/\\');
        $full    = $this->basePath . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        $real    = realpath($full);
        /* allow resolving paths that don't exist yet (create ops) */
        if ($real === false) {
            /* normalise manually */
            $parts  = [];
            foreach (explode(DIRECTORY_SEPARATOR, $full) as $part) {
                if ($part === '' || $part === '.') continue;
                if ($part === '..') { array_pop($parts); continue; }
                $parts[] = $part;
            }
            $full = (DIRECTORY_SEPARATOR === '/' ? '/' : '') . implode(DIRECTORY_SEPARATOR, $parts);
            if ($this->isBlocked($full)) return false;
            $realBase = realpath($this->basePath);
            if ($realBase !== false && (
                strtolower($full) === strtolower($realBase) ||
                stripos($full, $realBase . DIRECTORY_SEPARATOR) === 0
            )) return $full;
            return false;
        }
        if ($this->isBlocked($real)) return false;
        $realBase = realpath($this->basePath);
        if ($realBase !== false && ($real === $realBase || stripos($real, $realBase . DIRECTORY_SEPARATOR) === 0))
            return $real;
        return false;
    }

    public function relative($fullPath) {
        $realBase = realpath($this->basePath);
        $norm     = str_replace('\\', '/', $fullPath);
        $base     = str_replace('\\', '/', $realBase ?: $this->basePath);
        if (stripos($norm, $base . '/') === 0)
            return ltrim(substr($norm, strlen($base)), '/');
        if (strtolower($norm) === strtolower($base))
            return '.';
        return basename($fullPath);
    }

    public function basePath() { return $this->basePath; }

    /* ============================================================
       Private helpers
       ============================================================ */

    private function safeName($name) {
        return $name !== '' && $name !== '.' && $name !== '..'
            && strpbrk($name, '/\\:*?"<>|') === false;
    }

    private function copyName($name, $n) {
        $ext  = pathinfo($name, PATHINFO_EXTENSION);
        $base = pathinfo($name, PATHINFO_FILENAME);
        return $ext ? "$base ($n).$ext" : "$name ($n)";
    }

    private function copyDir($src, $dest) {
        @mkdir($dest, 0755, true);
        $entries = @scandir($src);
        if (!$entries) return;
        foreach ($entries as $e) {
            if ($e === '.' || $e === '..') continue;
            $s = $src . DIRECTORY_SEPARATOR . $e;
            $d = $dest . DIRECTORY_SEPARATOR . $e;
            is_dir($s) ? $this->copyDir($s, $d) : @copy($s, $d);
        }
    }

    private function deleteDir($dir) {
        $entries = @scandir($dir);
        if ($entries === false) return 'Permission denied';
        foreach ($entries as $e) {
            if ($e === '.' || $e === '..') continue;
            $p = $dir . DIRECTORY_SEPARATOR . $e;
            if (is_dir($p) && !is_link($p)) {
                $sub = $this->deleteDir($p);
                if ($sub !== true) return $e . '/: ' . $sub;
            } elseif (!@unlink($p)) {
                return $e . ': permission denied';
            }
        }
        return @rmdir($dir) ? true : 'folder is not empty or permission denied';
    }

    private function permsString($perms) {
        if (($perms & 0xC000) === 0xC000)      $str = 's';
        elseif (($perms & 0xA000) === 0xA000)  $str = 'l';
        elseif (($perms & 0x8000) === 0x8000)  $str = '-';
        elseif (($perms & 0x4000) === 0x4000)  $str = 'd';
        else                                    $str = '?';
        $str .= ($perms & 0x0100) ? 'r' : '-';
        $str .= ($perms & 0x0080) ? 'w' : '-';
        $str .= ($perms & 0x0040) ? (($perms & 0x0800) ? 's' : 'x') : (($perms & 0x0800) ? 'S' : '-');
        $str .= ($perms & 0x0020) ? 'r' : '-';
        $str .= ($perms & 0x0010) ? 'w' : '-';
        $str .= ($perms & 0x0008) ? (($perms & 0x0400) ? 's' : 'x') : (($perms & 0x0400) ? 'S' : '-');
        $str .= ($perms & 0x0004) ? 'r' : '-';
        $str .= ($perms & 0x0002) ? 'w' : '-';
        $str .= ($perms & 0x0001) ? (($perms & 0x0200) ? 't' : 'x') : (($perms & 0x0200) ? 'T' : '-');
        return $str;
    }

    public function getDirectorySize($dir) {
        $full = $this->resolve($dir);
        if (!$full) return 0;
        $size = 0;
        $it   = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($full, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $f) $size += $f->getSize();
        return $size;
    }
}
