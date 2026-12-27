<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf" content="<?php echo csrf_token(); ?>">
    <title><?php echo htmlspecialchars($pageTitle); ?> | Web Control Panel</title>
    <link rel="icon" type="image/svg+xml" href="<?php echo $base; ?>/public/favicon.svg?v=<?php echo PANEL_ASSET_VER; ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo $base; ?>/public/favicon.png?v=<?php echo PANEL_ASSET_VER; ?>">
    <link rel="shortcut icon" href="<?php echo $base; ?>/public/favicon.ico?v=<?php echo PANEL_ASSET_VER; ?>">
    <link rel="stylesheet" href="<?php echo $base; ?>/public/css/main.css?v=<?php echo PANEL_ASSET_VER; ?>">
    <script>try { if (localStorage.getItem('panelSideCollapsed') === '1') document.documentElement.classList.add('side-collapsed'); } catch (e) {}</script>
    <script>
    (function () {
        var map = { topbar: '--topbar-bg', sidebar: '--sidebar-bg', accent: '--accent', accentDark: '--accent-dark', gold: '--gold', goldDark: '--gold-dark', content: '--content-bg', section: '--section-bg', onGold: '--on-gold' };
        var t = {};
        try { t = JSON.parse(localStorage.getItem('panelThemeColor') || '{}') || {}; } catch (e) {}
        if (t.section === '#2f2656') t.section = t.topbar || '#2c4235';
        for (var k in map) {
            if (typeof t[k] === 'string' && /^#[0-9a-fA-F]{6}$/.test(t[k])) {
                document.documentElement.style.setProperty(map[k], t[k]);
            }
        }
    })();
    </script>
