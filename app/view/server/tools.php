<?php
$tabs = [
    'overview'    => ['Overview', '&#128736;'],
    'terminal'    => ['Terminal', '&#9003;'],
    'login-logs'  => ['Login Logs', '&#128220;'],
    'bandwidth'   => ['Bandwidth', '&#128200;'],
    'disk'        => ['Disk Usage', '&#128190;'],
    'mime'        => ['MIME Types', '&#9881;'],
    'error-pages' => ['Error Pages', '&#128197;'],
    'visitors'    => ['Visitors', '&#128101;'],
    'git'         => ['Git', '&#128241;'],
    'webdisk'     => ['Web Disk', '&#128190;'],
    'imports'     => ['Imports', '&#128229;'],
];
$selected = $selected ?? '';
$bin = $caps['binaries'] ?? [];
?>
<div class="page-head">
    <div>
        <h1><?php echo $tab === 'terminal' ? 'Web Terminal' : 'Server Utilities'; ?></h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;"><?php echo $tab === 'terminal' ? 'Run commands on your server in a safe, audited shell.' : 'Server tools, logs, bandwidth and maintenance utilities.'; ?></p>
    </div>
    <a class="btn btn-secondary" href="<?php echo $base; ?>/status">&#9889; System Status</a>
</div>

<div class="tabs">
    <?php foreach ($tabs as $key => [$label, $icon]): ?>
        <a href="<?php echo $base; ?>/server/<?php echo $key === 'overview' ? '' : $key; ?>" class="<?php echo $tab === $key ? 'active' : ''; ?>"><span class="tab-ico"><?php echo $icon; ?></span> <?php echo $label; ?></a>
    <?php endforeach; ?>
</div>

<?php if (!$caps['linux'] || !$caps['helper']): ?>
<div class="alert">
    Some server utilities need the Linux helper. Run <code>sudo bash deploy/ubuntu/install.sh</code> on the VPS to enable terminal, logs, firewall, mail and hosting operations.
</div>
<?php endif; ?>

<?php if ($tab === 'overview'): ?>
<div class="cp-grid" style="background:#fff;border:1px solid var(--border);border-radius:18px;padding:18px;box-shadow:0 4px 14px color-mix(in srgb, var(--accent-dark) 5%, transparent);">
    <?php foreach ($tabs as $key => [$label, $icon]): if ($key === 'overview') continue; ?>
        <a class="cp-tile" href="<?php echo $base; ?>/server/<?php echo $key; ?>">
            <span class="cp-tile-icon"><?php echo $icon; ?></span>
            <span class="cp-tile-label"><?php echo $label; ?></span>
        </a>
    <?php endforeach; ?>
    <a class="cp-tile" href="<?php echo $base; ?>/logs"><span class="cp-tile-icon">&#128220;</span><span class="cp-tile-label">Error Log</span></a>
    <a class="cp-tile" href="<?php echo $base; ?>/files"><span class="cp-tile-icon">&#128193;</span><span class="cp-tile-label">File Manager</span></a>
    <a class="cp-tile" href="<?php echo $base; ?>/cron"><span class="cp-tile-icon">&#9200;</span><span class="cp-tile-label">Cron Jobs</span></a>
    <a class="cp-tile" href="<?php echo $base; ?>/backups"><span class="cp-tile-icon">&#128190;</span><span class="cp-tile-label">Backups &amp; Restore</span></a>
</div>

<?php elseif ($tab === 'terminal'): ?>
<div class="term-card">
    <div class="term-head">
        <span class="term-dots" aria-hidden="true"><i></i><i></i><i></i></span>
        <span class="term-title">bash &middot; <?php echo e(getenv('PANEL_HOME') ?: '/var/www'); ?></span>
        <span class="term-tags"><span class="term-tag">www-data</span><span class="term-tag">audited</span></span>
    </div>
    <div id="term" class="terminal">Web Control Panel terminal ready.
Type a command below and press Enter. Working directory:
  <?php echo e(getenv('PANEL_HOME') ?: '/var/www'); ?>

</div>
    <div class="term-input-row">
        <span class="term-prompt" aria-hidden="true">$</span>
        <input id="term-cmd" autocomplete="off" placeholder="ls -la /var/www" aria-label="Command">
        <select id="term-cwd" aria-label="Working directory">
            <option value="/var/www">/var/www</option>
            <option value="<?php echo e(dirname(__DIR__, 3)); ?>">panel directory</option>
            <option value="/tmp">/tmp</option>
        </select>
        <button class="btn term-run" id="term-run" onclick="runCommand()">Run</button>
    </div>
