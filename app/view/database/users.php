<?php
$users = $users ?? [];
$error = $error ?? null;
include __DIR__ . '/_service.php';
?>
<div class="page-head">
    <div>
        <h1>&#128101; Manage Database Users</h1>
    </div>
    <button type="button" class="btn btn-secondary" title="Search" onclick="dbsToggleSearch()">&#128269; Search</button>
</div>

<?php if ($error): ?>
<div class="panel dbs-err">
    <div class="panel-body">&#9888;&nbsp; MySQL error: <?php echo e($error); ?></div>
</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-body">
        <div class="dbs-search-row" id="dbs-search-row">
            <input type="search" id="dbs-search" class="form-control" placeholder="Search users..." autocomplete="off">
        </div>

        <div class="dbs-toolbar">
            <div class="dbs-toolbar-left">
                <span>Entries Per Page</span>
                <select id="dbs-per" class="dbs-per form-control">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50" selected>50</option>
                    <option value="100">100</option>
                </select>
                <span>Results Found : <span id="dbs-found"><?php echo count($users); ?></span></span>
            </div>
            <div class="dbs-toolbar-right">
                <span id="dbs-pageinfo">Page 1 of 1</span>
                <input type="text" id="dbs-jump" class="dbs-jump form-control" inputmode="numeric" aria-label="Page number">
                <button type="button" class="btn btn-secondary btn-sm" id="dbs-go">Go</button>
            </div>
        </div>

        <div style="overflow-x:auto;">
            <table class="data" id="dbs-table" style="width:100%;">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Owner</th>
                        <th>Host</th>
                        <th style="text-align:right;">Options</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                    <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:20px;">No Record Found</td></tr>
                    <?php endif; ?>
                    <?php foreach ($users as $u): ?>
                    <tr class="dbs-row" data-user="<?php echo e($u['user']); ?>" data-host="<?php echo e($u['host']); ?>">
                        <td><span class="dbs-uname"><?php echo e($u['user']); ?></span></td>
                        <td><?php echo $u['owner'] !== '' ? e($u['owner']) : '&mdash;'; ?></td>
                        <td><?php echo e($u['host']); ?></td>
                        <td style="text-align:right;white-space:nowrap;">
                            <button type="button" class="dbs-ico" title="Edit User" onclick="duEditRow(this)">&#9998;</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
dbsPager({ table: '#dbs-table', per: '#dbs-per', found: '#dbs-found', info: '#dbs-pageinfo', jump: '#dbs-jump', go: '#dbs-go', search: '#dbs-search' });

function duEditRow(btn) {
    var tr = btn.closest('tr');
    var user = tr.dataset.user;
    tr.children[0].innerHTML =
        '<div class="dbs-user-edit">' +
            '<input type="text" class="dbs-inline dbs-edit-user" value="' + dbsEsc(user) + '">' +
            '<div class="dbs-pwline"><span>New Password :</span>' +
            '<input type="password" class="dbs-edit-pass" autocomplete="new-password" placeholder="leave blank to keep"></div>' +
        '</div>';
    tr.children[3].innerHTML =
        '<button type="button" class="dbs-ico cancel" title="Cancel" onclick="duCancelRow(this)">&#8630;</button> ' +
        '<button type="button" class="dbs-ico save" title="Save" onclick="duSaveRow(this)">&#128190;</button>';
    var inp = tr.querySelector('.dbs-edit-user');
    if (inp) { inp.focus(); inp.select(); }
}
function duCancelRow(btn) {
    var tr = btn.closest('tr');
    var user = tr.dataset.user;
    tr.children[0].innerHTML = '<span class="dbs-uname">' + dbsEsc(user) + '</span>';
    tr.children[3].innerHTML = '<button type="button" class="dbs-ico" title="Edit User" onclick="duEditRow(this)">&#9998;</button>';
}
async function duSaveRow(btn) {
    var tr = btn.closest('tr');
    var user = tr.dataset.user, host = tr.dataset.host;
    var nu = tr.querySelector('.dbs-edit-user').value.trim();
    var np = tr.querySelector('.dbs-edit-pass').value;
    if (nu === '') nu = user;
    if (!/^[a-zA-Z0-9_]{1,32}$/.test(nu)) {
        toast('User names may only contain letters, numbers and underscores.', 'warn');
        return;
    }
    if (np !== '' && np.length < 8) {
        toast('Password must be at least 8 characters.', 'warn');
        return;
    }
    if (nu === user && np === '') { duCancelRow(btn); return; }
    if (nu !== user && !(await confirmDialog('Rename MySQL user "' + user + '@' + host + '" to "' + nu + '"?'))) return;
    apiRequest('/database/user-update', 'POST', { user: user, host: host, new_user: nu, new_password: np })
        .then(function () {
            toast('MySQL user updated.');
            setTimeout(function () { location.reload(); }, 600);
        })
        .catch(function (e) { toast(e.message, 'err'); });
}
</script>
