<?php
$cfg = $privSettings['global'] ?? [];
$formMode = 'global';
?>
<div class="page-head">
    <div>
        <h1>&#128101; Global Reseller Privileges</h1>
    </div>
</div>

<?php require __DIR__ . '/_privileges_form.php'; ?>

<div style="display:flex;justify-content:center;margin:18px 0 8px;">
    <button type="button" class="btn btn-primary" onclick="saveGlobalPrivileges()">Save Settings</button>
</div>

<script>
async function saveGlobalPrivileges() {
    var cfg = collectPrivilegesConfig();
    var rid = +document.getElementById('rp-reseller').value || 0;
    cfg.reseller_id = rid;
    try {
        await rApi('/api/resellers/global-privileges', 'POST', cfg);
        alert('Settings saved.');
        location.reload();
    } catch (e) { alert(e.message); }
}
</script>
