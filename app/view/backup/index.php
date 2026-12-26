<?php
$isAdmin = $isAdmin ?? true;
$canRestore = $canRestore ?? true;
$canDownload = $canDownload ?? true;
$backups = $backups ?? [];
?>
<div class="page-head">
    <div>
        <h1>&#8635; Restore and Download</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Download backup archives, or restore databases and mail data from a backup.</p>
    </div>
    <button type="button" class="btn btn-success" onclick="openBackupModal()">+ Create Backup</button>
</div>

<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <span>&#128190; Restore</span>
        <span style="font-size:12px;color:var(--muted);"><?php echo count($backups); ?> backup archive(s)</span>
    </div>
    <div class="panel-body">
        <div style="display:flex;flex-wrap:wrap;gap:20px;align-items:flex-end;margin-bottom:18px;">
            <div>
                <label for="bk-date" style="margin-top:0;">Select date</label>
                <input type="date" id="bk-date" style="padding:10px 12px;border:1px solid var(--border);border-radius:10px;font-family:inherit;font-size:13.5px;">
            </div>
            <div>
                <div style="font-size:12.5px;font-weight:700;color:#33463c;margin-bottom:8px;">Filter Backups</div>
                <label style="display:inline-flex;align-items:center;gap:6px;margin:0 16px 0 0;font-weight:400;font-size:13.5px;"><input type="radio" name="bk-filter" value="all" checked style="width:auto;"> All</label>
                <label style="display:inline-flex;align-items:center;gap:6px;margin:0 16px 0 0;font-weight:400;font-size:13.5px;"><input type="radio" name="bk-filter" value="dbs" style="width:auto;"> Databases</label>
                <label style="display:inline-flex;align-items:center;gap:6px;margin:0 16px 0 0;font-weight:400;font-size:13.5px;"><input type="radio" name="bk-filter" value="mail" style="width:auto;"> Mail</label>
                <label style="display:inline-flex;align-items:center;gap:6px;margin:0;font-weight:400;font-size:13.5px;"><input type="radio" name="bk-filter" value="files" style="width:auto;"> Files</label>
            </div>
            <button type="button" class="btn btn-primary" onclick="applyBackupFilter()">Show Backups</button>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <?php if ($canRestore): ?>
                <button type="button" class="btn btn-primary btn-sm" id="bkRestoreSel" onclick="restoreSelectedBackups()" disabled>&#8635; Restore Selected</button>
                <?php endif; ?>
                <button type="button" class="btn btn-danger btn-sm" id="bkDeleteSel" onclick="deleteSelectedBackups()" disabled>Delete Selected</button>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" onclick="location.reload()">&#8635; Refresh</button>
        </div>

        <div style="overflow-x:auto;">
        <table class="data" id="bk-table">
            <thead>
            <tr>
                <th style="width:28px;"><input type="checkbox" id="bkCheckAll" onchange="toggleAllBackups(this)" style="width:auto;"></th>
                <th>Name</th>
                <th>Created</th>
                <th>Backup Method</th>
                <th>Backup Type</th>
                <th>Backup Server</th>
                <th>Backup Location</th>
                <th>Size</th>
                <th style="text-align:right;">Action</th>
            </tr>
            </thead>
            <tbody id="bk-body">
            <?php if (empty($backups)): ?>
                <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:20px;">No Backup Found</td></tr>
            <?php else: foreach ($backups as $b):
                $sections = $b['sections'] ?? [];
                $secLabel = $sections ? implode(', ', array_map(function ($s) {
                    return $s === 'dbs' ? 'Databases' : ($s === 'mail' ? 'Mail' : 'Files');
                }, $sections)) : '—';
            ?>
                <tr data-name="<?php echo e($b['name']); ?>"
                    data-date="<?php echo e(date('Y-m-d', (int)$b['mtime'])); ?>"
                    data-sections="<?php echo e(implode(',', $sections)); ?>">
                    <td><input type="checkbox" class="bk-check" value="<?php echo e($b['name']); ?>" onchange="updateBackupBulk()" style="width:auto;"></td>
                    <td style="font-weight:600;word-break:break-all;"><?php echo e($b['name']); ?>
                        <div style="font-size:11px;font-weight:400;color:var(--muted);margin-top:2px;"><?php echo e($secLabel); ?></div>
                    </td>
                    <td style="font-size:13px;"><?php echo e($b['mtime_h']); ?></td>
                    <td>Full Backup</td>
                    <td>Full Backup</td>
                    <td>Local</td>
                    <td class="mono" style="font-size:12px;">data/backups</td>
                    <td><?php echo e($b['size_h']); ?></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <?php if ($canDownload): ?>
                        <a class="btn btn-secondary btn-sm" href="<?php echo $base; ?>/backups/download?name=<?php echo urlencode($b['name']); ?>">&#128229; Download</a>
                        <?php endif; ?>
                        <?php if ($canRestore): ?>
                        <button type="button" class="btn btn-primary btn-sm" onclick="restoreBackup('<?php echo e($b['name']); ?>')">&#8635; Restore</button>
                        <?php endif; ?>
                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteBackup('<?php echo e($b['name']); ?>', this)">Delete</button>
                    </td>
                </tr>
            <?php endforeach; ?>
                <tr id="bkNoMatch" style="display:none;"><td colspan="9" style="text-align:center;color:var(--muted);padding:20px;">No Backup Found</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<script>