</div>
<p class="muted" style="font-size:12px;margin-top:12px;">Disable with <code>PANEL_TERMINAL=0</code> in <code>.env</code>. The terminal has the same privileges as the panel process.</p>

<?php elseif ($tab === 'login-logs'): ?>
<div class="grid" style="margin-bottom:18px;">
    <div class="stat-card"><div class="stat-icon" style="background:#a2484f;">&#9888;</div><div><div class="stat-value"><?php echo number_format($failures['total']); ?></div><div class="stat-label">Failed logins</div></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:#4f8a5f;">&#10004;</div><div><div class="stat-value"><?php echo count($logins); ?></div><div class="stat-label">Recent successful logins</div></div></div>
</div>
<div class="tool-grid">
    <div class="panel">
        <div class="panel-head">&#128683; Top source IPs (failed)</div>
        <div class="panel-body" style="padding:0;">
            <?php if (empty($failures['by_ip'])): ?><div class="empty-state">No failed authentications found in <code>/var/log/auth.log</code>.</div>
            <?php else: ?>
            <table class="data table-compact"><thead><tr><th>IP</th><th class="right">Attempts</th></tr></thead><tbody>
            <?php foreach ($failures['by_ip'] as $ip => $n): ?><tr><td class="mono"><?php echo e($ip); ?></td><td class="right"><?php echo (int)$n; ?></td></tr><?php endforeach; ?>
            </tbody></table>
            <?php endif; ?>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">&#128100; Recent logins</div>
        <div class="panel-body" style="padding:0;">
            <?php if (empty($logins)): ?><div class="empty-state">No accepted logins found.</div>
            <?php else: ?>
            <table class="data table-compact"><thead><tr><th>Time</th><th>User</th><th>Method</th><th>IP</th></tr></thead><tbody>
            <?php foreach ($logins as $l): ?><tr><td class="muted"><?php echo e($l['time']); ?></td><td><?php echo e($l['user']); ?></td><td><?php echo e($l['method']); ?></td><td class="mono"><?php echo e($l['ip']); ?></td></tr><?php endforeach; ?>
            </tbody></table>
            <?php endif; ?>
        </div>
    </div>
</div>
<div class="panel mt">
    <div class="panel-head">&#128220; Failed authentication log</div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($failures['rows'])): ?><div class="empty-state">Nothing to show.</div>
        <?php else: ?>
        <table class="data table-compact"><thead><tr><th>User</th><th>IP</th><th>Line</th></tr></thead><tbody>
        <?php foreach (array_slice($failures['rows'], 0, 60) as $r): ?>
            <tr><td><?php echo e($r['user'] ?: '—'); ?></td><td class="mono"><?php echo e($r['ip'] ?: '—'); ?></td><td class="mono" style="font-size:11.5px;word-break:break-all;"><?php echo e($r['line']); ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($tab === 'bandwidth'): ?>
<div class="grid" style="margin-bottom:18px;">
    <div class="stat-card"><div class="stat-icon" style="background:var(--accent, #3b5648);">&#128200;</div><div><div class="stat-value"><?php echo Host::formatBytes($bandwidth['total']); ?></div><div class="stat-label">Last 30 days</div></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:#4f8a5f;">&#127760;</div><div><div class="stat-value"><?php echo count($bandwidth['domains']); ?></div><div class="stat-label">Domains with logs</div></div></div>
