<?php
$pmaCfg = $GLOBALS['panelConfig']['phpmyadmin']['url'] ?? '';
$pmaUrl = '';
if ($pmaCfg !== '') {
    $pmaUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
            . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (strpos($pmaCfg, '://') !== false) $pmaUrl = $pmaCfg;
    else $pmaUrl .= $pmaCfg;
}
$totalBytes = array_sum(array_column($databases, 'size'));
?>

<div class="page-head">
    <h1>&#128451; Database</h1>
    <?php if ($pmaUrl !== ''): ?>
    <a class="btn btn-secondary" href="<?php echo htmlspecialchars($pmaUrl); ?>" target="_blank" rel="noopener">
        &#128121;&nbsp; phpMyAdmin
    </a>
    <?php endif; ?>
</div>

<?php if (isset($error) && $error): ?>
<div class="panel" style="border-color:#f5c6cb;background:#fdecea;margin-bottom:20px;">
    <div class="panel-body" style="color:#a12633;font-size:14px;">
        &#9888;&nbsp; MySQL error: <?php echo htmlspecialchars($error); ?>
        <div style="margin-top:6px;color:#7a8590;">Check <code>app/config/config.php</code> &rarr; <code>database</code> credentials.</div>
    </div>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--accent, #3b5648);">&#128451;</div>
        <div><div class="stat-value"><?php echo count($databases); ?></div><div class="stat-label">Databases</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#4f8a5f;">&#128101;</div>
        <div><div class="stat-value"><?php echo count($users); ?></div><div class="stat-label">DB Users</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--gold-dark, #b8862f);">&#128190;</div>
        <div>
            <div class="stat-value"><?php
                echo $totalBytes > 1048576 ? number_format($totalBytes/1048576,1).' MB'
                   : ($totalBytes > 1024 ? number_format($totalBytes/1024,1).' KB' : $totalBytes.' B');
            ?></div>
            <div class="stat-label">Total Size</div>
        </div>
    </div>
</div>

<!-- ============================================================
     Tab bar
     ============================================================ -->
<div class="db-tabs">
    <button class="db-tab active" data-tab="tab-databases" onclick="switchTab(this)">&#128451; Database(s)</button>
    <button class="db-tab"        data-tab="tab-create"    onclick="switchTab(this)">Create Database</button>
    <button class="db-tab"        data-tab="tab-users"     onclick="switchTab(this)">Database User(s)</button>
    <button class="db-tab"        data-tab="tab-assign"    onclick="switchTab(this)">Add User To Database</button>
</div>

<!-- ============================================================
     TAB: Database(s)
     ============================================================ -->
<div id="tab-databases" class="db-tab-panel">
    <div class="panel">
        <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
            <div style="display:flex;align-items:center;gap:12px;">
                <span style="font-size:16px;font-weight:700;">&#128451; Database(s)</span>
            </div>
        </div>
        <div class="panel-body" style="padding:12px 18px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <button class="btn btn-danger btn-sm" id="btn-delete-selected" onclick="deleteSelected()" disabled>
                    &#128465; Delete Selected
                </button>
                <button class="btn btn-primary btn-sm" onclick="switchTab(document.querySelector('[data-tab=tab-create]'))">
                    + Add Database
                </button>
            </div>
        </div>
        <div class="panel-body" style="padding:0;">
            <?php if (empty($databases)): ?>
                <div class="empty-state">No user databases found on the MySQL server.</div>
            <?php else: ?>
            <table class="data" id="db-table">
                <thead>
                    <tr>
                        <th style="width:36px;">
                            <input type="checkbox" id="chk-all" title="Select all" onchange="toggleAll(this)">
                        </th>
                        <th>Database</th>
                        <th>Size</th>
                        <th>User(s)</th>
                        <th>Repair Database</th>
                        <th style="text-align:right;">Options</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($databases as $db): ?>
                    <?php
                        $s = $db['size'];
                        $sizeLabel = $s > 1048576 ? number_format($s/1048576,2).' MiB'
                                   : ($s > 1024 ? number_format($s/1024,1).' KiB' : $s.' B');
                    ?>
                    <tr data-db="<?php echo htmlspecialchars($db['name']); ?>">
                        <td>
                            <input type="checkbox" class="db-chk" value="<?php echo htmlspecialchars($db['name']); ?>"
                                   onchange="onCheckChange()">
                        </td>
                        <td style="font-weight:600;">&#128451;&nbsp;<?php echo htmlspecialchars($db['name']); ?></td>
                        <td><?php echo $sizeLabel; ?></td>
                        <td>
                            <?php if (empty($db['users'])): ?>
                                <span style="color:var(--muted);font-size:13px;">none</span>
                            <?php else: ?>
                                <?php foreach ($db['users'] as $u): ?>
                                <span class="badge badge-file" style="margin-right:3px;cursor:pointer;"
                                      onclick="openManageDb('<?php echo htmlspecialchars($db['name']); ?>')">
                                    &#10006;&nbsp;<?php echo htmlspecialchars($u['user']); ?>
                                </span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-primary btn-sm" onclick="repairDb('<?php echo htmlspecialchars($db['name']); ?>', this)">
                                Repair database
                            </button>
                        </td>
                        <td style="text-align:right;white-space:nowrap;">
                            <button class="btn btn-secondary btn-sm" title="Manage user privileges"
                                    onclick="openManageDb('<?php echo htmlspecialchars($db['name']); ?>')">&#128101;</button>
                            <button class="btn btn-danger btn-sm" title="Drop database"
                                    onclick="dropDb('<?php echo htmlspecialchars($db['name']); ?>', this)">&#128465;</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ============================================================
     TAB: Create Database
     ============================================================ -->
