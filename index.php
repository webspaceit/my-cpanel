<?php
// Main application bootstrap
session_start();

require_once __DIR__ . '/app/helpers.php';

// Optional .env file for Linux/VPS deployments (DB creds, paths, etc.)
require_once __DIR__ . '/app/env.php';
env_load(__DIR__);

require_once __DIR__ . '/app/Router.php';
require_once __DIR__ . '/app/model/Database.php';
require_once __DIR__ . '/app/model/PanelUser.php';
require_once __DIR__ . '/app/model/FileManager.php';
require_once __DIR__ . '/app/model/Mailbox.php';
require_once __DIR__ . '/app/model/MailClient.php';
require_once __DIR__ . '/app/model/MailStore.php';
require_once __DIR__ . '/app/model/Domain.php';
require_once __DIR__ . '/app/model/DbAdmin.php';
require_once __DIR__ . '/app/model/DnsZone.php';
require_once __DIR__ . '/app/model/SslCert.php';
require_once __DIR__ . '/app/model/CronJob.php';
require_once __DIR__ . '/app/model/FtpAccount.php';
require_once __DIR__ . '/app/model/BackupAdmin.php';
require_once __DIR__ . '/app/model/Host.php';
require_once __DIR__ . '/app/model/SystemInfo.php';
require_once __DIR__ . '/app/model/FeatureStore.php';
require_once __DIR__ . '/app/model/Task.php';
require_once __DIR__ . '/app/model/Hosting.php';
require_once __DIR__ . '/app/model/HostingPlan.php';
require_once __DIR__ . '/app/model/MailSystem.php';
require_once __DIR__ . '/app/model/Security.php';
require_once __DIR__ . '/app/model/Network.php';
require_once __DIR__ . '/app/model/WireGuard.php';
require_once __DIR__ . '/app/model/ImportManager.php';
require_once __DIR__ . '/app/model/GitDeploy.php';
require_once __DIR__ . '/app/controller/BaseController.php';
require_once __DIR__ . '/app/controller/AuthController.php';
require_once __DIR__ . '/app/controller/SystemController.php';
require_once __DIR__ . '/app/controller/PanelUserController.php';
require_once __DIR__ . '/app/controller/FileController.php';
require_once __DIR__ . '/app/controller/MailController.php';
require_once __DIR__ . '/app/controller/WebmailController.php';
require_once __DIR__ . '/app/controller/DomainController.php';
require_once __DIR__ . '/app/controller/DatabaseController.php';
require_once __DIR__ . '/app/controller/DnsController.php';
require_once __DIR__ . '/app/controller/SslController.php';
require_once __DIR__ . '/app/controller/CronController.php';
require_once __DIR__ . '/app/controller/BackupController.php';
require_once __DIR__ . '/app/controller/LogController.php';
require_once __DIR__ . '/app/controller/TaskController.php';
require_once __DIR__ . '/app/controller/FtpController.php';
require_once __DIR__ . '/app/controller/ServerController.php';
require_once __DIR__ . '/app/controller/SecurityController.php';
require_once __DIR__ . '/app/controller/EmailToolsController.php';
require_once __DIR__ . '/app/controller/AppsController.php';
require_once __DIR__ . '/app/controller/McpController.php';
require_once __DIR__ . '/app/controller/PlanController.php';
require_once __DIR__ . '/app/controller/ResellerController.php';
require_once __DIR__ . '/app/controller/NetworkController.php';
require_once __DIR__ . '/app/controller/WireGuardController.php';
require_once __DIR__ . '/app/controller/GitDeployController.php';

if (!defined('DATA_DIR')) {
    define('DATA_DIR', __DIR__ . '/data');
}
if (!defined('PANEL_ASSET_VER')) {
    define('PANEL_ASSET_VER', '20261226c');
}
if (!defined('PANEL_VERSION')) {
    define('PANEL_VERSION', '1.0.0');
}
$GLOBALS['panelConfig'] = require __DIR__ . '/app/config/config.php';

/* Never serve panel pages from stale browser cache */
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');

/* ---- WebDAV (Web Disk) and MCP bypass the browser session ---- */
$earlyPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$earlyBase = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
if ($earlyBase && $earlyBase !== '/' && strpos($earlyPath, $earlyBase) === 0) {
    $earlyPath = substr($earlyPath, strlen($earlyBase));
}
$earlyPath = '/' . trim($earlyPath, '/');
if ($earlyPath === '/mcp') {
    (new McpController())->handle();
    exit;
}
if ($earlyPath === '/webdav' || str_starts_with($earlyPath, '/webdav/')) {
    (new WebdavController())->handle();
    exit;
}

$router = new Router();

// Auth
$router->addRoute('GET', '/login', 'AuthController', 'login');
$router->addRoute('POST', '/login', 'AuthController', 'login');
$router->addRoute('GET', '/logout', 'AuthController', 'logout');
$router->addRoute('POST', '/api/account/password', 'AuthController', 'changePassword');

