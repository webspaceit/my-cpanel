<div class="page-head">
    <h1>&#9889; System Status</h1>
    <span style="font-size:13px;color:var(--muted);">Last checked: <?php echo htmlspecialchars($currentTime); ?></span>
</div>

<!-- Top stat cards -->
<div class="grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-icon" style="background:#5cb85c;">&#10004;</div>
        <div><div class="stat-value">Operational</div><div class="stat-label">Application</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#0088cc;">&#128269;</div>
        <div><div class="stat-value"><?php echo htmlspecialchars($phpVersion); ?></div><div class="stat-label">PHP Version</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#f39c12;">&#128451;</div>
        <div><div class="stat-value"><?php echo htmlspecialchars($mysqlVersion); ?></div><div class="stat-label">MySQL Version</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#9b59b6;">&#9203;</div>
        <div><div class="stat-value"><?php echo htmlspecialchars($uptime); ?></div><div class="stat-label">Server Uptime</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#16a085;">&#127760;</div>
        <div><div class="stat-value"><?php echo $domainCount; ?></div><div class="stat-label">Domains</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#c0392b;">&#9993;</div>
        <div><div class="stat-value"><?php echo $mailboxCount; ?></div><div class="stat-label">Mailboxes</div></div>
    </div>
</div>

<div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(min(340px,100%),1fr));margin-bottom:24px;">

    <!-- Service Status -->
    <div class="panel">
        <div class="panel-head">&#128268; Service Status</div>
        <div class="panel-body" style="padding:0;">
            <table class="data">
                <thead><tr><th>Service</th><th>Status</th><th>Response</th></tr></thead>
                <tbody>
                    <?php foreach ($services as $svc): ?>
                    <tr>
                        <td style="font-weight:600;"><?php echo htmlspecialchars($svc['name']); ?></td>
                        <td>
                            <?php if ($svc['status'] === 'up'): ?>
                                <span class="badge badge-ok">&#9679; Online</span>
                            <?php else: ?>
                                <span class="badge" style="background:#fdecea;color:#a12633;">&#9679; Offline</span>
                            <?php endif; ?>
                        </td>
                        <td style="color:var(--muted);font-size:13px;">
                            <?php echo $svc['ms'] !== null ? $svc['ms'].' ms' : '—'; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Server Information -->
    <div class="panel">
        <div class="panel-head">&#128196; Server Information</div>
        <div class="panel-body" style="padding:0;">
            <table class="data">
                <?php
                $rows = [
                    'Server Software' => $serverSoftware,
                    'PHP Version'     => $phpVersion,
                    'MySQL Version'   => $mysqlVersion,
                    'Operating System'=> $osInfo,
                    'Server Uptime'   => $uptime,
                    'Server Time'     => $currentTime,
                    'Memory Limit'    => $memoryLimit,
                    'Databases'       => $dbCount,
                    'Domains'         => $domainCount,
                ];
                foreach ($rows as $label => $val): ?>
                <tr>
                    <th style="width:42%;font-size:12px;"><?php echo htmlspecialchars($label); ?></th>
                    <td style="font-size:13px;"><?php echo htmlspecialchars($val); ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

</div>

<div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(min(340px,100%),1fr));margin-bottom:24px;">

    <!-- Disk Usage -->
    <div class="panel">
        <div class="panel-head">&#128190; Disk Usage</div>
        <div class="panel-body">
            <?php
            $pct   = min(100, $diskPercent);
            $color = $pct >= 90 ? '#d9534f' : ($pct >= 75 ? '#f0ad4e' : '#5cb85c');
            ?>
            <div style="display:flex;justify-content:space-between;font-size:14px;margin-bottom:6px;">
                <span><?php echo number_format($diskUsed / 1073741824, 2); ?> GB used</span>
                <span><?php echo number_format($diskFree / 1073741824, 2); ?> GB free</span>
            </div>
            <div class="progress">
                <div class="progress-fill" style="width:<?php echo $pct; ?>%;background:<?php echo $color; ?>;"></div>
            </div>
            <p style="margin-top:10px;font-size:13px;color:var(--muted);">
                <?php echo $pct; ?>% of <?php echo number_format($diskTotal / 1073741824, 2); ?> GB total
            </p>

            <div style="margin-top:18px;border-top:1px solid var(--border);padding-top:14px;">
                <div style="font-weight:600;font-size:13px;margin-bottom:8px;">&#128241; PHP Memory Usage</div>
                <?php
                $memPct   = $memLimit > 0 ? min(100, round($memUsed / $memLimit * 100)) : 0;
                $memColor = $memPct >= 90 ? '#d9534f' : ($memPct >= 70 ? '#f0ad4e' : '#0088cc');
                $memUsedH = $memUsed >= 1048576 ? number_format($memUsed/1048576,1).' MB' : number_format($memUsed/1024,1).' KB';
                $memLimH  = $memLimit >= 1048576 ? number_format($memLimit/1048576,0).' MB' : $memLimit.' B';
                ?>
                <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px;">
                    <span><?php echo $memUsedH; ?> peak</span>
                    <span><?php echo $memLimH; ?> limit</span>
                </div>
                <div class="progress">
                    <div class="progress-fill" style="width:<?php echo $memPct; ?>%;background:<?php echo $memColor; ?>;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- PHP Configuration -->
    <div class="panel">
        <div class="panel-head">&#9881; PHP Configuration</div>
        <div class="panel-body" style="padding:0;">
            <table class="data">
                <?php foreach ($ini as $k => $v): ?>
                <tr>
                    <th style="width:55%;font-size:12px;font-family:monospace;"><?php echo htmlspecialchars($k); ?></th>
                    <td style="font-size:13px;"><?php echo htmlspecialchars($v !== '' && $v !== false ? $v : 'off'); ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

</div>

<!-- PHP Extensions -->
<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#128268; PHP Extensions (<?php echo count($extensions); ?> loaded)</span>
        <input type="text" id="ext-search" placeholder="Filter extensions…"
               style="width:220px;"
               oninput="filterExt(this.value)">
    </div>
    <div class="panel-body">
        <div id="ext-grid" style="display:flex;flex-wrap:wrap;gap:6px;">
            <?php foreach ($extensions as $ext): ?>
            <span class="badge badge-file ext-badge"
                  style="font-size:12px;font-family:monospace;padding:4px 10px;">
                <?php echo htmlspecialchars($ext); ?>
            </span>
            <?php endforeach; ?>
        </div>
        <p id="ext-none" style="color:var(--muted);font-size:13px;display:none;">No extensions match.</p>
    </div>
</div>

<script>
function filterExt(q) {
    q = q.toLowerCase();
    let shown = 0;
    document.querySelectorAll('.ext-badge').forEach(el => {
        const match = el.textContent.toLowerCase().includes(q);
        el.style.display = match ? '' : 'none';
        if (match) shown++;
    });
    document.getElementById('ext-none').style.display = shown ? 'none' : 'block';
}
</script>
