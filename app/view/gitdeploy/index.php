<?php
$deployments = $deployments ?? [];
$pathRoot    = $pathRoot ?? '/var/www';
$gitOk       = $gitOk ?? false;
$helper      = $helper ?? false;
$deployUser  = $deployUser ?? 'www-data';
?>
<style>
.gd-table td { vertical-align: top; }
.gd-path, .gd-repo { font-family: Consolas, Menlo, monospace; font-size: 11.5px; word-break: break-all; }
.gd-sub { color: var(--muted, #7a8590); font-size: 11.5px; margin-top: 3px; }
.gd-actions { display: flex; flex-wrap: wrap; gap: 6px; justify-content: flex-end; }
.gd-log { max-height: 340px; overflow: auto; white-space: pre-wrap; word-break: break-word; margin: 0; }
</style>

<div class="page-head">
    <div>
        <h1>&#128241; Git Deployment</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Deploy a Git repository to a website folder. Pull the latest branch with one click.</p>
    </div>
</div>

<?php if (!$gitOk): ?>
<div class="alert err">Git is not installed on this host. Install Git before you run a deployment.</div>
<?php endif; ?>
<?php if (!$helper): ?>
<div class="alert">The Linux helper is not installed. Deployments run as the local PHP user. On the VPS, run <code>sudo bash deploy/ubuntu/install.sh</code> so deployments run as <code>www-data</code>.</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">&#128193; Deployments</div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($deployments)): ?>
        <div class="empty-state">No deployments yet. Add a repository below to deploy it to a website folder.</div>
        <?php else: ?>
        <table class="data table-compact gd-table">
            <thead>
                <tr>
                    <th>Deployment</th>
                    <th>Repository</th>
                    <th>Branch</th>
                    <th>Deploy path</th>
                    <th>Last deploy</th>
                    <th class="right">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($deployments as $d):
                $status = $d['last_status'] ?? 'never';
                $badge = $status === 'success' ? 'badge-ok' : ($status === 'failed' ? 'badge-danger' : 'badge-warn');
                $label = $status === 'success' ? 'Deployed' : ($status === 'failed' ? 'Failed' : 'Not deployed');
                $when = !empty($d['last_time']) ? date('Y-m-d H:i', strtotime($d['last_time'])) : '';
                $last = is_array($d['history'][0] ?? null) ? $d['history'][0] : [];
            ?>
                <tr id="gd-row-<?php echo e($d['id']); ?>">
                    <td><strong><?php echo e($d['name']); ?></strong></td>
                    <td class="gd-repo"><?php echo e($d['repo']); ?></td>
                    <td><span class="badge badge-file"><?php echo e($d['branch']); ?></span></td>
                    <td class="gd-path"><?php echo e($d['path']); ?></td>
                    <td>
                        <span class="badge <?php echo $badge; ?>"><?php echo e($label); ?></span>
                        <?php if ($when !== ''): ?><div class="gd-sub"><?php echo e($when); ?></div><?php endif; ?>
                        <?php if (!empty($d['last_commit'])): ?><div class="gd-sub"><?php echo e($d['last_commit']); ?></div><?php endif; ?>
                    </td>
                    <td class="right">
                        <div class="gd-actions">
                            <button type="button" class="btn btn-primary btn-sm" onclick="gdDeploy(this)" data-id="<?php echo e($d['id']); ?>" data-name="<?php echo e($d['name']); ?>" <?php echo (!$gitOk || $status === 'running') ? 'disabled' : ''; ?>>Deploy now</button>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="gdShowLog(this)" data-id="<?php echo e($d['id']); ?>">Log</button>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="gdEdit(this)" data-id="<?php echo e($d['id']); ?>">Edit</button>
                            <button type="button" class="btn btn-danger btn-sm" onclick="gdDelete(this)" data-id="<?php echo e($d['id']); ?>" data-name="<?php echo e($d['name']); ?>">Delete</button>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<div class="panel" id="gd-log-panel" style="display:none;margin-top:18px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
        <span id="gd-log-title">&#128220; Deployment log</span>
        <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('gd-log-panel').style.display='none'">Close</button>
    </div>
    <div class="panel-body">
        <div id="gd-log-meta" class="gd-sub" style="margin:0 0 10px;"></div>
        <pre id="gd-log-out" class="codebox gd-log"></pre>
    </div>
</div>

<div class="panel" id="gd-form-panel" style="margin-top:18px;">
    <div class="panel-head" id="gd-form-title">&#10133; Add deployment</div>
    <div class="panel-body" style="max-width:760px;">
        <input type="hidden" id="gd-id" value="">

        <label for="gd-name">Deployment name</label>
        <input id="gd-name" type="text" placeholder="My Website" maxlength="80" autocomplete="off">

        <label for="gd-repo">Repository URL</label>
        <input id="gd-repo" type="text" placeholder="https://github.com/user/repo.git" autocomplete="off" spellcheck="false">
        <p class="gd-sub" style="margin-top:6px;">Use an HTTPS, SSH or <code>git@host:path</code> URL. You can also use a local repository, for example <code>/var/www/git/my-project</code>.</p>

        <label for="gd-branch">Branch</label>
        <input id="gd-branch" type="text" value="main" placeholder="main" autocomplete="off" spellcheck="false">

        <label for="gd-path">Deploy path</label>
        <input id="gd-path" type="text" placeholder="<?php echo e($pathRoot); ?>/example.com/public_html" autocomplete="off" spellcheck="false">
        <p class="gd-sub" style="margin-top:6px;">Use an empty folder or an existing Git clone. The path must be under <code><?php echo e($pathRoot); ?>/</code>. Deployments run as <code><?php echo e($deployUser); ?></code> and set the folder owner to that user.</p>

        <label style="display:flex;align-items:center;gap:8px;font-weight:400;margin-top:14px;">
            <input type="checkbox" id="gd-clean" style="width:auto;"> Remove untracked files on deploy
        </label>
        <p class="gd-sub" style="margin-top:6px;">This runs <code>git clean -fd</code> and deletes files that are not in the repository. Keep it off to protect uploads and other local files.</p>

        <div class="mt" style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-primary" id="gd-save" onclick="gdSave(this)">Save deployment</button>
            <button type="button" class="btn btn-secondary" id="gd-cancel" onclick="gdResetForm()" style="display:none;">Cancel</button>
        </div>
    </div>
</div>

<script>
function gdStatusBadge(status) {
    if (status === 'success') return 'Deployed';
    if (status === 'failed') return 'Failed';
    return 'Not deployed';
}
function gdResetForm() {
    document.getElementById('gd-id').value = '';
    document.getElementById('gd-name').value = '';
    document.getElementById('gd-repo').value = '';
    document.getElementById('gd-branch').value = 'main';
    document.getElementById('gd-path').value = '';
    document.getElementById('gd-clean').checked = false;
    document.getElementById('gd-form-title').textContent = '➕ Add deployment';
    document.getElementById('gd-cancel').style.display = 'none';
    document.getElementById('gd-save').textContent = 'Save deployment';
}
function gdEdit(btn) {
    var id = btn.getAttribute('data-id');
    apiRequest('/git-deploy/' + encodeURIComponent(id), 'GET')
        .then(function (r) {
            var d = r.record;
            if (!d) throw new Error('Deployment not found');
            document.getElementById('gd-id').value = d.id;
            document.getElementById('gd-name').value = d.name || '';
            document.getElementById('gd-repo').value = d.repo || '';
            document.getElementById('gd-branch').value = d.branch || 'main';
            document.getElementById('gd-path').value = d.path || '';
            document.getElementById('gd-clean').checked = !!d.clean;
            document.getElementById('gd-form-title').textContent = '✎ Edit deployment';
            document.getElementById('gd-cancel').style.display = '';
            document.getElementById('gd-save').textContent = 'Update deployment';
            document.getElementById('gd-form-panel').scrollIntoView({ behavior: 'smooth', block: 'start' });
            document.getElementById('gd-name').focus({ preventScroll: true });
        })
        .catch(function (e) { toast(e.message, 'err'); });
}
function gdShowRecord(r) {
    var panel = document.getElementById('gd-log-panel');
    panel.style.display = '';
    document.getElementById('gd-log-title').textContent = '📜 Log — ' + (r.name || '');
    var meta = 'Status: ' + gdStatusBadge(r.last_status || 'never');
    if (r.last_time) {
        var dt = new Date(r.last_time);
        if (!isNaN(dt.getTime())) meta += ' · ' + dt.toLocaleString();
    }
    if (r.last_commit) meta += ' · ' + r.last_commit;
    document.getElementById('gd-log-meta').textContent = meta;
    document.getElementById('gd-log-out').textContent = r.last_output || 'No deploy has run for this deployment yet.';
    panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}
function gdShowLog(btn) {
    var id = btn.getAttribute('data-id');
    apiRequest('/git-deploy/' + encodeURIComponent(id), 'GET')
        .then(function (r) { if (r.record) gdShowRecord(r.record); })
        .catch(function (e) { toast(e.message, 'err'); });
}
function gdSave(btn) {
    var id = document.getElementById('gd-id').value.trim();
    var payload = {
        name: document.getElementById('gd-name').value.trim(),
        repo: document.getElementById('gd-repo').value.trim(),
        branch: document.getElementById('gd-branch').value.trim() || 'main',
        path: document.getElementById('gd-path').value.trim(),
        clean: document.getElementById('gd-clean').checked
    };
    if (id) payload.id = id;
    if (!payload.name) { toast('Enter a deployment name.', 'warn'); return; }
    if (!payload.repo) { toast('Enter the repository URL.', 'warn'); return; }
    if (!payload.path) { toast('Enter the deploy path.', 'warn'); return; }
    btn.disabled = true;
    apiRequest('/git-deploy', 'POST', payload)
        .then(function (r) {
            toast(r.message || 'Saved');
            setTimeout(function () { location.reload(); }, 600);
        })
        .catch(function (e) { toast(e.message, 'err'); btn.disabled = false; });
}
function gdDeploy(btn) {
    var id = btn.getAttribute('data-id');
    var name = btn.getAttribute('data-name') || 'this deployment';
    confirmDialog('Deploy ' + name + ' now? Local changes in the deploy folder will be overwritten.').then(function (ok) {
        if (!ok) return;
        btn.disabled = true;
        var old = btn.textContent;
        btn.textContent = 'Deploying…';
        apiRequest('/git-deploy/' + encodeURIComponent(id) + '/run', 'POST', {})
            .then(function (r) {
                if (r.success) {
                    toast('Deployment finished.');
                    setTimeout(function () { location.reload(); }, 900);
                } else {
                    toast('Deployment failed. Open the log for details.', 'err');
                    if (r.record) gdShowRecord(r.record);
                    btn.disabled = false;
                    btn.textContent = old;
                }
            })
            .catch(function (e) {
                toast(e.message, 'err');
                btn.disabled = false;
                btn.textContent = old;
            });
    });
}
function gdDelete(btn) {
    var id = btn.getAttribute('data-id');
    var name = btn.getAttribute('data-name') || 'this deployment';
    confirmDialog('Delete deployment ' + name + '? The deploy folder and its files are kept.').then(function (ok) {
        if (!ok) return;
        btn.disabled = true;
        apiRequest('/git-deploy/' + encodeURIComponent(id), 'DELETE', {})
            .then(function () {
                toast('Deployment removed');
                var row = document.getElementById('gd-row-' + id);
                if (row) row.remove();
            })
            .catch(function (e) { toast(e.message, 'err'); btn.disabled = false; });
    });
}
</script>
