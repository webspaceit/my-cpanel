<?php
$resellers = $resellers ?? [];
$accountsByOwner = $accountsByOwner ?? [];
$privileges = $privileges ?? [];
$meta = $meta ?? [];
$ips = $ips ?? [];
$usage = $usage ?? [];
$allUsers = $allUsers ?? [];
$isAdmin = $isAdmin ?? false;
?>
<div class="page-head" id="email-all">
    <div>
        <h1>&#128101; Resellers</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Manage reseller accounts, privileges, IP delegation and ownership.</p>
    </div>
    <?php if ($isAdmin): ?>
    <button class="btn btn-success" onclick="openEmailAll()">Email All Resellers</button>
    <?php endif; ?>
</div>

<?php if ($isAdmin): ?>
<!-- Server IPs -->
<div class="panel" id="ip-pool">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <strong>Server IP Pool</strong>
        <button class="btn btn-success btn-sm" onclick="openAddIp()">+ Add IP</button>
    </div>
    <div class="panel-body">
        <div id="ip-list" style="display:flex;flex-wrap:wrap;gap:6px;">
            <?php foreach ($ips as $ip): ?>
                <span class="av-chip"><?php echo htmlspecialchars($ip); ?> <button style="border:none;background:none;cursor:pointer;color:#a2484f;" onclick="deleteIp('<?php echo htmlspecialchars($ip, ENT_QUOTES); ?>')">&times;</button></span>
            <?php endforeach; ?>
            <?php if (empty($ips)): ?><span style="color:var(--muted);">No IPs added yet.</span><?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- List Resellers -->
<div class="panel" style="margin-top:16px;" id="list-resellers">
    <div class="panel-head"><strong>List Resellers</strong></div>
    <div class="panel-body" style="padding:0;">
        <table class="data" id="reseller-table">
            <thead>
                <tr>
                    <th>ID</th><th>Username</th><th>Full Name</th><th>Email</th><th>Customers</th><th>Shared IP</th><th>Privilege Set</th><th>Resource Usage</th>
                    <?php if ($isAdmin): ?><th style="text-align:right;">Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody id="reseller-list">
                <?php foreach ($resellers as $r): $rid=(int)$r['id']; $u=$usage[$rid] ?? []; ?>
                <tr data-id="<?php echo $rid; ?>">
                    <td><?php echo $rid; ?></td>
                    <td><?php echo htmlspecialchars($r['username']); ?></td>
                    <td><?php echo htmlspecialchars($r['full_name'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($r['email'] ?? ''); ?></td>
                    <td><?php echo (int)($u['customers'] ?? 0); ?></td>
                    <td><?php echo htmlspecialchars($u['shared_ip'] ?? '—'); ?></td>
                    <td><?php echo htmlspecialchars($u['privilege_set'] ?: '—'); ?></td>
                    <td><?php echo (int)($u['customers'] ?? 0); ?> accounts</td>
                    <?php if ($isAdmin): ?>
                    <td style="text-align:right;white-space:nowrap;">
                        <button class="btn btn-secondary btn-sm" onclick="openResellerMeta(<?php echo $rid; ?>)">Edit</button>
                        <button class="btn btn-secondary btn-sm" onclick="showResellerAccounts(<?php echo $rid; ?>)">Show Accounts</button>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($resellers)): ?>
                <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:18px;">No resellers found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($isAdmin): ?>
<!-- Reseller Privileges -->
<div class="panel" style="margin-top:16px;" id="privileges">
    <div class="panel-head"><strong>Reseller Privileges</strong></div>
    <div class="panel-body" style="padding:0;">
        <table class="data" id="priv-table">
            <thead><tr><th>ID</th><th>Name</th><th>Privileges</th><th style="text-align:right;">Actions</th></tr></thead>
            <tbody id="priv-list">
                <?php foreach ($privileges as $p): ?>
                <tr data-id="<?php echo htmlspecialchars($p['id']); ?>">
                    <td><?php echo htmlspecialchars(substr($p['id'],0,8)); ?></td>
                    <td><?php echo htmlspecialchars($p['name']); ?></td>
                    <td><?php echo htmlspecialchars(implode(', ', $p['privileges'] ?? [])); ?></td>
                    <td style="text-align:right;">
                        <button class="btn btn-danger btn-sm" onclick="deletePrivilege('<?php echo htmlspecialchars($p['id'], ENT_QUOTES); ?>')">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($privileges)): ?>
                <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:18px;">No privilege sets yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Reseller Privileges Plan -->
