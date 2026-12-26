<?php
$servers = $servers ?? [];
$backupDir = $backupDir ?? '';
?>
<div class="page-head">
    <div>
        <h1>&#128193; Add Backup Job</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Choose what to back up, where to store it and the schedule.</p>
    </div>
    <a class="btn btn-secondary" href="<?php echo $base; ?>/backups/jobs">&#8592; List Backup Jobs</a>
</div>

<div class="panel">
    <div class="panel-head">Add Backup Job</div>
    <div class="panel-body">
        <form id="job-form" onsubmit="return saveBackupJob(event)">
            <div style="display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,0.85fr);gap:28px;">
                <div>
                    <label for="job-name" style="margin-top:0;">Job name</label>
                    <input type="text" id="job-name" placeholder="Job" required style="width:100%;max-width:460px;">

                    <label for="job-method">Backup Method</label>
                    <select id="job-method" style="width:100%;max-width:460px;">
                        <option value="full">Full Backup (ZIP Archive)</option>
                    </select>

                    <label for="job-server">Select Backup Server</label>
                    <select id="job-server" onchange="jobServerChanged()" style="width:100%;max-width:460px;">
                        <option value="local" data-path="<?php echo e($backupDir); ?>">Local</option>
                        <?php foreach ($servers as $s): ?>
                        <option value="<?php echo e($s['id'] ?? ''); ?>" data-path="<?php echo e($s['path'] ?? ''); ?>"><?php echo e($s['name'] ?? ''); ?> (<?php echo e(strtoupper($s['type'] ?? '')); ?>)</option>
                        <?php endforeach; ?>
                    </select>

                    <label for="job-path">Backup Path</label>
                    <input type="text" id="job-path" value="<?php echo e($backupDir); ?>" readonly style="width:100%;max-width:460px;background:#f7f8f5;">
                    <div class="form-hint">Remote path is taken from the backup server.</div>

                    <label for="job-type">Backup Type</label>
                    <select id="job-type" style="width:100%;max-width:460px;">
                        <option value="full">Full Backup</option>
                    </select>

                    <label>Backup contains</label>
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:8px 18px;margin-top:4px;">
                        <label style="display:flex;align-items:center;gap:8px;margin:0;font-weight:400;font-size:13.5px;"><input type="checkbox" class="job-content" value="dbs" checked style="width:auto;"> Databases</label>
                        <label style="display:flex;align-items:center;gap:8px;margin:0;font-weight:400;font-size:13.5px;"><input type="checkbox" class="job-content" value="mail" checked style="width:auto;"> Email Accounts (Mail Data)</label>
                        <label style="display:flex;align-items:center;gap:8px;margin:0;font-weight:400;font-size:13.5px;"><input type="checkbox" class="job-content" value="files" checked style="width:auto;"> Project Files</label>
                    </div>
                </div>

                <div>
                    <div style="font-size:14px;font-weight:700;margin-bottom:10px;">Backup Scheme</div>
                    <div style="background:#fff7e0;border:1px solid #f0d58c;border-radius:8px;padding:10px 12px;margin-bottom:14px;font-size:12.5px;color:#6b5312;">
                        Select when this job should run.
                    </div>
                    <label style="display:flex;align-items:center;gap:8px;margin:0 0 8px;font-weight:400;font-size:13.5px;"><input type="radio" name="job-scheme" value="hourly" style="width:auto;"> Hourly</label>
                    <label style="display:flex;align-items:center;gap:8px;margin:0 0 8px;font-weight:400;font-size:13.5px;"><input type="radio" name="job-scheme" value="daily" checked style="width:auto;"> Daily</label>
                    <label style="display:flex;align-items:center;gap:8px;margin:0 0 8px;font-weight:400;font-size:13.5px;"><input type="radio" name="job-scheme" value="weekly" style="width:auto;"> Weekly</label>
                    <label style="display:flex;align-items:center;gap:8px;margin:0 0 14px;font-weight:400;font-size:13.5px;"><input type="radio" name="job-scheme" value="monthly" style="width:auto;"> Monthly</label>

                    <label for="job-time">Time (server time)</label>
                    <input type="time" id="job-time" value="02:00" style="padding:10px 12px;border:1px solid var(--border);border-radius:10px;font-family:inherit;font-size:13.5px;">

                    <label style="display:flex;align-items:center;gap:8px;margin:14px 0 0;font-weight:400;font-size:13.5px;"><input type="checkbox" id="job-enabled" checked style="width:auto;"> Job enabled</label>

                    <p style="font-size:12px;color:var(--muted);line-height:1.6;margin-top:14px;">
                        Use <strong>Run now</strong> in List Backup Jobs to start a job immediately.
                        The panel saves the schedule with the job.
                    </p>

                    <div style="display:flex;gap:8px;margin-top:18px;flex-wrap:wrap;">
                        <button type="submit" class="btn btn-primary">Add Backup Job</button>
                        <a class="btn btn-secondary" href="<?php echo $base; ?>/backups/jobs">Cancel</a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function jobServerChanged() {
    const sel = document.getElementById('job-server');
    const opt = sel.options[sel.selectedIndex];
    document.getElementById('job-path').value = (opt && opt.dataset.path) || '';
}
async function saveBackupJob(ev) {
    ev.preventDefault();
    const contents = Array.from(document.querySelectorAll('.job-content:checked')).map(c => c.value);
    if (!contents.length) { toast('Select at least one item to back up', 'warn'); return false; }
    const schemeEl = document.querySelector('input[name="job-scheme"]:checked');
    const btn = ev.target.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;
    try {
        await apiRequest('/backups/jobs', 'POST', {
            name: document.getElementById('job-name').value.trim(),
            method: document.getElementById('job-method').value,
            server: document.getElementById('job-server').value,
            type: document.getElementById('job-type').value,
            contents: contents,
            scheme: schemeEl ? schemeEl.value : 'daily',
            time: document.getElementById('job-time').value || '02:00',
            enabled: document.getElementById('job-enabled').checked
        });
        toast('Backup job added');
        setTimeout(() => { window.location.href = (document.body.dataset.base || '') + '/backups/jobs'; }, 400);
    } catch (e) {
        toast(e.message, 'err');
        if (btn) btn.disabled = false;
    }
    return false;
}
</script>
