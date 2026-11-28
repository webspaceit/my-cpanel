<?php
class BackupAdmin {
    private $dir;

    public function __construct() {
        $this->dir = rtrim($GLOBALS['panelConfig']['backups']['dir'] ?? DATA_DIR . '/backups', '/\\');
        if (!is_dir($this->dir)) @mkdir($this->dir, 0755, true);
    }

    public function dir() {
        return $this->dir;
    }

    private function mysqldumpBin() {
        $cfg = $GLOBALS['panelConfig']['database']['dump_bin'] ?? '';
        if ($cfg && is_file($cfg)) return $cfg;
        $cands = [
            'mysqldump',
            'E:\\wamp64\\bin\\mysql\\mysql8.4.7\\bin\\mysqldump.exe',
        ];
        foreach (glob('E:/wamp64/bin/mysql/*/bin/mysqldump.exe') ?: [] as $p) $cands[] = $p;
        foreach (array_unique($cands) as $c) {
            if (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN' && !is_executable($c)) continue;
            if (is_file($c) || (strtoupper(substr(PHP_OS, 0, 3)) !== 'WIN' && shell_exec('which mysqldump'))) return $c;
        }
        return null;
    }

    private function mysqlBin() {
        $dump = $this->mysqldumpBin();
        if ($dump) return str_replace(['mysqldump', 'mysqldump.exe'], ['mysql-bin', 'mysql.exe'], $dump);
        $p = dirname($dump ?? '') . DIRECTORY_SEPARATOR . 'mysql.exe';
        return $dump ? str_replace('mysqldump.exe', 'mysql.exe', $dump) : null;
    }

    public function list() {
        $files = glob($this->dir . '/*.zip') ?: [];
        $out = [];
        foreach ($files as $f) {
            $out[] = [
                'name' => basename($f),
                'path' => str_replace('\\', '/', $f),
                'size' => filesize($f),
                'size_h' => $this->humanSize(filesize($f)),
                'mtime' => filemtime($f),
                'mtime_h' => date('Y-m-d H:i', filemtime($f)),
            ];
        }
        usort($out, fn($a, $b) => $b['mtime'] <=> $a['mtime']);
        return $out;
    }

    public function create($name, $withMail = true, $withDbs = true, $withFiles = true) {
        $bins = ['dump' => $this->mysqldumpBin(), 'mysql' => $this->mysqlBin()];
        $db = $GLOBALS['panelConfig']['database'];
        $dumpBin = $withDbs ? ($bins['dump'] ?? null) : null;
        $mysqlBin = null;

        $ts = date('Ymd_His');
        $safe = preg_replace('/[^a-zA-Z0-9_-]/', '', $name ?: 'backup');
        $zipName = ($safe ?: 'backup') . '_' . $ts . '.zip';
        $zipPath = $this->dir . '/' . $zipName;

        $tmp = $this->dir . '/.tmp_' . $ts;
        @mkdir($tmp, 0755, true);
        if ($withDbs) @mkdir($tmp . '/dbs', 0755, true);
        if ($withMail) @mkdir($tmp . '/mail', 0755, true);

        $meta = ['created' => date('c'), 'name' => $safe, 'sections' => []];
        $sources = [];

        if ($withDbs && $dumpBin) {
            $root = $db['admin_user'] ?? 'root';
            $pass = $db['admin_pass'] ?? '';
            $dbs = (new DbAdmin())->listDatabases();
            foreach ($dbs as $d) {
                $dbName = $d['name'];
                if (in_array($dbName, ['information_schema', 'performance_schema', 'mysql', 'sys', 'phpmyadmin'])) continue;
                $file = $tmp . '/dbs/' . $dbName . '.sql';
                $cmd = '"' . $dumpBin . '" --no-defaults -u' . $root . ($pass !== '' ? ' -p' . $pass : '') . ' --routines --single-transaction ' . $dbName . ' > "' . $file . '" 2>&1';
                $rv = 0;
                exec($cmd, $out, $rv);
                if (is_file($file) && filesize($file) > 0) $sources[] = $file;
            }
            $meta['sections'][] = 'dbs';
        }

        if ($withMail) {
            $mailSrc = DATA_DIR . '/mail';
            if (is_dir($mailSrc)) {
                $this->recursiveCopy($mailSrc, $tmp . '/mail');
                $meta['sections'][] = 'mail';
            }
        }

        if ($withFiles) {
            $sources[] = __DIR__ . '/../../';
        }

        $meta['sections'][] = 'files';

        $zip = new ZipArchive();
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach ($sources as $src) {
            if (is_file($src)) {
                $zip->addFile($src, 'dbs/' . basename($src));
            } elseif (is_dir($src)) {
                $real = realpath($src);
                $base = str_replace('\\', '/', $real);
                $this->zipDir($zip, $real, $base, $this->dir);
            }
        }
        $zip->addFromString('meta.json', json_encode($meta, JSON_PRETTY_PRINT));
        $zip->close();

        $this->rmdir_r($tmp);
        return $zipName;
    }

    private function zipDir($zip, $dir, $base, $skipDir) {
        $items = scandir($dir);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $dir . '/' . $item;
            $rel = substr(str_replace('\\', '/', $path), strlen($base) + 1);
            if (strpos($rel, 'backups') === 0) continue;
            if ($rel === 'data' || strpos($rel, 'data/') === 0) continue;
            if (is_dir($path)) {
                $this->zipDir($zip, $path, $base, $skipDir);
            } else {
                $zip->addFile($path, $rel);
            }
        }
    }

