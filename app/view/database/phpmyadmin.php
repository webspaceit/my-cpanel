<?php
$hostName    = $hostName ?? 'localhost';
$databases   = $databases ?? [];
$error       = $error ?? null;
$pmaLoginUrl = $pmaLoginUrl ?? '';
?>
<style>
.pma-card {
    background: #fff;
    border: 1px solid var(--border, #e3e6ea);
    border-radius: 8px;
    padding: 24px 26px 28px;
}
.pma-heading {
    font-size: 24px;
    font-weight: 700;
    color: #1f2a35;
    margin: 0 0 14px;
    line-height: 1.25;
}
.pma-hint {
    font-size: 15px;
    line-height: 1.65;
    color: #3d4852;
    margin: 0 0 22px;
    max-width: 1020px;
}
.pma-table {
    width: 100%;
    border-collapse: collapse;
}
.pma-table th {
    text-align: left;
    font-size: 13.5px;
    font-weight: 700;
    color: #27313c;
    padding: 8px 18px 12px;
    border-bottom: 1px solid var(--border, #e3e6ea);
}
.pma-table td {
    padding: 14px 18px;
    font-size: 14px;
    color: #2f3a45;
    vertical-align: middle;
}
.pma-table tbody td { border-bottom: 1px solid #eef0f2; }
.pma-table tbody tr:nth-child(odd) { background: #f4f5f6; }
.pma-table tbody tr:hover { background: #eef3f4; }
.pma-table th:last-child,
.pma-table td:last-child { text-align: right; white-space: nowrap; width: 130px; }
.pma-host { color: #2b3440; }
.pma-db-name { color: #2b3440; font-weight: 600; }
.pma-none { color: var(--muted, #7a8590); font-size: 13px; }
.pma-signin {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: var(--accent, #167a94);
    font-weight: 600;
    font-size: 14px;
    text-decoration: none;
}
.pma-signin:hover { text-decoration: underline; }
.pma-signin svg { flex: none; }
@media (max-width: 640px) {
    .pma-card { padding: 18px 14px 20px; }
    .pma-table th, .pma-table td { padding: 11px 10px; }
}
</style>

<div class="page-head">
    <div><h1>MySQL Host Selection</h1></div>
</div>

<?php if ($error): ?>
<div class="panel" style="border-color:#f5c6cb;background:#fdecea;margin-bottom:18px;">
    <div class="panel-body" style="color:#a12633;font-size:14px;">
        &#9888;&nbsp; <?php echo e($error); ?>
        <?php if ($pmaLoginUrl !== ''): ?>
        <div style="margin-top:6px;">
            <a href="<?php echo e($pmaLoginUrl); ?>" style="color:#a12633;text-decoration:underline;">Open the phpMyAdmin login page</a>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="pma-card">
    <p class="pma-hint">
        To provide the best possible performance for your website, your databases are hosted on the MySQL
        server below. Please select the database you wish to sign in to, and the panel automatically
        redirects you to phpMyAdmin with access to that database.
    </p>

    <table class="pma-table">
        <thead>
            <tr>
                <th>Hostname</th>
                <th>Database</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($databases)): ?>
            <tr>
                <td class="pma-host"><?php echo e($hostName); ?></td>
                <td><span class="pma-none">No databases</span></td>
                <td>
                    <a class="pma-signin" href="<?php echo e($base); ?>/databases/phpmyadmin/signin" target="_blank" rel="noopener">
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                            <path d="M10 17l5-5-5-5"/>
                            <path d="M15 12H3"/>
                        </svg>
                        Sign in
                    </a>
                </td>
            </tr>
            <?php else: ?>
                <?php foreach ($databases as $db): ?>
                <tr>
                    <td class="pma-host"><?php echo e($hostName); ?></td>
                    <td class="pma-db-name"><?php echo e($db); ?></td>
                    <td>
                        <a class="pma-signin"
                           href="<?php echo e($base); ?>/databases/phpmyadmin/signin?db=<?php echo rawurlencode($db); ?>"
                           target="_blank" rel="noopener"
                           title="Sign in to phpMyAdmin and open <?php echo e($db); ?> in a new tab">
                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                                <path d="M10 17l5-5-5-5"/>
                                <path d="M15 12H3"/>
                            </svg>
                            Sign in
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