</div>
<div class="tool-grid">
    <div class="panel">
        <div class="panel-head">&#127760; By domain</div>
        <div class="panel-body" style="padding:0;">
            <?php if (empty($bandwidth['domains'])): ?><div class="empty-state">No web server access logs found yet.</div>
            <?php else: $max = max($bandwidth['domains']); ?>
            <table class="data table-compact"><thead><tr><th>Domain</th><th>Transferred</th><th style="width:34%;"></th></tr></thead><tbody>
            <?php foreach ($bandwidth['domains'] as $dom => $bytes): ?>
                <tr><td><?php echo e($dom); ?></td><td><?php echo Host::formatBytes($bytes); ?></td><td><div class="bar"><span style="width:<?php echo $max ? round($bytes / $max * 100) : 0; ?>%"></span></div></td></tr>
            <?php endforeach; ?>
            </tbody></table>
            <?php endif; ?>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">&#128197; Daily totals</div>
        <div class="panel-body" style="padding:0;">
            <?php if (empty($bandwidth['days'])): ?><div class="empty-state">No data for the last 30 days.</div>
            <?php else: $max = max($bandwidth['days']); ?>
            <table class="data table-compact"><thead><tr><th>Day</th><th>Transferred</th><th style="width:34%;"></th></tr></thead><tbody>
            <?php foreach (array_reverse($bandwidth['days'], true) as $day => $bytes): ?>
                <tr><td><?php echo e($day); ?></td><td><?php echo Host::formatBytes($bytes); ?></td><td><div class="bar"><span style="width:<?php echo $max ? round($bytes / $max * 100) : 0; ?>%"></span></div></td></tr>
            <?php endforeach; ?>
            </tbody></table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php elseif ($tab === 'disk'): ?>
<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head">&#128190; Filesystems</div>
    <div class="panel-body" style="padding:0;">
        <table class="data table-compact"><thead><tr><th>Filesystem</th><th>Size</th><th>Used</th><th>Available</th><th>Use%</th><th>Mounted on</th></tr></thead><tbody>
        <?php foreach ($disk['filesystems'] as $r): ?>
            <tr><td class="mono"><?php echo e($r['fs']); ?></td><td><?php echo e($r['size']); ?></td><td><?php echo e($r['used']); ?></td><td><?php echo e($r['avail']); ?></td><td><span class="badge <?php echo (int)$r['pct'] >= 90 ? 'badge-warn' : 'badge-ok'; ?>"><?php echo e($r['pct']); ?></span></td><td><?php echo e($r['mount']); ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </div>
</div>
<div class="tool-grid">
    <div class="panel"><div class="panel-head">&#127760; Websites</div><div class="panel-body" style="padding:0;">
        <?php if (empty($disk['sites'])): ?><div class="empty-state">No sites provisioned.</div><?php else: ?>
        <table class="data table-compact"><thead><tr><th>Domain</th><th class="right">Size</th></tr></thead><tbody>
        <?php foreach ($disk['sites'] as $s): ?><tr><td><?php echo e($s['name']); ?></td><td class="right"><?php echo Host::formatBytes($s['bytes']); ?></td></tr><?php endforeach; ?>
        </tbody></table><?php endif; ?>
    </div></div>
    <div class="panel"><div class="panel-head">&#9993; Mail</div><div class="panel-body" style="padding:0;">
        <?php if (empty($disk['mail'])): ?><div class="empty-state">No mail stores.</div><?php else: ?>
        <table class="data table-compact"><thead><tr><th>Domain</th><th class="right">Size</th></tr></thead><tbody>
        <?php foreach ($disk['mail'] as $s): ?><tr><td><?php echo e($s['name']); ?></td><td class="right"><?php echo Host::formatBytes($s['bytes']); ?></td></tr><?php endforeach; ?>
        </tbody></table><?php endif; ?>
    </div></div>
</div>
<div class="panel mt"><div class="panel-head">&#128451; Databases</div><div class="panel-body" style="padding:0;">
    <?php if (empty($disk['databases'])): ?><div class="empty-state">No databases or MySQL admin access.</div><?php else: ?>
    <table class="data table-compact"><thead><tr><th>Database</th><th class="right">Size</th><th>Users</th></tr></thead><tbody>
    <?php foreach ($disk['databases'] as $db): ?><tr><td class="mono"><?php echo e($db['name']); ?></td><td class="right"><?php echo Host::formatBytes($db['size'] ?? 0); ?></td><td class="muted"><?php echo e(implode(', ', array_map(fn($u) => $u['user'] . '@' . $u['host'], $db['users'] ?? []))); ?></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?>
</div></div>

