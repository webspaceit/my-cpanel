<?php
$sel = null;
foreach ($resellers as $r) if ((int)$r['id'] === $selectedReseller) $sel = $r;
$selMeta = $sel ? ($meta[(int)$sel['id']] ?? []) : [];
?>
<div class="page-head">
    <div>
        <h1>&#127760; Resellers Shared IPs</h1>
    </div>
</div>

<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Resellers Shared IPs</strong></div>
    <div class="panel-body">
        <div class="form-row" style="display:flex;align-items:center;gap:14px;max-width:720px;">
            <label style="width:150px;margin:0;font-weight:600;">Select Reseller</label>
            <select class="form-control" style="flex:1;" onchange="if(this.value){location.href='<?php echo $base; ?>/resellers/shared-ip?reseller='+this.value}else{location.href='<?php echo $base; ?>/resellers/shared-ip'}">
                <option value="">Select User</option>
                <?php foreach ($resellers as $r): ?>
                <option value="<?php echo (int)$r['id']; ?>" <?php echo (int)$r['id'] === $selectedReseller ? 'selected' : ''; ?>><?php echo htmlspecialchars($r['username']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if ($sel): $rid = (int)$sel['id']; ?>
        <div style="margin-top:18px;padding-top:18px;border-top:1px solid var(--border);display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;max-width:720px;">
            <div class="form-row" style="flex:1;margin:0;">
                <label style="font-weight:600;">Shared IP for <?php echo htmlspecialchars($sel['username']); ?></label>
                <select id="si-ip" class="form-control">
                    <option value="">— none —</option>
                    <?php foreach ($ips as $ip): ?>
                    <option value="<?php echo htmlspecialchars($ip); ?>" <?php echo ($selMeta['shared_ip'] ?? '') === $ip ? 'selected' : ''; ?>><?php echo htmlspecialchars($ip); ?></option>
                    <?php endforeach; ?>
                    <?php if (!empty($selMeta['shared_ip']) && !in_array($selMeta['shared_ip'], $ips, true)): ?>
                    <option value="<?php echo htmlspecialchars($selMeta['shared_ip']); ?>" selected><?php echo htmlspecialchars($selMeta['shared_ip']); ?></option>
                    <?php endif; ?>
                </select>
            </div>
            <button type="button" class="btn btn-success" onclick="saveSharedIp(<?php echo $rid; ?>)">Save</button>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
async function saveSharedIp(rid) {
    var m = <?php echo json_encode($meta); ?>[rid] || {};
    try {
        await rApi('/api/resellers/' + rid + '/meta', 'POST', {
            shared_ip: document.getElementById('si-ip').value,
            privilege_set: m.privilege_set || '',
            delegated_ips: m.delegated_ips || []
        });
        alert('Saved');
        location.reload();
    } catch (e) { alert(e.message); }
}
</script>
