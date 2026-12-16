<?php
$plans = $plans ?? [];
?>
<div class="page-head">
    <div>
        <h1>&#128203; List Plans</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Hosting plans (packages) available to panel users.</p>
    </div>
    <div style="display:flex;gap:8px;">
        <a class="btn btn-secondary" href="<?php echo $base; ?>/plans/feature-sets">Feature Sets</a>
        <a class="btn btn-success" href="<?php echo $base; ?>/plans/add">+ Add Plan</a>
    </div>
</div>

<div class="panel">
    <div class="panel-head"><strong>List Plans</strong></div>
    <div class="panel-body" style="padding:0;">
        <table class="data" id="plan-table">
            <thead>
                <tr>
                    <th>Name</th><th>Disk (MB)</th><th>BW (MB)</th><th>Domains</th><th>Subdomains</th><th>Emails</th><th>DBs</th><th>FTP</th><th>Feature Set</th><th style="text-align:right;">Options</th>
                </tr>
            </thead>
            <tbody id="plan-list">
                <?php foreach ($plans as $p): ?>
                <tr data-id="<?php echo (int)$p['id']; ?>">
                    <td><?php echo htmlspecialchars($p['name']); ?></td>
                    <td><?php echo (int)$p['disk_mb']; ?></td>
                    <td><?php echo (int)$p['bandwidth_mb']; ?></td>
                    <td><?php echo (int)$p['domains']; ?></td>
                    <td><?php echo (int)$p['subdomains']; ?></td>
                    <td><?php echo (int)$p['emails']; ?></td>
                    <td><?php echo (int)$p['databases_count']; ?></td>
                    <td><?php echo (int)$p['ftp_accounts']; ?></td>
                    <td><?php echo htmlspecialchars($p['feature_set'] ?: '—'); ?></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <a class="btn btn-secondary btn-sm" href="<?php echo $base; ?>/plans/<?php echo (int)$p['id']; ?>/edit">Edit</a>
                        <button class="btn btn-danger btn-sm" onclick="deletePlan(<?php echo (int)$p['id']; ?>)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($plans)): ?>
                <tr><td colspan="10" style="text-align:center;color:var(--muted);padding:20px;">No plans exist. <a href="<?php echo $base; ?>/plans/add">Create New</a></td></tr>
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
async function deletePlan(id) {
    if (!(await confirmDialog('Delete this plan?'))) return;
    try { await api('/api/plans/' + id, 'DELETE'); location.reload(); }
    catch (e) { alert(e.message); }
}
</script>
?>