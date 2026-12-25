<?php
$contact = $contact ?? ['communication_type' => 'Email', 'receives' => 'None', 'destinations' => ''];
$alerts = $alerts ?? [];
$imps = ['Disabled', 'Low', 'Medium', 'High'];
?>
<div class="page-head">
    <h1>&#128105;&#8205;&#128187; Contact Manager</h1>
</div>

<div class="panel">
    <div class="panel-body">
        <div class="tabs" style="margin-top:0;">
            <a href="#" class="active" id="ct-tab-comm" onclick="return showContactTab('comm', this)">Communications</a>
            <a href="#" id="ct-tab-notif" onclick="return showContactTab('notif', this)">Notifications</a>
        </div>
    </div>
</div>

<div id="ct-comm">
    <div class="panel">
        <div class="panel-body" style="max-width:760px;">
            <div style="display:grid;grid-template-columns:200px 1fr;gap:14px;align-items:center;">
                <label style="margin:0;">Communication Type</label>
                <select id="ct-type" style="width:100%;">
                    <option value="Email" selected>&#128231; Email</option>
                </select>
                <label style="margin:0;">Receives</label>
                <select id="ct-receives" style="width:100%;">
                    <?php foreach (['None', 'Admin', 'Reseller', 'All Users'] as $opt): ?>
                    <option value="<?php echo e($opt); ?>" <?php echo ($contact['receives'] ?? 'None') === $opt ? 'selected' : ''; ?>><?php echo e($opt); ?></option>
                    <?php endforeach; ?>
                </select>
                <label style="margin:0;">Destinations</label>
                <input type="text" id="ct-dest" value="<?php echo e($contact['destinations'] ?? ''); ?>" placeholder="admin@example.com" style="width:100%;">
            </div>
            <p class="muted" style="font-size:12px;margin-top:10px;max-width:560px;">Enter one or more email address to contact in case a problem arises with this server.<br>Examples: abc@example.com, abc.a.public@example.com, user@example.com</p>
            <div style="margin-top:16px;padding-left:214px;">
                <button class="btn btn-primary" onclick="saveContactComm(this)">Save</button>
            </div>
        </div>
    </div>
</div>

<div id="ct-notif" style="display:none;">
    <div class="panel">
        <div class="panel-head" style="display:flex;justify-content:center;align-items:center;gap:12px;">
            <span>Search Alert :</span>
            <select id="ct-alert-filter" onchange="filterContactAlerts(this.value)" style="width:auto;min-width:160px;">
                <option value="All">All</option>
                <?php foreach ($imps as $imp): ?><option value="<?php echo e($imp); ?>"><?php echo e($imp); ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="panel-body" style="padding:0;">
            <table class="data" id="ct-alert-table">
                <thead>
                    <tr>
                        <th style="width:34px;"><input type="checkbox" style="width:auto;" onclick="toggleAllCheck(this, 'cn-check')" aria-label="Select all"></th>
                        <th>Alert type</th>
                        <th style="width:220px;">Importance</th>
                        <th style="width:140px;">Alerts</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($alerts as $key => $a): ?>
                    <tr data-imp="<?php echo e($a['importance']); ?>">
                        <td><input type="checkbox" class="cn-check" data-key="<?php echo e($key); ?>" style="width:auto;" <?php echo !empty($a['enabled']) ? 'checked' : ''; ?> onchange="refreshAlertCell(this)"></td>
                        <td>
                            <strong><?php echo e($a['label']); ?></strong>
                            <?php if ($a['desc'] !== ''): ?><div class="muted" style="font-size:12px;"><?php echo e($a['desc']); ?></div><?php endif; ?>
                        </td>
                        <td>
                            <select class="cn-imp" data-key="<?php echo e($key); ?>" onchange="refreshAlertCell(this.closest('tr').querySelector('.cn-check'))">
                                <?php foreach ($imps as $imp): ?>
                                <option value="<?php echo e($imp); ?>" <?php echo $a['importance'] === $imp ? 'selected' : ''; ?>><?php echo e($imp); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td class="cn-alerts"><?php echo !empty($a['enabled']) ? 'Enabled' : 'None'; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="panel-body" style="text-align:center;border-top:1px solid var(--border,#e3e6ea);">
            <button class="btn btn-primary" onclick="saveContactNotif(this)">Save Notifications</button>
        </div>
    </div>
</div>

<script>
function showContactTab(tab, el) {
    document.getElementById('ct-comm').style.display = tab === 'comm' ? '' : 'none';
    document.getElementById('ct-notif').style.display = tab === 'notif' ? '' : 'none';
    document.getElementById('ct-tab-comm').classList.toggle('active', tab === 'comm');
    document.getElementById('ct-tab-notif').classList.toggle('active', tab === 'notif');
    return false;
}
function refreshAlertCell(cb) {
    var row = cb.closest('tr');
    row.querySelector('.cn-alerts').textContent = cb.checked ? 'Enabled' : 'None';
}
function filterContactAlerts(val) {
    document.querySelectorAll('#ct-alert-table tbody tr').forEach(function (tr) {
        tr.style.display = (val === 'All' || tr.getAttribute('data-imp') === val) ? '' : 'none';
    });
}
function toggleAllCheck(master, cls) {
    document.querySelectorAll('.' + cls).forEach(function (cb) {
        if (cb.offsetParent !== null) { cb.checked = master.checked; if (cls === 'cn-check') refreshAlertCell(cb); }
    });
}
async function saveContactComm(btn) {
    btn.disabled = true;
    apiRequest('/api/server/contact-comm', 'POST', {
        communication_type: document.getElementById('ct-type').value,
        receives: document.getElementById('ct-receives').value,
        destinations: document.getElementById('ct-dest').value
    }).then(r => toast(r.message || 'Saved')).catch(e => toast(e.message, 'err')).finally(() => btn.disabled = false);
}
async function saveContactNotif(btn) {
    btn.disabled = true;
    var alerts = {};
    document.querySelectorAll('.cn-check').forEach(function (cb) {
        var key = cb.getAttribute('data-key');
        var imp = document.querySelector('.cn-imp[data-key="' + key + '"]').value;
        alerts[key] = {enabled: cb.checked, importance: imp};
    });
    apiRequest('/api/server/contact-notif', 'POST', {alerts: alerts})
        .then(r => toast(r.message || 'Saved')).catch(e => toast(e.message, 'err')).finally(() => btn.disabled = false);
}
</script>