// Pages
$router->addRoute('GET', '/', 'SystemController', 'dashboard');
$router->addRoute('GET', '/features', 'SystemController', 'dashboard');
$router->addRoute('GET', '/dashboard', 'SystemController', 'dashboard');
$router->addRoute('GET', '/files', 'FileController', 'list');
$router->addRoute('GET', '/files/view', 'FileController', 'viewFile');
$router->addRoute('GET', '/status', 'SystemController', 'status');
$router->addRoute('GET', '/api/statistics', 'SystemController', 'apiStatistics');
$router->addRoute('GET', '/config/api-keys',       'SystemController', 'apiKeys');
$router->addRoute('GET', '/config/mcp',            'SystemController', 'mcp');
$router->addRoute('POST', '/api/config/mcp/tokens','SystemController', 'apiMcpTokenCreate');
$router->addRoute('DELETE', '/api/config/mcp/tokens/{id}', 'SystemController', 'apiMcpTokenDelete');
$router->addRoute('POST', '/api/config/php-extension', 'SystemController', 'apiPhpExtension');
$router->addRoute('POST', '/api/config/api-keys',  'SystemController', 'apiKeySave');
$router->addRoute('DELETE', '/api/config/api-keys/{id}', 'SystemController', 'apiKeyDelete');
$router->addRoute('GET', '/config/multiphp',       'SystemController', 'multiPhp');
$router->addRoute('POST', '/api/config/multiphp',  'SystemController', 'apiMultiPhpSave');
$router->addRoute('GET', '/config/php-editor',     'SystemController', 'phpEditor');
$router->addRoute('POST', '/api/config/php-editor','SystemController', 'apiPhpEditorSave');
$router->addRoute('GET', '/config/pear',           'SystemController', 'pearPackages');
$router->addRoute('GET', '/config/extensions',     'SystemController', 'phpExtensions');
$router->addRoute('GET', '/config/panel',          'SystemController', 'panelConfig');
$router->addRoute('POST', '/api/config/panel',     'SystemController', 'apiPanelConfigSave');
$router->addRoute('GET', '/domains', 'DomainController', 'index');
$router->addRoute('GET', '/domains/parked', 'DomainController', 'parked');
$router->addRoute('GET', '/domains/aliases', 'DomainController', 'aliases');
$router->addRoute('GET', '/domains/addon', 'DomainController', 'addon');
$router->addRoute('GET', '/domains/subdomains', 'DomainController', 'subdomains');
$router->addRoute('GET', '/domains/redirects', 'DomainController', 'redirects');
$router->addRoute('GET', '/domains/park', 'DomainController', 'park');
$router->addRoute('GET', '/domains/forwarding', 'DomainController', 'forwarding');
$router->addRoute('GET', '/domains/change-ip', 'DomainController', 'changeIp');
$router->addRoute('GET', '/network/ips', 'NetworkController', 'ips');
$router->addRoute('GET', '/network/add-ip', 'NetworkController', 'addIp');
$router->addRoute('GET', '/network/resolver', 'NetworkController', 'resolver');
$router->addRoute('GET', '/network/ip-migration', 'NetworkController', 'ipMigration');
$router->addRoute('GET', '/network/ip-usage', 'NetworkController', 'ipUsage');
$router->addRoute('GET', '/network/reserved-ips', 'NetworkController', 'reservedIps');
$router->addRoute('POST',   '/api/network/ips',              'NetworkController', 'apiAddIp');
$router->addRoute('POST',   '/api/network/ips/{id}/toggle',  'NetworkController', 'apiToggleIp');
$router->addRoute('POST',   '/api/network/ips/{id}',         'NetworkController', 'apiUpdateIp');
$router->addRoute('DELETE', '/api/network/ips/{id}',         'NetworkController', 'apiDeleteIp');
$router->addRoute('POST',   '/api/network/rebuild-pool',     'NetworkController', 'apiRebuildPool');
$router->addRoute('POST',   '/api/network/resolver',         'NetworkController', 'apiResolver');
$router->addRoute('POST',   '/api/network/ip-migration',     'NetworkController', 'apiIpMigration');
$router->addRoute('GET',    '/network/wireguard',                  'WireGuardController', 'index');
$router->addRoute('POST',   '/api/network/wireguard/peers',        'WireGuardController', 'apiAdd');
$router->addRoute('DELETE', '/api/network/wireguard/peers/{name}', 'WireGuardController', 'apiDelete');
$router->addRoute('POST',   '/api/network/wireguard/config',       'WireGuardController', 'apiConfig');
$router->addRoute('POST',   '/api/network/wireguard/toggle',       'WireGuardController', 'apiToggle');
$router->addRoute('GET', '/dns', 'DnsController', 'index');
$router->addRoute('GET', '/dns/zone', 'DnsController', 'zone');
$router->addRoute('GET', '/ssl', 'SslController', 'index');
$router->addRoute('GET', '/cron', 'CronController', 'index');
$router->addRoute('GET', '/backups', 'BackupController', 'index');
$router->addRoute('GET', '/backups/restore', 'BackupController', 'restore');
$router->addRoute('GET', '/backups/jobs', 'BackupController', 'jobs');
$router->addRoute('GET', '/backups/jobs/add', 'BackupController', 'jobAdd');
$router->addRoute('GET', '/backups/servers', 'BackupController', 'servers');
$router->addRoute('GET', '/backups/servers/add', 'BackupController', 'serverAdd');
$router->addRoute('GET', '/backups/settings', 'BackupController', 'settings');
$router->addRoute('GET', '/backups/enduser-settings', 'BackupController', 'enduserSettings');
$router->addRoute('GET', '/logs', 'LogController', 'index');
$router->addRoute('GET', '/tasks', 'TaskController', 'index');
$router->addRoute('GET', '/api/tasks', 'TaskController', 'apiList');
$router->addRoute('POST', '/api/tasks/clear', 'TaskController', 'apiClear');
$router->addRoute('DELETE', '/api/tasks/{id}', 'TaskController', 'apiDelete');
$router->addRoute('GET', '/api/tasks/{id}/log', 'TaskController', 'apiLog');
$router->addRoute('GET', '/ftp', 'FtpController', 'index');
$router->addRoute('GET', '/databases', 'DatabaseController', 'index');
$router->addRoute('GET', '/databases/advanced', 'DatabaseController', 'advanced');
$router->addRoute('GET', '/databases/settings', 'DatabaseController', 'settings');
$router->addRoute('GET', '/databases/root-password', 'DatabaseController', 'rootPassword');
$router->addRoute('GET', '/databases/user-password', 'DatabaseController', 'userPassword');
$router->addRoute('GET', '/databases/manage', 'DatabaseController', 'manage');
$router->addRoute('GET', '/databases/users', 'DatabaseController', 'users');
$router->addRoute('GET', '/databases/access-hosts', 'DatabaseController', 'accessHosts');
$router->addRoute('GET', '/databases/processes', 'DatabaseController', 'processes');
$router->addRoute('GET', '/databases/repair', 'DatabaseController', 'repair');
$router->addRoute('GET', '/databases/map', 'DatabaseController', 'map');
$router->addRoute('GET', '/databases/phpmyadmin', 'DatabaseController', 'phpMyAdmin');
$router->addRoute('GET', '/databases/phpmyadmin/signin', 'DatabaseController', 'phpMyAdminSignin');
$router->addRoute('GET', '/mail/accounts', 'MailController', 'accounts');
$router->addRoute('GET', '/mail/queue', 'MailController', 'emailQueue');
$router->addRoute('GET', '/mail/settings', 'MailController', 'mailSettings');
$router->addRoute('GET', '/mail/filter-domains', 'MailController', 'filterDomains');
$router->addRoute('GET', '/mail/filter-countries', 'MailController', 'filterCountries');
$router->addRoute('GET', '/mail/greylisting', 'MailController', 'greylisting');
$router->addRoute('GET', '/mail/deliverability', 'MailController', 'deliverability');
$router->addRoute('GET', '/mail/troubleshooter', 'MailController', 'troubleshooter');
$router->addRoute('GET', '/mail/spamd', 'MailController', 'spamdStartup');
$router->addRoute('GET', '/mail/stats', 'MailController', 'emailStats');
$router->addRoute('GET', '/mail/queue-manager', 'MailController', 'queueManager');
$router->addRoute('GET', '/mail/disk-usage', 'MailController', 'emailDiskUsage');
$router->addRoute('GET', '/mail/routing', 'MailController', 'routingConfig');
$router->addRoute('GET', '/mail/rbls', 'MailController', 'manageRbls');
$router->addRoute('GET', '/mail/split-delivery', 'MailController', 'splitDelivery');
$router->addRoute('GET', '/mail/delivery-report', 'MailController', 'deliveryReport');
$router->addRoute('GET', '/mail/relayers', 'MailController', 'viewRelayers');
$router->addRoute('GET', '/mail/sent-summary', 'MailController', 'viewSentSummary');
$router->addRoute('GET', '/mail/remote-smtp', 'MailController', 'remoteSmtp');
$router->addRoute('GET', '/mail/dovecot', 'MailController', 'dovecotSettings');
$router->addRoute('GET', '/mail/permissions', 'MailController', 'mailboxPermissions');

