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
    <div class="wm-login-wrap">
        <div class="wm-login-card">
            <div class="wm-login-title">
                <span class="brand-icon">&#128231;</span> Webmail
            </div>
            <p class="wm-login-splash">Sign in to read and send email.</p>
            <?php if ($error): ?>
                <div class="wm-login-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="post" action="<?php echo $base; ?>/webmail">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($defaultEmail); ?>" placeholder="user@example.com" required autofocus>
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>
                <div style="margin-top:20px;">
                    <button type="submit" class="btn btn-primary btn-block">Sign In</button>
                </div>
            </form>
            <div class="wm-login-hint">
                <strong>Demo account:</strong> admin@cpanel.local / admin123
            </div>
        </div>
    </div>
</body>
</html>