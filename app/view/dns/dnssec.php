<div class="page-head">
    <h1>&#128274; DNSSEC</h1>
    <a class="btn btn-secondary" href="<?php echo $base; ?>/dns">DNS Zones</a>
</div>

<?php if (empty($caps['binaries']['dnssec-keygen'])): ?>
<div class="alert">
    BIND DNSSEC tools are not installed. Install <code>bind9 bind9utils</code> and configure the panel include (the Ubuntu installer does both).
</div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head">&#128274; Zone signing</div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($zones)): ?>
            <div class="empty-state">No DNS zones. Add a domain first.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Domain</th><th>Status</th><th>DS record (for the registrar)</th><th class="right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($zones as $z): $s = $status[$z['domain']] ?? ['signed'=>false,'ds'=>'', 'available'=>false]; ?>
                <tr>
                    <td><strong><?php echo e($z['domain']); ?></strong></td>
                    <td><?php echo !empty($s['signed']) ? '<span class="status-dot up"></span>Signed' : '<span class="status-dot"></span>Unsigned'; ?></td>
                    <td>
                        <?php if (!empty($s['ds'])): ?>
                            <div class="mono" style="font-size:11.5px;word-break:break-all;max-width:520px;"><?php echo e($s['ds']); ?></div>
                        <?php else: ?>
                            <span class="muted">Enable DNSSEC to generate a DS record.</span>
                        <?php endif; ?>
                    </td>
                    <td class="right" style="white-space:nowrap;">
                        <?php if (!empty($s['signed'])): ?>
                            <button class="btn btn-secondary btn-sm" onclick="dnssec('<?php echo e($z['domain']); ?>','disable',this)">Disable</button>
                        <?php else: ?>
                            <button class="btn btn-primary btn-sm" onclick="dnssec('<?php echo e($z['domain']); ?>','enable',this)">Enable</button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<div class="panel mt">
    <div class="panel-head">&#9432; How to publish DNSSEC</div>
    <div class="panel-body" style="font-size:13px;line-height:1.8;color:var(--muted);">
        <p>1. Enable DNSSEC here. The panel creates a KSK and ZSK, signs the zone and reloads BIND.</p>
        <p>2. Copy the DS record shown above into the DS field at your domain registrar.</p>
        <p>3. Wait for the registry to publish it (<code>dig +dnssec</code>). Once the DS is live, validators can verify your zone.</p>
        <p>Changing a DNS record automatically re-signs the zone.</p>
    </div>
</div>

<script>
async function dnssec(domain, action, btn) {
    if (action === 'disable' && !(await confirmDialog('Disable DNSSEC for ' + domain + '? Remove the DS record at your registrar first.'))) return;
    btn.disabled = true;
    const label = btn.textContent;
    btn.textContent = 'Working…';
    apiRequest('/dns/dnssec', 'POST', {domain: domain, action: action})
        .then(r => {
            if (r.ds) {
                toast('DS record:\n\n' + r.ds + '\n\nAdd this at your registrar.', 'ok');
                setTimeout(() => location.reload(), 8000);
            } else {
                toast(r.message || 'Done');
                setTimeout(() => location.reload(), 800);
            }
        })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; btn.textContent = label; });
}
</script>