<?php elseif ($tab === 'mime'): ?>
<div class="tool-grid">
    <div class="panel">
        <div class="panel-head">&#9881; MIME Types (<?php echo number_format($mime['count']); ?> mappings)</div>
        <div class="panel-body">
            <input id="mime-search" placeholder="Search extension or type…" oninput="filterMime()" class="mb">
            <div class="codebox" id="mime-list" style="max-height:460px;">
                <?php foreach ($mime['map'] as $ext => $type): ?>
                    <div data-text="<?php echo e(strtolower($ext . ' ' . $type)); ?>"><strong><?php echo e($ext); ?></strong> &nbsp; <?php echo e($type); ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">Add mapping</div>
        <div class="panel-body">
            <?php if (!$mime['available']): ?><div class="alert err">Could not read <code>/etc/mime.types</code>.</div><?php endif; ?>
            <label for="mime-ext">Extension (without dot)</label><input id="mime-ext" placeholder="webmanifest">
            <label for="mime-type">MIME type</label><input id="mime-type" placeholder="application/manifest+json">
            <div class="mt"><button class="btn btn-primary" onclick="addMime(this)">Add MIME type</button></div>
            <p class="muted" style="font-size:12px;margin-top:12px;">Appends to <code>/etc/mime.types</code> and does not remove existing mappings.</p>
        </div>
    </div>
</div>

<?php elseif ($tab === 'error-pages'): ?>
<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <span>&#128197; Error Pages</span>
        <form method="get" action="<?php echo $base; ?>/server/error-pages" style="display:flex;gap:8px;align-items:center;">
            <select name="domain" onchange="this.form.submit()" style="width:auto;">
                <?php foreach ($domains as $d): ?><option value="<?php echo e($d['name']); ?>" <?php echo $selected === $d['name'] ? 'selected' : ''; ?>><?php echo e($d['name']); ?></option><?php endforeach; ?>
            </select>
        </form>
    </div>
    <div class="panel-body">
        <?php if (!$selected): ?><div class="empty-state">Add a domain first.</div><?php else: ?>
        <div class="tabs" style="margin-bottom:12px;">
            <?php foreach ([403,404,500] as $i => $code): ?><button class="tab-btn <?php echo $i === 0 ? 'active' : ''; ?>" onclick="showErr(<?php echo $code; ?>,this)"><?php echo $code; ?></button><?php endforeach; ?>
        </div>
        <?php foreach ([403,404,500] as $i => $code): ?>
            <div id="err-<?php echo $code; ?>" class="err-pane" style="display:<?php echo $i === 0 ? 'block' : 'none'; ?>;">
                <textarea id="err-html-<?php echo $code; ?>" rows="14" style="font-family:Consolas,monospace;font-size:12.5px;"><?php echo e($pages[$code] ?? ''); ?></textarea>
                <div class="mt"><button class="btn btn-primary" onclick="saveErr(<?php echo $code; ?>,this)">Save <?php echo $code; ?> page</button></div>
            </div>
        <?php endforeach; ?>
        <p class="muted" style="font-size:12px;margin-top:12px;">Saved to <code><?php echo e('/var/www/' . $selected . '/public_html/error_docs/'); ?></code>. The vhost serves these pages for 403/404/500 errors.</p>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($tab === 'visitors'): ?>
<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#128101; Visitors</span>
        <form method="get" action="<?php echo $base; ?>/server/visitors">
            <select name="domain" onchange="this.form.submit()" style="width:auto;">
                <?php foreach ($domains as $d): ?><option value="<?php echo e($d['name']); ?>" <?php echo $selected === $d['name'] ? 'selected' : ''; ?>><?php echo e($d['name']); ?></option><?php endforeach; ?>
            </select>
        </form>
    </div>
    <div class="panel-body">
        <?php if (!$report['available']): ?>
            <div class="empty-state">No access log found for <?php echo e($selected); ?>. Traffic data appears after the domain receives requests.</div>
        <?php else: ?>
        <p class="muted" style="font-size:12px;">Log: <code><?php echo e($report['log']); ?></code> — showing the most recent entries.</p>
        <div class="tool-grid mt">
            <div><h3 style="font-size:14px;margin-bottom:8px;">Top IPs</h3>
                <table class="data table-compact"><tbody><?php foreach ($report['ips'] as $ip => $n): ?><tr><td class="mono"><?php echo e($ip); ?></td><td class="right"><?php echo (int)$n; ?></td></tr><?php endforeach; ?></tbody></table>
            </div>
            <div><h3 style="font-size:14px;margin-bottom:8px;">Top pages</h3>
                <table class="data table-compact"><tbody><?php foreach ($report['pages'] as $p => $n): ?><tr><td class="mono" style="word-break:break-all;"><?php echo e($p); ?></td><td class="right"><?php echo (int)$n; ?></td></tr><?php endforeach; ?></tbody></table>
            </div>
        </div>
        <h3 style="font-size:14px;margin:18px 0 8px;">Latest visits</h3>
        <table class="data table-compact"><thead><tr><th>Time</th><th>IP</th><th>Path</th><th>Status</th><th>Bytes</th></tr></thead><tbody>
        <?php foreach (array_slice($report['visits'], 0, 40) as $v): ?>
            <tr><td class="muted"><?php echo e($v['time']); ?></td><td class="mono"><?php echo e($v['ip']); ?></td><td class="mono"><?php echo e($v['path']); ?></td><td><?php echo (int)$v['status']; ?></td><td><?php echo number_format($v['bytes']); ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($tab === 'git'): ?>
