<?php
$plans = $plans ?? [];
$sets = $sets ?? [];
?>
<div class="page-head">
    <div>
        <h1>&#128203; Plans</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Hosting plans (packages) and feature sets available to panel users.</p>
    </div>
    <button class="btn btn-success" onclick="openAddPlan()">+ Add Plan</button>
</div>

<div class="panel">
    <div class="panel-head"><strong>List Plans</strong></div>
    <div class="panel-body" style="padding:0;">
        <table class="data" id="plan-table">
            <thead>
                <tr>
                    <th>ID</th><th>Name</th><th>Disk (MB)</th><th>BW (MB)</th><th>Domains</th><th>Subdomains</th><th>Emails</th><th>DBs</th><th>FTP</th><th>Feature Set</th><th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody id="plan-list">
                <?php foreach ($plans as $p): ?>
                <tr data-id="<?php echo (int)$p['id']; ?>">
                    <td><?php echo (int)$p['id']; ?></td>
                    <td><?php echo htmlspecialchars($p['name']); ?></td>
                    <td><?php echo (int)$p['disk_mb']; ?></td>
                    <td><?php echo (int)$p['bandwidth_mb']; ?></td>
                    <td><?php echo (int)$p['domains']; ?></td>
                    <td><?php echo (int)$p['subdomains']; ?></td>
                    <td><?php echo (int)$p['emails']; ?></td>
                    <td><?php echo (int)$p['databases_count']; ?></td>
                    <td><?php echo (int)$p['ftp_accounts']; ?></td>
                    <td><?php echo htmlspecialchars($p['feature_set'] ?: '—'); ?></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <button class="btn btn-secondary btn-sm" onclick="editPlan(<?php echo (int)$p['id']; ?>)">Edit</button>
                        <button class="btn btn-danger btn-sm" onclick="deletePlan(<?php echo (int)$p['id']; ?>)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add/Edit Plan modal -->
<div id="planModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="panel" style="width:620px;max-width:92vw;max-height:90vh;overflow:auto;">
        <div class="panel-head"><strong id="planModalTitle">Add Plan</strong></div>
        <div class="panel-body">
            <input type="hidden" id="plan-id">
            <div class="form-row">
                <label>Plan Name</label>
                <input type="text" id="plan-name" class="form-control" required>
            </div>
            <div class="form-row">
                <label>Disk (MB)</label>
                <input type="number" id="plan-disk" class="form-control" value="1024" min="0">
            </div>
            <div class="form-row">
                <label>Bandwidth (MB)</label>
                <input type="number" id="plan-bw" class="form-control" value="10240" min="0">
            </div>
            <div class="form-row">
                <label>Domains</label>
                <input type="number" id="plan-domains" class="form-control" value="0" min="0">
            </div>
            <div class="form-row">
                <label>Subdomains</label>
                <input type="number" id="plan-subdomains" class="form-control" value="0" min="0">
            </div>
            <div class="form-row">
                <label>Emails</label>
                <input type="number" id="plan-emails" class="form-control" value="0" min="0">
            </div>
            <div class="form-row">
                <label>Databases</label>
                <input type="number" id="plan-dbs" class="form-control" value="0" min="0">
            </div>
            <div class="form-row">
                <label>FTP Accounts</label>
                <input type="number" id="plan-ftp" class="form-control" value="0" min="0">
            </div>
            <div class="form-row">
                <label>Feature Set</label>
                <select id="plan-fset" class="form-control">
                    <option value="">— none —</option>
                    <?php foreach ($sets as $s): ?>
                        <option value="<?php echo htmlspecialchars($s['name']); ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end;">
                <button class="btn btn-secondary" onclick="closePlanModal()">Cancel</button>
                <button class="btn btn-success" onclick="submitPlan()">Save</button>
            </div>
        </div>
    </div>
</div>

<!-- Feature Sets -->
<div class="panel" style="margin-top:16px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <strong>Feature Sets</strong>
        <button class="btn btn-success btn-sm" onclick="openAddFeatureSet()">+ Add Feature Set</button>
    </div>
    <div class="panel-body" style="padding:0;">
        <table class="data" id="fset-table">
            <thead><tr><th>ID</th><th>Name</th><th>Features</th><th>Disabled</th><th style="text-align:right;">Actions</th></tr></thead>
            <tbody id="fset-list">
                <?php foreach ($sets as $s): ?>
                <tr data-id="<?php echo htmlspecialchars($s['id']); ?>">
                    <td><?php echo htmlspecialchars(substr($s['id'],0,8)); ?></td>
                    <td><?php echo htmlspecialchars($s['name']); ?></td>
                    <td><?php echo htmlspecialchars(implode(', ', $s['features'] ?? [])); ?></td>
                    <td><?php echo !empty($s['disabled']) ? 'Yes' : 'No'; ?></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <button class="btn btn-secondary btn-sm" onclick="toggleFeatureSet('<?php echo htmlspecialchars($s['id'], ENT_QUOTES); ?>', <?php echo !empty($s['disabled']) ? 'false' : 'true'; ?>)">Disable/Enable</button>
                        <button class="btn btn-danger btn-sm" onclick="deleteFeatureSet('<?php echo htmlspecialchars($s['id'], ENT_QUOTES); ?>')">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Feature Set modal -->
