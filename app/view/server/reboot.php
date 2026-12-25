<?php
$available = $available ?? false;
$load = $load ?? [0, 0, 0];
?>
<div class="page-head">
    <h1>&#128259; Server Reboot</h1>
</div>

<?php if (!$available): ?>
<div class="alert">Server reboot needs the Linux helper on the VPS. It is not available on this host.</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">Server Reboot</div>
    <div class="panel-body">
        <p class="muted" style="font-size:13px;margin-bottom:16px;">Load averages: <?php echo e(implode(', ', $load)); ?>. Choose a reboot type. The server will close all connections.</p>
        <div style="display:flex;gap:16px;flex-wrap:wrap;">
            <button class="btn btn-primary" onclick="rebootServer('graceful', this)" <?php echo $available ? '' : 'disabled'; ?>>Graceful Server Reboot</button>
            <button class="btn btn-danger" onclick="rebootServer('force', this)" <?php echo $available ? '' : 'disabled'; ?>>Forceful Server Reboot</button>
        </div>
        <ul class="muted" style="font-size:13px;line-height:1.9;margin-top:18px;padding-left:18px;">
            <li>A graceful reboot stops all services and then restarts the server.</li>
            <li>A forceful reboot restarts the server at once. Unsaved data can be lost.</li>
        </ul>
    </div>
</div>

<script>
async function rebootServer(mode, btn) {
    var text = mode === 'force'
        ? 'Forceful reboot restarts the server at once. Continue?'
        : 'The server will reboot now. Continue?';
    if (!(await confirmDialog(text))) return;
    btn.disabled = true;
    apiRequest('/api/server/reboot', 'POST', {mode: mode})
        .then(r => { toast(r.message || 'Reboot command sent'); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
</script>
