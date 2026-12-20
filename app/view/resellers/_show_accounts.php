<?php
/* Show Reseller Accounts: one block per owner (root = admin-owned users, then each reseller) */
$owners = [];
foreach ($allUsers as $u) {
    if (($u['role'] ?? '') === 'reseller') {
        $owners[(int)$u['id']] = $u['username'];
    }
}
$rootAccounts = array_values(array_filter($allUsers, fn($u) => ($u['role'] ?? '') === 'user' && empty($u['owner_id'])));
$metaByOwner = $meta;
?>
<div class="page-head">
    <div>
        <h1>&#128101; Show Reseller Accounts</h1>
    </div>
</div>

<?php
$blocks = [];
$blocks[] = ['name' => 'root', 'accounts' => $rootAccounts];
foreach ($resellers as $r) {
    $rid = (int)$r['id'];
    $blocks[] = ['name' => $r['username'], 'accounts' => $accountsByOwner[$rid] ?? []];
}
foreach ($blocks as $b):
    if (!is_array($b['accounts'])) $b['accounts'] = [];
?>
<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Owner : <?php echo htmlspecialchars($b['name']); ?></strong></div>
    <div class="panel-body" style="padding:0;">
        <div style="overflow-x:auto;">
        <table class="data">
            <thead>
                <tr><th>Users</th><th>Email</th><th>Domain</th><th>IP Address</th><th>Type</th><th>Owner</th><th>Plan</th></tr>
            </thead>
            <tbody>
                <?php foreach ($b['accounts'] as $a): ?>
                <tr>
                    <td><?php echo htmlspecialchars($a['username'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($a['email'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($a['domain'] ?? '—'); ?></td>
                    <td><?php echo htmlspecialchars($a['ip'] ?? '—'); ?></td>
                    <td>User</td>
                    <td><?php echo htmlspecialchars($b['name']); ?></td>
                    <td><?php echo htmlspecialchars($a['plan'] ?? '—'); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($b['accounts'])): ?>
                <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:18px;">No accounts found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        </div>
        <div style="padding:12px 18px;border-top:1px solid var(--border);font-size:13px;">
            <strong><?php echo count($b['accounts']); ?> Accounts</strong>
            <?php if ($b['name'] !== 'root'): ?>
            <a style="margin-left:14px;" href="<?php echo $base; ?>/resellers/resource-usage?reseller=<?php echo (int)($resellers[array_search($b['name'], array_column($resellers, 'username'), true)]['id'] ?? 0); ?>">View Resource Usage</a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endforeach; ?>
