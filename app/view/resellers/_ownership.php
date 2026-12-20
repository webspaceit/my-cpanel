<?php
$userAccounts = array_values(array_filter($allUsers, fn($u) => ($u['role'] ?? '') === 'user'));
?>
<div class="page-head">
    <div>
        <h1>&#8618; Change Ownership</h1>
    </div>
</div>

<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Change Ownership</strong></div>
    <div class="panel-body">
        <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:16px;">
            <label style="font-weight:600;margin:0;">Select New Owner :</label>
            <select id="co-owner" class="form-control" style="width:220px;">
                <option value="">Select Owner</option>
                <option value="0">root</option>
                <?php foreach ($resellers as $r): ?>
                <option value="<?php echo (int)$r['id']; ?>"><?php echo htmlspecialchars($r['username']); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="button" class="btn btn-primary btn-sm" onclick="changeOwnership()">Change Owner</button>
        </div>
        <p style="color:var(--muted);font-size:12.5px;margin-bottom:8px;">Select the accounts to move to the new owner.</p>
        <div style="max-height:260px;overflow:auto;border:1px solid var(--border);border-radius:8px;padding:8px;">
            <?php foreach ($userAccounts as $u): ?>
            <label style="display:block;margin:4px 0;font-weight:400;font-size:13px;">
                <input type="checkbox" class="co-user" value="<?php echo (int)$u['id']; ?>">
                <?php echo htmlspecialchars($u['username']); ?> (owner: <?php echo htmlspecialchars($u['owner_name'] ?? 'root'); ?>)
            </label>
            <?php endforeach; ?>
            <?php if (empty($userAccounts)): ?>
            <p style="color:var(--muted);font-size:13px;padding:8px;">No user accounts found.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
async function changeOwnership() {
    var ids = Array.from(document.querySelectorAll('.co-user:checked')).map(function (c) { return +c.value; });
    if (!ids.length) { alert('Select at least one account'); return; }
    var owner = document.getElementById('co-owner').value;
    if (owner === '') { alert('Select a new owner'); return; }
    try {
        var payloadOwner = (owner === '0' || owner === '') ? null : +owner;
        var j = await rApi('/api/resellers/change-ownership', 'POST', { user_ids: ids, owner_id: payloadOwner });
        alert('Updated ' + j.updated + ' accounts.');
        location.reload();
    } catch (e) { alert(e.message); }
}
</script>