<div class="tool-grid">
    <div class="panel">
        <div class="panel-head">&#128241; Git Repositories</div>
        <div class="panel-body" style="padding:0;">
            <?php if (empty($repos)): ?><div class="empty-state">No repositories yet. Create one on the right, or add a <code>.git</code> directory inside a website root.</div>
            <?php else: ?>
            <table class="data table-compact"><thead><tr><th>Repository</th><th>Branch</th><th>Changes</th><th class="right">Actions</th></tr></thead><tbody>
            <?php foreach ($repos as $r): ?>
                <tr><td><strong><?php echo e($r['name']); ?></strong><div class="muted mono" style="font-size:11px;"><?php echo e($r['path']); ?></div></td>
                <td><?php echo e($r['branch'] ?: '—'); ?></td><td><?php echo (int)$r['changes']; ?></td>
                <td class="right"><button class="btn btn-secondary btn-sm" onclick="showGit(<?php echo htmlspecialchars(json_encode($r['log']), ENT_QUOTES); ?>)">Log</button>
                <button class="btn btn-danger btn-sm" onclick="deleteGit('<?php echo e($r['name']); ?>',this)">Delete</button></td></tr>
            <?php endforeach; ?>
            </tbody></table>
            <?php endif; ?>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">Create repository</div>
        <div class="panel-body">
            <label for="git-name" style="margin-top:0;">Name</label>
            <input id="git-name" placeholder="my-project">
            <div class="mt"><button class="btn btn-primary" onclick="createGit(this)">git init</button></div>
            <p class="muted" style="font-size:12px;margin-top:12px;">Repositories live in <code>/var/www/git/&lt;name&gt;</code> and are owned by <code>www-data</code>.</p>
            <pre id="git-log" class="codebox mt" style="display:none;"></pre>
        </div>
    </div>
</div>

<?php elseif ($tab === 'webdisk'): ?>
<div class="tool-grid">
    <div class="panel">
        <div class="panel-head">&#128190; Web Disk Accounts</div>
        <div class="panel-body" style="padding:0;">
            <?php if (empty($accounts)): ?><div class="empty-state">No Web Disk accounts yet.</div>
            <?php else: ?>
            <table class="data table-compact"><thead><tr><th>User</th><th>Folder</th><th>Size</th><th class="right">Actions</th></tr></thead><tbody>
            <?php foreach ($accounts as $a): ?>
                <tr><td><strong><?php echo e($a['username']); ?></strong></td><td class="mono"><?php echo e($a['path']); ?></td><td><?php echo Host::formatBytes($a['size']); ?></td>
                <td class="right"><button class="btn btn-danger btn-sm" onclick="deleteWebdisk('<?php echo e($a['username']); ?>',this)">Delete</button></td></tr>
            <?php endforeach; ?>
            </tbody></table>
            <?php endif; ?>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">&#128190; Create Web Disk account</div>
        <div class="panel-body wd-form">
            <div class="wd-field">
                <label for="wd-user">Username</label>
                <input id="wd-user" type="text" placeholder="designer" autocomplete="off" spellcheck="false">
                <div class="wd-hint">3 to 32 characters. Use letters, numbers, dot, dash or underscore.</div>
            </div>
            <div class="wd-field">
                <label for="wd-pass">Password</label>
                <div class="wd-pass-wrap">
                    <input type="password" id="wd-pass" placeholder="At least 8 characters" autocomplete="new-password">
                    <button type="button" class="wd-eye" onclick="toggleWdPass(this)" title="Show or hide password" aria-label="Show or hide password">&#128065;</button>
                </div>
                <div class="wd-hint">At least 8 characters.</div>
            </div>
            <button class="btn btn-primary wd-submit" onclick="createWebdisk(this)">Create account</button>
            <div class="wd-conn">
                <div class="wd-conn-title">&#128279; WebDAV URL</div>
                <div class="wd-url">
                    <code id="wd-url"><?php echo e($url); ?></code>
                    <button type="button" class="wd-copy" onclick="copyWdUrl()">Copy</button>
                </div>
                <div class="wd-tips">
                    <div><b>Windows:</b> Map network drive, then paste the URL.</div>
                    <div><b>macOS Finder:</b> Go &rarr; Connect to Server, then paste the URL.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php elseif ($tab === 'imports'): ?>
