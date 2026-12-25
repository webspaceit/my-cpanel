<?php
$panelUsers = $panelUsers ?? [];
$databases  = $databases ?? [];
$users      = $users ?? [];
$dbMap      = $dbMap ?? [];
$userMap    = $userMap ?? [];
$error      = $error ?? null;
include __DIR__ . '/_service.php';
?>
<div class="page-head">
    <div>
        <h1>&#128451; Database Map Tool</h1>
    </div>
</div>

<?php if ($error): ?>
<div class="panel dbs-err">
    <div class="panel-body">&#9888;&nbsp; MySQL error: <?php echo e($error); ?></div>
</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">Database Map Tool</div>
    <div class="panel-body" style="max-width:620px;">
        <label for="map-user">Panel User</label>
        <select id="map-user" class="form-control">
            <option value="">Select User</option>
            <?php foreach ($panelUsers as $pu): ?>
            <option value="<?php echo e($pu); ?>"><?php echo e($pu); ?></option>
            <?php endforeach; ?>
        </select>

        <label for="map-db" style="margin-top:16px;">Database Names</label>
        <select id="map-db" class="form-control">
            <option value="">Select Database</option>
            <?php foreach ($databases as $db): ?>
            <option value="<?php echo e($db); ?>"><?php echo e($db); ?></option>
            <?php endforeach; ?>
        </select>

        <label for="map-dbuser" style="margin-top:16px;">MySQL Users</label>
        <select id="map-dbuser" class="form-control">
            <option value="">Select MySQL User</option>
            <?php foreach ($users as $u): ?>
            <option value="<?php echo e($u['user'] . '@' . $u['host']); ?>"><?php echo e($u['user'] . '@' . $u['host']); ?></option>
            <?php endforeach; ?>
        </select>

        <p class="dbs-note">
            Maps a database and/or MySQL user to a panel user. The Owner column on the
            Manage Databases and Manage Database Users pages uses these mappings.
        </p>

        <div style="margin-top:18px;">
            <button type="button" class="btn btn-primary" id="map-save" onclick="mapSave()">Save</button>
        </div>
    </div>
</div>

<div class="panel" style="margin-top:18px;">
    <div class="panel-head">Current Mappings</div>
    <div class="panel-body" style="padding:0;overflow-x:auto;">
        <?php if (empty($dbMap) && empty($userMap)): ?>
        <div class="empty-state" style="padding:18px;">No mappings yet.</div>
        <?php else: ?>
        <table class="data" style="width:100%;">
            <thead><tr><th>Type</th><th>Name</th><th>Owner</th></tr></thead>
            <tbody>
                <?php foreach ($dbMap as $dbName => $owner): ?>
                <tr>
                    <td>Database</td>
                    <td style="font-weight:600;"><?php echo e($dbName); ?></td>
                    <td><?php echo e($owner); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php foreach ($userMap as $dbUser => $owner): ?>
                <tr>
                    <td>MySQL User</td>
                    <td style="font-weight:600;"><?php echo e($dbUser); ?></td>
                    <td><?php echo e($owner); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<script>
async function mapSave() {
    var user = document.getElementById('map-user').value;
    var db = document.getElementById('map-db').value;
    var dbuser = document.getElementById('map-dbuser').value;
    if (!user) { toast('Select a panel user.', 'warn'); return; }
    if (!db && !dbuser) { toast('Select a database or a MySQL user.', 'warn'); return; }
    var btn = document.getElementById('map-save');
    btn.disabled = true;
    try {
        await apiRequest('/database/map', 'POST', { user: user, database: db, dbuser: dbuser });
        toast('Mapping saved.');
        setTimeout(function () { location.reload(); }, 600);
    } catch (e) {
        toast(e.message, 'err');
    }
    btn.disabled = false;
}
</script>