// Email accounts
$router->addRoute('POST',   '/api/mailboxes',                     'MailController', 'apiCreate');
$router->addRoute('DELETE', '/api/mailboxes/{id}',                'MailController', 'apiDelete');
$router->addRoute('POST',   '/api/mailboxes/password',            'MailController', 'apiChangePassword');
$router->addRoute('POST',   '/api/mailboxes/quota',               'MailController', 'apiSetQuota');
$router->addRoute('POST',   '/api/mailboxes/enable',              'MailController', 'apiSetEnabled');
$router->addRoute('GET',    '/api/mail/disk-usage',               'MailController', 'apiDiskUsage');
$router->addRoute('POST', '/api/mail/settings', 'MailController', 'apiMailSettingsSave');
$router->addRoute('POST', '/api/mail/filter-domains', 'MailController', 'apiDomainFilterAdd');
$router->addRoute('DELETE', '/api/mail/filter-domains', 'MailController', 'apiDomainFilterDelete');
$router->addRoute('POST', '/api/mail/filter-countries', 'MailController', 'apiCountryFilterSave');
$router->addRoute('POST', '/api/mail/greylisting', 'MailController', 'apiGreylistingSave');
$router->addRoute('POST', '/api/mail/spamd', 'MailController', 'apiSpamdSave');
$router->addRoute('POST', '/api/mail/queue-manager', 'MailController', 'apiQueueManagerAction');
$router->addRoute('POST', '/api/mail/rbls', 'MailController', 'apiRblAdd');
$router->addRoute('DELETE', '/api/mail/rbls', 'MailController', 'apiRblDelete');
$router->addRoute('POST', '/api/mail/remote-smtp', 'MailController', 'apiRemoteSmtpSave');
$router->addRoute('POST', '/api/mail/dovecot', 'MailController', 'apiDovecotSave');
$router->addRoute('POST', '/api/mail/mailbox-permissions', 'MailController', 'apiMailboxPermsRun');

