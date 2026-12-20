<?php
$features = $features ?? [];
$allFeatures = $allFeatures ?? $features;
?>
<div class="page-head">
    <div>
        <h1>&#128203; Add Feature Set</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Select the features to include in this feature set.</p>
    </div>
    <a class="btn btn-secondary" href="<?php echo $base; ?>/plans/feature-sets">Back to List</a>
</div>

<form id="fsetForm" onsubmit="return false;">
<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Add Feature Set</strong></div>
    <div class="panel-body">
        <div class="form-row">
            <label>Feature Set Name</label>
            <input type="text" id="fset-name" class="form-control" required>
        </div>
    </div>
</div>

<div class="panel" style="margin-top:16px;">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Features</strong></div>
    <div class="panel-body">
        <div style="margin-bottom:8px;">
            <label style="display:flex;align-items:center;gap:6px;font-weight:600;"><input type="checkbox" id="fset-select-all"> Select All</label>
        </div>
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;">
            <?php foreach ($features as $f): ?>
            <label style="display:flex;align-items:center;gap:6px;font-size:13px;">
                <input type="checkbox" class="fset-feat" value="<?php echo htmlspecialchars($f); ?>" checked> <?php echo htmlspecialchars($f); ?>
            </label>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div style="margin-top:16px;display:flex;gap:8px;justify-content:flex-end;">
    <a class="btn btn-secondary" href="<?php echo $base; ?>/plans/feature-sets">Cancel</a>
    <button class="btn btn-success" onclick="submitFeatureSet()">Save</button>
</div>
</form>

<script>
function base() { return document.body.getAttribute('data-base') || ''; }
function csrfToken() { return document.querySelector('meta[name="csrf"]').getAttribute('content'); }
async function api(path, method, body) {
    const r = await fetch(base() + path, { method, headers: {'Content-Type':'application/json','X-CSRF':csrfToken()}, body: body ? JSON.stringify(body) : undefined });
    const j = await r.json();
    if (!r.ok || !j.success) throw new Error(j.error || 'Request failed');
    return j;
}
document.getElementById('fset-select-all').addEventListener('change', function() {
    document.querySelectorAll('.fset-feat').forEach(cb => cb.checked = this.checked);
});
async function submitFeatureSet() {
    const features = Array.from(document.querySelectorAll('.fset-feat:checked')).map(cb => cb.value);
    try {
        await api('/api/plans/feature-sets', 'POST', { name: document.getElementById('fset-name').value.trim(), features });
        window.location.href = base() + '/plans/feature-sets';
    } catch (e) { alert(e.message); }
}
</script>
?>