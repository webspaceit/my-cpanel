<?php
$activeSection = $activeSection ?? 'list-resellers';
$resellers = $resellers ?? [];
$accountsByOwner = $accountsByOwner ?? [];
$privileges = $privileges ?? [];
$meta = $meta ?? [];
$ips = $ips ?? [];
$usage = $usage ?? [];
$allUsers = $allUsers ?? [];
$plans = $plans ?? [];
$privSettings = $privSettings ?? ['global' => [], 'resellers' => []];
$selectedReseller = $selectedReseller ?? 0;
$isAdmin = $isAdmin ?? false;

$sectionFiles = [
    'list-resellers' => '_list.php',
    'privileges' => '_privileges.php',
    'privilege-plan' => '_privilege_plan.php',
    'add-privileges' => '_add_privileges.php',
    'email-all' => '_email_all.php',
    'shared-ip' => '_shared_ip.php',
    'ip-delegation' => '_ip_delegation.php',
    'ownership' => '_ownership.php',
    'show-accounts' => '_show_accounts.php',
    'resource-usage' => '_resource_usage.php',
    'ip-pool' => '_ip_pool.php',
];
$file = $sectionFiles[$activeSection] ?? '_list.php';
require __DIR__ . '/' . $file;
?>
<script>
function base() { return document.body.getAttribute('data-base') || ''; }
function csrfToken() { return document.querySelector('meta[name="csrf"]').getAttribute('content'); }
async function rApi(path, method, body) {
    const r = await fetch(base() + path, {
        method: method,
        headers: {'Content-Type':'application/json','X-CSRF':csrfToken()},
        body: body ? JSON.stringify(body) : undefined
    });
    const j = await r.json();
    if (!r.ok || !j.success) throw new Error(j.error || 'Request failed');
    return j;
}
</script>
