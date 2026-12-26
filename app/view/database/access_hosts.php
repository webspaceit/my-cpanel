<?php
$hosts = $hosts ?? [];
include __DIR__ . '/_service.php';
?>
<div class="page-head">
    <div>
        <h1>&#127760; Additional MySQL Access Hosts</h1>
    </div>
</div>

<div class="panel">
    <div class="panel-head">Additional MySQL Access Hosts</div>
    <div class="panel-body" style="max-width:680px;">
        <label for="ah-hosts">Enter any additional hosts (each on separate line) that you want to allow MySQL databases on this server</label>
        <textarea id="ah-hosts" rows="7" class="form-control" spellcheck="false" placeholder="e.g. 203.0.113.5&#10;db.example.com&#10;%"><?php echo e(implode("\n", $hosts)); ?></textarea>

        <p class="dbs-note">
            <strong>NOTE:</strong> Use one host name, IP address, or <code>%</code> per line.
            Do not add a host that you do not trust. To give a MySQL user remote access from a
            specific host, use <a href="<?php echo $base; ?>/databases/advanced#remote">Remote MySQL Access</a>
            on the Databases page.
        </p>

        <div style="margin-top:18px;">
            <button type="button" class="btn btn-primary" id="ah-save" onclick="ahSave()">Save</button>
        </div>
    </div>
</div>

<script>
async function ahSave() {
    var btn = document.getElementById('ah-save');
    btn.disabled = true;
    try {
        var res = await apiRequest('/database/access-hosts', 'POST', { hosts: document.getElementById('ah-hosts').value });
        if (res && Array.isArray(res.hosts)) {
            document.getElementById('ah-hosts').value = res.hosts.join('\n');
        }
        toast('Additional MySQL access hosts saved.');
    } catch (e) {
        toast(e.message, 'err');
    }
    btn.disabled = false;
}
</script>
