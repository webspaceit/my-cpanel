<?php
/* Shared Webuzo-style reseller privileges form.
   Expects: $fConfig (array), $formMode ('global'|'plan'), $resellers, $plans, $privileges, $base */
$fConfig = $fConfig ?? [];
$limits = $fConfig['limits'] ?? [];
$creation = $fConfig['creation'] ?? [];
$features = $fConfig['features'] ?? [];
$management = $fConfig['management'] ?? [];
$resellerPlan = $fConfig['reseller_plan'] ?? '';
$rootPlans = !empty($fConfig['root_plans']);

$limitFields = [
    ['total_accounts', 'Total Number of accounts', 'Limit the total number of accounts reseller can create'],
    ['total_disk', 'Total Disk Space Quota (MB)', 'If total used disk space of all reseller users exceeds this limit, then reseller and all its users will be suspended'],
    ['total_inode', 'Total Inode', 'If total used inode count of all reseller users exceeds this limit, then reseller and all its users will be suspended'],
    ['total_bandwidth', 'Total Monthly Bandwidth Limit (MB)', 'If total used bandwidth of all reseller users exceeds this limit, then reseller and all its users will be suspended'],
    ['total_ftp', 'Total FTP Accounts', 'If the FTP accounts created by the reseller and its users exceeds this limit, then reseller or its users will not be able to create new FTP accounts'],
    ['total_email', 'Total Email Accounts', 'If the Email accounts created by the reseller and its users exceeds this limit, then reseller or its users will not be able to create new Email accounts'],
    ['total_mysql', 'Total MySQL Database', 'If the number of MySQL Databases created by the reseller and its users exceeds this limit, then reseller or its users will not be able to create new MySQL Database'],
    ['total_subdomains', 'Total Subdomains', 'If the number of Subdomains created by the reseller and its users exceeds this limit, then reseller or its users will not be able to create new Subdomains'],
    ['total_parked', 'Total Parked Domains', 'If the number of Parked Domains created by the reseller and its users exceeds this limit, then reseller or its users will not be able to create new Parked Domains'],
    ['total_addon', 'Total Addon Domains', 'If the number of Addon Domains created by the reseller and its users exceeds this limit, then reseller or its users will not be able to create new Addon Domains'],
    ['max_hourly_email', 'Max Hourly Email by Domain Relayed', 'Maximum emails a domain can relay per hour'],
    ['max_failed_pct', 'Max percentage of failed or deferred messages a domain may send per hour', 'Limit failed or deferred messages per hour'],
];
$creationFields = [
    ['disk_quota', 'Disk Space Quota (MB)', 'Default disk space for accounts created by the reseller'],
    ['inode', 'Inode', 'Default inode limit for accounts created by the reseller'],
    ['bandwidth', 'Monthly Bandwidth Limit (MB)', 'Default monthly bandwidth for accounts created by the reseller'],
    ['ftp', 'FTP Accounts', 'Default FTP accounts per account'],
    ['email', 'Email Accounts', 'Default email accounts per account'],
    ['quota_per_email', 'Quota Per Email Address (MB)', 'Default mailbox quota'],
    ['subdomains', 'Subdomains', 'Default subdomains per account'],
    ['parked', 'Parked Domains', 'Default parked domains per account'],
    ['addon', 'Addon Domains', 'Default addon domains per account'],
];
$adminFeatures = [
    ['list_users', 'List Users'], ['create_account', 'Create New Account'], ['edit_user', 'Edit User'],
    ['delete_user', 'Delete User'], ['suspend_user', 'Suspend/Unsuspend Accounts'], ['skeleton', 'Skeleton Directory'],
    ['resource_usage', 'Users Resource Usage'], ['web_template', 'Web Template Editor'], ['quota_mod', 'Quota Modification'],
    ['bandwidth_usage', 'View Bandwidth Usage'], ['resource_limits', 'Resource Limits'], ['list_plans', 'List Plans'],
    ['add_plan', 'Add Plan'], ['feature_sets', 'Feature Sets'], ['add_feature_sets', 'Add Feature Sets'],
    ['disable_features', 'Disable Features'], ['list_resellers', 'List Resellers'], ['reseller_privileges', 'Reseller Privileges'],
    ['reseller_privileges_plan', 'Reseller Privileges Plan'], ['add_reseller_privileges', 'Add Reseller Privileges'],
    ['email_all_resellers', 'Email All Resellers'], ['reseller_shared_ip', "Reseller's Shared IP"],
    ['reseller_ip_delegation', "Reseller's IP Delegation"], ['change_ownership', 'Change Ownership Of Multiple Accounts'],
    ['show_reseller_accounts', 'Show Reseller Accounts'], ['reseller_resource_usage', 'Reseller Resource Usage'],
    ['domains', 'Domains List'], ['dns_zones', 'DNS Zones'], ['ssl', 'SSL/TLS'], ['cron', 'Cron Jobs'],
    ['backups', 'Backups'], ['email_accounts', 'Email Accounts'], ['ftp_accounts', 'FTP Accounts'],
    ['file_manager', 'File Manager'], ['applications', 'Applications'], ['terminal', 'Terminal'], ['security', 'Security Center'],
];
$userFeatures = [
    ['user_domains', 'Domains'], ['user_email', 'Email Accounts'], ['user_ftp', 'FTP Accounts'],
    ['user_files', 'File Manager'], ['user_databases', 'Databases'], ['user_dns', 'DNS Zones'],
    ['user_ssl', 'SSL/TLS'], ['user_cron', 'Cron Jobs'], ['user_backups', 'Backups'],
    ['user_apps', 'Applications'], ['user_security', 'Security Center'],
];
?>
<?php if (($formMode ?? 'global') !== 'plan'): ?>
<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Select Reseller</strong></div>
    <div class="panel-body">
        <p style="color:var(--muted);font-size:12.5px;margin-bottom:10px;">Select a reseller if you want to edit privileges for selected user. If not selected the Privileges will be applicable for all resellers.</p>
        <div class="form-row" style="display:flex;align-items:center;gap:14px;max-width:720px;">
            <label style="width:150px;margin:0;font-weight:600;">Choose Reseller</label>
            <select id="rp-reseller" class="form-control" style="flex:1;">
                <option value="">Select Reseller</option>
                <?php foreach ($resellers as $r): ?>
                <option value="<?php echo (int)$r['id']; ?>" <?php echo ($selectedReseller ?? 0) === (int)$r['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($r['username']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Reseller Plan</strong></div>
    <div class="panel-body">
        <div style="display:flex;align-items:flex-end;gap:24px;flex-wrap:wrap;">
            <div class="form-row" style="flex:1;min-width:260px;max-width:560px;">
                <label>Choose a Reseller Plan</label>
                <select id="rp-plan" class="form-control">
                    <option value="">---</option>
                    <?php foreach ($privileges as $p): ?>
                    <option value="<?php echo htmlspecialchars($p['id']); ?>" <?php echo $resellerPlan === ($p['id'] ?? '') ? 'selected' : ''; ?>><?php echo htmlspecialchars($p['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <label style="display:flex;align-items:center;gap:8px;font-weight:400;font-size:13px;padding-bottom:10px;">
                <input type="checkbox" id="rp-manual" checked> Select Option Manually
            </label>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Total Limits</strong></div>
    <div class="panel-body">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:18px 26px;">
            <?php foreach ($limitFields as [$key, $label, $desc]): ?>
            <div class="form-row" style="margin:0;">
                <label style="font-weight:600;"><?php echo htmlspecialchars($label); ?></label>
                <p style="color:var(--muted);font-size:11.5px;margin:2px 0 6px;"><?php echo htmlspecialchars($desc); ?></p>
                <input type="text" class="form-control rp-limit" data-key="<?php echo $key; ?>" placeholder="Unlimited" value="<?php echo htmlspecialchars((string)($limits[$key] ?? '')); ?>">
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Feature Limits (ACL Lists)</strong></div>
    <div class="panel-body">
        <p style="font-weight:600;font-size:13px;margin-bottom:8px;">Admin Panel Features</p>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px 18px;">
            <?php foreach ($adminFeatures as [$key, $label]): ?>
            <label style="display:flex;align-items:center;gap:8px;font-weight:400;font-size:13px;">
                <input type="checkbox" class="rp-feature" value="<?php echo $key; ?>" <?php echo in_array($key, $features, true) ? 'checked' : ''; ?>> <?php echo htmlspecialchars($label); ?>
            </label>
            <?php endforeach; ?>
        </div>
        <p style="font-weight:600;font-size:13px;margin:16px 0 8px;">User Panel Features</p>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px 18px;">
            <?php foreach ($userFeatures as [$key, $label]): ?>
            <label style="display:flex;align-items:center;gap:8px;font-weight:400;font-size:13px;">
                <input type="checkbox" class="rp-feature" value="<?php echo $key; ?>" <?php echo in_array($key, $features, true) ? 'checked' : ''; ?>> <?php echo htmlspecialchars($label); ?>
            </label>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Account Creation Limits</strong></div>
    <div class="panel-body">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:18px 26px;">
            <?php foreach ($creationFields as [$key, $label, $desc]): ?>
            <div class="form-row" style="margin:0;">
                <label style="font-weight:600;"><?php echo htmlspecialchars($label); ?></label>
                <p style="color:var(--muted);font-size:11.5px;margin:2px 0 6px;"><?php echo htmlspecialchars($desc); ?></p>
                <input type="text" class="form-control rp-creation" data-key="<?php echo $key; ?>" placeholder="Unlimited" value="<?php echo htmlspecialchars((string)($creation[$key] ?? '')); ?>">
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Account Management</strong></div>
    <div class="panel-body">
        <p style="font-weight:600;font-size:13px;margin-bottom:8px;">Options</p>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:8px 18px;">
            <?php
            $mgmtOpts = [
                'disable_terminate' => 'Disable Terminate Accounts',
                'disable_suspend' => 'Disable Suspend/Unsuspend Accounts',
                'disable_passwords' => 'Disable Change Passwords',
                'disable_shell' => 'Disable Creation of Accounts with Shell Access',
                'disable_plans' => 'Disable Plans',
                'add_username_plans' => 'Add Username to Reseller Plans',
            ];
            foreach ($mgmtOpts as $key => $label): ?>
            <label style="display:flex;align-items:center;gap:8px;font-weight:400;font-size:13px;">
                <input type="checkbox" class="rp-management" data-key="<?php echo $key; ?>" <?php echo !empty($management[$key]) ? 'checked' : ''; ?>> <?php echo htmlspecialchars($label); ?>
            </label>
            <?php endforeach; ?>
        </div>
        <div class="form-row" style="margin-top:16px;max-width:560px;">
            <label style="font-weight:600;">Home Directory</label>
            <select id="rp-home" class="form-control">
                <?php $home = $management['home_directory'] ?? 'Default'; ?>
                <?php foreach (['Default', '/home', '/home/$user', '/home/$user/public_html'] as $opt): ?>
                <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo $home === $opt ? 'selected' : ''; ?>><?php echo htmlspecialchars($opt); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Allow Root Plans</strong></div>
    <div class="panel-body">
        <p style="font-size:12.5px;margin-bottom:8px;">If you want to allow the resellers to use Root defined Plans</p>
        <label style="display:flex;align-items:center;gap:8px;font-weight:400;font-size:13px;">
            <input type="checkbox" id="rp-root-plans" <?php echo $rootPlans ? 'checked' : ''; ?>> Choose plans
        </label>
    </div>
</div>

<script>
var RP_PRIV_PLANS = <?php echo json_encode(array_values($privileges), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
var RP_PRIV_SETTINGS = <?php echo json_encode($privSettings ?? ['global' => [], 'resellers' => []], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
(function () {
    var planSel = document.getElementById('rp-plan');
    var manual = document.getElementById('rp-manual');
    var resSel = document.getElementById('rp-reseller');
    if (!planSel || !manual) return;

    function applyConfig(cfg) {
        cfg = cfg || {};
        var limits = cfg.limits || {}, creation = cfg.creation || {}, features = cfg.features || [], management = cfg.management || {};
        document.querySelectorAll('.rp-limit').forEach(function (el) { el.value = limits[el.getAttribute('data-key')] || ''; });
        document.querySelectorAll('.rp-creation').forEach(function (el) { el.value = creation[el.getAttribute('data-key')] || ''; });
        document.querySelectorAll('.rp-feature').forEach(function (el) { el.checked = features.indexOf(el.value) !== -1; });
        document.querySelectorAll('.rp-management').forEach(function (el) { el.checked = !!management[el.getAttribute('data-key')]; });
        var homeSel = document.getElementById('rp-home');
        if (homeSel) homeSel.value = management.home_directory || 'Default';
        var rootEl = document.getElementById('rp-root-plans');
        if (rootEl) rootEl.checked = !!cfg.root_plans;
    }
    function findPlan(id) {
        for (var i = 0; i < RP_PRIV_PLANS.length; i++) if (RP_PRIV_PLANS[i].id === id) return RP_PRIV_PLANS[i];
        return null;
    }
    function syncPlanMode() {
        planSel.disabled = manual.checked;
        if (!manual.checked && planSel.value) {
            var p = findPlan(planSel.value);
            if (p) applyConfig(p);
        }
    }
    manual.addEventListener('change', syncPlanMode);
    planSel.addEventListener('change', function () {
        if (manual.checked) return;
        var p = findPlan(planSel.value);
        if (p) applyConfig(p);
    });
    if (resSel) resSel.addEventListener('change', function () {
        var rid = resSel.value;
        var all = RP_PRIV_SETTINGS || {};
        var cfg = (rid && all.resellers && all.resellers[rid]) ? all.resellers[rid] : (all.global || {});
        applyConfig(cfg);
        planSel.value = cfg.reseller_plan || '';
        manual.checked = true;
        syncPlanMode();
    });
    syncPlanMode();
})();

function collectPrivilegesConfig() {
    var planEl = document.getElementById('rp-plan');
    var cfg = { reseller_plan: planEl ? planEl.value : '', limits: {}, creation: {}, features: [], management: {}, root_plans: document.getElementById('rp-root-plans').checked };
    document.querySelectorAll('.rp-limit').forEach(function (el) {
        if (el.value.trim() !== '' && el.value.trim().toLowerCase() !== 'unlimited') cfg.limits[el.getAttribute('data-key')] = el.value.trim();
    });
    document.querySelectorAll('.rp-creation').forEach(function (el) {
        if (el.value.trim() !== '' && el.value.trim().toLowerCase() !== 'unlimited') cfg.creation[el.getAttribute('data-key')] = el.value.trim();
    });
    document.querySelectorAll('.rp-feature:checked').forEach(function (el) { cfg.features.push(el.value); });
    document.querySelectorAll('.rp-management').forEach(function (el) { cfg.management[el.getAttribute('data-key')] = el.checked; });
    cfg.management.home_directory = document.getElementById('rp-home').value;
    return cfg;
}
</script>
