<?php
$sel = null;
foreach ($resellers as $r) if ((int)$r['id'] === $selectedReseller) $sel = $r;
?>
<div class="page-head">
    <div>
        <h1>&#128200; Reseller Resource Usage</h1>
    </div>
</div>

<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Reseller Resource Usage</strong></div>
    <div class="panel-body">
        <div class="form-row" style="display:flex;align-items:center;gap:14px;max-width:720px;">
            <label style="width:150px;margin:0;font-weight:600;">Select Reseller :</label>
            <select class="form-control" style="flex:1;" onchange="if(this.value){location.href='<?php echo $base; ?>/resellers/resource-usage?reseller='+this.value}else{location.href='<?php echo $base; ?>/resellers/resource-usage'}">
                <option value="">Select User</option>
                <?php foreach ($resellers as $r): ?>
                <option value="<?php echo (int)$r['id']; ?>" <?php echo (int)$r['id'] === $selectedReseller ? 'selected' : ''; ?>><?php echo htmlspecialchars($r['username']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if ($sel): $rid = (int)$sel['id']; $u = $usage[$rid] ?? []; ?>
        <div style="margin-top:18px;padding-top:18px;border-top:1px solid var(--border);">
            <table class="data">
                <thead><tr><th>Reseller</th><th>Accounts</th><th>Disk Used (MB)</th><th>Bandwidth Used (MB)</th><th>Shared IP</th><th>Delegated IPs</th></tr></thead>
                <tbody>
                    <tr>
                        <td><?php echo htmlspecialchars($sel['username']); ?></td>
                        <td><?php echo (int)($u['customers'] ?? 0); ?></td>
                        <td><?php echo (int)($u['disk_used_mb'] ?? 0); ?></td>
                        <td><?php echo (int)($u['bandwidth_used_mb'] ?? 0); ?></td>
                        <td><?php echo htmlspecialchars($u['shared_ip'] ?? '') ?: '—'; ?></td>
                        <td><?php echo htmlspecialchars(implode(', ', $u['delegated_ips'] ?? [])) ?: '—'; ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
