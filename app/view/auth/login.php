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
</head>
<body class="pl-body">
    <div class="pl-wrap">
        <div class="pl-card">
            <aside class="pl-side">
                <div class="pl-brand">
                    <img class="pl-logo" src="<?php echo $base; ?>/public/favicon.svg?v=<?php echo PANEL_ASSET_VER; ?>" alt="">
                    <span>Web Control Panel</span>
                </div>
                <div class="pl-side-main">
                    <div class="pl-kicker">Hosting made simple</div>
                    <h1>All your hosting tools in one place.</h1>
                    <ul class="pl-feats">
                        <li>
                            <span class="pl-feat-ico">&#127760;</span>
                            <span><b>Websites and domains</b>Manage sites, DNS and SSL certificates.</span>
                        </li>
                        <li>
                            <span class="pl-feat-ico">&#9993;</span>
                            <span><b>Email and files</b>Create mailboxes, FTP accounts and Web Disk.</span>
                        </li>
                        <li>
                            <span class="pl-feat-ico">&#9889;</span>
                            <span><b>Server control</b>Check status, logs, backups and settings.</span>
                        </li>
                    </ul>
                </div>
                <div class="pl-side-foot">&#128274; Secure sign-in for your server</div>
            </aside>
            <section class="pl-pane">
                <h2>Sign in</h2>
                <p class="pl-sub">Use your panel username and password.</p>
                <?php if ($error): ?>
                    <div class="wm-login-error"><?php echo e($error); ?></div>
                <?php endif; ?>
                <form method="post" action="<?php echo $base; ?>/login" class="pl-form">
                    <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">
                    <label for="username">Username</label>
                    <div class="pl-input">
                        <span class="pl-input-ico" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                        </span>
                        <input type="text" id="username" name="username" placeholder="admin" autocomplete="username" required autofocus>
                    </div>
                    <label for="password">Password</label>
                    <div class="pl-input pl-pass">
                        <span class="pl-input-ico" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                        </span>
                        <input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
                        <button type="button" class="pl-eye" onclick="toggleLoginPass(this)" title="Show or hide password" aria-label="Show or hide password">&#128065;</button>
                    </div>
                    <button type="submit" class="pl-submit">Sign in</button>
                </form>
                <div class="pl-help">
                    Use the panel account created during installation. If you are locked out, run this on the server:<br>
                    <code>php /var/www/cpanel/bin/panel-passwd admin</code>
                </div>
            </section>
        </div>
    </div>
    <script>
    function toggleLoginPass(btn) {
        var input = document.getElementById('password');
        if (!input) return;
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.classList.toggle('is-on', show);
    }
    </script>
</body>
</html>
