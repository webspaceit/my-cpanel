<?php
$wg        = $wg ?? ['installed' => false, 'active' => false, 'peers' => []];
$endpoint  = $endpoint ?? '';
$installed = !empty($wg['installed']);
$active    = !empty($wg['active']);
$peers     = $wg['peers'] ?? [];
$iface     = $wg['iface'] ?? 'wg0';
$port      = (int)($wg['port'] ?? 51820);
$epHost    = $endpoint !== '' ? $endpoint : (string)($_SERVER['HTTP_HOST'] ?? '');
$epHost    = preg_replace('/:\d+$/', '', $epHost);
$epDisplay = (strpos($epHost, ':') !== false ? '[' . $epHost . ']' : $epHost) . ':' . $port;
$fmtHs = function ($ts) {
    $ts = (int)$ts;
    if ($ts <= 0) return 'Never';
    $ago = max(0, time() - $ts);
    if ($ago < 60) return $ago . ' sec ago';
    if ($ago < 3600) return floor($ago / 60) . ' min ago';
    if ($ago < 86400) return floor($ago / 3600) . ' hr ago';
    return date('M j, Y H:i', $ts);
};
?>
<div class="page-head">
    <div>
        <h1>&#128274; WireGuard VPN</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Connect your PC to this server through an encrypted VPN tunnel.</p>
    </div>
    <?php if ($installed): ?>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="button" class="btn btn-secondary" onclick="wgToggle()"><?php echo $active ? 'Turn VPN Off' : 'Turn VPN On'; ?></button>
        <button type="button" class="btn btn-primary" onclick="wgAddPeer()">+ Add Peer</button>
    </div>
    <?php endif; ?>
</div>

<?php if (!$installed): ?>
<div class="panel">
    <div class="panel-body">
        <p style="font-weight:600;">WireGuard is not set up on this server yet.</p>
        <p style="color:var(--muted);font-size:13px;margin-top:6px;">On the Linux server, install the <code>wireguard</code> package and create <code>/etc/wireguard/wg0.conf</code>. On the local Windows computer this page has no VPN to manage.</p>
    </div>
</div>
<?php else: ?>

<div class="panel">
    <div class="panel-head">VPN Server</div>
    <div class="panel-body" style="padding:0;">
        <table class="data table-compact">
            <tbody>
                <tr>
                    <td style="width:220px;"><strong>Status</strong></td>
                    <td><span class="badge <?php echo $active ? 'badge-ok' : 'badge-warn'; ?>"><?php echo $active ? 'Active' : 'Inactive'; ?></span></td>
                </tr>
                <tr>
                    <td><strong>Interface</strong></td>
                    <td class="mono"><?php echo e($iface); ?></td>
                </tr>
                <tr>
                    <td><strong>Server VPN address</strong></td>
                    <td class="mono"><?php echo e($wg['address']); ?></td>
                </tr>
                <tr>
                    <td><strong>Listening port</strong></td>
                    <td class="mono"><?php echo $port; ?>/udp</td>
                </tr>
                <tr>
                    <td><strong>Endpoint (for the PC app)</strong></td>
                    <td class="mono"><?php echo e($epDisplay); ?></td>
                </tr>
                <tr>
                    <td><strong>Server public key</strong></td>
                    <td class="mono" style="word-break:break-all;"><?php echo e($wg['public_key']); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<div class="panel mt">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
        <span>VPN Peers (PC Clients)</span>
        <button type="button" class="btn btn-primary btn-sm" onclick="wgAddPeer()">+ Add Peer</button>
    </div>
    <div class="panel-body" style="padding:0;overflow-x:auto;">
        <table class="data" style="width:100%;">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>VPN Address</th>
                    <th>Last Handshake</th>
                    <th>Received</th>
                    <th>Sent</th>
                    <th>Options</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($peers)): ?>
                <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:20px;">No peers yet. Click Add Peer to make a client config for your PC.</td></tr>
                <?php endif; ?>
                <?php foreach ($peers as $p): $pn = (string)($p['name'] ?? ''); ?>
                <tr>
                    <td style="font-weight:600;"><?php echo $pn !== '' ? e($pn) : '(unnamed)'; ?></td>
                    <td class="mono"><?php echo e($p['allowed_ips'] ?? ''); ?></td>
                    <td><?php echo e($fmtHs($p['latest_handshake'] ?? 0)); ?></td>
                    <td><?php echo e(Host::formatBytes($p['rx'] ?? 0, 1)); ?></td>
                    <td><?php echo e(Host::formatBytes($p['tx'] ?? 0, 1)); ?></td>
                    <td style="white-space:nowrap;">
                        <?php if ($pn !== '' && !empty($p['has_config'])): ?>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="wgShowConfig('<?php echo e($pn); ?>')">Show Config</button>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="wgDownload('<?php echo e($pn); ?>')">Download</button>
                        <?php endif; ?>
                        <?php if ($pn !== ''): ?>
                        <button type="button" class="btn btn-danger btn-sm" onclick="wgDelete('<?php echo e($pn); ?>')">Delete</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="wg-config-overlay" class="modal-overlay hidden">
    <div class="modal modal-wide">
        <div class="modal-head">
            <h3 id="wg-config-title">Client Config</h3>
            <button type="button" class="modal-close" onclick="wgCloseConfig()">&times;</button>
        </div>
        <div class="modal-body">
            <p style="font-size:13px;color:var(--muted);margin-bottom:8px;">Save this text as <strong id="wg-config-file">wireguard.conf</strong>. Then import the file in the WireGuard app on your PC. Keep the file private.</p>
            <textarea id="wg-config-text" class="form-control" rows="14" readonly style="width:100%;font-family:monospace;font-size:12px;"></textarea>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="wgCloseConfig()">Close</button>
                <button type="button" class="btn btn-primary" onclick="wgCopyConfig()">Copy</button>
                <button type="button" class="btn btn-primary" onclick="wgDownloadCurrent()">Download File</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
