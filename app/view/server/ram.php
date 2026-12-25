<?php
$ram = $ram ?? ['available' => false, 'total' => 0, 'used' => 0, 'free' => 0, 'available_kb' => 0, 'buffers' => 0, 'cached' => 0, 'swap_total' => 0, 'swap_used' => 0, 'util' => 0];
$pct = max(0, min(100, (float)$ram['util']));
$fmt = function ($kb) { return Host::formatBytes(((int)$kb) * 1024); };
?>
<div class="page-head">
    <h1>&#128190; RAM</h1>
</div>

<?php if (empty($ram['available'])): ?>
<div class="alert">RAM information is available on Linux hosts only.</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">RAM Utilization</div>
    <div class="panel-body" style="display:flex;gap:40px;align-items:center;flex-wrap:wrap;padding:28px 24px;">
        <div style="position:relative;width:180px;height:180px;border-radius:50%;background:conic-gradient(#3b82c4 <?php echo $pct; ?>%, #e6e9ef 0);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <div style="width:140px;height:140px;border-radius:50%;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;box-shadow:inset 0 0 0 1px var(--border,#e3e6ea);">
                <strong style="font-size:22px;"><?php echo e($pct); ?>%</strong>
                <span style="font-size:11px;color:var(--muted,#777);text-transform:uppercase;letter-spacing:.04em;">RAM Utilisation</span>
            </div>
        </div>
        <div style="flex:1;min-width:260px;">
            <table class="data table-compact">
                <tbody>
                    <tr><th style="width:190px;">Total RAM</th><td><?php echo empty($ram['available']) ? '—' : e($fmt($ram['total'])); ?></td></tr>
                    <tr><th>SWAP</th><td><?php echo empty($ram['available']) ? '—' : e($fmt($ram['swap_total'])); ?></td></tr>
                    <tr><th>Utilised</th><td><?php echo empty($ram['available']) ? '—' : e($fmt($ram['used'])); ?></td></tr>
                    <tr><th>Free</th><td><?php echo empty($ram['available']) ? '—' : e($fmt($ram['free'])); ?></td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
