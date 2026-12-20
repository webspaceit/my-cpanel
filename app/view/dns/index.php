<?php
$totalZones   = count($zones);
$activeZones  = count(array_filter($zones, fn($z) => strtolower((string) ($z['status'] ?? '')) === 'active'));
$totalRecords = array_sum(array_map(fn($z) => (int) ($z['record_count'] ?? 0), $zones));
$signedZones  = count(array_filter($zones, fn($z) => !empty($signed[$z['domain']]['signed'])));
?>

<div class="page-head">
    <div>
        <h1>&#127760; DNS Zone Editor</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Manage the DNS zones of your domains and check their DNSSEC status.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn btn-secondary" href="<?php echo $base; ?>/dns/dnssec">&#128274; Manage DNSSEC</a>
        <button class="btn btn-primary" onclick="syncZones()">&#8635; Sync from Domains</button>
    </div>
</div>

<!-- Stats -->
<div class="grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--accent, #3b5648);">&#127760;</div>
        <div><div class="stat-value"><?php echo $totalZones; ?></div><div class="stat-label">Total Zones</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#4f8a5f;">&#10003;</div>
        <div><div class="stat-value"><?php echo $activeZones; ?></div><div class="stat-label">Active Zones</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--gold, var(--gold, #e3b04b));color:var(--on-gold, #24382e);">&#128203;</div>
        <div><div class="stat-value"><?php echo $totalRecords; ?></div><div class="stat-label">DNS Records</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--accent-dark, #2c4235);">&#128274;</div>
        <div><div class="stat-value"><?php echo $signedZones; ?></div><div class="stat-label">DNSSEC Signed</div></div>
    </div>
</div>

<!-- Zones table -->
<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <span>DNS Zones</span>
        <span class="badge badge-ok"><?php echo $totalZones; ?> zone<?php echo $totalZones !== 1 ? 's' : ''; ?></span>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (!$zones): ?>
            <div class="empty-state">No DNS zones yet. Add a domain first, then click "Sync from Domains".</div>
        <?php else: ?>
        <table class="data">
            <thead>
                <tr>
                    <th>Domain</th>
                    <th>Status</th>
                    <th>Serial</th>
                    <th>Records</th>
                    <th>DNSSEC</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($zones as $z): ?>
                    <?php
                    $status = strtolower((string) ($z['status'] ?? 'inactive'));
                    $sig = $signed[$z['domain']] ?? ['signed' => false];
                    ?>
                    <tr>
                        <td><strong><?php echo e($z['domain']); ?></strong></td>
                        <td>
                            <span class="badge <?php echo $status === 'active' ? 'badge-ok' : 'badge-warn'; ?>">
                                <?php echo e($status === 'active' ? 'Active' : ucfirst($status)); ?>
                            </span>
                        </td>
                        <td><span class="mono"><?php echo (int) $z['serial']; ?></span></td>
                        <td><strong><?php echo (int) $z['record_count']; ?></strong></td>
                        <td>
                            <?php if (!empty($sig['signed'])): ?>
                                <span class="badge badge-ok">&#128274; Signed</span>
                            <?php else: ?>
                                <span class="badge badge-warn">Unsigned</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:right;white-space:nowrap;">
                            <a class="btn btn-primary btn-sm" href="<?php echo $base; ?>/dns/zone?id=<?php echo (int) $z['id']; ?>">Manage</a>
                            <a class="btn btn-secondary btn-sm" href="<?php echo $base; ?>/dns/zonefile?id=<?php echo (int) $z['id']; ?>">Zone File</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<script>
function syncZones() {
    apiRequest('/dns/sync', 'POST', {}).then(r => {
        toast('Zones synced (' + r.created + ' new)');
        setTimeout(() => location.reload(), 800);
    }).catch(err => toast(err.message, 'err'));
}
</script>
