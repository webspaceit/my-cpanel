<?php
$bw = $bw ?? ['total' => 0, 'domains' => [], 'days' => [], 'files' => []];
$chartDays = $chartDays ?? [];
$usedGb = $used / 1073741824;
$monthGb = $monthUsed / 1073741824;
$pct = max(0, min(100, (float)$util));
$start = strtotime('-29 days');
$series = [];
for ($i = 0; $i < 30; $i++) {
    $d = date('Y-m-d', strtotime('+' . $i . ' days', $start));
    $series[$d] = (float)($chartDays[$d] ?? 0);
}
$maxVal = max(1, max($series));
?>
<div class="page-head">
    <h1>&#128200; Bandwidth Usage</h1>
</div>

<div class="panel" style="margin-bottom:18px;">
    <div class="panel-body">
        <div style="display:flex;gap:16px;align-items:flex-end;flex-wrap:wrap;">
            <div style="flex:1;min-width:220px;">
                <label style="margin-top:0;">Bandwidth Alert Limit (GB)</label>
                <input type="number" id="bw-limit" min="0" step="0.01" value="<?php echo e($limitGb); ?>" placeholder="0 = no limit">
            </div>
            <div>
                <label style="margin-top:0;">Utilised (last 30 days)</label>
                <input type="text" value="<?php echo e(number_format($usedGb, 2)); ?> GB" readonly>
            </div>
            <button class="btn btn-primary" onclick="saveBandwidth(this)">Submit</button>
            <button class="btn btn-secondary" onclick="document.getElementById('bw-limit').value=<?php echo e($limitGb); ?>">Reset</button>
        </div>
    </div>
</div>

<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head">Bandwidth Information</div>
    <div class="panel-body" style="display:flex;gap:40px;align-items:center;flex-wrap:wrap;padding:28px 24px;">
        <div style="position:relative;width:180px;height:180px;border-radius:50%;background:conic-gradient(#3b82c4 <?php echo $pct; ?>%, #e6e9ef 0);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <div style="width:140px;height:140px;border-radius:50%;background:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;box-shadow:inset 0 0 0 1px var(--border,#e3e6ea);">
                <strong style="font-size:22px;"><?php echo e($pct); ?>%</strong>
                <span style="font-size:11px;color:var(--muted,#777);text-transform:uppercase;letter-spacing:.04em;">Bandwidth Utilisation</span>
            </div>
        </div>
        <div style="flex:1;min-width:260px;">
            <table class="data table-compact">
                <tbody>
                    <tr><th style="width:190px;">Total Bandwidth</th><td><?php echo $limitGb > 0 ? e(number_format($limitGb, 2)) . ' GB' : 'No limit set'; ?></td></tr>
                    <tr><th>Utilised</th><td><?php echo e(number_format($usedGb, 2)); ?> GB</td></tr>
                    <tr><th>This month</th><td><?php echo e(number_format($monthGb, 2)); ?> GB</td></tr>
                    <tr><th>Alert Limit</th><td><?php echo $limitGb > 0 ? e(number_format($limitGb, 2)) . ' GB' : '—'; ?></td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">Monthly Bandwidth (last 30 days)</div>
    <div class="panel-body">
        <div style="display:flex;align-items:flex-end;gap:4px;height:200px;padding:10px 0;border-bottom:1px solid var(--border,#e3e6ea);">
            <?php foreach ($series as $day => $val): $h = $maxVal > 0 ? round($val / $maxVal * 100) : 0; ?>
            <div title="<?php echo e($day . ': ' . Host::formatBytes((int)$val)); ?>" style="flex:1;height:<?php echo $h; ?>%;min-height:2px;background:linear-gradient(180deg,#4f8fd6,#2f66a8);border-radius:3px 3px 0 0;"></div>
            <?php endforeach; ?>
        </div>
        <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--muted,#777);margin-top:6px;">
            <span><?php echo e(date('M j', strtotime('-29 days'))); ?></span>
            <span><?php echo e(date('M j')); ?></span>
        </div>
        <p class="muted" style="font-size:12px;margin-top:10px;">Traffic is counted from the web server access logs of all domains.</p>
    </div>
</div>

<script>
async function saveBandwidth(btn) {
    btn.disabled = true;
    apiRequest('/api/server/bandwidth', 'POST', {limit_gb: document.getElementById('bw-limit').value})
        .then(r => { toast(r.message || 'Saved'); setTimeout(() => location.reload(), 500); })
        .catch(e => toast(e.message, 'err')).finally(() => btn.disabled = false);
}
</script>
