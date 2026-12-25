<?php $list = $list ?? []; ?>
<div class="page-head">
    <h1>&#9993; Manage Custom RBLs</h1>
</div>
<div class="panel">
    <div class="panel-head">RBL list</div>
    <div class="panel-body">
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px;">
            <input type="text" id="rblOrigin" placeholder="origin" style="width:100px;">
            <input type="text" id="rblName" placeholder="RBL Name" style="flex:1;">
            <input type="text" id="rblDns" placeholder="DNS list" style="flex:1;">
            <input type="text" id="rblUrl" placeholder="RBL URL" style="flex:1;">
            <button type="button" class="btn btn-primary" onclick="addRbl()">Add RBL</button>
        </div>
        <table class="data table-compact">
            <thead><tr><th>Origin</th><th>RBL Name</th><th>DNS list</th><th>RBL URL</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($list as $i => $r): ?>
                <tr><td><?php echo e($r['origin'] ?? ''); ?></td>
                    <td><?php echo e($r['name'] ?? ''); ?></td>
                    <td><?php echo e($r['dns'] ?? ''); ?></td>
                    <td><?php echo e($r['url'] ?? ''); ?></td>
                    <td><?php echo e($r['status'] ?? 'disabled'); ?></td>
                    <td><button type="button" class="btn btn-danger btn-sm" onclick="delRbl(<?php echo (int)$i; ?>)">Delete</button></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
function base() { return document.body.getAttribute('data-base') || ''; }
function csrfToken() { return document.querySelector('meta[name="csrf"]').getAttribute('content'); }
function addRbl() {
    var payload = {
        origin: document.getElementById('rblOrigin').value,
        name: document.getElementById('rblName').value,
        dns: document.getElementById('rblDns').value,
        url: document.getElementById('rblUrl').value
    };
    fetch(base() + '/api/mail/rbls', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': csrfToken() }, body: JSON.stringify(payload) })
        .then(function (r) { return r.json(); }).then(function (d) {
            if (d.success) { toast('Added', 'ok'); location.reload(); } else toast(d.error || 'Failed', 'err');
        });
}
function delRbl(idx) {
    fetch(base() + '/api/mail/rbls', { method: 'DELETE', headers: { 'Content-Type': 'application/json', 'X-CSRF': csrfToken() }, body: JSON.stringify({ index: idx }) })
        .then(function (r) { return r.json(); }).then(function (d) {
            if (d.success) { toast('Deleted', 'ok'); location.reload(); } else toast(d.error || 'Failed', 'err');
        });
}
</script>