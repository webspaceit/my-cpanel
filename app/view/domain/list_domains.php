<?php
$domains  = $domains ?? [];
$addLabel  = $addLabel ?? '';
$addHref   = $addHref ?? '';
$addAction = $addAction ?? '';
$userName  = $_SESSION['panel_user']['username'] ?? 'root';
$serverIp  = $_SERVER['SERVER_ADDR'] ?? '127.0.0.1';
$isAliasPage = stripos((string)($pageTitle ?? ''), 'Alias') !== false;
$total = count($domains);
?>
<div class="page-head">
    <div>
        <h1>&#128203; Domain List</h1>
    </div>
    <?php if ($addAction !== ''): ?>
    <button class="btn btn-success" onclick="<?php echo htmlspecialchars($addAction); ?>()"><?php echo htmlspecialchars($addLabel); ?></button>
    <?php elseif ($addLabel !== ''): ?>
    <a class="btn btn-success" href="<?php echo $base . htmlspecialchars($addHref); ?>"><?php echo htmlspecialchars($addLabel); ?></a>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-body">
        <div style="font-weight:600;font-size:14px;margin-bottom:14px;">Total Domains: <span><?php echo $total; ?></span></div>
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
            <div style="display:flex;align-items:center;gap:8px;font-size:13px;">
                <span>Entries Per Page</span>
                <select id="dl-perpage" class="form-control" style="width:auto;padding:2px 26px 2px 8px;font-size:12px;">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50" selected>50</option>
                    <option value="100">100</option>
                    <option value="500">500</option>
                </select>
                <span>Results Found : <span id="dl-found"><?php echo $total; ?></span></span>
            </div>
            <div style="display:flex;align-items:center;gap:8px;font-size:13px;">
                <span id="dl-pageinfo">Page 1 of 1</span>
                <input type="text" id="dl-jump" class="form-control" style="width:56px;padding:3px 6px;" inputmode="numeric">
                <button type="button" class="btn btn-secondary btn-sm" onclick="dlGo()">Go</button>
            </div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
            <button type="button" class="btn btn-danger btn-sm" id="dl-del" disabled onclick="dlDeleteSelected()">Delete Selected</button>
            <button type="button" class="btn btn-primary btn-sm" onclick="dlExportCsv()">Export CSV</button>
        </div>
        <div style="overflow-x:auto;">
        <table class="data dl-table" id="dl-table" style="width:100%;">
            <thead>
                <tr>
                    <th style="width:26px;"><input type="checkbox" id="dl-all" onclick="dlToggleAll(this)" style="width:auto;margin:0;"></th>
                    <th>#</th>
                    <th>Domain Name &#8645;</th>
                    <th>Login</th>
                    <th>User Name</th>
                    <th>Owner</th>
                    <th>IP Address</th>
                    <th>Path</th>
                    <th>Type</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($domains)): ?>
                <tr><td colspan="10" style="text-align:center;color:var(--muted);padding:20px;">No Record Found</td></tr>
                <?php endif; ?>
                <?php foreach ($domains as $i => $d):
                    $typeLabel = $d['type'] === 'main' ? 'Primary'
                        : ($d['type'] === 'parked' ? ($isAliasPage ? 'Alias' : 'Parked')
                        : ucfirst($d['type']));
                    $ip = $d['ip'] ?: $serverIp;
                ?>
                <tr class="dl-row" data-id="<?php echo (int)$d['id']; ?>" data-name="<?php echo htmlspecialchars($d['name']); ?>">
                    <td><input type="checkbox" class="dl-check" onclick="dlSyncDel()" style="width:auto;margin:0;"></td>
                    <td class="dl-num"><?php echo $i + 1; ?></td>
                    <td style="font-weight:600;"><?php echo htmlspecialchars($d['name']); ?></td>
                    <td><a href="http://<?php echo htmlspecialchars($d['name']); ?>" target="_blank" rel="noopener" style="white-space:nowrap;font-size:12.5px;">&#127760; Enduser Panel</a></td>
                    <td><?php echo htmlspecialchars($userName); ?></td>
                    <td>root</td>
                    <td><?php echo htmlspecialchars($ip); ?></td>
                    <td><code style="font-size:12px;"><?php echo htmlspecialchars($d['document_root']); ?></code></td>
                    <td><?php echo htmlspecialchars($typeLabel); ?></td>
                    <td style="text-align:center;width:34px;">
                        <?php if ($d['type'] !== 'main'): ?>
                        <button type="button" class="dl-icon-btn dl-trash" title="Delete" onclick="dlDeleteRow(this)">&#128465;</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<style>
