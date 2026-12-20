<?php
$domains  = $domains ?? [];
$listIcon = $listIcon ?? '&#127760;';
$addLabel = $addLabel ?? '';
$addHref  = $addHref ?? '';
$userName = $_SESSION['panel_user']['username'] ?? 'root';
?>
<div class="page-head">
    <div>
        <h1><?php echo $listIcon; ?> <?php echo htmlspecialchars($pageTitle); ?></h1>
    </div>
    <?php if ($addLabel !== ''): ?>
    <a class="btn btn-success" href="<?php echo $base . htmlspecialchars($addHref); ?>"><?php echo htmlspecialchars($addLabel); ?></a>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Domain Name</th>
                    <th>User Name</th>
                    <th>Owner</th>
                    <th>IP Address</th>
                    <th>Path</th>
                    <th>Type</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($domains)): ?>
                <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:20px;">No Record Found</td></tr>
                <?php endif; ?>
                <?php foreach ($domains as $i => $d): ?>
                <tr data-id="<?php echo (int)$d['id']; ?>" data-name="<?php echo htmlspecialchars($d['name']); ?>">
                    <td><?php echo $i + 1; ?></td>
                    <td style="font-weight:600;"><?php echo htmlspecialchars($d['name']); ?></td>
                    <td><?php echo htmlspecialchars($userName); ?></td>
                    <td>root</td>
                    <td><?php echo htmlspecialchars($d['ip'] ?: ($_SERVER['SERVER_ADDR'] ?? '127.0.0.1')); ?></td>
                    <td><code style="font-size:12px;"><?php echo htmlspecialchars($d['document_root']); ?></code></td>
                    <td><span class="badge <?php echo $d['type'] === 'main' ? 'badge-ok' : ($d['type'] === 'subdomain' ? 'badge-dir' : ($d['type'] === 'addon' ? 'badge-file' : 'badge-warn')); ?>"><?php echo htmlspecialchars(ucfirst($d['type'])); ?></span></td>
                    <td style="text-align:right;">
                        <?php if ($d['type'] !== 'main'): ?>
                        <button class="btn btn-danger btn-sm" onclick="domSectionDelete(this)">Delete</button>
                        <?php else: ?>
                        <span style="color:var(--muted);font-size:13px;">Primary</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
async function domSectionDelete(btn) {
    var tr = btn.closest('tr');
    var name = tr.dataset.name;
    if (!confirm('Delete domain "' + name + '"? This cannot be undone.')) return;
    try {
        var r = await fetch(window.BASE_URL + '/api/domains/' + tr.dataset.id, {
            method: 'DELETE',
            headers: {'X-CSRF': document.querySelector('meta[name="csrf"]').getAttribute('content')}
        });
        var j = await r.json();
        if (!r.ok || !j.success) throw new Error(j.error || 'Delete failed');
        tr.remove();
    } catch (e) { alert(e.message); }
}
</script>
