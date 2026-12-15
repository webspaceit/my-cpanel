<?php
$section = $section ?? 'overview';
$score = (int) ($audit['score'] ?? 0);
$scoreOk = $score >= 80;
$scoreColor = $scoreOk ? '#63d69a' : ($score >= 50 ? '#f3c56b' : '#ef8a7d');
$checks = $audit['checks'] ?? [];
$passed = count(array_filter($checks, fn($c) => !empty($c['ok'])));
$totalChecks = count($checks);
?>
<div class="page-head">
    <div>
        <h1>&#128737; Security Center</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Audit your server security and manage the firewall, SSH and blocked IPs.</p>
    </div>
    <a class="btn btn-secondary" href="<?php echo $base; ?>/security/ssh">&#128272; SSH Settings</a>
</div>

<div class="tabs">
    <a href="<?php echo $base; ?>/security" class="<?php echo $section === 'overview' ? 'active' : ''; ?>">Overview</a>
    <a href="<?php echo $base; ?>/security/firewall" class="<?php echo $section === 'firewall' ? 'active' : ''; ?>">Firewall</a>
    <a href="<?php echo $base; ?>/security/fail2ban" class="<?php echo $section === 'fail2ban' ? 'active' : ''; ?>">Fail2ban</a>
    <a href="<?php echo $base; ?>/security/ssh" class="<?php echo $section === 'ssh' ? 'active' : ''; ?>">SSH</a>
    <a href="<?php echo $base; ?>/security/ip-blocker" class="<?php echo $section === 'ip-blocker' ? 'active' : ''; ?>">IP Blocker</a>
</div>

<div class="st-hero" style="margin-bottom:22px;">
    <div class="st-hero-main" style="flex:1 1 360px;">
        <div class="st-kicker">SECURITY OVERVIEW</div>
        <div class="st-hero-title">
            <span class="st-hero-dot <?php echo $scoreOk ? '' : 'warn'; ?>"></span>
            <?php echo $scoreOk ? 'Your server is well protected' : 'Security needs attention'; ?>
        </div>
        <p class="st-hero-sub">Security score: <strong style="color:#fff;"><?php echo $score; ?>%</strong> &middot; <?php echo $passed; ?> of <?php echo $totalChecks; ?> checks passed.</p>
        <div class="st-hero-bar"><i style="width:<?php echo max(0, min(100, $score)); ?>%;background:<?php echo $scoreColor; ?>;"></i></div>
    </div>
    <div class="st-hero-meta">
        <div><span>Firewall (ufw)</span><strong><?php echo $firewall['active'] ? 'Active' : 'Inactive'; ?></strong></div>
        <div><span>Fail2ban</span><strong><?php echo $fail2ban['active'] ? count($fail2ban['jails']) . ' jail' . (count($fail2ban['jails']) === 1 ? '' : 's') : 'Inactive'; ?></strong></div>
        <div><span>SSH Port</span><strong><?php echo (int) $ssh['port']; ?></strong></div>
    </div>
</div>

<?php if ($section === 'overview'): ?>
<div class="tool-grid">
    <div class="panel">
        <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
            <span>Security audit</span>
            <span class="badge <?php echo $passed === $totalChecks ? 'badge-ok' : 'badge-warn'; ?>"><?php echo $passed; ?> / <?php echo $totalChecks; ?> passed</span>
        </div>
        <div class="panel-body" style="padding:0;">
            <table class="data table-compact">
                <tbody>
                <?php foreach ($audit['checks'] as $c): ?>
                    <tr>
                        <td style="width:30px;"><?php echo $c['ok'] ? '<span class="status-dot up"></span>' : '<span class="status-dot down"></span>'; ?></td>
                        <td><strong><?php echo e($c['name']); ?></strong><div class="muted" style="font-size:12px;"><?php echo e($c['hint']); ?></div></td>
                        <td class="right"><span class="badge <?php echo $c['ok'] ? 'badge-ok' : 'badge-warn'; ?>"><?php echo $c['ok'] ? 'Pass' : 'Fix'; ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">Recent failed logins</div>
        <div class="panel-body" style="padding:0;">
            <?php if (empty($failures['by_ip'])): ?><div class="empty-state">No failed SSH logins found.</div>
            <?php else: ?>
            <table class="data table-compact"><thead><tr><th>IP</th><th class="right">Attempts</th></tr></thead><tbody>
            <?php foreach (array_slice($failures['by_ip'], 0, 12, true) as $ip => $n): ?>
                <tr><td class="mono"><?php echo e($ip); ?></td><td class="right"><?php echo (int)$n; ?>
                    <button class="btn btn-danger btn-sm" onclick="blockIp('<?php echo e($ip); ?>',this)">Block</button></td></tr>
            <?php endforeach; ?>
            </tbody></table>
            <?php endif; ?>
        </div>
    </div>
