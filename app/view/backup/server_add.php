<div class="page-head">
    <div>
        <h1>&#128451; Add Backup Server</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Add a remote FTP or SFTP server to store backup archives.</p>
    </div>
    <a class="btn btn-secondary" href="<?php echo $base; ?>/backups/servers">&#8592; List Backup Servers</a>
</div>

<div class="panel">
    <div class="panel-head">Add Backup Server</div>
    <div class="panel-body" style="max-width:560px;">
        <form id="server-form" onsubmit="return saveBackupServer(event)">
            <label for="srv-name" style="margin-top:0;">Server Name</label>
            <input type="text" id="srv-name" placeholder="Remote Backup" required style="width:100%;">

            <label for="srv-type">Server Type</label>
            <select id="srv-type" onchange="serverTypeChanged()" style="width:100%;">
                <option value="ftp">FTP</option>
                <option value="sftp">SFTP</option>
            </select>

            <label for="srv-host">Hostname</label>
            <input type="text" id="srv-host" placeholder="backup.example.com" required style="width:100%;">

            <label for="srv-port">Port</label>
            <input type="number" id="srv-port" value="21" min="1" max="65535" style="width:100%;">

            <label for="srv-user">Username</label>
            <input type="text" id="srv-user" autocomplete="off" style="width:100%;">

            <label for="srv-pass">Password</label>
            <input type="password" id="srv-pass" autocomplete="new-password" style="width:100%;">

            <label for="srv-path">Remote Path</label>
            <input type="text" id="srv-path" placeholder="/backups" style="width:100%;">
            <div class="form-hint">Folder on the remote server. The panel creates it when the server supports it.</div>

            <p style="font-size:12.5px;color:var(--muted);line-height:1.6;margin-top:14px;">
                When a backup job uses this server, the panel uploads the finished ZIP archive with FTP or SFTP.
                The backup is also kept in the local backup folder.
            </p>

            <div style="display:flex;gap:8px;margin-top:16px;flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary">Add Backup Server</button>
                <a class="btn btn-secondary" href="<?php echo $base; ?>/backups/servers">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
function serverTypeChanged() {
    const type = document.getElementById('srv-type').value;
    const port = document.getElementById('srv-port');
    if (type === 'sftp' && (port.value === '' || port.value === '21')) port.value = '22';
    if (type === 'ftp' && (port.value === '' || port.value === '22')) port.value = '21';
}
async function saveBackupServer(ev) {
    ev.preventDefault();
    const btn = ev.target.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;
    try {
        await apiRequest('/backups/servers', 'POST', {
            name: document.getElementById('srv-name').value.trim(),
            type: document.getElementById('srv-type').value,
            host: document.getElementById('srv-host').value.trim(),
            port: document.getElementById('srv-port').value,
            user: document.getElementById('srv-user').value.trim(),
            pass: document.getElementById('srv-pass').value,
            path: document.getElementById('srv-path').value.trim()
        });
        toast('Backup server added');
        setTimeout(() => { window.location.href = (document.body.dataset.base || '') + '/backups/servers'; }, 400);
    } catch (e) {
        toast(e.message, 'err');
        if (btn) btn.disabled = false;
    }
    return false;
}
</script>