<div class="panel" style="margin-top:16px;" id="privilege-plan">
    <div class="panel-head"><strong>Reseller Privileges Plan</strong></div>
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead><tr><th>Reseller</th><th>Privilege Set</th><th style="text-align:right;">Save</th></tr></thead>
            <tbody>
                <?php foreach ($resellers as $r): $rid=(int)$r['id']; $m=$meta[$rid] ?? []; ?>
                <tr>
                    <td><?php echo htmlspecialchars($r['username']); ?></td>
                    <td>
                        <select class="form-control" id="pp-<?php echo $rid; ?>" style="max-width:260px;">
                            <option value="">— none —</option>
                            <?php foreach ($privileges as $p): ?>
                                <option value="<?php echo htmlspecialchars($p['id']); ?>" <?php echo (($m['privilege_set'] ?? '') === $p['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($p['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td style="text-align:right;"><button class="btn btn-success btn-sm" onclick="savePrivilegePlan(<?php echo $rid; ?>)">Save</button></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($resellers)): ?>
                <tr><td colspan="3" style="text-align:center;color:var(--muted);padding:18px;">No resellers found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Reseller Privileges -->
<div class="panel" style="margin-top:16px;" id="add-privileges">
    <div class="panel-head"><strong>Add Reseller Privileges</strong></div>
    <div class="panel-body">
        <div class="form-row">
            <label>Name</label>
            <input type="text" id="ap-name" class="form-control" required>
        </div>
        <div class="form-row">
            <label>Privileges (comma separated)</label>
            <textarea id="ap-list" class="form-control" rows="3"></textarea>
        </div>
        <div style="margin-top:12px;display:flex;justify-content:flex-end;">
            <button class="btn btn-success" onclick="submitAddPrivilege()">Save</button>
        </div>
    </div>
</div>

<!-- Reseller's Shared IP -->
<div class="panel" style="margin-top:16px;" id="shared-ip">
    <div class="panel-head"><strong>Reseller's Shared IP</strong></div>
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead><tr><th>Reseller</th><th>Shared IP</th><th style="text-align:right;">Save</th></tr></thead>
            <tbody>
                <?php foreach ($resellers as $r): $rid=(int)$r['id']; $m=$meta[$rid] ?? []; ?>
                <tr>
                    <td><?php echo htmlspecialchars($r['username']); ?></td>
                    <td>
                        <select class="form-control" id="si-<?php echo $rid; ?>" style="max-width:260px;">
                            <option value="">— none —</option>
                            <?php foreach ($ips as $ip): ?>
                                <option value="<?php echo htmlspecialchars($ip); ?>" <?php echo (($m['shared_ip'] ?? '') === $ip) ? 'selected' : ''; ?>><?php echo htmlspecialchars($ip); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td style="text-align:right;"><button class="btn btn-success btn-sm" onclick="saveSharedIp(<?php echo $rid; ?>)">Save</button></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($resellers)): ?>
                <tr><td colspan="3" style="text-align:center;color:var(--muted);padding:18px;">No resellers found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Reseller's IP Delegation -->
<div class="panel" style="margin-top:16px;" id="ip-delegation">
    <div class="panel-head"><strong>Reseller's IP Delegation</strong></div>
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead><tr><th>Reseller</th><th>Delegated IPs (comma separated)</th><th style="text-align:right;">Save</th></tr></thead>
            <tbody>
                <?php foreach ($resellers as $r): $rid=(int)$r['id']; $m=$meta[$rid] ?? []; ?>
                <tr>
                    <td><?php echo htmlspecialchars($r['username']); ?></td>
                    <td><input type="text" class="form-control" id="id-<?php echo $rid; ?>" value="<?php echo htmlspecialchars(implode(', ', $m['delegated_ips'] ?? [])); ?>" style="max-width:320px;"></td>
                    <td style="text-align:right;"><button class="btn btn-success btn-sm" onclick="saveIpDelegation(<?php echo $rid; ?>)">Save</button></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($resellers)): ?>
                <tr><td colspan="3" style="text-align:center;color:var(--muted);padding:18px;">No resellers found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Show Reseller Accounts -->
