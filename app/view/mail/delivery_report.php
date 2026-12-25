<?php
$rows = $rows ?? [];
$q = trim($_GET['q'] ?? '');
?>
<div class="page-head">
    <h1>&#9993; Email Delivery Report</h1>
</div>
<div class="panel">
    <div class="panel-head">Delivery report</div>
    <div class="panel-body">
        <form method="GET" action="" style="display:flex;gap:8px;margin-bottom:12px;">
            <input type="text" name="q" value="<?php echo e($q); ?>" placeholder="sender / recipient / queue id" style="flex:1;">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
        <table class="data table-compact">
            <thead><tr><th>Log line</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $line): ?>
                <tr><td style="font-family:monospace;font-size:11px;"><?php echo e($line); ?></td></tr>
            <?php endforeach; ?>
            <?php if (empty($rows)): ?>
                <tr><td>No results. Enter a search term.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>