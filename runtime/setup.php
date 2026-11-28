<?php
/**
 * CLI bootstrap used by deploy/ubuntu/install.sh.
 * Creates the core tables, sets the panel administrator password and removes demo rows.
 *
 * Usage (from the panel directory):
 *   PANEL_ADMIN_USER=admin PANEL_ADMIN_PASS='...' php runtime/setup.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/app/helpers.php';
require_once dirname(__DIR__) . '/app/env.php';
require_once dirname(__DIR__) . '/app/model/Database.php';
require_once dirname(__DIR__) . '/app/model/PanelUser.php';
require_once dirname(__DIR__) . '/app/model/Domain.php';

env_load(dirname(__DIR__));
$_SERVER['SCRIPT_NAME'] = '/';

PanelUser::ensureTables();
Domain::ensureTables();

$pdo = Database::getInstance()->getConnection();
$user = getenv('PANEL_ADMIN_USER') ?: 'admin';
$pass = getenv('PANEL_ADMIN_PASS') ?: bin2hex(random_bytes(9));
$name = getenv('PANEL_ADMIN_NAME') ?: 'Administrator';

$stmt = $pdo->prepare('SELECT id FROM panel_users WHERE username = ?');
$stmt->execute([$user]);
$id = $stmt->fetchColumn();

if ($id) {
    $pdo->prepare('UPDATE panel_users SET password_hash = ?, role = ? WHERE id = ?')
        ->execute([password_hash($pass, PASSWORD_DEFAULT), 'admin', $id]);
} else {
    $pdo->prepare('INSERT INTO panel_users (username, password_hash, full_name, role) VALUES (?, ?, ?, ?)')
        ->execute([$user, password_hash($pass, PASSWORD_DEFAULT), $name, 'admin']);
}

if (getenv('PANEL_DEMO') === '0') {
    $pdo->exec("DELETE FROM domains WHERE name IN ('cpanel.local','example.com')");
}

echo "PANEL_ADMIN_USER={$user}\n";
echo "PANEL_ADMIN_PASS={$pass}\n";