// Aliases / Forwarders
$router->addRoute('POST',   '/api/aliases',                       'MailController', 'apiAliasCreate');
$router->addRoute('DELETE', '/api/aliases/{id}',                  'MailController', 'apiAliasDelete');

// Autoresponders
$router->addRoute('POST',   '/api/autoresponders',                'MailController', 'apiAutoresponderSave');
$router->addRoute('DELETE', '/api/autoresponders/{id}',           'MailController', 'apiAutoresponderDelete');

// Email filters
$router->addRoute('POST',   '/api/mail-filters',                  'MailController', 'apiFilterCreate');
$router->addRoute('DELETE', '/api/mail-filters/{id}',             'MailController', 'apiFilterDelete');

// Mailing lists
$router->addRoute('POST',   '/api/mailing-lists',                 'MailController', 'apiMailingListCreate');
$router->addRoute('PUT',    '/api/mailing-lists/{id}',            'MailController', 'apiMailingListUpdate');
$router->addRoute('DELETE', '/api/mailing-lists/{id}',            'MailController', 'apiMailingListDelete');

// MX entries
$router->addRoute('POST',   '/api/mx-entries',                    'MailController', 'apiMxCreate');
$router->addRoute('DELETE', '/api/mx-entries/{id}',               'MailController', 'apiMxDelete');

// Default address
$router->addRoute('POST',   '/api/default-address',               'MailController', 'apiDefaultAddressSave');
$router->addRoute('DELETE', '/api/default-address/{id}',          'MailController', 'apiDefaultAddressDelete');

// Domains
$router->addRoute('POST',   '/api/domains',         'DomainController', 'apiCreate');
$router->addRoute('PUT',    '/api/domains/{id}',    'DomainController', 'apiUpdate');
$router->addRoute('DELETE', '/api/domains/{id}',    'DomainController', 'apiDelete');
$router->addRoute('POST',   '/api/domains/{id}/provision', 'DomainController', 'apiProvision');
$router->addRoute('POST',   '/api/domains/{id}/primary',   'DomainController', 'apiSetPrimary');
$router->addRoute('POST',   '/api/redirects',       'DomainController', 'apiRedirectCreate');
$router->addRoute('DELETE', '/api/redirects/{id}',  'DomainController', 'apiRedirectDelete');
$router->addRoute('GET',    '/api/network-tool',    'DomainController', 'apiNetworkTool');

// DNS
$router->addRoute('POST', '/api/dns/records', 'DnsController', 'apiCreateRecord');
$router->addRoute('PUT', '/api/dns/records/{id}', 'DnsController', 'apiUpdateRecord');
$router->addRoute('DELETE', '/api/dns/records/{id}', 'DnsController', 'apiDeleteRecord');
$router->addRoute('POST', '/api/dns/sync', 'DnsController', 'apiSync');
$router->addRoute('GET', '/dns/zonefile', 'DnsController', 'zoneFile');
$router->addRoute('GET', '/dns/dnssec', 'DnsController', 'dnssec');
$router->addRoute('POST', '/api/dns/dnssec', 'DnsController', 'apiDnssec');

// SSL
$router->addRoute('POST', '/api/ssl', 'SslController', 'apiGenerate');
$router->addRoute('POST', '/api/ssl/install', 'SslController', 'apiInstall');
$router->addRoute('POST', '/api/ssl/delete', 'SslController', 'apiDelete');
$router->addRoute('POST', '/api/ssl/deploy', 'SslController', 'apiDeployCert');
$router->addRoute('POST', '/api/ssl/autossl', 'SslController', 'apiAutoSsl');
$router->addRoute('POST', '/api/ssl/disable', 'SslController', 'apiDisableSsl');
$router->addRoute('POST', '/api/ssl/keys', 'SslController', 'apiKeyGenerate');
$router->addRoute('DELETE', '/api/ssl/keys/{id}', 'SslController', 'apiKeyDelete');
$router->addRoute('POST', '/api/ssl/csrs', 'SslController', 'apiCsrGenerate');
$router->addRoute('DELETE', '/api/ssl/csrs/{id}', 'SslController', 'apiCsrDelete');
$router->addRoute('GET', '/ssl/pem', 'SslController', 'downloadPem');
$router->addRoute('GET', '/ssl/key', 'SslController', 'downloadKey');
$router->addRoute('GET', '/ssl/csr', 'SslController', 'downloadCsr');

// Cron
$router->addRoute('POST', '/api/cron', 'CronController', 'apiCreate');
$router->addRoute('PUT', '/api/cron/{id}', 'CronController', 'apiUpdate');
$router->addRoute('DELETE', '/api/cron/{id}', 'CronController', 'apiDelete');
$router->addRoute('POST', '/api/cron/{id}/run', 'CronController', 'apiRun');
$router->addRoute('GET', '/cron/export', 'CronController', 'exportCrontab');

