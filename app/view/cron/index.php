<div class="page-head">
    <h1>&#9200; Cron Jobs</h1>
    <div style="display:flex;gap:8px;">
        <a class="btn btn-secondary" href="<?php echo $base; ?>/cron/export">&#128229; Export crontab</a>
        <button class="btn btn-success" onclick="openJobModal()">+ Add Job</button>
    </div>
</div>

<!-- Stats -->
<div class="grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--accent, #3b5648);">&#9200;</div>
        <div><div class="stat-value"><?php echo count($jobs); ?></div><div class="stat-label">Total Jobs</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#4f8a5f;">&#9654;</div>
        <div><div class="stat-value"><?php echo count(array_filter($jobs, fn($j) => $j['enabled'])); ?></div><div class="stat-label">Active</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#a2484f;">&#9209;</div>
        <div><div class="stat-value"><?php echo count(array_filter($jobs, fn($j) => !$j['enabled'])); ?></div><div class="stat-label">Disabled</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--gold-dark, #b8862f);">&#10003;</div>
        <div><div class="stat-value"><?php
            $ok = count(array_filter($jobs, fn($j) => $j['last_status'] === 'OK'));
            echo $ok;
        ?></div><div class="stat-label">Last Run OK</div></div>
    </div>
</div>

<!-- Jobs table -->
<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>Cron Jobs</span>
        <button class="btn btn-success btn-sm" onclick="openJobModal()">+ Add Job</button>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($jobs)): ?>
            <div class="empty-state">No cron jobs configured. Add one to get started.</div>
        <?php else: ?>
        <table class="data">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Schedule</th>
                    <th>Command</th>
                    <th>Last Run</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($jobs as $j): ?>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($j['name']); ?></strong>
                        <?php if (!$j['enabled']): ?>
                            <span class="badge badge-warn" style="margin-left:6px;">disabled</span>
                        <?php endif; ?>
                    </td>
                    <td><code style="font-size:12px;background:#f7f8f2;padding:2px 6px;border-radius:4px;"><?php echo htmlspecialchars($j['expr']); ?></code></td>
                    <td style="font-size:13px;word-break:break-all;max-width:260px;"><?php echo htmlspecialchars($j['command']); ?></td>
                    <td style="font-size:13px;color:var(--muted);"><?php echo $j['last_run_at'] ? date('Y-m-d H:i', strtotime($j['last_run_at'])) : '&mdash;'; ?></td>
                    <td>
                        <?php if ($j['last_status']): ?>
                            <span class="badge <?php echo $j['last_status'] === 'OK' ? 'badge-ok' : 'badge-warn'; ?>" style="<?php echo $j['last_status'] !== 'OK' ? 'background:#fdecea;color:#a12633;' : ''; ?>">
                                <?php echo htmlspecialchars($j['last_status']); ?>
                            </span>
                        <?php else: ?>
                            <span style="color:var(--muted);font-size:13px;">never run</span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                        <button class="btn btn-primary btn-sm" onclick="runJob(<?php echo (int)$j['id']; ?>, this)">&#9654; Run</button>
                        <button class="btn btn-secondary btn-sm" onclick="openJobModal(<?php echo htmlspecialchars(json_encode($j), ENT_QUOTES); ?>)">Edit</button>
                        <button class="btn btn-danger btn-sm" onclick="deleteJob(<?php echo (int)$j['id']; ?>, this)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- Server crontab hint -->
<div class="panel">
    <div class="panel-head">&#128221; Server Setup</div>
    <div class="panel-body" style="font-size:14px;line-height:1.8;">
        <p>Add this to your server crontab (<code>crontab -e</code>) to run jobs automatically every minute:</p>
        <pre style="background:#f7f8f2;border:1px solid var(--border);border-radius:6px;padding:12px;margin-top:10px;font-size:13px;overflow-x:auto;">* * * * * cd <?php echo htmlspecialchars(dirname(dirname(__DIR__))); ?> &amp;&amp; php runtime/cron.php &gt;&gt; <?php echo htmlspecialchars(dirname(dirname(__DIR__))); ?>/data/cron.log 2&gt;&amp;1</pre>
        <p style="margin-top:10px;color:var(--muted);">On Windows, use Task Scheduler or run <code>php runtime/cron.php</code> on a timer.</p>
    </div>
</div>

<!-- Run output panel -->
<div class="panel" id="run-output-panel" style="display:none;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#9654; Run Output</span>
        <button class="btn btn-secondary btn-sm" onclick="document.getElementById('run-output-panel').style.display='none'">Close</button>
    </div>
    <div class="panel-body">
        <pre id="run-output" style="background:#0b1511;color:#e8eaed;padding:14px;border-radius:6px;font-size:13px;white-space:pre-wrap;word-break:break-all;max-height:300px;overflow-y:auto;"></pre>
    </div>
</div>

<script>
async function openJobModal(job) {
    job = job || {};
    openModal({
        title: job.id ? 'Edit Cron Job' : 'Add Cron Job',
        fields: [
            { id: 'cr-name',    label: 'Name',                     type: 'text',     value: job.name    || '' },
            { id: 'cr-minute',  label: 'Minute  (0-59 or *)',       type: 'text',     value: job.minute  || '*' },
            { id: 'cr-hour',    label: 'Hour    (0-23 or *)',       type: 'text',     value: job.hour    || '*' },
            { id: 'cr-day',     label: 'Day of month (1-31 or *)', type: 'text',     value: job.day     || '*' },
            { id: 'cr-month',   label: 'Month   (1-12 or *)',       type: 'text',     value: job.month   || '*' },
            { id: 'cr-weekday', label: 'Weekday (0-6, Sun=0 or *)',type: 'text',     value: job.weekday || '*' },
            { id: 'cr-command', label: 'Command',                   type: 'textarea', value: job.command || '' }
        ],
        submit: job.id ? 'Save Changes' : 'Add Job',
        onSave: () => {
            const payload = {
                name:    document.getElementById('cr-name').value.trim(),
                command: document.getElementById('cr-command').value.trim(),
                minute:  document.getElementById('cr-minute').value.trim(),
                hour:    document.getElementById('cr-hour').value.trim(),
                day:     document.getElementById('cr-day').value.trim(),
                month:   document.getElementById('cr-month').value.trim(),
                weekday: document.getElementById('cr-weekday').value.trim(),
                enabled: 1
            };
            return job.id
                ? apiRequest('/cron/' + job.id, 'PUT', payload)
                : apiRequest('/cron', 'POST', payload);
        }
    });
}

async function runJob(id, btn) {
    const orig = btn.textContent;
    btn.disabled = true; btn.textContent = 'Running…';
    apiRequest('/cron/' + id + '/run', 'POST', {})
        .then(r => {
            btn.disabled = false; btn.textContent = orig;
            const panel = document.getElementById('run-output-panel');
            document.getElementById('run-output').textContent =
                'Status: ' + r.status + '\n\n' + (r.output || '(no output)');
            panel.style.display = 'block';
            panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
            setTimeout(() => location.reload(), 1800);
        })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; btn.textContent = orig; });
}

async function deleteJob(id, btn) {
    if (!(await confirmDialog('Delete this cron job?'))) return;
    btn.disabled = true;
    apiRequest('/cron/' + id, 'DELETE', {})
        .then(() => { toast('Job deleted'); btn.closest('tr').remove(); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
</script>
