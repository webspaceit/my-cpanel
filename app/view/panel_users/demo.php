<?php
$users = $users ?? [];
$isAdminViewer = isset($isAdminViewer) ? (bool)$isAdminViewer : false;
?>
<div class="page-head">
    <div>
        <h1>&#128100; Demo Users</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Panel users marked as demo accounts.</p>
    </div>
    <a class="btn btn-primary" href="<?php echo $base; ?>/panel-users/add">+ Add User</a>
</div>
<div class="panel">
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead><tr><th>Username</th><th>Full Name</th><th>Email</th><th>Role</th><th>Expires</th><th>Status</th><th>Options</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><?php echo htmlspecialchars($u['username']); ?></td>
                <td><?php echo htmlspecialchars($u['full_name'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($u['email'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($u['role']); ?></td>
                <td><?php echo htmlspecialchars($u['demo_expires_at'] ?? '—'); ?></td>
                <td><?php echo htmlspecialchars($u['status'] ?? 'active'); ?></td>
                <td>
                    <a class="btn btn-secondary btn-sm" href="<?php echo $base; ?>/panel-users/<?php echo (int)$u['id']; ?>/edit">Edit</a>
                    <button class="btn btn-secondary btn-sm" onclick="setDemo(<?php echo (int)$u['id']; ?>, 0)">Remove Demo</button>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($users)): ?>
            <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:20px;">No demo users found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
function base(){return document.body.getAttribute('data-base')||'';}
function csrfToken(){return document.querySelector('meta[name="csrf"]').getAttribute('content');}
async function api(path,method,body){const r=await fetch(base()+path,{method,headers:{'Content-Type':'application/json','X-CSRF':csrfToken()},body:body?JSON.stringify(body):undefined});const j=await r.json();if(!r.ok||!j.success)throw new Error(j.error||'Request failed');return j;}
async function setDemo(id,val){try{await api('/api/panel-users/'+id+'/demo','POST',{is_demo:val});location.reload();}catch(e){toast(e.message,'err');}}
</script>
