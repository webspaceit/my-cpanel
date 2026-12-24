<?php
$ips   = $ips ?? [];
$title = $title ?? 'IP List';
$mode  = $mode ?? 'all';
$total = count($ips);
$fmtDate = function ($ts) {
    return date('F j, Y, g:i a', (int)$ts);
};
?>
<div class="page-head">
    <div>
        <h1>&#128203; <?php echo htmlspecialchars($title); ?></h1>
    </div>
    <button type="button" class="btn btn-primary" id="add_allips" onclick="ipRebuildPool()">Add all IPs to System</button>
</div>

<div class="panel">
    <div class="panel-body">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:12px;font-size:13px;">
            <div style="display:flex;align-items:center;gap:8px;">
                <span>Entries Per Page</span>
                <select id="ipl-perpage" class="form-control" style="width:auto;padding:2px 26px 2px 8px;font-size:12px;">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50" selected>50</option>
                    <option value="100">100</option>
                </select>
                <span>Results Found : <span id="ipl-found"><?php echo $total; ?></span></span>
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
                <span id="ipl-pageinfo">Page 1 of 1</span>
                <input type="text" id="ipl-jump" class="form-control" style="width:56px;padding:3px 6px;" inputmode="numeric">
                <button type="button" class="btn btn-secondary btn-sm" onclick="iplGo()">Go</button>
            </div>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
            <button type="button" class="btn btn-danger btn-sm" id="ipl-del" disabled onclick="iplDeleteSelected()">Delete Selected</button>
        </div>

        <div style="overflow-x:auto;">
        <table class="data" id="ipl-table" style="width:100%;">
            <thead>
                <tr>
                    <th style="width:26px;"><input type="checkbox" id="ipl-all" onclick="iplToggleAll(this)" style="width:auto;margin:0;"></th>
                    <th>ID</th>
                    <th>IP Address</th>
                    <th>Type</th>
                    <th>IP Type</th>
                    <th>Users</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Options</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($ips)): ?>
                <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:20px;">No Record Found</td></tr>
                <?php endif; ?>
                <?php foreach ($ips as $r): ?>
                <tr class="ipl-row" data-id="<?php echo e($r['id']); ?>" data-ip="<?php echo e($r['ip']); ?>" data-dedicated="<?php echo $r['ip_type'] === 'Dedicated' ? '1' : '0'; ?>" data-status="<?php echo $r['status'] ? '1' : '0'; ?>" data-reserved="<?php echo $r['reserved'] ? '1' : '0'; ?>">
                    <td><input type="checkbox" class="ipl-check" onclick="iplSyncDel()" style="width:auto;margin:0;"></td>
                    <td><?php echo e($r['id']); ?></td>
                    <td style="font-weight:600;"><?php echo e($r['ip']); ?></td>
                    <td><?php echo e($r['type']); ?></td>
                    <td><?php echo e($r['ip_type']); ?></td>
                    <td><?php echo $r['users'] ? e(implode(', ', $r['users'])) : '&mdash;'; ?></td>
                    <td>
                        <button type="button" class="ip-status <?php echo $r['status'] ? 'on' : 'off'; ?>" title="Toggle status" onclick="ipToggle(this,'status')"><?php echo $r['status'] ? 'ON' : 'OFF'; ?></button>
                    </td>
                    <td style="white-space:nowrap;"><?php echo e($fmtDate($r['created'])); ?></td>
                    <td style="white-space:nowrap;">
                        <button type="button" class="ipl-icon <?php echo $r['reserved'] ? 'locked' : ''; ?>" title="<?php echo $r['reserved'] ? 'Unlock IP' : 'Lock IP'; ?>" onclick="ipToggle(this,'reserved')"><?php echo $r['reserved'] ? '&#128274;' : '&#128275;'; ?></button>
                        <button type="button" class="ipl-icon" title="Edit IP" onclick="ipEdit(this)">&#9998;</button>
                        <button type="button" class="ipl-icon ipl-trash" title="Delete IP" onclick="ipDelete(this)">&#128465;</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:12px;font-size:13px;">
            <div style="display:flex;align-items:center;gap:8px;">
                <span>Entries Per Page</span>
                <select id="ipl-perpage2" class="form-control" style="width:auto;padding:2px 26px 2px 8px;font-size:12px;">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50" selected>50</option>
                    <option value="100">100</option>
                </select>
                <span>Results Found : <span id="ipl-found2"><?php echo $total; ?></span></span>
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
                <span id="ipl-pageinfo2">Page 1 of 1</span>
                <input type="text" id="ipl-jump2" class="form-control" style="width:56px;padding:3px 6px;" inputmode="numeric">
                <button type="button" class="btn btn-secondary btn-sm" onclick="iplGo()">Go</button>
            </div>
        </div>
    </div>
</div>

