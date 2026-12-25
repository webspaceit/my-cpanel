<?php
$cpu = $cpu ?? ['available' => false, 'count' => 0, 'model' => '', 'vendor' => '', 'mhz' => '', 'cache' => ''];
$memTable = $memTable ?? ['available' => false, 'columns' => [], 'rows' => []];
$system = $system ?? '';
$disks = $disks ?? [];
$diskRows = $diskRows ?? [];
$ram = SystemInfo::ram();
$fmt = fn($kb) => Host::formatBytes(((int)$kb) * 1024);
?>
<div class="page-head">
    <h1>&#128421; Server Information</h1>
</div>

<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head">Processor Information</div>
    <div class="panel-body">
        <p style="margin-bottom:12px;">Total Processors : <?php echo (int)$cpu['count']; ?></p>
        <?php if (!empty($cpu['available'])): ?>
            <?php for ($i = 0; $i < (int)$cpu['count']; $i++): ?>
            <div style="margin-bottom:14px;font-size:13px;line-height:1.7;">
                <div>Processor # <?php echo $i; ?></div>
                <div>Vendor : <?php echo e($cpu['vendor'] ?: '—'); ?></div>
                <div>Name : <?php echo e($cpu['model'] ?: '—'); ?></div>
                <div>Speed : <?php echo $cpu['mhz'] !== '' ? e($cpu['mhz']) : '—'; ?></div>
                <div>Cache : <?php echo $cpu['cache'] !== '' ? e($cpu['cache']) : '—'; ?></div>
            </div>
            <?php endfor; ?>
        <?php else: ?>
            <p class="muted" style="font-size:13px;">Processor details are available on Linux hosts only.</p>
        <?php endif; ?>
    </div>
</div>

<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head">Memory Information</div>
    <div class="panel-body">
        <table class="data table-compact">
            <tbody>
                <tr><th style="width:220px;">Total RAM</th><td><?php echo !empty($ram['available']) ? e($fmt($ram['total'])) : '—'; ?></td></tr>
                <tr><th>SWAP</th><td><?php echo !empty($ram['available']) ? e($fmt($ram['swap_total'])) : '—'; ?></td></tr>
                <tr><th>Utilised</th><td><?php echo !empty($ram['available']) ? e($fmt($ram['used'])) : '—'; ?></td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head">System Information</div>
    <div class="panel-body">
        <div class="mono" style="font-size:13px;"><?php echo e($system); ?></div>
    </div>
</div>

<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head">Physical Disks</div>
    <div class="panel-body">
        <div class="mono" style="font-size:13px;"><?php echo $disks ? ' : ' . e(implode(' : ', $disks)) : 'No physical disk data found.'; ?></div>
    </div>
</div>

<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head">Current Memory Usage</div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($memTable['available'])): ?>
        <div class="empty-state">Memory usage is available on Linux hosts only.</div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table class="data table-compact">
                <thead>
                    <tr>
                        <th></th>
                        <?php foreach ($memTable['columns'] as $c): ?><th><?php echo e($c); ?></th><?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($memTable['rows'] as $r): ?>
                    <tr>
                        <td><strong><?php echo e($r['label']); ?></strong></td>
                        <?php foreach ($r['values'] as $v): ?><td><?php echo e($v); ?></td><?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="panel">
    <div class="panel-head">Current Disk Usage</div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($diskRows)): ?>
        <div class="empty-state">Disk usage is available on Linux hosts only.</div>
        <?php else: ?>
        <div style="overflow-x:auto;">
            <table class="data table-compact">
                <thead>
                    <tr><th>FILE SYSTEM</th><th>SIZE</th><th>USED</th><th>AVAILABLE</th><th>USE %</th><th>Mounted on</th></tr>
                </thead>
                <tbody>
                <?php foreach ($diskRows as $r): ?>
                    <tr>
                        <td class="mono"><?php echo e($r['fs']); ?></td>
                        <td><?php echo e($r['size']); ?></td>
                        <td><?php echo e($r['used']); ?></td>
                        <td><?php echo e($r['avail']); ?></td>
                        <td><?php echo e($r['pct']); ?></td>
                        <td><?php echo e($r['mount']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
