<?php $section = $section ?? 'overview'; ?>
<div class="page-head">
    <h1>&#128241; Applications</h1>
    <a class="btn btn-secondary" href="<?php echo $base; ?>/apps">All Applications</a>
</div>

<div class="tabs">
    <?php foreach (['overview'=>'Overview','list'=>'List Applications','wordpress'=>'WordPress','softaculous'=>'Softaculous','node'=>'Node.js','backuply'=>'Backuply'] as $key => $label): ?>
        <a href="<?php echo $base; ?>/apps<?php echo $key === 'overview' ? '' : '/' . $key; ?>" class="<?php echo $section === $key ? 'active' : ''; ?>"><?php echo $label; ?></a>
    <?php endforeach; ?>
</div>

<?php if ($section === 'overview'): ?>
<div class="cp-grid" style="background:#fff;border:1px solid var(--border);border-radius:18px;padding:18px;box-shadow:0 4px 14px color-mix(in srgb, var(--accent-dark) 5%, transparent);">
    <?php
    $tiles = [
        ['&#127279;', 'WordPress Manager', '/apps/wordpress'],
        ['&#128640;', 'Softaculous', '/apps/softaculous'],
        ['&#128203;', 'List Applications', '/apps/list'],
        ['&#43;', 'Add Applications', '/apps/list'],
        ['&#128312;', 'Node.js', '/apps/node'],
        ['&#128190;', 'Backuply', '/apps/backuply'],
    ];
    foreach ($tiles as [$icon, $label, $href]): ?>
        <a class="cp-tile" href="<?php echo $base . $href; ?>"><span class="cp-tile-icon"><?php echo $icon; ?></span><span class="cp-tile-label"><?php echo $label; ?></span></a>
    <?php endforeach; ?>
</div>
<div class="panel mt">
    <div class="panel-head">&#9432; What is available</div>
    <div class="panel-body" style="font-size:13px;line-height:1.8;color:var(--muted);">
        <p><strong>WordPress Manager</strong> installs WordPress with WP-CLI, creates a dedicated database and user, and can install the Backuply plugin.</p>
        <p><strong>Node.js</strong> creates a PM2-managed application and a reverse-proxy vhost.</p>
        <p><strong>Laravel</strong> and blank <strong>PHP</strong> applications are available from <a href="<?php echo $base; ?>/apps/list">Add Applications</a>.</p>
        <p><strong>Softaculous</strong> is optional commercial software; the panel detects it if installed and shows its status.</p>
    </div>
</div>

<?php elseif ($section === 'list'): ?>
<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head">&#128203; Installed Applications</div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($apps)): ?><div class="empty-state">No applications found under <code>/var/www/*/public_html</code>.</div>
        <?php else: ?>
        <table class="data"><thead><tr><th>Domain</th><th>Type</th><th>Path</th><th class="right">Size</th></tr></thead><tbody>
        <?php foreach ($apps as $a): ?>
            <tr><td><strong><?php echo e($a['domain']); ?></strong></td><td><span class="badge badge-file"><?php echo e($a['type']); ?></span></td>
            <td class="mono" style="font-size:12px;"><?php echo e($a['path']); ?></td><td class="right"><?php echo Host::formatBytes($a['size']); ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
    </div>
</div>
<div class="panel">
    <div class="panel-head">&#43; Add an Application</div>
    <div class="panel-body">
        <div style="display:grid;grid-template-columns:1fr 1.4fr auto;gap:12px;align-items:end;">
            <div><label style="margin-top:0;">Application</label>
                <select id="app-type"><option value="php">Blank PHP app</option><option value="laravel">Laravel</option></select></div>
            <div><label style="margin-top:0;">Domain</label>
                <select id="app-domain"><?php foreach ($domains as $d): ?><option value="<?php echo e($d['name']); ?>"><?php echo e($d['name']); ?></option><?php endforeach; ?></select></div>
            <button class="btn btn-primary" onclick="installApp(this)">Install</button>
        </div>
        <p class="muted" style="font-size:12px;margin-top:12px;">Blank PHP creates a landing page. Laravel uses Composer when it is installed. For WordPress use the <a href="<?php echo $base; ?>/apps/wordpress">WordPress Manager</a>.</p>
        <div id="app-result" class="mt"></div>
    </div>
