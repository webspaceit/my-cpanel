<?php
$users = $users ?? [];
$owners = $owners ?? [];
?>
<div class="page-head">
    <div>
        <h1>&#128100; Rearrange User Account</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Change the owner (reseller) of a panel user account.</p>
    </div>
</div>
<div class="panel">
    <div class="panel-body">
        <div class="form-row">
            <label>User</label>
            <select id="ra-user" class="form-control">
                <?php foreach ($users as $u): ?>
                <option value="<?php echo (int)$u['id']; ?>"><?php echo htmlspecialchars($u['username']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row">
            <label>New Owner (reseller/admin)</label>
            <select id="ra-owner" class="form-control">
                <option value="">None (admin-owned)</option>
                <?php foreach ($owners as $o): ?>
                <option value="<?php echo (int)$o['id']; ?>"><?php echo htmlspecialchars($o['username']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="margin-top:12px;display:flex;justify-content:flex-end;">
            <button class="btn btn-primary" onclick="rearrange()">Apply</button>
        </div>
    </div>
</div>
<script>
function base(){return document.body.getAttribute('data-base')||'';}
function csrfToken(){return document.querySelector('meta[name="csrf"]').getAttribute('content');}
async function api(path,method,body){const r=await fetch(base()+path,{method,headers:{'Content-Type':'application/json','X-CSRF':csrfToken()},body:body?JSON.stringify(body):undefined});const j=await r.json();if(!r.ok||!j.success)throw new Error(j.error||'Request failed');return j;}
async function rearrange(){const uid=document.getElementById('ra-user').value;const oid=document.getElementById('ra-owner').value;try{await api('/api/panel-users/rearrange','POST',{user_id:uid,owner_id:oid===''?null:oid});toast('Updated');location.reload();}catch(e){toast(e.message,'err');}}
</script>
