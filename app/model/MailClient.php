<?php
/**
 * Minimal IMAP + SMTP client implemented over raw sockets.
 * Supports login, folder listing, message fetch, seen/delete flags,
 * expunge, append and SMTP sending (with STARTTLS / SMTPS).
 */
class MailClient {
    private $conn;
    private $seq = 1;
    private $context;

    public function __construct($verifyTls = true) {
        if (!$verifyTls) {
            $this->context = stream_context_create(['ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ]]);
        }
    }

    private function context() {
        return $this->context ?: stream_context_create();
    }

    /* ---------------- IMAP ---------------- */

    public function imapConnect($host, $port, $ssl = true, $timeout = 15) {
        $scheme = $ssl === true ? 'ssl' : 'tcp';
        $target = "$scheme://$host:$port";
        if ($ssl === 'starttls') {
            $target = "tcp://$host:$port";
        }
        $conn = @stream_socket_client($target, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $this->context());
        if (!$conn) {
            throw new RuntimeException("IMAP connection failed: $errstr");
        }
        stream_set_timeout($conn, $timeout);
        $this->conn = $conn;
        $greeting = $this->readLine();
        if (stripos($greeting, '* OK') !== 0 && stripos($greeting, '* PREAUTH') !== 0) {
            $this->disconnect();
            throw new RuntimeException("IMAP greeting rejected: $greeting");
        }
        if ($ssl === 'starttls') {
            $this->sendCommand('a' . ($this->seq++), 'STARTTLS');
            list($status) = $this->readTagged();
            if (stripos($status, 'OK') === false) {
                $this->disconnect();
                throw new RuntimeException("IMAP STARTTLS not supported");
            }
            $crypto = stream_socket_enable_crypto($conn, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if (!$crypto) {
                $this->disconnect();
                throw new RuntimeException('IMAP TLS negotiation failed');
            }
        }
        return true;
    }

    public function imapLogin($user, $pass) {
        $tag = 'a' . $this->seq++;
        $this->sendCommand($tag, 'LOGIN ' . $this->quote($user) . ' ' . $this->quote($pass));
        list($status) = $this->readTagged();
        if (stripos($status, 'OK') === false) {
            $this->disconnect();
            throw new RuntimeException('IMAP login failed');
        }
    }

    public function imapListFolders() {
        $tag = 'a' . $this->seq++;
        $this->sendCommand($tag, 'LIST "" "*"');
        list($status, $lines) = $this->readTagged();
        if (stripos($status, 'OK') === false) {
            throw new RuntimeException('IMAP LIST failed');
        }
        $folders = [];
        foreach ($lines as $line) {
            if (preg_match('/^\* LIST \([^)]*\) \S+ "?(.*?)"?\s*$/', trim($line), $m)) {
                $folders[] = $m[1];
            }
        }
        return $folders;
    }

    public function imapSelect($folder) {
        $tag = 'a' . $this->seq++;
        $this->sendCommand($tag, 'SELECT ' . $this->quote($folder));
        list($status, $lines) = $this->readTagged();
        if (stripos($status, 'OK') === false) {
            throw new RuntimeException("IMAP SELECT failed: $folder");
        }
        $count = 0;
        foreach ($lines as $line) {
            if (preg_match('/\* (\d+) EXISTS/', $line, $m)) {
                $count = (int)$m[1];
            }
        }
        return $count;
    }

    public function imapUids($folder) {
        $this->imapSelect($folder);
        $tag = 'a' . $this->seq++;
        $this->sendCommand($tag, 'UID SEARCH ALL');
        list($status, $lines) = $this->readTagged();
        $uids = [];
        foreach ($lines as $line) {
            if (preg_match('/^\* SEARCH (.*)$/', trim($line), $m)) {
                foreach (preg_split('/\s+/', trim($m[1])) as $u) {
                    if ($u !== '') $uids[] = (int)$u;
                }
            }
        }
        return $uids;
    }

    public function imapFetchHeaders($uid) {
        $tag = 'a' . $this->seq++;
        $this->sendCommand($tag, "UID FETCH $uid (FLAGS BODY.PEEK[HEADER.FIELDS (FROM TO SUBJECT DATE)])");
        list($status, $parts) = $this->readTagged();
        if (stripos($status, 'OK') === false) {
            throw new RuntimeException('IMAP FETCH failed');
        }
        return $this->parseFetch($parts);
    }

    public function imapFetchBody($uid, $part = 'TEXT') {
        $tag = 'a' . $this->seq++;
        $this->sendCommand($tag, "UID FETCH $uid (BODY.PEEK[$part])");
        list($status, $parts) = $this->readTagged();
        if (stripos($status, 'OK') === false) {
            throw new RuntimeException('IMAP FETCH body failed');
        }
        $body = '';
        foreach ($parts as $p) {
            if (isset($p['text'])) $body .= $p['text'];
        }
        return $body;
    }

    public function imapStoreFlag($uid, $flag, $add = true) {
        $op = $add ? '+FLAGS' : '-FLAGS';
        $tag = 'a' . $this->seq++;
        $this->sendCommand($tag, "UID STORE $uid $op (" . $this->flag($flag) . ')');
        list($status) = $this->readTagged();
        return stripos($status, 'OK') !== false;
    }

    public function imapExpunge() {
        $tag = 'a' . $this->seq++;
        $this->sendCommand($tag, 'EXPUNGE');
        list($status) = $this->readTagged();
        return stripos($status, 'OK') !== false;
    }

    public function imapAppend($folder, $rawMessage) {
        $tag = 'a' . $this->seq++;
        $len = strlen($rawMessage);
        $this->sendCommand($tag, "APPEND " . $this->quote($folder) . " (\\Seen) {$len}");
        $this->write($rawMessage . "\r\n");
        list($status) = $this->readTagged();
        return stripos($status, 'OK') !== false;
    }

    public function imapLogout() {
        if (!$this->conn) return;
        $tag = 'a' . $this->seq++;
        try {
            $this->sendCommand($tag, 'LOGOUT');
            $this->readTagged();
        } catch (Exception $e) {
        }
        $this->disconnect();
    }

    private function parseFetch($parts) {
        $flags = [];
        $headers = '';
        $uid = 0;
        foreach ($parts as $p) {
            if (isset($p['flags'])) $flags = $p['flags'];
            if ($p['kind'] === 'header') $headers .= $p['text'];
            if (isset($p['uid'])) $uid = $p['uid'];
        }
        return ['uid' => $uid, 'flags' => $flags, 'headers' => $headers];
    }

    private function flag($flag) {
        $map = ['seen' => '\Seen', 'deleted' => '\Deleted'];
        return $map[$flag] ?? ('\\' . ucfirst($flag));
    }

    private function quote($s) {
        return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $s) . '"';
    }

    private function sendCommand($tag, $cmd) {
        $this->write("$tag $cmd\r\n");
    }

    private function write($data) {
        if (!is_resource($this->conn)) throw new RuntimeException('MailClient not connected');
        fwrite($this->conn, $data);
    }

    private function readLine() {
        $line = fgets($this->conn, 8192);
        if ($line === false) throw new RuntimeException('MailClient connection closed unexpectedly');
        return rtrim($line, "\r\n");
    }

    /* Read until the tagged completion line. Handles IMAP literals. */
    private function readTagged() {
        $lines = [];
        $tagHolder = null;
        do {
            $line = $this->readLine();
            $pieces = [];
            while (preg_match('/\{(?P<len>\d+)\}$/', $line, $m)) {
                $literal = $this->readBytes((int)$m['len']);
                $pieces[] = ['kind' => 'literal', 'text' => $literal];
                $this->readBytes(2); // CRLF
                $line = $this->readLine();
                if ($line === '') $line = $this->readLine();
            }
            $first = explode(' ', $line, 2);
            if ($first[0][0] === 'a' && ctype_digit(substr($first[0], 1))) {
                $tagHolder = $line;
                break;
            }
            if (preg_match('/^\* (\d+) FETCH \((.*)\)$/i', $line, $fm)) {
                $list = $fm[2];
                $fetch = ['flags' => [], 'kind' => 'none', 'text' => '', 'uid' => 0];
                if (preg_match_all('/\\\\([A-Za-z]+)/', $list, $fl)) {
                    $fetch['flags'] = $fl[1];
                }
                if (preg_match('/UID (\d+)/', $list, $um)) {
                    $fetch['uid'] = (int)$um[1];
                }
                foreach ($pieces as $p) {
                    if ($fetch['kind'] === 'none') {
                        if (stripos($list, 'HEADER') !== false) {
                            $fetch['kind'] = 'header';
                        } elseif (stripos($list, 'TEXT') !== false) {
                            $fetch['kind'] = 'text';
                        }
                    }
                    $fetch['text'] .= $p['text'];
                }
                $lines[] = $fetch;
            } elseif (strncmp($line, '* ', 2) === 0) {
                $lines[] = $line;
            }
        } while ($tagHolder === null);
        return [$tagHolder, $lines];
    }

    private function readBytes($n) {
        $data = '';
        $remaining = $n;
        while ($remaining > 0) {
            $chunk = fread($this->conn, $remaining);
            if ($chunk === false || $chunk === '') {
                throw new RuntimeException('MailClient read failed');
            }
            $data .= $chunk;
            $remaining -= strlen($chunk);
        }
        return $data;
    }

    private function disconnect() {
        if (is_resource($this->conn)) {
            fclose($this->conn);
        }
        $this->conn = null;
    }

    /* ---------------- SMTP ---------------- */

    public function smtpSend($host, $port, $ssl, $auth, $user, $pass, $from, $fromName, $toList, $rawMessage) {
        $scheme = $ssl === true ? 'ssl' : 'tcp';
        $target = "$scheme://$host:$port";
        if ($ssl === 'starttls') $target = "tcp://$host:$port";

        $conn = @stream_socket_client($target, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $this->context());
        if (!$conn) {
            throw new RuntimeException("SMTP connection failed: $errstr");
        }
        stream_set_timeout($conn, 15);
        $this->conn = $conn;
        $this->seq = 1;

        $code = $this->smtpRead();
        if ($code !== 220) {
            $this->smtpQuit();
            throw new RuntimeException('SMTP greeting failed');
        }

        $this->smtpCmd('EHLO ' . ($_SERVER['SERVER_ADDR'] ?? 'localhost'));
        $code = $this->smtpRead(true);
        if ($code !== 250) {
            $this->smtpQuit();
            throw new RuntimeException('EHLO failed');
        }

        if ($ssl === 'starttls') {
            $this->smtpCmd('STARTTLS');
            $code = $this->smtpRead();
            if ($code !== 220) {
                $this->smtpQuit();
                throw new RuntimeException('STARTTLS failed');
            }
            if (!stream_socket_enable_crypto($conn, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                $this->smtpQuit();
                throw new RuntimeException('SMTP TLS negotiation failed');
            }
            $this->smtpCmd('EHLO ' . ($_SERVER['SERVER_ADDR'] ?? 'localhost'));
            $this->smtpRead(true);
        }

        if ($auth) {
            $this->smtpCmd('AUTH PLAIN ' . base64_encode("\0" . $user . "\0" . $pass));
            $code = $this->smtpRead();
            if ($code !== 235) {
                $this->smtpQuit();
                throw new RuntimeException('SMTP authentication failed');
            }
        }

        $this->smtpCmd('MAIL FROM: <' . $from . '>');
        if ($this->smtpRead() !== 250) {
            $this->smtpQuit();
            throw new RuntimeException('MAIL FROM rejected');
        }
        foreach ($toList as $to) {
            $this->smtpCmd('RCPT TO: <' . $to . '>');
            $this->smtpRead();
        }
        $this->smtpCmd('DATA');
        if ($this->smtpRead() !== 354) {
            $this->smtpQuit();
            throw new RuntimeException('DATA not accepted');
        }
        $this->write($rawMessage);
        $this->write("\r\n.\r\n");
        $code = $this->smtpRead();
        $this->smtpQuit();
        if ($code !== 250) {
            throw new RuntimeException("Server rejected the message ($code)");
        }
        return true;
    }

    private function smtpCmd($cmd) {
        $this->write($cmd . "\r\n");
    }

    private function smtpRead($multi = false) {
        $code = 0;
        while (true) {
            $line = $this->readLine();
            if (preg_match('/^(\d{3})([ -])(.*)$/', $line, $m)) {
                $code = (int)$m[1];
                if ($m[2] === ' ') {
                    /* final line of the response block */
                    if (!$multi || $code !== 0) return $code;
                }
            }
        }
    }

    private function smtpQuit() {
        try {
            $this->smtpCmd('QUIT');
            $this->smtpRead();
        } catch (Exception $e) {
        }
        $this->disconnect();
    }
}