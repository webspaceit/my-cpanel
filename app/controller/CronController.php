<?php
class CronController extends Controller {
    private $cron;

    public function __construct() {
        parent::__construct();
        CronJob::ensureTables();
        $this->cron = new CronJob();
    }

    public function index() {
        $jobs = $this->cron->all();
        foreach ($jobs as &$j) {
            $j['expr'] = $j['minute'] . ' ' . $j['hour'] . ' ' . $j['day'] . ' ' . $j['month'] . ' ' . $j['weekday'];
        }
        unset($j);
        $this->render('cron/index', [
            'pageTitle' => 'Cron Jobs',
            'activeNav' => 'cron',
            'jobs' => $jobs
        ]);
    }

    private function input() {
        $data = json_decode(file_get_contents('php://input'), true);
        return $data ?: $_POST;
    }

    private function clean($d) {
        $minute = $d['minute'] ?? '*';
        $hour = $d['hour'] ?? '*';
        $day = $d['day'] ?? '*';
        $month = $d['month'] ?? '*';
        $weekday = $d['weekday'] ?? '*';
        if (!CronJob::validate($minute, $hour, $day, $month, $weekday)) {
            throw new RuntimeException('Invalid cron schedule expression');
        }
        return [
            'name' => trim($d['name'] ?? ''),
            'command' => trim($d['command'] ?? ''),
            'minute' => $minute,
            'hour' => $hour,
            'day' => $day,
            'month' => $month,
            'weekday' => $weekday,
            'enabled' => !empty($d['enabled']),
        ];
    }

    public function apiCreate() {
        header('Content-Type: application/json');
        try {
            $d = $this->clean($this->input());
            if ($d['name'] === '' || $d['command'] === '') {
                throw new RuntimeException('Name and command are required');
            }
            $id = $this->cron->create($d);
            echo json_encode(['success' => true, 'id' => $id]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiUpdate($params = []) {
        header('Content-Type: application/json');
        try {
            $d = $this->clean($this->input());
            $rows = $this->cron->update((int)$params['id'], $d);
            echo json_encode(['success' => true, 'updated' => $rows]);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function apiDelete($params = []) {
        header('Content-Type: application/json');
        $rows = $this->cron->delete((int)$params['id']);
        echo json_encode(['success' => true, 'deleted' => $rows]);
    }

    public function apiRun($params = []) {
        header('Content-Type: application/json');
        $job = $this->cron->get((int)$params['id']);
        if (!$job) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Job not found']);
            return;
        }
        $cmd = $job['scheduled_command'] ?? $job['command'];
        $out = [];
        $rv = 0;
        exec($cmd . ' 2>&1', $out, $rv);
        $status = $rv === 0 ? 'OK' : 'ERROR';
        $this->cron->recordRun($job['id'], $status, implode("\n", $out));
        echo json_encode(['success' => true, 'status' => $status, 'output' => implode("\n", $out)]);
    }

    public function exportCrontab() {
        $jobs = $this->cron->all();
        $lines = [];  // muted for now, exported as a plain list with full command
        $lines[] = '# Web Control Panel crojob entries. Copy this into crontab -e';
        foreach ($jobs as $j) {
            if (!$j['enabled']) $lines[] = '# disabled:';
            $lines[] = $j['minute'] . ' ' . $j['hour'] . ' ' . $j['day'] . ' ' . $j['month'] . ' ' . $j['weekday'] . ' ' . $j['command'];
        }
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="crontab.txt"');
        echo implode("\n", $lines) . "\n";
    }
}