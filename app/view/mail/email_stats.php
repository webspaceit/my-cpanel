<?php
$sent = $sent ?? [];
$byDay = $sent['by_day'] ?? [];
$bySender = $sent['by_sender'] ?? [];
?>
<div class="page-head">
    <h1>&#9993; Email Statistics Summary</h1>
</div>
<div class="panel">
    <div class="panel-head">Sent summary (last 30 days)</div>
    <div class="panel-body">
        <p>Total sent: <strong><?php echo (int)($sent['total'] ?? 0); ?></strong></p>
        <h3>By day</h3>
        <table class="data table-compact">
            <thead><tr><th>Day</th><th>Count</th></tr></thead>
            <tbody>
            <?php foreach ($byDay as $day => $cnt): ?>
                <tr><td><?php echo e($day); ?></td><td><?php echo (int)$cnt; ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <h3 style="margin-top:12px;">Top senders</h3>
        <table class="data table-compact">
            <thead><tr><th>Sender</th><th>Count</th></tr></thead>
            <tbody>
            <?php foreach ($bySender as $sender => $cnt): ?>
                <tr><td><?php echo e($sender); ?></td><td><?php echo (int)$cnt; ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>