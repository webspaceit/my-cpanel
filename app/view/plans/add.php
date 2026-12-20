<?php
$plan = $plan ?? null;
$sets = $sets ?? [];
$isEdit = !empty($plan);
$planId = $isEdit ? (int)$plan['id'] : 0;
$name = $isEdit ? $plan['name'] : '';
$disk = $isEdit ? (int)$plan['disk_mb'] : 1024;
$bw = $isEdit ? (int)$plan['bandwidth_mb'] : 10240;
$domains = $isEdit ? (int)$plan['domains'] : 0;
$subdomains = $isEdit ? (int)$plan['subdomains'] : 0;
$emails = $isEdit ? (int)$plan['emails'] : 0;
$dbs = $isEdit ? (int)$plan['databases_count'] : 0;
$ftp = $isEdit ? (int)$plan['ftp_accounts'] : 0;
$fset = $isEdit ? ($plan['feature_set'] ?? '') : '';
$settings = [];
if ($isEdit && !empty($plan['settings'])) {
    $dec = json_decode($plan['settings'], true);
    if (is_array($dec)) $settings = $dec;
}
function sv($settings, $k, $default='') { return array_key_exists($k, $settings) ? $settings[$k] : $default; }
?>
<div class="page-head">
    <div>
        <h1>&#128203; <?php echo $isEdit ? 'Edit Plan' : 'Add Plan'; ?></h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Define resource limits and settings for this hosting plan.</p>
    </div>
    <a class="btn btn-secondary" href="<?php echo $base; ?>/plans">Back to List</a>
</div>

<form id="planForm" onsubmit="return false;">
<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Add Plan</strong></div>
    <div class="panel-body">
        <div class="form-row">
            <label>Plan Name</label>
            <input type="text" id="plan-name" class="form-control" value="<?php echo htmlspecialchars($name); ?>" required>
        </div>
    </div>
</div>

