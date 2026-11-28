<?php
/**
 * Application configuration.
 *
 * 'webmail' -> 'mode':
 *   'local'   Demo mode: mailboxes are validated against the local DB and mail
 *             is stored in data/mail/. Works with no mail server installed.
 *   'imap'    Real mode: connects to an IMAP server for reading and SMTP for
 *             sending. Set the server details below.
 *
 * 'database' -> MySQL administration credentials used by the Database Manager.
 *   Defaults match a stock WAMP install (root with empty password).
 */
return [
    'webmail' => [
        'mode' => getenv('WEBMAIL_MODE') ?: 'local',
        // Verify TLS certificates for IMAP/SMTP. Set WEBMAIL_TLS_VERIFY=0 only
        // for a local mail server using a self-signed certificate.
        'tls_verify' => getenv('WEBMAIL_TLS_VERIFY') !== '0',

        'imap_host' => 'localhost',
        'imap_port' => 993,
        'imap_ssl'  => true,          // true = ssl:// :993, 'starttls' = plain + STARTTLS (:143)

        'smtp_host'  => 'localhost',
        'smtp_port'  => 587,
        'smtp_ssl'   => 'starttls',   // false | 'starttls' | true (ssl://)
        'smtp_auth'  => true,
    ],

    'database' => [
        // MySQL administration credentials used by the Database Manager.
        // WAMP defaults (root, empty password). On Linux set DB_ADMIN_* in .env.
        'admin_user' => getenv('DB_ADMIN_USER') ?: 'root',
        'admin_pass' => getenv('DB_ADMIN_PASS') ?: '',
        'admin_host' => getenv('DB_ADMIN_HOST') ?: 'localhost',
        'dump_bin' => getenv('DB_DUMP_BIN') ?: '',   // optional: absolute path to mysqldump
    ],

    'phpmyadmin' => [
        'url' => getenv('PHPMYADMIN_URL') ?: '/phpmyadmin5.2.3',   // path on the same server, or a full URL
    ],

    // Force log file paths (leave null to auto-detect per server)
    'logs' => [
        'apache' => null,
        'php'    => null,
        'access' => null,
        'mysql'  => null,
        'system' => null,
    ],

    // Where backups are written (relative to the app data dir by default)
    'backups' => [
        'dir' => getenv('BACKUPS_DIR') ?: null,   // null = <app>/data/backups
    ],
];