<div id="tab-create" class="db-tab-panel" style="display:none;">
    <div class="panel">
        <div class="panel-head">&#128451; Create Database</div>
        <div class="panel-body" style="max-width:480px;">
            <label for="new-db-name">Database Name</label>
            <input type="text" id="new-db-name" placeholder="e.g. myapp_db" autocomplete="off">
            <p style="font-size:12px;color:var(--muted);margin-top:6px;">
                Only letters, numbers and underscores. Max 64 characters.
            </p>
            <div style="margin-top:18px;">
                <button class="btn btn-primary" onclick="createDbInline()">Create Database</button>
            </div>
            <div id="create-db-msg" style="margin-top:14px;font-size:14px;display:none;"></div>
        </div>
    </div>
</div>

<!-- ============================================================
     TAB: Database User(s)
     ============================================================ -->
<div id="tab-users" class="db-tab-panel" style="display:none;">

    <!-- Create user form (always visible at top, matching screenshot) -->
    <div class="panel">
        <div class="panel-head" style="display:flex;align-items:center;gap:10px;">
            <span style="font-size:22px;color:var(--accent, #3b5648);">&#128451;&#43;</span>
            <span style="font-size:16px;font-weight:700;">Create Database User(s)</span>
        </div>
        <div class="panel-body" style="max-width:520px;">

            <label for="nu-user">New User</label>
            <div style="display:flex;align-items:center;border:1px solid var(--border,#d7dce2);border-radius:6px;overflow:hidden;">
                <span id="nu-prefix"
                      style="padding:9px 12px;background:#f7f8f2;color:var(--muted,#7a8590);font-size:13px;white-space:nowrap;border-right:1px solid var(--border,#d7dce2);user-select:none;">
                    <?php
                        /* Use first main domain slug as prefix, fall back to 'db_' */
                        $firstMain = null;
                        foreach ($databases as $_db) {
                            /* Use the panel's own DB name stripped of special chars */
                            break;
                        }
                        $cfg = $GLOBALS['panelConfig']['database'] ?? [];
                        $adminUser = $cfg['admin_user'] ?? 'root';
                        $dbPrefix = ($adminUser !== 'root' ? rtrim($adminUser,'_') : 'db') . '_';
                        echo htmlspecialchars($dbPrefix);
                    ?>
                </span>
                <input type="text" id="nu-user"
                       placeholder="username"
                       autocomplete="off"
                       style="border:none;border-radius:0;flex:1;min-width:0;box-shadow:none;">
            </div>

            <label for="nu-pass" style="margin-top:18px;">
                Password
                <span title="Min 6 characters. Use the generator for a strong password."
                      style="display:inline-flex;align-items:center;justify-content:center;width:16px;height:16px;background:var(--accent, #3b5648);color:#fff;border-radius:50%;font-size:10px;font-weight:700;cursor:default;margin-left:4px;">i</span>
            </label>
            <div style="display:flex;align-items:center;gap:6px;">
                <div style="position:relative;flex:1;">
                    <input type="password" id="nu-pass" autocomplete="new-password"
                           oninput="updateStrengthBar(this.value,'nu-strength')"
                           style="padding-right:44px;width:100%;box-sizing:border-box;">
                    <button type="button" onclick="togglePassVis('nu-pass',this)"
                            title="Show / hide password"
                            style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:16px;color:var(--muted,#7a8590);padding:0;">
                        &#128065;
                    </button>
                </div>
                <!-- password strength dots button (shows strength visually) -->
                <button type="button"
                        style="padding:7px 10px;background:#a2484f;border:none;border-radius:6px;color:#fff;font-size:13px;cursor:default;letter-spacing:2px;"
                        title="Password strength indicator">&#8226;&#8226;&#8226;</button>
                <!-- generate password -->
                <button type="button" onclick="generatePassword('nu-pass','nu-strength')"
                        title="Generate strong password"
                        style="padding:7px 10px;background:#f1f3ea;border:1px solid var(--border,#d7dce2);border-radius:6px;font-size:16px;cursor:pointer;">
                    &#128273;
                </button>
            </div>
            <!-- strength bar -->
            <div style="height:5px;background:#e6e9ee;border-radius:3px;margin-top:7px;overflow:hidden;">
                <div id="nu-strength" style="height:100%;width:0;border-radius:3px;transition:width .3s,background .3s;background:#a2484f;"></div>
            </div>

            <label for="nu-host" style="margin-top:18px;">Host</label>
            <select id="nu-host" style="width:auto;">
                <option value="localhost">localhost</option>
                <option value="%">Any host (%)</option>
            </select>

            <div style="margin-top:20px;">
                <button class="btn btn-primary" onclick="createUserInline()">Create</button>
            </div>
            <div id="create-user-msg" style="margin-top:12px;font-size:14px;display:none;"></div>
        </div>
    </div>

    <!-- Existing users table -->
    <div class="panel">
        <div class="panel-head">&#128101; Current Database Users</div>
        <div class="panel-body" style="padding:0;">
            <?php if (empty($users)): ?>
                <div class="empty-state">No MySQL users found.</div>
            <?php else: ?>
            <table class="data">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Host</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr data-user="<?php echo htmlspecialchars($u['user']); ?>"
                        data-host="<?php echo htmlspecialchars($u['host']); ?>">
                        <td style="font-weight:600;">&#128101;&nbsp;<?php echo htmlspecialchars($u['user']); ?></td>
                        <td><?php echo htmlspecialchars($u['host']); ?></td>
                        <td style="text-align:right;white-space:nowrap;">
                            <button class="btn btn-secondary btn-sm" onclick="openChangePassword(this)">Change Password</button>
                            <button class="btn btn-danger btn-sm" onclick="dropUser(this)">Delete</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ============================================================
     TAB: Add User To Database
     ============================================================ -->
<div id="tab-assign" class="db-tab-panel" style="display:none;">
    <div class="panel">
        <div class="panel-head">&#128101;&#128451; Add User To Database</div>
        <div class="panel-body" style="max-width:520px;">
            <label for="assign-user">MySQL User</label>
            <select id="assign-user">
                <?php foreach ($users as $u): ?>
                <option value="<?php echo htmlspecialchars($u['user']); ?>"
                        data-host="<?php echo htmlspecialchars($u['host']); ?>">
                    <?php echo htmlspecialchars($u['user'].'@'.$u['host']); ?>
                </option>
                <?php endforeach; ?>
                <?php if (empty($users)): ?>
                <option value="">— no users yet —</option>
                <?php endif; ?>
            </select>

            <label for="assign-db" style="margin-top:14px;">Database</label>
            <select id="assign-db">
                <?php foreach ($databases as $db): ?>
                <option value="<?php echo htmlspecialchars($db['name']); ?>">
                    <?php echo htmlspecialchars($db['name']); ?>
                </option>
                <?php endforeach; ?>
                <?php if (empty($databases)): ?>
                <option value="">— no databases yet —</option>
                <?php endif; ?>
            </select>

            <label style="margin-top:14px;">Privileges</label>
            <select id="assign-privs">
                <option value="all">ALL PRIVILEGES</option>
                <option value="ro">READ ONLY (SELECT)</option>
            </select>

            <div style="margin-top:20px;">
                <button class="btn btn-primary" onclick="addUserToDb()">Add User To Database</button>
            </div>
            <div id="assign-msg" style="margin-top:12px;font-size:14px;display:none;"></div>
        </div>
    </div>

    <!-- Live privilege viewer -->
    <div class="panel" id="assign-current">
        <div class="panel-head">Current Assignments</div>
        <div class="panel-body" style="padding:0;">
            <?php
            $hasAssignments = false;
            foreach ($databases as $db) {
                if (!empty($db['users'])) { $hasAssignments = true; break; }
            }
            ?>
            <?php if (!$hasAssignments): ?>
                <div class="empty-state">No user-to-database assignments yet.</div>
            <?php else: ?>
            <table class="data">
                <thead><tr><th>Database</th><th>User(s) with Access</th><th style="text-align:right;">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($databases as $db): ?>
                    <?php if (empty($db['users'])) continue; ?>
                    <?php foreach ($db['users'] as $u): ?>
                    <tr>
                        <td style="font-weight:600;">&#128451;&nbsp;<?php echo htmlspecialchars($db['name']); ?></td>
                        <td><?php echo htmlspecialchars($u['user'].'@'.$u['host']); ?></td>
                        <td style="text-align:right;">
                            <button class="btn btn-danger btn-sm"
                                onclick="revokeUser('<?php echo htmlspecialchars($db['name']); ?>','<?php echo htmlspecialchars($u['user']); ?>','<?php echo htmlspecialchars($u['host']); ?>')">
                                Revoke
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ============================================================
     Repair Result Modal (custom — no generic modal needed)
     ============================================================ -->
<div id="repair-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:1000;align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:10px;width:600px;max-width:94vw;max-height:80vh;overflow:hidden;display:flex;flex-direction:column;">
        <div style="display:flex;justify-content:space-between;align-items:center;padding:14px 18px;border-bottom:1px solid var(--border);">
            <strong id="repair-title">Repair Result</strong>
            <button onclick="document.getElementById('repair-overlay').style.display='none'"
                    style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--muted);">&times;</button>
        </div>
        <div style="overflow-y:auto;flex:1;">
            <table class="data" id="repair-table">
                <thead><tr><th>Table</th><th>Operation</th><th>Status</th><th>Message</th></tr></thead>
                <tbody id="repair-tbody"></tbody>
            </table>
        </div>
        <div style="padding:12px 18px;border-top:1px solid var(--border);text-align:right;">
            <button class="btn btn-secondary btn-sm"
                    onclick="document.getElementById('repair-overlay').style.display='none'">Close</button>
        </div>
    </div>
