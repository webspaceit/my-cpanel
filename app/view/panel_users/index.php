<?php
    $viewerRole = $viewerRole ?? 'user';
    $isAdminViewer = ($viewerRole === 'admin');
?>
<div class="page-head">
    <h1><?php echo $isAdminViewer ? 'Panel Users' : 'My Customers'; ?></h1>
    <button class="btn btn-success" onclick="openCreatePanelUser()">+ <?php echo $isAdminViewer ? 'Create Panel User' : 'Create Customer Login'; ?></button>
</div>

<p style="color:var(--muted);font-size:13px;margin-bottom:12px;">
    <?php if ($isAdminViewer): ?>
        These accounts can sign in to this control panel. Admins see every account. Resellers only see the customer logins they created.
    <?php else: ?>
        These are the customer logins you created. You can edit them, reset their password, or delete them. You cannot see accounts owned by other resellers or the admin.
    <?php endif; ?>
</p>

<div class="search-bar">
    <input type="text" id="panel-user-search" placeholder="Search by username, name or email..." autocomplete="off">
    <span id="panel-user-count" style="color:var(--muted);font-size:13px;"></span>
</div>

<div class="panel">
    <div class="panel-body" style="padding:0;">
        <table class="data" id="panel-user-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <?php if ($isAdminViewer): ?><th>Owner</th><?php endif; ?>
                    <th>Last Login</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody id="panel-user-list">
                <?php foreach ($users as $u): ?>
                <tr data-id="<?php echo $u['id']; ?>">
                    <td><?php echo $u['id']; ?></td>
                    <td><?php echo htmlspecialchars($u['username']); ?></td>
                    <td><?php echo htmlspecialchars($u['full_name'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($u['email'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($u['role']); ?></td>
                    <?php if ($isAdminViewer): ?><td><?php echo htmlspecialchars($u['owner_name'] ?? ($u['owner_id'] ? ('#' . $u['owner_id']) : '—')); ?></td><?php endif; ?>
                    <td><?php echo htmlspecialchars($u['last_login_at'] ?? 'never'); ?></td>
                    <td style="text-align:right; white-space:nowrap;">
                        <button class="btn btn-secondary btn-sm" onclick="editPanelUser(<?php echo (int)$u['id']; ?>, '<?php echo htmlspecialchars($u['username'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($u['full_name'] ?? '', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($u['email'] ?? '', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($u['role'], ENT_QUOTES); ?>')">Edit</button>
                        <button class="btn btn-secondary btn-sm" onclick="resetPanelUserPassword(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['username'], ENT_QUOTES); ?>')">Reset Password</button>
                        <?php if ($u['role'] !== 'admin'): ?>
                        <button class="btn btn-danger btn-sm" onclick="deletePanelUser(<?php echo $u['id']; ?>)">Delete</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Edit modal -->
<div id="editPanelUserModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="panel" style="width:460px;max-width:90vw;">
        <div class="panel-head"><strong>Edit Panel User</strong></div>
        <div class="panel-body">
            <input type="hidden" id="epu-id">
            <label>Username</label>
            <input type="text" id="epu-username" class="form-control" required>
            <label style="margin-top:8px;">Full Name</label>
            <input type="text" id="epu-fullname" class="form-control">
            <label style="margin-top:8px;">Email</label>
            <input type="email" id="epu-email" class="form-control">
            <label style="margin-top:8px;">Role</label>
            <select id="epu-role" class="form-control" <?php echo $isAdminViewer ? '' : 'disabled'; ?>>
                <option value="user">User</option>
                <?php if ($isAdminViewer): ?>
                <option value="reseller">Reseller</option>
                <option value="admin">Admin</option>
                <?php endif; ?>
            </select>
            <label style="margin-top:8px;">New Password (leave blank to keep)</label>
            <input type="password" id="epu-password" class="form-control">
            <div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end;">
                <button class="btn btn-secondary" onclick="closeEditPanelUser()">Cancel</button>
                <button class="btn btn-success" onclick="submitEditPanelUser()">Save</button>
            </div>
        </div>
    </div>
</div>

<!-- Create modal -->
<div id="createPanelUserModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="panel" style="width:420px;max-width:90vw;">
        <div class="panel-head"><strong><?php echo $isAdminViewer ? 'Create Panel User' : 'Create Customer Login'; ?></strong></div>
        <div class="panel-body">
            <label>Username</label>
            <input type="text" id="pu-username" class="form-control" required>
            <label style="margin-top:8px;">Full Name</label>
            <input type="text" id="pu-fullname" class="form-control">
            <label style="margin-top:8px;">Email</label>
            <input type="email" id="pu-email" class="form-control">
            <label style="margin-top:8px;">Role</label>
            <select id="pu-role" class="form-control" <?php echo $isAdminViewer ? '' : 'disabled'; ?>>
                <option value="user">User</option>
                <?php if ($isAdminViewer): ?>
                <option value="reseller">Reseller</option>
                <option value="admin">Admin</option>
                <?php endif; ?>
            </select>
            <label style="margin-top:8px;">Password (8+ chars)</label>
            <input type="password" id="pu-password" class="form-control" required>
            <div style="margin-top:12px;display:flex;gap:8px;justify-content:flex-end;">
                <button class="btn btn-secondary" onclick="closeCreatePanelUser()">Cancel</button>
                <button class="btn btn-success" onclick="submitCreatePanelUser()">Create</button>
            </div>
        </div>
    </div>
</div>

<script>
    function csrfToken() { return document.querySelector('meta[name="csrf"]').content; }
    function base() { return document.body.dataset.base || ''; }

    function openCreatePanelUser() { document.getElementById('createPanelUserModal').style.display = 'flex'; }
    function closeCreatePanelUser() { document.getElementById('createPanelUserModal').style.display = 'none'; }

    function editPanelUser(id, username, fullName, email, role) {
        document.getElementById('epu-id').value = id;
        document.getElementById('epu-username').value = username || '';
        document.getElementById('epu-fullname').value = fullName || '';
        document.getElementById('epu-email').value = email || '';
        document.getElementById('epu-role').value = role || 'user';
        document.getElementById('epu-password').value = '';
        document.getElementById('editPanelUserModal').style.display = 'flex';
    }
    function closeEditPanelUser() { document.getElementById('editPanelUserModal').style.display = 'none'; }

    async function submitEditPanelUser() {
        const id = document.getElementById('epu-id').value;
        const payload = {
            username: document.getElementById('epu-username').value.trim(),
            full_name: document.getElementById('epu-fullname').value.trim(),
            email: document.getElementById('epu-email').value.trim(),
            role: document.getElementById('epu-role').value,
            password: document.getElementById('epu-password').value
        };
        const r = await fetch(base() + '/api/panel-users/' + id, {
            method: 'PUT',
            headers: {'Content-Type':'application/json','X-CSRF':csrfToken()},
            body: JSON.stringify(payload)
        });
        const j = await r.json();
        if (j.success) { location.reload(); }
        else { toast(j.error || 'Failed to update user', 'err'); }
    }

    async function submitCreatePanelUser() {
        const payload = {
            username: document.getElementById('pu-username').value.trim(),
            full_name: document.getElementById('pu-fullname').value.trim(),
            email: document.getElementById('pu-email').value.trim(),
            role: document.getElementById('pu-role').value,
            password: document.getElementById('pu-password').value
        };
        const r = await fetch(base() + '/api/panel-users', {
            method: 'POST',
            headers: {'Content-Type':'application/json','X-CSRF':csrfToken()},
            body: JSON.stringify(payload)
        });
        const j = await r.json();
        if (j.success) { location.reload(); }
        else { toast(j.error || 'Failed to create user', 'err'); }
    }

    async function deletePanelUser(id) {
        if (!confirm('Delete this panel user?')) return;
        const r = await fetch(base() + '/api/panel-users/' + id, {
            method: 'DELETE',
            headers: {'X-CSRF':csrfToken()}
        });
        const j = await r.json();
        if (j.success) { location.reload(); }
        else { toast(j.error || 'Failed to delete user', 'err'); }
    }

    /* ---- live search (AJAX) ---- */
    const puIsAdmin = <?php echo $isAdminViewer ? 'true' : 'false'; ?>;
    const puSearchBox = document.getElementById('panel-user-search');
    const puTableBody = document.getElementById('panel-user-list');
    const puCountEl = document.getElementById('panel-user-count');
    let puSearchTimer = null;

    function puSetCount(n) {
        puCountEl.textContent = n + (n === 1 ? ' user' : ' users');
    }

    function puButton(label, cls, handler) {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'btn ' + cls;
        b.textContent = label;
        b.addEventListener('click', handler);
        return b;
    }

    function puRenderRows(rows) {
        puTableBody.innerHTML = '';
        const cols = puIsAdmin ? 8 : 7;

        if (!rows.length) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = cols;
            td.style.cssText = 'text-align:center;color:var(--muted);padding:18px;';
            td.textContent = 'No panel users match your search.';
            tr.appendChild(td);
            puTableBody.appendChild(tr);
            puSetCount(0);
            return;
        }

        rows.forEach(u => {
            const tr = document.createElement('tr');
            tr.dataset.id = u.id;
            const cells = [u.id, u.username, u.full_name || '', u.email || '', u.role];
            if (puIsAdmin) cells.push(u.owner_name || (u.owner_id ? '#' + u.owner_id : '\u2014'));
            cells.push(u.last_login_at || 'never');
            cells.forEach(v => {
                const td = document.createElement('td');
                td.textContent = v;
                tr.appendChild(td);
            });

            const td = document.createElement('td');
            td.style.cssText = 'text-align:right;white-space:nowrap;';
            td.appendChild(puButton('Edit', 'btn-secondary btn-sm', () =>
                editPanelUser(u.id, u.username, u.full_name || '', u.email || '', u.role)));
            td.appendChild(document.createTextNode(' '));
            td.appendChild(puButton('Reset Password', 'btn-secondary btn-sm', () =>
                resetPanelUserPassword(u.id, u.username)));
            if (u.role !== 'admin') {
                td.appendChild(document.createTextNode(' '));
                td.appendChild(puButton('Delete', 'btn-danger btn-sm', () => deletePanelUser(u.id)));
            }
            tr.appendChild(td);
            puTableBody.appendChild(tr);
        });
        puSetCount(rows.length);
    }

    async function puRunSearch(q) {
        try {
            const r = await fetch(base() + '/api/panel-users?q=' + encodeURIComponent(q), {
                headers: {'Accept': 'application/json'}
            });
            if (!r.ok) return;
            const rows = await r.json();
            puRenderRows(Array.isArray(rows) ? rows : []);
        } catch (e) {
            /* keep the current rows on a network error */
        }
    }

    if (puSearchBox) {
        puSearchBox.addEventListener('input', () => {
            clearTimeout(puSearchTimer);
            puSearchTimer = setTimeout(() => puRunSearch(puSearchBox.value.trim()), 220);
        });
        puSetCount(puTableBody.children.length);
    }

    async function resetPanelUserPassword(id, username) {
        const pw = prompt('New password for ' + username + ' (8+ chars):');
        if (!pw) return;
        const r = await fetch(base() + '/api/panel-users/' + id + '/password', {
            method: 'POST',
            headers: {'Content-Type':'application/json','X-CSRF':csrfToken()},
            body: JSON.stringify({password: pw})
        });
        const j = await r.json();
        if (j.success) { toast('Password updated'); }
        else { toast(j.error || 'Failed to reset password', 'err'); }
    }
</script>
