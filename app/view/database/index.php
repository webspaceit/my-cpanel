<?php
$databases  = $databases ?? [];
$error      = $error ?? null;
$serverName = $serverName ?? 'localhost';
$pwdMeta    = $pwdMeta ?? [];
$quotaMb    = 1024;
?>
<style>
.dbm-sub {
    font-size: 14px;
    color: var(--muted, #6b7580);
    margin: 6px 0 0;
    max-width: 900px;
    line-height: 1.5;
}
.dbm-card {
    background: #fff;
    border: 1px solid var(--border, #e3e6ea);
    border-radius: 10px;
    padding: 24px 26px 26px;
    margin-bottom: 24px;
    box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
}
.dbm-card-title {
    font-size: 15px;
    font-weight: 700;
    color: #1f2a35;
    margin: 0 0 20px;
    padding-bottom: 14px;
    border-bottom: 1px solid var(--border, #e3e6ea);
}
.dbm-form { max-width: 520px; }
.dbm-form label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #3b4650;
    margin-bottom: 7px;
}
.dbm-input {
    width: 100%;
    box-sizing: border-box;
    padding: 10px 12px;
    font-size: 13.5px;
    color: #26313b;
    background: #fff;
    border: 1px solid #d5dbe1;
    border-radius: 6px;
    outline: none;
    transition: border-color .15s, box-shadow .15s;
}
.dbm-input:focus {
    border-color: var(--accent, #167a94);
    box-shadow: 0 0 0 3px rgba(22, 122, 148, .12);
}
.dbm-input:disabled { background: #f3f4f6; color: #98a2ab; }
.dbm-input::placeholder { color: #9aa4ad; font-style: italic; }
.dbm-hint {
    font-size: 12.5px;
    line-height: 1.55;
    color: #7a8590;
    margin: 10px 0 18px;
}
.dbm-created {
    margin-top: 16px;
    padding: 14px 16px;
    border: 1px solid #b9e0c5;
    background: #eef9f1;
    border-radius: 8px;
    font-size: 13.5px;
    color: #1e5a32;
    line-height: 1.7;
    max-width: 560px;
    word-break: break-all;
}
.dbm-created code {
    background: #fff;
    border: 1px solid #cfe4d5;
    border-radius: 4px;
    padding: 1px 6px;
    font-size: 13px;
    color: #1f2a35;
}
.dbm-created-note { font-size: 12.5px; color: #55705f; margin-top: 4px; }

.dbm-table-wrap { overflow-x: auto; }
.dbm-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 900px;
}
.dbm-table th {
    text-align: left;
    font-size: 13px;
    font-weight: 700;
    color: #27313c;
    padding: 10px 16px 12px;
    border-bottom: 1px solid var(--border, #e3e6ea);
    white-space: nowrap;
}
.dbm-table td {
    padding: 14px 16px;
    font-size: 13.5px;
    color: #2f3a45;
    vertical-align: middle;
}
.dbm-table tbody tr { border-bottom: 1px solid #eef0f2; }
.dbm-table tbody tr:nth-child(odd) { background: #f4f5f6; }
.dbm-table tbody tr:hover { background: #eef3f4; }
.dbm-server { color: #3d4852; white-space: nowrap; }
.dbm-dbname { font-weight: 700; color: #1f2a35; }
.dbm-user {
    font-size: 12.5px;
    color: #4d5964;
    margin-top: 3px;
    white-space: nowrap;
}
.dbm-user .dbm-host { color: #8a949d; }
.dbm-nouser { font-size: 12.5px; color: #98a2ab; margin-top: 3px; font-style: italic; }

.dbm-pw {
    display: flex;
    align-items: center;
    gap: 6px;
    max-width: 360px;
}
.dbm-pw .dbm-pw-input { flex: 1; min-width: 110px; padding: 8px 10px; }
.dbm-key {
    flex: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 8px 10px;
    background: #f1f3f5;
    border: 1px solid #d5dbe1;
    border-radius: 6px;
    cursor: pointer;
    color: #4d5964;
}
.dbm-key:hover { border-color: var(--accent, #167a94); color: var(--accent, #167a94); }
.dbm-key:disabled, .dbm-save:disabled { opacity: .5; cursor: not-allowed; }
.dbm-save {
    flex: none;
    padding: 8px 16px;
    background: var(--accent, #2e9e5b);
    border: 1px solid var(--accent, #2e9e5b);
    border-radius: 6px;
    color: #fff;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}
.dbm-save:hover { filter: brightness(1.06); }
.dbm-last {
    font-size: 12px;
    color: #7a8590;
    margin-top: 6px;
}
.dbm-usage-text {
    font-size: 13px;
    font-weight: 700;
    color: #2b3440;
    white-space: nowrap;
}
.dbm-bar {
    height: 4px;
    width: 150px;
    max-width: 100%;
    background: #dfe4e8;
    border-radius: 3px;
    margin: 6px 0 4px;
    overflow: hidden;
}
.dbm-bar > span {
    display: block;
    height: 100%;
    background: var(--accent, #167a94);
    border-radius: 3px;
}
.dbm-size-note { font-size: 11.5px; color: #8a949d; white-space: nowrap; }

.dbm-signin {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: var(--accent, #167a94);
    font-weight: 600;
    font-size: 13.5px;
    text-decoration: none;
    margin-right: 14px;
}
.dbm-signin:hover { text-decoration: underline; }
.dbm-signin svg { flex: none; }
.dbm-opt {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 7px 10px;
    background: transparent;
    border: 1px solid transparent;
    border-radius: 6px;
    color: #3d4852;
    font-size: 13.5px;
    cursor: pointer;
}
.dbm-opt:hover { background: #e8ecef; }
.dbm-menu {
    position: fixed;
    z-index: 1500;
    min-width: 210px;
    background: #fff;
    border: 1px solid var(--border, #dfe3e8);
    border-radius: 8px;
    box-shadow: 0 10px 28px rgba(16, 24, 40, .18);
    padding: 6px;
}
.dbm-menu button {
    display: flex;
    align-items: center;
    gap: 8px;
    width: 100%;
    text-align: left;
    padding: 9px 10px;
    background: none;
    border: none;
    border-radius: 6px;
    font-size: 13px;
    color: #2f3a45;
    cursor: pointer;
    white-space: nowrap;
}
.dbm-menu button:hover { background: #f1f4f6; }
.dbm-menu button.danger { color: #b02a37; }
.dbm-menu button.danger:hover { background: #fdecea; }
@media (max-width: 640px) {
    .dbm-card { padding: 18px 14px 20px; }
}
</style>

<div class="page-head">
    <div>
        <h1>MySQL Databases</h1>
        <p class="dbm-sub">Create and manage the MySQL databases for this hosting package and add extra MySQL users if you need different levels of access.</p>
    </div>
    <div style="white-space:nowrap;">
        <a class="btn btn-secondary" href="<?php echo e($base); ?>/databases/advanced">Database Tools</a>
        <a class="btn btn-secondary" href="<?php echo e($base); ?>/databases/phpmyadmin">phpMyAdmin</a>
    </div>
</div>

<?php if ($error): ?>
<div class="panel" style="border-color:#f5c6cb;background:#fdecea;margin-bottom:20px;">
    <div class="panel-body" style="color:#a12633;font-size:14px;">
        &#9888;&nbsp; MySQL error: <?php echo e($error); ?>
    </div>
</div>
<?php endif; ?>

<!-- Add a New MySQL Database -->
<div class="dbm-card">
    <h2 class="dbm-card-title">Add a New MySQL Database</h2>
    <div class="dbm-form">
        <label for="new-db-name">Database Name</label>
        <input type="text" id="new-db-name" class="dbm-input" placeholder="e.g. yourdb" autocomplete="off" maxlength="64"
               onkeydown="if(event.key==='Enter'){event.preventDefault();dbmCreate();}">
        <p class="dbm-hint">
            Database names must be between 1 and 64 characters and can contain letters, digits and underscores.
            A password is generated for you and a database user that matches the database name is created.
        </p>
        <button type="button" class="btn btn-primary" id="db-create-btn" onclick="dbmCreate()">Create Database</button>
        <div id="db-created" class="dbm-created" style="display:none;"></div>
    </div>
</div>

<!-- Manage MySQL Databases -->
<div class="dbm-card">
    <h2 class="dbm-card-title">Manage MySQL Databases (<?php echo count($databases); ?>)</h2>
    <?php if (empty($databases)): ?>
        <div class="empty-state">No MySQL databases found.</div>
    <?php else: ?>
    <div class="dbm-table-wrap">
        <table class="dbm-table" id="db-manage-table">
            <thead>
                <tr>
                    <th>Server</th>
                    <th>Database/Username</th>
                    <th>Change Password</th>
                    <th>Usage</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($databases as $db): ?>
                <?php
                    $dbName = $db['name'];
                    $bytes  = (int)$db['size'];
                    if ($bytes >= 1073741824) {
                        $sizeLabel = number_format($bytes / 1073741824, 2) . ' GiB';
                    } elseif ($bytes >= 1048576) {
                        $sizeLabel = number_format($bytes / 1048576, 2) . ' MiB';
                    } elseif ($bytes >= 1024) {
                        $sizeLabel = number_format($bytes / 1024, 1) . ' KiB';
                    } else {
                        $sizeLabel = $bytes . ' B';
                    }
                    $usedMb = $bytes / 1048576;
                    $pct    = min(100, ($usedMb / $quotaMb) * 100);

                    $usersList = $db['users'] ?? [];
                    $pUser = '';
                    $pHost = '';
                    foreach ($usersList as $u) {
                        if ($pUser === '' || $u['host'] === 'localhost') {
                            $pUser = $u['user'];
                            $pHost = $u['host'];
                            if ($u['host'] === 'localhost') break;
                        }
                    }
                    $changedLabel = 'Never';
                    if (isset($pwdMeta[$dbName]['changed'])) {
                        $changedLabel = gmdate('d/m/Y', (int)$pwdMeta[$dbName]['changed'] + 6 * 3600);
                    }
                ?>
                <tr data-db="<?php echo e($dbName); ?>" data-user="<?php echo e($pUser); ?>" data-host="<?php echo e($pHost); ?>">
                    <td class="dbm-server"><?php echo e($serverName); ?></td>
                    <td>
                        <div class="dbm-dbname"><?php echo e($dbName); ?></div>
                        <?php if (empty($usersList)): ?>
                            <div class="dbm-nouser">No user</div>
                        <?php else: ?>
                            <?php foreach ($usersList as $u): ?>
                            <div class="dbm-user"><?php echo e($u['user']); ?><span class="dbm-host">@<?php echo e($u['host']); ?></span></div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="dbm-pw">
                            <input type="password" class="dbm-input dbm-pw-input" placeholder="New password" autocomplete="new-password"
                                   <?php echo $pUser === '' ? 'disabled' : ''; ?>>
                            <button type="button" class="dbm-key" title="Generate a password" onclick="dbmGenPw(this)"
                                    <?php echo $pUser === '' ? 'disabled' : ''; ?>>
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="7.5" cy="15.5" r="4.5"/>
                                    <path d="M10.7 12.3L20 3M16 7l3 3M13 10l2 2"/>
                                </svg>
                            </button>
                            <button type="button" class="dbm-save" onclick="dbmSavePw(this)"
                                    <?php echo $pUser === '' ? 'disabled' : ''; ?>>Save</button>
                        </div>
                        <div class="dbm-last">Last Changed: <span class="dbm-last-val"><?php echo e($changedLabel); ?></span></div>
                    </td>
                    <td>
                        <div class="dbm-usage-text"><?php echo number_format($usedMb, 2, '.', ''); ?> / <?php echo $quotaMb; ?> MiB</div>
                        <div class="dbm-bar"><span style="width:<?php echo number_format($pct, 1, '.', ''); ?>%"></span></div>
                        <div class="dbm-size-note"><?php echo e($sizeLabel); ?> used</div>
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                        <a class="dbm-signin"
                           href="<?php echo e($base); ?>/databases/phpmyadmin/signin?db=<?php echo rawurlencode($dbName); ?>"
                           target="_blank" rel="noopener"
                           title="Sign in to phpMyAdmin and open <?php echo e($dbName); ?> in a new tab">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                                <path d="M10 17l5-5-5-5"/>
                                <path d="M15 12H3"/>
                            </svg>
                            Sign in
                        </a>
                        <button type="button" class="dbm-opt" onclick="dbmToggleOptions(this, event)">
                            Options <span aria-hidden="true">&#9662;</span>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<script>
function dbmEsc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}

/* ---- Create database + matching user ---- */
async function dbmCreate() {
    const inp = document.getElementById('new-db-name');
    const btn = document.getElementById('db-create-btn');
    const name = inp.value.trim();
    if (!name) { toast('Enter a database name.', 'warn'); inp.focus(); return; }
    if (!/^[a-zA-Z0-9_]{1,64}$/.test(name)) {
        toast('Use letters, numbers and underscores only (max 64 characters).', 'warn');
        inp.focus();
        return;
    }
    btn.disabled = true;
    btn.textContent = 'Creating...';
    try {
        const res = await apiRequest('/databases', 'POST', { name });
        try { sessionStorage.setItem('db_created', JSON.stringify(res)); } catch (e) {}
        location.reload();
    } catch (e) {
        toast(e.message, 'err');
        btn.disabled = false;
        btn.textContent = 'Create Database';
    }
}

function dbmShowCreated() {
    let raw = null;
    try {
        raw = sessionStorage.getItem('db_created');
        if (raw) sessionStorage.removeItem('db_created');
    } catch (e) { return; }
    if (!raw) return;
    const box = document.getElementById('db-created');
    if (!box) return;
    let c = null;
    try { c = JSON.parse(raw); } catch (e) { return; }
    if (!c || !c.name) return;
    let html = '<strong>Database created: ' + dbmEsc(c.name) + '</strong>';
    if (c.user && c.user_created && c.password) {
        html += '<div>Username: <code>' + dbmEsc(c.user) + '</code></div>'
              + '<div>Password: <code>' + dbmEsc(c.password) + '</code></div>'
              + '<div class="dbm-created-note">Copy this password now. It is not shown again.</div>';
    } else if (c.user && c.user_exists) {
        html += '<div>User <code>' + dbmEsc(c.user) + '</code> already existed. It can now use this database with its current password.</div>';
    } else if (c.user) {
        html += '<div>User <code>' + dbmEsc(c.user) + '</code> was created.</div>';
    } else {
        html += '<div class="dbm-created-note">No user was created because the name is longer than 32 characters.</div>';
    }
    box.innerHTML = html;
    box.style.display = 'block';
}

/* ---- Per-database password ---- */
function dbmGenPw(btn) {
    const wrap = btn.closest('.dbm-pw');
    const inp = wrap.querySelector('.dbm-pw-input');
    const chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
    let pwd = '';
    const arr = new Uint8Array(16);
    crypto.getRandomValues(arr);
    arr.forEach(function (b) { pwd += chars[b % chars.length]; });
    inp.value = pwd;
    inp.type = 'text';
    inp.focus();
    inp.select();
}

async function dbmSavePw(btn) {
    const tr = btn.closest('tr');
    const inp = tr.querySelector('.dbm-pw-input');
    const pw = inp.value;
    const db = tr.dataset.db;
    const user = tr.dataset.user;
    const host = tr.dataset.host || 'localhost';
    if (!user) { toast('This database has no user.', 'warn'); return; }
    if (pw.length < 8) { toast('Password must be at least 8 characters.', 'warn'); inp.focus(); return; }
    btn.disabled = true;
    try {
        const res = await apiRequest('/database/db-password', 'POST', { db: db, user: user, host: host, password: pw });
        inp.value = '';
        inp.type = 'password';
        const lbl = tr.querySelector('.dbm-last-val');
        if (lbl && res.changed_label) lbl.textContent = res.changed_label;
        toast('Password changed for ' + user + '@' + host + '.');
    } catch (e) {
        toast(e.message, 'err');
    }
    btn.disabled = false;
}

/* ---- Options menu ---- */
let dbmMenu = null;
let dbmMenuBtn = null;

function dbmCloseOptions() {
    if (dbmMenu) { dbmMenu.remove(); dbmMenu = null; }
    dbmMenuBtn = null;
}

function dbmToggleOptions(btn, ev) {
    if (ev) ev.stopPropagation();
    if (dbmMenuBtn === btn) { dbmCloseOptions(); return; }
    dbmCloseOptions();
    dbmMenuBtn = btn;
    const r = btn.getBoundingClientRect();
    const m = document.createElement('div');
    m.className = 'dbm-menu';
    m.innerHTML = ''
        + '<button type="button" data-a="manage">&#128101; Manage Users</button>'
        + '<button type="button" data-a="signin">&#128121; Sign in to phpMyAdmin</button>'
        + '<button type="button" data-a="repair">&#128295; Repair Database</button>'
        + '<button type="button" data-a="rename">&#9998; Rename Database</button>'
        + '<button type="button" data-a="drop" class="danger">&#128465; Drop Database</button>';
    document.body.appendChild(m);
    let left = r.right - m.offsetWidth;
    if (left < 8) left = 8;
    m.style.top = (r.bottom + 6) + 'px';
    m.style.left = left + 'px';
    m.addEventListener('click', function (e) {
        const b = e.target.closest('button[data-a]');
        if (!b) return;
        const tr = btn.closest('tr');
        const db = tr.dataset.db;
        const a = b.dataset.a;
        dbmCloseOptions();
        if (a === 'manage') dbmManageUsers(db);
        else if (a === 'signin') window.open(BASE_URL + '/databases/phpmyadmin/signin?db=' + encodeURIComponent(db), '_blank', 'noopener');
        else if (a === 'repair') dbmRepair(db);
        else if (a === 'rename') dbmRename(db);
        else if (a === 'drop') dbmDrop(db);
    });
    dbmMenu = m;
}

document.addEventListener('click', function () { dbmCloseOptions(); });
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') dbmCloseOptions(); });
window.addEventListener('resize', dbmCloseOptions);

async function dbmManageUsers(dbName) {
    try {
        const res = await fetch(window.BASE_URL + '/api/dbusers?db=' + encodeURIComponent(dbName));
        const users = await res.json();
        openModal({ title: 'Manage Users - ' + dbName, fields: [], submit: 'Done', onSave: function () { return 'close'; } });
        const box = document.getElementById('modal-fields');
        if (!Array.isArray(users) || !users.length) {
            box.innerHTML = '<p style="color:var(--muted);font-size:14px;">No database users exist yet.</p>';
            return;
        }
        const rows = users.map(function (u) {
            return '<tr><td style="font-weight:600;">' + dbmEsc(u.user) + '@' + dbmEsc(u.host) + '</td>'
                + '<td style="text-align:right;">'
                + '<button class="btn btn-sm ' + (u.access ? 'btn-danger' : 'btn-success') + ' btn-priv"'
                + ' data-user="' + dbmEsc(u.user) + '" data-host="' + dbmEsc(u.host) + '" data-grant="' + (u.access ? 0 : 1) + '">'
                + (u.access ? '&#10005; Revoke' : '&#10003; Grant') + '</button></td></tr>';
        }).join('');
        box.innerHTML = '<div style="max-height:55vh;overflow:auto;"><table class="data">'
            + '<thead><tr><th>User</th><th style="text-align:right;">Privilege</th></tr></thead>'
            + '<tbody>' + rows + '</tbody></table></div>'
            + '<p style="font-size:12px;color:var(--muted);margin-top:10px;">Grant gives ALL PRIVILEGES on this database.</p>';
        box.querySelectorAll('.btn-priv').forEach(function (btn) {
            btn.onclick = function () {
                const granting = btn.dataset.grant === '1';
                apiRequest(granting ? '/grant' : '/revoke', 'POST', {
                    database: dbName, username: btn.dataset.user, host: btn.dataset.host
                }).then(function () {
                    toast(granting ? 'Granted.' : 'Revoked.');
                    dbmManageUsers(dbName);
                }).catch(function (e) { toast(e.message, 'err'); });
            };
        });
    } catch (e) {
        toast(e.message || 'Could not load users.', 'err');
    }
}

async function dbmRepair(db) {
    try {
        const res = await apiRequest('/database/repair', 'POST', { name: db });
        openModal({ title: 'Repair Result - ' + db, fields: [], submit: 'Close', onSave: function () { return 'close'; } });
        const box = document.getElementById('modal-fields');
        const rows = (res.results || []).map(function (r) {
            const ok = r.msg_text === 'OK' || r.msg_type === 'status';
            return '<tr><td style="font-size:12px;">' + dbmEsc(r.table) + '</td><td>' + dbmEsc(r.op) + '</td>'
                + '<td><span class="badge ' + (ok ? 'badge-ok' : 'badge-warn') + '">' + dbmEsc(r.msg_type) + '</span></td>'
                + '<td style="font-size:13px;">' + dbmEsc(r.msg_text) + '</td></tr>';
        }).join('');
        box.innerHTML = '<div style="max-height:55vh;overflow:auto;"><table class="data">'
            + '<thead><tr><th>Table</th><th>Operation</th><th>Status</th><th>Message</th></tr></thead>'
            + '<tbody>' + (rows || '<tr><td colspan="4">No tables to repair.</td></tr>') + '</tbody></table></div>';
    } catch (e) {
        toast(e.message, 'err');
    }
}

function dbmRename(db) {
    openModal({
        title: 'Rename Database - ' + db,
        fields: [{ id: 'dbm-rename', label: 'New Database Name', value: db, placeholder: 'e.g. myapp_db' }],
        submit: 'Rename',
        onSave: function () {
            const n = document.getElementById('dbm-rename').value.trim();
            if (!/^[a-zA-Z0-9_]{1,64}$/.test(n)) {
                return Promise.reject(new Error('Use letters, numbers and underscores only (max 64 characters).'));
            }
            if (n === db) return Promise.reject(new Error('Enter a new database name.'));
            return apiRequest('/database/rename', 'POST', { old: db, name: n });
        }
    });
}

async function dbmDrop(db) {
    const ok = await confirmDialog('Drop database "' + db + '"? This permanently deletes all data.');
    if (!ok) return;
    apiRequest('/database/drop', 'POST', { name: db })
        .then(function () {
            toast('Database "' + db + '" dropped.');
            setTimeout(function () { location.reload(); }, 400);
        })
        .catch(function (e) { toast(e.message, 'err'); });
}

document.addEventListener('DOMContentLoaded', dbmShowCreated);
</script>
