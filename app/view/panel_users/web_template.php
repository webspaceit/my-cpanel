<?php
$content = $content ?? '';
?>
<div class="page-head">
    <div>
        <h1>&#128100; Web Template Editor</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Edit the default web template for new domains.</p>
    </div>
</div>
<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>web_template.html</strong></div>
    <div class="panel-body">
        <textarea id="wt-content" class="form-control" rows="16"><?php echo htmlspecialchars($content); ?></textarea>
        <div style="margin-top:12px;display:flex;justify-content:flex-end;">
            <button class="btn btn-primary" onclick="saveFile('template')">Save</button>
        </div>
    </div>
</div>
<script>
function base(){return document.body.getAttribute('data-base')||'';}
function csrfToken(){return document.querySelector('meta[name="csrf"]').getAttribute('content');}
async function api(path,method,body){const r=await fetch(base()+path,{method,headers:{'Content-Type':'application/json','X-CSRF':csrfToken()},body:body?JSON.stringify(body):undefined});const j=await r.json();if(!r.ok||!j.success)throw new Error(j.error||'Request failed');return j;}
async function saveFile(){const content=document.getElementById('wt-content').value;try{await api('/api/panel-users/file-save','POST',{which:'template',content:content});toast('Saved');}catch(e){toast(e.message,'err');}}
</script>