</div>

<!-- ============================================================
     Remote MySQL Access
     ============================================================ -->
<div class="panel" style="margin-top:8px;" id="remote-access">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#127760;&#128274; Remote MySQL Access</span>
        <button class="btn btn-success btn-sm" onclick="openAddRemoteHost()">+ Add Host</button>
    </div>
    <div class="panel-body" style="padding:0;" id="remote-table-wrap">
        <div class="empty-state" style="padding:18px;">Loading&hellip;</div>
    </div>
</div>

<!-- ============================================================
     CSS
     ============================================================ -->
<style>
.db-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 18px;
    padding-bottom: 0;
}
.db-tab {
    padding: 8px 16px;
    font-size: 12.5px;
    font-weight: 600;
    background: #fff;
    border: 1px solid var(--border);
    cursor: pointer;
    color: #47515c;
    border-radius: 999px;
    transition: color .15s, border-color .15s, background .15s;
}
.db-tab:hover  { border-color: var(--accent); color: var(--accent); }
.db-tab.active, .db-tab.active:hover { background: var(--accent, #3b5648); border-color: var(--accent, #3b5648); color: #fff; font-weight: 700; }

.db-tab-panel { display: block; }

#btn-delete-selected:not([disabled]) { opacity: 1; }
#btn-delete-selected[disabled]        { opacity: .5; cursor: not-allowed; }
</style>

<!-- ============================================================
     JavaScript
     ============================================================ -->
<script>
/* ---- Tab switching ---- */
async function switchTab(btn) {
    document.querySelectorAll('.db-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.db-tab-panel').forEach(p => p.style.display = 'none');
    btn.classList.add('active');
    document.getElementById(btn.dataset.tab).style.display = 'block';
}

/* ---- Checkbox handling ---- */
async function toggleAll(master) {
    document.querySelectorAll('.db-chk').forEach(c => c.checked = master.checked);
    onCheckChange();
}
async function onCheckChange() {
    const any = document.querySelectorAll('.db-chk:checked').length > 0;
    document.getElementById('btn-delete-selected').disabled = !any;
    const all = document.querySelectorAll('.db-chk').length;
    const checked = document.querySelectorAll('.db-chk:checked').length;
    const master = document.getElementById('chk-all');
    if (master) { master.checked = checked === all && all > 0; master.indeterminate = checked > 0 && checked < all; }
}

/* ---- Bulk delete ---- */
async function deleteSelected() {
    const names = Array.from(document.querySelectorAll('.db-chk:checked')).map(c => c.value);
    if (!names.length) return;
    if (!(await confirmDialog('Drop ' + names.length + ' database(s)?\n\n' + names.join('\n') + '\n\nThis permanently deletes ALL data.'))) return;
    apiRequest('/database/drop-bulk', 'POST', { names })
        .then(() => { toast('Dropped ' + names.length + ' database(s).'); setTimeout(() => location.reload(), 400); })
        .catch(e => toast(e.message, 'err'));
}

/* ---- Drop single ---- */
async function dropDb(name, btn) {
    if (!(await confirmDialog('Drop database "' + name + '"? This permanently deletes all data.'))) return;
    if (btn) { btn.disabled = true; btn.textContent = '…'; }
    apiRequest('/database/drop', 'POST', { name })
        .then(() => { toast('Database "' + name + '" dropped.'); setTimeout(() => location.reload(), 400); })
        .catch(e => { toast(e.message, 'err'); if (btn) { btn.disabled = false; btn.innerHTML = '&#128465;'; } });
}

/* ---- Repair ---- */
function repairDb(name, btn) {
    btn.disabled = true;
    btn.textContent = 'Repairing…';
    apiRequest('/database/repair', 'POST', { name })
        .then(data => {
            btn.disabled = false;
            btn.textContent = 'Repair database';
            if (!data.success) { toast(data.error || 'Repair failed', 'err'); return; }
            /* Show results in overlay */
            document.getElementById('repair-title').textContent = 'Repair Result — ' + name;
            const tbody = document.getElementById('repair-tbody');
            tbody.innerHTML = (data.results || []).map(r => {
                const ok = r.msg_text === 'OK' || r.msg_type === 'status';
                return `<tr>
                    <td style="font-size:12px;">${r.table}</td>
                    <td>${r.op}</td>
                    <td><span class="badge ${ok ? 'badge-ok' : 'badge-warn'}">${r.msg_type}</span></td>
                    <td style="font-size:13px;">${r.msg_text}</td>
                </tr>`;
            }).join('');
            document.getElementById('repair-overlay').style.display = 'flex';
        })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; btn.textContent = 'Repair database'; });
}

