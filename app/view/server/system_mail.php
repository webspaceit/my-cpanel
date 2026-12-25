<?php
$prefs = $prefs ?? [];
$users = $users ?? [];
?>
<div class="page-head">
    <h1>&#9881; Edit System Mail Preferences</h1>
</div>

<?php foreach ($users as $u): $key = strtolower($u); $val = trim((string)($prefs[$key] ?? '')); ?>
<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head" style="font-weight:400;">
        <?php if ($val === ''): ?>
            The system does not currently forward mail for <strong><?php echo e($u); ?></strong>
        <?php else: ?>
            The system currently forwards mail for <strong><?php echo e($u); ?></strong> to : <strong><?php echo e($val); ?></strong>
        <?php endif; ?>
    </div>
    <div class="panel-body">
        <label for="sm-<?php echo e($key); ?>">Forward mail for <?php echo e($u); ?> to:</label>
        <input type="text" id="sm-<?php echo e($key); ?>" value="<?php echo e($val); ?>" placeholder="user@example.com" style="max-width:520px;width:100%;">
        <p class="muted" style="font-size:12px;margin-top:8px;">To forward email to one or more users on the server, or email addresses, enter them in a comma-separated list</p>
        <div style="margin-top:14px;">
            <button class="btn btn-primary" onclick="saveSystemMail('<?php echo e($u); ?>', this)">Update</button>
        </div>
    </div>
</div>
<?php endforeach; ?>

<script>
function saveSystemMail(user, btn) {
    var key = user.toLowerCase();
    btn.disabled = true;
    apiRequest('/api/server/system-mail', 'POST', {user: key, forward: document.getElementById('sm-' + key).value})
        .then(r => { toast(r.message || 'Saved'); setTimeout(() => location.reload(), 600); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
</script>
