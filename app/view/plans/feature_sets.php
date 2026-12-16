<?php
$sets = $sets ?? [];
?>
<div class="page-head">
    <div>
        <h1>&#128203; Feature Sets List</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Feature sets group panel features into reusable packages.</p>
    </div>
    <div style="display:flex;gap:8px;">
        <a class="btn btn-secondary" href="<?php echo $base; ?>/plans/feature-sets/disable">Disable Features</a>
        <a class="btn btn-success" href="<?php echo $base; ?>/plans/feature-sets/add">+ Add Feature Set</a>
    </div>
</div>

<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <strong>Features Sets List</strong>
    </div>
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead><tr><th>Name</th><th>Features</th><th>Disabled</th><th style="text-align:right;">Options</th></tr></thead>
            <tbody>
                <?php foreach ($sets as $s): ?>
                <tr data-id="<?php echo htmlspecialchars($s['id']); ?>">
                    <td><?php echo htmlspecialchars($s['name']); ?></td>
                    <td><?php echo htmlspecialchars(implode(', ', $s['features'] ?? [])); ?></td>
                    <td><?php echo !empty($s['disabled']) ? 'Yes' : 'No'; ?></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <button class="btn btn-secondary btn-sm" onclick="toggleFeatureSet('<?php echo htmlspecialchars($s['id'], ENT_QUOTES); ?>', <?php echo !empty($s['disabled']) ? 'false' : 'true'; ?>)">Disable/Enable</button>
                        <button class="btn btn-danger btn-sm" onclick="deleteFeatureSet('<?php echo htmlspecialchars($s['id'], ENT_QUOTES); ?>')">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($sets)): ?>
                <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:20px;">No Features Sets exists <a href="<?php echo $base; ?>/plans/feature-sets/add">Create New</a></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function base() { return document.body.getAttribute('data-base') || ''; }
function csrfToken() { return document.querySelector('meta[name="csrf"]').getAttribute('content'); }
async function api(path, method, body) {
    const r = await fetch(base() + path, { method, headers: {'Content-Type':'application/json','X-CSRF':csrfToken()}, body: body ? JSON.stringify(body) : undefined });
    const j = await r.json();
    if (!r.ok || !j.success) throw new Error(j.error || 'Request failed');
    return j;
}
async function toggleFeatureSet(id, disable) {
    try { await api('/api/plans/feature-sets/' + id, 'PUT', { disabled: disable }); location.reload(); }
    catch (e) { alert(e.message); }
}
async function deleteFeatureSet(id) {
    if (!(await confirmDialog('Delete this feature set?'))) return;
    try { await api('/api/plans/feature-sets/' + id, 'DELETE'); location.reload(); }
    catch (e) { alert(e.message); }
}
</script>
?>