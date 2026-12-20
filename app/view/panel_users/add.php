<?php
$user = $user ?? null;
$isEdit = !empty($user);
$isAdminViewer = isset($isAdminViewer) ? (bool)$isAdminViewer : (($viewerRole ?? '') === 'admin');
$uId = $isEdit ? (int)$user['id'] : 0;
$uUsername = $isEdit ? ($user['username'] ?? '') : '';
$uFullName = $isEdit ? ($user['full_name'] ?? '') : '';
$uEmail = $isEdit ? ($user['email'] ?? '') : '';
$uRole = $isEdit ? ($user['role'] ?? 'user') : 'user';
$uStatus = $isEdit ? ($user['status'] ?? 'active') : 'active';
$uIsDemo = $isEdit ? (int)($user['is_demo'] ?? 0) : 0;
$uDemoExpires = $isEdit ? ($user['demo_expires_at'] ?? '') : '';
$uEmailSuspended = $isEdit ? (int)($user['email_suspended'] ?? 0) : 0;
?>
<div class="page-head">
    <div>
        <h1>&#128100; <?php echo $isEdit ? 'Edit User' : 'Add New user'; ?></h1>
    </div>
    <a class="btn btn-secondary" href="<?php echo $base; ?>/panel-users">Back to List</a>
</div>

<form id="puForm" onsubmit="return false;">
    <div class="panel" style="margin-top:0;">
        <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong><?php echo $isEdit ? 'Edit User' : 'Add New user'; ?></strong></div>
        <div class="panel-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-row">
                    <label>Username</label>
                    <input type="text" id="pu-username" class="form-control" value="<?php echo htmlspecialchars($uUsername); ?>" required>
                </div>
                <div class="form-row">
                    <label>Full Name</label>
                    <input type="text" id="pu-fullname" class="form-control" value="<?php echo htmlspecialchars($uFullName); ?>">
                </div>
                <div class="form-row">
                    <label>Email</label>
                    <input type="email" id="pu-email" class="form-control" value="<?php echo htmlspecialchars($uEmail); ?>">
                </div>
                <div class="form-row">
                    <label>Password <?php echo $isEdit ? '(leave blank to keep)' : '(8+ chars)'; ?></label>
                    <input type="password" id="pu-password" class="form-control" <?php echo $isEdit ? '' : 'required'; ?>>
                </div>
                <div class="form-row">
                    <label>Re-type Password</label>
                    <input type="password" id="pu-retype" class="form-control" <?php echo $isEdit ? '' : 'required'; ?>>
                </div>
            </div>
        </div>
    </div>

    <div class="panel" style="margin-top:16px;">
        <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Role</strong></div>
        <div class="panel-body">
            <div class="form-row">
                <label>Role</label>
                <select id="pu-role" class="form-control" <?php echo $isAdminViewer ? '' : 'disabled'; ?>>
                    <option value="user" <?php echo $uRole === 'user' ? 'selected' : ''; ?>>User</option>
                    <?php if ($isAdminViewer): ?>
                    <option value="reseller" <?php echo $uRole === 'reseller' ? 'selected' : ''; ?>>Reseller</option>
                    <option value="admin" <?php echo $uRole === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    <?php endif; ?>
                </select>

            </div>
        </div>
    </div>

    <div class="panel" style="margin-top:16px;">
        <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Status</strong></div>
        <div class="panel-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="form-row">
                    <label>Status</label>
                    <select id="pu-status" class="form-control">
                        <option value="active" <?php echo $uStatus === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="suspended" <?php echo $uStatus === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </div>
                <div class="form-row">
                    <label><input type="checkbox" id="pu-demo" <?php echo $uIsDemo ? 'checked' : ''; ?>> Demo User</label>
                </div>
                <div class="form-row">
                    <label>Demo Expires</label>
                    <input type="text" id="pu-demo-expires" class="form-control" value="<?php echo htmlspecialchars($uDemoExpires); ?>" placeholder="YYYY-MM-DD HH:MM:SS">
                </div>
                <div class="form-row">
                    <label><input type="checkbox" id="pu-email-suspended" <?php echo $uEmailSuspended ? 'checked' : ''; ?>> Email Suspended</label>
                </div>
            </div>
        </div>
    </div>

    <div style="margin-top:16px;display:flex;gap:8px;justify-content:flex-end;">
        <a class="btn btn-secondary" href="<?php echo $base; ?>/panel-users">Cancel</a>
        <button class="btn btn-success" onclick="submitForm()"><?php echo $isEdit ? 'Update' : 'Create'; ?></button>
    </div>
</form>

<script>
function base() { return document.body.getAttribute('data-base') || ''; }
function csrfToken() { return document.querySelector('meta[name="csrf"]').getAttribute('content'); }
async function api(path, method, body) {
    const r = await fetch(base() + path, { method, headers: {'Content-Type':'application/json','X-CSRF':csrfToken()}, body: body ? JSON.stringify(body) : undefined });
    const j = await r.json();
    if (!r.ok || !j.success) throw new Error(j.error || 'Request failed');
    return j;
}
const puId = <?php echo $uId; ?>;
const isAdminViewer = <?php echo $isAdminViewer ? 'true' : 'false'; ?>;
const isEdit = <?php echo $isEdit ? 'true' : 'false'; ?>;

async function submitForm() {
    const username = document.getElementById('pu-username').value.trim();
    const fullName = document.getElementById('pu-fullname').value.trim();
    const email = document.getElementById('pu-email').value.trim();
    const password = document.getElementById('pu-password').value;
    const retype = document.getElementById('pu-retype').value;

    if (!username) { toast('Username is required', 'err'); return; }
    if (!isEdit && password.length < 8) { toast('Password must be at least 8 characters', 'err'); return; }
    if (password !== '' && password !== retype) { toast('Passwords do not match', 'err'); return; }
    if (password !== '' && password.length < 8) { toast('Password must be at least 8 characters', 'err'); return; }

    const payload = { username: username, full_name: fullName, email: email };
    if (isAdminViewer) {
        const roleEl = document.getElementById('pu-role');
        if (roleEl) payload.role = roleEl.value;
    }
    const statusEl = document.getElementById('pu-status');
    if (statusEl) payload.status = statusEl.value;
    const demoEl = document.getElementById('pu-demo');
    payload.is_demo = demoEl && demoEl.checked ? 1 : 0;
    payload.demo_expires_at = document.getElementById('pu-demo-expires').value.trim();
    const emailSuspEl = document.getElementById('pu-email-suspended');
    payload.email_suspended = emailSuspEl && emailSuspEl.checked ? 1 : 0;
    if (password !== '') payload.password = password;

    try {
        if (puId) {
            await api('/api/panel-users/' + puId, 'PUT', payload);
        } else {
            await api('/api/panel-users', 'POST', payload);
        }
        window.location.href = base() + '/panel-users';
    } catch (e) { toast(e.message, 'err'); }
}
</script>
