<?php
class CronJob {
    private $pdo;

    public function __construct($db = null) {
        $db = $db ?: Database::getInstance();
        $this->pdo = $db->getConnection();
    }

    public static function ensureTables() {
        $pdo = Database::getInstance()->getConnection();
        $pdo->exec("CREATE TABLE IF NOT EXISTS cron_jobs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(191) NOT NULL,
            command TEXT NOT NULL,
            minute VARCHAR(64) NOT NULL DEFAULT '*',
            hour VARCHAR(64) NOT NULL DEFAULT '*',
            day VARCHAR(64) NOT NULL DEFAULT '*',
            month VARCHAR(64) NOT NULL DEFAULT '*',
            weekday VARCHAR(64) NOT NULL DEFAULT '*',
            enabled TINYINT(1) NOT NULL DEFAULT 1,
            last_run_at DATETIME NULL,
            last_status VARCHAR(50) NULL,
            next_run_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function all() {
        return $this->pdo->query("SELECT * FROM cron_jobs ORDER BY name")->fetchAll();
    }

    public function get($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM cron_jobs WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: false;
    }

    public function create($data) {
        $stmt = $this->pdo->prepare("INSERT INTO cron_jobs (name, command, minute, hour, day, month, weekday, enabled) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$data['name'], $data['command'], $data['minute'], $data['hour'], $data['day'], $data['month'], $data['weekday'], (int)!empty($data['enabled'])]);
        $id = $this->pdo->lastInsertId();
        $this->setNext($id);
        return $id;
    }

    public function update($id, $data) {
        $stmt = $this->pdo->prepare("UPDATE cron_jobs SET name=?, command=?, minute=?, hour=?, day=?, month=?, weekday=?, enabled=? WHERE id=?");
        $stmt->execute([$data['name'], $data['command'], $data['minute'], $data['hour'], $data['day'], $data['month'], $data['weekday'], (int)!empty($data['enabled']), $id]);
        $this->setNext($id);
        return $stmt->rowCount();
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM cron_jobs WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount();
    }

    public function setNext($id) {
        $job = $this->get($id);
        if (!$job) return;
        $next = $this->nextRun($job);
        $stmt = $this->pdo->prepare("UPDATE cron_jobs SET next_run_at = ? WHERE id = ?");
        $stmt->execute([$next ? date('Y-m-d H:i:s', $next) : null, $id]);
    }

    public function due() {
        return $this->pdo->query("SELECT * FROM cron_jobs WHERE enabled = 1 AND next_run_at IS NOT NULL AND next_run_at <= NOW() ORDER BY next_run_at")->fetchAll();
    }

    public function recordRun($id, $status, $output = '') {
        $now = date('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare("UPDATE cron_jobs SET last_run_at = ?, last_status = ? WHERE id = ?");
        $stmt->execute([$now, $status, $id]);
        $this->setNext($id);
        if ($output) file_put_contents(DATA_DIR . '/cron.log', '[' . $now . '] job#' . $id . ' ' . $status . " -> " . trim($output) . "\n", FILE_APPEND);
    }

    public function nextRun($job) {
        try {
            return self::compute($job['minute'], $job['hour'], $job['day'], $job['month'], $job['weekday'], time());
        } catch (Exception $e) {
            return null;
        }
    }

    public static function validate($minute, $hour, $day, $month, $weekday) {
        foreach (['minute' => [0,59], 'hour' => [0,23], 'day' => [1,31], 'month' => [1,12], 'weekday' => [0,6]] as $field => $range) {
            $expr = $$field ?? null;
            if ($expr === null) return false;
            foreach (explode(',', $expr) as $part) {
                $p = trim($part);
                if ($p === '*' || $p === '') continue;
                if (preg_match('#^\*/(\d+)$#', $p, $m)) {
                    if ((int)$m[1] < 1) return false;
                    continue;
                }
                if (preg_match('/^(\d+)(-(\d+))?(\/(\d+))?$/', $p, $m)) {
                    $min = (int)$m[1];
                    $max = isset($m[3]) ? (int)$m[3] : $min;
                    $step = isset($m[5]) ? (int)$m[5] : 1;
                    if ($min < $range[0] || $max > $range[1] || $min > $max || $step < 1) return false;
                } else {
                    return false;
                }
            }
        }
        return true;
    }

    public static function compute($minute, $hour, $day, $month, $weekday, $from) {
        $from = (int)$from;
        $cur = $from - ($from % 60) + 60;
        $limit = $from + 3 * 365 * 86400;
        while ($cur < $limit) {
            $cD = (int)date('j', $cur);
            $cM = (int)date('n', $cur);
            $cW = (int)date('w', $cur);
            $cH = (int)date('G', $cur);
            $cMin = (int)date('i', $cur);
            $monOk = self::matchPart($cM, $month);
            $hourOk = self::matchPart($cH, $hour);
            $minOk = self::matchPart($cMin, $minute);
            $domOk = self::matchPart($cD, $day);
            $dowOk = self::matchPart($cW, $weekday);
            if ($monOk && $hourOk && $minOk && $domOk && $dowOk) {
                return $cur;
            }
            $cur += 60;
        }
        throw new RuntimeException('Unable to compute next run');
    }

    private static function matchPart($val, $expr) {
        foreach (explode(',', $expr) as $part) {
            $p = trim($part);
            if ($p === '*') return true;
            if (preg_match('#^\*/(\d+)$#', $p, $m)) {
                $step = (int)$m[1];
                if ($step >= 1 && ($val % $step) === 0) return true;
                continue;
            }
            if (preg_match('/^(\d+)(-(\d+))?(?:\/(\d+))?$/', $p, $m)) {
                $min = (int)$m[1];
                $max = isset($m[3]) ? (int)$m[3] : $min;
                $step = isset($m[4]) ? (int)$m[4] : 1;
                if ($val >= $min && $val <= $max && (($val - $min) % $step) === 0) return true;
            }
        }
        return false;
    }
}