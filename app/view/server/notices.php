<?php
$notices = $notices ?? [];
$type = $type ?? 'All';
$q = $q ?? '';
$per = $per ?? 20;
$page = $page ?? 1;
$pages = $pages ?? 1;
$total = $total ?? 0;
$fmtDate = function ($iso) { return $iso ? date('F j, Y, g:i a', strtotime($iso)) : '—'; };
$linkFor = function ($params) use ($base) {
    $qs = http_build_query($params);
    return $base . '/server/notices' . ($qs !== '' ? '?' . $qs : '');
};
?>
<div class="page-head">
    <div>
        <h1>&#128276; Notices</h1>
    </div>
    <a class="btn btn-secondary" href="<?php echo e($linkFor(['type' => $type, 'q' => $q, 'per' => $per])); ?>" title="Refresh">&#128269; Refresh</a>
</div>

<div class="panel" style="margin-bottom:18px;">
    <div class="panel-body">
        <form method="get" action="<?php echo $base; ?>/server/notices" style="display:flex;gap:18px;align-items:flex-end;flex-wrap:wrap;">
            <div style="flex:1;min-width:220px;">
                <label style="margin-top:0;">Select type :</label>
                <select name="type" style="width:100%;">
                    <?php foreach (['All' => 'All', 'service' => 'Service', 'cron' => 'Cron', 'system' => 'System', 'security' => 'Security', 'backup' => 'Backup'] as $val => $label): ?>
                    <option value="<?php echo e($val); ?>" <?php echo $type === $val ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="flex:1;min-width:220px;">
                <label style="margin-top:0;">Search:</label>
                <input type="text" name="q" value="<?php echo e($q); ?>" placeholder="Search" style="width:100%;">
            </div>
            <input type="hidden" name="per" value="<?php echo (int)$per; ?>">
            <button class="btn btn-primary">Search</button>
        </form>
    </div>
</div>

<div class="panel">
    <div class="panel-body">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:14px;">
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <span>Entries Per Page</span>
                <form method="get" action="<?php echo $base; ?>/server/notices" style="display:inline;">
                    <input type="hidden" name="type" value="<?php echo e($type); ?>">
                    <input type="hidden" name="q" value="<?php echo e($q); ?>">
                    <select name="per" onchange="this.form.submit()" style="width:auto;">
                        <?php foreach ([10, 20, 50, 100] as $n): ?><option value="<?php echo $n; ?>" <?php echo (int)$per === $n ? 'selected' : ''; ?>><?php echo $n; ?></option><?php endforeach; ?>
                    </select>
                </form>
                <span class="muted">Results Found : <strong><?php echo (int)$total; ?></strong></span>
            </div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <span>Page <?php echo (int)$page; ?> of <?php echo (int)$pages; ?></span>
                <div style="display:flex;gap:4px;">
                    <a class="btn btn-secondary btn-sm" href="<?php echo e($linkFor(['type' => $type, 'q' => $q, 'per' => $per, 'page' => max(1, $page - 1)])); ?>">&laquo;</a>
                    <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
                    <a class="btn btn-sm <?php echo $i === $page ? 'btn-primary' : 'btn-secondary'; ?>" href="<?php echo e($linkFor(['type' => $type, 'q' => $q, 'per' => $per, 'page' => $i])); ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                    <a class="btn btn-secondary btn-sm" href="<?php echo e($linkFor(['type' => $type, 'q' => $q, 'per' => $per, 'page' => min($pages, $page + 1)])); ?>">&raquo;</a>
                </div>
                <form method="get" action="<?php echo $base; ?>/server/notices" style="display:inline-flex;gap:6px;">
                    <input type="hidden" name="type" value="<?php echo e($type); ?>">
                    <input type="hidden" name="q" value="<?php echo e($q); ?>">
                    <input type="hidden" name="per" value="<?php echo (int)$per; ?>">
                    <input type="number" name="page" min="1" max="<?php echo (int)$pages; ?>" value="<?php echo (int)$page; ?>" style="width:64px;">
                    <button class="btn btn-secondary btn-sm">Go</button>
                </form>
            </div>
        </div>

        <div style="margin-bottom:12px;">
            <button class="btn btn-danger btn-sm" onclick="deleteSelectedNotices(this)">Delete Selected</button>
        </div>

        <div style="overflow-x:auto;">
            <table class="data" id="nt-table">
                <thead>
                    <tr>
                        <th style="width:34px;"><input type="checkbox" style="width:auto;" onclick="toggleAllNotices(this)" aria-label="Select all"></th>
                        <th style="width:60px;">#</th>
                        <th>Notice Key</th>
                        <th>Notice Title</th>
                        <th>Notice</th>
                        <th style="width:80px;">Dismiss</th>
                        <th>Created</th>
                        <th>Updated</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($notices)): ?>
                    <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:24px;">No notices found.</td></tr>
                <?php endif; ?>
                <?php foreach ($notices as $n): ?>
                    <tr>
                        <td><input type="checkbox" class="nt-check" value="<?php echo (int)$n['id']; ?>" style="width:auto;"></td>
                        <td><?php echo (int)$n['id']; ?></td>
                        <td class="mono" style="font-size:12px;"><?php echo e($n['key']); ?></td>
                        <td><strong><?php echo e($n['title']); ?></strong></td>
                        <td style="font-size:13px;"><?php echo e($n['text']); ?></td>
                        <td><input type="checkbox" style="width:auto;" <?php echo !empty($n['dismissed']) ? 'checked' : ''; ?> onchange="dismissNotice(<?php echo (int)$n['id']; ?>, this)"></td>
                        <td class="muted" style="font-size:12px;"><?php echo e($fmtDate($n['created'])); ?></td>
                        <td class="muted" style="font-size:12px;"><?php echo e($fmtDate($n['updated'])); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function toggleAllNotices(master) {
    document.querySelectorAll('.nt-check').forEach(function (cb) { cb.checked = master.checked; });
}
function dismissNotice(id, cb) {
    apiRequest('/api/server/notices/dismiss', 'POST', {id: id, dismissed: cb.checked})
        .then(r => toast('Notice updated'))
        .catch(e => { toast(e.message, 'err'); cb.checked = !cb.checked; });
}
async function deleteSelectedNotices(btn) {
    var ids = Array.from(document.querySelectorAll('.nt-check:checked')).map(cb => parseInt(cb.value, 10));
    if (!ids.length) { toast('Select at least one notice', 'warn'); return; }
    if (!(await confirmDialog('Delete ' + ids.length + ' selected notice(s)?'))) return;
    btn.disabled = true;
    apiRequest('/api/server/notices/delete', 'POST', {ids: ids})
        .then(r => { toast(r.message || 'Deleted'); setTimeout(() => location.reload(), 500); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
</script>
