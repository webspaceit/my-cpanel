<?php
$svcTotal = count($services);
$svcUp    = count(array_filter($services, fn($s) => ($s['status'] ?? '') === 'up'));
$svcDown  = $svcTotal - $svcUp;
$allUp    = $svcDown === 0;

$diskPct   = min(100, (float) $diskPercent);
$diskColor = $diskPct >= 90 ? '#b9554a' : ($diskPct >= 75 ? '#d9a53c' : '#3b5648');

$memPct   = $memLimit > 0 ? min(100, round($memUsed / $memLimit * 100)) : 0;
$memColor = $memPct >= 90 ? '#b9554a' : ($memPct >= 70 ? '#d9a53c' : '#4f8a5f');
$memUsedH = $memUsed >= 1048576 ? number_format($memUsed / 1048576, 1) . ' MB' : number_format($memUsed / 1024, 1) . ' KB';
$memLimH  = $memLimit >= 1048576 ? number_format($memLimit / 1048576, 0) . ' MB' : $memLimit . ' B';
$memLimitPct = $memLimit > 0 ? round($memUsed / $memLimit * 100, 1) : 0;
?>

<div class="page-head">
    <div>
        <h1>System Status</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Live health, resources and configuration of your server.</p>
    </div>
    <span class="st-pill">&#128337; Last checked: <?php echo htmlspecialchars($currentTime); ?></span>
</div>

<!-- Overview banner -->
<div class="st-hero">
    <div class="st-hero-main">
        <div class="st-kicker">SERVER OVERVIEW</div>
        <div class="st-hero-title">
            <span class="st-hero-dot <?php echo $allUp ? '' : 'warn'; ?>"></span>
            <?php if ($allUp): ?>
                All systems operational
            <?php else: ?>
                <?php echo $svcDown; ?> service<?php echo $svcDown !== 1 ? 's' : ''; ?> offline
            <?php endif; ?>
        </div>
        <div class="st-hero-sub">
            <?php echo htmlspecialchars($serverSoftware); ?> &middot; <?php echo htmlspecialchars($osInfo); ?>
        </div>
    </div>
    <div class="st-hero-meta">
        <div>
            <span>Services Online</span>
            <strong><?php echo $svcUp; ?> / <?php echo $svcTotal; ?></strong>
        </div>
        <div>
            <span>Uptime</span>
            <strong><?php echo htmlspecialchars($uptime); ?></strong>
        </div>
        <div>
            <span>PHP</span>
            <strong><?php echo htmlspecialchars($phpVersion); ?></strong>
        </div>
        <div>
            <span>MySQL</span>
            <strong><?php echo htmlspecialchars($mysqlVersion); ?></strong>
        </div>
    </div>
</div>

<!-- Stat cards -->
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-icon" style="background:#3b5648;">&#128187;</div>
        <div><div class="stat-value"><?php echo htmlspecialchars($phpVersion); ?></div><div class="stat-label">PHP Version</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#4f8a5f;">&#128451;</div>
        <div><div class="stat-value"><?php echo htmlspecialchars($mysqlVersion); ?></div><div class="stat-label">MySQL Version</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#2c4235;">&#9203;</div>
        <div><div class="stat-value"><?php echo htmlspecialchars($uptime); ?></div><div class="stat-label">Server Uptime</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#e3b04b;color:#24382e;">&#127760;</div>
        <div><div class="stat-value"><?php echo $domainCount; ?></div><div class="stat-label">Domains</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#5b7a64;">&#9993;</div>
        <div><div class="stat-value"><?php echo $mailboxCount; ?></div><div class="stat-label">Mailboxes</div></div>
    </div>
</div>

