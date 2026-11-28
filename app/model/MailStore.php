<?php
if (!defined('DATA_DIR')) {
    define('DATA_DIR', dirname(__DIR__, 2) . '/data');
}

/**
 * MailStore abstracts the two webmail backends:
 *   - 'local': demo mode using data/mail/ + the mailboxes DB table
 *   - 'imap':  real IMAP/SMTP mode via MailClient and the config in config.php
 */
class MailStore {
    private $config;
    private $mailboxModel;

    public function __construct(array $config, Mailbox $mailboxModel) {
        $this->config = $config;
        $this->mailboxModel = $mailboxModel;
        if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0777, true);
        if (!is_dir(DATA_DIR . '/mail')) mkdir(DATA_DIR . '/mail', 0777, true);
    }

    public function mode() {
        return $this->config['mode'];
    }

    /* ---------------- Authentication ---------------- */

    public function auth($address, $password) {
        if ($this->config['mode'] === 'local') {
            $box = $this->mailboxModel->getByAddress($address);
            if ($box && $box['enabled'] && password_verify($password, $box['password_hash'])) {
                return true;
            }
            return false;
        }
        $parts = explode('@', $address, 2);
        if (count($parts) !== 2) return false;
        $mail = $this->newImap();
        try {
            $mail->imapConnect($this->config['imap_host'], $this->config['imap_port'], $this->config['imap_ssl']);
            $mail->imapLogin($address, $password);
            return true;
        } catch (Exception $e) {
            return false;
        } finally {
            if (isset($mail)) $mail->imapLogout();
        }
    }

    /* ---------------- Folder + message listing ---------------- */

    public function listFolders(array $session) {
        if ($this->config['mode'] === 'local') {
            $this->ensureMailboxDirs($session);
            return array_values(array_filter(['INBOX', 'Sent', 'Drafts', 'Trash'], function ($f) use ($session) {
                return is_dir($this->localDir($session, $f));
            }));
        }
        return $this->withImap($session, function ($mail) {
            $folders = $mail->imapListFolders();
            $idx = array_search('INBOX', $folders);
            if ($idx !== false) {
                unset($folders[$idx]);
                array_unshift($folders, 'INBOX');
            }
            return $folders;
        });
    }

    public function listMessages(array $session, $folder = 'INBOX') {
        if ($this->config['mode'] === 'local') {
            return $this->localList($session, $folder);
        }
        return $this->withImap($session, function ($mail) use ($folder) {
            $uids = $mail->imapUids($folder);
            $messages = [];
            foreach (array_reverse($uids) as $uid) {
                $meta = $mail->imapFetchHeaders($uid);
                $messages[] = $this->buildMessage($uid, $meta['headers'], $meta['flags']);
            }
            return $messages;
        });
    }

    public function getMessage(array $session, $folder, $uid) {
        if ($this->config['mode'] === 'local') {
            return $this->localGet($session, $folder, $uid);
        }
        return $this->withImap($session, function ($mail) use ($folder, $uid) {
            $meta = $mail->imapFetchHeaders($uid);
            $body = $mail->imapFetchBody($uid, 'TEXT');
            $msg = $this->buildMessage($uid, $meta['headers'], $meta['flags']);
            $msg['body'] = $this->decodeBody($body);
            return $msg;
        });
    }

    public function markSeen(array $session, $folder, $uid) {
        if ($this->config['mode'] === 'local') return true;
        return $this->withImap($session, function ($mail) use ($uid) {
            return $mail->imapStoreFlag($uid, 'seen', true);
        });
    }

    public function deleteMessage(array $session, $folder, $uid) {
        if ($this->config['mode'] === 'local') {
            $dir = $this->localDir($session, $folder);
            $file = $dir . '/' . $uid . '.json';
            if (is_file($file)) {
                unlink($file);
                return true;
            }
            return false;
        }
        return $this->withImap($session, function ($mail) use ($uid) {
            $mail->imapStoreFlag($uid, 'deleted', true);
            return $mail->imapExpunge();
        });
    }

    /* ---------------- Sending ---------------- */

    public function sendMail(array $session, $from, $toRaw, $ccRaw, $subject, $body) {
        $fromName = $session['name'] ?? '';
        $toList = array_filter(array_map('trim', explode(',', $toRaw)));
        if (empty($toList)) return ['success' => false, 'error' => 'Recipient required'];

        $raw = $this->buildRawMail($from, $fromName, $toList, $ccRaw, $subject, $body);

        if ($this->config['mode'] === 'local') {
            // Save a copy to Sent, then deliver to local recipients.
            $this->localDeliver($session, $from, $fromName, $toList, $subject, $body);
            $this->localAppendSent($session, $from, $fromName, $toList, $subject, $body);
            return ['success' => true, 'sent' => $toList];
        }

        $r = $this->withImap($session, function ($mail) use ($from, $toList, $raw, $subject) {
            $mail->smtpSend(
                $this->config['smtp_host'], $this->config['smtp_port'],
                $this->config['smtp_ssl'], $this->config['smtp_auth'],
                $session['address'], $session['password'],
                $from, $session['name'] ?? '',
                $toList, $raw
            );
            return ['success' => true, 'sent' => $toList];
        });
        if (!isset($r['error'])) {
            try {
                $this->withImap($session, function ($mail) use ($raw) {
                    $mail->imapAppend('Sent', $raw);
                });
            } catch (Exception $e) {
            }
        }
        return $r;
    }

    /* ---------------- Local mode internals ---------------- */

    private function localDir(array $session, $folder) {
        return DATA_DIR . '/mail/' . $session['domain'] . '/' . $session['local'] . '/' . $folder;
    }

    private function ensureMailboxDirs(array $session) {
        $base = DATA_DIR . '/mail/' . $session['domain'] . '/' . $session['local'];
        if (!is_dir($base)) mkdir($base, 0777, true);
        foreach (['INBOX', 'Sent', 'Drafts', 'Trash'] as $f) {
            $dir = $base . '/' . $f;
            if (!is_dir($dir)) mkdir($dir, 0777, true);
        }
        if (!is_file($base . '/.uid')) file_put_contents($base . '/.uid', '0');
    }

    private function localList(array $session, $folder) {
        $dir = $this->localDir($session, $folder);
        if (!is_dir($dir)) return [];
        $messages = [];
        foreach (glob($dir . '/*.json') as $file) {
            $data = json_decode(file_get_contents($file), true);
            if (!$data) continue;
            $messages[] = [
                'uid' => (int)$data['uid'],
                'from' => $data['from'],
                'subject' => $data['subject'],
                'date' => $data['date'],
                'seen' => !empty($data['seen'])
            ];
        }
        usort($messages, function ($a, $b) { return $b['uid'] - $a['uid']; });
        return $messages;
    }

    private function localGet(array $session, $folder, $uid) {
        $file = $this->localDir($session, $folder) . '/' . $uid . '.json';
        if (!is_file($file)) return false;
        $data = json_decode(file_get_contents($file), true);
        if (!$data) return false;
        $data['uid'] = (int)$data['uid'];
        if (empty($data['seen'])) {
            $data['seen'] = true;
            file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        }
        return $data;
    }

    private function localAdd(array $session, $folder, array $msg, $from, $fromName) {
        $dir = $this->localDir($session, $folder);
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        $uidFile = dirname($dir) . '/.uid';
        $uid = (is_file($uidFile) ? (int)file_get_contents($uidFile) : 0) + 1;
        file_put_contents($uidFile, $uid);
        $data = [
            'uid' => $uid,
            'from' => $fromName !== '' ? "$fromName <$from>" : $from,
            'to' => implode(', ', $msg['to']),
            'subject' => $msg['subject'],
            'date' => date('Y-m-d H:i:s'),
            'body' => $msg['body'],
            'seen' => $folder === 'Sent' ? true : false
        ];
        file_put_contents($dir . '/' . $uid . '.json', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    private function localAppendSent(array $session, $from, $fromName, $toList, $subject, $body) {
        $this->localAdd($session, 'Sent', ['to' => $toList, 'subject' => $subject, 'body' => $body], $from, $fromName);
    }

    private function localDeliver(array $session, $from, $fromName, $toList, $subject, $body) {
        foreach ($toList as $to) {
            $deliverTo = $to;
            $alias = $this->mailboxModel->findAlias($to);
            if ($alias) $deliverTo = $alias;
            $parts = explode('@', $deliverTo, 2);
            if (count($parts) !== 2) continue;
            $box = $this->mailboxModel->getByAddress($deliverTo);
            if (!$box) continue; // no local mailbox -> undeliverable in demo mode
            $this->localAdd(
                ['domain' => $box['domain'], 'local' => $box['local_part'], 'name' => $box['local_part']],
                'INBOX', ['to' => [$deliverTo], 'subject' => $subject, 'body' => $body], $from, $fromName
            );
        }
    }

    /* ---------------- Shared helpers ---------------- */

    private function newImap() {
        return new MailClient(!empty($this->config['tls_verify']));
    }

    private function withImap(array $session, callable $fn) {
        $mail = $this->newImap();
        try {
            $mail->imapConnect($this->config['imap_host'], $this->config['imap_port'], $this->config['imap_ssl']);
            $mail->imapLogin($session['address'], $session['password']);
            return $fn($mail);
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } finally {
            if (isset($mail)) $mail->imapLogout();
        }
    }

    private function buildMessage($uid, $rawHeaders, $flags) {
        return [
            'uid' => (int)$uid,
            'from' => $this->decodeHeaderValue($this->headerValue($rawHeaders, 'From')),
            'subject' => $this->decodeHeaderValue($this->headerValue($rawHeaders, 'Subject') ?: '(no subject)'),
            'date' => $this->normalizeDate($this->headerValue($rawHeaders, 'Date')),
            'seen' => in_array('Seen', $flags)
        ];
    }

    private function headerValue($headers, $name) {
        if (preg_match('/^' . preg_quote($name, '/') . ': (.*)$/mi', $headers, $m)) {
            return trim($m[1]);
        }
        return '';
    }

    private function decodeHeaderValue($value) {
        if ($value === '') return $value;
        $decoded = mb_decode_mimeheader($value);
        return $decoded !== false ? $decoded : $value;
    }

    private function decodeBody($body) {
        $body = trim($body);
        if (preg_match('/^=\?UTF-8\?B\?(.*?)\?=$/s', $body, $m)) {
            return base64_decode($m[1]);
        }
        if (preg_match('/Content-Transfer-Encoding:\s*base64/i', $body)) {
            $parts = preg_split('/\r?\n\r?\n/', $body, 2);
            if (isset($parts[1]) && strpos($parts[0], 'Content-Transfer-Encoding: base64') !== false) {
                return base64_decode(preg_replace('/\s+/', '', $parts[1]));
            }
        }
        return $body;
    }

    private function normalizeDate($raw) {
        $ts = strtotime($raw);
        return $ts ? date('Y-m-d H:i', $ts) : ($raw ?: date('Y-m-d H:i'));
    }

    private function encodeHeader($text) {
        if (preg_match('/^[\x20-\x7E]+$/', $text)) return $text;
        return '=?UTF-8?B?' . base64_encode($text) . '?=';
    }

    private function buildRawMail($from, $fromName, $toList, $ccRaw, $subject, $body) {
        $fromHeader = $fromName !== '' ? $this->encodeHeader($fromName) . " <$from>" : $from;
        $headers = [];
        $headers[] = 'From: ' . $fromHeader;
        $headers[] = 'To: ' . implode(', ', array_map([$this, 'bareAddress'], $toList));
        if ($ccRaw !== '') {
            $headers[] = 'Cc: ' . $ccRaw;
        }
        $headers[] = 'Subject: ' . $this->encodeHeader($subject);
        $headers[] = 'Date: ' . date('r');
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-Type: text/plain; charset=UTF-8';
        $headers[] = 'Content-Transfer-Encoding: 8bit';
        $headers[] = 'X-Panel-Webmail: 1';
        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    private function bareAddress($email) {
        if (preg_match('/[^<\s]@[^>\s]+/', $email, $m)) return $m[0];
        return $email;
    }
}