<div class="page-head">
    <h1>&#128221; PHP INI Editor</h1>
</div>

<div class="panel" style="margin-bottom:20px;">
    <div class="panel-head">&#9432; About PHP INI Editor</div>
    <div class="panel-body" style="font-size:14px;line-height:1.8;">
        <p>Override PHP settings for your account by writing to <code>.user.ini</code> in the project root.</p>
        <p style="color:var(--muted);margin-top:6px;">Changes take effect after PHP's <code>user_ini.cache_ttl</code> expires (default 5 minutes) or immediately on next request.</p>
    </div>
</div>

<div class="panel">
    <div class="panel-head">PHP Settings</div>
    <div class="panel-body" style="padding:0;">
        <table class="data" id="ini-table">
            <thead>
                <tr>
                    <th>Setting</th>
                    <th>Current Value</th>
                    <th>Override Value</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($iniKeys as $key): ?>
                <tr>
                    <td style="font-family:monospace;font-weight:600;font-size:13px;"><?php echo htmlspecialchars($key); ?></td>
                    <td style="font-size:13px;color:var(--muted);">
                        <?php echo htmlspecialchars($current[$key] !== '' && $current[$key] !== false ? $current[$key] : '(not set)'); ?>
                    </td>
                    <td>
                        <input type="text" class="ini-input"
                               data-key="<?php echo htmlspecialchars($key, ENT_QUOTES); ?>"
                               value="<?php echo htmlspecialchars($current[$key] ?? ''); ?>"
                               style="width:100%;max-width:240px;"
                               placeholder="e.g. 256M">
                    </td>
                    <td style="text-align:right;">
                        <button class="btn btn-primary btn-sm" onclick="saveIni(this)">Save</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="panel">
    <div class="panel-head">Current .user.ini Contents</div>
    <div class="panel-body">
        <?php
        $iniFile = dirname(__DIR__, 3) . '/.user.ini';
        $iniContent = is_file($iniFile) ? htmlspecialchars(file_get_contents($iniFile)) : '(no .user.ini file yet)';
        ?>
        <pre style="background:#f6f8fa;border:1px solid var(--border);border-radius:6px;padding:12px;font-size:13px;white-space:pre-wrap;min-height:60px;"><?php echo $iniContent; ?></pre>
    </div>
</div>

<script>
function saveIni(btn) {
    const row = btn.closest('tr');
    const inp = row.querySelector('.ini-input');
    const key = inp.dataset.key;
    const val = inp.value.trim();

    btn.disabled = true; btn.textContent = '…';
    apiRequest('/config/php-editor', 'POST', { key, value: val })
        .then(() => { toast('Saved: ' + key + ' = ' + (val || '(cleared)')); btn.disabled = false; btn.textContent = 'Save'; })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; btn.textContent = 'Save'; });
}
</script>
