<?php
$disk = $disk ?? ['available' => false, 'total' => 0, 'used' => 0, 'util' => 0, 'inode_total' => 0, 'inode_used' => 0, 'inode_util' => 0, 'rows' => []];
$dpct = max(0, min(100, (float)$disk['util']));
$ipct = max(0, min(100, (float)$disk['inode_util']));
$fmt = fn($b) => Host::formatBytes((int)$b);
?>
<div class="page-head">
    <h1>&#128190; Disk Information</h1>
</div>

<?php if (empty($disk['available'])): ?>
<div class="alert">Disk information is available on Linux hosts only.</div>
<?php endif; ?>

<div class="tool-grid" style="margin-bottom:18px;">
    <div class="panel">
        <div class="panel-head">Disk Utilization</div>
        <div class="panel-body" style="display:flex;gap:26px;align-items:center;flex-wrap:wrap;padding:22px;">
            <div style="position:relative;width:150px;height:150px;border-radius:50%;background:conic-gradient(#3b6fc4 <?php echo $dpct; ?>%, #e6e9ef 0);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <div style="width:116px;height:116px;border-radius:50%;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;">
                    <strong style="font-size:19px;"><?php echo e($dpct); ?>%</strong>
                    <span style="font-size:10px;color:var(--muted,#777);text-transform:uppercase;">Utilisation</span>
                </div>
            </div>
            <table class="data table-compact" style="flex:1;min-width:200px;">
                <tbody>
                    <tr><th>Total Disk</th><td><?php echo !empty($disk['available']) ? e($fmt($disk['total'])) : '—'; ?></td></tr>
                    <tr><th>Utilised</th><td><?php echo !empty($disk['available']) ? e($fmt($disk['used'])) : '—'; ?></td></tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">Inodes Information</div>
        <div class="panel-body" style="display:flex;gap:26px;align-items:center;flex-wrap:wrap;padding:22px;">
            <div style="position:relative;width:150px;height:150px;border-radius:50%;background:conic-gradient(#e8a13c <?php echo $ipct; ?>%, #e6e9ef 0);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <div style="width:116px;height:116px;border-radius:50%;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;">
                    <strong style="font-size:19px;"><?php echo e($ipct); ?>%</strong>
                    <span style="font-size:10px;color:var(--muted,#777);text-transform:uppercase;">Utilisation</span>
                </div>
            </div>
            <table class="data table-compact" style="flex:1;min-width:200px;">
                <tbody>
                    <tr><th>Total Inodes</th><td><?php echo !empty($disk['available']) ? number_format((int)$disk['inode_total']) : '—'; ?></td></tr>
                    <tr><th>Utilised</th><td><?php echo !empty($disk['available']) ? number_format((int)$disk['inode_used']) : '—'; ?></td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">Disk Usage</div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($disk['rows'])): ?>
        <div class="empty-state">No disk usage data found.</div>
        <?php else: ?>
        <table class="data table-compact">
            <thead><tr><th>FILE SYSTEM</th><th>SIZE</th><th>USED</th><th>AVAILABLE</th><th>USE %</th><th>MOUNT POINT</th></tr></thead>
            <tbody>
            <?php foreach ($disk['rows'] as $r): ?>
                <tr>
                    <td class="mono"><?php echo e($r['fs']); ?></td>
                    <td><?php echo e($r['size']); ?></td>
                    <td><?php echo e($r['used']); ?></td>
                    <td><?php echo e($r['avail']); ?></td>
                    <td><span class="badge <?php echo (int)$r['pct'] >= 90 ? 'badge-warn' : 'badge-ok'; ?>"><?php echo e($r['pct']); ?></span></td>
                    <td><?php echo e($r['mount']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