// Backups
$router->addRoute('POST', '/api/backups', 'BackupController', 'apiCreate');
$router->addRoute('POST', '/api/backups/delete', 'BackupController', 'apiDelete');
$router->addRoute('GET', '/backups/download', 'BackupController', 'download');
$router->addRoute('POST', '/api/backups/restore', 'BackupController', 'apiRestore');
$router->addRoute('POST', '/api/backups/restore-dbs', 'BackupController', 'apiRestoreDbs');
$router->addRoute('POST', '/api/backups/restore-mail', 'BackupController', 'apiRestoreMail');
$router->addRoute('POST', '/api/backups/jobs', 'BackupController', 'apiJobSave');
$router->addRoute('POST', '/api/backups/jobs/delete', 'BackupController', 'apiJobDelete');
$router->addRoute('POST', '/api/backups/jobs/toggle', 'BackupController', 'apiJobToggle');
$router->addRoute('POST', '/api/backups/jobs/run', 'BackupController', 'apiJobRun');
$router->addRoute('POST', '/api/backups/servers', 'BackupController', 'apiServerSave');
$router->addRoute('POST', '/api/backups/servers/delete', 'BackupController', 'apiServerDelete');
$router->addRoute('POST', '/api/backups/settings', 'BackupController', 'apiSettingsSave');
$router->addRoute('POST', '/api/backups/enduser-settings', 'BackupController', 'apiEnduserSave');

// Logs
$router->addRoute('GET', '/logs/view', 'LogController', 'view');

// FTP
$router->addRoute('POST', '/api/ftp', 'FtpController', 'apiCreate');
$router->addRoute('PUT', '/api/ftp/{id}', 'FtpController', 'apiUpdate');
$router->addRoute('DELETE', '/api/ftp/{id}', 'FtpController', 'apiDelete');
$router->addRoute('POST', '/api/ftp/{id}/connect', 'FtpController', 'apiConnect');
$router->addRoute('POST', '/api/ftp/disconnect', 'FtpController', 'apiDisconnect');

// MySQL databases
$router->addRoute('POST', '/api/databases',       'DatabaseController', 'apiCreateDb');
$router->addRoute('POST', '/api/database/drop',   'DatabaseController', 'apiDropDb');
$router->addRoute('POST', '/api/database/drop-bulk', 'DatabaseController', 'apiDropDbs');
$router->addRoute('POST', '/api/database/repair', 'DatabaseController', 'apiRepairDb');
$router->addRoute('GET', '/api/dbusers', 'DatabaseController', 'apiListUsers');
$router->addRoute('POST', '/api/dbusers', 'DatabaseController', 'apiCreateUser');
$router->addRoute('POST', '/api/dbusers/drop', 'DatabaseController', 'apiDropUser');
$router->addRoute('POST', '/api/dbusers/password', 'DatabaseController', 'apiChangeUserPassword');
$router->addRoute('POST', '/api/grant', 'DatabaseController', 'apiGrant');
$router->addRoute('POST', '/api/revoke', 'DatabaseController', 'apiRevoke');
$router->addRoute('GET',  '/api/remote-hosts', 'DatabaseController', 'apiListRemote');
$router->addRoute('POST', '/api/remote-hosts', 'DatabaseController', 'apiAddRemote');
$router->addRoute('POST', '/api/remote-hosts/remove', 'DatabaseController', 'apiRemoveRemote');
$router->addRoute('POST', '/api/database/settings', 'DatabaseController', 'apiSaveSettings');
$router->addRoute('POST', '/api/database/root-password', 'DatabaseController', 'apiRootPassword');
$router->addRoute('POST', '/api/database/db-password', 'DatabaseController', 'apiDbPassword');
$router->addRoute('POST', '/api/database/rename', 'DatabaseController', 'apiRenameDb');
$router->addRoute('POST', '/api/database/user-update', 'DatabaseController', 'apiUpdateUser');
$router->addRoute('POST', '/api/database/access-hosts', 'DatabaseController', 'apiSaveAccessHosts');
$router->addRoute('POST', '/api/database/map', 'DatabaseController', 'apiSaveMap');

// Panel users (logins)
$router->addRoute('GET', '/panel-users', 'PanelUserController', 'index');
$router->addRoute('GET', '/panel-users/add', 'PanelUserController', 'add');
$router->addRoute('GET', '/panel-users/{id}/edit', 'PanelUserController', 'edit');
$router->addRoute('GET', '/panel-users/demo', 'PanelUserController', 'demoUsers');
$router->addRoute('GET', '/panel-users/suspended', 'PanelUserController', 'suspendedUsers');
$router->addRoute('GET', '/panel-users/suspended-email', 'PanelUserController', 'suspendedEmailUsers');
$router->addRoute('GET', '/panel-users/suspension', 'PanelUserController', 'suspension');
$router->addRoute('GET', '/panel-users/email-all', 'PanelUserController', 'emailAllPage');
$router->addRoute('GET', '/panel-users/modify-multiple', 'PanelUserController', 'modifyMultiple');
$router->addRoute('GET', '/panel-users/shell-access', 'PanelUserController', 'shellAccess');
$router->addRoute('GET', '/panel-users/skeleton', 'PanelUserController', 'skeleton');
$router->addRoute('GET', '/panel-users/resource-usage', 'PanelUserController', 'resourceUsage');
$router->addRoute('GET', '/panel-users/web-template', 'PanelUserController', 'webTemplate');
$router->addRoute('GET', '/panel-users/quota-modification', 'PanelUserController', 'quotaModification');
$router->addRoute('GET', '/panel-users/bandwidth-usage', 'PanelUserController', 'bandwidthUsage');
$router->addRoute('GET', '/panel-users/resource-limits', 'PanelUserController', 'resourceLimits');
$router->addRoute('GET', '/panel-users/convert-domain', 'PanelUserController', 'convertDomain');
$router->addRoute('GET', '/panel-users/rearrange', 'PanelUserController', 'rearrange');
$router->addRoute('GET', '/panel-users/reset-bandwidth', 'PanelUserController', 'resetBandwidthPage');

