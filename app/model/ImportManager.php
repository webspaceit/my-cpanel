<?php
/**
 * ImportManager - migrate websites, databases and mail from cPanel,
 * DirectAdmin, ISPConfig and Webuzo backups.
 */
class ImportManager {
    private $base;
    private $store;
    private $hosting;

    public function __construct() {
        $this->base = dirname(__DIR__, 2) . '/data/imports';
        $this->store = new FeatureStore();
        $this->hosting = new Hosting();
        if (!is_dir($this->base)) @mkdir($this->base, 0750, true);
    }

    public function upload(array $file) {
        if (empty($file['tmp_name']) || ($file['error'] ?? 1) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'message' => 'Upload failed (PHP upload limit is ' . ini_get('upload_max_filesize') . ')'];
        }
        $name = strtolower($file['name'] ?? 'backup.tar.gz');
        if (!preg_match('/\.(tar\.gz|tgz|tar|zip)$/', $name)) {
            return ['ok' => false, 'message' => 'Upload a .tar.gz, .tgz, .tar or .zip backup'];
        }
        if (($file['size'] ?? 0) > 2 * 1024 * 1024 * 1024) {
            return ['ok' => false, 'message' => 'Backup is larger than 2 GB'];
        }
        $id = date('Ymd-His') . '-' . bin2hex(random_bytes(4));
        $dir = $this->base . '/' . $id;
        @mkdir($dir, 0750, true);
        $target = $dir . '/archive.' . (str_ends_with($name, '.zip') ? 'zip' : 'tar.gz');
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            return ['ok' => false, 'message' => 'Could not store the uploaded backup'];
        }
        @chmod($target, 0640);
        $extract = $this->extract($target, $dir . '/tree');
        if (!$extract['ok']) return $extract;
        $scan = $this->scan($dir . '/tree');
        $this->store->put('import_' . $id, ['archive' => $target, 'dir' => $dir, 'source' => $scan['source'], 'created' => date('c')]);
        return ['ok' => true, 'id' => $id] + $scan;
    }

    private function extract($archive, $dest) {
        @mkdir($dest, 0750, true);
        if (str_ends_with($archive, '.zip')) {
            if (!class_exists('ZipArchive')) return ['ok' => false, 'message' => 'PHP zip extension is required'];
            $zip = new ZipArchive();
            if ($zip->open($archive) !== true) return ['ok' => false, 'message' => 'Could not open zip archive'];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->getNameIndex($i);
                if (!$this->safeEntry($entry)) { $zip->close(); return ['ok' => false, 'message' => 'Archive contains an unsafe path']; }
            }
            $zip->extractTo($dest);
            $zip->close();
            return ['ok' => true];
        }
        $list = Host::run('tar -tzf ' . escapeshellarg($archive) . ' 2>&1', 300);
        if (!$list['ok']) return ['ok' => false, 'message' => 'tar: ' . $list['output']];
        foreach (preg_split('/\r?\n/', $list['output']) as $entry) {
            if ($entry !== '' && !$this->safeEntry($entry)) {
                return ['ok' => false, 'message' => 'Archive contains an unsafe path: ' . $entry];
            }
        }
        $out = Host::run('tar -xzf ' . escapeshellarg($archive) . ' -C ' . escapeshellarg($dest) . ' --no-same-owner --no-same-permissions 2>&1', 900);
        return ['ok' => $out['ok'], 'message' => $out['output']];
    }

    private function safeEntry($entry) {
        $entry = str_replace('\\', '/', $entry);
        if ($entry === '' || str_starts_with($entry, '/') || preg_match('#(^|/)\.\.(/|$)#', $entry)) return false;
        return true;
    }

    public function scan($dir = null) {
        if ($dir === null) {
            $dir = $this->latestTree();
            if (!$dir) return ['ok' => false, 'message' => 'No uploaded backup found'];
        }
        $source = 'unknown';
        if (is_dir($dir . '/homedir') || is_dir($dir . '/cp')) $source = 'cpanel';
        elseif (is_dir($dir . '/domains') && is_dir($dir . '/mysql')) $source = 'directadmin';
        elseif (is_dir($dir . '/var/www/clients') || is_dir($dir . '/var/lib/ispconfig')) $source = 'ispconfig';
        elseif (is_dir($dir . '/home') || is_dir($dir . '/usr/local/apps')) $source = 'webuzo';

        $domains = [];
        if ($source === 'directadmin') {
            foreach (glob($dir . '/domains/*', GLOB_ONLYDIR) ?: [] as $d) {
                $domains[] = ['domain' => basename($d), 'path' => $d . '/public_html', 'mail' => $dir . '/email/' . basename($d)];
            }
        } elseif ($source === 'cpanel') {
            $main = 'imported.local';
            foreach (glob($dir . '/cp/*', GLOB_ONLYDIR) ?: [] as $cp) {
                foreach (glob($cp . '/*') ?: [] as $f) {
                    if (is_file($f) && preg_match('/\.(yaml|yml|json)$/', $f)) {
                        $txt = (string)@file_get_contents($f);
                        if (preg_match('/(?:main)?domain:\s*([a-z0-9.-]+\.[a-z]{2,})/i', $txt, $m)) $main = strtolower($m[1]);
                    }
                }
            }
            $domains[] = ['domain' => $main, 'path' => $dir . '/homedir/public_html', 'mail' => $dir . '/homedir/mail'];
            foreach (glob($dir . '/homedir/*', GLOB_ONLYDIR) ?: [] as $d) {
                $base = basename($d);
                if (in_array($base, ['public_html', 'mail', 'etc', 'logs', 'ssl', 'tmp', 'www', 'public_ftp'], true)) continue;
                if (preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $base)) {
                    $domains[] = ['domain' => $base, 'path' => $d . '/public_html', 'mail' => $dir . '/homedir/mail'];
                }
            }
        } elseif ($source === 'ispconfig') {
            foreach (glob($dir . '/var/www/clients/client*/web*', GLOB_ONLYDIR) ?: [] as $d) {
                $dom = basename($d);
                $domains[] = ['domain' => $dom, 'path' => $d . '/web', 'mail' => $dir . '/var/mail/' . $dom];
            }
        } elseif ($source === 'webuzo') {
            foreach (glob($dir . '/home/*', GLOB_ONLYDIR) ?: [] as $h) {
                if (is_dir($h . '/public_html')) {
                    $domains[] = ['domain' => basename($h) . '.imported.local', 'path' => $h . '/public_html', 'mail' => $h . '/mail'];
                }
                foreach (glob($h . '/*', GLOB_ONLYDIR) ?: [] as $d) {
                    if (is_dir($d . '/public_html')) $domains[] = ['domain' => basename($d), 'path' => $d . '/public_html', 'mail' => $h . '/mail/' . basename($d)];
                }
            }
        }
        $doms = [];
        foreach ($domains as $d) {
            if (is_dir($d['path'])) $doms[] = $d;
        }
        $sql = [];
        foreach (['mysql', 'var/lib/mysql', 'databases'] as $sub) {
            foreach (glob($dir . '/' . $sub . '/*.sql') ?: [] as $f) $sql[] = $f;
        }
        foreach (glob($dir . '/*/*.sql') ?: [] as $f) {
            if (!in_array($f, $sql, true)) $sql[] = $f;
        }
        return ['ok' => true, 'source' => $source, 'domains' => $doms, 'sql' => array_slice($sql, 0, 100), 'tree' => $dir];
    }

    public function latestTree() {
        $all = $this->store->get('imports', []);
        $dirs = glob($this->base . '/*/tree', GLOB_ONLYDIR) ?: [];
        usort($dirs, fn($a, $b) => filemtime($b) <=> filemtime($a));
        return $dirs[0] ?? null;
    }

    public function histories() {
        $out = [];
        foreach (glob($this->base . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $stamp = filemtime($dir);
            $source = 'unknown';
            if (is_dir($dir . '/tree/homedir')) $source = 'cpanel';
            elseif (is_dir($dir . '/tree/domains')) $source = 'directadmin';
            elseif (is_dir($dir . '/tree/var/www/clients')) $source = 'ispconfig';
            elseif (is_dir($dir . '/tree/home')) $source = 'webuzo';
            $out[] = ['id' => basename($dir), 'date' => date('Y-m-d H:i', $stamp), 'source' => $source];
        }
        rsort($out);
        return $out;
    }

    public function runImport($id, array $options) {
        $meta = $this->store->get('import_' . $id, []);
        $tree = $meta['dir'] ?? ($this->base . '/' . basename($id));
        $tree .= '/tree';
        if (!is_dir($tree)) return ['ok' => false, 'message' => 'Import session not found'];
        $scan = $this->scan($tree);
        $results = ['files' => [], 'databases' => [], 'mail' => []];

        if (!empty($options['domain'])) {
            $domain = strtolower(trim($options['domain']));
            if (!preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $domain)) return ['ok' => false, 'message' => 'Invalid target domain'];
            $source = null;
            foreach ($scan['domains'] as $d) {
                if (!empty($options['source_domain']) && strcasecmp($d['domain'], $options['source_domain']) === 0) { $source = $d; break; }
            }
            $source = $source ?: ($scan['domains'][0] ?? null);
            if (!$source) return ['ok' => false, 'message' => 'No website files found in this backup'];

            $prov = $this->hosting->provision($domain, 'main', '', '');
            if (!$prov['ok']) return ['ok' => false, 'message' => $prov['message']];
            $out = Host::priv(['site-import', $domain, $source['path']], null, 600);
            if (!$out['ok']) return ['ok' => false, 'message' => 'File import failed: ' . $out['output']];
            $results['files'][] = $domain . ' ← ' . $source['domain'];

            if (!empty($options['mail']) && !empty($source['mail']) && is_dir($source['mail'])) {
                $m = Host::priv(['mail-import', $domain, $source['mail']], null, 600);
                $results['mail'][] = $domain . ': ' . ($m['ok'] ? 'imported' : $m['output']);
            }
        }

        if (!empty($options['sql'])) {
            foreach ((array)$options['sql'] as $file) {
                $path = realpath($file);
                if (!$path || !str_starts_with($path, realpath($tree))) continue;
                $dbName = preg_replace('/[^a-z0-9_]/', '_', strtolower(pathinfo($path, PATHINFO_FILENAME)));
                $dbName = trim($dbName, '_') ?: 'imported_db';
                $out = Host::priv(['db-import', $dbName, $path], null, 900);
                $results['databases'][] = $dbName . ': ' . ($out['ok'] ? 'imported' : $out['output']);
            }
        }
        return ['ok' => true, 'message' => 'Import finished', 'results' => $results];
    }
}
