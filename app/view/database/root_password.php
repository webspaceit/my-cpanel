<?php
$adminUser = $adminUser ?? 'root';
include __DIR__ . '/_service.php';
?>
<div class="page-head">
    <div>
        <h1>&#128273; Change MYSQL Root Password</h1>
    </div>
</div>

<div class="panel">
    <div class="panel-head">Change MYSQL Root Password</div>
    <div class="panel-body" style="max-width:520px;">
        <label for="rp-pass">
            New Password
            <span class="dbs-info" title="Use 8 or more characters with upper and lower case letters, numbers and symbols.">i</span>
        </label>
        <div class="dbs-pw-row">
            <input type="password" id="rp-pass" autocomplete="new-password" oninput="dbsMeter('rp-pass','rp-bar','rp-lbl')">
            <button type="button" class="btn btn-secondary btn-sm" onclick="dbsToggleVis('rp-pass')" title="Show or hide password">&#128065;</button>
            <button type="button" class="btn btn-secondary btn-sm" onclick="dbsGenPass('rp-pass','rp-bar','rp-lbl')" title="Generate strong password">&#128273;</button>
        </div>
        <div class="dbs-meter"><i id="rp-bar"></i></div>
        <div class="dbs-strength-lbl" id="rp-lbl"></div>

        <label for="rp-pass2" style="margin-top:16px;">Retype New Password</label>
        <input type="password" id="rp-pass2" autocomplete="new-password">

        <p class="dbs-note">
            This changes the password of the MySQL administrator account
            <strong><?php echo e($adminUser); ?></strong> used by the panel.
            The new password is also saved in the panel MySQL settings.
        </p>

        <div style="margin-top:18px;">
            <button type="button" class="btn btn-primary" id="rp-save" onclick="rpSave()">Change Password</button>
        </div>
    </div>
</div>

<script>
async function rpSave() {
    var p1 = document.getElementById('rp-pass').value;
    var p2 = document.getElementById('rp-pass2').value;
    if (p1.length < 8) { toast('Password must be at least 8 characters.', 'warn'); return; }
    if (p1 !== p2) { toast('Passwords do not match.', 'warn'); return; }
    if (!(await confirmDialog('Change the MySQL administrator password for <?php echo e($adminUser); ?>?'))) return;
    var btn = document.getElementById('rp-save');
    btn.disabled = true;
    try {
        await apiRequest('/database/root-password', 'POST', { password: p1, confirm: p2 });
        document.getElementById('rp-pass').value = '';
        document.getElementById('rp-pass2').value = '';
        dbsMeter('rp-pass', 'rp-bar', 'rp-lbl');
        toast('MySQL password changed.');
    } catch (e) {
        toast(e.message, 'err');
    }
    btn.disabled = false;
}
</script>
