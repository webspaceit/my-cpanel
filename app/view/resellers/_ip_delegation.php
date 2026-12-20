<?php
$sel = null;
foreach ($resellers as $r) if ((int)$r['id'] === $selectedReseller) $sel = $r;
$selMeta = $sel ? ($meta[(int)$sel['id']] ?? []) : [];
?>
<div class="page-head">
    <div>
        <h1>&#128268; Reseller's IP Delegation</h1>
    </div>
</div>

<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Reseller's IP Delegation</strong></div>
    <div class="panel-body">
        <div class="form-row" style="display:flex;align-items:center;gap:14px;max-width:720px;">
            <label style="width:150px;margin:0;font-weight:600;">Select Reseller</label>
            <select class="form-control" style="flex:1;" onchange="if(this.value){location.href='<?php echo $base; ?>/resellers/ip-delegation?reseller='+this.value}else{location.href='<?php echo $base; ?>/resellers/ip-delegation'}">
                <option value="">Select User</option>
                <?php foreach ($resellers as $r): ?>
                <option value="<?php echo (int)$r['id']; ?>" <?php echo (int)$r['id'] === $selectedReseller ? 'selected' : ''; ?>><?php echo htmlspecialchars($r['username']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if ($sel): $rid = (int)$sel['id']; ?>
        <div style="margin-top:18px;padding-top:18px;border-top:1px solid var(--border);display:flex;align-items:flex-end;gap:12px;flex-wrap:wrap;max-width:720px;">
            <div class="form-row" style="flex:1;margin:0;">
                <label style="font-weight:600;">Delegated IPs for <?php echo htmlspecialchars($sel['username']); ?></label>
                <input type="text" id="id-ips" class="form-control" placeholder="1.2.3.4, 5.6.7.8" value="<?php echo htmlspecialchars(implode(', ', $selMeta['delegated_ips'] ?? [])); ?>">
            </div>
            <button type="button" class="btn btn-success" onclick="saveIpDelegation(<?php echo $rid; ?>)">Save</button>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
async function saveIpDelegation(rid) {
    var m = <?php echo json_encode($meta); ?>[rid] || {};
    var delegated = (document.getElementById('id-ips').value || '').split(',').map(function (s) { return s.trim(); }).filter(Boolean);
    try {
        await rApi('/api/resellers/' + rid + '/meta', 'POST', {
            shared_ip: m.shared_ip || '',
            privilege_set: m.privilege_set || '',
            delegated_ips: delegated
        });
        alert('Saved');
        location.reload();
    } catch (e) { alert(e.message); }
}
</script>
