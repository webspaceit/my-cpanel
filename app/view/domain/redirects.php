<?php
$redirects = $redirects ?? [];
$userName  = $_SESSION['panel_user']['username'] ?? 'root';
?>
<div class="page-head">
    <div>
        <h1>&#128203; Redirect List</h1>
    </div>
    <a class="btn btn-success" href="<?php echo $base; ?>/domains/forwarding">+ Domain Forwarding</a>
</div>

<div class="panel">
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead>
                <tr>
                    <th>Domain Name</th>
                    <th>User Name</th>
                    <th>Path</th>
                    <th>Type</th>
                    <th>Address</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($redirects)): ?>
                <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:20px;">No Record Found</td></tr>
                <?php endif; ?>
                <?php foreach ($redirects as $r): ?>
                <tr data-id="<?php echo (int)$r['id']; ?>">
                    <td style="font-weight:600;"><?php echo htmlspecialchars($r['source_domain']); ?></td>
                    <td><?php echo htmlspecialchars($userName); ?></td>
                    <td><?php echo htmlspecialchars($r['source_path']); ?></td>
                    <td><?php echo $r['redirect_type'] === '301' ? 'permanent' : 'temporary'; ?></td>
                    <td><a href="<?php echo htmlspecialchars($r['destination']); ?>" target="_blank" rel="noopener" style="font-size:13px;"><?php echo htmlspecialchars($r['destination']); ?></a></td>
                    <td style="text-align:right;">
                        <button class="btn btn-danger btn-sm" onclick="domRedirectDelete(this)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
async function domRedirectDelete(btn) {
    var tr = btn.closest('tr');
    if (!confirm('Delete this redirect?')) return;
    try {
        var r = await fetch(window.BASE_URL + '/api/redirects/' + tr.dataset.id, {
            method: 'DELETE',
            headers: {'X-CSRF': document.querySelector('meta[name="csrf"]').getAttribute('content')}
        });
        var j = await r.json();
        if (!r.ok || !j.success) throw new Error(j.error || 'Delete failed');
        tr.remove();
    } catch (e) { alert(e.message); }
}
</script>
