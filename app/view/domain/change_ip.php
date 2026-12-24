<?php
$domains  = $domains ?? [];
$serverIp = $serverIp ?? '127.0.0.1';
$total    = count($domains);
?>
<div class="page-head">
    <div>
        <h1>&#128203; Change Domain IP</h1>
    </div>
</div>

<div class="panel">
    <div class="panel-body">
        <div style="font-weight:600;font-size:14px;margin-bottom:14px;">Total Domains: <span><?php echo $total; ?></span></div>
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;font-size:13px;margin-bottom:10px;">
            <div style="display:flex;align-items:center;gap:8px;">
                <span>Entries Per Page</span>
                <select class="form-control" style="width:auto;padding:2px 26px 2px 8px;font-size:12px;">
                    <option value="50" selected>50</option>
                </select>
                <span>Results Found : <?php echo $total; ?></span>
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
                <span>Page 1 of 1</span>
                <input type="text" class="form-control" style="width:56px;padding:3px 6px;" inputmode="numeric">
                <button type="button" class="btn btn-secondary btn-sm" onclick="void(0)">Go</button>
            </div>
        </div>
        <div style="overflow-x:auto;">
        <table class="data" style="width:100%;">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Domain Name</th>
                    <th>User Name</th>
                    <th>Owner</th>
                    <th>IP Address</th>
                    <th>IPv6</th>
                    <th>Type</th>
                    <th style="text-align:center;">Option</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($domains)): ?>
                <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:20px;">No Record Found</td></tr>
                <?php endif; ?>
                <?php foreach ($domains as $i => $d): ?>
                <tr data-id="<?php echo (int)$d['id']; ?>" data-name="<?php echo htmlspecialchars($d['name']); ?>" data-ip="<?php echo htmlspecialchars($d['ip']); ?>" data-ipv6="<?php echo htmlspecialchars($d['ipv6']); ?>">
                    <td><?php echo $i + 1; ?></td>
                    <td style="font-weight:600;"><?php echo htmlspecialchars($d['name']); ?></td>
                    <td><?php echo htmlspecialchars($_SESSION['panel_user']['username'] ?? 'root'); ?></td>
                    <td>root</td>
                    <td><?php echo htmlspecialchars($d['ip'] ?: $serverIp); ?></td>
                    <td><?php echo $d['ipv6'] !== '' ? htmlspecialchars($d['ipv6']) : '&mdash;'; ?></td>
                    <td><?php echo $d['type'] === 'main' ? 'Primary' : ($d['type'] === 'parked' ? 'Parked' : htmlspecialchars(ucfirst($d['type']))); ?></td>
                    <td style="text-align:center;">
                        <button type="button" class="cip-edit" title="Change IP" onclick="openChangeIp(this)">&#9998;</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<style>
.cip-edit { background:none; border:none; cursor:pointer; font-size:15px; line-height:1; padding:2px 4px; color:var(--accent, #3b5648); }
.cip-edit:hover { opacity:.75; }
</style>

<script>
function openChangeIp(btn) {
    var tr = btn.closest('tr');
    openModal({
        title: 'Change Domain IP — ' + tr.dataset.name,
        fields: [
            { id: 'cip-ip',   label: 'IP Address (IPv4)', type: 'text', value: tr.dataset.ip, placeholder: 'e.g. 108.181.215.151' },
            { id: 'cip-ipv6', label: 'IPv6 Address',      type: 'text', value: tr.dataset.ipv6, placeholder: 'optional' }
        ],
        submit: 'Save',
        onSave: () => apiRequest('/domains/' + tr.dataset.id, 'PUT', {
            ip:   document.getElementById('cip-ip').value.trim(),
            ipv6: document.getElementById('cip-ipv6').value.trim()
        })
    });
    var ipv6 = document.getElementById('cip-ipv6');
    if (ipv6) ipv6.removeAttribute('required');
}
</script>
