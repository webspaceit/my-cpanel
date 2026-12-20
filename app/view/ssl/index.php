<?php
$tab = $tab ?? 'certs';
$valid = 0; $expiring = 0;
foreach ($certs as $c) {
    $days = $c['status']['days'] ?? -1;
    if ($days >= 0 && $days > 30) $valid++;
    else $expiring++;
}
$tabs = [
    'certs'   => ['Certificates', '&#128274;'],
    'keys'    => ['Private Keys', '&#128273;'],
    'csr'     => ['Cert Signing Request', '&#128221;'],
    'install' => ['Install Certificate', '&#128229;'],
    'auto'    => ['Automatic SSL', '&#9989;'],
];
?>
<div class="page-head">
    <h1>&#128274; SSL / TLS</h1>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button class="btn btn-success" onclick="openGenModal()">+ Self-Signed</button>
        <?php if ($hosting['certbot']): ?><button class="btn btn-primary" onclick="autoAll(this)">Run AutoSSL</button><?php endif; ?>
    </div>
</div>

<div class="tabs">
    <?php foreach ($tabs as $key => [$label, $icon]): ?>
        <a href="<?php echo $base; ?>/ssl?tab=<?php echo $key; ?>" class="<?php echo $tab === $key ? 'active' : ''; ?>"><span class="tab-ico"><?php echo $icon; ?></span> <?php echo $label; ?></a>
    <?php endforeach; ?>
</div>

<?php if (!$hosting['available']): ?>
<div class="alert">
    Hosting engine not detected. Certificates can be generated and stored here; installing them on the web server needs <code>deploy/ubuntu/install.sh</code>.
</div>
<?php endif; ?>

<?php if ($tab === 'certs'): ?>
<div class="grid" style="margin-bottom:20px;">
    <div class="stat-card"><div class="stat-icon" style="background:var(--accent, #3b5648);">&#128274;</div><div><div class="stat-value"><?php echo count($certs); ?></div><div class="stat-label">Certificates</div></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:#4f8a5f;">&#10004;</div><div><div class="stat-value"><?php echo $valid; ?></div><div class="stat-label">Valid</div></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:#a2484f;">&#9888;</div><div><div class="stat-value"><?php echo $expiring; ?></div><div class="stat-label">Expiring / expired</div></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:#5f6b5a;">&#127760;</div><div><div class="stat-value"><?php echo count(array_unique(array_column($certs, 'domain_name'))); ?></div><div class="stat-label">Domains covered</div></div></div>
</div>
<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>Installed Certificates</span>
        <div style="display:flex;gap:8px;"><button class="btn btn-success btn-sm" onclick="openGenModal()">Generate Self-Signed</button><button class="btn btn-secondary btn-sm" onclick="installSsl()">Install Custom</button></div>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($certs)): ?><div class="empty-state">No certificates yet. Generate a self-signed certificate or run Automatic SSL.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Domain</th><th>Source</th><th>Issuer</th><th>Valid To</th><th>Status</th><th class="right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($certs as $c): ?>
                <tr>
                    <td style="font-weight:600;">&#128274; <?php echo e($c['domain_name']); ?></td>
                    <td><span class="badge <?php echo $c['source'] === 'self-signed' ? 'badge-warn' : 'badge-ok'; ?>"><?php echo e($c['source']); ?></span></td>
                    <td class="muted" style="font-size:12.5px;"><?php echo e($c['issuer'] ?: '—'); ?></td>
                    <td><?php echo $c['valid_to'] ? date('Y-m-d', strtotime($c['valid_to'])) : '—'; ?></td>
                    <td><span class="badge <?php echo ($c['status']['days'] ?? -1) > 30 ? 'badge-ok' : 'badge-warn'; ?>"><?php echo e($c['status']['label']); ?></span></td>
                    <td class="right" style="white-space:nowrap;">
                        <a class="btn btn-secondary btn-sm" href="<?php echo $base; ?>/ssl/pem?id=<?php echo (int)$c['id']; ?>">PEM</a>
                        <?php if (!empty($c['key_pem'])): ?><button class="btn btn-primary btn-sm" onclick="deployCert(<?php echo (int)$c['id']; ?>,this)">Install on server</button><?php endif; ?>
                        <button class="btn btn-danger btn-sm" onclick="deleteCert(<?php echo (int)$c['id']; ?>,this)">Delete</button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($tab === 'keys'): ?>
