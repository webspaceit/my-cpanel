<?php
$privById = [];
foreach ($privileges as $p) $privById[$p['id'] ?? ''] = $p['name'] ?? '';
?>
<div class="page-head">
    <div>
        <h1>&#128203; List Reseller Privileges Plan</h1>
    </div>
    <a class="btn btn-success" href="<?php echo $base; ?>/resellers/add-privileges">Add Reseller Privileges</a>
</div>

<div class="panel">
    <div class="panel-body">
        <div style="margin-bottom:12px;">
            <button type="button" class="btn btn-danger btn-sm" onclick="deleteSelectedPlans()">Delete Selected</button>
        </div>
        <div style="overflow-x:auto;">
        <table class="data" id="plan-list-table">
            <thead>
                <tr>
                    <th style="width:28px;"><input type="checkbox" id="plan-all" aria-label="Select all"></th>
                    <th>Plan Name</th>
                    <th>Owner</th>
                    <th>Num Users</th>
                    <th>Users</th>
                    <th style="text-align:right;">Options</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($privileges as $p): ?>
                <tr data-id="<?php echo htmlspecialchars($p['id'] ?? ''); ?>">
                    <td><input type="checkbox" class="plan-check" value="<?php echo htmlspecialchars($p['id'] ?? ''); ?>" aria-label="Select plan"></td>
                    <td><?php echo htmlspecialchars($p['name'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($p['owner'] ?? 'root'); ?></td>
                    <td><?php echo count($p['users'] ?? []); ?></td>
                    <td><?php $ul = implode(', ', $p['users'] ?? []); echo htmlspecialchars($ul !== '' ? $ul : '—'); ?></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <a class="btn btn-secondary btn-sm" href="<?php echo $base; ?>/resellers/add-privileges">Edit</a>
                        <button type="button" class="btn btn-danger btn-sm" onclick="deletePrivilegePlan('<?php echo htmlspecialchars($p['id'] ?? '', ENT_QUOTES); ?>')">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($privileges)): ?>
                <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:22px;">No Reseller Plan exists <a href="<?php echo $base; ?>/resellers/add-privileges">Create New</a></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<script>
(function () {
    var all = document.getElementById('plan-all');
    if (all) all.addEventListener('change', function () {
        document.querySelectorAll('.plan-check').forEach(function (c) { c.checked = all.checked; });
    });
})();
async function deletePrivilegePlan(id) {
    if (!(await confirmDialog('Delete this privilege plan?'))) return;
    try { await rApi('/api/resellers/privileges/' + id, 'DELETE'); location.reload(); }
    catch (e) { alert(e.message); }
}
async function deleteSelectedPlans() {
    var ids = Array.from(document.querySelectorAll('.plan-check:checked')).map(function (c) { return c.value; });
    if (!ids.length) { alert('Select at least one plan'); return; }
    if (!(await confirmDialog('Delete selected plans?'))) return;
    try {
        for (var i = 0; i < ids.length; i++) await rApi('/api/resellers/privileges/' + ids[i], 'DELETE');
        location.reload();
    } catch (e) { alert(e.message); }
}
</script>