</div>

<?php elseif ($section === 'wordpress'): ?>
<div class="grid" style="margin-bottom:18px;">
    <div class="stat-card"><div class="stat-icon" style="background:var(--accent, #3b5648);">&#127279;</div><div><div class="stat-value"><?php echo count($wp); ?></div><div class="stat-label">WordPress sites</div></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:#4f8a5f;">&#128190;</div><div><div class="stat-value"><?php echo count(array_filter($wp, fn($s) => $s['backuply'])); ?></div><div class="stat-label">Backuply protected</div></div></div>
</div>
<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head">&#127279; WordPress Sites</div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($wp)): ?><div class="empty-state">No WordPress installation found. Use the installer below.</div>
        <?php else: ?>
        <table class="data"><thead><tr><th>Site</th><th>Version</th><th>Plugins</th><th class="right">Actions</th></tr></thead><tbody>
        <?php foreach ($wp as $s): ?>
            <tr data-path="<?php echo e($s['path']); ?>">
                <td><strong><?php echo e($s['name']); ?></strong><div class="muted mono" style="font-size:11px;"><?php echo e($s['path']); ?></div></td>
                <td><?php echo e($s['version'] ?: '—'); ?></td>
                <td class="muted" style="font-size:12px;"><?php echo (int)count($s['plugins']); ?> <?php echo $s['backuply'] ? '· <span class="badge badge-ok">Backuply</span>' : ''; ?></td>
                <td class="right" style="white-space:nowrap;">
                    <a class="btn btn-secondary btn-sm" target="_blank" rel="noopener" href="<?php echo e($s['url']); ?>">Visit</a>
                    <button class="btn btn-secondary btn-sm" onclick="wpAction(this,'update-core')">Update core</button>
                    <button class="btn btn-secondary btn-sm" onclick="wpAction(this,'install-backuply')">Install Backuply</button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
    </div>
</div>
<div class="panel">
    <div class="panel-head">&#43; Install WordPress</div>
    <div class="panel-body">
        <?php if (!$caps['binaries']['wp']): ?><div class="alert err">WP-CLI is not installed. Install it with <code>curl -o /usr/local/bin/wp https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar && chmod +x /usr/local/bin/wp</code>.</div><?php endif; ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div><label style="margin-top:0;">Domain</label><select id="wp-domain"><?php foreach ($domains as $d): ?><option value="<?php echo e($d['name']); ?>"><?php echo e($d['name']); ?></option><?php endforeach; ?></select></div>
            <div><label style="margin-top:0;">Subdirectory (optional)</label><input id="wp-path" placeholder="blog"></div>
            <div><label style="margin-top:0;">Site title</label><input id="wp-title" value="My WordPress Site"></div>
            <div><label style="margin-top:0;">Admin email</label><input type="email" id="wp-email" placeholder="admin@example.com"></div>
            <div><label style="margin-top:0;">Admin user</label><input id="wp-user" value="admin"></div>
            <div><label style="margin-top:0;">Admin password</label><input type="password" id="wp-pass" autocomplete="new-password"></div>
        </div>
        <div class="mt"><button class="btn btn-primary" onclick="wpInstall(this)">Install WordPress</button></div>
        <div id="wp-result" class="mt"></div>
    </div>
</div>

<?php elseif ($section === 'softaculous'): ?>
<div class="tool-grid">
    <div class="panel">
        <div class="panel-head">&#128640; Softaculous</div>
        <div class="panel-body">
            <p style="margin-bottom:12px;">
                Status: <?php echo $softaculous['installed'] ? '<span class="badge badge-ok">Installed</span>' : '<span class="badge badge-warn">Not installed</span>'; ?>
            </p>
            <p class="muted" style="font-size:13px;line-height:1.8;">
                Softaculous is commercial software that requires a license from <a href="https://www.softaculous.com/" target="_blank" rel="noopener">softaculous.com</a>. It is not bundled with this panel.
                If you install it under <code>/usr/local/softaculous</code> or <code>/usr/local/enduser</code>, this page detects it.
            </p>
            <p class="muted" style="font-size:13px;line-height:1.8;">The built-in installer covers WordPress, Laravel, PHP and Node.js without a license.</p>
            <div class="mt"><a class="btn btn-primary" href="<?php echo $base; ?>/apps/wordpress">Open built-in installer</a></div>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">&#9432; Compatibility</div>
        <div class="panel-body" style="font-size:13px;line-height:1.8;color:var(--muted);">
            <p>For a licensed Softaculous install on this stack, use their installer and point it at the same web server document roots under <code>/var/www</code>.</p>
            <p>The panel does not modify Softaculous files or licenses.</p>
        </div>
    </div>
