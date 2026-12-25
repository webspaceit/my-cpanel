<?php
/**
 * GitDeploy - stores Git deployment targets and runs git clone/pull for them.
 *
 * Deployments are saved in data/features/git_deployments.json.
 * On Linux, git runs as www-data through the privileged helper (git-deploy).
 * On the Windows dev host, git runs as the current user.
 */
class GitDeploy {
    private $store;
    private $name = 'git_deployments';

    public function __construct() {
        $this->store = new FeatureStore();
    }

    public function all() {
        $rows = $this->store->get($this->name, []);
        return is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
    }

    public function find($id) {
        $id = (string)$id;
        foreach ($this->all() as $r) {
            if (($r['id'] ?? '') === $id) return $r;
        }
        return null;
    }

    private function put(array $rows) {
        $this->store->put($this->name, array_values($rows));
    }

    /** Base folder for deploy paths on this host. */
    public function pathRoot() {
        if (Host::isLinux()) return '/var/www';
        $panel = str_replace('\\', '/', dirname(__DIR__, 2));
        return str_replace('\\', '/', dirname($panel));
    }

    private function panelDir() {
        $dir = realpath(dirname(__DIR__, 2)) ?: dirname(__DIR__, 2);
        return rtrim(str_replace('\\', '/', $dir), '/');
    }

    private function gitBin() {
        static $bin = false;
        if ($bin !== false) return $bin;
        if (!Host::isLinux()) {
            foreach (['C:/Program Files/Git/cmd/git.exe', 'C:/Program Files (x86)/Git/cmd/git.exe'] as $p) {
                if (is_file($p)) return $bin = $p;
            }
        }
        $probe = Host::run('git --version', 5);
        if ($probe['ok']) return $bin = 'git';
        return $bin = null;
    }

    public function gitAvailable() {
        return $this->gitBin() !== null;
    }

    private function normPath($p) {
        $p = trim((string)$p);
        if ($p === '') return '';
        if (!Host::isLinux()) $p = str_replace('\\', '/', $p);
        $p = preg_replace('#/+#', '/', $p);
        if (strlen($p) > 1) $p = rtrim($p, '/');
        return $p;
    }

    private function validPath($path, &$error) {
        if ($path === '') {
            $error = 'Enter the deploy path.';
            return false;
        }
        if (preg_match('/[\x00-\x1f]/', $path)) {
            $error = 'The deploy path is not valid.';
            return false;
        }
        $segments = explode('/', ltrim($path, '/'));
        if (in_array('..', $segments, true) || in_array('.', $segments, true)) {
            $error = 'The deploy path cannot contain . or ..';
            return false;
        }

        $panel = $this->panelDir();
        if (Host::isLinux()) {
            if (!str_starts_with($path, '/var/www/') || $path === '/var/www') {
                $error = 'The deploy path must be a folder under /var/www.';
                return false;
            }
            foreach (['/var/www/cpanel', '/var/www/git', '/var/www/webdisk', $panel] as $blocked) {
                $blocked = rtrim($blocked, '/');
                if ($path === $blocked || str_starts_with($path, $blocked . '/')) {
                    $error = 'The deploy path cannot be inside ' . $blocked . '.';
                    return false;
                }
            }
            return true;
        }

        $root = $this->pathRoot();
        $p = strtolower($path);
        $r = strtolower($root);
        $pn = strtolower($panel);
        if (!preg_match('#^[A-Za-z]:/#', $path) || !str_starts_with($p, $r . '/')) {
            $error = 'The deploy path must be a folder under ' . $root . '/';
            return false;
        }
        if ($p === $pn || str_starts_with($p, $pn . '/')) {
            $error = 'The deploy path cannot be inside the panel folder.';
            return false;
        }
        return true;
    }

    private function validRepo($repo) {
        if ($repo === '' || strlen($repo) > 500) return false;
        if ($repo[0] === '-' || preg_match('/[\x00-\x1f\s]/', $repo)) return false;
        if (preg_match('#^(https?|ssh|git)://[^\s]+$#i', $repo)) return true;
        if (preg_match('#^[A-Za-z0-9._-]+@[A-Za-z0-9.-]+:[A-Za-z0-9._/-]+$#', $repo)) return true;
        if (Host::isLinux()) {
            return str_starts_with($repo, '/var/www/') && !str_contains($repo, '..');
        }
        return (bool)preg_match('#^[A-Za-z]:/[^\s]+$#', $repo);
    }