// Plans (hosting plans / packages)
$router->addRoute('GET', '/plans', 'PlanController', 'index');
$router->addRoute('GET', '/plans/add', 'PlanController', 'add');
$router->addRoute('GET', '/plans/{id}/edit', 'PlanController', 'edit');
$router->addRoute('GET', '/plans/feature-sets', 'PlanController', 'featureSets');
$router->addRoute('GET', '/plans/feature-sets/add', 'PlanController', 'featureSetAdd');
$router->addRoute('GET', '/plans/feature-sets/disable', 'PlanController', 'featureSetDisable');
$router->addRoute('GET', '/api/plans', 'PlanController', 'apiList');
$router->addRoute('POST', '/api/plans', 'PlanController', 'apiCreate');
$router->addRoute('PUT', '/api/plans/{id}', 'PlanController', 'apiUpdate');
$router->addRoute('DELETE', '/api/plans/{id}', 'PlanController', 'apiDelete');
$router->addRoute('GET', '/api/plans/feature-sets', 'PlanController', 'apiFeatureSetList');
$router->addRoute('GET', '/api/plans/features', 'PlanController', 'apiFeaturesList');
$router->addRoute('GET', '/api/plans/disabled-features', 'PlanController', 'apiDisabledFeaturesGet');
$router->addRoute('POST', '/api/plans/disabled-features', 'PlanController', 'apiDisabledFeaturesSave');
$router->addRoute('GET', '/api/plans/{id}', 'PlanController', 'apiShow');
$router->addRoute('POST', '/api/plans/feature-sets', 'PlanController', 'apiFeatureSetCreate');
$router->addRoute('PUT', '/api/plans/feature-sets/{id}', 'PlanController', 'apiFeatureSetUpdate');
$router->addRoute('DELETE', '/api/plans/feature-sets/{id}', 'PlanController', 'apiFeatureSetDelete');

// Resellers
$router->addRoute('GET', '/resellers', 'ResellerController', 'index');
$router->addRoute('GET', '/resellers/{section}', 'ResellerController', 'section');
$router->addRoute('GET', '/api/resellers/privileges', 'ResellerController', 'apiPrivilegeList');
$router->addRoute('POST', '/api/resellers/global-privileges', 'ResellerController', 'apiGlobalPrivilegesSave');
$router->addRoute('POST', '/api/resellers/privileges', 'ResellerController', 'apiPrivilegeCreate');
$router->addRoute('DELETE', '/api/resellers/privileges/{id}', 'ResellerController', 'apiPrivilegeDelete');
$router->addRoute('POST', '/api/resellers/{id}/meta', 'ResellerController', 'apiResellerMetaSave');
$router->addRoute('POST', '/api/resellers/change-ownership', 'ResellerController', 'apiChangeOwnership');
$router->addRoute('POST', '/api/resellers/email-all', 'ResellerController', 'apiEmailAll');
$router->addRoute('POST', '/api/resellers/ips', 'ResellerController', 'apiIpAdd');
$router->addRoute('DELETE', '/api/resellers/ips/{ip}', 'ResellerController', 'apiIpDelete');
$router->addRoute('GET', '/api/panel-users', 'PanelUserController', 'apiList');
$router->addRoute('POST', '/api/panel-users', 'PanelUserController', 'apiCreate');
$router->addRoute('DELETE', '/api/panel-users/{id}', 'PanelUserController', 'apiDelete');
$router->addRoute('PUT', '/api/panel-users/{id}', 'PanelUserController', 'apiUpdate');
$router->addRoute('POST', '/api/panel-users/{id}/password', 'PanelUserController', 'apiResetPassword');
$router->addRoute('POST', '/api/panel-users/{id}/suspend', 'PanelUserController', 'apiSuspend');
$router->addRoute('POST', '/api/panel-users/{id}/unsuspend', 'PanelUserController', 'apiUnsuspend');
$router->addRoute('POST', '/api/panel-users/{id}/email-suspend', 'PanelUserController', 'apiEmailSuspend');
$router->addRoute('POST', '/api/panel-users/{id}/email-unsuspend', 'PanelUserController', 'apiEmailUnsuspend');
$router->addRoute('POST', '/api/panel-users/{id}/demo', 'PanelUserController', 'apiDemoSet');
$router->addRoute('POST', '/api/panel-users/bulk-update', 'PanelUserController', 'apiBulkUpdate');
$router->addRoute('POST', '/api/panel-users/email-all', 'PanelUserController', 'apiEmailAll');
$router->addRoute('POST', '/api/panel-users/{id}/shell', 'PanelUserController', 'apiShellToggle');
$router->addRoute('POST', '/api/panel-users/{id}/quota', 'PanelUserController', 'apiQuotaSave');
$router->addRoute('POST', '/api/panel-users/{id}/limits', 'PanelUserController', 'apiLimitsSave');
$router->addRoute('POST', '/api/panel-users/{id}/reset-bandwidth', 'PanelUserController', 'apiResetBandwidth');
$router->addRoute('POST', '/api/panel-users/convert-domain', 'PanelUserController', 'apiConvertDomain');
$router->addRoute('POST', '/api/panel-users/rearrange', 'PanelUserController', 'apiRearrange');
$router->addRoute('POST', '/api/panel-users/file-save', 'PanelUserController', 'apiFileSave');