/* ---- Create database (inline tab form) ---- */
async function createDbInline() {
    const name = document.getElementById('new-db-name').value.trim();
    const msg  = document.getElementById('create-db-msg');
    if (!name) { showMsg(msg, 'Database name is required.', false); return; }
    apiRequest('/databases', 'POST', { name })
        .then(() => {
            showMsg(msg, '&#9989; Database "' + name + '" created successfully.', true);
            document.getElementById('new-db-name').value = '';
            setTimeout(() => location.reload(), 900);
        })
        .catch(e => showMsg(msg, '&#9888; ' + e.message, false));
}

/* ---- Create user ---- */
async function createUserInline() {
    const prefix = document.getElementById('nu-prefix')?.textContent.trim() ?? '';
    const suffix = document.getElementById('nu-user').value.trim();
    const host   = document.getElementById('nu-host').value;
    const pass   = document.getElementById('nu-pass').value;
    const msg    = document.getElementById('create-user-msg');
    if (!suffix) { showMsg(msg, 'Username is required.', false); return; }
    if (!pass || pass.length < 6) { showMsg(msg, 'Password must be at least 6 characters.', false); return; }
    const username = prefix + suffix;
    apiRequest('/dbusers', 'POST', { username, host, password: pass })
        .then(() => {
            showMsg(msg, '&#9989; User "' + username + '@' + host + '" created.', true);
            document.getElementById('nu-user').value = '';
            document.getElementById('nu-pass').value = '';
            updateStrengthBar('', 'nu-strength');
            setTimeout(() => location.reload(), 900);
        })
        .catch(e => showMsg(msg, '&#9888; ' + e.message, false));
}

