<?php $s = $settings ?? []; ?>
<div class="page-head">
    <h1>&#9993; Spamd Startup Config</h1>
</div>
<div class="panel">
    <div class="panel-head">Spamd configuration</div>
    <div class="panel-body">
        <form id="spamdForm">
            <div class="form-row"><label>Allowed IPs</label>
                <input type="text" name="allowed_ips" value="<?php echo e($s['allowed_ips'] ?? ''); ?>" placeholder="127.0.0.1"></div>
            <div class="form-row"><label>Max Connections per Child</label>
                <input type="number" name="max_conn_child" value="<?php echo e($s['max_conn_child'] ?? 5); ?>"></div>
            <div class="form-row"><label>Max Children</label>
                <input type="number" name="max_children" value="<?php echo e($s['max_children'] ?? 5); ?>"></div>
            <div class="form-row"><label>TCP Timeout</label>
                <input type="number" name="tcp_timeout" value="<?php echo e($s['tcp_timeout'] ?? 30); ?>"></div>
            <div class="form-row"><label>TCP Child Timeout</label>
                <input type="number" name="tcp_child_timeout" value="<?php echo e($s['tcp_child_timeout'] ?? 300); ?>"></div>
            <div style="margin-top:12px;">
                <button type="button" class="btn btn-primary" onclick="saveSpamd()">Update</button>
            </div>
        </form>
    </div>
</div>
<script>
function base() { return document.body.getAttribute('data-base') || ''; }
function csrfToken() { return document.querySelector('meta[name="csrf"]').getAttribute('content'); }
function saveSpamd() {
    var form = document.getElementById('spamdForm');
    var payload = {
        allowed_ips: form.allowed_ips.value,
        max_conn_child: parseInt(form.max_conn_child.value || '5', 10),
        max_children: parseInt(form.max_children.value || '5', 10),
        tcp_timeout: parseInt(form.tcp_timeout.value || '30', 10),
        tcp_child_timeout: parseInt(form.tcp_child_timeout.value || '300', 10)
    };
    fetch(base() + '/api/mail/spamd', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': csrfToken() }, body: JSON.stringify(payload) })
        .then(function (r) { return r.json(); }).then(function (d) {
            if (d.success) toast('Saved', 'ok'); else toast(d.error || 'Failed', 'err');
        });
}
</script>