.dl-icon-btn { background:none; border:none; cursor:pointer; font-size:15px; line-height:1; padding:2px 4px; color:#c0392b; }
.dl-icon-btn:hover { opacity:.75; }
</style>

<script>
function dlRows() {
    var t = document.getElementById('dl-table');
    return t ? Array.prototype.slice.call(t.querySelectorAll('tbody tr.dl-row')) : [];
}
var dlPage = 1;
function dlPages() {
    var per = document.getElementById('dl-perpage');
    return Math.max(1, Math.ceil(dlRows().length / parseInt(per.value, 10)));
}
function dlRender() {
    var per = document.getElementById('dl-perpage');
    if (!per) return;
    var pp = parseInt(per.value, 10) || 50;
    var rows = dlRows();
    var tp = Math.max(1, Math.ceil(rows.length / pp));
    if (dlPage > tp) dlPage = tp;
    if (dlPage < 1) dlPage = 1;
    rows.forEach(function (r, i) {
        r.style.display = (i >= (dlPage - 1) * pp && i < dlPage * pp) ? '' : 'none';
        var num = r.querySelector('.dl-num');
        if (num) num.textContent = i + 1;
    });
    var info = document.getElementById('dl-pageinfo');
    if (info) info.textContent = 'Page ' + dlPage + ' of ' + tp;
    var found = document.getElementById('dl-found');
    if (found) found.textContent = rows.length;
    dlSyncDel();
}
function dlGo() {
    var j = document.getElementById('dl-jump');
    var v = parseInt(j ? j.value : '', 10);
    if (v && v >= 1 && v <= dlPages()) { dlPage = v; dlRender(); }
    if (j) j.value = '';
}
function dlToggleAll(cb) {
    dlRows().forEach(function (r) { if (r.style.display !== 'none') r.querySelector('.dl-check').checked = cb.checked; });
    dlSyncDel();
}
function dlSyncDel() {
    var btn = document.getElementById('dl-del');
    if (!btn) return;
    var any = dlRows().some(function (r) { return r.style.display !== 'none' && r.querySelector('.dl-check').checked; });
    btn.disabled = !any;
}
function dlDeleteRows(rows) {
    return Promise.all(rows.map(function (r) {
        return apiRequest('/domains/' + r.dataset.id, 'DELETE').then(function () { r.remove(); });
    }));
}
async function dlDeleteSelected() {
    var rows = dlRows().filter(function (r) { return r.style.display !== 'none' && r.querySelector('.dl-check').checked; });
    if (!rows.length) return;
    if (!(await confirmDialog('Delete ' + rows.length + ' selected domain(s)? This cannot be undone.'))) return;
    try {
        await dlDeleteRows(rows);
        toast('Selected domains deleted');
    } catch (e) { toast(e.message, 'err'); }
    dlRender();
}
async function dlDeleteRow(btn) {
    var tr = btn.closest('tr');
    if (!(await confirmDialog('Delete domain "' + tr.dataset.name + '"? This cannot be undone.'))) return;
    try {
        await apiRequest('/domains/' + tr.dataset.id, 'DELETE');
        toast('Domain deleted');
        tr.remove();
    } catch (e) { toast(e.message, 'err'); }
    dlRender();
}
function dlExportCsv() {
    var rows = dlRows();
    var lines = [['#', 'Domain Name', 'Login', 'User Name', 'Owner', 'IP Address', 'Path', 'Type']];
    rows.forEach(function (r, i) {
        var c = r.querySelectorAll('td');
        lines.push([i + 1, r.dataset.name, 'Enduser Panel', c[4].textContent.trim(), c[5].textContent.trim(), c[6].textContent.trim(), c[7].textContent.trim(), c[8].textContent.trim()]);
    });
    var csv = lines.map(function (l) {
        return l.map(function (v) { v = String(v); return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; }).join(',');
    }).join('\r\n');
    var a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' }));
    a.download = 'domains.csv';
    document.body.appendChild(a);
    a.click();
    setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 500);
}
(function () {
    var per = document.getElementById('dl-perpage');
    if (per) per.addEventListener('change', function () { dlPage = 1; dlRender(); });
    var j = document.getElementById('dl-jump');
    if (j) j.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); dlGo(); } });
    dlRender();
})();

function openAddAddonDomain() {
    openModal({
        title: 'Add Addon Domain',
        fields: [
            { id: 'addon-name', label: 'Domain Name',   type: 'text', placeholder: 'e.g. mysite.com'    },
            { id: 'addon-root', label: 'Document Root', type: 'text', placeholder: 'auto if blank'    }
        ],
        submit: 'Add Addon Domain',
        onSave: () => apiRequest('/domains', 'POST', {
            name:          document.getElementById('addon-name').value.trim(),
            type:          'addon',
            document_root: document.getElementById('addon-root').value.trim(),
            auto_ssl:      document.getElementById('addon-ssl').checked ? 1 : 0,
            enabled: 1
        })
    });
    document.getElementById('addon-root').removeAttribute('required');

    const sslWrap = document.createElement('div');
    sslWrap.className = 'fm-field';
    sslWrap.innerHTML = '<label style="display:flex;align-items:center;gap:8px;font-weight:400;cursor:pointer;margin:0;"><input type="checkbox" id="addon-ssl" checked style="width:auto;margin:0;accent-color:var(--accent, #3b5648);"> Issue SSL certificate (Let\'s Encrypt)</label>';
    document.getElementById('modal-fields').appendChild(sslWrap);
}
</script>
