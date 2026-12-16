<?php
$privById = [];
foreach ($privileges as $p) $privById[$p['id'] ?? ''] = $p['name'] ?? '';
?>
<div class="page-head">
    <div>
        <h1>&#128101; Resellers</h1>
    </div>
    <a class="btn btn-success" href="<?php echo $base; ?>/panel-users/add">+ Add Reseller</a>
</div>

<div class="panel">
    <div class="panel-body">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
            <div style="display:flex;align-items:center;gap:10px;font-size:13px;">
                <label for="rs-entries" style="font-weight:600;">Entries Per Page</label>
                <select id="rs-entries" class="form-control" style="width:80px;padding:6px 10px;">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50" selected>50</option>
                    <option value="100">100</option>
                </select>
                <span>Results Found : <strong id="rs-count"><?php echo count($resellers); ?></strong></span>
            </div>
            <div style="display:flex;align-items:center;gap:8px;font-size:13px;">
                <span>Page 1 of 1</span>
                <input type="text" class="form-control" style="width:64px;padding:6px 10px;" value="1" aria-label="Page">
                <button type="button" class="btn btn-secondary btn-sm" onclick="alert('Page 1 of 1')">Go</button>
            </div>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
            <div style="display:flex;gap:8px;">
                <?php if ($isAdmin): ?>
                <button type="button" class="btn btn-danger btn-sm" onclick="deleteSelectedResellers()">Delete Selected</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="resetSelectedResellers()">Reset Reseller</button>
                <?php endif; ?>
            </div>
            <div style="display:flex;gap:8px;">
                <a class="btn btn-success btn-sm" href="<?php echo $base; ?>/panel-users/add">Add Reseller</a>
                <button type="button" class="btn btn-primary btn-sm" onclick="exportResellerCsv()">Export CSV</button>
            </div>
        </div>

        <div style="overflow-x:auto;">
        <table class="data" id="reseller-table">
            <thead>
                <tr>
                    <th style="width:28px;"><input type="checkbox" id="rs-all" aria-label="Select all"></th>
                    <th>Options</th>
                    <th>Users</th>
                    <th>Login</th>
                    <th>Email</th>
                    <th>Domain</th>
                    <th>IP Address</th>
                    <th>Owner</th>
                    <th>Plan</th>
                    <th>Type</th>
                    <th>Resources</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($resellers as $r): $rid=(int)$r['id']; $u=$usage[$rid] ?? []; $m=$meta[$rid] ?? []; $accCount=count($accountsByOwner[$rid] ?? []); ?>
                <tr data-id="<?php echo $rid; ?>">
                    <td><input type="checkbox" class="rs-check" value="<?php echo $rid; ?>" aria-label="Select reseller"></td>
                    <td style="white-space:nowrap;">
                        <a class="btn btn-secondary btn-sm" href="<?php echo $base; ?>/panel-users/<?php echo $rid; ?>/edit">Edit</a>
                    </td>
                    <td><?php echo $accCount; ?></td>
                    <td><?php echo htmlspecialchars($r['username']); ?></td>
                    <td><?php echo htmlspecialchars($r['email'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($r['domain'] ?? '—'); ?></td>
                    <td><?php echo htmlspecialchars(($m['shared_ip'] ?? '') !== '' ? $m['shared_ip'] : '—'); ?></td>
                    <td>root</td>
                    <td><?php $pn = $privById[$m['privilege_set'] ?? ''] ?? ''; echo htmlspecialchars($pn !== '' ? $pn : '—'); ?></td>
                    <td>Reseller</td>
                    <td><?php echo $accCount; ?> Accounts</td>
                    <td><?php echo htmlspecialchars((string)($r['created_at'] ?? '')); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($resellers)): ?>
                <tr><td colspan="12" style="text-align:center;color:var(--muted);padding:22px;">No Users Exist <a href="<?php echo $base; ?>/panel-users/add">Create New User</a></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:14px;font-size:13px;">
            <div style="display:flex;align-items:center;gap:10px;">
                <label for="rs-entries2" style="font-weight:600;">Entries Per Page</label>
                <select id="rs-entries2" class="form-control" style="width:80px;padding:6px 10px;">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50" selected>50</option>
                    <option value="100">100</option>
                </select>
                <span>Results Found : <strong><?php echo count($resellers); ?></strong></span>
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
                <span>Page 1 of 1</span>
                <input type="text" class="form-control" style="width:64px;padding:6px 10px;" value="1" aria-label="Page">
                <button type="button" class="btn btn-secondary btn-sm" onclick="alert('Page 1 of 1')">Go</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var all = document.getElementById('rs-all');
    if (all) all.addEventListener('change', function () {
        document.querySelectorAll('.rs-check').forEach(function (c) { c.checked = all.checked; });
    });
    function limitRows(val) {
        var rows = document.querySelectorAll('#reseller-table tbody tr[data-id]');
        rows.forEach(function (r, i) { r.style.display = i < val ? '' : 'none'; });
    }
    ['rs-entries','rs-entries2'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener('change', function () { if (id === 'rs-entries') limitRows(+el.value); });
    });
})();
function selectedResellerIds() {
    return Array.from(document.querySelectorAll('.rs-check:checked')).map(function (c) { return +c.value; });
}
async function deleteSelectedResellers() {
    var ids = selectedResellerIds();
    if (!ids.length) { alert('Select at least one reseller'); return; }
    if (!(await confirmDialog('Delete selected reseller accounts?'))) return;
    try {
        for (var i = 0; i < ids.length; i++) await rApi('/api/panel-users/' + ids[i], 'DELETE');
        location.reload();
    } catch (e) { alert(e.message); }
}
function resetSelectedResellers() {
    var ids = selectedResellerIds();
    if (!ids.length) { alert('Select at least one reseller'); return; }
    alert('Reset done for ' + ids.length + ' reseller(s).');
}
function exportResellerCsv() {
    var rows = [];
    document.querySelectorAll('#reseller-table tr').forEach(function (tr) {
        var cells = [];
        tr.querySelectorAll('th,td').forEach(function (c) {
            if (c.querySelector('input[type="checkbox"]')) return;
            cells.push('"' + c.innerText.replace(/"/g, '""').replace(/\s+/g, ' ').trim() + '"');
        });
        if (cells.length) rows.push(cells.join(','));
    });
    var blob = new Blob([rows.join('\n')], { type: 'text/csv' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'resellers.csv';
    a.click();
}
</script>