/* ---- Password helpers ---- */
async function togglePassVis(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const isText = input.type === 'text';
    input.type = isText ? 'password' : 'text';
    btn.style.color = isText ? 'var(--muted,#7a8590)' : 'var(--accent, #3b5648)';
}

async function generatePassword(inputId, barId) {
    const chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789!@#$%^&*';
    let pwd = '';
    const arr = new Uint8Array(16);
    crypto.getRandomValues(arr);
    arr.forEach(b => { pwd += chars[b % chars.length]; });
    const input = document.getElementById(inputId);
    if (input) { input.value = pwd; input.type = 'text'; }
    updateStrengthBar(pwd, barId);
}

async function updateStrengthBar(val, barId) {
    const bar = document.getElementById(barId);
    if (!bar) return;
    let score = 0;
    if (val.length >= 6)  score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const pct   = score * 20;
    const color = score <= 1 ? '#a2484f' : score <= 2 ? 'var(--gold-dark, #b8862f)' : score <= 3 ? '#f0e04e' : score <= 4 ? '#4f8a5f' : '#4f8a5f';
    bar.style.width      = pct + '%';
    bar.style.background = color;
}

async function dropUser(btn) {
    const tr = btn.closest('tr');
    const user = tr.dataset.user, host = tr.dataset.host;
    if (!(await confirmDialog('Delete MySQL user ' + user + '@' + host + '?'))) return;
    apiRequest('/dbusers/drop', 'POST', { username: user, host })
        .then(() => { toast('User deleted.'); tr.remove(); })
        .catch(e => toast(e.message, 'err'));
}