// File manager
$router->addRoute('GET',  '/files',              'FileController', 'list');
$router->addRoute('GET',  '/files/view',          'FileController', 'viewFile');
$router->addRoute('GET',  '/files/download',      'FileController', 'download');
$router->addRoute('POST', '/files/upload',        'FileController', 'upload');
$router->addRoute('POST', '/files/delete',        'FileController', 'delete');
$router->addRoute('GET',  '/api/files/list',      'FileController', 'apiList');
$router->addRoute('GET',  '/api/files/tree',      'FileController', 'apiTree');
$router->addRoute('GET',  '/api/files/read',      'FileController', 'apiRead');
$router->addRoute('POST', '/api/files/mkdir',     'FileController', 'apiMkdir');
$router->addRoute('POST', '/api/files/touch',     'FileController', 'apiTouch');
$router->addRoute('POST', '/api/files/save',      'FileController', 'apiSave');
$router->addRoute('POST', '/api/files/rename',    'FileController', 'apiRename');
$router->addRoute('POST', '/api/files/copy',      'FileController', 'apiCopy');
$router->addRoute('POST', '/api/files/move',      'FileController', 'apiMove');
$router->addRoute('POST', '/api/files/delete',    'FileController', 'delete');
$router->addRoute('POST', '/api/files/chmod',     'FileController', 'apiChmod');
$router->addRoute('GET',  '/api/files/search',    'FileController', 'apiSearch');
$router->addRoute('POST', '/api/files/zip',       'FileController', 'apiZip');
$router->addRoute('POST', '/api/files/unzip',     'FileController', 'apiUnzip');

// Email tools (SpamAssassin, router, queue, delivery, importer, relay, DKIM, BoxTrapper)
$router->addRoute('GET',  '/mail/tools',                'EmailToolsController', 'tool');
$router->addRoute('POST', '/api/mail/spam',            'EmailToolsController', 'apiSpamSave');
$router->addRoute('POST', '/api/mail/router',          'EmailToolsController', 'apiRouterAdd');
$router->addRoute('DELETE', '/api/mail/router',        'EmailToolsController', 'apiRouterDelete');
$router->addRoute('POST', '/api/mail/split',           'EmailToolsController', 'apiSplitAdd');
$router->addRoute('DELETE', '/api/mail/split',         'EmailToolsController', 'apiSplitDelete');
$router->addRoute('POST', '/api/mail/queue',           'EmailToolsController', 'apiQueueAction');
$router->addRoute('POST', '/api/mail/dkim',            'EmailToolsController', 'apiDkimEnable');
$router->addRoute('POST', '/api/mail/deliverability',  'EmailToolsController', 'apiDeliverabilityAdd');
$router->addRoute('POST', '/api/mail/relay',           'EmailToolsController', 'apiRelaySave');
$router->addRoute('POST', '/api/mail/boxtrapper',      'EmailToolsController', 'apiBoxtrapperSave');
$router->addRoute('POST', '/api/mail/import-addresses','EmailToolsController', 'apiImportAddresses');

// Applications
$router->addRoute('GET',  '/apps',                'AppsController', 'index');
$router->addRoute('GET',  '/apps/list',           'AppsController', 'listApps');
$router->addRoute('GET',  '/apps/wordpress',      'AppsController', 'wordpress');
$router->addRoute('GET',  '/apps/softaculous',    'AppsController', 'softaculous');
$router->addRoute('GET',  '/apps/node',           'AppsController', 'node');
$router->addRoute('GET',  '/apps/backuply',       'AppsController', 'backuply');
$router->addRoute('POST', '/api/apps/wp-install', 'AppsController', 'apiWpInstall');
$router->addRoute('POST', '/api/apps/wp-action',  'AppsController', 'apiWpAction');
$router->addRoute('POST', '/api/apps/install',    'AppsController', 'apiAppInstall');
$router->addRoute('POST', '/api/apps/node',       'AppsController', 'apiNodeCreate');
$router->addRoute('POST', '/api/apps/node-action','AppsController', 'apiNodeAction');

// Security
$router->addRoute('GET',  '/security',            'SecurityController', 'index');
$router->addRoute('GET',  '/security/firewall',   'SecurityController', 'firewall');
$router->addRoute('GET',  '/security/fail2ban',   'SecurityController', 'fail2ban');
$router->addRoute('GET',  '/security/ssh',        'SecurityController', 'ssh');
$router->addRoute('GET',  '/security/ip-blocker', 'SecurityController', 'ipBlocker');
$router->addRoute('POST', '/api/security/firewall','SecurityController', 'apiFirewall');
$router->addRoute('POST', '/api/security/fail2ban','SecurityController', 'apiFail2ban');
$router->addRoute('POST', '/api/security/ssh',    'SecurityController', 'apiSsh');
$router->addRoute('POST', '/api/security/block-ip','SecurityController', 'apiBlockIp');