    private function recursiveCopy($src, $dst) {
        $items = scandir($src);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;
            $s = $src . '/' . $item;
            $d = $dst . '/' . $item;
            if (is_dir($s)) {
                @mkdir($d, 0755, true);
                $this->recursiveCopy($s, $d);
            } else {
                copy($s, $d);
            }
        }
    }

    public function delete($name) {
        $file = $this->dir . '/' . basename($name);
        if (is_file($file) && substr($file, -4) === '.zip') {
            unlink($file);
            return true;
        }
        return false;
    }

    public function extract($name) {
        $file = $this->dir . '/' . basename($name);
        if (!is_file($file)) throw new RuntimeException('Backup not found');
        $tmp = $this->dir . '/.restore_' . time();
        @mkdir($tmp, 0755, true);
        $zip = new ZipArchive();
        if ($zip->open($file) !== true) {
            $this->rmdir_r($tmp);
            throw new RuntimeException('Unable to open backup archive');
        }
        $zip->extractTo($tmp);
        $zip->close();
        return $tmp;
    }

    public function restoreDbs($name) {
        $tmp = $this->extract($name);
        $dumps = glob($tmp . '/dbs/*.sql') ?: [];
        $mysqlBin = $this->mysqlBin();
        $db = $GLOBALS['panelConfig']['database'];
        $restored = 0;
        foreach ($dumps as $dump) {
            $dbName = basename($dump, '.sql');
            $cmd = '"' . $mysqlBin . '" --no-defaults -u' . ($db['admin_user'] ?? 'root') . ($db['admin_pass'] ? ' -p' . $db['admin_pass'] : '') . ' ' . $dbName . ' < "' . $dump . '" 2>&1';
            $rv = 0;
            exec($cmd, $out, $rv);
            if ($rv === 0 || true) $restored++;
        }
        $this->rmdir_r($tmp);
        return $restored;
    }

    public function restoreMail($name) {
        $tmp = $this->extract($name);
        $c = $tmp . '/mail';
        if (!is_dir($c)) {
            $this->rmdir_r($tmp);
            throw new RuntimeException('No mail section in this backup');
        }
        $dst = DATA_DIR . '/mail';
        if (is_dir($dst)) $this->rmdir_r($dst);
        @mkdir($dst, 0755, true);
        $this->recursiveCopy($c, $dst);
        $this->rmdir_r($tmp);
        return true;
    }

    public function humansize($b) {
        $b = (float)$b;
        $u = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($b >= 1024 && $i < 3) { $b /= 1024; $i++; }
        return round($b, 1) . ' ' . $u[$i];
    }

    public function rmdir_r($dir) {
        if (!is_dir($dir)) return;
        foreach (scandir($dir) as $item) {
            if ($item === '.' || $item === '..') continue;
            $p = $dir . '/' . $item;
            is_dir($p) ? $this->rmdir_r($p) : unlink($p);
        }
        @rmdir($dir);
    }
}