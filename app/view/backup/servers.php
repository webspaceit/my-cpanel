<?php
$servers = $servers ?? [];
$local = $local ?? ['path' => '', 'free_h' => '', 'total_h' => '', 'backups' => 0];
$localHost = $localHost ?? 'localhost';
?>
<div class="page-head">
    <div>
        <h1>&#128451; List Backup Servers</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Servers that store backup archives. The local server is always available.</p>
    </div>
    <a class="btn btn-success" href="<?php echo $base; ?>/backups/servers/add">+ Add Backup Server</a>
</div>

<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <span>&#128451; Backup Servers</span>
        <span style="font-size:12px;color:var(--muted);"><?php echo count($servers) + 1; ?> server(s)</span>
    </div>
    <div class="panel-body" style="padding:0;">
        <div style="overflow-x:auto;">
        <table class="data">
            <thead>
            <tr>
                <th>Name</th>
                <th>Type</th>
                <th>Host</th>
                <th>Port</th>
                <th>Path</th>
                <th>Storage</th>
                <th style="text-align:right;">Action</th>
            </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="font-weight:600;">Local</td>
                    <td>Local</td>
                    <td><?php echo e($localHost); ?></td>
                    <td>—</td>
                    <td class="mono" style="font-size:12px;word-break:break-all;"><?php echo e($local['path']); ?></td>
                    <td style="font-size:13px;">
                        <?php echo (int)$local['backups']; ?> backup(s)
                        <?php if ($local['free_h'] !== ''): ?> · <?php echo e($local['free_h']); ?> free<?php endif; ?>
                    </td>
                    <td style="text-align:right;color:var(--muted);font-size:12px;">Built-in</td>
                </tr>
                <?php foreach ($servers as $s): ?>
                <tr>
                    <td style="font-weight:600;"><?php echo e($s['name'] ?? ''); ?></td>
                    <td><?php echo e(strtoupper($s['type'] ?? '')); ?></td>
                    <td><?php echo e($s['host'] ?? ''); ?></td>
                    <td><?php echo e((string)($s['port'] ?? '')); ?></td>
                    <td class="mono" style="font-size:12px;word-break:break-all;"><?php echo e(($s['path'] ?? '') !== '' ? $s['path'] : '/'); ?></td>
                    <td>Remote</td>
                    <td style="text-align:right;">
                        <button type="button" class="btn btn-danger btn-sm" onclick="deleteServer('<?php echo e($s['id'] ?? ''); ?>', '<?php echo e($s['name'] ?? ''); ?>', this)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($servers)): ?>
                <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:16px;">No remote backup servers. Only the local server is available.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<script>
async function deleteServer(id, name, btn) {
    if (!(await confirmDialog('Delete backup server "' + name + '"? Jobs that use this server will fail until you choose another server.'))) return;
    btn.disabled = true;
    try {
        await apiRequest('/backups/servers/delete', 'POST', { id: id });
        toast('Backup server deleted');
        setTimeout(() => location.reload(), 400);
    } catch (e) {
        toast(e.message, 'err');
        btn.disabled = false;
    }
}
</script>
