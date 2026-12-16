<?php
$users = $users ?? [];
?>
<div class="page-head">
    <div>
        <h1>&#128100; Manage Shell Access</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Enable or disable shell access for panel users.</p>
    </div>
</div>
<div class="panel">
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead><tr><th>Username</th><th>Full Name</th><th>Email</th><th>Shell Access</th><th>Options</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><?php echo htmlspecialchars($u['username']); ?></td>
                <td><?php echo htmlspecialchars($u['full_name'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($u['email'] ?? ''); ?></td>
                <td><?php echo !empty($u['shell_access']) ? 'Enabled' : 'Disabled'; ?></td>
                <td>
                    <button class="btn btn-secondary btn-sm" onclick="toggleShell(<?php echo (int)$u['id']; ?>, <?php echo !empty($u['shell_access']) ? 0 : 1; ?>)">
                        <?php echo !empty($u['shell_access']) ? 'Disable' : 'Enable'; ?>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($users)): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:20px;">No panel users found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
function base(){return document.body.getAttribute('data-base')||'';}
function csrfToken(){return document.querySelector('meta[name="csrf"]').getAttribute('content');}
async function api(path,method,body){const r=await fetch(base()+path,{method,headers:{'Content-Type':'application/json','X-CSRF':csrfToken()},body:body?JSON.stringify(body):undefined});const j=await r.json();if(!r.ok||!j.success)throw new Error(j.error||'Request failed');return j;}
async function toggleShell(id,val){try{await api('/api/panel-users/'+id+'/shell','POST',{shell_access:val});location.reload();}catch(e){toast(e.message,'err');}}
</script>
