<div class="page-head">
    <h1>&#129302; MCP Configuration</h1>
    <button class="btn btn-success" onclick="createToken()">+ Create MCP token</button>
</div>

<div class="alert info">
    The Model Context Protocol endpoint lets MCP-capable assistants (Claude Desktop, Cursor, VS Code, custom agents) read hosting inventory with a scoped token. All tools are read-only.
</div>

<div class="tool-grid">
    <div class="panel">
        <div class="panel-head">&#128279; Endpoint</div>
        <div class="panel-body">
            <div class="codebox" id="mcp-endpoint"><?php echo e($endpoint); ?></div>
            <div class="mt"><button class="btn btn-secondary btn-sm" onclick="copyText(document.getElementById('mcp-endpoint').textContent,this)">Copy endpoint</button></div>
            <p class="muted" style="font-size:12px;margin-top:12px;">Send <code>Authorization: Bearer &lt;token&gt;</code> with every JSON-RPC request.</p>
            <h3 style="font-size:14px;margin:18px 0 8px;">Client configuration</h3>
            <pre class="codebox" id="mcp-config">{
  "mcpServers": {
    "web-control-panel": {
      "url": "<?php echo e($endpoint); ?>",
      "headers": { "Authorization": "Bearer YOUR_TOKEN" }
    }
  }
}</pre>
            <button class="btn btn-secondary btn-sm mt" onclick="copyText(document.getElementById('mcp-config').textContent,this)">Copy config</button>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">&#128295; Available tools</div>
        <div class="panel-body" style="padding:0;">
            <table class="data table-compact">
                <tbody>
                <?php foreach ([
                    ['list_domains', 'Domains with type, document root and status'],
                    ['list_databases', 'MySQL databases with sizes and users'],
                    ['list_mailboxes', 'Email accounts, quotas and state'],
                    ['list_dns_records', 'DNS records for one domain'],
                    ['list_cron_jobs', 'Scheduled cron jobs'],
                    ['system_status', 'PHP/MySQL versions, services and counts'],
                ] as [$name, $desc]): ?>
                    <tr><td class="mono" style="width:180px;"><strong><?php echo e($name); ?></strong></td><td class="muted"><?php echo e($desc); ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="panel mt">
    <div class="panel-head">&#128273; Tokens</div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($tokens)): ?>
            <div class="empty-state">No MCP tokens yet. Create one to connect an assistant.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Name</th><th>Prefix</th><th>Created</th><th class="right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($tokens as $t): ?>
                <tr>
                    <td><strong><?php echo e($t['name']); ?></strong></td>
                    <td class="mono"><?php echo e($t['prefix']); ?>…</td>
                    <td class="muted"><?php echo date('Y-m-d H:i', strtotime($t['created'])); ?></td>
                    <td class="right"><button class="btn btn-danger btn-sm" onclick="deleteToken('<?php echo e($t['id']); ?>',this)">Revoke</button></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<div class="panel mt">
    <div class="panel-head">&#9432; Notes</div>
    <div class="panel-body" style="font-size:13px;line-height:1.8;color:var(--muted);">
        <p>Tokens are stored as SHA-256 hashes. The plaintext token is displayed once when created.</p>
        <p>Revoke a token here at any time; requests using it fail immediately.</p>
        <p>This endpoint is public over HTTPS but requires a valid token. Serve the panel over TLS.</p>
    </div>
</div>

<script>
async function createToken() {
    openModal({
        title: 'Create MCP Token',
        fields: [{id: 'mcp-name', label: 'Token name', type: 'text', placeholder: 'Claude Desktop'}],
        submit: 'Create token',
        onSave: () => apiRequest('/config/mcp/tokens', 'POST', {name: document.getElementById('mcp-name').value})
            .then(r => {
                if (r.token) {
                    prompt('Copy this token now — it is shown only once:', r.token);
                }
                return r;
            })
    });
}
async function deleteToken(id, btn) {
    if (!(await confirmDialog('Revoke this MCP token?'))) return;
    btn.disabled = true;
    apiRequest('/config/mcp/tokens/' + id, 'DELETE').then(() => { toast('Revoked'); btn.closest('tr').remove(); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
function copyText(text, btn) {
    navigator.clipboard?.writeText(text).then(() => toast('Copied')).catch(() => toast('Copy failed', 'err'));
}
</script>
