<?php
$redirects = $redirects ?? [];
$userName  = $_SESSION['panel_user']['username'] ?? 'root';
$total     = count($redirects);
?>
<div class="page-head">
    <div>
        <h1>&#128203; Redirect List</h1>
    </div>
</div>

<div class="panel">
    <div class="panel-body">
        <div style="font-weight:600;font-size:14px;margin-bottom:14px;">Total Redirects: <span><?php echo $total; ?></span></div>
        <div style="display:flex;align-items:center;gap:8px;font-size:13px;margin-bottom:10px;">
            <span>Entries Per Page</span>
            <select class="form-control" style="width:auto;padding:2px 26px 2px 8px;font-size:12px;">
                <option value="50" selected>50</option>
            </select>
            <span>Results Found : <?php echo $total; ?></span>
        </div>
        <div style="overflow-x:auto;">
        <table class="data" style="width:100%;">
            <thead>
                <tr>
                    <th>Domain Name</th>
                    <th>User Name</th>
                    <th>Path</th>
                    <th>Type</th>
                    <th>Address</th>
                    <th style="width:34px;"></th>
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
                    <td style="text-align:center;">
                        <button type="button" class="rd-trash" title="Delete" onclick="domRedirectDelete(this)">&#128465;</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<style>
.rd-trash { background:none; border:none; cursor:pointer; font-size:15px; line-height:1; padding:2px 4px; color:#c0392b; }
.rd-trash:hover { opacity:.75; }
</style>

<script>
async function domRedirectDelete(btn) {
    var tr = btn.closest('tr');
    if (!(await confirmDialog('Delete this redirect?'))) return;
    try {
        await apiRequest('/redirects/' + tr.dataset.id, 'DELETE');
        toast('Redirect deleted');
        tr.remove();
    } catch (e) { toast(e.message, 'err'); }
}
</script>