<div class="panel" style="margin-top:16px;">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Resource</strong></div>
    <div class="panel-body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div class="form-row">
                <label>Disk Space Quota (MB)</label>
                <input type="number" id="plan-disk" class="form-control" value="<?php echo $disk; ?>" min="0">
            </div>
            <div class="form-row">
                <label>Max Domains</label>
                <input type="number" id="plan-domains" class="form-control" value="<?php echo $domains; ?>" min="0">
            </div>
            <div class="form-row">
                <label>Monthly Bandwidth Limit (MB)</label>
                <input type="number" id="plan-bw" class="form-control" value="<?php echo $bw; ?>" min="0">
            </div>
            <div class="form-row">
                <label>Max Sub Domains</label>
                <input type="number" id="plan-subdomains" class="form-control" value="<?php echo $subdomains; ?>" min="0">
            </div>
            <div class="form-row">
                <label>Max Email Accounts</label>
                <input type="number" id="plan-emails" class="form-control" value="<?php echo $emails; ?>" min="0">
            </div>
            <div class="form-row">
                <label>Max FTP Accounts</label>
                <input type="number" id="plan-ftp" class="form-control" value="<?php echo $ftp; ?>" min="0">
            </div>
            <div class="form-row">
                <label>Max SQL Databases</label>
                <input type="number" id="plan-dbs" class="form-control" value="<?php echo $dbs; ?>" min="0">
            </div>
            <div class="form-row">
                <label>Feature Set</label>
                <select id="plan-fset" class="form-control">
                    <option value="">— none —</option>
                    <?php foreach ($sets as $s): ?>
                        <option value="<?php echo htmlspecialchars($s['name']); ?>" <?php echo $fset === $s['name'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</div>

<div class="panel" style="margin-top:16px;">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Settings</strong></div>
    <div class="panel-body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
            <div class="form-row">
                <label>Home Directory</label>
                <select id="plan-home" class="form-control">
                    <option value="Default" <?php echo sv($settings,'home_dir','Default')==='Default'?'selected':''; ?>>Default</option>
                </select>
            </div>
            <div class="form-row">
                <label>Theme</label>
                <select id="plan-theme" class="form-control">
                    <option value="default" <?php echo sv($settings,'theme','default')==='default'?'selected':''; ?>>default</option>
                </select>
            </div>
            <div class="form-row">
                <label>Locale</label>
                <select id="plan-locale" class="form-control">
                    <option value="English" <?php echo sv($settings,'locale','English')==='English'?'selected':''; ?>>English</option>
                </select>
            </div>
            <div class="form-row" style="align-self:end;">
                <label style="display:flex;align-items:center;gap:8px;"><input type="checkbox" id="plan-reseller" <?php echo sv($settings,'reseller',false)?'checked':''; ?>> Make Reseller</label>
            </div>
        </div>
        <div style="margin-top:10px;display:flex;gap:16px;flex-wrap:wrap;">
            <label style="display:flex;align-items:center;gap:6px;"><input type="checkbox" id="plan-ded4" <?php echo sv($settings,'dedicated_ipv4',false)?'checked':''; ?>> Dedicated IPv4</label>
            <label style="display:flex;align-items:center;gap:6px;"><input type="checkbox" id="plan-ded6" <?php echo sv($settings,'dedicated_ipv6',false)?'checked':''; ?>> Dedicated IPv6</label>
            <label style="display:flex;align-items:center;gap:6px;"><input type="checkbox" id="plan-shell" <?php echo sv($settings,'shell_access',false)?'checked':''; ?>> Shell Access</label>
            <label style="display:flex;align-items:center;gap:6px;"><input type="checkbox" id="plan-deny-cron" <?php echo sv($settings,'deny_cron',false)?'checked':''; ?>> Deny Cron</label>
        </div>
    </div>
</div>

<div style="margin-top:16px;display:flex;gap:8px;justify-content:flex-end;">
    <a class="btn btn-secondary" href="<?php echo $base; ?>/plans">Cancel</a>
    <button class="btn btn-success" onclick="submitPlan()"><?php echo $isEdit ? 'Update' : 'Create'; ?></button>
</div>
</form>

<script>
function base() { return document.body.getAttribute('data-base') || ''; }
function csrfToken() { return document.querySelector('meta[name="csrf"]').getAttribute('content'); }
async function api(path, method, body) {
    const r = await fetch(base() + path, { method, headers: {'Content-Type':'application/json','X-CSRF':csrfToken()}, body: body ? JSON.stringify(body) : undefined });
    const j = await r.json();
    if (!r.ok || !j.success) throw new Error(j.error || 'Request failed');
    return j;
}
const planId = <?php echo $planId; ?>;
async function submitPlan() {
    const payload = {
        name: document.getElementById('plan-name').value.trim(),
        disk_mb: +document.getElementById('plan-disk').value,
        bandwidth_mb: +document.getElementById('plan-bw').value,
        domains: +document.getElementById('plan-domains').value,
        subdomains: +document.getElementById('plan-subdomains').value,
        emails: +document.getElementById('plan-emails').value,
        databases_count: +document.getElementById('plan-dbs').value,
        ftp_accounts: +document.getElementById('plan-ftp').value,
        feature_set: document.getElementById('plan-fset').value,
        settings: {
            home_dir: document.getElementById('plan-home').value,
            theme: document.getElementById('plan-theme').value,
            locale: document.getElementById('plan-locale').value,
            reseller: document.getElementById('plan-reseller').checked,
            dedicated_ipv4: document.getElementById('plan-ded4').checked,
            dedicated_ipv6: document.getElementById('plan-ded6').checked,
            shell_access: document.getElementById('plan-shell').checked,
            deny_cron: document.getElementById('plan-deny-cron').checked,
        }
    };
    try {
        if (planId) {
            await api('/api/plans/' + planId, 'PUT', payload);
        } else {
            await api('/api/plans', 'POST', payload);
        }
        window.location.href = base() + '/plans';
    } catch (e) { alert(e.message); }
}
</script>
?>