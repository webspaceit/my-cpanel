<div class="page-head">
    <h1>&#128273; API Keys</h1>
    <button class="btn btn-success" onclick="openCreateKey()">+ Generate New Key</button>
</div>

<div class="panel" style="margin-bottom:20px;">
    <div class="panel-head">About API Keys</div>
    <div class="panel-body" style="font-size:14px;line-height:1.8;">
        <p>API keys allow external applications to authenticate with this control panel's JSON API without using your admin password.</p>
        <p style="color:var(--muted);margin-top:6px;">Each key can be scoped to <strong>read-only</strong> or <strong>full access</strong>. Treat keys like passwords — never share them publicly.</p>
    </div>
</div>

<div class="panel">
    <div class="panel-head">Your API Keys</div>
    <div class="panel-body" style="padding:0;" id="keys-table-wrap">
        <?php if (empty($keys)): ?>
        <div class="empty-state">No API keys yet. Generate one to get started.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Name</th><th>Key</th><th>Permissions</th><th>Created</th><th style="text-align:right;">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($keys as $k): ?>
                <tr data-id="<?php echo htmlspecialchars($k['id']); ?>">
                    <td style="font-weight:600;"><?php echo htmlspecialchars($k['name']); ?></td>
                    <td>
                        <code style="font-size:12px;background:#f7f8f2;padding:3px 8px;border-radius:4px;user-select:all;">
                            <?php echo htmlspecialchars(substr($k['key'],0,16)); ?>…
                        </code>
                        <button class="btn btn-secondary btn-sm" style="margin-left:6px;"
                                onclick="copyKey('<?php echo htmlspecialchars($k['key'],ENT_QUOTES); ?>')">Copy</button>
                    </td>
                    <td><span class="badge <?php echo $k['permissions']==='full' ? 'badge-ok' : 'badge-file'; ?>">
                        <?php echo ucfirst(htmlspecialchars($k['permissions'])); ?>
                    </span></td>
                    <td style="color:var(--muted);font-size:13px;"><?php echo htmlspecialchars($k['created_at']); ?></td>
                    <td style="text-align:right;">
                        <button class="btn btn-danger btn-sm" onclick="deleteKey(this)">Revoke</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<div class="panel">
    <div class="panel-head">Usage Example</div>
    <div class="panel-body">
        <p style="font-size:13px;color:var(--muted);margin-bottom:10px;">Include your API key in every request as a header:</p>
        <pre style="background:#0b1511;color:#abb2bf;padding:14px;border-radius:6px;font-size:13px;overflow-x:auto;">curl -H "X-API-Key: YOUR_KEY" \
     -H "X-CSRF: YOUR_CSRF_TOKEN" \
     <?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'); ?><?php echo $base; ?>/api/users</pre>
    </div>
</div>

<script>
async function openCreateKey() {
    openModal({
        title: '&#128273; Generate New API Key',
        fields: [
            { id: 'key-name', label: 'Key Name (e.g. "My App")', type: 'text', placeholder: 'My Application' },
            { id: 'key-perms', label: 'Permissions', type: 'select', options: [
                { value: 'read', label: 'Read only (GET requests)' },
                { value: 'full', label: 'Full access (GET + POST + DELETE)' }
            ]}
        ],
        submit: 'Generate Key',
        onSave: () => apiRequest('/config/api-keys', 'POST', {
            name:        document.getElementById('key-name').value.trim(),
            permissions: document.getElementById('key-perms').value
        })
    });
}

async function copyKey(key) {
    navigator.clipboard.writeText(key).then(() => toast('API key copied to clipboard'));
}

async function deleteKey(btn) {
    const tr = btn.closest('tr');
    const id = tr.dataset.id;
    if (!(await confirmDialog('Revoke this API key? Apps using it will lose access immediately.'))) return;
    fetch(window.BASE_URL + '/api/config/api-keys/' + encodeURIComponent(id), {
        method: 'DELETE',
        headers: { 'X-CSRF': (document.querySelector('meta[name="csrf"]') || {}).content || '' }
    })
    .then(r => r.json())
    .then(d => { if (d.success) { toast('Key revoked'); tr.remove(); } })
    .catch(e => toast(e.message, 'err'));
}
</script>