function showRowNames() {
    return Array.from(document.querySelectorAll('#bk-body tr[data-name]')).filter(tr => tr.style.display !== 'none');
}
function updateBackupBulk() {
    const n = document.querySelectorAll('.bk-check:checked').length;
    const rs = document.getElementById('bkRestoreSel');
    if (rs) rs.disabled = n === 0;
    const del = document.getElementById('bkDeleteSel');
    if (del) del.disabled = n === 0;
}
function toggleAllBackups(master) {
    showRowNames().forEach(tr => {
        const c = tr.querySelector('.bk-check');
        if (c) c.checked = master.checked;
    });
    updateBackupBulk();
}
function selectedBackupNames() {
    return Array.from(document.querySelectorAll('.bk-check:checked')).map(c => c.value);
}
function applyBackupFilter() {
    const date = document.getElementById('bk-date').value;
    const radio = document.querySelector('input[name="bk-filter"]:checked');
    const f = radio ? radio.value : 'all';
    let shown = 0;
    document.querySelectorAll('#bk-body tr[data-name]').forEach(tr => {
        let ok = true;
        if (date && tr.dataset.date !== date) ok = false;
        if (ok && f !== 'all' && (tr.dataset.sections || '').split(',').indexOf(f) === -1) ok = false;
        tr.style.display = ok ? '' : 'none';
        if (!ok) {
            const c = tr.querySelector('.bk-check');
            if (c) c.checked = false;
        }
        if (ok) shown++;
    });
    const none = document.getElementById('bkNoMatch');
    if (none) none.style.display = shown === 0 ? '' : 'none';
    const all = document.getElementById('bkCheckAll');
    if (all) all.checked = false;
    updateBackupBulk();
}

async function openBackupModal() {
    openModal({
        title: 'Create Backup',
        fields: [
            { id: 'bk-name',  label: 'Backup Name (optional)', type: 'text',   placeholder: 'auto-generated if blank' },
            { id: 'bk-dbs',   label: 'Include MySQL Databases', type: 'select',
              options: [{ value: 'yes', label: 'Yes — dump all databases' }, { value: 'no', label: 'No' }] },
            { id: 'bk-mail',  label: 'Include Mail Data',       type: 'select',
              options: [{ value: 'yes', label: 'Yes — include data/mail/' }, { value: 'no', label: 'No' }] },
            { id: 'bk-files', label: 'Include Project Files',   type: 'select',
              options: [{ value: 'no', label: 'No (databases + mail only)' }, { value: 'yes', label: 'Yes' }] }
        ],
        submit: 'Create Backup',
        onSave: () => apiRequest('/backups', 'POST', {
            name:       document.getElementById('bk-name').value.trim(),
            with_dbs:   document.getElementById('bk-dbs').value  === 'yes',
            with_mail:  document.getElementById('bk-mail').value  === 'yes',
            with_files: document.getElementById('bk-files').value === 'yes'
        })
    });
}

async function deleteBackup(name, btn) {
    if (!(await confirmDialog('Delete backup "' + name + '"? This cannot be undone.'))) return;
    btn.disabled = true;
    apiRequest('/backups/delete', 'POST', { name })
        .then(() => { toast('Backup deleted'); btn.closest('tr').remove(); updateBackupBulk(); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}

async function restoreBackup(name) {
    if (!(await confirmDialog('Restore "' + name + '"?\n\nDatabases and mail data will be OVERWRITTEN. Project files are not affected.'))) return;
    openModal({
        title: 'Restore — ' + name,
        fields: [
            { id: 'rs-part', label: 'What to restore', type: 'select', options: [
                { value: 'both',      label: 'Databases + Mail data' },
                { value: 'databases', label: 'MySQL Databases only' },
                { value: 'mail',      label: 'Mail data only' }
            ]}
        ],
        submit: 'Restore Now',
        onSave: () => {
            const part = document.getElementById('rs-part').value;
            return apiRequest('/backups/restore', 'POST', {
                name: name,
                with_dbs: part !== 'mail',
                with_mail: part !== 'databases'
            }).then(r => { if (r && r.message) toast(r.message); return r; });
        }
    });
}

async function restoreSelectedBackups() {
    const names = selectedBackupNames();
    if (!names.length) return;
    if (!(await confirmDialog('Restore ' + names.length + ' selected backup(s)?\n\nDatabases and mail data will be OVERWRITTEN. Project files are not affected.'))) return;
    try {
        for (const name of names) {
            await apiRequest('/backups/restore', 'POST', { name: name, with_dbs: true, with_mail: true });
        }
        toast('Restore completed');
        setTimeout(() => location.reload(), 600);
    } catch (e) {
        toast(e.message, 'err');
    }
}

async function deleteSelectedBackups() {
    const names = selectedBackupNames();
    if (!names.length) return;
    if (!(await confirmDialog('Delete ' + names.length + ' selected backup(s)? This cannot be undone.'))) return;
    try {
        for (const name of names) {
            await apiRequest('/backups/delete', 'POST', { name: name });
        }
        toast('Backups deleted');
        setTimeout(() => location.reload(), 500);
    } catch (e) {
        toast(e.message, 'err');
    }
}
</script>
