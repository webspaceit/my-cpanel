<div class="page-head">
    <div>
        <h1>&#128100; Email All Users</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Send an email to all panel users.</p>
    </div>
</div>
<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Compose Email</strong></div>
    <div class="panel-body">
        <div class="form-row">
            <label>Subject</label>
            <input type="text" id="ea-subject" class="form-control">
        </div>
        <div class="form-row">
            <label>Body</label>
            <textarea id="ea-body" class="form-control" rows="8"></textarea>
        </div>
        <div style="margin-top:12px;display:flex;justify-content:flex-end;">
            <button class="btn btn-primary" onclick="sendAll()">Send</button>
        </div>
        <div id="ea-result" style="margin-top:10px;color:var(--muted);font-size:13px;"></div>
    </div>
</div>
<script>
function base(){return document.body.getAttribute('data-base')||'';}
function csrfToken(){return document.querySelector('meta[name="csrf"]').getAttribute('content');}
async function api(path,method,body){const r=await fetch(base()+path,{method,headers:{'Content-Type':'application/json','X-CSRF':csrfToken()},body:body?JSON.stringify(body):undefined});const j=await r.json();if(!r.ok||!j.success)throw new Error(j.error||'Request failed');return j;}
async function sendAll(){
    const subject=document.getElementById('ea-subject').value.trim();
    const body=document.getElementById('ea-body').value.trim();
    try{
        const j=await api('/api/panel-users/email-all','POST',{subject:subject,body:body});
        document.getElementById('ea-result').textContent='Sent to '+j.sent+' of '+j.total+' users.';
    }catch(e){toast(e.message,'err');}
}
</script>