</div>
<div class="panel mt">
    <div class="panel-head">Certificates</div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($certs)): ?><div class="empty-state">No certificates installed. Visit <a href="<?php echo $base; ?>/ssl?tab=auto">Automatic SSL</a>.</div>
        <?php else: ?>
        <table class="data table-compact"><thead><tr><th>Domain</th><th>Issuer</th><th>Expires</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($certs as $c): $status = (new SslCert())->status($c); ?>
            <tr><td><strong><?php echo e($c['domain_name']); ?></strong></td><td class="muted"><?php echo e($c['issuer'] ?: '—'); ?></td><td><?php echo $c['valid_to'] ? date('Y-m-d', strtotime($c['valid_to'])) : '—'; ?></td>
            <td><span class="badge <?php echo str_starts_with($status['label'], 'Valid') ? 'badge-ok' : 'badge-warn'; ?>"><?php echo e($status['label']); ?></span></td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($section === 'firewall'): ?>
<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#128293; UFW Firewall — <?php echo $firewall['active'] ? 'active' : 'inactive'; ?></span>
        <div style="display:flex;gap:8px;">
            <button class="btn btn-success btn-sm" onclick="fwAction('enable',this)">Enable</button>
            <button class="btn btn-secondary btn-sm" onclick="fwAction('disable',this)">Disable</button>
        </div>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($firewall['rules'])): ?><div class="empty-state">No firewall rules.</div>
        <?php else: ?>
        <table class="data table-compact"><thead><tr><th>#</th><th>To</th><th>Action</th><th class="right">Delete</th></tr></thead><tbody>
        <?php foreach ($firewall['rules'] as $r): ?>
            <tr><td><?php echo (int)$r['number']; ?></td><td class="mono"><?php echo e($r['to']); ?></td><td><?php echo e($r['action']); ?></td>
            <td class="right"><button class="btn btn-danger btn-sm" onclick="fwDelete(<?php echo (int)$r['number']; ?>,this)">Delete</button></td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
    </div>
</div>
<div class="panel">
    <div class="panel-head">Add rule</div>
    <div class="panel-body">
        <div style="display:grid;grid-template-columns:1fr 1fr auto;gap:12px;align-items:end;">
            <div><label style="margin-top:0;">Port or IP/CIDR</label><input id="fw-target" placeholder="8080/tcp or 203.0.113.10"></div>
            <div><label style="margin-top:0;">Action</label><select id="fw-action"><option value="allow">Allow</option><option value="deny">Deny</option></select></div>
            <button class="btn btn-primary" onclick="fwAdd(this)">Add rule</button>
        </div>
        <p class="muted" style="font-size:12px;margin-top:10px;">Keep SSH and the web ports open. The installer allows 22, 80, 443, 25, 587, 993, 21 and 53.</p>
    </div>
</div>
<div class="panel mt"><div class="panel-head">Raw ufw status</div><div class="panel-body"><pre class="codebox"><?php echo e($firewall['raw']); ?></pre></div></div>

<?php elseif ($section === 'fail2ban'): ?>
<div class="panel">
    <div class="panel-head">&#128683; Fail2ban jails</div>
    <div class="panel-body" style="padding:0;">
        <?php if (!$fail2ban['installed']): ?>
            <div class="empty-state">Fail2ban is not installed. The Ubuntu installer configures it automatically.</div>
        <?php elseif (empty($fail2ban['jails'])): ?>
            <div class="empty-state">No active jails. Fail2ban may be stopped.</div>
        <?php else: ?>
        <table class="data table-compact"><thead><tr><th>Jail</th><th>Currently banned</th><th>Banned IPs</th></tr></thead><tbody>
        <?php foreach ($fail2ban['jails'] as $j): ?>
            <tr><td><strong><?php echo e($j['name']); ?></strong></td><td><?php echo (int)$j['banned']; ?></td>
            <td>
                <?php foreach ($j['banned_ips'] as $ip): ?>
                    <span class="badge badge-warn" style="display:inline-flex;gap:6px;align-items:center;margin:2px;"><?php echo e($ip); ?>
                        <button class="btn btn-secondary btn-sm" style="padding:1px 5px;" onclick="unban('<?php echo e($j['name']); ?>','<?php echo e($ip); ?>',this)">unban</button></span>
                <?php endforeach; ?>
                <?php if (empty($j['banned_ips'])): ?><span class="muted">none</span><?php endif; ?>
            </td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
    </div>
</div>
<div class="panel mt"><div class="panel-head">Raw status</div><div class="panel-body"><pre class="codebox"><?php echo e($fail2ban['raw']); ?></pre></div></div>

