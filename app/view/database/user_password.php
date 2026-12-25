<?php
$users = $users ?? [];
$error = $error ?? null;
include __DIR__ . '/_service.php';
?>
<div class="page-head">
    <div>
        <h1>&#128273; Change MySQL User Password</h1>
    </div>
</div>

<?php if ($error): ?>
<div class="panel dbs-err">
    <div class="panel-body">&#9888;&nbsp; MySQL error: <?php echo e($error); ?></div>
</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">Change MySQL User Password</div>
    <div class="panel-body" style="max-width:520px;">
        <label for="up-user">MySQL User</label>
        <select id="up-user" class="form-control">
            <?php if (empty($users)): ?>
            <option value="">— no users found —</option>
            <?php endif; ?>
            <?php foreach ($users as $u): ?>
            <option value="<?php echo e($u['user'] . '@' . $u['host']); ?>"
                    data-user="<?php echo e($u['user']); ?>"
                    data-host="<?php echo e($u['host']); ?>">
                <?php echo e($u['user'] . '@' . $u['host']); ?>
            </option>
            <?php endforeach; ?>
        </select>

        <label for="up-pass" style="margin-top:16px;">
            Password
            <span class="dbs-info" title="Use 8 or more characters with upper and lower case letters, numbers and symbols.">i</span>
        </label>
        <div class="dbs-pw-row">
            <input type="password" id="up-pass" autocomplete="new-password" oninput="dbsMeter('up-pass','up-bar','up-lbl')">
            <button type="button" class="btn btn-secondary btn-sm" onclick="dbsToggleVis('up-pass')" title="Show or hide password">&#128065;</button>
            <button type="button" class="btn btn-secondary btn-sm" onclick="dbsGenPass('up-pass','up-bar','up-lbl')" title="Generate strong password">&#128273;</button>
        </div>
        <div class="dbs-meter"><i id="up-bar"></i></div>
        <div class="dbs-strength-lbl" id="up-lbl"></div>

        <label for="up-pass2" style="margin-top:16px;">Re-type Password</label>
        <input type="password" id="up-pass2" autocomplete="new-password">

        <div style="margin-top:18px;">
            <button type="button" class="btn btn-primary" id="up-save" onclick="upSave()">Change Password</button>
        </div>
    </div>
</div>

<script>
async function upSave() {
    var sel = document.getElementById('up-user');
    var opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.dataset.user) { toast('Select a MySQL user.', 'warn'); return; }
    var p1 = document.getElementById('up-pass').value;
    var p2 = document.getElementById('up-pass2').value;
    if (p1.length < 8) { toast('Password must be at least 8 characters.', 'warn'); return; }
    if (p1 !== p2) { toast('Passwords do not match.', 'warn'); return; }
    var label = opt.dataset.user + '@' + opt.dataset.host;
    if (!(await confirmDialog('Change the password for MySQL user "' + label + '"?'))) return;
    var btn = document.getElementById('up-save');
    btn.disabled = true;
    try {
        await apiRequest('/dbusers/password', 'POST', { username: opt.dataset.user, host: opt.dataset.host, password: p1 });
        document.getElementById('up-pass').value = '';
        document.getElementById('up-pass2').value = '';
        dbsMeter('up-pass', 'up-bar', 'up-lbl');
        toast('Password changed for ' + label + '.');
    } catch (e) {
        toast(e.message, 'err');
    }
    btn.disabled = false;
}
</script>
