<?php
$cpu = $cpu ?? ['available' => false, 'count' => 0, 'model' => '', 'vendor' => '', 'mhz' => '', 'cache' => '', 'util' => 0];
$pct = max(0, min(100, (float)$cpu['util']));
?>
<div class="page-head">
    <h1>&#128421; CPU Information</h1>
</div>

<?php if (empty($cpu['available'])): ?>
<div class="alert">Detailed CPU information is available on Linux hosts only.</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">CPU Utilization</div>
    <div class="panel-body" style="display:flex;gap:40px;align-items:center;flex-wrap:wrap;padding:28px 24px;">
        <div style="position:relative;width:180px;height:180px;border-radius:50%;background:conic-gradient(#e8a13c <?php echo $pct; ?>%, #e6e9ef 0);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <div style="width:140px;height:140px;border-radius:50%;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;box-shadow:inset 0 0 0 1px var(--border,#e3e6ea);">
                <strong style="font-size:22px;"><?php echo e($pct); ?>%</strong>
                <span style="font-size:11px;color:var(--muted,#777);text-transform:uppercase;letter-spacing:.04em;">CPU Utilisation</span>
            </div>
        </div>
        <div style="flex:1;min-width:260px;">
            <table class="data table-compact">
                <tbody>
                    <tr><th style="width:190px;">Model Name</th><td><?php echo e($cpu['model'] ?: '—'); ?></td></tr>
                    <tr><th>Vendor</th><td><?php echo e($cpu['vendor'] ?: '—'); ?></td></tr>
                    <tr><th>Max Frequency (MHz)</th><td><?php echo $cpu['mhz'] !== '' ? e($cpu['mhz']) : '—'; ?></td></tr>
                    <tr><th>Cache Size</th><td><?php echo $cpu['cache'] !== '' ? e($cpu['cache']) : '—'; ?></td></tr>
                    <tr><th>Core Count</th><td><?php echo (int)$cpu['count']; ?></td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
