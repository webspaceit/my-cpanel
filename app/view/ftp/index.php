<div class="page-head" id="add">
    <h1>&#128226; FTP Accounts</h1>
    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <span class="badge <?php echo !empty($ftp_active) ? 'badge-ok' : 'badge-warn'; ?>"><?php echo !empty($ftp_active) ? 'vsftpd running' : 'vsftpd not detected'; ?></span>
        <button class="btn btn-success" id="btn-add-ftp" onclick="openFtpModal()">+ Add FTP Account</button>
    </div>
</div>

<!-- Stats -->
<div class="grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--accent, #3b5648);">&#128226;</div>
        <div><div class="stat-value"><?php echo count($accounts); ?></div><div class="stat-label">Total Accounts</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#4f8a5f;">&#9654;</div>
        <div><div class="stat-value"><?php echo count(array_filter($accounts, fn($a) => $a['enabled'])); ?></div><div class="stat-label">Enabled</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--gold-dark, #b8862f);">&#128268;</div>
        <div><div class="stat-value"><?php echo count($live); ?></div><div class="stat-label">Live Connections</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#a2484f;">&#128190;</div>
        <div><div class="stat-value"><?php
            $sum = array_sum(array_map(fn($a) => (int)$a['quota_mb'], $accounts));
            echo $sum;
        ?></div><div class="stat-label">Quota (MB)</div></div>
    </div>
</div>

<!-- Accounts -->
<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#128226; FTP Accounts</span>
        <button class="btn btn-success btn-sm" onclick="openFtpModal()">+ Add FTP Account</button>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($accounts)): ?>
            <div class="empty-state">No FTP accounts yet. Click &ldquo;Add FTP Account&rdquo; to create one.</div>
        <?php else: ?>
        <table class="data">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Home Directory</th>
                    <th>Quota</th>
                    <th>Status</th>
                    <th>Last Connection</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($accounts as $a): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($a['username'] . '@' . $a['domain']); ?></strong></td>
                    <td style="font-family:Consolas,monospace;font-size:13px;color:var(--muted);"><?php echo htmlspecialchars($a['home_path']); ?></td>
                    <td style="font-size:13px;"><?php echo (int)$a['quota_mb']; ?> MB</td>
                    <td>
                        <?php if ($a['enabled']): ?>
                            <span class="badge badge-ok">enabled</span>
                        <?php else: ?>
                            <span class="badge badge-warn">disabled</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:13px;color:var(--muted);">
                        <?php echo $a['last_connected_at'] ? date('Y-m-d H:i', strtotime($a['last_connected_at'])) . ' (' . htmlspecialchars($a['last_ip'] ?: '') . ')' : '&mdash;'; ?>
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                        <button class="btn btn-primary btn-sm" title="Show connection details" onclick="connectFtp(<?php echo (int)$a['id']; ?>, this)">&#128279; Connection info</button>
                        <button class="btn btn-secondary btn-sm" onclick="openFtpModal(<?php echo htmlspecialchars(json_encode($a), ENT_QUOTES); ?>)">Edit</button>
                        <button class="btn btn-danger btn-sm" onclick="deleteFtp(<?php echo (int)$a['id']; ?>, this)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- Connections -->
<div class="panel" style="margin-top:24px;" id="connections">
    <div class="panel-head">&#128268; FTP Connections</div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($live)): ?>
            <div class="empty-state">No live FTP sessions. Connect with FileZilla, WinSCP or another client using the account details above.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>User</th><th>PID</th><th>Client</th><th>IP</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($live as $s): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($s['user']); ?></strong></td>
                    <td class="mono"><?php echo htmlspecialchars($s['pid']); ?></td>
                    <td><?php echo htmlspecialchars($s['client']); ?></td>
                    <td class="mono"><?php echo htmlspecialchars($s['ip']); ?></td>
                    <td><?php echo htmlspecialchars($s['status']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
        <div style="padding:12px 18px;border-top:1px solid var(--border);font-size:12.5px;color:var(--muted);">
            Login with <code>username@domain</code> on port 21. Accounts are provisioned in vsftpd through the panel helper.
        </div>
    </div>
</div>

<script>
async function openFtpModal(acct) {
    acct = acct || {};
    const domains = <?php echo json_encode(array_map(fn($d) => $d['name'], $domains)); ?>;
    openModal({
        title: acct.id ? 'Edit FTP Account' : 'Add FTP Account',
        fields: [
            { id: 'ftp-user',     label: 'Username',                    type: 'text',   value: acct.username    || '', placeholder: 'e.g. web' },
            { id: 'ftp-domain',   label: 'Domain',                      type: 'select',
              options: domains.map(d => ({ value: d, label: d })),
              value: acct.domain || (domains[0] || '') },
            { id: 'ftp-pass',     label: acct.id ? 'New Password (blank to keep)' : 'Password', type: 'password', value: '', placeholder: 'min 6 characters' },
            { id: 'ftp-home',     label: 'Home Directory',              type: 'text',   value: acct.home_path  || 'public_html' },
            { id: 'ftp-quota',    label: 'Quota (MB)',                  type: 'number', value: acct.quota_mb ?? 100 }
        ],
        submit: 'Save',
        onSave: () => {
            const username = document.getElementById('ftp-user').value.trim();
            const domain = document.getElementById('ftp-domain').value;
            const payload = {
                username: username,
                domain: domain,
                password: document.getElementById('ftp-pass').value,
                home_path: document.getElementById('ftp-home').value.trim() || 'public_html',
                quota_mb: parseInt(document.getElementById('ftp-quota').value || '100', 10)
            };
            return acct.id
                ? apiRequest('/ftp/' + acct.id, 'PUT', payload)
                : apiRequest('/ftp', 'POST', payload);
        }
    });
    const passField = document.getElementById('ftp-pass');
    if (passField && acct.id) passField.removeAttribute('required');
}

async function connectFtp(id, btn) {
    const orig = btn.textContent;
    btn.disabled = true;
    apiRequest('/ftp/' + id + '/connect', 'POST', {})
        .then(d => {
            toast('FTP connection details\n\nHost: ' + d.host + '\nPort: ' + d.port + '\nUser: ' + d.user + '\nHome: ' + d.home + '\n\nUse the password set for this account.', 'ok');
        })
        .catch(e => { toast(e.message, 'err'); })
        .finally(() => { btn.disabled = false; btn.textContent = orig; });
}

async function disconnectFtp(sessionId, btn) {
    if (!(await confirmDialog('Disconnect this FTP session?'))) return;
    btn.disabled = true;
    apiRequest('/ftp/disconnect', 'POST', { session_id: sessionId })
        .then(() => { toast('Session disconnected'); btn.closest('tr').remove(); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}

async function deleteFtp(id, btn) {
    if (!(await confirmDialog('Delete this FTP account and its sessions?'))) return;
    btn.disabled = true;
    apiRequest('/ftp/' + id, 'DELETE', {})
        .then(() => { toast('Account deleted'); btn.closest('tr').remove(); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
</script>