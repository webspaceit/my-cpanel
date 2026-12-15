<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> | Webmail</title>
    <link rel="icon" type="image/svg+xml" href="<?php echo $base; ?>/public/favicon.svg?v=<?php echo PANEL_ASSET_VER; ?>">
    <link rel="shortcut icon" href="<?php echo $base; ?>/public/favicon.ico?v=<?php echo PANEL_ASSET_VER; ?>">
    <link rel="stylesheet" href="<?php echo $base; ?>/public/css/main.css?v=<?php echo PANEL_ASSET_VER; ?>">
    <link rel="stylesheet" href="<?php echo $base; ?>/public/css/webmail.css?v=<?php echo PANEL_ASSET_VER; ?>">
</head>
<body class="wm-body">
    <header class="wm-topbar">
        <a class="brand" href="<?php echo $base; ?>/webmail/inbox">
            <span class="brand-icon">&#128231;</span> Webmail
        </a>
        <a class="wm-link" href="<?php echo $base; ?>/webmail/compose">Compose</a>
        <span class="spacer"></span>
        <span class="wm-user"><?php echo htmlspecialchars($_SESSION['webmail_user']['address'] ?? ''); ?></span>
        <a class="wm-link" href="<?php echo $base; ?>/webmail/logout">Logout</a>
    </header>
    <aside class="wm-sidebar">
        <div class="wm-sidebar-title">Folders</div>
        <?php $folders = ['INBOX' => '&#128229;', 'Sent' => '&#128228;', 'Drafts' => '&#9998;', 'Trash' => '&#128465;']; ?>
        <?php $cur = isset($folder) ? $folder : 'INBOX'; ?>
        <?php foreach ($folders as $name => $icon): ?>
            <a class="wm-folder <?php echo $cur === $name ? 'active' : ''; ?>" href="<?php echo $base; ?>/webmail/inbox?folder=<?php echo urlencode($name); ?>">
                <span><?php echo $icon; ?></span> <?php echo $name; ?>
            </a>
        <?php endforeach; ?>
        <div style="margin-top:14px; border-top:1px solid #eef1f5; padding-top:12px;">
            <a class="wm-link wm-wide" href="<?php echo $base; ?>/webmail/compose" style="display:block; text-align:center;">Write a message</a>
        </div>
    </aside>
    <main class="wm-content">