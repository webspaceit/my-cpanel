<?php
$users = $users ?? [];
?>
<div class="page-head">
    <div>
        <h1>&#128100; Users Resource Usage</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Resource usage per panel user.</p>
    </div>
</div>
<div class="panel">
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead><tr><th>Username</th><th>Disk Quota (MB)</th><th>Bandwidth Used (MB)</th><th>Max Domains</th><th>Max Emails</th><th>Max DBs</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><?php echo htmlspecialchars($u['username']); ?></td>
                <td><?php echo (int)($u['disk_quota_mb'] ?? 0); ?></td>
                <td><?php echo (int)($u['bandwidth_used_mb'] ?? 0); ?></td>
                <td><?php echo (int)($u['max_domains'] ?? 0); ?></td>
                <td><?php echo (int)($u['max_emails'] ?? 0); ?></td>
                <td><?php echo (int)($u['max_databases'] ?? 0); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($users)): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:20px;">No panel users found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
