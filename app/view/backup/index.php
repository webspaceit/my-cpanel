<div class="page-head">
    <h1>&#128190; Backups &amp; Restore</h1>
    <button class="btn btn-success" onclick="openBackupModal()">+ Create Backup</button>
</div>

<!-- Stats -->
<div class="grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--accent, #3b5648);">&#128190;</div>
        <div><div class="stat-value"><?php echo count($backups); ?></div><div class="stat-label">Backups</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#4f8a5f;">&#128451;</div>
        <div><div class="stat-value"><?php echo count($dbs); ?></div><div class="stat-label">Databases</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--gold-dark, #b8862f);">&#128190;</div>
        <div>
            <div class="stat-value"><?php
                $total = array_sum(array_map(fn($b) => $b['size'] ?? 0, $backups));
                echo $total > 1073741824 ? number_format($total/1073741824,2).' GB'
                   : ($total > 1048576 ? number_format($total/1048576,1).' MB'
                   : ($total > 1024 ? number_format($total/1024,1).' KB' : $total.' B'));
            ?></div>
            <div class="stat-label">Total Size</div>
        </div>
    </div>
</div>

<!-- Backups table -->
<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>Backup Archives</span>
        <button class="btn btn-success btn-sm" onclick="openBackupModal()">+ Create Backup</button>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($backups)): ?>
            <div class="empty-state">No backups yet. Create your first backup above.</div>
        <?php else: ?>
        <table class="data">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Size</th>
                    <th>Created</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($backups as $b): ?>
                <tr data-name="<?php echo htmlspecialchars($b['name']); ?>">
                    <td style="font-weight:600;">&#128190;&nbsp;<?php echo htmlspecialchars($b['name']); ?></td>
                    <td><?php echo htmlspecialchars($b['size_h']); ?></td>
                    <td style="color:var(--muted);font-size:13px;"><?php echo htmlspecialchars($b['mtime_h']); ?></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <a class="btn btn-primary btn-sm"
                           href="<?php echo $base; ?>/backups/download?name=<?php echo urlencode($b['name']); ?>">
                            &#128229; Download
                        </a>
                        <button class="btn btn-secondary btn-sm"
                                onclick="restoreBackup('<?php echo htmlspecialchars($b['name'], ENT_QUOTES); ?>')">
                            &#9100; Restore
                        </button>
                        <button class="btn btn-danger btn-sm"
                                onclick="deleteBackup('<?php echo htmlspecialchars($b['name'], ENT_QUOTES); ?>', this)">
                            Delete
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- What's backed up info -->
<div class="panel">
    <div class="panel-head">&#9432; What Gets Backed Up</div>
    <div class="panel-body" style="font-size:14px;line-height:1.9;">
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:16px;">
            <div>
                <strong>&#128451; MySQL Databases</strong>
                <p style="color:var(--muted);font-size:13px;margin-top:4px;">
                    All non-system databases dumped via mysqldump and stored in the backup ZIP.
                </p>
            </div>
            <div>
                <strong>&#9993; Mail Data</strong>
                <p style="color:var(--muted);font-size:13px;margin-top:4px;">
                    Local mailboxes and folders from <code>data/mail/</code>.
                </p>
            </div>
            <div>
                <strong>&#128196; Project Files</strong>
                <p style="color:var(--muted);font-size:13px;margin-top:4px;">
                    Optional — selected directories under the panel root.
                </p>
            </div>
        </div>
    </div>
</div>

<script>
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
        .then(() => { toast('Backup deleted'); btn.closest('tr').remove(); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}

async function restoreBackup(name) {
    if (!(await confirmDialog('Restore "' + name + '"?\n\nDatabases and mail data will be OVERWRITTEN. Project files are not affected.'))) return;
    openModal({
        title: 'Restore — ' + name,
        fields: [
            { id: 'rs-part', label: 'What to restore', type: 'select', options: [
                { value: 'databases', label: 'MySQL Databases' },
                { value: 'mail',      label: 'Mail data only'  }
            ]}
        ],
        submit: '&#9100; Restore Now',
        onSave: () => {
            const part = document.getElementById('rs-part').value;
            const ep   = part === 'mail' ? '/backups/restore-mail' : '/backups/restore-dbs';
            return apiRequest(ep, 'POST', { name });
        }
    });
}
</script>
