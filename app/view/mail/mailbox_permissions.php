<?php
$logs = $logs ?? [];
$tabs = ['Repair Mailbox Permissions', 'Logs'];
$activeTab = $_GET['tab'] ?? 'Repair Mailbox Permissions';
?>
<div class="page-head">
    <h1>&#9993; Repair Mailbox Permissions</h1>
</div>
<div class="panel">
    <div class="panel-head">Repair Mailbox Permissions</div>
    <div class="panel-body">
        <div style="display:flex;gap:8px;margin-bottom:12px;">
            <?php foreach ($tabs as $t): ?>
                <a href="?tab=<?php echo urlencode($t); ?>" class="btn <?php echo $activeTab === $t ? 'btn-primary' : 'btn-secondary'; ?> btn-sm"><?php echo e($t); ?></a>
            <?php endforeach; ?>
        </div>
        <?php if ($activeTab === 'Logs'): ?>
            <table class="data table-compact">
                <thead><tr><th>Time</th><th>Message</th></tr></thead>
                <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr><td><?php echo e($l['time'] ?? ''); ?></td><td><?php echo e($l['message'] ?? ''); ?></td></tr>
                <?php endforeach; ?>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="2">No logs.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        <?php else: ?>
            <form id="permsForm">
                <div class="form-row"><label><input type="checkbox" name="all_users"> All Users</label></div>
                <div style="margin-top:12px;">
                    <button type="button" class="btn btn-primary" onclick="runPerms()">Proceed</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
<script>
function base() { return document.body.getAttribute('data-base') || ''; }
function csrfToken() { return document.querySelector('meta[name="csrf"]').getAttribute('content'); }
function runPerms() {
    var all = document.querySelector('input[name="all_users"]').checked;
    fetch(base() + '/api/mail/mailbox-permissions', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': csrfToken() }, body: JSON.stringify({ all_users: all }) })
        .then(function (r) { return r.json(); }).then(function (d) {
            if (d.success) toast('Done', 'ok'); else toast(d.error || 'Failed', 'err');
        });
}
</script>