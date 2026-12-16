<?php
$domains = $domains ?? [];
?>
<div class="page-head">
    <div>
        <h1>&#128100; Convert Domain to User</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Create a panel user from an existing domain.</p>
    </div>
</div>
<div class="panel">
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead><tr><th>Domain</th><th>Type</th><th>Convert</th></tr></thead>
            <tbody>
            <?php foreach ($domains as $d): ?>
            <tr>
                <td><?php echo htmlspecialchars($d['name']); ?></td>
                <td><?php echo htmlspecialchars($d['type']); ?></td>
                <td><button class="btn btn-secondary btn-sm" onclick="convert(<?php echo (int)$d['id']; ?>)">Convert</button></td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($domains)): ?>
            <tr><td colspan="3" style="text-align:center;color:var(--muted);padding:20px;">No domains found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<div id="conv-result" style="margin-top:10px;color:var(--muted);font-size:13px;"></div>
<script>
function base(){return document.body.getAttribute('data-base')||'';}
function csrfToken(){return document.querySelector('meta[name="csrf"]').getAttribute('content');}
async function api(path,method,body){const r=await fetch(base()+path,{method,headers:{'Content-Type':'application/json','X-CSRF':csrfToken()},body:body?JSON.stringify(body):undefined});const j=await r.json();if(!r.ok||!j.success)throw new Error(j.error||'Request failed');return j;}
async function convert(id){try{const j=await api('/api/panel-users/convert-domain','POST',{domain_id:id});document.getElementById('conv-result').textContent='Created user '+j.username+' (password: '+j.password+')';}catch(e){toast(e.message,'err');}}
</script>
