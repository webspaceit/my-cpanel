<?php
$s = $settings ?? [];
$domains = $domains ?? [];
?>
<div class="page-head">
    <h1>&#9993; Mail settings</h1>
</div>

<div class="panel">
    <div class="panel-head">Exim Configuration Manager</div>
    <div class="panel-body">
        <form id="mailSettingsForm">
            <div class="form-row"><label>Primary Hostname</label>
                <input type="text" name="hostname" value="<?php echo e($s['hostname'] ?? ''); ?>" placeholder="mail.example.com"></div>
            <div class="form-row"><label>Primary IP</label>
                <input type="text" name="primary_ip" value="<?php echo e($s['primary_ip'] ?? ''); ?>" placeholder="auto"></div>
            <div class="form-row"><label>Mail IP</label>
                <select name="mail_ip">
                    <option value="auto" <?php echo (($s['mail_ip'] ?? 'auto') === 'auto') ? 'selected' : ''; ?>>Auto</option>
                    <option value="manual" <?php echo (($s['mail_ip'] ?? '') === 'manual') ? 'selected' : ''; ?>>Manual</option>
                </select></div>
            <div class="form-row"><label>Custom Code</label>
                <textarea name="custom_code" rows="4" placeholder="Custom Exim config"><?php echo e($s['custom_code'] ?? ''); ?></textarea></div>
            <div class="form-row"><label>Backup</label>
                <textarea name="backup" rows="3" placeholder="Backup config"><?php echo e($s['backup'] ?? ''); ?></textarea></div>
            <h3 style="margin:14px 0 6px;">Per-domain mail IP</h3>
            <table class="data table-compact">
                <thead><tr><th>Domain</th><th>Mail IP</th></tr></thead>
                <tbody>
                <?php foreach ($domains as $d): $dn = $d['name'] ?? $d['domain'] ?? ''; ?>
                    <tr><td><?php echo e($dn); ?></td>
                        <td><input type="text" data-domain="<?php echo e($dn); ?>" class="per-domain-ip" value="<?php echo e(($s['per_domain'][$dn] ?? '') ); ?>" placeholder="auto"></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div style="margin-top:12px;">
                <button type="button" class="btn btn-primary" onclick="saveMailSettings()">Save</button>
            </div>
        </form>
    </div>
</div>
<script>
function base() { return document.body.getAttribute('data-base') || ''; }
function csrfToken() { return document.querySelector('meta[name="csrf"]').getAttribute('content'); }
function saveMailSettings() {
    var form = document.getElementById('mailSettingsForm');
    var per = {};
    form.querySelectorAll('.per-domain-ip').forEach(function (i) { per[i.getAttribute('data-domain')] = i.value; });
    var payload = {
        hostname: form.hostname.value,
        primary_ip: form.primary_ip.value,
        mail_ip: form.mail_ip.value,
        custom_code: form.custom_code.value,
        backup: form.backup.value,
        per_domain: per
    };
    fetch(base() + '/api/mail/settings', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': csrfToken() }, body: JSON.stringify(payload) })
        .then(function (r) { return r.json(); }).then(function (d) {
            if (d.success) toast('Saved', 'ok'); else toast(d.error || 'Failed', 'err');
        }).catch(function () { toast('Request failed', 'err'); });
}
</script>