    public function validate(array $in, $id = null) {
        $errors = [];

        $name = trim((string)($in['name'] ?? ''));
        if ($name === '') $errors[] = 'Enter a deployment name.';
        elseif (mb_strlen($name) > 80) $errors[] = 'The deployment name is too long (max 80 characters).';

        $repo = trim((string)($in['repo'] ?? ''));
        if (!Host::isLinux()) $repo = str_replace('\\', '/', $repo);
        if (!$this->validRepo($repo)) {
            $errors[] = 'Enter a valid repository URL (https://, ssh://, git@host:path or a local path).';
        }

        $branch = trim((string)($in['branch'] ?? ''));
        if ($branch === '') $branch = 'main';
        if (!preg_match('#^[A-Za-z0-9][A-Za-z0-9._/-]{0,99}$#', $branch)
            || str_contains($branch, '..')
            || str_contains($branch, '//')
            || str_ends_with($branch, '/')
            || str_ends_with($branch, '.lock')) {
            $errors[] = 'Enter a valid branch name (letters, numbers, dot, dash, underscore and slash).';
        }

        $path = $this->normPath($in['path'] ?? '');
        $pathErr = '';
        if (!$this->validPath($path, $pathErr)) $errors[] = $pathErr;

        if ($path !== '') {
            foreach ($this->all() as $r) {
                if ($id !== null && ($r['id'] ?? '') === $id) continue;
                if (rtrim((string)($r['path'] ?? ''), '/') === $path) {
                    $errors[] = 'Another deployment already uses this path.';
                    break;
                }
            }
        }

        return [
            'errors' => $errors,
            'data'   => [
                'name'   => $name,
                'repo'   => $repo,
                'branch' => $branch,
                'path'   => $path,
                'clean'  => !empty($in['clean']),
            ],
        ];
    }

    public function save(array $in) {
        $id = trim((string)($in['id'] ?? ''));
        $v = $this->validate($in, $id !== '' ? $id : null);
        if (!empty($v['errors'])) {
            return ['ok' => false, 'errors' => $v['errors']];
        }
        $rows = $this->all();
        if ($id !== '') {
            foreach ($rows as $i => $r) {
                if (($r['id'] ?? '') === $id) {
                    $rows[$i] = array_merge($r, $v['data'], ['updated_at' => date('c')]);
                    $this->put($rows);
                    return ['ok' => true, 'record' => $rows[$i], 'message' => 'Deployment saved'];
                }
            }
            return ['ok' => false, 'errors' => ['Deployment not found.']];
        }
        $record = array_merge([
            'id'          => bin2hex(random_bytes(6)),
            'created_at'  => date('c'),
            'updated_at'  => date('c'),
            'last_status' => 'never',
            'last_time'   => '',
            'last_commit' => '',
            'last_output' => '',
            'history'     => [],
        ], $v['data']);
        $rows[] = $record;
        $this->put($rows);
        return ['ok' => true, 'record' => $record, 'message' => 'Deployment added'];
    }

    public function delete($id) {
        $rows = $this->all();
        $keep = [];
        $found = false;
        foreach ($rows as $r) {
            if (($r['id'] ?? '') === $id) {
                $found = true;
                continue;
            }
            $keep[] = $r;
        }
        if (!$found) return false;
        $this->put($keep);
        return true;
    }

    public function deploy($id) {
        $rows = $this->all();
        $idx = null;
        foreach ($rows as $i => $r) {
            if (($r['id'] ?? '') === $id) {
                $idx = $i;
                break;
            }
        }
        if ($idx === null) {
            return ['ok' => false, 'error' => 'Deployment not found'];
        }

        $r = $rows[$idx];
        $start = microtime(true);
        $out = $this->runGit($r);
        $duration = round(microtime(true) - $start, 1);
        $ok = !empty($out['ok']);
        $output = (string)($out['output'] ?? '');

        $commit = '';
        if (preg_match('/^__COMMIT__[ \t]+(.+)$/m', $output, $m)) {
            $commit = trim($m[1]);
            $output = trim(str_replace($m[0], '', $output));
        }
        if (strlen($output) > 30000) {
            $output = '...' . substr($output, -30000);
        }

        $time = date('c');
        $rows[$idx]['last_status'] = $ok ? 'success' : 'failed';
        $rows[$idx]['last_time'] = $time;
        $rows[$idx]['last_commit'] = $commit;
        $rows[$idx]['last_output'] = $output;
        $hist = is_array($rows[$idx]['history'] ?? null) ? $rows[$idx]['history'] : [];
        array_unshift($hist, [
            'time'     => $time,
            'status'   => $rows[$idx]['last_status'],
            'commit'   => $commit,
            'duration' => $duration,
            'output'   => $output,
        ]);
        $rows[$idx]['history'] = array_slice($hist, 0, 10);
        $this->put($rows);

        return [
            'ok'       => $ok,
            'status'   => $rows[$idx]['last_status'],
            'commit'   => $commit,
            'output'   => $output,
            'duration' => $duration,
            'time'     => $time,
            'record'   => $rows[$idx],
            'error'    => $ok ? null : ($output !== '' ? $output : 'Deploy failed'),
        ];
    }

