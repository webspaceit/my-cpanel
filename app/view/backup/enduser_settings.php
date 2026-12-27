<?php
$settings = $settings ?? ['enabled' => true, 'allow_restore' => true, 'allow_download' => true];
?>
<div class="page-head">
    <div>
        <h1>&#9881; Enduser Backup Settings</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Control what non-admin panel users can do in Backup &amp; Restore.</p>
    </div>
</div>

<div class="panel">
    <div class="panel-head">Enduser Backup Settings</div>
    <div class="panel-body" style="max-width:620px;">
        <label style="display:flex;align-items:center;gap:10px;margin:0 0 14px;font-weight:400;font-size:13.5px;">
            <input type="checkbox" id="eu-enabled" <?php echo !empty($settings['enabled']) ? 'checked' : ''; ?> style="width:auto;">
            Enable Backup &amp; Restore for enduser accounts
        </label>
        <label style="display:flex;align-items:center;gap:10px;margin:0 0 14px;font-weight:400;font-size:13.5px;">
            <input type="checkbox" id="eu-restore" <?php echo !empty($settings['allow_restore']) ? 'checked' : ''; ?> style="width:auto;">
            Allow endusers to restore databases and mail data
        </label>
        <label style="display:flex;align-items:center;gap:10px;margin:0 0 14px;font-weight:400;font-size:13.5px;">
            <input type="checkbox" id="eu-download" <?php echo !empty($settings['allow_download']) ? 'checked' : ''; ?> style="width:auto;">
            Allow endusers to download backup archives
        </label>

        <p style="font-size:12.5px;color:var(--muted);line-height:1.6;margin-bottom:16px;">
            Admin accounts always have full access to Backup &amp; Restore.
            When enduser access is disabled, non-admin users see a message instead of the backup pages.
        </p>

        <button type="button" class="btn btn-primary" id="eu-save" onclick="saveEnduserSettings()">Save Settings</button>
    </div>
</div>

<script>
async function saveEnduserSettings() {
    const btn = document.getElementById('eu-save');
    btn.disabled = true;
    try {
        await apiRequest('/backups/enduser-settings', 'POST', {
            enabled: document.getElementById('eu-enabled').checked,
            allow_restore: document.getElementById('eu-restore').checked,
            allow_download: document.getElementById('eu-download').checked
        });
        toast('Enduser backup settings saved');
    } catch (e) {
        toast(e.message, 'err');
    }
    btn.disabled = false;
}
</script>
