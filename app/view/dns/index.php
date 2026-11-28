<div class="page-head">
    <h1>&#127760; DNS Zone Editor</h1>
    <div style="display:flex;gap:8px;">
        <a class="btn btn-secondary" href="<?php echo $base; ?>/dns/dnssec">&#128274; Manage DNSSEC</a>
        <button class="btn btn-secondary" onclick="syncZones()">Sync from Domains</button>
    </div>
</div>

<div class="card">
    <div class="card-header">
        DNS Zones
    </div>
    <div class="card-body">
        <table class="table">
            <thead>
                <tr>
                    <th>Domain</th>
                    <th>Status</th>
                    <th>Serial</th>
                    <th>Records</th>
                    <th>DNSSEC</th>
                    <th class="right">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$zones): ?>
                    <tr><td colspan="6" class="muted">No zones yet. Add a domain first or click "Sync from Domains".</td></tr>
                <?php endif; ?>
                <?php foreach ($zones as $z): ?>
                    <tr>
                        <td><strong><?php echo e($z['domain']); ?></strong></td>
                        <td><span class="badge badge-success"><?php echo e($z['status']); ?></span></td>
                        <td><?php echo (int)$z['serial']; ?></td>
                        <td><?php echo (int)$z['record_count']; ?></td>
                        <td><?php $sig = $signed[$z['domain']] ?? ['signed'=>false]; ?><?php echo !empty($sig['signed']) ? '<span class="badge badge-ok">Signed</span>' : '<span class="badge badge-warn">Unsigned</span>'; ?></td>
                        <td class="right">
                            <a class="btn btn-primary btn-sm" href="<?php echo $base; ?>/dns/zone?id=<?php echo (int)$z['id']; ?>">Manage</a>
                            <a class="btn btn-secondary btn-sm" href="<?php echo $base; ?>/dns/zonefile?id=<?php echo (int)$z['id']; ?>">Zone File</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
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