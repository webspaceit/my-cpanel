<div class="page-head">
    <h1>User Management</h1>
    <button class="btn btn-success" onclick="openCreateUser()">+ Create User</button>
</div>

<div class="search-bar">
    <input type="text" id="user-search" placeholder="Search users by name or email..." oninput="filterUsers(this.value)">
    <span class="copy" id="user-count" style="color: var(--muted); font-size: 13px;"></span>
</div>

<div class="panel">
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Created</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody id="user-list">
                <?php foreach ($users as $user): ?>
                <tr data-id="<?php echo $user['id']; ?>"
                    data-name="<?php echo htmlspecialchars($user['name']); ?>"
                    data-email="<?php echo htmlspecialchars($user['email']); ?>">
                    <td><?php echo $user['id']; ?></td>
                    <td class="user-name"><?php echo htmlspecialchars($user['name']); ?></td>
                    <td class="user-email"><?php echo htmlspecialchars($user['email']); ?></td>
                    <td><?php echo htmlspecialchars($user['created_at']); ?></td>
                    <td style="text-align:right; white-space:nowrap;">
                        <button class="btn btn-secondary btn-sm" onclick="openEditUser(this)">Edit</button>
                        <button class="btn btn-danger btn-sm" onclick="deleteUser(this)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function filterUsers(value) {
        const q = value.toLowerCase();
        document.querySelectorAll('#user-list tr').forEach(tr => {
            tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
        updateUserCount();
    }

    function updateUserCount() {
        const el = document.getElementById('user-count');
        if (el) {
            const visible = [...document.querySelectorAll('#user-list tr')].filter(tr => tr.style.display !== 'none').length;
            el.textContent = visible + ' user' + (visible === 1 ? '' : 's');
        }
    }
    updateUserCount();
</script>