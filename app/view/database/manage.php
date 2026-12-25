<?php
$databases = $databases ?? [];
$error = $error ?? null;
include __DIR__ . '/_service.php';
?>
<div class="page-head">
    <div>
        <h1>&#128451; Manage Databases</h1>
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
            <input type="search" id="dbs-search" class="form-control" placeholder="Search databases..." autocomplete="off">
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
                <span>Results Found : <span id="dbs-found"><?php echo count($databases); ?></span></span>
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
                        <th>Databases</th>
                        <th>Owner</th>
                        <th style="text-align:right;">Options</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($databases)): ?>
                    <tr><td colspan="3" style="text-align:center;color:var(--muted);padding:20px;">No Record Found</td></tr>
                    <?php endif; ?>
                    <?php foreach ($databases as $db): ?>
                    <tr class="dbs-row" data-name="<?php echo e($db['name']); ?>">
                        <td><span class="dbs-dbname"><?php echo e($db['name']); ?></span></td>
                        <td><?php echo $db['owner'] !== '' ? e($db['owner']) : '&mdash;'; ?></td>
                        <td style="text-align:right;white-space:nowrap;">
                            <button type="button" class="dbs-ico" title="Edit Database" onclick="dbEditRow(this)">&#9998;</button>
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

function dbEditRow(btn) {
    var tr = btn.closest('tr');
    var name = tr.dataset.name;
    tr.children[0].innerHTML = '<input type="text" class="dbs-inline" id="dbs-edit-name" value="' + dbsEsc(name) + '">';
    tr.children[2].innerHTML =
        '<button type="button" class="dbs-ico cancel" title="Cancel" onclick="dbCancelRow(this)">&#8630;</button> ' +
        '<button type="button" class="dbs-ico save" title="Change Dbname" onclick="dbSaveRow(this)">&#128190;</button>';
    var inp = document.getElementById('dbs-edit-name');
    if (inp) { inp.focus(); inp.select(); }
}
function dbCancelRow(btn) {
    var tr = btn.closest('tr');
    var name = tr.dataset.name;
    tr.children[0].innerHTML = '<span class="dbs-dbname">' + dbsEsc(name) + '</span>';
    tr.children[2].innerHTML = '<button type="button" class="dbs-ico" title="Edit Database" onclick="dbEditRow(this)">&#9998;</button>';
}
async function dbSaveRow(btn) {
    var tr = btn.closest('tr');
    var oldName = tr.dataset.name;
    var inp = tr.querySelector('.dbs-inline');
    var newName = (inp ? inp.value : '').trim();
    if (!/^[a-zA-Z0-9_]{1,64}$/.test(newName)) {
        toast('Database names may only contain letters, numbers and underscores.', 'warn');
        return;
    }
    if (newName === oldName) { dbCancelRow(btn); return; }
    if (!(await confirmDialog('Rename database "' + oldName + '" to "' + newName + '"? All tables and grants move to the new name.'))) return;
    apiRequest('/database/rename', 'POST', { old: oldName, name: newName })
        .then(function () {
            toast('Database renamed to "' + newName + '".');
            setTimeout(function () { location.reload(); }, 600);
        })
        .catch(function (e) { toast(e.message, 'err'); });
}
</script>
