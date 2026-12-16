<?php
$users = $users ?? [];
?>
<div class="page-head">
    <div>
        <h1>&#128100; Modify Multiple Accounts</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Apply bulk changes to selected panel users.</p>
    </div>
</div>
<div class="panel" style="margin-bottom:12px;">
    <div class="panel-body" style="padding:10px 14px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
        <label style="margin:0;font-size:13px;font-weight:600;">Action</label>
        <select id="mm-action" class="form-control" style="width:180px;">
            <option value="role">Change Role</option>
            <option value="suspend">Suspend</option>
            <option value="unsuspend">Unsuspend</option>
            <option value="email-suspend">Suspend Email</option>
            <option value="email-unsuspend">Unsuspend Email</option>
        </select>
        <select id="mm-role" class="form-control" style="width:140px;">
            <option value="user">User</option>
            <option value="reseller">Reseller</option>
            <option value="admin">Admin</option>
        </select>
        <button class="btn btn-primary btn-sm" onclick="applyBulk()">Apply</button>
    </div>
</div>
<div class="panel">
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead><tr><th><input type="checkbox" id="mm-all"></th><th>Username</th><th>Full Name</th><th>Email</th><th>Role</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><input type="checkbox" class="mm-check" value="<?php echo (int)$u['id']; ?>"></td>
                <td><?php echo htmlspecialchars($u['username']); ?></td>
                <td><?php echo htmlspecialchars($u['full_name'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($u['email'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($u['role']); ?></td>
                <td><?php echo htmlspecialchars($u['status'] ?? 'active'); ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($users)): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:20px;">No panel users found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
function base(){return document.body.getAttribute('data-base')||'';}
function csrfToken(){return document.querySelector('meta[name="csrf"]').getAttribute('content');}
async function api(path,method,body){const r=await fetch(base()+path,{method,headers:{'Content-Type':'application/json','X-CSRF':csrfToken()},body:body?JSON.stringify(body):undefined});const j=await r.json();if(!r.ok||!j.success)throw new Error(j.error||'Request failed');return j;}
document.getElementById('mm-all').addEventListener('change',e=>{document.querySelectorAll('.mm-check').forEach(cb=>cb.checked=e.target.checked);});
async function applyBulk(){
    const ids=[...document.querySelectorAll('.mm-check:checked')].map(cb=>cb.value);
    if(!ids.length){toast('Select users','err');return;}
    const action=document.getElementById('mm-action').value;
    const payload={ids:ids};
    if(action==='role') payload.role=document.getElementById('mm-role').value;
    if(action==='suspend') payload.status='suspended';
    if(action==='unsuspend') payload.status='active';
    if(action==='email-suspend') payload.email_suspended=1;
    if(action==='email-unsuspend') payload.email_suspended=0;
    try{await api('/api/panel-users/bulk-update','POST',payload);location.reload();}catch(e){toast(e.message,'err');}
}
</script>
