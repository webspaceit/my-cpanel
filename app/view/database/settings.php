<?php
$settings = $settings ?? ['host' => 'localhost', 'port' => 3306, 'user' => 'root', 'additional_hosts' => []];
$hosts = $settings['additional_hosts'] ?? [];
include __DIR__ . '/_service.php';
?>
<div class="page-head">
    <div>
        <h1>&#9881; MySQL Settings</h1>
    </div>
</div>

<?php if (empty($hosts)): ?>
<div class="dbs-banner off">
    Remote MySQL connection is currently Disabled. No Remote MySQL Host set.
</div>
<?php else: ?>
<div class="dbs-banner on">
    Remote MySQL connection is currently Enabled. Allowed hosts: <?php echo e(implode(', ', $hosts)); ?>.
    <a href="<?php echo $base; ?>/databases/access-hosts">Edit hosts</a>
</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">MySQL Settings</div>
    <div class="panel-body" style="max-width:560px;">
        <label for="ms-host">Host</label>
        <input type="text" id="ms-host" class="form-control" value="<?php echo e($settings['host']); ?>" autocomplete="off">

        <label for="ms-user" style="margin-top:16px;">MySQL Super User</label>
        <input type="text" id="ms-user" class="form-control" value="<?php echo e($settings['user']); ?>" autocomplete="off">

        <label for="ms-port" style="margin-top:16px;">Port</label>
        <input type="number" id="ms-port" class="form-control" value="<?php echo (int)$settings['port']; ?>" min="1" max="65535" autocomplete="off">

        <label for="ms-pass" style="margin-top:16px;">Password</label>
        <div class="dbs-pw-row">
            <input type="password" id="ms-pass" placeholder="Leave blank to keep current password" autocomplete="new-password">
            <button type="button" class="btn btn-secondary btn-sm" onclick="dbsToggleVis('ms-pass')" title="Show or hide password">&#128065;</button>
        </div>
        <p class="dbs-note">
            These are the MySQL administrator credentials the panel uses to manage databases.
            The panel tests the connection before saving.
        </p>

        <div style="margin-top:18px;">
            <button type="button" class="btn btn-primary" id="ms-save" onclick="msSave()">Save Settings</button>
        </div>
    </div>
</div>

<script>
async function msSave() {
    var host = document.getElementById('ms-host').value.trim();
    var user = document.getElementById('ms-user').value.trim();
    var port = parseInt(document.getElementById('ms-port').value, 10);
    var pass = document.getElementById('ms-pass').value;
    if (!host) { toast('Host is required.', 'warn'); return; }
    if (!port || port < 1 || port > 65535) { toast('Port must be between 1 and 65535.', 'warn'); return; }
    if (!user) { toast('MySQL Super User is required.', 'warn'); return; }
    var btn = document.getElementById('ms-save');
    btn.disabled = true;
    try {
        await apiRequest('/database/settings', 'POST', { host: host, user: user, port: port, password: pass });
        document.getElementById('ms-pass').value = '';
        toast('MySQL settings saved.');
    } catch (e) {
        toast(e.message, 'err');
    }
    btn.disabled = false;
}
</script>
