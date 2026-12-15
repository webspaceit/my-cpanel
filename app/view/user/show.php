<div class="page-head">
    <h1>User Details</h1>
    <a class="btn btn-secondary" href="<?php echo $base; ?>/users">&larr; Back to Users</a>
</div>

<div class="panel">
    <div class="panel-body">
        <table class="data">
            <tr><th>ID</th><td><?php echo $user['id']; ?></td></tr>
            <tr><th>Name</th><td><?php echo htmlspecialchars($user['name']); ?></td></tr>
            <tr><th>Email</th><td><?php echo htmlspecialchars($user['email']); ?></td></tr>
            <tr><th>Created</th><td><?php echo htmlspecialchars($user['created_at']); ?></td></tr>
        </table>
        <div style="margin-top:18px; display:flex; gap:10px;">
            <button class="btn btn-primary" onclick="openEditUserFromDetails(<?php echo (int) $user['id']; ?>, <?php echo e(json_encode($user['name'])); ?>, <?php echo e(json_encode($user['email'])); ?>)">Edit</button>
            <button class="btn btn-danger" onclick="deleteUserFromDetails(<?php echo $user['id']; ?>)">Delete</button>
        </div>
    </div>
</div>