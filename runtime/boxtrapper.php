<?php
/**
 * BoxTrapper cron worker.
 *
 *   * * * * * root php /var/www/cpanel/runtime/boxtrapper.php
 *
 * Scans the Maildir/new folder of protected mailboxes. Unknown senders get a
 * verification challenge and their message is quarantined. Replies containing
 * the token verify the sender and release the quarantined mail.
 *
 * This script runs as root so it can read Dovecot's vmail-owned Maildir files.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

define('DATA_DIR', dirname(__DIR__) . '/data');
require_once dirname(__DIR__) . '/app/helpers.php';
require_once dirname(__DIR__) . '/app/env.php';
require_once dirname(__DIR__) . '/app/model/FeatureStore.php';
env_load(dirname(__DIR__));

$store = new FeatureStore();
$cfg = $store->get('boxtrapper', ['enabled' => false, 'mailboxes' => [], 'whitelist' => [], 'blacklist' => []]);
if (empty($cfg['enabled']) || empty($cfg['mailboxes'])) {
    echo '[' . date('c') . '] BoxTrapper disabled or no protected mailboxes' . PHP_EOL;
    exit(0);
}

$whitelist = array_map('strtolower', (array)($cfg['whitelist'] ?? []));
$blacklist = array_map('strtolower', (array)($cfg['blacklist'] ?? []));
$sendmail = is_executable('/usr/sbin/sendmail') ? '/usr/sbin/sendmail' : (is_executable('/usr/bin/sendmail') ? '/usr/bin/sendmail' : '');
$sent = 0;
$delivered = 0;
$blocked = 0;

function bt_log(string $message): void
{
    echo '[' . date('c') . '] ' . $message . PHP_EOL;
}

function bt_address(string $header): string
{
    if (preg_match('/<([^>]+)>/', $header, $m)) {
        return strtolower(trim($m[1]));
    }
    return strtolower(trim(preg_split('/\s+/', $header)[0] ?? ''));
}

function bt_matches(string $sender, array $patterns): bool
{
    $sender = strtolower($sender);
    $domain = substr(strrchr($sender, '@') ?: '', 1);
    foreach ($patterns as $p) {
        $p = strtolower(trim($p));
        if ($p === '') continue;
        if ($p === '*' || $p === $sender) return true;
        if (str_starts_with($p, '*@') && $domain === substr($p, 2)) return true;
        if (str_starts_with($p, '@') && $domain === substr($p, 1)) return true;
        if (str_ends_with($p, '*') && str_starts_with($sender, rtrim($p, '*'))) return true;
    }
    return false;
}

function bt_read_headers(string $file): array
{
    $fh = @fopen($file, 'rb');
    if (!$fh) return ['from' => '', 'subject' => ''];
    $from = '';
    $subject = '';
    $current = '';
    $lines = 0;
    while (($line = fgets($fh)) !== false && $lines++ < 200) {
        if ($line === "\n" || $line === "\r\n") break;
        if (preg_match('/^\s+/', $line) && $current !== '') {
            ${$current} .= ' ' . trim($line);
            continue;
        }
        if (preg_match('/^From:\s*(.*)$/i', $line, $m)) { $from = $m[1]; $current = 'from'; }
        elseif (preg_match('/^Subject:\s*(.*)$/i', $line, $m)) { $subject = $m[1]; $current = 'subject'; }
        else { $current = ''; }
    }
    fclose($fh);
    return ['from' => bt_address($from), 'subject' => trim($subject)];
}

function bt_unique(string $dir, string $name): string
{
    $base = preg_replace('/:2,.*$/', '', $name);
    $dest = $dir . '/' . $base;
    if (!file_exists($dest)) return $dest;
    return $dir . '/' . $base . '.' . bin2hex(random_bytes(3));
}

function bt_move(string $file, string $dir): bool
{
    if (!is_dir($dir)) @mkdir($dir, 0770, true);
    $dest = bt_unique($dir, basename($file));
    if (@rename($file, $dest)) return true;
    if (@copy($file, $dest)) { @unlink($file); return true; }
    return false;
}

function bt_deliver(string $file, string $maildir): bool
{
    $dest = bt_unique($maildir . '/cur', basename($file)) . ':2,S';
    if (@rename($file, $dest)) return true;
    if (@copy($file, $dest)) { @unlink($file); return true; }
    return false;
}

function bt_send_challenge(string $sendmail, string $mailbox, string $sender, string $token): bool
{
    if ($sendmail === '' || !filter_var($sender, FILTER_VALIDATE_EMAIL)) return false;
    $subject = '[BoxTrapper] verify ' . $token;
    $body = "Hello,\n\n"
        . "This is an automated verification message for {$mailbox}.\n\n"
        . "To confirm that you are a real sender, reply to this message and keep\n"
        . "the subject line unchanged. Your original message will then be delivered.\n\n"
        . "If you did not send a message to this address, ignore this email.\n";
    $headers = [
        'From: ' . $mailbox,
        'Reply-To: ' . $mailbox,
        'To: ' . $sender,
        'Subject: ' . $subject,
        'Date: ' . date('r'),
        'Message-ID: <' . $token . '@' . (gethostname() ?: 'localhost') . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Auto-Submitted: auto-replied',
    ];
    $message = implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n", "\r\n", $body);
    $proc = @proc_open($sendmail . ' -t -oi', [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes);
    if (!is_resource($proc)) return false;
    fwrite($pipes[0], $message);
    fclose($pipes[0]);
    stream_get_contents($pipes[1]);
    stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return proc_close($proc) === 0;
}

foreach ((array)$cfg['mailboxes'] as $mailbox) {
    $mailbox = strtolower(trim($mailbox));
    if (!preg_match('/^([a-z0-9._+-]+)@([a-z0-9.-]+\.[a-z]{2,})$/', $mailbox, $m)) continue;
    [, $local, $domain] = $m;
    $maildir = "/var/mail/vhosts/{$domain}/{$local}/Maildir";
    $newDir = $maildir . '/new';
    if (!is_dir($newDir)) continue;

    $stateDir = $maildir . '/.BoxTrapper';
    if (!is_dir($stateDir)) @mkdir($stateDir, 0770, true);
    $stateFile = $stateDir . '/state.json';
    $lock = @fopen($stateDir . '/state.lock', 'c');
    if ($lock) flock($lock, LOCK_EX);
    $state = is_file($stateFile) ? (json_decode((string)file_get_contents($stateFile), true) ?: []) : [];
    $state += ['verified' => [], 'pending' => []];
    $now = time();

    foreach ($state['pending'] as $token => $entry) {
        if (($now - (int)($entry['time'] ?? 0)) > 7 * 86400) unset($state['pending'][$token]);
    }

    $files = glob($newDir . '/*') ?: [];
    foreach ($files as $file) {
        if (!is_file($file)) continue;
        $h = bt_read_headers($file);
        $sender = $h['from'];
        $subject = $h['subject'];
        if ($sender === '') { bt_deliver($file, $maildir); continue; }

        /* Verification reply: sender matches a pending challenge. */
        if (preg_match('/verify\s+([a-f0-9]{16,64})/i', $subject, $tm)) {
            $token = strtolower($tm[1]);
            if (isset($state['pending'][$token]) && strcasecmp($state['pending'][$token]['sender'], $sender) === 0) {
                $state['verified'][$sender] = $now;
                foreach ((array)($state['pending'][$token]['files'] ?? []) as $q) {
                    if (is_file($q) && bt_deliver($q, $maildir)) $delivered++;
                }
                unset($state['pending'][$token]);
                bt_deliver($file, $maildir);
                bt_log("verified {$sender} for {$mailbox}");
                continue;
            }
        }

        /* Never trap the mailbox's own mail or our challenge replies. */
        if ($sender === $mailbox || str_starts_with($subject, '[BoxTrapper]')) {
            bt_deliver($file, $maildir);
            continue;
        }
        if (bt_matches($sender, $blacklist)) {
            if (bt_move($file, $stateDir . '/blocked')) $blocked++;
            continue;
        }
        if (bt_matches($sender, $whitelist) || isset($state['verified'][$sender])) {
            if (bt_deliver($file, $maildir)) $delivered++;
            continue;
        }

        /* Already challenged recently: quarantine silently. */
        $existing = null;
        foreach ($state['pending'] as $token => $entry) {
            if (strcasecmp($entry['sender'] ?? '', $sender) === 0 && ($now - (int)($entry['time'] ?? 0)) < 86400) {
                $existing = $token;
                break;
            }
        }
        if ($existing !== null) {
            if (bt_move($file, $stateDir . '/quarantine')) {
                $state['pending'][$existing]['files'][] = bt_unique($stateDir . '/quarantine', basename($file));
            }
            continue;
        }

        $token = bin2hex(random_bytes(16));
        $dest = bt_unique($stateDir . '/quarantine', basename($file));
        if (!is_dir($stateDir . '/quarantine')) @mkdir($stateDir . '/quarantine', 0770, true);
        if (!@rename($file, $dest)) {
            if (!@copy($file, $dest)) { bt_deliver($file, $maildir); continue; }
            @unlink($file);
        }
        if (bt_send_challenge($sendmail, $mailbox, $sender, $token)) {
            $state['pending'][$token] = ['sender' => $sender, 'time' => $now, 'files' => [$dest]];
            $sent++;
            bt_log("challenged {$sender} for {$mailbox}");
        } else {
            /* No sendmail: do not lose mail. Deliver and log. */
            bt_deliver($dest, $maildir);
            bt_log("sendmail unavailable, delivered {$sender} for {$mailbox}");
        }
    }

    ksort($state['verified']);
    @file_put_contents($stateFile, json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
    @chmod($stateFile, 0660);
    if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
}

bt_log("done: {$sent} challenges, {$delivered} delivered, {$blocked} blocked");
exit(0);
