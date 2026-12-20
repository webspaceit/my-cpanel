<div class="page-head">
    <h1>&#9881; MultiPHP Manager</h1>
</div>

<div class="grid" style="margin-bottom:24px;">
    <div class="stat-card"><div class="stat-icon" style="background:#5f6b5a;">&#128187;</div><div><div class="stat-value"><?php echo e($currentVersion); ?></div><div class="stat-label">Panel PHP</div></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:var(--accent, #3b5648);">&#9654;</div><div><div class="stat-value"><?php echo count($versions); ?></div><div class="stat-label">Installed PHP-FPM versions</div></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:#4f8a5f;">&#127760;</div><div><div class="stat-value"><?php echo count($domains); ?></div><div class="stat-label">Hosted domains</div></div></div>
</div>

<div class="panel" style="margin-bottom:20px;">
    <div class="panel-head">&#127760; PHP Version per Domain</div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($domains)): ?>
            <div class="empty-state">No domains configured.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Domain</th><th>Document Root</th><th>Current PHP</th><th>Change to</th><th class="right"></th></tr></thead>
            <tbody>
            <?php foreach ($domains as $d): $m = $meta[$d['name']] ?? []; ?>
                <tr>
                    <td><strong><?php echo e($d['name']); ?></strong></td>
                    <td class="mono" style="font-size:12px;"><?php echo e($m['docroot'] ?? $d['document_root']); ?></td>
                    <td><?php echo e($m['php'] ?? 'default (' . $currentVersion . ')'); ?></td>
                    <td>
                        <select id="php-<?php echo (int)$d['id']; ?>">
                            <?php foreach ($versions as $ver => $sock): ?>
                                <option value="<?php echo e($ver); ?>" <?php echo ($m['php'] ?? '') === $ver ? 'selected' : ''; ?>>PHP <?php echo e($ver); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td class="right"><button class="btn btn-primary btn-sm" onclick="savePhpVersion(<?php echo (int)$d['id']; ?>, '<?php echo e($d['name']); ?>', this)">Apply</button></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<div class="panel" style="margin-bottom:20px;">
    <div class="panel-head">Installed PHP-FPM versions</div>
    <div class="panel-body" style="padding:0;">
        <table class="data table-compact">
            <thead><tr><th>Version</th><th>FPM socket</th></tr></thead>
            <tbody>
            <?php foreach ($versions as $ver => $sock): ?>
                <tr><td><strong>PHP <?php echo e($ver); ?></strong></td><td class="mono"><?php echo e($sock); ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="panel">
    <div class="panel-head">PHP Version Information</div>
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <tbody>
                <?php
                $info = [
                    'PHP Version'          => PHP_VERSION,
                    'PHP Binary'           => PHP_BINARY,
                    'PHP SAPI'             => PHP_SAPI,
                    'Zend Engine'          => zend_version(),
                    'Thread Safety'        => ZEND_THREAD_SAFE ? 'Enabled' : 'Disabled',
                    'Memory Limit'         => ini_get('memory_limit'),
                    'Max Execution Time'   => ini_get('max_execution_time') . 's',
                    'Upload Max Filesize'  => ini_get('upload_max_filesize'),
                    'Post Max Size'        => ini_get('post_max_size'),
                ];
                foreach ($info as $k => $v): ?>
                <tr><th style="width:40%;font-size:12px;"><?php echo e($k); ?></th><td class="mono"><?php echo e($v); ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="panel mt"><div class="panel-head">&#9432; Notes</div><div class="panel-body" style="font-size:13px;line-height:1.8;color:var(--muted);">
    <p>The panel rewrites the domain's nginx/apache vhost to use the selected PHP-FPM socket, tests the configuration and reloads the web server.</p>
    <p>A domain must be provisioned first (add it from Domains). Changing the version does not alter its files.</p>
    <p>Install additional versions with <code>apt install php8.2-fpm php8.3-fpm</code>; they appear here automatically.</p>
</div></div>

<script>
function savePhpVersion(id, domain, btn) {
    const ver = document.getElementById('php-' + id).value;
    btn.disabled = true;
    apiRequest('/config/multiphp', 'POST', {domain: domain, version: ver})
        .then(r => toast(r.message || 'PHP version applied'))
        .catch(e => toast(e.message, 'err'))
        .finally(() => btn.disabled = false);
}
</script>