<div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(min(340px,100%),1fr));margin-bottom:24px;align-items:start;">

    <!-- Service Status -->
    <div class="panel" style="margin-bottom:0;">
        <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
            <span>Service Status</span>
            <span class="badge <?php echo $allUp ? 'badge-ok' : 'badge-warn'; ?>">
                <?php echo $svcUp; ?> online<?php echo $svcDown ? ' &middot; ' . $svcDown . ' offline' : ''; ?>
            </span>
        </div>
        <div class="panel-body" style="padding:0;">
            <table class="data">
                <thead><tr><th>Service</th><th>Status</th><th style="text-align:right;">Response</th></tr></thead>
                <tbody>
                    <?php foreach ($services as $svc): ?>
                    <tr>
                        <td style="font-weight:600;"><?php echo htmlspecialchars($svc['name']); ?></td>
                        <td>
                            <?php if ($svc['status'] === 'up'): ?>
                                <span class="badge badge-ok"><span class="st-svc-dot"></span>Online</span>
                            <?php else: ?>
                                <span class="badge badge-danger"><span class="st-svc-dot"></span>Offline</span>
                            <?php endif; ?>
                        </td>
                        <td style="color:var(--muted);font-size:13px;text-align:right;">
                            <?php echo $svc['ms'] !== null ? (int) $svc['ms'] . ' ms' : '&mdash;'; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Server Information -->
    <div class="panel" style="margin-bottom:0;">
        <div class="panel-head">Server Information</div>
        <div class="panel-body" style="padding:0;">
            <table class="data">
                <?php
                $rows = [
                    'Server Software'  => $serverSoftware,
                    'PHP Version'      => $phpVersion,
                    'MySQL Version'    => $mysqlVersion,
                    'Operating System' => $osInfo,
                    'Server Uptime'    => $uptime,
                    'Server Time'      => $currentTime,
                    'Memory Limit'     => $memoryLimit,
                    'Databases'        => $dbCount,
                    'Domains'          => $domainCount,
                ];
                foreach ($rows as $label => $val): ?>
                <tr>
                    <th style="width:42%;"><?php echo htmlspecialchars($label); ?></th>
                    <td style="font-size:13px;"><?php echo htmlspecialchars($val); ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

</div>

<div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(min(340px,100%),1fr));margin-bottom:24px;align-items:start;">

    <!-- Resources -->
    <div class="panel" style="margin-bottom:0;">
        <div class="panel-head">Resource Usage</div>
        <div class="panel-body">
            <div class="st-res">
                <div class="st-res-head">
                    <span class="st-res-name">&#128190; Disk Usage</span>
                    <span class="st-res-pct"><?php echo $diskPct; ?>%</span>
                </div>
                <div class="progress">
                    <div class="progress-fill" style="width:<?php echo $diskPct; ?>%;background:<?php echo $diskColor; ?>;"></div>
                </div>
                <div class="st-res-note">
                    <span><?php echo number_format($diskUsed / 1073741824, 2); ?> GB used</span>
                    <span><?php echo number_format($diskFree / 1073741824, 2); ?> GB free &middot; <?php echo number_format($diskTotal / 1073741824, 2); ?> GB total</span>
                </div>
            </div>

            <div class="st-res" style="margin-bottom:0;border-bottom:none;padding-bottom:0;">
                <div class="st-res-head">
                    <span class="st-res-name">&#128241; PHP Memory Usage</span>
                    <span class="st-res-pct"><?php echo $memLimitPct; ?>%</span>
                </div>
                <div class="progress">
                    <div class="progress-fill" style="width:<?php echo $memPct; ?>%;background:<?php echo $memColor; ?>;"></div>
                </div>
                <div class="st-res-note">
                    <span><?php echo $memUsedH; ?> peak</span>
                    <span><?php echo $memLimH; ?> limit</span>
                </div>
            </div>
        </div>
    </div>

    <!-- PHP Configuration -->
    <div class="panel" style="margin-bottom:0;">
        <div class="panel-head">PHP Configuration</div>
        <div class="panel-body" style="padding:0;">
            <table class="data">
                <?php foreach ($ini as $k => $v): ?>
                <tr>
                    <th style="width:55%;font-family:Consolas,monospace;letter-spacing:0;text-transform:none;"><?php echo htmlspecialchars($k); ?></th>
                    <td style="font-size:13px;font-weight:600;"><?php echo htmlspecialchars($v !== '' && $v !== false ? $v : 'off'); ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

</div>

<!-- PHP Extensions -->
<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <span>PHP Extensions <span class="badge badge-ok" style="margin-left:6px;"><?php echo count($extensions); ?> loaded</span></span>
        <input type="text" id="ext-search" placeholder="Filter extensions…" class="st-search"
               oninput="filterExt(this.value)">
    </div>
    <div class="panel-body">
        <div id="ext-grid" style="display:flex;flex-wrap:wrap;gap:8px;">
            <?php foreach ($extensions as $ext): ?>
            <span class="ext-chip"><?php echo htmlspecialchars($ext); ?></span>
            <?php endforeach; ?>
        </div>
        <p id="ext-none" style="color:var(--muted);font-size:13px;display:none;margin-top:10px;">No extensions match.</p>
    </div>
</div>

<script>
function filterExt(q) {
    q = q.toLowerCase();
    let shown = 0;
    document.querySelectorAll('.ext-chip').forEach(el => {
        const match = el.textContent.toLowerCase().includes(q);
        el.style.display = match ? '' : 'none';
        if (match) shown++;
    });
    document.getElementById('ext-none').style.display = shown ? 'none' : 'block';
}
</script>
