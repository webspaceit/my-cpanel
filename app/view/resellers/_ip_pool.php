<?php
?>
<div class="page-head">
    <div>
        <h1>&#127760; Server IP Pool</h1>
    </div>
    <button type="button" class="btn btn-success" onclick="openAddIp()">+ Add IP</button>
</div>

<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Server IP Pool</strong></div>
    <div class="panel-body">
        <div id="ip-list" style="display:flex;flex-wrap:wrap;gap:6px;">
            <?php foreach ($ips as $ip): ?>
                <span class="av-chip"><?php echo htmlspecialchars($ip); ?> <button type="button" style="border:none;background:none;cursor:pointer;color:#a2484f;" onclick="deleteIp('<?php echo htmlspecialchars($ip, ENT_QUOTES); ?>')">&times;</button></span>
            <?php endforeach; ?>
            <?php if (empty($ips)): ?><span style="color:var(--muted);">No IPs added yet.</span><?php endif; ?>
        </div>
        <div style="display:flex;gap:8px;margin-top:14px;max-width:420px;">
            <input type="text" id="ip-value" class="form-control" placeholder="IP Address">
            <button type="button" class="btn btn-success" onclick="submitIp()">Save</button>
        </div>
    </div>
</div>

<script>
async function submitIp() {
    var ip = document.getElementById('ip-value').value.trim();
    if (!ip) { alert('IP required'); return; }
    try { await rApi('/api/resellers/ips', 'POST', { ip: ip }); location.reload(); }
    catch (e) { alert(e.message); }
}
async function deleteIp(ip) {
    if (!(await confirmDialog('Delete this IP?'))) return;
    try { await rApi('/api/resellers/ips/' + encodeURIComponent(ip), 'DELETE'); location.reload(); }
    catch (e) { alert(e.message); }
}
</script>
