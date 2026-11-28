<?php
// CLI runner: php runtime/cron.php
// Execute due cron jobs. Add to the server crontab every minute.

error_reporting(E_ALL);
ini_set('display_errors', '1');

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

define('DATA_DIR', dirname(__DIR__) . '/data');
require_once dirname(__DIR__) . '/app/helpers.php';
require_once dirname(__DIR__) . '/app/env.php';
env_load(dirname(__DIR__));
require_once dirname(__DIR__) . '/app/model/Database.php';
require_once dirname(__DIR__) . '/app/model/CronJob.php';
$GLOBALS['panelConfig'] = require dirname(__DIR__) . '/app/config/config.php';

CronJob::ensureTables();
$cron = new CronJob();
$due = $cron->due();

if (!$due) {
    echo '[' . date('Y-m-d H:i:s') . '] No due jobs' . PHP_EOL;
    exit(0);
}

foreach ($due as $job) {
    $out = [];
    $rv = 0;
    exec($job['command'] . ' 2>&1', $out, $rv);
    $status = $rv === 0 ? 'OK' : 'ERROR';
    $cron->recordRun($job['id'], $status, implode("\n", $out));
    echo '[' . date('Y-m-d H:i:s') . '] ' . $job['name'] . ' -> ' . $status . PHP_EOL;
}

exit(0);