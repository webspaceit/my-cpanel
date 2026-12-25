<?php
$s = $settings ?? [];
function dv($s, $k, $def = '') { return $s[$k] ?? $def; }
?>
<div class="page-head">
    <h1>&#9993; Mailserver/Dovecot Configuration</h1>
</div>
<div class="panel">
    <div class="panel-head">Dovecot settings</div>
    <div class="panel-body">
        <form id="dovecotForm">
            <table class="data table-compact">
                <tbody>
                <tr><th>Idle Check Interval</th><td><input type="number" name="idle_check_interval" value="<?php echo e(dv($s,'idle_check_interval',30)); ?>"></td></tr>
                <tr><th>Compress Messages</th><td><label><input type="checkbox" name="compress_messages" <?php echo !empty($s['compress_messages']) ? 'checked' : ''; ?>> OFF/ON</label></td></tr>
                <tr><th>Compression Level</th><td><input type="number" name="compression_level" value="<?php echo e(dv($s,'compression_level',6)); ?>"></td></tr>
                <tr><th>Auto Expunge Trash</th><td><label><input type="checkbox" name="auto_expunge_trash" <?php echo !empty($s['auto_expunge_trash']) ? 'checked' : ''; ?>> OFF/ON</label></td></tr>
                <tr><th>Trash Expire Time</th><td><input type="number" name="trash_expire_time" value="<?php echo e(dv($s,'trash_expire_time',30)); ?>"></td></tr>
                <tr><th>Auto Expunge Spam</th><td><label><input type="checkbox" name="auto_expunge_spam" <?php echo !empty($s['auto_expunge_spam']) ? 'checked' : ''; ?>> OFF/ON</label></td></tr>
                <tr><th>Spam Expire Time</th><td><input type="number" name="spam_expire_time" value="<?php echo e(dv($s,'spam_expire_time',30)); ?>"></td></tr>
                <tr><th>MailBox Prefix</th><td><input type="text" name="mailbox_prefix" value="<?php echo e(dv($s,'mailbox_prefix','INBOX')); ?>"></td></tr>
                <tr><th>MDBOX rotation size (MB)</th><td><input type="number" name="mdbox_rotation_size" value="<?php echo e(dv($s,'mdbox_rotation_size',10)); ?>"></td></tr>
                <tr><th>MDBOX rotation interval (days)</th><td><input type="number" name="mdbox_rotation_interval" value="<?php echo e(dv($s,'mdbox_rotation_interval',0)); ?>"></td></tr>
                <tr><th>Disk Quota Delivery Failure Response</th><td>
                    <select name="disk_quota_failure">
                        <option value="reject" <?php echo (dv($s,'disk_quota_failure','reject') === 'reject') ? 'selected' : ''; ?>>Reject the message permanently.</option>
                        <option value="defer" <?php echo (dv($s,'disk_quota_failure','') === 'defer') ? 'selected' : ''; ?>>Defer delivery temporarily.</option>
                    </select></td></tr>
                <tr><th>Minimum Available LMTP Processes</th><td><input type="number" name="min_lmtp_processes" value="<?php echo e(dv($s,'min_lmtp_processes',0)); ?>"></td></tr>
                <tr><th>LMTP Process Limit</th><td><input type="number" name="lmtp_process_limit" value="<?php echo e(dv($s,'lmtp_process_limit',500)); ?>"></td></tr>
                <tr><th>LMTP User Concurrency Limit</th><td><input type="number" name="lmtp_user_concurrency" value="<?php echo e(dv($s,'lmtp_user_concurrency',4)); ?>"></td></tr>
                <tr><th>Automatically Create Folders for Plus Addressing</th><td>
                    <select name="plus_addressing">
                        <option value="inbox" <?php echo (dv($s,'plus_addressing','inbox') === 'inbox') ? 'selected' : ''; ?>>Save to INBOX</option>
                    </select></td></tr>
                </tbody>
            </table>
            <div style="margin-top:12px;">
                <button type="button" class="btn btn-primary" onclick="saveDovecot()">Save</button>
            </div>
        </form>
    </div>
</div>
<script>
function base() { return document.body.getAttribute('data-base') || ''; }
function csrfToken() { return document.querySelector('meta[name="csrf"]').getAttribute('content'); }
function saveDovecot() {
    var form = document.getElementById('dovecotForm');
    var payload = {};
    form.querySelectorAll('input, select').forEach(function (el) {
        if (!el.name) return;
        if (el.type === 'checkbox') payload[el.name] = el.checked;
        else if (el.type === 'number') payload[el.name] = parseInt(el.value || '0', 10);
        else payload[el.name] = el.value;
    });
    fetch(base() + '/api/mail/dovecot', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': csrfToken() }, body: JSON.stringify(payload) })
        .then(function (r) { return r.json(); }).then(function (d) {
            if (d.success) toast('Saved', 'ok'); else toast(d.error || 'Failed', 'err');
        });
}
</script>