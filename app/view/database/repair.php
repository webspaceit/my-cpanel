<?php
$databases = $databases ?? [];
$error = $error ?? null;
include __DIR__ . '/_service.php';
?>
<div class="page-head">
    <div>
        <h1>&#128295; Repair MySQL Database</h1>
    </div>
</div>

<?php if ($error): ?>
<div class="panel dbs-err">
    <div class="panel-body">&#9888;&nbsp; MySQL error: <?php echo e($error); ?></div>
</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">Repair MySQL Database</div>
    <div class="panel-body" style="max-width:600px;">
        <label for="repair-db">MySQL Database</label>
        <select id="repair-db" class="form-control">
            <option value="">Select Database</option>
            <?php foreach ($databases as $name): ?>
            <option value="<?php echo e($name); ?>"><?php echo e($name); ?></option>
            <?php endforeach; ?>
        </select>
        <div style="margin-top:16px;">
            <button type="button" class="btn btn-primary" id="repair-btn" onclick="runRepair()">Repair</button>
        </div>
    </div>
</div>

<div class="panel" id="repair-result" style="display:none;margin-top:18px;">
    <div class="panel-head" id="repair-result-title">Repair Result</div>
    <div class="panel-body" style="padding:0;overflow-x:auto;">
        <table class="data" style="width:100%;">
            <thead><tr><th>Table</th><th>Operation</th><th>Status</th><th>Message</th></tr></thead>
            <tbody id="repair-tbody"></tbody>
        </table>
    </div>
</div>

<script>
async function runRepair() {
    var sel = document.getElementById('repair-db');
    var name = sel.value;
    if (!name) { toast('Select a database.', 'warn'); return; }
    var btn = document.getElementById('repair-btn');
    btn.disabled = true;
    btn.textContent = 'Repairing...';
    try {
        var data = await apiRequest('/database/repair', 'POST', { name: name });
        var rows = data.results || [];
        document.getElementById('repair-result-title').textContent = 'Repair Result - ' + name;
        document.getElementById('repair-tbody').innerHTML = rows.map(function (r) {
            var ok = r.msg_text === 'OK' || r.msg_type === 'status';
            return '<tr>' +
                '<td style="font-size:12px;">' + dbsEsc(r.table) + '</td>' +
                '<td>' + dbsEsc(r.op) + '</td>' +
                '<td><span class="badge ' + (ok ? 'badge-ok' : 'badge-warn') + '">' + dbsEsc(r.msg_type) + '</span></td>' +
                '<td style="font-size:13px;">' + dbsEsc(r.msg_text) + '</td>' +
                '</tr>';
        }).join('') || '<tr><td colspan="4" style="text-align:center;color:var(--muted);padding:16px;">No tables to repair.</td></tr>';
        document.getElementById('repair-result').style.display = 'block';
        toast('Repair finished for "' + name + '".');
    } catch (e) {
        toast(e.message, 'err');
    }
    btn.disabled = false;
    btn.textContent = 'Repair';
}
</script>