<div class="panel" style="margin-top:16px;" id="show-accounts">
    <div class="panel-head"><strong>Show Reseller Accounts</strong></div>
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead><tr><th>Reseller</th><th>Customers</th><th style="text-align:right;">Action</th></tr></thead>
            <tbody>
                <?php foreach ($resellers as $r): $rid=(int)$r['id']; $u=$usage[$rid] ?? []; ?>
                <tr>
                    <td><?php echo htmlspecialchars($r['username']); ?></td>
                    <td><?php echo (int)($u['customers'] ?? 0); ?></td>
                    <td style="text-align:right;"><button class="btn btn-secondary btn-sm" onclick="showResellerAccounts(<?php echo $rid; ?>)">Show Accounts</button></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($resellers)): ?>
                <tr><td colspan="3" style="text-align:center;color:var(--muted);padding:18px;">No resellers found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Change Ownership -->
<div class="panel" style="margin-top:16px;" id="ownership">
    <div class="panel-head"><strong>Change Ownership Of Multiple Accounts</strong></div>
    <div class="panel-body">
        <p style="color:var(--muted);font-size:13px;margin-bottom:8px;">Select user accounts and assign a new owner (reseller or none).</p>
        <div style="max-height:220px;overflow:auto;border:1px solid var(--border);border-radius:8px;padding:8px;margin-bottom:8px;">
            <?php foreach ($allUsers as $u): if (($u['role'] ?? '') !== 'user') continue; ?>
            <label style="display:block;margin:4px 0;font-weight:400;">
                <input type="checkbox" class="co-user" value="<?php echo (int)$u['id']; ?>"> <?php echo htmlspecialchars($u['username']); ?> (owner: <?php echo htmlspecialchars($u['owner_name'] ?? 'none'); ?>)
            </label>
            <?php endforeach; ?>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
            <select id="co-owner" class="form-control" style="max-width:260px;">
                <option value="">— no owner (admin) —</option>
                <?php foreach ($resellers as $r): ?>
                    <option value="<?php echo (int)$r['id']; ?>"><?php echo htmlspecialchars($r['username']); ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm" onclick="changeOwnership()">Apply</button>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Show Reseller Accounts modal -->
<div id="accountsModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="panel" style="width:620px;max-width:92vw;max-height:90vh;overflow:auto;">
        <div class="panel-head"><strong>Reseller Accounts</strong></div>
        <div class="panel-body" id="accountsBody"></div>
        <div class="panel-body" style="text-align:right;"><button class="btn btn-secondary" onclick="closeAccountsModal()">Close</button></div>
    </div>
</div>

<?php if ($isAdmin): ?>
<!-- Reseller meta modal -->
<div id="metaModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="panel" style="width:520px;max-width:92vw;">
        <div class="panel-head"><strong>Reseller Settings</strong></div>
        <div class="panel-body">
            <input type="hidden" id="meta-rid">
            <div class="form-row">
                <label>Shared IP</label>
                <select id="meta-sharedip" class="form-control">
                    <option value="">— none —</option>
                    <?php foreach ($ips as $ip): ?>
                        <option value="<?php echo htmlspecialchars($ip); ?>"><?php echo htmlspecialchars($ip); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <label>Privilege Set</label>
                <select id="meta-priv" class="form-control">
                    <option value="">— none —</option>
                    <?php foreach ($privileges as $p): ?>
                        <option value="<?php echo htmlspecialchars($p['id']); ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <label>Delegated IPs (comma separated)</label>
                <input type="text" id="meta-delegated" class="form-control" placeholder="1.2.3.4, 5.6.7.8">
            </div>
            <div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end;">
                <button class="btn btn-secondary" onclick="closeMetaModal()">Cancel</button>
                <button class="btn btn-success" onclick="submitMeta()">Save</button>
            </div>
        </div>
    </div>
</div>

<!-- Add privilege modal -->
<div id="privModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="panel" style="width:520px;max-width:92vw;">
        <div class="panel-head"><strong>Add Reseller Privileges</strong></div>
        <div class="panel-body">
            <div class="form-row">
                <label>Name</label>
                <input type="text" id="priv-name" class="form-control" required>
            </div>
            <div class="form-row">
                <label>Privileges (comma separated)</label>
                <textarea id="priv-list-input" class="form-control" rows="4" placeholder="create accounts, modify accounts, ..."></textarea>
            </div>
            <div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end;">
                <button class="btn btn-secondary" onclick="closePrivModal()">Cancel</button>
                <button class="btn btn-success" onclick="submitPrivilege()">Save</button>
            </div>
        </div>
    </div>
</div>

