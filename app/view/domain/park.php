<?php
$parents = $parents ?? [];
?>
<div class="page-head">
    <div>
        <h1>&#127760; Park a Domain</h1>
    </div>
</div>

<div class="panel">
    <div class="panel-body">
        <form onsubmit="return parkSave(event)" style="max-width:640px;">
            <label for="park-to">Park Domain to</label>
            <select id="park-to" class="form-control" required>
                <option value="">Select domain</option>
                <?php foreach ($parents as $p): ?>
                <option value="<?php echo htmlspecialchars($p['name']); ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                <?php endforeach; ?>
            </select>

            <label for="park-domain" style="margin-top:16px;">Add Domain</label>
            <input type="text" id="park-domain" class="form-control" placeholder="e.g. example.com" required>

            <div style="margin-top:18px;">
                <button type="submit" class="btn btn-success" id="park-btn">Park</button>
            </div>
        </form>
    </div>
</div>

<script>
async function parkSave(e) {
    e.preventDefault();
    var name = document.getElementById('park-domain').value.trim().toLowerCase();
    var parent = document.getElementById('park-to').value;
    if (!name || !parent) return false;
    var btn = document.getElementById('park-btn');
    btn.disabled = true;
    try {
        var r = await fetch(window.BASE_URL + '/api/domains', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF': document.querySelector('meta[name="csrf"]').getAttribute('content')},
            body: JSON.stringify({name: name, type: 'parked', redirect_url: 'https://' + parent, document_root: '/', enabled: 1})
        });
        var j = await r.json();
        if (!r.ok || !j.success) throw new Error(j.error || 'Park failed');
        alert('Domain parked');
        location.href = window.BASE_URL + '/domains/parked';
    } catch (err) {
        alert(err.message);
        btn.disabled = false;
    }
    return false;
}
</script>