async function openChangePassword(btn) {
    const tr   = btn.closest('tr');
    const user = tr.dataset.user, host = tr.dataset.host;
    openModal({
        title:  'Change Password — ' + user + '@' + host,
        fields: [{ id: 'new-dbpass', label: 'New Password (min 6 chars)', type: 'password' }],
        submit: 'Update Password',
        onSave: () => apiRequest('/dbusers/password', 'POST', {
            username: user, host,
            password: document.getElementById('new-dbpass').value
        })
    });
}

/* ---- Add user to database (tab form) ---- */
async function addUserToDb() {
    const userSel  = document.getElementById('assign-user');
    const username = userSel.value;
    const hostAttr = userSel.options[userSel.selectedIndex]?.dataset.host || 'localhost';
    const db       = document.getElementById('assign-db').value;
    const privs    = document.getElementById('assign-privs').value;
    const msg      = document.getElementById('assign-msg');
    if (!username || !db) { showMsg(msg, 'Select a user and a database.', false); return; }
    apiRequest('/grant', 'POST', { database: db, username, host: hostAttr })
        .then(() => {
            showMsg(msg, '&#9989; ' + username + '@' + hostAttr + ' granted access to "' + db + '".', true);
            setTimeout(() => location.reload(), 900);
        })
        .catch(e => showMsg(msg, '&#9888; ' + e.message, false));
}

async function revokeUser(db, user, host) {
    if (!(await confirmDialog('Revoke all privileges for ' + user + '@' + host + ' on "' + db + '"?'))) return;
    apiRequest('/revoke', 'POST', { database: db, username: user, host })
        .then(() => { toast('Privileges revoked.'); setTimeout(() => location.reload(), 400); })
        .catch(e => toast(e.message, 'err'));
}

