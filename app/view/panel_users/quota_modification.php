<?php
$users = $users ?? [];
?>
<div class="page-head">
    <div>
        <h1>&#128100; Quota Modification</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Set disk quota (MB) per panel user.</p>
    </div>
</div>
<div class="panel">
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead><tr><th>Username</th><th>Disk Quota (MB)</th><th>Save</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><?php echo htmlspecialchars($u['username']); ?></td>
                <td><input type="number" id="q-<?php echo (int)$u['id']; ?>" value="<?php echo (int)($u['disk_quota_mb'] ?? 0); ?>" style="width:100px;padding:4px;"></td>
                <td><button class="btn btn-secondary btn-sm" onclick="saveQuota(<?php echo (int)$u['id']; ?>)">Save</button></td>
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
async function saveQuota(id){const mb=document.getElementById('q-'+id).value;try{await api('/api/panel-users/'+id+'/quota','POST',{disk_quota_mb:mb});toast('Saved');}catch(e){toast(e.message,'err');}}
</script>