<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head">&#128229; Import a hosting backup</div>
    <div class="panel-body">
        <p class="muted" style="font-size:13px;margin-bottom:12px;">Upload a full backup from cPanel, DirectAdmin, ISPConfig or Webuzo (<code>.tar.gz</code> / <code>.zip</code>). Files, MySQL dumps and mail are detected automatically.</p>
        <?php if ($source): ?><div class="alert info">Source selected: <strong><?php echo e($source); ?></strong>. Upload the matching backup archive.</div><?php endif; ?>
        <form id="import-upload" onsubmit="return uploadBackup(event)">
            <input type="file" id="import-file" accept=".tar.gz,.tgz,.tar,.zip" required>
            <div class="mt"><button class="btn btn-primary" id="import-upload-btn">Upload &amp; scan</button></div>
        </form>
        <div id="import-preview" class="mt"></div>
    </div>
</div>
<div class="panel">
    <div class="panel-head">&#128220; Import history</div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($histories)): ?><div class="empty-state">No backups uploaded yet.</div>
        <?php else: ?>
        <table class="data table-compact"><thead><tr><th>Session</th><th>Date</th><th>Detected source</th></tr></thead><tbody>
        <?php foreach ($histories as $h): ?><tr><td class="mono"><?php echo e($h['id']); ?></td><td><?php echo e($h['date']); ?></td><td><?php echo e($h['source']); ?></td></tr><?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<script>