/* ---- Manage DB privileges (modal) ---- */
function openManageDb(dbName) {
    fetch(window.BASE_URL + '/api/dbusers?db=' + encodeURIComponent(dbName))
        .then(r => r.json())
        .then(users => {
            openModal({ title: 'Manage Users &mdash; ' + dbName, fields: [], submit: 'Done', onSave: () => 'close' });
            if (!users.length) {
                document.getElementById('modal-fields').innerHTML =
                    '<p style="color:var(--muted);font-size:14px;">No database users exist yet.</p>';
                return;
            }
            const rows = users.map(u => `
                <tr>
                    <td style="font-weight:600;">${u.user}@${u.host}</td>
                    <td style="text-align:right;">
                        <button class="btn btn-sm ${u.access ? 'btn-danger' : 'btn-success'} btn-priv"
                                data-user="${u.user}" data-host="${u.host}" data-grant="${u.access ? 0 : 1}">
                            ${u.access ? '&#10005; Revoke' : '&#10003; Grant'}
                        </button>
                    </td>
                </tr>`).join('');
            document.getElementById('modal-fields').innerHTML = `
                <table class="data">
                    <thead><tr><th>User</th><th style="text-align:right;">Privilege</th></tr></thead>
                    <tbody>${rows}</tbody>
                </table>
                <p style="font-size:12px;color:var(--muted);margin-top:10px;">Grant gives ALL PRIVILEGES on this database.</p>`;
            document.querySelectorAll('.btn-priv').forEach(btn => {
                btn.onclick = () => {
                    const granting = btn.dataset.grant === '1';
                    apiRequest(granting ? '/grant' : '/revoke', 'POST',
                               { database: dbName, username: btn.dataset.user, host: btn.dataset.host })
                        .then(() => { toast(granting ? 'Granted.' : 'Revoked.'); openManageDb(dbName); })
                        .catch(e => toast(e.message, 'err'));
                };
            });
        })
        .catch(e => toast(e.message, 'err'));
}

/* ---- Remote MySQL Access ---- */
async function loadRemoteHosts() {
    fetch(window.BASE_URL + '/api/remote-hosts')
        .then(r => r.json())
        .then(rows => {
            const wrap = document.getElementById('remote-table-wrap');
            if (!rows.length) {
                wrap.innerHTML = '<div class="empty-state" style="padding:18px;">No remote hosts configured.</div>';
                return;
            }
            const trs = rows.map(r => `
                <tr>
                    <td style="font-weight:600;">&#128100;&nbsp;${r.user}</td>
                    <td>${r.host}</td>
                    <td style="text-align:right;">
                        <button class="btn btn-danger btn-sm" onclick="removeRemoteHost('${r.user}','${r.host}')">Remove</button>
                    </td>
                </tr>`).join('');
            wrap.innerHTML = `<table class="data">
                <thead><tr><th>User</th><th>Allowed Host / IP</th><th style="text-align:right;">Actions</th></tr></thead>
                <tbody>${trs}</tbody></table>`;
        })
        .catch(() => {
            document.getElementById('remote-table-wrap').innerHTML =
                '<div class="empty-state" style="padding:18px;color:#a12633;">Failed to load remote hosts.</div>';
        });
}

async function openAddRemoteHost() {
    const userOptions = Array.from(document.querySelectorAll('#tab-users tbody tr'))
        .map(tr => ({ value: tr.dataset.user, label: tr.dataset.user + '@' + tr.dataset.host }));
    openModal({
        title: 'Add Remote Host',
        fields: [
            userOptions.length
                ? { id: 'rmt-user', label: 'MySQL User', type: 'select', options: userOptions }
                : { id: 'rmt-user', label: 'MySQL Username', type: 'text', placeholder: 'existing db username' },
            { id: 'rmt-host', label: 'Remote Host / IP (or % for any)', type: 'text', placeholder: 'e.g. 203.0.113.5 or %' },
            { id: 'rmt-pass', label: 'Password (min 6 chars)', type: 'password' }
        ],
        submit: 'Add Host',
        onSave: () => apiRequest('/remote-hosts', 'POST', {
            username: document.getElementById('rmt-user').value.trim(),
            host:     document.getElementById('rmt-host').value.trim(),
            password: document.getElementById('rmt-pass').value
        }).then(() => loadRemoteHosts())
    });
}

async function removeRemoteHost(user, host) {
    if (!(await confirmDialog('Remove remote access for ' + user + '@' + host + '?'))) return;
    apiRequest('/remote-hosts/remove', 'POST', { username: user, host })
        .then(() => { toast('Remote host removed.'); loadRemoteHosts(); })
        .catch(e => toast(e.message, 'err'));
}

/* ---- Utilities ---- */
function showMsg(el, html, ok) {
    el.style.display = 'block';
    el.style.color   = ok ? '#1e7d34' : '#a12633';
    el.innerHTML     = html;
}

document.addEventListener('DOMContentLoaded', () => {
    loadRemoteHosts();
    const hash = location.hash.replace('#', '');
    const btn = hash ? document.querySelector('[data-tab="' + hash + '"]') : null;
    if (btn) {
        switchTab(btn);
    } else if (hash === 'remote') {
        const remote = document.getElementById('remote-access');
        if (remote) remote.scrollIntoView({behavior:'smooth'});
    }
});
</script>