<!-- Email all modal -->
<div id="emailModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="panel" style="width:520px;max-width:92vw;">
        <div class="panel-head"><strong>Email All Resellers</strong></div>
        <div class="panel-body">
            <div class="form-row">
                <label>Subject</label>
                <input type="text" id="email-subject" class="form-control" required>
            </div>
            <div class="form-row">
                <label>Body</label>
                <textarea id="email-body" class="form-control" rows="6" required></textarea>
            </div>
            <div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end;">
                <button class="btn btn-secondary" onclick="closeEmailModal()">Cancel</button>
                <button class="btn btn-success" onclick="submitEmailAll()">Send</button>
            </div>
        </div>
    </div>
</div>

<!-- Add IP modal -->
<div id="ipModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="panel" style="width:420px;max-width:92vw;">
        <div class="panel-head"><strong>Add IP</strong></div>
        <div class="panel-body">
            <div class="form-row">
                <label>IP Address</label>
                <input type="text" id="ip-value" class="form-control" required>
            </div>
            <div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end;">
                <button class="btn btn-secondary" onclick="closeIpModal()">Cancel</button>
                <button class="btn btn-success" onclick="submitIp()">Save</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function base() { return document.body.getAttribute('data-base') || ''; }
function csrfToken() { return document.querySelector('meta[name="csrf"]').getAttribute('content'); }
async function api(path, method, body) {
    const r = await fetch(base() + path, {
        method: method,
        headers: {'Content-Type':'application/json','X-CSRF':csrfToken()},
        body: body ? JSON.stringify(body) : undefined
    });
    const j = await r.json();
    if (!r.ok || !j.success) throw new Error(j.error || 'Request failed');
    return j;
}

const resellerData = <?php echo json_encode($resellers); ?>;
const accountsByOwner = <?php echo json_encode($accountsByOwner); ?>;
const metaData = <?php echo json_encode($meta); ?>;

function openResellerMeta(rid) {
    document.getElementById('meta-rid').value = rid;
    const m = metaData[rid] || {};
    document.getElementById('meta-sharedip').value = m.shared_ip || '';
    document.getElementById('meta-priv').value = m.privilege_set || '';
    document.getElementById('meta-delegated').value = (m.delegated_ips || []).join(', ');
    document.getElementById('metaModal').style.display = 'flex';
}
function closeMetaModal() { document.getElementById('metaModal').style.display = 'none'; }
async function submitMeta() {
    const rid = document.getElementById('meta-rid').value;
    const delegated = document.getElementById('meta-delegated').value.split(',').map(s=>s.trim()).filter(Boolean);
    try {
        await api('/api/resellers/' + rid + '/meta', 'POST', {
            shared_ip: document.getElementById('meta-sharedip').value,
            privilege_set: document.getElementById('meta-priv').value,
            delegated_ips: delegated
        });
        location.reload();
    } catch (e) { alert(e.message); }
}

function showResellerAccounts(rid) {
    const accounts = accountsByOwner[rid] || [];
    let html = '';
    if (!accounts.length) html = '<p style="color:var(--muted);">No customer accounts.</p>';
    else {
        html = '<table class="data"><thead><tr><th>Username</th><th>Role</th><th>Email</th></tr></thead><tbody>';
        accounts.forEach(a => { html += '<tr><td>'+a.username+'</td><td>'+a.role+'</td><td>'+(a.email||'')+'</td></tr>'; });
        html += '</tbody></table>';
    }
    document.getElementById('accountsBody').innerHTML = html;
    document.getElementById('accountsModal').style.display = 'flex';
}
function closeAccountsModal() { document.getElementById('accountsModal').style.display = 'none'; }

function openAddPrivilege() { document.getElementById('priv-name').value=''; document.getElementById('priv-list-input').value=''; document.getElementById('privModal').style.display='flex'; }
function closePrivModal() { document.getElementById('privModal').style.display='none'; }
async function submitPrivilege() {
    const privs = document.getElementById('priv-list-input').value.split(',').map(s=>s.trim()).filter(Boolean);
    try {
        await api('/api/resellers/privileges', 'POST', { name: document.getElementById('priv-name').value.trim(), privileges: privs });
        location.reload();
    } catch (e) { alert(e.message); }
}
async function deletePrivilege(id) {
    if (!(await confirmDialog('Delete this privilege set?'))) return;
    try { await api('/api/resellers/privileges/' + id, 'DELETE'); location.reload(); }
    catch (e) { alert(e.message); }
}