<?php elseif ($section === 'ssh'): ?>
<div class="tool-grid">
    <div class="panel">
        <div class="panel-head">&#128272; SSH Server</div>
        <div class="panel-body">
            <label for="ssh-port" style="margin-top:0;">SSH port</label>
            <input type="number" id="ssh-port" min="1" max="65535" value="<?php echo (int)$ssh['port']; ?>">
            <label style="display:flex;align-items:center;gap:8px;font-weight:400;margin-top:14px;">
                <input type="checkbox" id="ssh-pass" style="width:auto;" <?php echo $ssh['password'] === 'yes' ? 'checked' : ''; ?>>
                Allow password authentication
            </label>
            <label for="ssh-root">Root login</label>
            <select id="ssh-root">
                <?php foreach (['prohibit-password' => 'Key only (recommended)', 'no' => 'Disabled', 'yes' => 'Allowed'] as $val => $label): ?>
                    <option value="<?php echo $val; ?>" <?php echo $ssh['root'] === $val ? 'selected' : ''; ?>><?php echo $label; ?></option>
                <?php endforeach; ?>
            </select>
            <div class="mt"><button class="btn btn-primary" onclick="saveSsh(this)">Apply SSH settings</button></div>
            <p class="muted" style="font-size:12px;margin-top:12px;">Written to <code>/etc/ssh/sshd_config.d/99-cpanel.conf</code>, validated with <code>sshd -t</code>, then reloaded. Keep your current session open until you verify a new login.</p>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">&#128220; Recent logins</div>
        <div class="panel-body" style="padding:0;">
            <?php if (empty($logins)): ?><div class="empty-state">No accepted logins found.</div>
            <?php else: ?>
            <table class="data table-compact"><thead><tr><th>Time</th><th>User</th><th>Method</th><th>IP</th></tr></thead><tbody>
            <?php foreach ($logins as $l): ?><tr><td class="muted"><?php echo e($l['time']); ?></td><td><?php echo e($l['user']); ?></td><td><?php echo e($l['method']); ?></td><td class="mono"><?php echo e($l['ip']); ?></td></tr><?php endforeach; ?>
            </tbody></table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php elseif ($section === 'ip-blocker'): ?>
<div class="tool-grid">
    <div class="panel">
        <div class="panel-head">&#128683; Block an IP address</div>
        <div class="panel-body">
            <label for="block-ip" style="margin-top:0;">IPv4 / IPv6 address</label>
            <input id="block-ip" placeholder="203.0.113.10">
            <div class="mt"><button class="btn btn-danger" onclick="blockIp(document.getElementById('block-ip').value,this)">Block IP</button></div>
            <p class="muted" style="font-size:12px;margin-top:12px;">Adds a UFW deny rule. Remove it from the Firewall tab.</p>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">&#128293; Current deny rules</div>
        <div class="panel-body" style="padding:0;">
            <?php $denies = array_values(array_filter($firewall['rules'], fn($r) => stripos($r['action'], 'DENY') !== false)); ?>
            <?php if (empty($denies)): ?><div class="empty-state">No IPs are blocked.</div>
            <?php else: ?>
            <table class="data table-compact"><thead><tr><th>Rule</th><th>Target</th><th class="right">Remove</th></tr></thead><tbody>
            <?php foreach ($denies as $r): ?>
                <tr><td>#<?php echo (int)$r['number']; ?></td><td class="mono"><?php echo e($r['to']); ?></td>
                <td class="right"><button class="btn btn-secondary btn-sm" onclick="fwDelete(<?php echo (int)$r['number']; ?>,this)">Unblock</button></td></tr>
            <?php endforeach; ?>
            </tbody></table>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
async function fwAction(action, btn) {
    if (action === 'disable' && !(await confirmDialog('Disable the firewall? The server will be exposed.'))) return;
    btn.disabled = true;
    apiRequest('/security/firewall', 'POST', {action: action})
        .then(r => { toast(r.message || 'Done'); setTimeout(() => location.reload(), 600); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
async function fwAdd(btn) {
    btn.disabled = true;
    apiRequest('/security/firewall', 'POST', {action: document.getElementById('fw-action').value, target: document.getElementById('fw-target').value})
        .then(r => { toast(r.message || 'Rule added'); setTimeout(() => location.reload(), 600); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
async function fwDelete(number, btn) {
    if (!(await confirmDialog('Delete firewall rule #' + number + '?'))) return;
    btn.disabled = true;
    apiRequest('/security/firewall', 'POST', {action: 'delete', number: number})
        .then(r => { toast(r.message || 'Deleted'); setTimeout(() => location.reload(), 500); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
async function unban(jail, ip, btn) {
    btn.disabled = true;
    apiRequest('/security/fail2ban', 'POST', {action: 'unban', jail: jail, ip: ip})
        .then(r => { toast(r.message || 'Unbanned'); setTimeout(() => location.reload(), 500); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
async function blockIp(ip, btn) {
    if (!ip) { toast('Enter an IP address', 'err'); return; }
    if (!(await confirmDialog('Block ' + ip + ' at the firewall?'))) return;
    if (btn) btn.disabled = true;
    apiRequest('/security/block-ip', 'POST', {ip: ip})
        .then(r => { toast(r.message || 'Blocked'); setTimeout(() => location.reload(), 600); })
        .catch(e => { toast(e.message, 'err'); if (btn) btn.disabled = false; });
}
function saveSsh(btn) {
    btn.disabled = true;
    apiRequest('/security/ssh', 'POST', {
        port: document.getElementById('ssh-port').value,
        password_auth: document.getElementById('ssh-pass').checked,
        root_login: document.getElementById('ssh-root').value
    }).then(r => toast(r.message || 'SSH settings saved')).catch(e => toast(e.message, 'err')).finally(() => btn.disabled = false);
}
</script>