</head>
<body data-base="<?php echo $base; ?>" data-active="<?php echo htmlspecialchars($activeNav); ?>">
    <header class="topbar">
        <a class="brand" href="<?php echo $base; ?>/">
            <span class="brand-icon">&#9881;</span>
            <span>Web Control Panel</span>
        </a>
        <nav class="topnav">
            <a href="<?php echo $base; ?>/" class="<?php echo $activeNav === 'home' ? 'active' : ''; ?>">Home</a>
            <a href="<?php echo $base; ?>/domains" class="<?php echo $activeNav === 'domains' ? 'active' : ''; ?>">Domains</a>
            <a href="<?php echo $base; ?>/databases" class="<?php echo $activeNav === 'databases' ? 'active' : ''; ?>">Databases</a>
            <a href="<?php echo $base; ?>/mail/accounts" class="<?php echo $activeNav === 'mail' ? 'active' : ''; ?>">Mail</a>
            <a href="<?php echo $base; ?>/apps" class="<?php echo $activeNav === 'apps' ? 'active' : ''; ?>">Apps</a>
            <a href="<?php echo $base; ?>/security" class="<?php echo $activeNav === 'security' ? 'active' : ''; ?>">Security</a>
            <a href="<?php echo $base; ?>/server" class="<?php echo $activeNav === 'server' ? 'active' : ''; ?>">Server</a>
            <a href="<?php echo $base; ?>/files" class="<?php echo $activeNav === 'files' ? 'active' : ''; ?>">Files</a>
            <a href="<?php echo $base; ?>/ftp" class="<?php echo $activeNav === 'ftp' ? 'active' : ''; ?>">FTP</a>
            <a href="<?php echo $base; ?>/dns" class="<?php echo $activeNav === 'dns' ? 'active' : ''; ?>">DNS</a>
            <a href="<?php echo $base; ?>/ssl" class="<?php echo $activeNav === 'ssl' ? 'active' : ''; ?>">SSL</a>
            <a href="<?php echo $base; ?>/cron" class="<?php echo $activeNav === 'cron' ? 'active' : ''; ?>">Crons</a>
            <a href="<?php echo $base; ?>/backups/restore" class="<?php echo $activeNav === 'backups' ? 'active' : ''; ?>">Backups</a>
            <a href="<?php echo $base; ?>/logs" class="<?php echo $activeNav === 'logs' ? 'active' : ''; ?>">Logs</a>
            <a href="<?php echo $base; ?>/tasks" class="<?php echo $activeNav === 'tasks' ? 'active' : ''; ?>">Tasks</a>
            <a href="<?php echo $base; ?>/status" class="<?php echo $activeNav === 'status' ? 'active' : ''; ?>">Status</a>
        </nav>
        <div class="topbar-right">
            <span class="chip">PHP <?php echo phpversion(); ?></span>
            <span class="chip"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;margin-right:4px" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg><?php echo htmlspecialchars($_SESSION['panel_user']['full_name'] ?? $_SESSION['panel_user']['username'] ?? 'user'); ?></span>
            <button class="btn btn-secondary btn-sm" onclick="openChangePassword()">Change Password</button>
            <a class="btn btn-danger btn-sm" href="<?php echo $base; ?>/logout">Logout</a>
        </div>
    </header>
    <aside class="sidebar">
        <button type="button" class="side-toggle" id="sideToggle" aria-label="Collapse sidebar" aria-expanded="true" title="Collapse sidebar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/></svg>
        </button>
        <?php
            $avName  = $_SESSION['panel_user']['full_name'] ?? $_SESSION['panel_user']['username'] ?? 'User';
            $avUser  = $_SESSION['panel_user']['username'] ?? '';
            $avRole  = $_SESSION['panel_user']['role'] ?? 'user';
            $avWords = preg_split('/\s+/', trim((string) $avName));
            $avInit  = strtoupper(mb_substr($avWords[0] ?? 'U', 0, 1) . (count($avWords) > 1 ? mb_substr(end($avWords), 0, 1) : ''));
        ?>
        <div class="av-profile">
            <div class="av-avatar"><?php echo htmlspecialchars($avInit); ?></div>
            <div class="av-profile-name"><?php echo htmlspecialchars($avName); ?></div>
            <div class="av-profile-role"><?php echo htmlspecialchars($avUser); ?></div>
            <span class="av-profile-badge">&#9733; <?php echo htmlspecialchars($avRole); ?></span>
        </div>
        <?php
            /* Active sidebar item: match the current URL path under the panel base */
            $avPath    = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
            $basePath  = parse_url($base, PHP_URL_PATH) ?: '';
            if ($basePath !== '' && strpos($avPath, $basePath) === 0) $avPath = substr($avPath, strlen($basePath));
            $avPath    = '/' . ltrim($avPath, '/');
            $sideOn    = function (string $prefix) use ($avPath): bool {
                if ($prefix === '/') return $avPath === '/' || $avPath === '/index.php';
                return $avPath === $prefix || strpos($avPath, $prefix . '/') === 0;
            };
            $sideCls   = function (string $prefix) use ($sideOn): string {
                return 'side-link' . ($sideOn($prefix) ? ' active' : '');
            };
        ?>
        <?php
            /* Line icons for the side menu (same stroke style as the dashboard theme) */
            $sidePaths = [
                'home'    => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
                'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>',
                'users'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.5 3-5.5 7-5.5s7 2 7 5.5"/><circle cx="17" cy="8" r="3"/><path d="M17 14.5c3 0 5 1.8 5 5"/>',
                'globe'   => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3c3 3 3 15 0 18"/><path d="M12 3c-3 3-3 15 0 18"/>',
                'db'      => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
                'pma'     => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18"/><path d="M9 9v11"/>',
                'mail'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
                'webmail' => '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>',
                'file'    => '<path d="M6 3h8l5 5v13H6z"/><path d="M14 3v5h5"/>',
                'ftp'     => '<path d="M4 8l4-4 4 4M8 4v12"/><path d="M20 16l-4 4-4-4M16 20V8"/>',
                'apps'    => '<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/>',
                'shield'  => '<path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
                'term'    => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 9l3 3-3 3M13 15h4"/>',
                'send'    => '<path d="M21 3L3 10l7 3 3 7z"/><path d="M10 13l11-10"/>',
                'bolt'    => '<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>',
                'dns'     => '<circle cx="12" cy="5" r="2.5"/><circle cx="5" cy="19" r="2.5"/><circle cx="19" cy="19" r="2.5"/><path d="M12 7.5V12M12 12l-6 5M12 12l6 5"/>',
                'net'     => '<rect x="2" y="14" width="20" height="7" rx="1.5"/><rect x="2" y="3" width="20" height="7" rx="1.5"/><path d="M6 6.5h.01M6 17.5h.01"/>',
                'lock'    => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
                'cron'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
                'archive' => '<rect x="3" y="4" width="18" height="4" rx="1"/><path d="M5 8v12h14V8"/><path d="M10 12h4"/>',
                'logs'    => '<path d="M4 6h16M4 12h16M4 18h10"/>',
                'git'     => '<circle cx="6" cy="5" r="2"/><circle cx="6" cy="19" r="2"/><circle cx="18" cy="9" r="2"/><path d="M6 7v10M6 12c0-3 4-4 8-4h2"/>',
                'gear'    => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.08a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.08a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
            ];
            $sideIco = function (string $k) use ($sidePaths): string {
                return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($sidePaths[$k] ?? '') . '</svg>';
            };
        ?>
        <h3 class="sidebar-title">Quick Launch</h3>
        <a class="<?php echo $sideCls('/'); ?>" href="<?php echo $base; ?>/"<?php echo $sideOn('/') ? ' aria-current="page"' : ''; ?>>
            <span class="side-icon"><?php echo $sideIco('home'); ?></span> Home
        </a>
        <?php if (in_array(($_SESSION['panel_user']['role'] ?? ''), ['admin', 'reseller'], true)): ?>
        <button type="button" class="<?php echo $sideCls('/panel-users'); ?>" data-sub="sideSubPanelUsers" aria-expanded="false">
            <span class="side-icon"><?php echo $sideIco('users'); ?></span> <?php echo ($_SESSION['panel_user']['role'] ?? '') === 'admin' ? 'Panel Users' : 'My Customers'; ?>
            <span class="side-chev" aria-hidden="true">&#9662;</span>
        </button>
        <div class="side-submenu" id="sideSubPanelUsers">
        <a class="side-sub<?php echo $sideOn('/panel-users') && $avPath === '/panel-users' ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users" style="padding-left:12px;font-size:10.5px;">List Users</a>
        <a class="side-sub<?php echo $sideOn('/panel-users/add') ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users/add" style="padding-left:12px;font-size:10.5px;">Create New Account</a>
        <a class="side-sub<?php echo $sideOn('/panel-users/demo') ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users/demo" style="padding-left:12px;font-size:10.5px;">Demo Users</a>
        <a class="side-sub<?php echo $sideOn('/panel-users/suspended') ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users/suspended" style="padding-left:12px;font-size:10.5px;">Suspended Users</a>
        <a class="side-sub<?php echo $sideOn('/panel-users/suspended-email') ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users/suspended-email" style="padding-left:12px;font-size:10.5px;">Suspended Email Users</a>
        <a class="side-sub<?php echo $sideOn('/panel-users/suspension') ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users/suspension" style="padding-left:12px;font-size:10.5px;">Manage Account Suspension</a>
        <a class="side-sub<?php echo $sideOn('/panel-users/email-all') ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users/email-all" style="padding-left:12px;font-size:10.5px;">Email All Users</a>
        <a class="side-sub<?php echo $sideOn('/panel-users/modify-multiple') ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users/modify-multiple" style="padding-left:12px;font-size:10.5px;">Modify Multiple Accounts</a>
        <a class="side-sub<?php echo $sideOn('/panel-users/shell-access') ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users/shell-access" style="padding-left:12px;font-size:10.5px;">Manage Shell Access</a>
        <a class="side-sub<?php echo $sideOn('/panel-users/skeleton') ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users/skeleton" style="padding-left:12px;font-size:10.5px;">Skeleton Directory</a>
        <a class="side-sub<?php echo $sideOn('/panel-users/resource-usage') ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users/resource-usage" style="padding-left:12px;font-size:10.5px;">Users Resource Usage</a>
        <a class="side-sub<?php echo $sideOn('/panel-users/web-template') ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users/web-template" style="padding-left:12px;font-size:10.5px;">Web Template Editor</a>
        <a class="side-sub<?php echo $sideOn('/panel-users/quota-modification') ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users/quota-modification" style="padding-left:12px;font-size:10.5px;">Quota Modification</a>
        <a class="side-sub<?php echo $sideOn('/panel-users/bandwidth-usage') ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users/bandwidth-usage" style="padding-left:12px;font-size:10.5px;">View Bandwidth Usage</a>
        <a class="side-sub<?php echo $sideOn('/panel-users/resource-limits') ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users/resource-limits" style="padding-left:12px;font-size:10.5px;">Resource Limits</a>
        <a class="side-sub<?php echo $sideOn('/panel-users/convert-domain') ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users/convert-domain" style="padding-left:12px;font-size:10.5px;">Convert Domain to User</a>
        <a class="side-sub<?php echo $sideOn('/panel-users/rearrange') ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users/rearrange" style="padding-left:12px;font-size:10.5px;">Rearrange User Account</a>
        <a class="side-sub<?php echo $sideOn('/panel-users/reset-bandwidth') ? ' active' : ''; ?>" href="<?php echo $base; ?>/panel-users/reset-bandwidth" style="padding-left:12px;font-size:10.5px;">Reset User Bandwidth Limit</a>
        </div>
        <?php endif; ?>
        <?php if (in_array(($_SESSION['panel_user']['role'] ?? ''), ['admin', 'reseller'], true)): ?>
        <button type="button" class="<?php echo $sideCls('/plans'); ?>" data-sub="sideSubPlans" aria-expanded="false">
            <span class="side-icon"><?php echo $sideIco('archive'); ?></span> Plans
            <span class="side-chev" aria-hidden="true">&#9662;</span>
        </button>
        <div class="side-submenu" id="sideSubPlans">
        <a class="side-sub<?php echo $sideOn('/plans') && $avPath === '/plans' ? ' active' : ''; ?>" href="<?php echo $base; ?>/plans" style="padding-left:12px;font-size:10.5px;">List Plans</a>
        <a class="side-sub<?php echo $sideOn('/plans/add') ? ' active' : ''; ?>" href="<?php echo $base; ?>/plans/add" style="padding-left:12px;font-size:10.5px;">Add Plan</a>
        <a class="side-sub<?php echo $sideOn('/plans/feature-sets') && $avPath === '/plans/feature-sets' ? ' active' : ''; ?>" href="<?php echo $base; ?>/plans/feature-sets" style="padding-left:12px;font-size:10.5px;">Feature Sets</a>
        <a class="side-sub<?php echo $sideOn('/plans/feature-sets/add') ? ' active' : ''; ?>" href="<?php echo $base; ?>/plans/feature-sets/add" style="padding-left:12px;font-size:10.5px;">Add Feature Sets</a>
        <a class="side-sub<?php echo $sideOn('/plans/feature-sets/disable') ? ' active' : ''; ?>" href="<?php echo $base; ?>/plans/feature-sets/disable" style="padding-left:12px;font-size:10.5px;">Disable Features</a>
        </div>
        <?php endif; ?>
        <?php if (in_array(($_SESSION['panel_user']['role'] ?? ''), ['admin', 'reseller'], true)): ?>
        <button type="button" class="<?php echo $sideCls('/resellers'); ?>" data-sub="sideSubResellers" aria-expanded="false">
            <span class="side-icon"><?php echo $sideIco('users'); ?></span> Resellers
            <span class="side-chev" aria-hidden="true">&#9662;</span>
        </button>
        <div class="side-submenu" id="sideSubResellers">
        <a class="side-sub<?php echo $avPath === '/resellers' ? ' active' : ''; ?>" href="<?php echo $base; ?>/resellers" style="padding-left:12px;font-size:10.5px;">List Resellers</a>
        <a class="side-sub<?php echo $avPath === '/resellers/privileges' ? ' active' : ''; ?>" href="<?php echo $base; ?>/resellers/privileges" style="padding-left:12px;font-size:10.5px;">Reseller Privileges</a>
        <a class="side-sub<?php echo $avPath === '/resellers/privilege-plan' ? ' active' : ''; ?>" href="<?php echo $base; ?>/resellers/privilege-plan" style="padding-left:12px;font-size:10.5px;">Reseller Privileges Plan</a>
        <a class="side-sub<?php echo $avPath === '/resellers/add-privileges' ? ' active' : ''; ?>" href="<?php echo $base; ?>/resellers/add-privileges" style="padding-left:12px;font-size:10.5px;">Add Reseller Privileges</a>
        <a class="side-sub<?php echo $avPath === '/resellers/email-all' ? ' active' : ''; ?>" href="<?php echo $base; ?>/resellers/email-all" style="padding-left:12px;font-size:10.5px;">Email All Resellers</a>
        <a class="side-sub<?php echo $avPath === '/resellers/shared-ip' ? ' active' : ''; ?>" href="<?php echo $base; ?>/resellers/shared-ip" style="padding-left:12px;font-size:10.5px;">Reseller's Shared IP</a>
        <a class="side-sub<?php echo $avPath === '/resellers/ip-delegation' ? ' active' : ''; ?>" href="<?php echo $base; ?>/resellers/ip-delegation" style="padding-left:12px;font-size:10.5px;">Reseller's IP Delegation</a>
        <a class="side-sub<?php echo $avPath === '/resellers/ownership' ? ' active' : ''; ?>" href="<?php echo $base; ?>/resellers/ownership" style="padding-left:12px;font-size:10.5px;">Change Ownership</a>
        <a class="side-sub<?php echo $avPath === '/resellers/show-accounts' ? ' active' : ''; ?>" href="<?php echo $base; ?>/resellers/show-accounts" style="padding-left:12px;font-size:10.5px;">Show Reseller Accounts</a>
        <a class="side-sub<?php echo $avPath === '/resellers/resource-usage' ? ' active' : ''; ?>" href="<?php echo $base; ?>/resellers/resource-usage" style="padding-left:12px;font-size:10.5px;">Reseller Resource Usage</a>
        </div>
        <?php endif; ?>
        <button type="button" class="<?php echo $sideCls('/domains'); ?>" data-sub="sideSubDomains" aria-expanded="false">
            <span class="side-icon"><?php echo $sideIco('globe'); ?></span> Domains
            <span class="side-chev" aria-hidden="true">&#9662;</span>
        </button>
        <div class="side-submenu" id="sideSubDomains">
        <a class="side-sub<?php echo $avPath === '/domains' ? ' active' : ''; ?>" href="<?php echo $base; ?>/domains" style="padding-left:12px;font-size:10.5px;">Domains List</a>
        <a class="side-sub<?php echo $avPath === '/domains/parked' ? ' active' : ''; ?>" href="<?php echo $base; ?>/domains/parked" style="padding-left:12px;font-size:10.5px;">List Parked Domains</a>
        <a class="side-sub<?php echo $avPath === '/domains/aliases' ? ' active' : ''; ?>" href="<?php echo $base; ?>/domains/aliases" style="padding-left:12px;font-size:10.5px;">List Aliases</a>
        <a class="side-sub<?php echo $avPath === '/domains/addon' ? ' active' : ''; ?>" href="<?php echo $base; ?>/domains/addon" style="padding-left:12px;font-size:10.5px;">List Addon Domains</a>
        <a class="side-sub<?php echo $avPath === '/domains/subdomains' ? ' active' : ''; ?>" href="<?php echo $base; ?>/domains/subdomains" style="padding-left:12px;font-size:10.5px;">List Sub Domains</a>
        <a class="side-sub<?php echo $avPath === '/domains/redirects' ? ' active' : ''; ?>" href="<?php echo $base; ?>/domains/redirects" style="padding-left:12px;font-size:10.5px;">Domain Redirects</a>
        <a class="side-sub<?php echo $avPath === '/domains/park' ? ' active' : ''; ?>" href="<?php echo $base; ?>/domains/park" style="padding-left:12px;font-size:10.5px;">Park a Domain</a>
        <a class="side-sub<?php echo $avPath === '/domains/forwarding' ? ' active' : ''; ?>" href="<?php echo $base; ?>/domains/forwarding" style="padding-left:12px;font-size:10.5px;">Domain Forwarding</a>
        <a class="side-sub<?php echo $avPath === '/domains/change-ip' ? ' active' : ''; ?>" href="<?php echo $base; ?>/domains/change-ip" style="padding-left:12px;font-size:10.5px;">Change Domain IP</a>
        </div>
        <button type="button" class="<?php echo $sideCls('/network'); ?>" data-sub="sideSubNetwork" aria-expanded="false">
            <span class="side-icon"><?php echo $sideIco('net'); ?></span> Networking
            <span class="side-chev" aria-hidden="true">&#9662;</span>
        </button>
        <div class="side-submenu" id="sideSubNetwork">
        <a class="side-sub<?php echo $avPath === '/network/ips' ? ' active' : ''; ?>" href="<?php echo $base; ?>/network/ips" style="padding-left:12px;font-size:10.5px;">List IPs</a>
        <a class="side-sub<?php echo $avPath === '/network/add-ip' ? ' active' : ''; ?>" href="<?php echo $base; ?>/network/add-ip" style="padding-left:12px;font-size:10.5px;">Add IP</a>
        <a class="side-sub<?php echo $avPath === '/network/resolver' ? ' active' : ''; ?>" href="<?php echo $base; ?>/network/resolver" style="padding-left:12px;font-size:10.5px;">Resolver Configuration</a>
        <a class="side-sub" href="<?php echo $base; ?>/config/panel#hostname" style="padding-left:12px;font-size:10.5px;">Change Hostname</a>
        <a class="side-sub" href="<?php echo $base; ?>/domains/change-ip" style="padding-left:12px;font-size:10.5px;">Assign IPv6 Address</a>
        <a class="side-sub" href="<?php echo $base; ?>/network/ips#add_allips" style="padding-left:12px;font-size:10.5px;">Rebuild IP's Pool</a>
        <a class="side-sub<?php echo $avPath === '/network/ip-migration' ? ' active' : ''; ?>" href="<?php echo $base; ?>/network/ip-migration" style="padding-left:12px;font-size:10.5px;">IP Migration</a>
        <a class="side-sub<?php echo $avPath === '/network/ip-usage' ? ' active' : ''; ?>" href="<?php echo $base; ?>/network/ip-usage" style="padding-left:12px;font-size:10.5px;">Show IP Address Usage</a>
        <a class="side-sub<?php echo $avPath === '/network/reserved-ips' ? ' active' : ''; ?>" href="<?php echo $base; ?>/network/reserved-ips" style="padding-left:12px;font-size:10.5px;">Reserved/Locked IPs</a>
        <a class="side-sub<?php echo $avPath === '/network/wireguard' ? ' active' : ''; ?>" href="<?php echo $base; ?>/network/wireguard" style="padding-left:12px;font-size:10.5px;">WireGuard VPN</a>
        </div>
        <button type="button" class="<?php echo $sideCls('/databases'); ?>" data-sub="sideSubDatabase" aria-expanded="false">
            <span class="side-icon"><?php echo $sideIco('db'); ?></span> Database Services
            <span class="side-chev" aria-hidden="true">&#9662;</span>
        </button>
        <div class="side-submenu" id="sideSubDatabase">
            <?php
                $dbSubs = [
                    ['/databases',                'MySQL Databases'],
                    ['/databases/settings',       'MySQL Settings'],
                    ['/databases/root-password',  'MySQL Root Password'],
                    ['/databases/user-password',  'Change MySQL User Password'],
                    ['/databases/manage',         'Manage Databases'],
                    ['/databases/users',          'Manage Database Users'],
                    ['/databases/access-hosts',   'Additional MySQL Access Hosts'],
                    ['phpmyadmin',                'phpMyAdmin'],
                    ['/databases/processes',      'Show MySQL Processes'],
                    ['/databases/repair',         'Repair MySQL Database'],
                    ['/databases/map',            'Database Map Tool'],
                    ['/databases/advanced',       'Database Tools'],
                ];
                foreach ($dbSubs as $sub):
                    if ($sub[0] === 'phpmyadmin'):
            ?>
            <a class="side-sub<?php echo $avPath === '/databases/phpmyadmin' ? ' active' : ''; ?>" href="<?php echo $base; ?>/databases/phpmyadmin" style="padding-left:12px;font-size:10.5px;">phpMyAdmin</a>
            <?php else: ?>
            <a class="side-sub<?php echo $avPath === $sub[0] ? ' active' : ''; ?>" href="<?php echo $base . $sub[0]; ?>" style="padding-left:12px;font-size:10.5px;"><?php echo htmlspecialchars($sub[1]); ?></a>
            <?php
                    endif;
                endforeach;
            ?>
        </div>
        <button type="button" class="<?php echo $sideCls('/mail'); ?>" data-sub="sideSubEmail" aria-expanded="false">
            <span class="side-icon"><?php echo $sideIco('mail'); ?></span> Email
            <span class="side-chev" aria-hidden="true">&#9662;</span>
        </button>
        <div class="side-submenu" id="sideSubEmail">
            <?php
                $emailSubs = [
                    ['/mail/accounts', 'Email Accounts'],
                    ['/mail/queue', 'Email Queue'],
                    ['/mail/settings', 'Mail settings'],
                    ['/mail/filter-domains', 'Filter incoming email by domains'],
                    ['/mail/filter-countries', 'Filter incoming email by country'],
                    ['/mail/greylisting', 'Greylisting'],
                    ['/mail/deliverability', 'Email Deliverability'],
                    ['/mail/troubleshooter', 'Email Troubleshooter'],
                    ['/mail/spamd', 'Spamd Startup Config'],
                    ['/mail/stats', 'Email Statistics Summary'],
                    ['/mail/queue-manager', 'Email Queue Manager'],
                    ['/mail/disk-usage', 'Email Disk Usage'],
                    ['/mail/routing', 'Email Routing Config'],
                    ['/mail/rbls', 'Manage Custom RBLs'],
                    ['/mail/split-delivery', 'Email Split Delivery'],
                    ['/mail/delivery-report', 'Email Delivery Report'],
                    ['/mail/relayers', 'View Relayers'],
                    ['/mail/sent-summary', 'View Sent Summary'],
                    ['/mail/remote-smtp', 'Remote SMTP Servers'],
                    ['/mail/dovecot', 'Mailserver/Dovecot Configuration'],
                    ['/mail/permissions', 'Repair Mailbox Permissions'],
                ];
                foreach ($emailSubs as $sub):
            ?>
            <a class="side-sub<?php echo $avPath === $sub[0] ? ' active' : ''; ?>" href="<?php echo $base . $sub[0]; ?>" style="padding-left:12px;font-size:10.5px;"><?php echo htmlspecialchars($sub[1]); ?></a>
            <?php endforeach; ?>
        </div>
        <a class="<?php echo $sideCls('/webmail'); ?>" href="<?php echo $base; ?>/webmail">
            <span class="side-icon"><?php echo $sideIco('webmail'); ?></span> Webmail
        </a>
        <a class="<?php echo $sideCls('/files'); ?>" href="<?php echo $base; ?>/files">
            <span class="side-icon"><?php echo $sideIco('file'); ?></span> File Manager
        </a>
        <a class="<?php echo $sideCls('/ftp'); ?>" href="<?php echo $base; ?>/ftp">
            <span class="side-icon"><?php echo $sideIco('ftp'); ?></span> FTP Accounts
        </a>
        <a class="<?php echo $sideCls('/apps'); ?>" href="<?php echo $base; ?>/apps">
            <span class="side-icon"><?php echo $sideIco('apps'); ?></span> Applications
        </a>
        <a class="<?php echo $sideCls('/git-deploy'); ?>" href="<?php echo $base; ?>/git-deploy">
            <span class="side-icon"><?php echo $sideIco('git'); ?></span> Git Deployment
        </a>
        <a class="<?php echo $sideCls('/security'); ?>" href="<?php echo $base; ?>/security">
            <span class="side-icon"><?php echo $sideIco('shield'); ?></span> Security Center
        </a>
        <a class="<?php echo $sideCls('/status'); ?>" href="<?php echo $base; ?>/status">
            <span class="side-icon"><?php echo $sideIco('bolt'); ?></span> System Status
        </a>
        <a class="<?php echo $sideCls('/dns'); ?>" href="<?php echo $base; ?>/dns">
            <span class="side-icon"><?php echo $sideIco('dns'); ?></span> DNS Zone Editor
        </a>
        <a class="<?php echo $sideCls('/ssl'); ?>" href="<?php echo $base; ?>/ssl">
            <span class="side-icon"><?php echo $sideIco('lock'); ?></span> SSL / TLS
        </a>
        <?php
            $serverSubs = [
                ['/server/terminal', 'Terminal'],
                ['/server/cpu', 'CPU'],
                ['/server/ram', 'Ram'],
                ['/server/disk-info', 'Disk'],
                ['/server/bandwidth-info', 'Bandwidth'],
                ['/server/reboot', 'Server Reboot'],
                ['/cron', 'Cron Job'],
                ['/server/contact', 'Contact Manager'],
                ['/server/notices', 'Notices'],
                ['/server/info', 'Server Information'],
                ['/server/news', 'News'],
                ['/server/system-mail', 'System Mail Preferences'],
            ];
        ?>
        <button type="button" class="side-link<?php echo ($sideOn('/server') || $avPath === '/cron') ? ' active' : ''; ?>" data-sub="sideSubServer" aria-expanded="false">
            <span class="side-icon"><?php echo $sideIco('term'); ?></span> Server Utilities
            <span class="side-chev" aria-hidden="true">&#9662;</span>
        </button>
        <div class="side-submenu" id="sideSubServer">
            <?php foreach ($serverSubs as $sub): ?>
            <a class="side-sub<?php echo $avPath === $sub[0] ? ' active' : ''; ?>" href="<?php echo $base . $sub[0]; ?>" style="padding-left:12px;font-size:10.5px;"><?php echo htmlspecialchars($sub[1]); ?></a>
            <?php endforeach; ?>
        </div>
        <?php
            $backupSubs = (($_SESSION['panel_user']['role'] ?? '') === 'admin') ? [
                ['/backups/jobs', 'List Backup Jobs'],
                ['/backups/jobs/add', 'Add Backup Jobs'],
                ['/backups/restore', 'Restore and Download'],
                ['/backups/servers', 'List Backup Servers'],
                ['/backups/servers/add', 'Add Backup Servers'],
                ['/backups/settings', 'Backuply Settings'],
                ['/backups/enduser-settings', 'Enduser Backup Settings'],
            ] : [
                ['/backups/restore', 'Restore and Download'],
            ];
        ?>
        <button type="button" class="<?php echo $sideCls('/backups'); ?>" data-sub="sideSubBackups" aria-expanded="false">
            <span class="side-icon"><?php echo $sideIco('archive'); ?></span> Backup &amp; Restore
            <span class="side-chev" aria-hidden="true">&#9662;</span>
        </button>
        <div class="side-submenu" id="sideSubBackups">
        <?php foreach ($backupSubs as $sub):
            $bkActive = ($avPath === $sub[0]) || ($sub[0] === '/backups/restore' && $avPath === '/backups');
        ?>
        <a class="side-sub<?php echo $bkActive ? ' active' : ''; ?>" href="<?php echo $base . $sub[0]; ?>" style="padding-left:12px;font-size:10.5px;"><?php echo htmlspecialchars($sub[1]); ?></a>
        <?php endforeach; ?>
        </div>
        <a class="<?php echo $sideCls('/logs'); ?>" href="<?php echo $base; ?>/logs">
            <span class="side-icon"><?php echo $sideIco('logs'); ?></span> Logs &amp; Metrics
        </a>
        <a class="<?php echo $sideCls('/config/panel'); ?>" href="<?php echo $base; ?>/config/panel">
            <span class="side-icon"><?php echo $sideIco('gear'); ?></span> Panel Configuration
        </a>
        <div class="sidebar-footer">
            <button class="btn btn-primary btn-block" onclick="openCreateUser()">+ Create User</button>
        </div>
        <script>
        (function () {
            var links = document.querySelectorAll('.side-link[data-sub]');
            links.forEach(function (link) {
                var chev = link.querySelector('.side-chev');
                if (chev) chev.style.cursor = 'pointer';
                function toggle() {
                    link.classList.toggle('open');
                    var sub = document.getElementById(link.getAttribute('data-sub'));
                    if (sub) sub.classList.toggle('open');
                    link.setAttribute('aria-expanded', link.classList.contains('open') ? 'true' : 'false');
                }
                if (link.classList.contains('active')) {
                    link.classList.add('open');
                    var activeSub = document.getElementById(link.getAttribute('data-sub'));
                    if (activeSub) activeSub.classList.add('open');
                    link.setAttribute('aria-expanded', 'true');
                }
                link.addEventListener('click', function (e) {
                    e.preventDefault();
                    toggle();
                });
                if (chev) {
                    chev.addEventListener('click', function (e) {
                        e.preventDefault();
                        e.stopPropagation();
                        toggle();
                    });
                }
            });
        })();
        </script>
    </aside>
    <main class="content">
        <?php
        /* Breadcrumb: Home » Section » Page (the File Manager has its own bar) */
        $crumbTitle = trim((string) ($pageTitle ?? '')) !== '' ? $pageTitle : 'Dashboard';
        if (strcasecmp($crumbTitle, 'Home') === 0) $crumbTitle = 'Dashboard';
        $crumbRole = $_SESSION['panel_user']['role'] ?? '';
        $crumbSections = [
            'panel_users' => [$crumbRole === 'admin' ? 'Panel Users' : 'My Customers', '/panel-users'],
            'domains'     => ['Domains', '/domains'],
            'databases'   => ['Database Services', '/databases'],
            'mail'        => ['Email', '/mail/accounts'],
            'apps'        => ['Applications', '/apps'],
            'security'    => ['Security', '/security'],
            'network'     => ['Networking', '/network/ips'],
            'server'      => ['Server Utilities', '/server'],
            'ftp'         => ['FTP', '/ftp'],
            'dns'         => ['DNS', '/dns'],
            'ssl'         => ['SSL', '/ssl'],
            'cron'        => ['Cron Jobs', '/cron'],
            'backups'     => ['Backups', '/backups'],
            'logs'        => ['Logs', '/logs'],
            'status'      => ['System Status', '/status'],
            'plans'       => ['Plans', '/plans'],
            'resellers'   => ['Resellers', '/resellers'],
        ];
        $crumbParent = ($activeNav !== '' && $activeNav !== 'home') ? ($crumbSections[$activeNav] ?? null) : null;
        if ($crumbParent !== null && strcasecmp($crumbParent[0], $crumbTitle) === 0) $crumbParent = null;
        ?>
        <?php if ($activeNav !== 'files'): ?>
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="<?php echo $base; ?>/" class="crumb-home">&#8962; Home</a>
            <?php if ($crumbParent !== null): ?>
            <span class="crumb-sep">&#8250;</span>
            <a href="<?php echo $base . htmlspecialchars($crumbParent[1]); ?>"><?php echo htmlspecialchars($crumbParent[0]); ?></a>
            <?php endif; ?>
            <span class="crumb-sep">&#8250;</span>
            <span class="crumb-current" aria-current="page"><?php echo htmlspecialchars($crumbTitle); ?></span>
        </nav>
        <?php endif; ?>
        <?php if (($activeNav ?? '') !== 'home'):
            $toolSearchList = require __DIR__ . '/panel_tools.php';
        ?>
        <div class="av-search pg-search" id="pgSearch">
            <div class="av-search-row">
                <div class="av-field av-field-grow" id="pgToolField">
                    <span class="av-field-ico">&#128269;</span>
                    <input type="search" id="pgToolInput" placeholder="Search tools and features" autocomplete="off" aria-label="Search tools and features">
                    <button type="button" id="pgToolClear" class="av-clear" aria-label="Clear search">&times;</button>
                </div>
                <button type="button" class="av-btn av-btn-yellow" id="pgToolSearch">SEARCH</button>
            </div>
            <div class="av-search-quick">
                <span class="av-chip">&#128193; <a href="<?php echo $base; ?>/files">File Manager</a></span>
                <span class="av-chip">&#127760; <a href="<?php echo $base; ?>/domains">Domains</a></span>
                <span class="av-chip">&#128451; <a href="<?php echo $base; ?>/databases">Databases</a></span>
                <span class="av-chip">&#9993; <a href="<?php echo $base; ?>/mail/accounts">Email</a></span>
                <span class="av-chip">&#128274; <a href="<?php echo $base; ?>/ssl">SSL</a></span>
            </div>
            <div class="pg-search-drop" id="pgToolDrop" hidden></div>
        </div>
        <script type="application/json" id="pgToolData"><?php echo json_encode($toolSearchList, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
        <script>
        (function () {
            var input = document.getElementById('pgToolInput');
            if (!input) return;
            var drop  = document.getElementById('pgToolDrop');
            var field = document.getElementById('pgToolField');
            var clear = document.getElementById('pgToolClear');
            var btn   = document.getElementById('pgToolSearch');
            var tools = [];
            try { tools = JSON.parse(document.getElementById('pgToolData').textContent || '[]'); } catch (e) {}
            var base = document.body.getAttribute('data-base') || '';
            function urlFor(p) {
                if (/^https?:\/\//i.test(p)) return p;
                if (p.charAt(0) !== '/') p = '/' + p;
                return base + p;
            }
            function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
            function search(q) {
                var words = q.toLowerCase().split(/\s+/).filter(Boolean);
                if (!words.length) return [];
                return tools.filter(function (t) {
                    var hay = (t[0] + ' ' + t[1]).toLowerCase();
                    return words.every(function (w) { return hay.indexOf(w) !== -1; });
                }).slice(0, 14);
            }
            function render(list, q) {
                if (field) field.classList.toggle('has-value', q !== '');
                if (!q) { drop.hidden = true; drop.innerHTML = ''; return; }
                if (!list.length) { drop.innerHTML = '<div class="pg-search-empty">No tools match your search.</div>'; drop.hidden = false; return; }
                drop.innerHTML = list.map(function (t, i) {
                    return '<a class="pg-search-item' + (i === 0 ? ' is-first' : '') + '" href="' + esc(urlFor(t[2])) + '"><span class="pg-search-item-label">' + esc(t[1]) + '</span><span class="pg-search-item-sec">' + esc(t[0]) + '</span></a>';
                }).join('');
                drop.hidden = false;
            }
            function run() {
                var q = input.value.trim();
                render(search(q), q);
            }
            input.addEventListener('input', run);
            input.addEventListener('focus', run);
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    var first = drop.querySelector('.pg-search-item');
                    if (first) { e.preventDefault(); window.location.href = first.getAttribute('href'); }
                } else if (e.key === 'Escape') {
                    input.value = ''; run(); input.blur();
                }
            });
            if (clear) clear.addEventListener('click', function () { input.value = ''; run(); input.focus(); });
            if (btn) btn.addEventListener('click', function () {
                var q = input.value.trim();
                if (!q) { input.focus(); return; }
                var list = search(q);
                if (list.length) window.location.href = urlFor(list[0][2]);
                else render([], q);
            });
            document.addEventListener('click', function (e) {
                if (!e.target.closest('#pgSearch')) drop.hidden = true;
            });
        })();
        </script>
        <?php endif; ?>