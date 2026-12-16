<?php
$users = $users ?? [];
?>
<div class="page-head">
    <div>
        <h1>&#128100; Resource Limits</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Set max domains, emails, and databases per user.</p>
    </div>
</div>
<div class="panel">
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead><tr><th>Username</th><th>Max Domains</th><th>Max Emails</th><th>Max DBs</th><th>Save</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><?php echo htmlspecialchars($u['username']); ?></td>
                <td><input type="number" id="d-<?php echo (int)$u['id']; ?>" value="<?php echo (int)($u['max_domains'] ?? 0); ?>" style="width:80px;padding:4px;"></td>
                <td><input type="number" id="e-<?php echo (int)$u['id']; ?>" value="<?php echo (int)($u['max_emails'] ?? 0); ?>" style="width:80px;padding:4px;"></td>
                <td><input type="number" id="db-<?php echo (int)$u['id']; ?>" value="<?php echo (int)($u['max_databases'] ?? 0); ?>" style="width:80px;padding:4px;"></td>
                <td><button class="btn btn-secondary btn-sm" onclick="saveLimits(<?php echo (int)$u['id']; ?>)">Save</button></td>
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
async function saveLimits(id){const d=document.getElementById('d-'+id).value;const e=document.getElementById('e-'+id).value;const db=document.getElementById('db-'+id).value;try{await api('/api/panel-users/'+id+'/limits','POST',{max_domains:d,max_emails:e,max_databases:db});toast('Saved');}catch(err){toast(err.message,'err');}}
</script>
