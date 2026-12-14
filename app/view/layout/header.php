<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf" content="<?php echo csrf_token(); ?>">
    <title><?php echo htmlspecialchars($pageTitle); ?> | Web Control Panel</title>
    <link rel="stylesheet" href="<?php echo $base; ?>/public/css/main.css?v=<?php echo PANEL_ASSET_VER; ?>">
</head>
<body data-base="<?php echo $base; ?>" data-active="<?php echo htmlspecialchars($activeNav); ?>">
    <header class="topbar">
        <a class="brand" href="<?php echo $base; ?>/">
            <span class="brand-icon">&#9881;</span>
            <span>Web Control Panel</span>
        </a>
        <nav class="topnav">
            <a href="<?php echo $base; ?>/" class="<?php echo $activeNav === 'home' ? 'active' : ''; ?>">Home</a>
            <a href="<?php echo $base; ?>/users" class="<?php echo $activeNav === 'users' ? 'active' : ''; ?>">Users</a>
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
            <a href="<?php echo $base; ?>/backups" class="<?php echo $activeNav === 'backups' ? 'active' : ''; ?>">Backups</a>
            <a href="<?php echo $base; ?>/logs" class="<?php echo $activeNav === 'logs' ? 'active' : ''; ?>">Logs</a>
            <a href="<?php echo $base; ?>/status" class="<?php echo $activeNav === 'status' ? 'active' : ''; ?>">Status</a>
        </nav>
        <div class="topbar-right">
            <span class="chip">PHP <?php echo phpversion(); ?></span>
            <span class="chip">&#128100; <?php echo htmlspecialchars($_SESSION['panel_user']['full_name'] ?? $_SESSION['panel_user']['username'] ?? 'user'); ?></span>
            <button class="btn btn-secondary btn-sm" onclick="openChangePassword()">Change Password</button>
            <a class="btn btn-danger btn-sm" href="<?php echo $base; ?>/logout">Logout</a>
        </div>
    </header>
    <aside class="sidebar">
        <h3 class="sidebar-title">Quick Launch</h3>
        <a class="side-link" href="<?php echo $base; ?>/">
            <span class="side-icon">&#8962;</span> Home
        </a>
        <a class="side-link" href="<?php echo $base; ?>/users">
            <span class="side-icon">&#128100;</span> User Management
        </a>
        <?php if (in_array(($_SESSION['panel_user']['role'] ?? ''), ['admin', 'reseller'], true)): ?>
        <a class="side-link" href="<?php echo $base; ?>/panel-users">
            <span class="side-icon">&#128101;</span> <?php echo ($_SESSION['panel_user']['role'] ?? '') === 'admin' ? 'Panel Users' : 'My Customers'; ?>
        </a>
        <?php endif; ?>
        <a class="side-link" href="<?php echo $base; ?>/domains">
            <span class="side-icon">&#127760;</span> Domains
        </a>
        <a class="side-link" href="<?php echo $base; ?>/databases">
            <span class="side-icon">&#128451;</span> Databases
        </a>
        <?php
            $pmaCfg = $GLOBALS['panelConfig']['phpmyadmin']['url'] ?? '';
            if ($pmaCfg !== ''):
                $pmaUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
                if (strpos($pmaCfg, '://') !== false) $pmaUrl = $pmaCfg;
                else $pmaUrl .= $pmaCfg;
        ?>
        <a class="side-link" href="<?php echo htmlspecialchars($pmaUrl); ?>" target="_blank" rel="noopener">
            <span class="side-icon">&#128121;</span> phpMyAdmin
        </a>
        <?php endif; ?>
        <a class="side-link" href="<?php echo $base; ?>/mail/accounts">
            <span class="side-icon">&#9993;</span> Email Accounts
        </a>
        <a class="side-link" href="<?php echo $base; ?>/webmail">
            <span class="side-icon">&#128231;</span> Webmail
        </a>
        <a class="side-link" href="<?php echo $base; ?>/files">
            <span class="side-icon">&#128196;</span> File Manager
        </a>
        <a class="side-link" href="<?php echo $base; ?>/ftp">
            <span class="side-icon">&#128226;</span> FTP Accounts
        </a>
        <a class="side-link" href="<?php echo $base; ?>/apps">
            <span class="side-icon">&#128241;</span> Applications
        </a>
        <a class="side-link" href="<?php echo $base; ?>/security">
            <span class="side-icon">&#128737;</span> Security Center
        </a>
        <a class="side-link" href="<?php echo $base; ?>/server/terminal">
            <span class="side-icon">&#9003;</span> Terminal
        </a>
        <a class="side-link" href="<?php echo $base; ?>/mail/tools?tab=queue">
            <span class="side-icon">&#128228;</span> Email Tools
        </a>
        <a class="side-link" href="<?php echo $base; ?>/status">
            <span class="side-icon">&#9889;</span> System Status
        </a>
        <a class="side-link" href="<?php echo $base; ?>/dns">
            <span class="side-icon">&#127760;</span> DNS Zone Editor
        </a>
        <a class="side-link" href="<?php echo $base; ?>/ssl">
            <span class="side-icon">&#128274;</span> SSL / TLS
        </a>
        <a class="side-link" href="<?php echo $base; ?>/cron">
            <span class="side-icon">&#9200;</span> Cron Jobs
        </a>
        <a class="side-link" href="<?php echo $base; ?>/backups">
            <span class="side-icon">&#128190;</span> Backups &amp; Restore
        </a>
        <a class="side-link" href="<?php echo $base; ?>/logs">
            <span class="side-icon">&#128220;</span> Logs &amp; Metrics
        </a>
        <div class="sidebar-footer">
            <button class="btn btn-primary btn-block" onclick="openCreateUser()">+ Create User</button>
        </div>
    </aside>
    <main class="content">
        <?php
        /* Breadcrumb: Home » Section » Page (the File Manager has its own bar) */
        $crumbTitle = trim((string) ($pageTitle ?? '')) !== '' ? $pageTitle : 'Dashboard';
        if (strcasecmp($crumbTitle, 'Home') === 0) $crumbTitle = 'Dashboard';
        $crumbRole = $_SESSION['panel_user']['role'] ?? '';
        $crumbSections = [
            'users'       => ['Users', '/users'],
            'panel_users' => [$crumbRole === 'admin' ? 'Panel Users' : 'My Customers', '/panel-users'],
            'domains'     => ['Domains', '/domains'],
            'databases'   => ['Databases', '/databases'],
            'mail'        => ['Email', '/mail/accounts'],
            'apps'        => ['Applications', '/apps'],
            'security'    => ['Security', '/security'],
            'server'      => ['Server', '/server'],
            'ftp'         => ['FTP', '/ftp'],
            'dns'         => ['DNS', '/dns'],
            'ssl'         => ['SSL', '/ssl'],
            'cron'        => ['Cron Jobs', '/cron'],
            'backups'     => ['Backups', '/backups'],
            'logs'        => ['Logs', '/logs'],
            'status'      => ['System Status', '/status'],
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