<?php
$users = $users ?? [];
?>
<div class="page-head">
    <div>
        <h1>&#128100; Reset User Bandwidth Limit</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Reset bandwidth usage to zero for a panel user.</p>
    </div>
</div>
<div class="panel">
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead><tr><th>Username</th><th>Bandwidth Used (MB)</th><th>Reset</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><?php echo htmlspecialchars($u['username']); ?></td>
                <td><?php echo (int)($u['bandwidth_used_mb'] ?? 0); ?></td>
                <td><button class="btn btn-danger btn-sm" onclick="resetBw(<?php echo (int)$u['id']; ?>)">Reset</button></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($users)): ?>
            <tr><td colspan="3" style="text-align:center;color:var(--muted);padding:20px;">No panel users found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
function base(){return document.body.getAttribute('data-base')||'';}
function csrfToken(){return document.querySelector('meta[name="csrf"]').getAttribute('content');}
async function api(path,method,body){const r=await fetch(base()+path,{method,headers:{'Content-Type':'application/json','X-CSRF':csrfToken()},body:body?JSON.stringify(body):undefined});const j=await r.json();if(!r.ok||!j.success)throw new Error(j.error||'Request failed');return j;}
async function resetBw(id){try{await api('/api/panel-users/'+id+'/reset-bandwidth','POST');location.reload();}catch(e){toast(e.message,'err');}}
</script>