async function showErr(code, btn) {
    document.querySelectorAll('.err-pane').forEach(p => p.style.display = 'none');
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    const pane = document.getElementById('err-' + code);
    if (pane) pane.style.display = 'block';
    if (btn) btn.classList.add('active');
}
async function saveErr(code, btn) {
    btn.disabled = true;
    apiRequest('/server/error-page', 'POST', {
        domain: <?php echo json_encode($selected); ?>,
        code: code,
        html: document.getElementById('err-html-' + code).value
    }).then(r => toast(r.message || 'Saved')).catch(e => toast(e.message, 'err')).finally(() => btn.disabled = false);
}
async function filterMime() {
    const q = document.getElementById('mime-search').value.toLowerCase();
    document.querySelectorAll('#mime-list > div').forEach(row => {
        row.style.display = row.dataset.text.includes(q) ? '' : 'none';
    });
}
async function addMime(btn) {
    btn.disabled = true;
    apiRequest('/server/mime', 'POST', {ext: document.getElementById('mime-ext').value, type: document.getElementById('mime-type').value})
        .then(r => { toast(r.message || 'Added'); setTimeout(() => location.reload(), 500); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
async function showGit(log) {
    const el = document.getElementById('git-log');
    el.style.display = 'block';
    el.textContent = log || '(no commits)';
}
async function createGit(btn) {
    btn.disabled = true;
    apiRequest('/server/git', 'POST', {name: document.getElementById('git-name').value})
        .then(r => { toast(r.message || 'Repository created'); setTimeout(() => location.reload(), 500); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
async function deleteGit(name, btn) {
    if (!(await confirmDialog('Delete repository ' + name + '? This removes its files.'))) return;
    btn.disabled = true;
    apiRequest('/server/git', 'DELETE', {name}).then(() => { toast('Deleted'); btn.closest('tr').remove(); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
async function createWebdisk(btn) {
    btn.disabled = true;
    apiRequest('/server/webdisk', 'POST', {username: document.getElementById('wd-user').value, password: document.getElementById('wd-pass').value})
        .then(r => { toast(r.message || 'Created'); setTimeout(() => location.reload(), 500); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
function toggleWdPass(btn) {
    const input = document.getElementById('wd-pass');
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.style.color = show ? 'var(--accent, #3b5648)' : 'var(--muted)';
}
function copyWdUrl() {
    const el = document.getElementById('wd-url');
    if (!el) return;
    const text = el.textContent.trim();
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(() => toast('WebDAV URL copied')).catch(() => toast('Copy failed', 'err'));
    }
}
async function deleteWebdisk(user, btn) {
    if (!(await confirmDialog('Delete Web Disk account ' + user + '? Files are kept.'))) return;
    btn.disabled = true;
    apiRequest('/server/webdisk', 'DELETE', {username: user}).then(() => { toast('Deleted'); btn.closest('tr').remove(); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}

/* ---- terminal ---- */
const term = document.getElementById('term');
function runCommand() {
    const input = document.getElementById('term-cmd');
    const cmd = input.value.trim();
    if (!cmd) return;
    const box = document.getElementById('term');
    box.textContent += '\n$ ' + cmd + '\n';
    box.scrollTop = box.scrollHeight;
    input.value = '';
    document.getElementById('term-run').disabled = true;
    apiRequest('/server/terminal', 'POST', {command: cmd, cwd: document.getElementById('term-cwd').value})
        .then(d => { box.textContent += (d.output || '') + '\n'; box.scrollTop = box.scrollHeight; })
        .catch(e => { box.textContent += 'Error: ' + e.message + '\n'; box.scrollTop = box.scrollHeight; })
        .finally(() => { document.getElementById('term-run').disabled = false; input.focus(); });
}
const termInput = document.getElementById('term-cmd');
if (termInput) termInput.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); runCommand(); } });

/* ---- importer ---- */
function uploadBackup(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('backup', document.getElementById('import-file').files[0]);
    const btn = document.getElementById('import-upload-btn');
    btn.disabled = true;
    fetch(window.BASE_URL + '/api/server/import-upload', {method: 'POST', headers: csrfHeaders(), body: fd})
        .then(r => r.json())
        .then(d => {
            if (!d.success) throw new Error(d.error || 'Upload failed');
            let domainOpts = '<option value="">— do not import files —</option>';
            (d.domains || []).forEach(x => { domainOpts += `<option value="${escapeHtml(x.domain)}">${escapeHtml(x.domain)} → ${escapeHtml(x.path)}</option>`; });
            let sqlOpts = '';
            (d.sql || []).forEach(f => { sqlOpts += `<label style="display:block;font-weight:400;font-size:12px;"><input type="checkbox" class="imp-sql" value="${escapeHtml(f)}" style="width:auto;"> ${escapeHtml(f)}</label>`; });
            document.getElementById('import-preview').innerHTML = `
                <div class="alert ok">Backup scanned: source <strong>${escapeHtml(d.source)}</strong>, ${(d.domains||[]).length} website(s), ${(d.sql||[]).length} SQL dump(s).</div>
                <label>Target domain</label><input id="imp-domain" placeholder="example.com">
                <label>Source website</label><select id="imp-source">${domainOpts}</select>
                <label>Database dumps</label>${sqlOpts || '<span class="muted">None found</span>'}
                <label style="display:flex;align-items:center;gap:8px;font-weight:400;"><input type="checkbox" id="imp-mail" style="width:auto;"> Import mail</label>
                <div class="mt"><button class="btn btn-success" onclick="runImport('${escapeHtml(d.id)}', this)">Run import</button></div>`;
            btn.disabled = false;
        })
        .catch(err => { document.getElementById('import-preview').innerHTML = '<div class="alert err">' + err.message + '</div>'; btn.disabled = false; });
    return false;
}
function runImport(id, btn) {
    btn.disabled = true;
    const sql = Array.from(document.querySelectorAll('.imp-sql:checked')).map(x => x.value);
    const payload = {
        id: id,
        domain: document.getElementById('imp-domain').value,
        source_domain: document.getElementById('imp-source').value,
        mail: document.getElementById('imp-mail').checked,
        sql: sql
    };
    if (!payload.domain) { toast('Enter the target domain', 'err'); btn.disabled = false; return; }
    apiRequest('/server/import-run', 'POST', payload)
        .then(d => {
            if (!d.success) throw new Error(d.error || d.message || 'Import failed');
            toast(d.message || 'Import finished');
            document.getElementById('import-preview').innerHTML = '<div class="alert ok">' + escapeHtml(d.message) + '</div>';
        })
        .catch(e => toast(e.message, 'err')).finally(() => btn.disabled = false);
}
function escapeHtml(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}
</script>
