<?php
$settings = $settings ?? ['retention' => 0];
$backupDir = $backupDir ?? '';
?>
<div class="page-head">
    <div>
        <h1>&#9881; Backuply Settings</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Backup storage and retention settings.</p>
    </div>
</div>

<div class="panel">
    <div class="panel-head">Backup Settings</div>
    <div class="panel-body" style="max-width:560px;">
        <label for="bs-dir" style="margin-top:0;">Backup Directory</label>
        <input type="text" id="bs-dir" value="<?php echo e($backupDir); ?>" readonly style="width:100%;background:#f7f8f5;">
        <div class="form-hint">All backup archives are stored in this folder.</div>

        <label for="bs-retention">Backups to retain</label>
        <input type="number" id="bs-retention" min="0" max="365" value="<?php echo (int)($settings['retention'] ?? 0); ?>" style="width:100%;">
        <div class="form-hint">0 = keep all backups. When a new backup is created, older backups above this count are removed.</div>

        <div style="margin-top:18px;">
            <button type="button" class="btn btn-primary" id="bs-save" onclick="saveBackuplySettings()">Save Settings</button>
        </div>
    </div>
</div>

<script>
async function saveBackuplySettings() {
    const val = parseInt(document.getElementById('bs-retention').value, 10);
    if (isNaN(val) || val < 0 || val > 365) { toast('Enter a number from 0 to 365', 'warn'); return; }
    const btn = document.getElementById('bs-save');
    btn.disabled = true;
    try {
        await apiRequest('/backups/settings', 'POST', { retention: val });
        toast('Backuply settings saved');
    } catch (e) {
        toast(e.message, 'err');
    }
    btn.disabled = false;
}
</script>