<style>
.ip-status { border:none; border-radius:12px; padding:2px 10px; font-size:11px; font-weight:700; color:#fff; cursor:pointer; min-width:46px; }
.ip-status.on  { background:#2e9e4f; }
.ip-status.on::after  { content:" \25CF"; }
.ip-status.off { background:#9aa39c; }
.ip-status.off::after { content:" \25CB"; }
.ipl-icon { background:none; border:none; cursor:pointer; font-size:15px; line-height:1; padding:2px 4px; color:var(--accent, #3b5648); }
.ipl-icon:hover { opacity:.75; }
.ipl-icon.locked { color:#b8862f; }
.ipl-trash { color:#c0392b; }
</style>

<script>
function iplRows() {
    var t = document.getElementById('ipl-table');
    return t ? Array.prototype.slice.call(t.querySelectorAll('tbody tr.ipl-row')) : [];
}
var iplPage = 1;
function iplRender() {
    var per = document.getElementById('ipl-perpage');
    if (!per) return;
    var pp = parseInt(per.value, 10) || 50;
    var rows = iplRows();
    var tp = Math.max(1, Math.ceil(rows.length / pp));
    if (iplPage > tp) iplPage = tp;
    if (iplPage < 1) iplPage = 1;
    rows.forEach(function (r, i) {
        r.style.display = (i >= (iplPage - 1) * pp && i < iplPage * pp) ? '' : 'none';
    });
    ['ipl-pageinfo', 'ipl-pageinfo2'].forEach(function (id) { var el = document.getElementById(id); if (el) el.textContent = 'Page ' + iplPage + ' of ' + tp; });
    ['ipl-found', 'ipl-found2'].forEach(function (id) { var el = document.getElementById(id); if (el) el.textContent = rows.length; });
    iplSyncDel();
}
function iplGo() {
    var j = document.getElementById('ipl-jump');
    var v = parseInt(j ? j.value : '', 10);
    var per = document.getElementById('ipl-perpage');
    var tp = Math.max(1, Math.ceil(iplRows().length / (parseInt(per.value, 10) || 50)));
    if (v && v >= 1 && v <= tp) { iplPage = v; iplRender(); }
    if (j) j.value = '';
}
function iplToggleAll(cb) {
    iplRows().forEach(function (r) { if (r.style.display !== 'none') r.querySelector('.ipl-check').checked = cb.checked; });
    iplSyncDel();
}
function iplSyncDel() {
    var btn = document.getElementById('ipl-del');
    if (!btn) return;
    btn.disabled = !iplRows().some(function (r) { return r.style.display !== 'none' && r.querySelector('.ipl-check').checked; });
}
async function iplDeleteSelected() {
    var rows = iplRows().filter(function (r) { return r.style.display !== 'none' && r.querySelector('.ipl-check').checked; });
    if (!rows.length) return;
    if (!(await confirmDialog('Delete ' + rows.length + ' selected IP address(es)?'))) return;
    var failed = 0;
    for (var i = 0; i < rows.length; i++) {
        try {
            await apiRequest('/network/ips/' + rows[i].dataset.id, 'DELETE');
            rows[i].remove();
        } catch (e) { failed++; toast(e.message, 'err'); }
    }
    if (!failed) toast('Selected IP addresses deleted');
    iplRender();
}
async function ipDelete(btn) {
    var tr = btn.closest('tr');
    if (!(await confirmDialog('Delete IP address ' + tr.dataset.ip + '?'))) return;
    try {
        await apiRequest('/network/ips/' + tr.dataset.id, 'DELETE');
        toast('IP address deleted');
        tr.remove();
    } catch (e) { toast(e.message, 'err'); }
    iplRender();
}
function ipToggle(btn, key) {
    var tr = btn.closest('tr');
    apiRequest('/network/ips/' + tr.dataset.id + '/toggle', 'POST', { key: key }).then(function (r) {
        if (key === 'status') {
            var on = !!r.value;
            tr.dataset.status = on ? '1' : '0';
            btn.classList.toggle('on', on);
            btn.classList.toggle('off', !on);
            btn.textContent = on ? 'ON' : 'OFF';
            toast('IP status changed');
        } else {
            var locked = !!r.value;
            tr.dataset.reserved = locked ? '1' : '0';
            btn.classList.toggle('locked', locked);
            btn.innerHTML = locked ? '&#128274;' : '&#128275;';
            btn.title = locked ? 'Unlock IP' : 'Lock IP';
            toast(locked ? 'IP address locked' : 'IP address unlocked');
        }
    }).catch(function (e) { toast(e.message, 'err'); });
}
function ipEdit(btn) {
    var tr = btn.closest('tr');
    openModal({
        title: 'Edit IP Address — ' + tr.dataset.ip,
        fields: [
            { id: 'ipe-type', label: 'IP Type', type: 'select', options: [
                { value: 'shared', label: 'Shared' },
                { value: 'dedicated', label: 'Dedicated' }
            ] }
        ],
        submit: 'Save',
        onSave: () => apiRequest('/network/ips/' + tr.dataset.id, 'POST', {
            dedicated: document.getElementById('ipe-type').value === 'dedicated',
            reserved: tr.dataset.reserved === '1',
            status: tr.dataset.status === '1'
        })
    });
    document.getElementById('ipe-type').value = tr.dataset.dedicated === '1' ? 'dedicated' : 'shared';
}
function ipRebuildPool() {
    apiRequest('/network/rebuild-pool', 'POST', {}).then(function (r) {
        toast(r.message || 'IP pool rebuilt');
        setTimeout(function () { location.href = window.BASE_URL + '/network/ips'; }, 500);
    }).catch(function (e) { toast(e.message, 'err'); });
}
(function () {
    var per = document.getElementById('ipl-perpage');
    var per2 = document.getElementById('ipl-perpage2');
    if (per) per.addEventListener('change', function () { if (per2) per2.value = per.value; iplPage = 1; iplRender(); });
    if (per2) per2.addEventListener('change', function () { if (per) per.value = per2.value; iplPage = 1; iplRender(); });
    var j = document.getElementById('ipl-jump');
    if (j) j.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); iplGo(); } });
    iplRender();
})();
</script>
