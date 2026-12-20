<?php
$fConfig = ['limits' => [], 'creation' => [], 'features' => [], 'management' => [], 'reseller_plan' => '', 'root_plans' => false];
$formMode = 'plan';
?>
<div class="page-head">
    <div>
        <h1>&#128203; Add Reseller Privileges Plan</h1>
    </div>
    <a class="btn btn-secondary" href="<?php echo $base; ?>/resellers/privilege-plan">Back to List</a>
</div>

<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Plan Details</strong></div>
    <div class="panel-body">
        <div class="form-row" style="max-width:560px;">
            <label style="font-weight:600;">Plan Name</label>
            <input type="text" id="rp-name" class="form-control" required>
        </div>
    </div>
</div>

<?php require __DIR__ . '/_privileges_form.php'; ?>

<div style="display:flex;justify-content:center;margin:18px 0 8px;">
    <button type="button" class="btn btn-primary" onclick="savePrivilegePlan()">Save Reseller Privileges</button>
</div>

<script>
async function savePrivilegePlan() {
    var name = document.getElementById('rp-name').value.trim();
    if (!name) { alert('Plan name is required'); return; }
    var cfg = collectPrivilegesConfig();
    cfg.name = name;
    try {
        await rApi('/api/resellers/privileges', 'POST', cfg);
        location.href = base() + '/resellers/privilege-plan';
    } catch (e) { alert(e.message); }
}
</script>
