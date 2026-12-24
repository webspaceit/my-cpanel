<div class="page-head">
    <div>
        <h1>&#128203; Add IP</h1>
    </div>
    <span class="pc-info" title="Add an IPv4 or IPv6 address to the panel IP pool. You can add a single address, an IP range or many addresses at once.">i</span>
</div>

<div class="panel">
    <div class="panel-body">
        <div id="addip-tabs" style="display:flex;gap:0;border-bottom:1px solid var(--border);margin-bottom:18px;">
            <button type="button" class="addip-tab active" data-family="ipv4" onclick="addIpTab(this)">IPv4</button>
            <button type="button" class="addip-tab" data-family="ipv6" onclick="addIpTab(this)">IPv6</button>
        </div>

        <div style="display:flex;gap:24px;flex-wrap:wrap;">
            <div style="width:120px;font-weight:600;font-size:13px;">Enter IP <span class="pc-info" title="Enter the IP address and click the blue plus button to add more addresses.">i</span></div>
            <div style="flex:1;min-width:280px;max-width:720px;">
                <label style="margin-top:0;">IP Address :</label>
                <div id="addip-list">
                    <div class="addip-row" style="display:flex;gap:8px;margin-bottom:8px;">
                        <input type="text" class="form-control addip-input" placeholder="e.g. 192.168.1.10">
                        <button type="button" class="btn btn-primary btn-sm" title="Add another IP address" onclick="addIpMore(this)">+</button>
                    </div>
                </div>
            </div>
        </div>

        <div style="display:flex;gap:24px;flex-wrap:wrap;margin-top:14px;">
            <div style="width:120px;font-weight:600;font-size:13px;padding-top:24px;">IP Range</div>
            <div style="flex:1;min-width:280px;max-width:720px;display:flex;gap:16px;flex-wrap:wrap;">
                <div style="flex:1;min-width:180px;">
                    <label style="margin-top:0;">First IP</label>
                    <input type="text" id="addip-first" class="form-control" placeholder="e.g. 192.168.1.10">
                </div>
                <div style="flex:1;min-width:180px;">
                    <label style="margin-top:0;">Last IP</label>
                    <input type="text" id="addip-last" class="form-control" placeholder="e.g. 192.168.1.20">
                </div>
            </div>
        </div>

        <div style="display:flex;gap:24px;flex-wrap:wrap;margin-top:14px;">
            <div style="width:120px;font-weight:600;font-size:13px;padding-top:24px;">Netmask</div>
            <div style="flex:1;min-width:280px;max-width:720px;">
                <label style="margin-top:0;">&nbsp;</label>
                <input type="text" id="addip-netmask" class="form-control" placeholder="255.255.255.0" style="max-width:360px;">
            </div>
        </div>

        <div style="display:flex;gap:24px;flex-wrap:wrap;margin-top:14px;">
            <div style="width:120px;font-weight:600;font-size:13px;padding-top:24px;">Type</div>
            <div style="flex:1;min-width:280px;max-width:720px;">
                <label style="margin-top:0;">&nbsp;</label>
                <select id="addip-type" class="form-control" style="max-width:360px;">
                    <option value="dedicated" selected>Dedicated</option>
                    <option value="shared">Shared</option>
                </select>
            </div>
        </div>

        <div style="display:flex;gap:24px;flex-wrap:wrap;margin-top:14px;">
            <div style="width:120px;font-weight:600;font-size:13px;padding-top:4px;">Status <span class="pc-info" title="Disabled IP addresses are not used for new domains.">i</span></div>
            <div style="flex:1;min-width:280px;max-width:720px;">
                <button type="button" id="addip-status" class="ip-status on" onclick="addIpToggleStatus()">ON</button>
            </div>
        </div>

        <div style="text-align:center;margin-top:22px;">
            <button type="button" class="btn btn-primary" id="addip-submit" onclick="addIpSave()">Add IP Address(s)</button>
        </div>
    </div>
</div>