<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#128273; Private Keys</span>
        <button class="btn btn-success btn-sm" onclick="keyModal()">+ Generate Key</button>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($keys)): ?><div class="empty-state">No private keys stored.</div>
        <?php else: ?>
        <table class="data"><thead><tr><th>Name</th><th>Bits</th><th>Created</th><th class="right">Actions</th></tr></thead><tbody>
        <?php foreach ($keys as $k): ?>
            <tr><td><strong><?php echo e($k['name']); ?></strong></td><td><?php echo (int)$k['bits']; ?></td><td class="muted"><?php echo date('Y-m-d H:i', strtotime($k['created_at'])); ?></td>
            <td class="right"><a class="btn btn-secondary btn-sm" href="<?php echo $base; ?>/ssl/key?id=<?php echo (int)$k['id']; ?>">Download</a>
            <button class="btn btn-danger btn-sm" onclick="deleteKey(<?php echo (int)$k['id']; ?>,this)">Delete</button></td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($tab === 'csr'): ?>
<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#128221; Certificate Signing Requests</span>
        <button class="btn btn-success btn-sm" onclick="csrModal()">+ Generate CSR</button>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($csrs)): ?><div class="empty-state">No signing requests. Generate one, send it to your CA, then install the issued certificate.</div>
        <?php else: ?>
        <table class="data"><thead><tr><th>Domain</th><th>Created</th><th class="right">Actions</th></tr></thead><tbody>
        <?php foreach ($csrs as $c): ?>
            <tr><td><strong><?php echo e($c['domain_name']); ?></strong></td><td class="muted"><?php echo date('Y-m-d H:i', strtotime($c['created_at'])); ?></td>
            <td class="right"><a class="btn btn-secondary btn-sm" href="<?php echo $base; ?>/ssl/csr?id=<?php echo (int)$c['id']; ?>">Download CSR</a>
            <button class="btn btn-danger btn-sm" onclick="deleteCsr(<?php echo (int)$c['id']; ?>,this)">Delete</button></td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($tab === 'install'): ?>
<div class="tool-grid">
    <div class="panel">
        <div class="panel-head">&#128229; Install a Certificate</div>
        <div class="panel-body">
            <label for="crt-domain" style="margin-top:0;">Domain</label>
            <input id="crt-domain" placeholder="example.com" list="ssl-domains">
            <datalist id="ssl-domains"><?php foreach ($domains as $d): ?><option value="<?php echo e($d['name']); ?>"><?php endforeach; ?></datalist>
            <label for="crt-cert">Certificate PEM</label>
            <textarea id="crt-cert" rows="7" placeholder="-----BEGIN CERTIFICATE-----"></textarea>
            <label for="crt-key">Private key PEM</label>
            <textarea id="crt-key" rows="6" placeholder="-----BEGIN PRIVATE KEY-----"></textarea>
            <label style="display:flex;align-items:center;gap:8px;font-weight:400;">
                <input type="checkbox" id="crt-deploy" style="width:auto;" <?php echo $hosting['available'] ? 'checked' : ''; ?>>
                Install on the web server (writes the vhost and reloads nginx/apache)
            </label>
            <div class="mt"><button class="btn btn-primary" onclick="installSsl(true)">Install certificate</button></div>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">&#9432; Format</div>
        <div class="panel-body" style="font-size:13px;line-height:1.8;color:var(--muted);">
            <p>Paste the full chain certificate followed by the private key. PEM blocks must start with <code>-----BEGIN</code>.</p>
            <p>Certificates are stored in the panel database and copied to <code>/etc/ssl/cpanel/&lt;domain&gt;.crt</code> and <code>.key</code>.</p>
            <p>Use <a href="<?php echo $base; ?>/ssl?tab=auto">Automatic SSL</a> for a free Let's Encrypt certificate.</p>
        </div>
    </div>