function openEmailAll() { document.getElementById('email-subject').value=''; document.getElementById('email-body').value=''; document.getElementById('emailModal').style.display='flex'; }
function closeEmailModal() { document.getElementById('emailModal').style.display='none'; }
async function submitEmailAll() {
    try {
        const j = await api('/api/resellers/email-all', 'POST', { subject: document.getElementById('email-subject').value.trim(), body: document.getElementById('email-body').value.trim() });
        alert('Sent to ' + j.sent + ' of ' + j.total + ' resellers.');
        closeEmailModal();
    } catch (e) { alert(e.message); }
}

function openAddIp() { document.getElementById('ip-value').value=''; document.getElementById('ipModal').style.display='flex'; }
function closeIpModal() { document.getElementById('ipModal').style.display='none'; }
async function submitIp() {
    try { await api('/api/resellers/ips', 'POST', { ip: document.getElementById('ip-value').value.trim() }); location.reload(); }
    catch (e) { alert(e.message); }
}
async function deleteIp(ip) {
    if (!(await confirmDialog('Delete this IP?'))) return;
    try { await api('/api/resellers/ips/' + encodeURIComponent(ip), 'DELETE'); location.reload(); }
    catch (e) { alert(e.message); }
}

async function savePrivilegePlan(rid) {
    const sel = document.getElementById('pp-' + rid);
    const m = metaData[rid] || {};
    try {
        await api('/api/resellers/' + rid + '/meta', 'POST', {
            shared_ip: m.shared_ip || '',
            privilege_set: sel ? sel.value : '',
            delegated_ips: m.delegated_ips || []
        });
        alert('Saved');
        location.reload();
    } catch (e) { alert(e.message); }
}
async function submitAddPrivilege() {
    const privs = (document.getElementById('ap-list').value || '').split(',').map(s=>s.trim()).filter(Boolean);
    try {
        await api('/api/resellers/privileges', 'POST', { name: document.getElementById('ap-name').value.trim(), privileges: privs });
        location.reload();
    } catch (e) { alert(e.message); }
}
async function saveSharedIp(rid) {
    const sel = document.getElementById('si-' + rid);
    const m = metaData[rid] || {};
    try {
        await api('/api/resellers/' + rid + '/meta', 'POST', {
            shared_ip: sel ? sel.value : '',
            privilege_set: m.privilege_set || '',
            delegated_ips: m.delegated_ips || []
        });
        alert('Saved');
        location.reload();
    } catch (e) { alert(e.message); }
}
async function saveIpDelegation(rid) {
    const inp = document.getElementById('id-' + rid);
    const m = metaData[rid] || {};
    const delegated = (inp ? inp.value : '').split(',').map(s=>s.trim()).filter(Boolean);
    try {
        await api('/api/resellers/' + rid + '/meta', 'POST', {
            shared_ip: m.shared_ip || '',
            privilege_set: m.privilege_set || '',
            delegated_ips: delegated
        });
        alert('Saved');
        location.reload();
    } catch (e) { alert(e.message); }
}

async function changeOwnership() {
    const ids = Array.from(document.querySelectorAll('.co-user:checked')).map(c=>+c.value);
    if (!ids.length) { alert('Select at least one account'); return; }
    const owner = document.getElementById('co-owner').value;
    try {
        const j = await api('/api/resellers/change-ownership', 'POST', { user_ids: ids, owner_id: owner === '' ? null : +owner });
        alert('Updated ' + j.updated + ' accounts.');
        location.reload();
    } catch (e) { alert(e.message); }
}

// Show one reseller section at a time based on the URL hash (submenu navigation).
var resellerSections = ['ip-pool','list-resellers','privileges','privilege-plan','add-privileges','shared-ip','ip-delegation','show-accounts','ownership'];
function applyResellerSection() {
    var hash = (window.location.hash || '').replace('#','');
    if (resellerSections.indexOf(hash) === -1) hash = 'list-resellers';
    resellerSections.forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.style.display = (id === hash) ? '' : 'none';
    });
    // highlight the matching submenu item
    document.querySelectorAll('a.side-sub').forEach(function (a) {
        var href = a.getAttribute('href') || '';
        if (href.indexOf('/resellers') === -1) return;
        var h = (href.indexOf('#') !== -1) ? href.split('#')[1] : 'list-resellers';
        a.classList.toggle('active', h === hash);
    });
}
window.addEventListener('hashchange', applyResellerSection);
applyResellerSection();
</script>
PHP