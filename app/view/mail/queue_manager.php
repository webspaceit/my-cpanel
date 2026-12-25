<?php $queue = $queue ?? []; ?>
<div class="page-head">
    <h1>&#9993; Email Queue Manager</h1>
</div>
<div class="panel">
    <div class="panel-head">Queue</div>
    <div class="panel-body">
        <div style="margin-bottom:10px;display:flex;gap:8px;">
            <button type="button" class="btn btn-primary btn-sm" onclick="qAction('deliver')">Deliver Selected</button>
            <button type="button" class="btn btn-danger btn-sm" onclick="qAction('delete')">Delete Selected</button>
            <button type="button" class="btn btn-secondary btn-sm" onclick="qAction('delete_all')">Delete All</button>
        </div>
        <table class="data table-compact">
            <thead><tr><th><input type="checkbox" onclick="toggleAll(this)"></th><th>ID</th><th>Size</th><th>Sender</th><th>Recipient</th></tr></thead>
            <tbody>
            <?php foreach ($queue as $q): ?>
                <tr><td><input type="checkbox" class="qcb" value="<?php echo e($q['id'] ?? ''); ?>"></td>
                    <td><?php echo e($q['id'] ?? ''); ?></td>
                    <td><?php echo e($q['size'] ?? ''); ?></td>
                    <td><?php echo e($q['sender'] ?? ''); ?></td>
                    <td><?php echo e($q['to'] ?? ''); ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
function base() { return document.body.getAttribute('data-base') || ''; }
function csrfToken() { return document.querySelector('meta[name="csrf"]').getAttribute('content'); }
function toggleAll(el) { document.querySelectorAll('.qcb').forEach(function (c) { c.checked = el.checked; }); }
function qAction(action) {
    var ids = [];
    document.querySelectorAll('.qcb:checked').forEach(function (c) { ids.push(c.value); });
    fetch(base() + '/api/mail/queue-manager', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': csrfToken() }, body: JSON.stringify({ action: action, ids: ids }) })
        .then(function (r) { return r.json(); }).then(function (d) {
            if (d.success) { toast('Done', 'ok'); location.reload(); } else toast(d.error || 'Failed', 'err');
        });
}
</script>