<?php
$viewerRole = $viewerRole ?? ($_SESSION['panel_user']['role'] ?? 'user');
$isAdminViewer = isset($isAdminViewer) ? (bool)$isAdminViewer : ($viewerRole === 'admin');
$users = $users ?? [];
$colCount = $isAdminViewer ? 9 : 8;
?>
<div class="page-head">
    <div>
        <h1>&#128100; <?php echo $isAdminViewer ? 'Panel Users' : 'My Customers'; ?></h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">
            <?php if ($isAdminViewer): ?>
                These accounts can sign in to this control panel. Admins see every account.
            <?php else: ?>
                These are the customer logins you created.
            <?php endif; ?>
        </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button class="btn btn-danger btn-sm" onclick="deleteSelected()">Delete Selected</button>
        <a class="btn btn-primary" href="<?php echo $base; ?>/panel-users/add">+ Add User</a>
        <button class="btn btn-secondary" onclick="exportCsv()">Export CSV</button>
    </div>
</div>

<div class="panel" style="margin-bottom:12px;">
    <div class="panel-body" style="padding:10px 14px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;">
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <label style="margin:0;font-size:13px;font-weight:600;">Entries Per Page</label>
            <select id="puPerPage" class="form-control" style="width:84px;padding:6px 8px;">
                <option value="10">10</option>
                <option value="25" selected>25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
            <span id="puResults" style="color:var(--muted);font-size:13px;">Results Found : <?php echo count($users); ?></span>
        </div>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <input type="text" id="puSearch" placeholder="Search by username, name or email..." style="padding:7px 12px;border:1px solid var(--border);border-radius:6px;font-size:13px;min-width:220px;">
            <span id="puPageInfo" style="font-size:13px;">Page 1 of 1</span>
            <input type="number" id="puPageInput" min="1" value="1" style="width:52px;padding:6px 8px;border:1px solid var(--border);border-radius:6px;">
            <button class="btn btn-secondary btn-sm" onclick="puGoPage()">Go</button>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-body" style="padding:0;">
        <table class="data" id="pu-table">
            <thead>
                <tr>
                    <th style="width:32px;"><input type="checkbox" id="puCheckAll"></th>
                    <th>Options</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <?php if ($isAdminViewer): ?><th>Owner</th><?php endif; ?>
                    <th>Last Login</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody id="pu-tbody">
                <?php foreach ($users as $u): ?>
                <tr data-id="<?php echo (int)$u['id']; ?>"
                    data-username="<?php echo htmlspecialchars($u['username'], ENT_QUOTES); ?>"
                    data-fullname="<?php echo htmlspecialchars($u['full_name'] ?? '', ENT_QUOTES); ?>"
                    data-email="<?php echo htmlspecialchars($u['email'] ?? '', ENT_QUOTES); ?>"
                    data-role="<?php echo htmlspecialchars($u['role'], ENT_QUOTES); ?>"
                    data-lastlogin="<?php echo htmlspecialchars($u['last_login_at'] ?? 'never', ENT_QUOTES); ?>"
                    data-created="<?php echo htmlspecialchars($u['created_at'] ?? '', ENT_QUOTES); ?>">
                    <td><input type="checkbox" class="pu-row-check" value="<?php echo (int)$u['id']; ?>"></td>
                    <td style="white-space:nowrap;">
                        <a class="btn btn-secondary btn-sm" href="<?php echo $base; ?>/panel-users/<?php echo (int)$u['id']; ?>/edit">Edit</a>
                        <button class="btn btn-secondary btn-sm" onclick="resetPw(<?php echo (int)$u['id']; ?>, '<?php echo htmlspecialchars($u['username'], ENT_QUOTES); ?>')">Reset Password</button>
                        <?php if ($u['role'] !== 'admin'): ?>
                        <button class="btn btn-danger btn-sm" onclick="deleteUser(<?php echo (int)$u['id']; ?>)">Delete</button>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                    <td><?php echo htmlspecialchars($u['full_name'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($u['email'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($u['role']); ?></td>
                    <?php if ($isAdminViewer): ?><td><?php echo htmlspecialchars($u['owner_name'] ?? ($u['owner_id'] ? ('#' . $u['owner_id']) : '—')); ?></td><?php endif; ?>
                    <td><?php echo htmlspecialchars($u['last_login_at'] ?? 'never'); ?></td>
                    <td><?php echo htmlspecialchars($u['created_at'] ?? ''); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($users)): ?>
                <tr id="pu-empty"><td colspan="<?php echo $colCount; ?>" style="text-align:center;color:var(--muted);padding:20px;">No panel users found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="panel" style="margin-bottom:12px;">
    <div class="panel-body" style="padding:10px 14px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;">
        <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
            <label style="margin:0;font-size:13px;font-weight:600;">Entries Per Page</label>
            <select id="puPerPage2" class="form-control" style="width:84px;padding:6px 8px;">
                <option value="10">10</option>
                <option value="25" selected>25</option>
                <option value="50">50</option>
                <option value="100">100</option>
            </select>
            <span id="puResults2" style="color:var(--muted);font-size:13px;">Results Found : <?php echo count($users); ?></span>
        </div>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <span id="puPageInfo2" style="font-size:13px;">Page 1 of 1</span>
            <input type="number" id="puPageInput2" min="1" value="1" style="width:52px;padding:6px 8px;border:1px solid var(--border);border-radius:6px;">
            <button class="btn btn-secondary btn-sm" onclick="puGoPage2()">Go</button>
        </div>
    </div>
</div>

<script>
function base() { return document.body.getAttribute('data-base') || ''; }
function csrfToken() { return document.querySelector('meta[name="csrf"]').getAttribute('content'); }
async function api(path, method, body) {
    const r = await fetch(base() + path, { method, headers: {'Content-Type':'application/json','X-CSRF':csrfToken()}, body: body ? JSON.stringify(body) : undefined });
    const j = await r.json();
    if (!r.ok || !j.success) throw new Error(j.error || 'Request failed');
    return j;
}

const puTbody = document.getElementById('pu-tbody');
let puAllRows = Array.from(puTbody.querySelectorAll('tr[data-id]'));
let puCurrentPage = 1;
let puPerPage = 25;

function puFiltered() {
    const q = (document.getElementById('puSearch').value || '').toLowerCase().trim();
    if (!q) return puAllRows.slice();
    return puAllRows.filter(tr => tr.textContent.toLowerCase().includes(q));
}

function puRender() {
    const filtered = puFiltered();
    const perPage = parseInt(document.getElementById('puPerPage').value, 10) || 25;
    puPerPage = perPage;
    // sync second dropdown
    document.getElementById('puPerPage2').value = String(perPage);
    const totalPages = Math.max(1, Math.ceil(filtered.length / perPage));
    if (puCurrentPage > totalPages) puCurrentPage = totalPages;
    if (puCurrentPage < 1) puCurrentPage = 1;
    const start = (puCurrentPage - 1) * perPage;
    const pageRows = filtered.slice(start, start + perPage);

    puAllRows.forEach(tr => { tr.style.display = 'none'; });
    let emptyRow = document.getElementById('pu-empty');
    if (filtered.length === 0) {
        if (!emptyRow) {
            emptyRow = document.createElement('tr');
            emptyRow.id = 'pu-empty';
            const td = document.createElement('td');
            td.colSpan = <?php echo $colCount; ?>;
            td.style.cssText = 'text-align:center;color:var(--muted);padding:20px;';
            td.textContent = 'No panel users match your search.';
            emptyRow.appendChild(td);
            puTbody.appendChild(emptyRow);
        }
        emptyRow.style.display = '';
    } else if (emptyRow) {
        emptyRow.style.display = 'none';
    }
    pageRows.forEach(tr => { tr.style.display = ''; });

    const info = 'Page ' + puCurrentPage + ' of ' + totalPages;
    document.getElementById('puPageInfo').textContent = info;
    document.getElementById('puPageInfo2').textContent = info;
    document.getElementById('puResults').textContent = 'Results Found : ' + filtered.length;
    document.getElementById('puResults2').textContent = 'Results Found : ' + filtered.length;
    document.getElementById('puPageInput').value = puCurrentPage;
    document.getElementById('puPageInput2').value = puCurrentPage;
}

function puGoPage() {
    const v = parseInt(document.getElementById('puPageInput').value, 10);
    if (!isNaN(v)) { puCurrentPage = v; puRender(); }
}
function puGoPage2() {
    const v = parseInt(document.getElementById('puPageInput2').value, 10);
    if (!isNaN(v)) { puCurrentPage = v; puRender(); }
}

document.getElementById('puSearch').addEventListener('input', () => { puCurrentPage = 1; puRender(); });
document.getElementById('puPerPage').addEventListener('change', () => { puCurrentPage = 1; puRender(); });
document.getElementById('puPerPage2').addEventListener('change', (e) => { document.getElementById('puPerPage').value = e.target.value; puCurrentPage = 1; puRender(); });

document.getElementById('puCheckAll').addEventListener('change', (e) => {
    document.querySelectorAll('.pu-row-check').forEach(cb => {
        if (cb.closest('tr').style.display !== 'none') cb.checked = e.target.checked;
    });
});

async function deleteSelected() {
    const ids = [...document.querySelectorAll('.pu-row-check:checked')].map(cb => cb.value);
    if (!ids.length) { toast('Select users to delete', 'err'); return; }
    if (!(await confirmDialog('Delete selected panel users?'))) return;
    for (const id of ids) {
        try { await api('/api/panel-users/' + id, 'DELETE'); }
        catch (e) { toast(e.message, 'err'); }
    }
    location.reload();
}

async function deleteUser(id) {
    if (!(await confirmDialog('Delete this panel user?'))) return;
    try { await api('/api/panel-users/' + id, 'DELETE'); location.reload(); }
    catch (e) { toast(e.message, 'err'); }
}

async function resetPw(id, username) {
    const pw = prompt('New password for ' + username + ' (8+ chars):');
    if (!pw) return;
    try {
        await api('/api/panel-users/' + id + '/password', 'POST', {password: pw});
        toast('Password updated');
    } catch (e) { toast(e.message, 'err'); }
}

function exportCsv() {
    const rows = puAllRows;
    let csv = 'id,username,full_name,email,role,last_login,created_at\n';
    rows.forEach(tr => {
        const get = (k) => (tr.getAttribute('data-' + k) || '').replace(/"/g, '""');
        csv += [tr.getAttribute('data-id'), get('username'), get('fullname'), get('email'), get('role'), get('lastlogin'), get('created')].map(v => '"' + (v||'') + '"').join(',') + '\n';
    });
    const blob = new Blob([csv], {type: 'text/csv'});
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url; a.download = 'panel_users.csv'; a.click();
    URL.revokeObjectURL(url);
}

puRender();
</script>