</div>

<?php elseif ($tab === 'auto'): ?>
<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#9989; Automatic SSL (Let's Encrypt)</span>
        <div style="display:flex;gap:8px;">
            <?php if ($hosting['certbot']): ?><button class="btn btn-primary btn-sm" onclick="autoAll(this)">Run for all domains</button><?php endif; ?>
        </div>
    </div>
    <div class="panel-body">
        <?php if (!$hosting['certbot']): ?>
            <div class="alert err">certbot is not installed. Install it with <code>sudo apt install certbot python3-certbot-nginx</code> or run the installer.</div>
        <?php else: ?>
            <p class="muted" style="font-size:13px;margin-bottom:12px;">A domain's DNS A/AAAA record must point to this server before requesting a certificate. Certbot validates over HTTP on port 80.</p>
        <?php endif; ?>
        <?php if (empty($auto)): ?><div class="empty-state">No domains configured.</div>
        <?php else: ?>
        <table class="data"><thead><tr><th>Domain</th><th>Provisioned</th><th>HTTPS</th><th class="right">Actions</th></tr></thead><tbody>
        <?php foreach ($auto as $a): ?>
            <tr><td><strong><?php echo e($a['domain']); ?></strong></td>
            <td><?php echo $a['provisioned'] ? '<span class="badge badge-ok">Yes</span>' : '<span class="badge badge-warn">No</span>'; ?></td>
            <td><?php echo $a['ssl'] ? '<span class="badge badge-ok">Enabled</span>' : '<span class="badge badge-warn">HTTP only</span>'; ?></td>
            <td class="right" style="white-space:nowrap;">
                <button class="btn btn-primary btn-sm" onclick="autoOne('<?php echo e($a['domain']); ?>',this)"><?php echo $a['ssl'] ? 'Renew' : 'Issue SSL'; ?></button>
                <?php if ($a['ssl']): ?><button class="btn btn-secondary btn-sm" onclick="disableSsl('<?php echo e($a['domain']); ?>',this)">Disable</button><?php endif; ?>
            </td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
    </div>
</div>
<div class="panel"><div class="panel-head">&#9432; Renewal</div><div class="panel-body" style="font-size:13px;color:var(--muted);">The installer enables the <code>certbot.timer</code> systemd timer, which renews certificates automatically. Certificates are also copied to <code>/etc/ssl/cpanel/</code> for use by mail services.</div></div>
<?php endif; ?>

