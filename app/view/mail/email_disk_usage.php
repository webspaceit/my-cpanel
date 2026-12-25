<?php $rows = $rows ?? []; ?>
<div class="page-head">
    <h1>&#9993; Email Disk Usage</h1>
</div>
<div class="panel">
    <div class="panel-head">Mailbox disk usage</div>
    <div class="panel-body">
        <table class="data table-compact">
            <thead><tr><th>Mailbox</th><th>Used</th><th>Quota (MB)</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr><td><?php echo e($r['address']); ?></td>
                    <td><?php echo e($r['label']); ?></td>
                    <td><?php echo (int)$r['quota_mb']; ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>