</div>

<?php elseif ($section === 'node'): ?>
<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head">&#128312; Node.js Applications</div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($node)): ?><div class="empty-state">No Node.js applications yet.</div>
        <?php else: ?>
        <table class="data"><thead><tr><th>App</th><th>Domain / Port</th><th>PM2</th><th class="right">Actions</th></tr></thead><tbody>
        <?php foreach ($node as $n): ?>
            <tr>
                <td><strong><?php echo e($n['name']); ?></strong><div class="muted mono" style="font-size:11px;"><?php echo e($n['dir']); ?></div></td>
                <td><?php echo e($n['domain']); ?> : <?php echo (int)$n['port']; ?></td>
                <td><?php if ($n['pm2']): ?><span class="status-dot <?php echo ($n['pm2']['status'] ?? '') === 'online' ? 'up' : 'down'; ?>"></span><?php echo e($n['pm2']['status'] ?? 'unknown'); ?> <span class="muted">(<?php echo (int)($n['pm2']['restarts'] ?? 0); ?> restarts)</span><?php else: ?><span class="badge badge-warn">not running</span><?php endif; ?></td>
                <td class="right" style="white-space:nowrap;">
                    <button class="btn btn-secondary btn-sm" onclick="nodeAction('<?php echo e($n['name']); ?>','restart',this)">Restart</button>
                    <button class="btn btn-secondary btn-sm" onclick="nodeAction('<?php echo e($n['name']); ?>','logs',this)">Logs</button>
                    <button class="btn btn-danger btn-sm" onclick="nodeAction('<?php echo e($n['name']); ?>','delete',this)">Delete</button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
    </div>
</div>
<div class="panel">
    <div class="panel-head">&#43; Create Node.js Application</div>
    <div class="panel-body">
        <?php if (!$caps['binaries']['node'] || !$caps['binaries']['pm2']): ?><div class="alert err">Node.js and PM2 must be installed (the Ubuntu installer does this).</div><?php endif; ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
            <div><label style="margin-top:0;">Application name</label><input id="node-name" placeholder="api"></div>
            <div><label style="margin-top:0;">Domain (dedicated)</label><select id="node-domain"><?php foreach ($domains as $d): ?><option value="<?php echo e($d['name']); ?>"><?php echo e($d['name']); ?></option><?php endforeach; ?></select></div>
            <div><label style="margin-top:0;">Start script</label><input id="node-script" value="server.js"></div>
            <div><label style="margin-top:0;">Port</label><input type="number" id="node-port" value="3000" min="1024" max="65535"></div>
        </div>
        <div class="mt"><button class="btn btn-primary" onclick="nodeCreate(this)">Create &amp; start</button></div>
        <p class="muted" style="font-size:12px;margin-top:12px;">Creates <code>/var/www/&lt;domain&gt;/node/&lt;app&gt;</code>, starts it with PM2 and points the domain at <code>127.0.0.1:&lt;port&gt;</code> through a reverse proxy.</p>
        <pre id="node-log" class="codebox mt" style="display:none;"></pre>
    </div>
</div>

