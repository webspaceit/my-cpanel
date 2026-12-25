<?php
$s = $settings ?? ['server' => 'none'];
$options = $options ?? ['None'];
?>
<div class="page-head">
    <h1>&#9993; Remote SMTP Servers</h1>
</div>
<div class="panel">
    <div class="panel-head">Select Remote SMTP Server</div>
    <div class="panel-body">
        <form id="remoteSmtpForm">
            <div class="form-row"><label>Select Remote SMTP Server</label>
                <select name="server">
                    <?php foreach ($options as $o): ?>
                        <option value="<?php echo e($o); ?>" <?php echo (($s['server'] ?? '') === $o) ? 'selected' : ''; ?>><?php echo e($o); ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div style="margin-top:12px;text-align:center;">
                <button type="button" class="btn btn-primary" onclick="saveRemoteSmtp()">Save</button>
            </div>
        </form>
    </div>
</div>
<script>
function base() { return document.body.getAttribute('data-base') || ''; }
function csrfToken() { return document.querySelector('meta[name="csrf"]').getAttribute('content'); }
function saveRemoteSmtp() {
    var server = document.querySelector('select[name="server"]').value;
    fetch(base() + '/api/mail/remote-smtp', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': csrfToken() }, body: JSON.stringify({ server: server }) })
        .then(function (r) { return r.json(); }).then(function (d) {
            if (d.success) toast('Saved', 'ok'); else toast(d.error || 'Failed', 'err');
        });
}
</script>