<script>
const HOSTING = <?php echo json_encode($hosting); ?>;
async function openGenModal() {
    openModal({
        title: 'Generate Self-Signed Certificate',
        fields: [
            { id: 'csr-domain', label: 'Domain Name', type: 'text', placeholder: 'example.com' },
            { id: 'csr-deploy', label: 'Install on web server?', type: 'select', options: [{value:'0',label:'Store only'},{value:'1',label:'Install + reload web server'}] }
        ],
        submit: 'Generate (365 days)',
        onSave: () => apiRequest('/ssl', 'POST', {
            domain: document.getElementById('csr-domain').value.trim(),
            deploy: document.getElementById('csr-deploy').value === '1'
        })
    });
}
async function installSsl(scroll) {
    const domain = document.getElementById('crt-domain');
    if (!domain) { window.location = window.BASE_URL + '/ssl?tab=install'; return; }
    const cert = document.getElementById('crt-cert').value.trim();
    const key = document.getElementById('crt-key').value.trim();
    if (!domain.value || !cert) { toast('Domain and certificate are required', 'err'); return; }
    apiRequest('/ssl/install', 'POST', {
        domain: domain.value.trim(), cert_pem: cert, key_pem: key,
        deploy: document.getElementById('crt-deploy').checked
    }).then(r => { toast(r.message || 'Installed'); setTimeout(() => location.reload(), 600); })
      .catch(e => toast(e.message, 'err'));
}
async function deleteCert(id, btn) {
    if (!(await confirmDialog('Delete this certificate record?'))) return;
    btn.disabled = true;
    apiRequest('/ssl/delete', 'POST', {id}).then(() => { toast('Deleted'); btn.closest('tr').remove(); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
async function deployCert(id, btn) {
    btn.disabled = true;
    apiRequest('/ssl/deploy', 'POST', {id}).then(r => { toast(r.message || 'Installed'); setTimeout(() => location.reload(), 600); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
async function keyModal() {
    openModal({
        title: 'Generate Private Key',
        fields: [
            { id: 'key-name', label: 'Name', type: 'text', placeholder: 'example.com-2026' },
            { id: 'key-bits', label: 'Key size', type: 'select', options: [{value:'2048',label:'2048-bit RSA'},{value:'3072',label:'3072-bit RSA'},{value:'4096',label:'4096-bit RSA'}] }
        ],
        submit: 'Generate key',
        onSave: () => apiRequest('/ssl/keys', 'POST', {name: document.getElementById('key-name').value, bits: document.getElementById('key-bits').value})
    });
}
async function deleteKey(id, btn) {
    if (!(await confirmDialog('Delete this private key?'))) return;
    btn.disabled = true;
    apiRequest('/ssl/keys/' + id, 'DELETE').then(() => { toast('Deleted'); btn.closest('tr').remove(); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
async function csrModal() {
    const keys = <?php echo json_encode(array_map(fn($k) => ['value' => (string)$k['id'], 'label' => $k['name'] . ' (' . $k['bits'] . '-bit)'], $keys)); ?>;
    openModal({
        title: 'Generate Certificate Signing Request',
        fields: [
            { id: 'csr-dom', label: 'Domain', type: 'text', placeholder: 'example.com' },
            { id: 'csr-key', label: 'Private key', type: 'select', options: [{value:'',label:'Generate a new key'}, ...keys] },
            { id: 'csr-org', label: 'Organization', type: 'text', value: 'Web Control Panel' },
            { id: 'csr-country', label: 'Country (2 letters)', type: 'text', value: 'US' },
            { id: 'csr-email', label: 'Email', type: 'email', placeholder: 'admin@example.com' }
        ],
        submit: 'Generate CSR',
        onSave: () => apiRequest('/ssl/csrs', 'POST', {
            domain: document.getElementById('csr-dom').value,
            key_id: document.getElementById('csr-key').value,
            org: document.getElementById('csr-org').value,
            country: document.getElementById('csr-country').value,
            email: document.getElementById('csr-email').value
        }).then(r => { if (r.csr) { navigator.clipboard?.writeText(r.csr); toast('CSR generated and copied'); } return r; })
    });
}
async function deleteCsr(id, btn) {
    if (!(await confirmDialog('Delete this CSR?'))) return;
    btn.disabled = true;
    apiRequest('/ssl/csrs/' + id, 'DELETE').then(() => { toast('Deleted'); btn.closest('tr').remove(); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
async function autoOne(domain, btn) {
    btn.disabled = true;
    btn.textContent = 'Issuing…';
    apiRequest('/ssl/autossl', 'POST', {domain}).then(r => {
        if (!r.success) throw new Error(r.message || (r.results && Object.values(r.results)[0]?.message) || 'Failed');
        toast(r.message || 'Certificate issued');
        setTimeout(() => location.reload(), 800);
    }).catch(e => { toast(e.message, 'err'); btn.disabled = false; btn.textContent = 'Issue SSL'; });
}
async function autoAll(btn) {
    if (!(await confirmDialog('Request Let\'s Encrypt certificates for every domain? DNS must already point here.'))) return;
    btn.disabled = true;
    btn.textContent = 'Running…';
    apiRequest('/ssl/autossl', 'POST', {all: 1}).then(r => {
        toast(r.message || 'Finished');
        setTimeout(() => location.reload(), 1000);
    }).catch(e => { toast(e.message, 'err'); btn.disabled = false; btn.textContent = 'Run AutoSSL'; });
}
async function disableSsl(domain, btn) {
    if (!(await confirmDialog('Disable HTTPS for ' + domain + '?'))) return;
    btn.disabled = true;
    apiRequest('/ssl/disable', 'POST', {domain}).then(r => { toast(r.message || 'Disabled'); setTimeout(() => location.reload(), 600); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
</script>
