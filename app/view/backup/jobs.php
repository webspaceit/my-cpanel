<?php
$jobs = $jobs ?? [];
$servers = $servers ?? [];
$serverNames = ['local' => 'Local'];
foreach ($servers as $s) $serverNames[$s['id'] ?? ''] = $s['name'] ?? 'Server';
?>
<div class="page-head">
    <div>
        <h1>&#128193; List Backup Jobs</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Backup jobs for databases, mail data and project files.</p>
    </div>
    <a class="btn btn-success" href="<?php echo $base; ?>/backups/jobs/add">+ Add Backup Job</a>
</div>

<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <span>&#128193; Backup Jobs</span>
        <span style="font-size:12px;color:var(--muted);">Results Found : <?php echo count($jobs); ?></span>
    </div>
    <div class="panel-body">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button type="button" class="btn btn-danger btn-sm" id="jobDeleteSel" onclick="jobBulk('delete')" disabled>Delete Selected</button>
                <button type="button" class="btn btn-secondary btn-sm" id="jobEnableSel" onclick="jobBulk('enable')" disabled>Enable Selected</button>
                <button type="button" class="btn btn-secondary btn-sm" id="jobDisableSel" onclick="jobBulk('disable')" disabled>Disable Selected</button>
            </div>
            <a class="btn btn-primary btn-sm" href="<?php echo $base; ?>/backups/jobs/add">Add Backup Job</a>
        </div>

        <div style="overflow-x:auto;">
        <table class="data" id="jobs-table">
            <thead>
            <tr>
                <th style="width:28px;"><input type="checkbox" id="jobCheckAll" onchange="toggleAllJobs(this)" style="width:auto;"></th>
                <th>Name</th>
                <th>Schedule</th>
                <th>Backup Server</th>
                <th>Backup Method</th>
                <th>Backup Type</th>
                <th>Contents</th>
                <th>Enabled</th>
                <th style="text-align:right;">Action</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($jobs)): ?>
                <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:20px;">No backups scheduled</td></tr>
            <?php else: foreach ($jobs as $j):
                $scheme = $j['scheme'] ?? 'daily';
                $time = $j['time'] ?? '02:00';
                if ($scheme === 'hourly') $sched = 'Hourly at minute ' . substr($time, 3, 2);
                elseif ($scheme === 'weekly') $sched = 'Weekly at ' . $time;
                elseif ($scheme === 'monthly') $sched = 'Monthly at ' . $time;
                else $sched = 'Daily at ' . $time;
                $contents = array_map(function ($c) {
                    return $c === 'dbs' ? 'Databases' : ($c === 'mail' ? 'Mail' : 'Files');
                }, (array)($j['contents'] ?? []));
                $enabled = !empty($j['enabled']);
                $srvName = $serverNames[$j['server'] ?? 'local'] ?? 'Local';
            ?>
                <tr>
                    <td><input type="checkbox" class="job-check" value="<?php echo e($j['id'] ?? ''); ?>" onchange="updateJobBulk()" style="width:auto;"></td>
                    <td style="font-weight:600;"><?php echo e($j['name'] ?? ''); ?>
                        <?php if (!empty($j['last_run'])): ?>
                        <div style="font-size:11px;font-weight:400;color:var(--muted);margin-top:2px;">Last run: <?php echo e($j['last_run']); ?><?php echo !empty($j['last_status']) ? ' — ' . e($j['last_status']) : ''; ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:13px;"><?php echo e($sched); ?></td>
                    <td><?php echo e($srvName); ?></td>
                    <td>Full Backup</td>
                    <td>Full Backup</td>
                    <td style="font-size:12.5px;"><?php echo e(implode(', ', $contents)); ?></td>
                    <td>
                        <?php if ($enabled): ?>
                        <span class="badge badge-ok">Enabled</span>
                        <?php else: ?>
                        <span class="badge">Disabled</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                        <button type="button" class="btn btn-primary btn-sm" onclick="jobRun('<?php echo e($j['id'] ?? ''); ?>', this)">Run now</button>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="jobToggle('<?php echo e($j['id'] ?? ''); ?>', <?php echo $enabled ? 'false' : 'true'; ?>)"><?php echo $enabled ? 'Disable' : 'Enable'; ?></button>
                        <button type="button" class="btn btn-danger btn-sm" onclick="jobDelete('<?php echo e($j['id'] ?? ''); ?>', this)">Delete</button>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<script>
function jobIds() {
    return Array.from(document.querySelectorAll('.job-check:checked')).map(c => c.value);
}
function updateJobBulk() {
    const n = document.querySelectorAll('.job-check:checked').length;
    ['jobDeleteSel', 'jobEnableSel', 'jobDisableSel'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.disabled = n === 0;
    });
}
function toggleAllJobs(master) {
    document.querySelectorAll('.job-check').forEach(c => { c.checked = master.checked; });
    updateJobBulk();
}
async function jobBulk(action) {
    const ids = jobIds();
    if (!ids.length) return;
    try {
        if (action === 'delete') {
            if (!(await confirmDialog('Delete ' + ids.length + ' selected backup job(s)?'))) return;
            await apiRequest('/backups/jobs/delete', 'POST', { ids: ids });
            toast('Backup job(s) deleted');
        } else {
            await apiRequest('/backups/jobs/toggle', 'POST', { ids: ids, enabled: action === 'enable' });
            toast(action === 'enable' ? 'Backup job(s) enabled' : 'Backup job(s) disabled');
        }
        setTimeout(() => location.reload(), 400);
    } catch (e) { toast(e.message, 'err'); }
}
async function jobToggle(id, enable) {
    try {
        await apiRequest('/backups/jobs/toggle', 'POST', { id: id, enabled: enable });
        toast(enable ? 'Backup job enabled' : 'Backup job disabled');
        setTimeout(() => location.reload(), 400);
    } catch (e) { toast(e.message, 'err'); }
}
async function jobDelete(id, btn) {
    if (!(await confirmDialog('Delete this backup job?'))) return;
    btn.disabled = true;
    try {
        await apiRequest('/backups/jobs/delete', 'POST', { id: id });
        toast('Backup job deleted');
        setTimeout(() => location.reload(), 400);
    } catch (e) { toast(e.message, 'err'); btn.disabled = false; }
}
async function jobRun(id, btn) {
    if (!(await confirmDialog('Run this backup job now?'))) return;
    const old = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Running...';
    try {
        const r = await apiRequest('/backups/jobs/run', 'POST', { id: id });
        toast('Backup created: ' + r.name + (r.uploaded ? ' (uploaded to backup server)' : ''));
        setTimeout(() => location.reload(), 600);
    } catch (e) {
        toast(e.message, 'err');
        btn.disabled = false;
        btn.textContent = old;
    }
}
</script>