    private function runGit(array $r) {
        if (Host::isLinux() && Host::hasHelper()) {
            $res = Host::priv(
                ['git-deploy', (string)$r['repo'], (string)$r['branch'], (string)$r['path'], !empty($r['clean']) ? '1' : '0'],
                null,
                300
            );
            return ['ok' => !empty($res['ok']), 'output' => (string)($res['output'] ?? '')];
        }
        return $this->runGitLocal($r);
    }

    private function runGitLocal(array $r) {
        $git = $this->gitBin();
        if (!$git) {
            return ['ok' => false, 'output' => 'Git is not installed on this host.'];
        }
        $q = fn($s) => escapeshellarg((string)$s);
        $path = (string)$r['path'];
        $repo = (string)$r['repo'];
        $branch = (string)$r['branch'];
        $clean = !empty($r['clean']);
        $lines = [];

        $safe = '-c ' . $q('safe.directory=*');
        $run = function ($args, $timeout) use ($git, $q, $safe) {
            $cmd = $q($git) . ' ' . $safe . ' ' . $args . ' 2>&1';
            return Host::run($cmd, $timeout);
        };
        $collect = function ($res) use (&$lines) {
            $text = trim((string)($res['output'] ?? ''));
            if ($text !== '') $lines[] = $text;
            return !empty($res['ok']);
        };

        if (is_dir($path . '/.git')) {
            $remote = $run('-C ' . $q($path) . ' remote get-url origin', 15);
            $ok = $remote['ok']
                ? $collect($run('-C ' . $q($path) . ' remote set-url origin ' . $q($repo), 30))
                : $collect($run('-C ' . $q($path) . ' remote add origin ' . $q($repo), 30));
            if (!$ok) return ['ok' => false, 'output' => implode("\n", $lines)];

            $refspec = '+refs/heads/' . $branch . ':refs/remotes/origin/' . $branch;
            if (!$collect($run('-C ' . $q($path) . ' fetch --prune origin ' . $q($refspec), 180))) {
                return ['ok' => false, 'output' => implode("\n", $lines)];
            }
            if (!$collect($run('-C ' . $q($path) . ' checkout -f -B ' . $q($branch) . ' ' . $q('origin/' . $branch), 60))) {
                return ['ok' => false, 'output' => implode("\n", $lines)];
            }
            if ($clean && !$collect($run('-C ' . $q($path) . ' clean -fd', 60))) {
                return ['ok' => false, 'output' => implode("\n", $lines)];
            }
        } else {
            if (file_exists($path)) {
                if (!is_dir($path) || count(scandir($path)) > 2) {
                    return ['ok' => false, 'output' => 'The deploy path exists and is not empty. Use an empty folder or an existing Git clone.'];
                }
            } else {
                $parent = dirname($path);
                if (!is_dir($parent)) @mkdir($parent, 0775, true);
                if (!is_dir($parent)) {
                    return ['ok' => false, 'output' => 'Cannot create the parent folder: ' . $parent];
                }
            }
            if (!$collect($run('clone --branch ' . $q($branch) . ' --single-branch ' . $q($repo) . ' ' . $q($path), 240))) {
                return ['ok' => false, 'output' => implode("\n", $lines)];
            }
        }

        $head = $run('-C ' . $q($path) . ' log -1 --format=%h%x09%s', 15);
        if (!empty($head['ok'])) $lines[] = '__COMMIT__ ' . trim((string)$head['output']);
        $lines[] = 'Deployed branch ' . $branch . ' to ' . $path;
        return ['ok' => true, 'output' => trim(implode("\n", $lines))];
    }
}