<?php elseif ($section === 'backuply'): ?>
<div class="panel">
    <div class="panel-head">&#128190; Backuply — WordPress backups</div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($backuply)): ?><div class="empty-state">No WordPress sites to protect.</div>
        <?php else: ?>
        <table class="data"><thead><tr><th>Site</th><th>Plugin</th><th>Backups</th><th class="right">Actions</th></tr></thead><tbody>
        <?php foreach ($backuply as $b): ?>
            <tr data-path="<?php echo e($b['path']); ?>">
                <td><strong><?php echo e($b['site']); ?></strong></td>
                <td><?php echo $b['installed'] ? '<span class="badge badge-ok">Active</span>' : '<span class="badge badge-warn">Not installed</span>'; ?></td>
                <td><?php echo (int)$b['backups']; ?> <span class="muted">(<?php echo Host::formatBytes($b['size']); ?>)</span></td>
                <td class="right"><button class="btn btn-primary btn-sm" onclick="wpAction(this,'install-backuply')"><?php echo $b['installed'] ? 'Reinstall / activate' : 'Install Backuply'; ?></button></td>
            </tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
    </div>
</div>
<div class="panel mt"><div class="panel-head">&#9432; Backuply</div><div class="panel-body" style="font-size:13px;color:var(--muted);">Backuply is installed from the official WordPress plugin directory using WP-CLI. Backups are stored in <code>wp-content/backuply</code> and can also be downloaded through the plugin's WordPress admin page.</div></div>
<?php endif; ?>

<script>
async function wpInstall(btn) {
    btn.disabled = true;
    document.getElementById('wp-result').innerHTML = '<div class="alert info">Downloading WordPress and creating the database… this can take a minute.</div>';
    apiRequest('/apps/wp-install', 'POST', {
        domain: document.getElementById('wp-domain').value,
        path: document.getElementById('wp-path').value,
        title: document.getElementById('wp-title').value,
        admin_email: document.getElementById('wp-email').value,
        admin_user: document.getElementById('wp-user').value,
        admin_password: document.getElementById('wp-pass').value
    }).then(r => {
        const cls = r.ssl === false ? 'err' : 'ok';
        document.getElementById('wp-result').innerHTML = '<div class="alert ' + cls + '">' + r.message + '<br><a href="' + r.url + '/wp-admin/" target="_blank" rel="noopener">Open WordPress admin</a></div>';
        toast(r.ssl === false ? 'WordPress installed, but SSL failed' : 'WordPress installed', r.ssl === false ? 'warn' : undefined);
    }).catch(e => {
        document.getElementById('wp-result').innerHTML = '<div class="alert err">' + e.message + '</div>';
    }).finally(() => btn.disabled = false);
}
async function wpAction(btn, action) {
    const path = btn.closest('tr').dataset.path;
    if (!(await confirmDialog('Run “' + action + '” on this WordPress site?'))) return;
    btn.disabled = true;
    apiRequest('/apps/wp-action', 'POST', {path: path, action: action})
        .then(r => { toast(r.message || 'Done'); setTimeout(() => location.reload(), 900); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
async function installApp(btn) {
    btn.disabled = true;
    document.getElementById('app-result').innerHTML = '<div class="alert info">Installing…</div>';
    apiRequest('/apps/install', 'POST', {type: document.getElementById('app-type').value, domain: document.getElementById('app-domain').value})
        .then(r => { document.getElementById('app-result').innerHTML = '<div class="alert ok">' + r.message + '</div>'; toast('Installed'); })
        .catch(e => { document.getElementById('app-result').innerHTML = '<div class="alert err">' + e.message + '</div>'; })
        .finally(() => btn.disabled = false);
}
async function nodeCreate(btn) {
    btn.disabled = true;
    apiRequest('/apps/node', 'POST', {
        name: document.getElementById('node-name').value,
        domain: document.getElementById('node-domain').value,
        script: document.getElementById('node-script').value,
        port: document.getElementById('node-port').value
    }).then(r => { toast(r.message || 'Created'); setTimeout(() => location.reload(), 800); })
      .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
async function nodeAction(name, action, btn) {
    if (action === 'delete' && !(await confirmDialog('Stop and remove Node application ' + name + '?'))) return;
    btn.disabled = true;
    apiRequest('/apps/node-action', 'POST', {name: name, action: action})
        .then(r => {
            if (action === 'logs') {
                const el = document.getElementById('node-log');
                if (el) { el.style.display = 'block'; el.textContent = r.message; el.scrollIntoView({behavior:'smooth'}); }
                else toast(r.message, 'ok');
                btn.disabled = false;
            } else { toast(r.message || 'Done'); setTimeout(() => location.reload(), 600); }
        })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
</script>