<div id="fsetModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="panel" style="width:520px;max-width:92vw;">
        <div class="panel-head"><strong>Add Feature Set</strong></div>
        <div class="panel-body">
            <div class="form-row">
                <label>Name</label>
                <input type="text" id="fset-name" class="form-control" required>
            </div>
            <div class="form-row">
                <label>Features (comma separated)</label>
                <textarea id="fset-features" class="form-control" rows="4" placeholder="file manager, email, dns"></textarea>
            </div>
            <div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end;">
                <button class="btn btn-secondary" onclick="closeFsetModal()">Cancel</button>
                <button class="btn btn-success" onclick="submitFeatureSet()">Save</button>
            </div>
        </div>
    </div>
</div>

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

let editingPlanId = null;
function openAddPlan() {
    editingPlanId = null;
    document.getElementById('planModalTitle').textContent = 'Add Plan';
    document.getElementById('plan-id').value = '';
    document.getElementById('plan-name').value = '';
    document.getElementById('plan-disk').value = 1024;
    document.getElementById('plan-bw').value = 10240;
    document.getElementById('plan-domains').value = 0;
    document.getElementById('plan-subdomains').value = 0;
    document.getElementById('plan-emails').value = 0;
    document.getElementById('plan-dbs').value = 0;
    document.getElementById('plan-ftp').value = 0;
    document.getElementById('plan-fset').value = '';
    document.getElementById('planModal').style.display = 'flex';
}
function closePlanModal() { document.getElementById('planModal').style.display = 'none'; }

async function editPlan(id) {
    // fetch from rendered row? simpler: reload page data not available; fetch list
    const rows = await (await fetch(base() + '/api/plans')).json();
    const p = rows.find(x => x.id == id);
    if (!p) return;
    editingPlanId = id;
    document.getElementById('planModalTitle').textContent = 'Edit Plan';
    document.getElementById('plan-id').value = p.id;
    document.getElementById('plan-name').value = p.name;
    document.getElementById('plan-disk').value = p.disk_mb;
    document.getElementById('plan-bw').value = p.bandwidth_mb;
    document.getElementById('plan-domains').value = p.domains;
    document.getElementById('plan-subdomains').value = p.subdomains;
    document.getElementById('plan-emails').value = p.emails;
    document.getElementById('plan-dbs').value = p.databases_count;
    document.getElementById('plan-ftp').value = p.ftp_accounts;
    document.getElementById('plan-fset').value = p.feature_set || '';
    document.getElementById('planModal').style.display = 'flex';
}

async function submitPlan() {
    const payload = {
        name: document.getElementById('plan-name').value.trim(),
        disk_mb: +document.getElementById('plan-disk').value,
        bandwidth_mb: +document.getElementById('plan-bw').value,
        domains: +document.getElementById('plan-domains').value,
        subdomains: +document.getElementById('plan-subdomains').value,
        emails: +document.getElementById('plan-emails').value,
        databases_count: +document.getElementById('plan-dbs').value,
        ftp_accounts: +document.getElementById('plan-ftp').value,
        feature_set: document.getElementById('plan-fset').value,
    };
    try {
        if (editingPlanId) {
            await api('/api/plans/' + editingPlanId, 'PUT', payload);
        } else {
            await api('/api/plans', 'POST', payload);
        }
        location.reload();
    } catch (e) { alert(e.message); }
}

async function deletePlan(id) {
    if (!(await confirmDialog('Delete this plan?'))) return;
    try { await api('/api/plans/' + id, 'DELETE'); location.reload(); }
    catch (e) { alert(e.message); }
}

function openAddFeatureSet() {
    document.getElementById('fset-name').value = '';
    document.getElementById('fset-features').value = '';
    document.getElementById('fsetModal').style.display = 'flex';
}
function closeFsetModal() { document.getElementById('fsetModal').style.display = 'none'; }

async function submitFeatureSet() {
    const features = document.getElementById('fset-features').value.split(',').map(s=>s.trim()).filter(Boolean);
    try {
        await api('/api/plans/feature-sets', 'POST', { name: document.getElementById('fset-name').value.trim(), features });
        location.reload();
    } catch (e) { alert(e.message); }
}

async function toggleFeatureSet(id, disable) {
    try {
        await api('/api/plans/feature-sets/' + id, 'PUT', { disabled: disable });
        location.reload();
    } catch (e) { alert(e.message); }
}

async function deleteFeatureSet(id) {
    if (!(await confirmDialog('Delete this feature set?'))) return;
    try { await api('/api/plans/feature-sets/' + id, 'DELETE'); location.reload(); }
    catch (e) { alert(e.message); }
}
</script>
PHP