// Server utilities
$router->addRoute('GET',  '/server',              'ServerController', 'index');
$router->addRoute('GET',  '/server/terminal',     'ServerController', 'terminal');
$router->addRoute('GET',  '/server/login-logs',   'ServerController', 'loginLogs');
$router->addRoute('GET',  '/server/bandwidth',    'ServerController', 'bandwidth');
$router->addRoute('GET',  '/server/disk',         'ServerController', 'diskUsage');
$router->addRoute('GET',  '/server/mime',         'ServerController', 'mimeTypes');
$router->addRoute('GET',  '/server/error-pages',  'ServerController', 'errorPages');
$router->addRoute('GET',  '/server/visitors',     'ServerController', 'visitors');
$router->addRoute('GET',  '/server/git',          'ServerController', 'git');
$router->addRoute('GET',  '/server/webdisk',      'ServerController', 'webDisk');
$router->addRoute('GET',  '/server/imports',      'ServerController', 'imports');
$router->addRoute('GET',  '/server/download-log', 'ServerController', 'downloadLog');
$router->addRoute('POST', '/api/server/terminal', 'ServerController', 'apiTerminal');
$router->addRoute('POST', '/api/server/error-page','ServerController', 'apiErrorPageSave');
$router->addRoute('POST', '/api/server/mime',     'ServerController', 'apiMimeAdd');
$router->addRoute('POST', '/api/server/git',      'ServerController', 'apiGitCreate');
$router->addRoute('DELETE', '/api/server/git',    'ServerController', 'apiGitDelete');
$router->addRoute('POST', '/api/server/webdisk',  'ServerController', 'apiWebdiskCreate');
$router->addRoute('DELETE', '/api/server/webdisk','ServerController', 'apiWebdiskDelete');
$router->addRoute('POST', '/api/server/import-upload', 'ServerController', 'apiImportUpload');
$router->addRoute('POST', '/api/server/import-scan',   'ServerController', 'apiImportScan');
$router->addRoute('POST', '/api/server/import-run',    'ServerController', 'apiImportRun');
$router->addRoute('GET',  '/server/cpu',            'ServerController', 'cpu');
$router->addRoute('GET',  '/server/ram',            'ServerController', 'ram');
$router->addRoute('GET',  '/server/disk-info',      'ServerController', 'diskInfo');
$router->addRoute('GET',  '/server/bandwidth-info', 'ServerController', 'bandwidthInfo');
$router->addRoute('GET',  '/server/reboot',         'ServerController', 'reboot');
$router->addRoute('GET',  '/server/contact',        'ServerController', 'contact');
$router->addRoute('GET',  '/server/notices',        'ServerController', 'notices');
$router->addRoute('GET',  '/server/info',           'ServerController', 'info');
$router->addRoute('GET',  '/server/news',           'ServerController', 'news');
$router->addRoute('GET',  '/server/system-mail',    'ServerController', 'systemMail');
$router->addRoute('POST', '/api/server/reboot',            'ServerController', 'apiServerReboot');
$router->addRoute('POST', '/api/server/bandwidth',         'ServerController', 'apiServerBandwidth');
$router->addRoute('POST', '/api/server/contact-comm',      'ServerController', 'apiContactComm');
$router->addRoute('POST', '/api/server/contact-notif',     'ServerController', 'apiContactNotif');
$router->addRoute('POST', '/api/server/notices/dismiss',   'ServerController', 'apiNoticeDismiss');
$router->addRoute('POST', '/api/server/notices/delete',    'ServerController', 'apiNoticeDelete');
$router->addRoute('POST', '/api/server/news',              'ServerController', 'apiNewsSave');
$router->addRoute('POST', '/api/server/system-mail',       'ServerController', 'apiSystemMailSave');

// Git deployment
$router->addRoute('GET',    '/git-deploy',              'GitDeployController', 'index');
$router->addRoute('POST',   '/api/git-deploy',          'GitDeployController', 'apiSave');
$router->addRoute('GET',    '/api/git-deploy/{id}',     'GitDeployController', 'apiShow');
$router->addRoute('POST',   '/api/git-deploy/{id}/run', 'GitDeployController', 'apiRun');
$router->addRoute('DELETE', '/api/git-deploy/{id}',     'GitDeployController', 'apiDelete');

// Webmail
$router->addRoute('GET', '/webmail', 'WebmailController', 'login');
$router->addRoute('POST', '/webmail', 'WebmailController', 'login');
$router->addRoute('GET', '/webmail/inbox', 'WebmailController', 'inbox');
$router->addRoute('GET', '/webmail/read', 'WebmailController', 'read');
$router->addRoute('GET', '/webmail/compose', 'WebmailController', 'compose');
$router->addRoute('POST', '/webmail/compose', 'WebmailController', 'send');
$router->addRoute('POST', '/webmail/delete', 'WebmailController', 'delete');
$router->addRoute('GET', '/webmail/logout', 'WebmailController', 'logout');

// ---- Panel authentication guard (webmail has its own login) ----
$reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
if ($basePath && $basePath !== '/' && strpos($reqPath, $basePath) === 0) {
    $reqPath = substr($reqPath, strlen($basePath));
}
$reqPath = '/' . trim($reqPath, '/');

$openPaths = ['/login', '/logout', '/webmail', '/webmail/inbox', '/webmail/read', '/webmail/compose', '/webmail/delete'];
if (!in_array($reqPath, $openPaths, true) && empty($_SESSION['panel_user'])) {
    header('Location: ' . $basePath . '/login');
    exit;
}

// CSRF enforcement on state-changing requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'HEAD') {
    if (!in_array($reqPath, $openPaths, true) && !csrf_check()) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Security token mismatch']);
        exit;
    }
}

$router->dispatch();
?>