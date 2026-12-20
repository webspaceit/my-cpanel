<?php
$domains = $domains ?? [];
?>
<div class="page-head">
    <div>
        <h1>&#8618; Domain Forwarding</h1>
    </div>
    <a class="btn btn-secondary" href="<?php echo $base; ?>/domains/redirects">Redirect List</a>
</div>

<div class="panel">
    <div class="panel-body">
        <form onsubmit="return forwardSave(event)" style="max-width:640px;">
            <label for="fwd-domain">Select Domain</label>
            <select id="fwd-domain" class="form-control" required>
                <option value="">Select domain</option>
                <?php foreach ($domains as $d): ?>
                <option value="<?php echo htmlspecialchars($d['name']); ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                <?php endforeach; ?>
            </select>

            <label for="fwd-path" style="margin-top:16px;">Path</label>
            <div style="color:var(--muted);font-size:12px;margin-bottom:4px;">Type the Redirect path without the domain name</div>
            <input type="text" id="fwd-path" class="form-control" value="/">

            <label for="fwd-type" style="margin-top:16px;">Type</label>
            <select id="fwd-type" class="form-control">
                <option value="302" selected>Temporary (302)</option>
                <option value="301">Permanent (301)</option>
            </select>

            <label for="fwd-addr" style="margin-top:16px;">Address</label>
            <div style="color:var(--muted);font-size:12px;margin-bottom:4px;">Address must begin with a protocol like https://</div>
            <input type="text" id="fwd-addr" class="form-control" placeholder="https://example.com" required>

            <div style="margin-top:18px;">
                <button type="submit" class="btn btn-success" id="fwd-btn">Redirect</button>
            </div>
        </form>
    </div>
</div>

<script>
async function forwardSave(e) {
    e.preventDefault();
    var domain = document.getElementById('fwd-domain').value;
    var path = document.getElementById('fwd-path').value.trim() || '/';
    var type = document.getElementById('fwd-type').value;
    var addr = document.getElementById('fwd-addr').value.trim();
    if (!domain || !addr) return false;
    if (!/^https?:\/\//i.test(addr)) { alert('Address must begin with http:// or https://'); return false; }
    var btn = document.getElementById('fwd-btn');
    btn.disabled = true;
    try {
        var r = await fetch(window.BASE_URL + '/api/redirects', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF': document.querySelector('meta[name="csrf"]').getAttribute('content')},
            body: JSON.stringify({source_domain: domain, source_path: path, destination: addr, redirect_type: type})
        });
        var j = await r.json();
        if (!r.ok || !j.success) throw new Error(j.error || 'Redirect failed');
        alert('Redirect saved');
        location.href = window.BASE_URL + '/domains/redirects';
    } catch (err) {
        alert(err.message);
        btn.disabled = false;
    }
    return false;
}
</script>