var wgCurrent = { name: '', config: '', reloadOnClose: false };

function wgAddPeer() {
    openModal({
        title: 'Add VPN Peer',
        fields: [
            { id: 'wg-name', label: 'Peer Name', type: 'text', placeholder: 'my-pc', hint: 'Lowercase letters, numbers, - and _ only. Example: my-pc' },
            { id: 'wg-allowed', label: 'Send Through VPN (Allowed IPs)', type: 'text', value: '0.0.0.0/0', hint: '0.0.0.0/0 = all PC traffic. For one server only, put its IP with /32, for example 204.12.233.110/32. For the VPN network only, use 10.8.0.0/24.' },
            { id: 'wg-dns', label: 'DNS Server (optional)', type: 'text', value: '1.1.1.1', hint: 'Leave empty to keep the DNS settings of the PC.' }
        ],
        submit: 'Add Peer',
        onSave: () => {
            var name = document.getElementById('wg-name').value.trim().toLowerCase();
            return apiRequest('/network/wireguard/peers', 'POST', {
                name: name,
                allowed_ips: document.getElementById('wg-allowed').value.trim(),
                dns: document.getElementById('wg-dns').value.trim()
            }).then(res => {
                toast(res.message || 'Peer added');
                setTimeout(() => wgOpenConfig(res.name || name, res.config || '', true), 350);
                return 'close';
            });
        }
    });
}

function wgOpenConfig(name, config, reloadOnClose) {
    wgCurrent = { name: name, config: config || '', reloadOnClose: !!reloadOnClose };
    document.getElementById('wg-config-title').textContent = 'Client Config: ' + name;
    document.getElementById('wg-config-file').textContent = 'wireguard-' + name + '.conf';
    document.getElementById('wg-config-text').value = wgCurrent.config;
    document.getElementById('wg-config-overlay').classList.remove('hidden');
}

function wgCloseConfig() {
    var overlay = document.getElementById('wg-config-overlay');
    if (overlay) overlay.classList.add('hidden');
    if (wgCurrent.reloadOnClose) {
        wgCurrent.reloadOnClose = false;
        location.reload();
    }
}

function wgShowConfig(name) {
    apiRequest('/network/wireguard/config', 'POST', { name: name })
        .then(res => wgOpenConfig(name, res.config || '', false))
        .catch(e => toast(e.message, 'err'));
}

function wgSaveFile(name, config) {
    if (!config) return;
    var blob = new Blob([config], { type: 'text/plain' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'wireguard-' + name + '.conf';
    document.body.appendChild(a);
    a.click();
    setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
}

function wgDownloadCurrent() {
    if (!wgCurrent.config) return;
    wgSaveFile(wgCurrent.name, wgCurrent.config);
}

function wgDownload(name) {
    apiRequest('/network/wireguard/config', 'POST', { name: name })
        .then(res => { wgSaveFile(name, res.config || ''); toast('Config file downloaded'); })
        .catch(e => toast(e.message, 'err'));
}

function wgCopyConfig() {
    var ta = document.getElementById('wg-config-text');
    if (!ta) return;
    ta.select();
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(ta.value).then(() => toast('Config copied')).catch(() => {
            try { document.execCommand('copy'); toast('Config copied'); } catch (e) { toast('Copy failed. Select the text and copy it.', 'err'); }
        });
    } else {
        try { document.execCommand('copy'); toast('Config copied'); } catch (e) { toast('Copy failed. Select the text and copy it.', 'err'); }
    }
}

async function wgDelete(name) {
    if (!(await confirmDialog('Delete peer "' + name + '"? Devices that use its config lose VPN access.'))) return;
    apiRequest('/network/wireguard/peers/' + encodeURIComponent(name), 'DELETE')
        .then(res => { toast(res.message || 'Peer deleted'); setTimeout(() => location.reload(), 350); })
        .catch(e => toast(e.message, 'err'));
}

async function wgToggle() {
    var active = <?php echo $active ? 'true' : 'false'; ?>;
    var msg = active ? 'Turn the VPN server off? Connected devices lose the VPN tunnel.' : 'Turn the VPN server on?';
    if (!(await confirmDialog(msg))) return;
    apiRequest('/network/wireguard/toggle', 'POST', { active: active ? 0 : 1 })
        .then(res => { toast(res.message || 'Saved'); setTimeout(() => location.reload(), 350); })
        .catch(e => toast(e.message, 'err'));
}
</script>
