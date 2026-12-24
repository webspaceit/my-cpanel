<div class="page-head">
    <div>
        <h1>&#128274; IP Migration</h1>
    </div>
</div>

<div class="panel">
    <div class="panel-body">
        <div style="display:flex;gap:24px;flex-wrap:wrap;">
            <div style="flex:1;min-width:320px;">
                <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-start;">
                    <label for="ipm-ips" style="width:140px;margin:0;padding-top:8px;font-weight:600;font-size:13px;">Enter the new IPs :</label>
                    <div style="flex:1;min-width:260px;max-width:640px;">
                        <textarea id="ipm-ips" class="form-control" rows="4" placeholder="e.g. 192.168.130.125/25"></textarea>
                        <div style="text-align:center;margin-top:14px;">
                            <button type="button" class="btn btn-primary" id="ipm-submit" onclick="ipMigrationSave()">Submit</button>
                        </div>
                    </div>
                </div>

                <div class="alert alert-warn" style="display:block;margin-top:18px;background:#fff6d6;border:1px solid #f0d58a;color:#6b5312;font-size:13px;">
                    <strong>NOTE :</strong>
                    <ul style="margin:8px 0 0 18px;padding:0;line-height:1.8;">
                        <li>When adding multiple IP addresses, you must use Class C CIDR format.<br>[Valid example: 192.168.130.125/25]</li>
                        <li>IP(s) will be added if it is not present in the IP list.</li>
                        <li>The wizard will update server configuration file and DNS zone files.</li>
                        <li>Update your system startup scripts to reflect the new main IP address. (i.e. '/etc/sysconfig/network-scripts/ifcfg-eth0' or '/etc/network/interfaces') and restart the network.</li>
                    </ul>
                </div>
            </div>

            <div style="width:200px;">
                <table class="data" style="width:100%;">
                    <thead>
                        <tr><th>CIDR Notation</th><th style="text-align:right;">Number of hosts</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ([24 => 256, 25 => 128, 26 => 64, 27 => 32, 28 => 16, 29 => 8, 30 => 4, 31 => 2, 32 => 1] as $bits => $hosts): ?>
                        <tr><td>/<?php echo $bits; ?></td><td style="text-align:right;"><?php echo $hosts; ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
async function ipMigrationSave() {
    var text = document.getElementById('ipm-ips').value.trim();
    if (!text) { toast('Enter the new IP addresses', 'err'); return; }
    var btn = document.getElementById('ipm-submit');
    btn.disabled = true;
    try {
        var r = await apiRequest('/network/ip-migration', 'POST', { ips: text });
        toast(r.message || 'IP migration finished');
        document.getElementById('ipm-ips').value = '';
    } catch (e) {
        toast(e.message, 'err');
    }
    btn.disabled = false;
}
</script>
