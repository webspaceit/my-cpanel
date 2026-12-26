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
            $sections = [];
            $zip = new ZipArchive();
            if ($zip->open($f) === true) {
                $meta = $zip->getFromName('meta.json');
                $zip->close();
                if ($meta) {
                    $m = json_decode($meta, true);
                    if (is_array($m) && !empty($m['sections'])) $sections = array_values(array_unique((array)$m['sections']));
                }
            }
            $out[] = [
                'name' => basename($f),
                'path' => str_replace('\\', '/', $f),
                'size' => filesize($f),
                'size_h' => $this->humanSize(filesize($f)),
                'mtime' => filemtime($f),
                'mtime_h' => gmdate('Y-m-d H:i', filemtime($f) + 6 * 3600),
                'sections' => $sections,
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
            $meta['sections'][] = 'files';
        }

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
        if ($withMail && is_dir($tmp . '/mail')) {
            $mailReal = realpath($tmp . '/mail');
            $mailBase = str_replace('\\', '/', $mailReal);
            $this->zipDir($zip, $mailReal, $mailBase, $this->dir, 'mail');
        }
        $zip->addFromString('meta.json', json_encode($meta, JSON_PRETTY_PRINT));
        $zip->close();

        $this->rmdir_r($tmp);
        $this->pruneBackups((int)($this->settings()['retention'] ?? 0));
        return $zipName;
    }

    private function zipDir($zip, $dir, $base, $skipDir, $prefix = '') {
        $items = scandir($dir);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $dir . '/' . $item;
            $rel = substr(str_replace('\\', '/', $path), strlen($base) + 1);
            if (strpos($rel, 'backups') === 0) continue;
            if ($rel === 'data' || strpos($rel, 'data/') === 0) continue;
            if (is_dir($path)) {
                $this->zipDir($zip, $path, $base, $skipDir, $prefix);
            } else {
                $zip->addFile($path, ($prefix !== '' ? $prefix . '/' : '') . $rel);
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

    public function restoreArchive($name, $withDbs = true, $withMail = true) {
        $tmp = $this->extract($name);
        $res = ['dbs' => 0, 'mail' => false];
        $mysqlBin = $this->mysqlBin();
        $db = $GLOBALS['panelConfig']['database'];
        $root = $db['admin_user'] ?? 'root';
        $passArg = !empty($db['admin_pass']) ? ' -p' . $db['admin_pass'] : '';
        if ($withDbs && is_dir($tmp . '/dbs')) {
            foreach (glob($tmp . '/dbs/*.sql') ?: [] as $dump) {
                $dbName = basename($dump, '.sql');
                $safeName = str_replace(['`', '"'], '', $dbName);
                $out = [];
                $rv = 0;
                $cmd = '"' . $mysqlBin . '" --no-defaults -u' . $root . $passArg . ' -e "CREATE DATABASE IF NOT EXISTS `' . $safeName . '`" 2>&1';
                exec($cmd, $out, $rv);
                if ($rv === 0 && $safeName !== '') {
                    $out = [];
                    $rv = 0;
                    $cmd = '"' . $mysqlBin . '" --no-defaults -u' . $root . $passArg . ' "' . $safeName . '" < "' . $dump . '" 2>&1';
                    exec($cmd, $out, $rv);
                    if ($rv === 0) $res['dbs']++;
                }
            }
        }
        if ($withMail && is_dir($tmp . '/mail')) {
            $dst = DATA_DIR . '/mail';
            if (is_dir($dst)) $this->rmdir_r($dst);
            @mkdir($dst, 0755, true);
            $this->recursiveCopy($tmp . '/mail', $dst);
            $res['mail'] = true;
        }
        $this->rmdir_r($tmp);
        $parts = [];
        if ($res['dbs'] > 0) $parts[] = $res['dbs'] . ' database(s)';
        if ($res['mail']) $parts[] = 'mail data';
        $res['message'] = $parts ? ('Restored ' . implode(' and ', $parts)) : 'Nothing to restore in this archive';
        return $res;
    }

    /* ---------- Backup jobs ---------- */

    private function store() {
        return new FeatureStore();
    }

    public function jobs() {
        $jobs = $this->store()->get('backup_jobs', []);
        return is_array($jobs) ? array_values($jobs) : [];
    }

    public function jobFind($id) {
        foreach ($this->jobs() as $j) {
            if (($j['id'] ?? '') === $id) return $j;
        }
        return null;
    }

    public function saveJob(array $d) {
        $name = trim((string)($d['name'] ?? ''));
        if ($name === '') throw new RuntimeException('Job name is required');
        $contents = array_values(array_intersect((array)($d['contents'] ?? []), ['dbs', 'mail', 'files']));
        if (empty($contents)) throw new RuntimeException('Select at least one item to back up');
        $scheme = in_array(($d['scheme'] ?? ''), ['hourly', 'daily', 'weekly', 'monthly'], true) ? $d['scheme'] : 'daily';
        $time = (string)($d['time'] ?? '02:00');
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) $time = '02:00';
        $server = trim((string)($d['server'] ?? 'local')) ?: 'local';
        if ($server !== 'local' && !$this->serverFind($server)) throw new RuntimeException('Selected backup server was not found');
        $job = [
            'id' => 'job_' . bin2hex(random_bytes(4)),
            'name' => $name,
            'method' => 'full',
            'server' => $server,
            'type' => 'full',
            'contents' => $contents,
            'scheme' => $scheme,
            'time' => $time,
            'enabled' => !empty($d['enabled']),
            'created' => date('c'),
            'last_run' => '',
            'last_status' => '',
        ];
        $jobs = $this->jobs();
        $jobs[] = $job;
        $this->store()->put('backup_jobs', array_values($jobs));
        return $job;
    }

    public function deleteJob($ids) {
        $ids = is_array($ids) ? $ids : [$ids];
        $jobs = array_values(array_filter($this->jobs(), fn($j) => !in_array($j['id'] ?? '', $ids, true)));
        $this->store()->put('backup_jobs', $jobs);
        return true;
    }

    public function setJobEnabled($ids, $enabled) {
        $ids = is_array($ids) ? $ids : [$ids];
        $jobs = $this->jobs();
        foreach ($jobs as &$j) {
            if (in_array($j['id'] ?? '', $ids, true)) $j['enabled'] = (bool)$enabled;
        }
        unset($j);
        $this->store()->put('backup_jobs', $jobs);
        return true;
    }

    private function markJobRun($id, $status) {
        $jobs = $this->jobs();
        foreach ($jobs as &$j) {
            if (($j['id'] ?? '') === $id) {
                $j['last_run'] = gmdate('Y-m-d H:i', time() + 6 * 3600);
                $j['last_status'] = $status;
            }
        }
        unset($j);
        $this->store()->put('backup_jobs', $jobs);
    }

    public function runJob($id) {
        $job = $this->jobFind($id);
        if (!$job) throw new RuntimeException('Backup job not found');
        $c = (array)($job['contents'] ?? []);
        try {
            $name = $this->create(
                $job['name'] ?? 'job',
                in_array('mail', $c, true),
                in_array('dbs', $c, true),
                in_array('files', $c, true)
            );
        } catch (Throwable $e) {
            $this->markJobRun($id, 'Failed: ' . $e->getMessage());
            throw $e;
        }
        $srvId = $job['server'] ?? 'local';
        if ($srvId !== 'local') {
            $server = $this->serverFind($srvId);
            try {
                if (!$server) throw new RuntimeException('Backup server not found');
                $this->uploadBackup($name, $server);
            } catch (Throwable $e) {
                $this->markJobRun($id, 'Upload failed: ' . $e->getMessage());
                throw new RuntimeException('Backup saved locally, but ' . lcfirst($e->getMessage()));
            }
        }
        $this->markJobRun($id, 'Completed');
        $size = is_file($this->dir . '/' . $name) ? filesize($this->dir . '/' . $name) : 0;
        return ['name' => $name, 'size_h' => $this->humansize($size), 'uploaded' => ($srvId !== 'local')];
    }

    /* ---------- Backup servers ---------- */

    public function servers() {
        $list = $this->store()->get('backup_servers', []);
        return is_array($list) ? array_values($list) : [];
    }

    public function serverFind($id) {
        if ($id === '' || $id === 'local') {
            return ['id' => 'local', 'name' => 'Local', 'type' => 'local', 'host' => 'localhost', 'port' => 0, 'user' => '', 'pass' => '', 'path' => $this->dir];
        }
        foreach ($this->servers() as $s) {
            if (($s['id'] ?? '') === $id) return $s;
        }
        return null;
    }

    public function saveServer(array $d) {
        $name = trim((string)($d['name'] ?? ''));
        $type = strtolower(trim((string)($d['type'] ?? 'ftp')));
        $host = trim((string)($d['host'] ?? ''));
        if ($name === '') throw new RuntimeException('Server name is required');
        if (!in_array($type, ['ftp', 'sftp'], true)) throw new RuntimeException('Server type must be FTP or SFTP');
        if ($host === '') throw new RuntimeException('Hostname is required');
        $port = (int)($d['port'] ?? 0);
        if ($port <= 0 || $port > 65535) $port = $type === 'ftp' ? 21 : 22;
        $server = [
            'id' => 'srv_' . bin2hex(random_bytes(4)),
            'name' => $name,
            'type' => $type,
            'host' => $host,
            'port' => $port,
            'user' => trim((string)($d['user'] ?? '')),
            'pass' => (string)($d['pass'] ?? ''),
            'path' => trim((string)($d['path'] ?? '')),
            'created' => date('c'),
        ];
        $list = $this->servers();
        $list[] = $server;
        $this->store()->put('backup_servers', array_values($list));
        return $server;
    }

    public function deleteServer($id) {
        $list = array_values(array_filter($this->servers(), fn($s) => ($s['id'] ?? '') !== $id));
        $this->store()->put('backup_servers', $list);
        return true;
    }

    private function uploadBackup($zipName, array $server) {
        $file = $this->dir . '/' . $zipName;
        if (!is_file($file)) throw new RuntimeException('Backup file not found');
        $type = strtolower((string)($server['type'] ?? ''));
        if (!in_array($type, ['ftp', 'sftp'], true)) throw new RuntimeException('Unsupported backup server type');
        if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL extension is not installed');
        $host = trim((string)($server['host'] ?? ''));
        if ($host === '') throw new RuntimeException('Backup server host is empty');
        $port = (int)($server['port'] ?? 0) ?: ($type === 'ftp' ? 21 : 22);
        $user = (string)($server['user'] ?? '');
        $pass = (string)($server['pass'] ?? '');
        $remotePath = trim((string)($server['path'] ?? ''), '/');
        $auth = rawurlencode($user) . ($pass !== '' ? ':' . rawurlencode($pass) : '');
        $url = $type . '://' . ($auth !== '' ? $auth . '@' : '') . $host . ':' . $port . '/' . ($remotePath !== '' ? $remotePath . '/' : '') . rawurlencode($zipName);
        $fh = fopen($file, 'rb');
        if (!$fh) throw new RuntimeException('Unable to read backup file');
        $ch = curl_init($url);
        $opts = [
            CURLOPT_UPLOAD => true,
            CURLOPT_INFILE => $fh,
            CURLOPT_INFILESIZE => filesize($file),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 600,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ];
        if ($type === 'ftp' && defined('CURLOPT_FTP_CREATE_MISSING_DIRS')) {
            $opts[CURLOPT_FTP_CREATE_MISSING_DIRS] = CURLFTP_CREATE_DIR_RETRY;
        }
        curl_setopt_array($ch, $opts);
        $ok = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        fclose($fh);
        if ($ok === false) throw new RuntimeException('Upload to backup server failed: ' . $err);
        return true;
    }

    /* ---------- Settings ---------- */

    public function settings() {
        $s = $this->store()->get('backuply_settings', []);
        $s = is_array($s) ? $s : [];
        return array_merge(['retention' => 0], array_intersect_key($s, array_flip(['retention'])));
    }

    public function saveSettings(array $d) {
        $retention = max(0, min(365, (int)($d['retention'] ?? 0)));
        $this->store()->put('backuply_settings', ['retention' => $retention]);
        return ['retention' => $retention];
    }

    public function enduserSettings() {
        $s = $this->store()->get('backup_enduser_settings', []);
        $s = is_array($s) ? $s : [];
        return array_merge(
            ['enabled' => true, 'allow_restore' => true, 'allow_download' => true],
            array_intersect_key($s, array_flip(['enabled', 'allow_restore', 'allow_download']))
        );
    }

    public function saveEnduserSettings(array $d) {
        $s = [
            'enabled' => !empty($d['enabled']),
            'allow_restore' => !empty($d['allow_restore']),
            'allow_download' => !empty($d['allow_download']),
        ];
        $this->store()->put('backup_enduser_settings', $s);
        return $s;
    }

    private function pruneBackups($keep) {
        $keep = (int)$keep;
        if ($keep <= 0) return;
        $files = glob($this->dir . '/*.zip') ?: [];
        if (count($files) <= $keep) return;
        usort($files, fn($a, $b) => filemtime($b) <=> filemtime($a));
        foreach (array_slice($files, $keep) as $f) @unlink($f);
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