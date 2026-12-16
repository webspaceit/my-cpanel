<?php
$users = $users ?? [];
?>
<div class="page-head">
    <div>
        <h1>&#128100; Suspended Email Users</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Panel users whose email access is suspended.</p>
    </div>
</div>
<div class="panel">
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead><tr><th>Username</th><th>Full Name</th><th>Email</th><th>Role</th><th>Options</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><?php echo htmlspecialchars($u['username']); ?></td>
                <td><?php echo htmlspecialchars($u['full_name'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($u['email'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($u['role']); ?></td>
                <td>
                    <button class="btn btn-success btn-sm" onclick="emailUnsuspend(<?php echo (int)$u['id']; ?>)">Unsuspend Email</button>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($users)): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:20px;">No suspended email users found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
function base(){return document.body.getAttribute('data-base')||'';}
function csrfToken(){return document.querySelector('meta[name="csrf"]').getAttribute('content');}
async function api(path,method,body){const r=await fetch(base()+path,{method,headers:{'Content-Type':'application/json','X-CSRF':csrfToken()},body:body?JSON.stringify(body):undefined});const j=await r.json();if(!r.ok||!j.success)throw new Error(j.error||'Request failed');return j;}
async function emailUnsuspend(id){try{await api('/api/panel-users/'+id+'/email-unsuspend','POST');location.reload();}catch(e){toast(e.message,'err');}}
</script>