<style>
.addip-tab { background:none; border:1px solid transparent; border-bottom:none; padding:8px 20px; font-size:13px; cursor:pointer; color:var(--muted); border-radius:6px 6px 0 0; }
.addip-tab.active { border-color:var(--border); background:#f4f8ff; color:#1a73e8; font-weight:600; }
.ip-status { border:none; border-radius:12px; padding:2px 10px; font-size:11px; font-weight:700; color:#fff; cursor:pointer; min-width:46px; }
.ip-status.on  { background:#2e9e4f; }
.ip-status.on::after  { content:" \25CF"; }
.ip-status.off { background:#9aa39c; }
.ip-status.off::after { content:" \25CB"; }
</style>

<script>
var addIpFamily = 'ipv4';
var addIpStatusOn = true;

function addIpTab(btn) {
    addIpFamily = btn.dataset.family;
    document.querySelectorAll('.addip-tab').forEach(function (b) { b.classList.toggle('active', b === btn); });
    var ph = addIpFamily === 'ipv6' ? 'e.g. 2001:db8::1' : 'e.g. 192.168.1.10';
    document.querySelectorAll('.addip-input').forEach(function (i) { i.placeholder = ph; });
    document.getElementById('addip-first').placeholder = addIpFamily === 'ipv6' ? '' : 'e.g. 192.168.1.10';
    document.getElementById('addip-last').placeholder = addIpFamily === 'ipv6' ? '' : 'e.g. 192.168.1.20';
    document.getElementById('addip-netmask').disabled = addIpFamily === 'ipv6';
}
function addIpMore(btn) {
    var row = btn.closest('.addip-row');
    var copy = document.createElement('div');
    copy.className = 'addip-row';
    copy.style.cssText = 'display:flex;gap:8px;margin-bottom:8px;';
    copy.innerHTML = '<input type="text" class="form-control addip-input" placeholder="' + (addIpFamily === 'ipv6' ? 'e.g. 2001:db8::1' : 'e.g. 192.168.1.10') + '">' +
        '<button type="button" class="btn btn-danger btn-sm" title="Remove this address" onclick="this.closest(\'.addip-row\').remove()">&times;</button>';
    row.parentNode.appendChild(copy);
    copy.querySelector('input').focus();
}
function addIpToggleStatus() {
    addIpStatusOn = !addIpStatusOn;
    var b = document.getElementById('addip-status');
    b.classList.toggle('on', addIpStatusOn);
    b.classList.toggle('off', !addIpStatusOn);
    b.textContent = addIpStatusOn ? 'ON' : 'OFF';
}
function ipv4ToLong(s) {
    var p = s.split('.');
    if (p.length !== 4) return null;
    var n = 0;
    for (var i = 0; i < 4; i++) {
        if (!/^\d{1,3}$/.test(p[i])) return null;
        var v = parseInt(p[i], 10);
        if (v < 0 || v > 255) return null;
        n = n * 256 + v;
    }
    return n;
}
function longToIpv4(n) {
    return [(n >>> 24) & 255, (n >>> 16) & 255, (n >>> 8) & 255, n & 255].join('.');
}
async function addIpSave() {
    var ips = [];
    document.querySelectorAll('.addip-input').forEach(function (i) { if (i.value.trim()) ips.push(i.value.trim()); });

    var first = document.getElementById('addip-first').value.trim();
    var last  = document.getElementById('addip-last').value.trim();
    if (first || last) {
        if (!first || !last) { toast('Enter both the First IP and the Last IP', 'err'); return; }
        if (addIpFamily === 'ipv6') { toast('IP ranges are only supported for IPv4', 'err'); return; }
        var a = ipv4ToLong(first), b = ipv4ToLong(last);
        if (a === null || b === null) { toast('Enter valid IPv4 addresses for the range', 'err'); return; }
        if (b < a) { toast('The Last IP must be greater than or equal to the First IP', 'err'); return; }
        if (b - a + 1 > 256) { toast('The IP range is too large (maximum 256 addresses)', 'err'); return; }
        for (var n = a; n <= b; n++) ips.push(longToIpv4(n));
    }

    if (!ips.length) { toast('Enter at least one IP address', 'err'); return; }
    var btn = document.getElementById('addip-submit');
    btn.disabled = true;
    var ok = 0, lastErr = '';
    for (var i = 0; i < ips.length; i++) {
        try {
            await apiRequest('/network/ips', 'POST', {
                ip: ips[i],
                dedicated: document.getElementById('addip-type').value === 'dedicated',
                reserved: false,
                status: addIpStatusOn
            });
            ok++;
        } catch (e) { lastErr = e.message || 'Invalid IP address'; }
    }
    btn.disabled = false;
    if (ok === 0) { toast(lastErr || 'No IP address was added', 'err'); return; }
    toast(ok + ' IP address(es) added' + (lastErr ? '; some failed: ' + lastErr : ''));
    setTimeout(function () { location.href = window.BASE_URL + '/network/ips'; }, 600);
}
</script>
