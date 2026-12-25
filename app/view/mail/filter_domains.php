<?php $list = $list ?? []; ?>
<div class="page-head">
    <h1>&#9993; Filter incoming email by domains</h1>
</div>
<div class="panel">
    <div class="panel-head">Block incoming email from domains</div>
    <div class="panel-body">
        <div style="display:flex;gap:8px;margin-bottom:12px;">
            <input type="text" id="domainInput" placeholder="example.com" style="flex:1;">
            <button type="button" class="btn btn-primary" onclick="addDomain()">Add</button>
        </div>
        <table class="data table-compact">
            <thead><tr><th>Domain</th><th>Action</th></tr></thead>
            <tbody id="domainList">
            <?php foreach ($list as $d): ?>
                <tr><td><?php echo e($d); ?></td>
                    <td><button type="button" class="btn btn-danger btn-sm" onclick="delDomain('<?php echo e($d); ?>')">Delete</button></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
function base() { return document.body.getAttribute('data-base') || ''; }
function csrfToken() { return document.querySelector('meta[name="csrf"]').getAttribute('content'); }
function addDomain() {
    var v = document.getElementById('domainInput').value.trim().toLowerCase();
    if (!v) return;
    fetch(base() + '/api/mail/filter-domains', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': csrfToken() }, body: JSON.stringify({ domain: v }) })
        .then(function (r) { return r.json(); }).then(function (d) {
            if (d.success) { toast('Added', 'ok'); location.reload(); } else toast(d.error || 'Failed', 'err');
        });
}
function delDomain(d) {
    fetch(base() + '/api/mail/filter-domains', { method: 'DELETE', headers: { 'Content-Type': 'application/json', 'X-CSRF': csrfToken() }, body: JSON.stringify({ domain: d }) })
        .then(function (r) { return r.json(); }).then(function (d) {
            if (d.success) { toast('Deleted', 'ok'); location.reload(); } else toast(d.error || 'Failed', 'err');
        });
}
</script>