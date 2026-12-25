<?php
$processes = $processes ?? [];
$error = $error ?? null;
include __DIR__ . '/_service.php';
?>
<div class="page-head">
    <div>
        <h1>&#9881; Show MySQL Processes</h1>
    </div>
    <a class="btn btn-secondary" href="<?php echo $base; ?>/databases/processes">&#8635; Refresh</a>
</div>

<?php if ($error): ?>
<div class="panel dbs-err">
    <div class="panel-body">&#9888;&nbsp; MySQL error: <?php echo e($error); ?></div>
</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-body">
        <div style="overflow-x:auto;">
            <table class="data" id="dbs-table" style="width:100%;">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Host</th>
                        <th>DB</th>
                        <th>Command</th>
                        <th>Time</th>
                        <th>State</th>
                        <th>Info</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($processes)): ?>
                    <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:20px;">No Record Found</td></tr>
                    <?php endif; ?>
                    <?php foreach ($processes as $p): ?>
                    <tr class="dbs-row">
                        <td><?php echo e($p['id']); ?></td>
                        <td style="font-weight:600;"><?php echo e($p['user']); ?></td>
                        <td><?php echo e($p['host']); ?></td>
                        <td><?php echo $p['db'] !== '' ? e($p['db']) : '&mdash;'; ?></td>
                        <td><?php echo e($p['command']); ?></td>
                        <td><?php echo e($p['time']); ?></td>
                        <td><?php echo $p['state'] !== '' ? e($p['state']) : '&mdash;'; ?></td>
                        <td style="font-size:12px;word-break:break-word;max-width:420px;"><?php echo $p['info'] !== '' ? e($p['info']) : '&mdash;'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
