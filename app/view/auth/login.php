<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> | Web Control Panel</title>
    <link rel="icon" type="image/svg+xml" href="<?php echo $base; ?>/public/favicon.svg?v=<?php echo PANEL_ASSET_VER; ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo $base; ?>/public/favicon.png?v=<?php echo PANEL_ASSET_VER; ?>">
    <link rel="shortcut icon" href="<?php echo $base; ?>/public/favicon.ico?v=<?php echo PANEL_ASSET_VER; ?>">
    <link rel="stylesheet" href="<?php echo $base; ?>/public/css/main.css?v=<?php echo PANEL_ASSET_VER; ?>">
    <link rel="stylesheet" href="<?php echo $base; ?>/public/css/webmail.css?v=<?php echo PANEL_ASSET_VER; ?>">
</head>
<body class="wm-body">
    <div class="wm-login-wrap">
        <div class="wm-login-card">
            <div class="wm-login-title">
                <span class="brand-icon">&#9881;</span> Control Panel
            </div>
            <p class="wm-login-splash">Sign in to manage this server.</p>
            <?php if ($error): ?>
                <div class="wm-login-error"><?php echo e($error); ?></div>
            <?php endif; ?>
            <form method="post" action="<?php echo $base; ?>/login">
                <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="admin" required autofocus>
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>
                <div style="margin-top:20px;">
                    <button type="submit" class="btn btn-primary btn-block">Sign In</button>
                </div>
            </form>
            <div class="wm-login-hint">
                Use the panel account created during installation.<br>
                Locked out? On the server run: <code>php /var/www/cpanel/bin/panel-passwd admin</code>
            </div>
        </div>
    </div>
</body>
</html>