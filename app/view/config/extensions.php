<div class="page-head">
    <h1>&#128268; PHP Extensions</h1>
</div>

<div class="grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-icon" style="background:#0088cc;">&#128268;</div>
        <div><div class="stat-value"><?php echo count($extensions); ?></div><div class="stat-label">Loaded Extensions</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#5cb85c;">&#128187;</div>
        <div><div class="stat-value"><?php echo htmlspecialchars(PHP_VERSION); ?></div><div class="stat-label">PHP Version</div></div>
    </div>
</div>

<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>Loaded Extensions (<?php echo count($extensions); ?>)</span>
        <input type="text" id="ext-filter" placeholder="Filter extensions…"
               style="width:240px;" oninput="filterExt(this.value)">
    </div>
    <div class="panel-body">
        <div id="ext-grid" style="display:flex;flex-wrap:wrap;gap:8px;">
            <?php foreach ($extensions as $ext):
                /* Categorise by colour */
                $color = match(true) {
                    in_array($ext, ['pdo','pdo_mysql','pdo_sqlite','mysqli'])     => '#0088cc',
                    in_array($ext, ['openssl','sodium','hash','mcrypt'])          => '#27ae60',
                    in_array($ext, ['curl','sockets','ftp'])                      => '#e67e22',
                    in_array($ext, ['json','xml','simplexml','dom','xmlreader'])  => '#9b59b6',
                    in_array($ext, ['gd','imagick','exif'])                       => '#e17055',
                    in_array($ext, ['mbstring','intl','iconv'])                   => '#16a085',
                    in_array($ext, ['zip','zlib','bz2'])                         => '#f39c12',
                    default                                                       => '#7f8c8d',
                };
            ?>
            <span class="ext-chip" style="background:<?php echo $color; ?>18;color:<?php echo $color; ?>;border:1px solid <?php echo $color; ?>44;">
                <?php echo htmlspecialchars($ext); ?>
            </span>
            <?php endforeach; ?>
        </div>
        <p id="ext-none" style="color:var(--muted);font-size:13px;display:none;margin-top:12px;">No extensions match.</p>
    </div>
</div>

<?php if (!empty($available)): ?>
<div class="panel" style="margin-bottom:20px;">
    <div class="panel-head">&#128268; Manage Extensions</div>
    <div class="panel-body" style="padding:0;">
        <table class="data table-compact">
            <thead><tr><th>Extension</th><th>Status</th><th class="right">Action</th></tr></thead>
            <tbody>
            <?php foreach ($available as $ext): $loaded = extension_loaded($ext); ?>
                <tr>
                    <td class="mono"><strong><?php echo e($ext); ?></strong></td>
                    <td><?php echo $loaded ? '<span class="badge badge-ok">Loaded</span>' : '<span class="badge badge-warn">Disabled</span>'; ?></td>
                    <td class="right"><button class="btn <?php echo $loaded ? 'btn-secondary' : 'btn-primary'; ?> btn-sm" onclick="toggleExt('<?php echo e($ext); ?>', <?php echo $loaded ? 'false' : 'true'; ?>, this)"><?php echo $loaded ? 'Disable' : 'Enable'; ?></button></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Extension detail lookup -->
<div class="panel">
    <div class="panel-head">Extension Details</div>
    <div class="panel-body" style="max-width:480px;">
        <label for="ext-detail-select">Select Extension</label>
        <div style="display:flex;gap:8px;">
            <select id="ext-detail-select" style="flex:1;">
                <?php foreach ($extensions as $ext): ?>
                <option value="<?php echo htmlspecialchars($ext,ENT_QUOTES); ?>"><?php echo htmlspecialchars($ext); ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary" onclick="showExtDetail()">View</button>
        </div>
        <div id="ext-detail" style="margin-top:14px;display:none;">
            <table class="data" id="ext-detail-table"></table>
        </div>
    </div>
</div>

<style>
.ext-chip {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-family: monospace;
    font-weight: 600;
    cursor: default;
}
</style>

<script>
function filterExt(q) {
    q = q.toLowerCase();
    let shown = 0;
    document.querySelectorAll('.ext-chip').forEach(el => {
        const match = el.textContent.toLowerCase().includes(q);
        el.style.display = match ? '' : 'none';
        if (match) shown++;
    });
    document.getElementById('ext-none').style.display = shown ? 'none' : 'block';
}

function toggleExt(ext, enable, btn) {
    if (!confirm((enable ? 'Enable ' : 'Disable ') + ext + '? PHP-FPM will reload.')) return;
    btn.disabled = true;
    apiRequest('/config/php-extension', 'POST', {ext: ext, action: enable ? 'enable' : 'disable'})
        .then(r => { toast(r.message || 'Done'); setTimeout(() => location.reload(), 700); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
function showExtDetail() {
    const name = document.getElementById('ext-detail-select').value;
    const detail = document.getElementById('ext-detail');
    const table  = document.getElementById('ext-detail-table');

    /* Use phpinfo data via a simple fetch with ?ext= */
    const funcs = [];
    /* We can get extension functions client-side using a known list approach
       Instead just show the extension version if available */
    table.innerHTML = `
        <thead><tr><th>Property</th><th>Value</th></tr></thead>
        <tbody>
            <tr><td>Extension Name</td><td><strong>${name}</strong></td></tr>
            <tr><td>Loaded</td><td><span class="badge badge-ok">Yes</span></td></tr>
            <tr><td>PHP Version</td><td><?php echo htmlspecialchars(PHP_VERSION); ?></td></tr>
        </tbody>`;
    detail.style.display = 'block';
}
</script>
