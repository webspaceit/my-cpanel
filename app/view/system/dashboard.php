<?php
/* ---------- helpers ---------- */
function dshBytes($b) {
    if ($b >= 1073741824) return number_format($b / 1073741824, 2) . ' GB';
    if ($b >= 1048576)    return number_format($b / 1048576, 1) . ' MB';
    return number_format($b / 1024, 0) . ' KB';
}
function dshUrl($href, $base) {
    return preg_match('#^https?://#', $href) ? $href : $base . $href;
}
function dshSection(string $id, string $icon, string $color, string $title, int $count = 0): void {
    echo '<section class="dsec" id="section-' . $id . '">';
    echo '<div class="dsec-head" onclick="toggleSection(\'' . $id . '\')">';
    echo '<span class="dsec-ico" style="background:color-mix(in srgb, ' . $color . ' 11%, transparent);color:' . $color . ';">' . $icon . '</span>';
    echo '<span class="dsec-title">' . $title . '</span>';
    if ($count > 0) echo '<span class="dsec-count">' . $count . '</span>';
    echo '<span class="dsec-arrow" id="arrow-' . $id . '">&#8250;</span>';
    echo '</div>';
    echo '<div class="dsec-body" id="body-' . $id . '">';
}
function dshSectionEnd(): void { echo '</div></section>'; }
function dshTile(string $icon, string $label, string $href, string $base): void {
    echo '<a class="dtile" href="' . htmlspecialchars(dshUrl($href, $base)) . '">';
    echo '<span class="dtile-ico">' . $icon . '</span>';
    echo '<span class="dtile-label">' . htmlspecialchars($label) . '</span>';
    echo '</a>';
}
/* Decorative sparkline (SVG), no data claim */
function dshSpark(string $variant = 'a', string $color = 'var(--accent, #3b5648)'): string {
    $shapes = [
        'a' => '0,22 12,20 24,24 36,12 48,16 60,8 72,14 84,6 96,12 108,10',
        'b' => '0,10 12,16 24,8 36,14 48,20 60,12 72,18 84,10 96,16 108,8',
        'c' => '0,20 12,18 24,14 36,16 48,10 60,12 72,6 84,10 96,4 108,8',
        'd' => '0,8 12,12 24,18 36,10 48,16 60,20 72,14 84,18 96,12 108,16',
        'e' => '0,16 12,12 24,18 36,26 48,18 60,14 72,20 84,12 96,16 108,10',
    ];
    $pts = $shapes[$variant] ?? $shapes['a'];
    $area = '0,30 ' . str_replace(',', ',', $pts) . ' 108,30';
    return '<svg class="spk" viewBox="0 0 108 30" preserveAspectRatio="none" aria-hidden="true">'
        . '<polygon points="' . $area . '" fill="' . $color . '" opacity=".10"/>'
        . '<polyline points="' . $pts . '" fill="none" stroke="' . $color . '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>'
        . '</svg>';
}

$diskPct  = min(100, (float) $diskPercent);
$diskCls  = $diskPct >= 90 ? 'is-danger' : ($diskPct >= 70 ? 'is-warn' : 'is-ok');
$pmaCfg   = $GLOBALS['panelConfig']['phpmyadmin']['url'] ?? '';
$pmaUrl   = '';
if ($pmaCfg !== '') {
    $pmaUrl = strpos($pmaCfg, '://') !== false
        ? $pmaCfg
        : ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
            . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $pmaCfg);
}
$userName = $_SESSION['panel_user']['full_name'] ?? $_SESSION['panel_user']['username'] ?? 'admin';
$webServer = explode(' ', $_SERVER['SERVER_SOFTWARE'] ?? 'Server')[0];
?>

<div class="dash aviro">

    <!-- ================= SEARCH CARD ================= -->
    <div class="av-search">
        <div class="av-search-row">
            <div class="av-field av-field-grow">
                <span class="av-field-ico">&#128269;</span>
                <input type="search" id="dash-search" placeholder="Search tools and features" autocomplete="off" aria-label="Search tools and features">
                <button type="button" id="dash-search-clear" class="av-clear" aria-label="Clear search">&times;</button>
            </div>
            <button type="button" class="av-btn av-btn-yellow" onclick="dshRunSearch()">SEARCH</button>
        </div>
        <div class="av-search-quick">
            <span class="av-chip">&#128193; <a href="<?php echo $base; ?>/files">File Manager</a></span>
            <span class="av-chip">&#127760; <a href="<?php echo $base; ?>/domains">Domains</a></span>
            <span class="av-chip">&#128451; <a href="<?php echo $base; ?>/databases">Databases</a></span>
            <span class="av-chip">&#9993; <a href="<?php echo $base; ?>/mail/accounts">Email</a></span>
            <span class="av-chip">&#128274; <a href="<?php echo $base; ?>/ssl">SSL</a></span>
        </div>
    </div>

    <p class="dash-search-empty" id="dash-search-empty" hidden>No tools match your search.</p>

    <!-- ================= COLOR THEME ================= -->
    <div class="av-theme" id="av-theme">
        <div class="av-theme-head">
            <span class="av-kicker">COLOR THEME</span>
            <span class="av-theme-hint">Pick a color set for the panel</span>
            <button type="button" class="av-theme-reset" onclick="avThemeReset()">Reset to default</button>
        </div>
        <div class="av-theme-presets" id="av-theme-presets"></div>
        <div class="av-theme-custom">
            <label>Top bar <input type="color" id="av-th-topbar" value="#2c4235"></label>
            <label>Sidebar <input type="color" id="av-th-sidebar" value="#3b5648"></label>
            <label>Highlight <input type="color" id="av-th-gold" value="#e3b04b"></label>
            <label>Background <input type="color" id="av-th-content" value="#eceee2"></label>
        </div>
    </div>

    <!-- ================= TITLE ROW ================= -->
    <div class="av-title-row">
        <div>
            <div class="av-kicker">DASHBOARD</div>
            <p class="av-sub">Welcome back, <?php echo htmlspecialchars($userName); ?>. Here is the state of <strong><?php echo htmlspecialchars($mainDomain); ?></strong>.</p>
        </div>
        <div class="av-actions">
            <a class="av-btn av-btn-light" href="<?php echo $base; ?>/status">SYSTEM STATUS</a>
            <a class="av-btn av-btn-green" href="<?php echo $base; ?>/files">OPEN FILE MANAGER</a>
        </div>
    </div>

    <?php
    $dshNews = (new FeatureStore())->get('news', []);
    $dshNewsItem = $dshNews['global_enduser'] ?? null;
    if (empty($dshNewsItem['text']) && !empty($dshNews['owner']['text'])) $dshNewsItem = $dshNews['owner'];
    if (!empty($dshNewsItem['text'])):
        $dshAlert = $dshNewsItem['alert'] ?? 'None';
        $dshBorder = ['Information' => '#3b82c4', 'Warning' => '#e8a13c', 'Danger' => '#c0392b'][$dshAlert] ?? 'var(--accent)';
    ?>
    <div style="margin:12px 0 0;padding:12px 16px;border-left:4px solid <?php echo $dshBorder; ?>;background:#fff;border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,.05);">
        <?php if ($dshAlert !== 'None'): ?><div style="font-size:11px;font-weight:700;text-transform:uppercase;color:<?php echo $dshBorder; ?>;">News &middot; <?php echo e($dshAlert); ?></div><?php endif; ?>
        <div style="font-size:13px;white-space:pre-wrap;"><?php echo e($dshNewsItem['text']); ?></div>
    </div>
    <?php endif; ?>

    <!-- ================= LIVE STATISTICS ================= -->
    <?php
    $stFallback = [
        'cpu'  => ['available' => false, 'pct' => 0, 'cores' => 0],
        'ram'  => ['available' => false, 'pct' => 0, 'used' => 0, 'total' => 0],
        'disk' => ['available' => $diskTotal > 0, 'pct' => $diskPercent, 'used' => $diskUsed, 'total' => $diskTotal],
        'rows' => [],
        'time' => date('Y-m-d H:i:s T'),
    ];
    $st = array_replace($stFallback, $statistics ?? []);
    $stGauges = ['cpu' => 'CPU', 'ram' => 'RAM', 'disk' => 'Disk'];
    $stPct = fn($v) => rtrim(rtrim(number_format((float)$v, 1, '.', ''), '0'), '.') . '%';
    ?>
    <section class="livestats" id="livestats" data-url="<?php echo e($base); ?>/api/statistics">
        <div class="livestats-head">
            <div class="livestats-title">Statistics</div>
            <div class="livestats-live">
                <span class="livestats-dot" id="ls-dot"></span>
                <span id="ls-time">Updated <?php echo e($st['time']); ?></span>
                <button type="button" class="livestats-refresh" onclick="lsRefresh()">Refresh</button>
            </div>
        </div>
        <div class="livestats-gauges">
            <?php foreach ($stGauges as $key => $label): $g = $st[$key]; $pct = max(0, min(100, (float)$g['pct'])); ?>
            <div class="livestat">
                <div class="stg-ring" id="ls-ring-<?php echo $key; ?>" style="--pct:<?php echo $pct; ?>;">
                    <div class="stg-inner">
                        <span class="stg-val" id="ls-val-<?php echo $key; ?>"><?php echo !empty($g['available']) ? e($stPct($pct)) : '&mdash;'; ?></span>
                        <span class="stg-sub" id="ls-sub-<?php echo $key; ?>"><?php echo !empty($g['available']) ? 'Used' : 'N/A'; ?></span>
                    </div>
                </div>
                <div class="stg-label"><?php echo e($label); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="livestats-rows" id="ls-rows">
            <?php foreach (($st['rows'] ?? []) as $label => $val): ?>
            <div class="ls-row"><span class="ls-k"><?php echo e($label); ?></span><span class="ls-v"><?php echo e($val); ?></span></div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ================= TOP: HERO + STATS ================= -->
    <div class="av-top">
        <div class="av-hero">
            <div class="av-hero-head">
                <span class="av-kicker-light">SERVER OVERVIEW</span>
                <span class="av-hero-badge">&#9728; <?php echo htmlspecialchars($webServer); ?></span>
            </div>
            <div class="av-hero-main">
                <div>
                    <div class="av-label">SERVER IP</div>
                    <div class="av-big mono"><?php echo htmlspecialchars($serverIp); ?></div>
                    <div class="av-small"><?php echo htmlspecialchars($mainDomain); ?></div>
                </div>
                <div class="av-hero-mid">
                    <div class="av-gold"><?php echo htmlspecialchars(PHP_OS_FAMILY); ?></div>
                    <div class="av-small">OPERATING SYSTEM</div>
                </div>
                <div class="av-right">
                    <div class="av-label">PHP VERSION</div>
                    <div class="av-big">PHP <?php echo htmlspecialchars($phpVersion); ?></div>
                    <div class="av-small"><?php echo htmlspecialchars($currentTime); ?></div>
                </div>
            </div>
            <div class="av-map" aria-hidden="true">
                <svg viewBox="0 0 600 150" preserveAspectRatio="none">
                    <path d="M60 105 C 190 20, 420 20, 540 95" fill="none" stroke="var(--gold, #e3b04b)" stroke-width="2" stroke-dasharray="4 5" opacity=".9"/>
                    <circle cx="60" cy="105" r="5" fill="var(--gold, #e3b04b)"/>
                    <circle cx="540" cy="95" r="5" fill="var(--gold, #e3b04b)"/>
                </svg>
                <span class="av-pin av-pin-a"><?php echo htmlspecialchars($serverIp); ?></span>
                <span class="av-pin av-pin-b"><?php echo htmlspecialchars($mainDomain); ?></span>
            </div>
            <div class="av-timeline">
                <div class="av-step">
                    <span class="av-step-dot is-on"></span>
                    <span class="av-label">WEB SERVER</span>
                    <strong><?php echo htmlspecialchars($webServer); ?></strong>
                </div>
                <div class="av-step">
                    <span class="av-step-dot is-on"></span>
                    <span class="av-label">SCRIPTING</span>
                    <strong>PHP <?php echo htmlspecialchars($phpVersion); ?></strong>
                </div>
                <div class="av-step">
                    <span class="av-step-dot is-on"></span>
                    <span class="av-label">DATABASE</span>
                    <strong>MySQL <?php echo htmlspecialchars(explode('-', $mysqlVersion)[0]); ?></strong>
                </div>
                <div class="av-step">
                    <span class="av-step-dot is-on"></span>
                    <span class="av-label">UPTIME</span>
                    <strong><?php echo htmlspecialchars($uptime); ?></strong>
                </div>
                <a class="av-btn av-btn-yellow av-step-btn" href="<?php echo $base; ?>/server/disk">VIEW USAGE &rarr;</a>
            </div>
        </div>

        <div class="av-stats">
            <a class="av-stat" href="<?php echo $base; ?>/domains">
                <div class="av-stat-head"><span class="av-stat-ico">&#127760;</span> DOMAINS</div>
                <div class="av-stat-val"><?php echo (int) $domainCount; ?></div>
                <?php echo dshSpark('a', 'var(--accent, #3b5648)'); ?>
                <div class="av-stat-note"><?php echo (int) $addonCount; ?> addon &middot; <?php echo (int) $subdomainCount; ?> sub</div>
            </a>
            <a class="av-stat" href="<?php echo $base; ?>/databases">
                <div class="av-stat-head"><span class="av-stat-ico">&#128451;</span> DATABASES</div>
                <div class="av-stat-val"><?php echo (int) $dbCount; ?></div>
                <?php echo dshSpark('b', 'var(--accent, #3b5648)'); ?>
                <div class="av-stat-note">MySQL / MariaDB</div>
            </a>
            <a class="av-stat" href="<?php echo $base; ?>/mail/accounts">
                <div class="av-stat-head"><span class="av-stat-ico">&#9993;</span> MAILBOXES</div>
                <div class="av-stat-val"><?php echo (int) $mailboxCount; ?></div>
                <?php echo dshSpark('c', '#d9a53c'); ?>
                <div class="av-stat-note">Email accounts</div>
            </a>
            <a class="av-stat" href="<?php echo $base; ?>/server/disk">
                <div class="av-stat-head"><span class="av-stat-ico">&#128190;</span> DISK USED</div>
                <div class="av-stat-val"><?php echo $diskPct; ?>%</div>
                <div class="progress av-progress"><span class="progress-fill <?php echo $diskCls; ?>" style="width:<?php echo $diskPct; ?>%"></span></div>
                <div class="av-stat-note"><?php echo dshBytes($diskUsed); ?> of <?php echo dshBytes($diskTotal); ?></div>
            </a>
        </div>
    </div>

    <!-- ================= MAIN GRID ================= -->
    <div id="dash-wrap">
        <div id="dash-left">

            <?php dshSection('domain', '&#127760;', 'var(--accent, #3b5648)', 'Domain', 9); ?>
            <div class="dtiles">
                <?php
                $domainTiles = [
                    ['&#9881;',  'Manage Domains',    '/domains#sec-all'],
                    ['&#43;',    'Add Domain',        '/domains#sec-all'],
                    ['&#128204;','Add Addon Domain',  '/domains#sec-addons'],
                    ['&#9670;',  'Subdomains',        '/domains#sec-subdomains'],
                    ['&#8596;',  'Aliases',           '/domains#sec-aliases'],
                    ['&#8618;',  'Redirects',         '/domains#sec-redirects'],
                    ['&#128203;','DNS Zone Settings', '/dns'],
                    ['&#128270;','Network Tools',     '/domains#sec-network'],
                    ['&#128274;','Manage DNSSEC',     '/dns/dnssec'],
                ];
                foreach ($domainTiles as [$i, $l, $h]) dshTile($i, $l, $h, $base);
                ?>
            </div>
            <?php dshSectionEnd(); ?>

            <?php dshSection('database', '&#128451;', '#4f7a5f', 'Database', 9); ?>
            <div class="dtiles">
                <?php
                $dbTiles = [
                    ['&#10024;',  'Database Wizard',       '/databases#tab-create'],
                    ['&#128269;', 'Manage Databases',       '/databases#tab-databases'],
                    ['&#43;',     'Add Database',           '/databases#tab-create'],
                    ['&#128101;', 'Add Database User',      '/databases#tab-users'],
                    ['&#128101;', 'Add User To Database',   '/databases#tab-assign'],
                    ['&#128203;', 'Current Databases',      '/databases#tab-databases'],
                    ['&#128101;', 'Current Database Users', '/databases#tab-users'],
                    ['&#128121;', 'phpMyAdmin',             $pmaUrl ?: '/databases'],
                    ['&#127760;', 'Remote MySQL Access',    '/databases#remote'],
                ];
                foreach ($dbTiles as [$i, $l, $h]) dshTile($i, $l, $h, $base);
                ?>
            </div>
            <?php dshSectionEnd(); ?>

            <?php dshSection('email', '&#9993;', 'var(--gold-dark, #b8862f)', 'Email', 21); ?>
            <div class="dtiles">
                <?php
                $emailTiles = [
                    ['&#9993;',   'Email Account',        '/mail/accounts#sec-accounts'],
                    ['&#127760;', 'MX Entry',             '/mail/accounts#sec-mx'],
                    ['&#128274;', 'Access Email',         '/webmail'],
                    ['&#128027;', 'SpamAssassin',         '/mail/tools?tab=spam'],
                    ['&#8626;',   'Email Forwarders',     '/mail/accounts#sec-forwarders'],
                    ['&#128260;', 'Email Router',         '/mail/tools?tab=router'],
                    ['&#9654;',   'Autoresponders',       '/mail/accounts#sec-autoresponders'],
                    ['&#128235;', 'Default Address',      '/mail/accounts#sec-default'],
                    ['&#128270;', 'Track Email Delivery', '/mail/tools?tab=track'],
                    ['&#128295;', 'Email Filters',        '/mail/accounts#sec-filters'],
                    ['&#128228;', 'Email Queue',          '/mail/tools?tab=queue'],
                    ['&#9989;',   'Email Deliverability', '/mail/tools?tab=deliverability'],
                    ['&#128229;', 'Address Importer',     '/mail/tools?tab=importer'],
                    ['&#8646;',   'Email Relayers',       '/mail/tools?tab=relayers'],
                    ['&#128200;', 'Email Sent Summary',   '/mail/accounts#sec-sent-summary'],
                    ['&#128272;', 'Encryption',           '/mail/tools?tab=encryption'],
                    ['&#128230;', 'Boxtrapper',           '/mail/tools?tab=boxtrapper'],
                    ['&#128257;', 'Email Split Delivery', '/mail/tools?tab=split'],
                    ['&#128101;', 'Mailing List',         '/mail/accounts#sec-lists'],
                    ['&#128190;', 'Email Disk Usage',     '/mail/accounts#sec-disk'],
                    ['&#128172;', 'Webmail',              '/webmail'],
                ];
                foreach ($emailTiles as [$i, $l, $h]) dshTile($i, $l, $h, $base);
                ?>
            </div>
            <?php dshSectionEnd(); ?>

            <?php dshSection('ssl', '&#128274;', '#a2484f', 'SSL', 5); ?>
            <div class="dtiles">
                <?php
                $sslTiles = [
                    ['&#128273;', 'Private Keys',         '/ssl?tab=keys'],
                    ['&#128221;', 'Cert Signing Request', '/ssl?tab=csr'],
                    ['&#128274;', 'Certificates',         '/ssl?tab=certs'],
                    ['&#128229;', 'Install Certificate',  '/ssl?tab=install'],
                    ['&#9989;',   'Automatic SSL',        '/ssl?tab=auto'],
                ];
                foreach ($sslTiles as [$i, $l, $h]) dshTile($i, $l, $h, $base);
                ?>
            </div>
            <?php dshSectionEnd(); ?>

            <?php dshSection('ftp', '&#128226;', '#a86a3d', 'FTP', 3); ?>
            <div class="dtiles">
                <?php
                $ftpTiles = [
                    ['&#9881;',  'Manage FTP',      '/ftp'],
                    ['&#43;',    'Add FTP Account', '/ftp#add'],
                    ['&#128268;','FTP Connections', '/ftp#connections'],
                ];
                foreach ($ftpTiles as [$i, $l, $h]) dshTile($i, $l, $h, $base);
                ?>
            </div>
            <?php dshSectionEnd(); ?>

            <?php dshSection('apps', '&#128241;', '#3d7a72', 'Applications', 6); ?>
            <div class="dtiles">
                <?php
                $appTiles = [
                    ['&#127279;', 'WordPress Manager', '/apps/wordpress'],
                    ['&#128640;', 'Softaculous',       '/apps/softaculous'],
                    ['&#128203;', 'List Applications', '/apps/list'],
                    ['&#43;',     'Add Applications',  '/apps/list'],
                    ['&#128312;', 'Node.js',           '/apps/node'],
                    ['&#128190;', 'Backuply',          '/apps/backuply'],
                ];
                foreach ($appTiles as [$i, $l, $h]) dshTile($i, $l, $h, $base);
                ?>
            </div>
            <?php dshSectionEnd(); ?>

            <?php dshSection('config', '&#9881;', '#5f6b5a', 'Configuration', 6); ?>
            <div class="dtiles">
                <?php
                $cfgTiles = [
                    ['&#128273;', 'API Keys',          '/config/api-keys'],
                    ['&#129302;', 'MCP Configuration', '/config/mcp'],
                    ['&#9881;',   'MultiPHP Manager',  '/config/multiphp'],
                    ['&#128221;', 'PHP INI Editor',    '/config/php-editor'],
                    ['&#128230;', 'PHP PEAR Packages', '/config/pear'],
                    ['&#128268;', 'PHP Extensions',    '/config/extensions'],
                ];
                foreach ($cfgTiles as [$i, $l, $h]) dshTile($i, $l, $h, $base);
                ?>
            </div>
            <?php dshSectionEnd(); ?>

            <?php dshSection('security', '&#128737;', '#8f4a3f', 'Security', 6); ?>
            <div class="dtiles">
                <?php
                $secTiles = [
                    ['&#128737;', 'Security Center', '/security'],
                    ['&#128293;', 'Firewall',        '/security/firewall'],
                    ['&#128683;', 'Fail2ban',        '/security/fail2ban'],
                    ['&#128272;', 'SSH Access',      '/security/ssh'],
                    ['&#128683;', 'IP Blocker',      '/security/ip-blocker'],
                    ['&#128274;', 'SSL / TLS',       '/ssl'],
                ];
                foreach ($secTiles as [$i, $l, $h]) dshTile($i, $l, $h, $base);
                ?>
            </div>
            <?php dshSectionEnd(); ?>

            <?php dshSection('utils', '&#128736;', '#9c7a2e', 'Server Utilities', 19); ?>
            <div class="dtiles">
                <?php
                $utilTiles = [
                    ['&#127760;',  'Import from Webuzo',      '/server/imports?source=webuzo'],
                    ['&#9003;',    'Terminal',                '/server/terminal'],
                    ['&#128193;',  'File Manager',            '/files'],
                    ['&#128220;',  'Login Logs',              '/server/login-logs'],
                    ['&#9200;',    'Cron Jobs',               '/cron'],
                    ['&#9881;',    'Import from cPanel',      '/server/imports?source=cpanel'],
                    ['&#128229;',  'Import from DirectAdmin', '/server/imports?source=directadmin'],
                    ['&#128229;',  'Import from ISPConfig',   '/server/imports?source=ispconfig'],
                    ['&#128220;',  'Error Log',               '/logs'],
                    ['&#128229;',  'Download Log',            '/server/download-log'],
                    ['&#128200;',  'Bandwidth',               '/server/bandwidth'],
                    ['&#128190;',  'Disk Usage',              '/server/disk'],
                    ['&#9881;',    'MIME Types',              '/server/mime'],
                    ['&#128197;',  'Error Pages',             '/server/error-pages'],
                    ['&#128101;',  'Visitors',                '/server/visitors'],
                    ['&#128241;',  'Git Version Control',     '/server/git'],
                    ['&#128241;',  'Git Deployment',          '/git-deploy'],
                    ['&#128190;',  'Web Disk',                '/server/webdisk'],
                    ['&#128190;',  'Backups &amp; Restore',   '/backups'],
                ];
                foreach ($utilTiles as [$i, $l, $h]) dshTile($i, $l, $h, $base);
                ?>
            </div>
            <?php dshSectionEnd(); ?>

            <?php dshSection('plans', '&#128203;', '#5f6b5a', 'Plans', (int)($planCount ?? 0)); ?>
            <div class="dtiles">
                <?php
                $planTiles = [
                    ['&#128203;', 'List Plans', '/plans'],
                    ['&#43;',     'Add Plan', '/plans'],
                    ['&#9881;',   'Feature Sets', '/plans'],
                    ['&#43;',     'Add Feature Sets', '/plans'],
                    ['&#128683;', 'Disable Features', '/plans'],
                ];
                foreach ($planTiles as [$i, $l, $h]) dshTile($i, $l, $h, $base);
                ?>
            </div>
            <?php dshSectionEnd(); ?>

            <?php dshSection('resellers', '&#128101;', '#3d7a72', 'Resellers', (int)($resellerCount ?? 0)); ?>
            <div class="dtiles">
                <?php
                $resellerTiles = [
                    ['&#128101;', 'List Resellers', '/resellers'],
                    ['&#9881;',   'Reseller Privileges', '/resellers/privileges'],
                    ['&#128203;', 'Reseller Privileges Plan', '/resellers/privilege-plan'],
                    ['&#43;',     'Add Reseller Privileges', '/resellers/add-privileges'],
                    ['&#9993;',   'Email All Resellers', '/resellers/email-all'],
                    ['&#127760;','Reseller\'s Shared IP', '/resellers/shared-ip'],
                    ['&#128268;','Reseller\'s IP Delegation', '/resellers/ip-delegation'],
                    ['&#8618;',   'Change Ownership', '/resellers/ownership'],
                    ['&#128101;','Show Reseller Accounts', '/resellers/show-accounts'],
                    ['&#128200;','Reseller Resource Usage', '/resellers/resource-usage'],
                ];
                foreach ($resellerTiles as [$i, $l, $h]) dshTile($i, $l, $h, $base);
                ?>
            </div>
            <?php dshSectionEnd(); ?>

        </div><!-- /dash-left -->

        <!-- ================= SIDEBAR ================= -->
        <div id="dash-right">

            <div class="dw">
                <div class="dw-head" onclick="toggleWidget('usage')">
                    <span>&#128202; Resource Usage</span>
                    <span class="dw-arrow" id="arrow-usage">&#8250;</span>
                </div>
                <div class="dw-body" id="body-usage">
                    <div class="res-row">
                        <span class="res-label">Disk</span>
                        <span class="res-value"><?php echo dshBytes($diskUsed); ?> / <?php echo dshBytes($diskTotal); ?></span>
                    </div>
                    <div class="progress" style="margin:2px 0 8px;"><span class="progress-fill <?php echo $diskCls; ?>" style="width:<?php echo $diskPct; ?>%"></span></div>
                    <div class="res-row"><span class="res-label">Domains</span><span class="res-value"><?php echo (int) $domainCount; ?></span></div>
                    <div class="res-row"><span class="res-label">Databases</span><span class="res-value"><?php echo (int) $dbCount; ?></span></div>
                    <div class="res-row"><span class="res-label">Mailboxes</span><span class="res-value"><?php echo (int) $mailboxCount; ?></span></div>
                    <div class="res-row"><span class="res-label">Uptime</span><span class="res-value"><?php echo htmlspecialchars($uptime); ?></span></div>
                </div>
            </div>

            <div class="dw">
                <div class="dw-head" onclick="toggleWidget('server-status')">
                    <span>&#9889; Server Status</span>
                    <span class="dw-arrow" id="arrow-server-status">&#8250;</span>
                </div>
                <div class="dw-body" id="body-server-status">
                    <?php
                    $statusRows = [
                        ['Disk Usage',        dshBytes($diskUsed) . ' / ' . dshBytes($diskTotal), $diskPct],
                        ['Database Usage',    (int) $dbCount,     0],
                        ['Email Account Usage', (int) $mailboxCount, 0],
                        ['Addon Domains',     (int) $addonCount,   0],
                        ['Parked Domains',    (int) $parkedCount,  0],
                        ['Subdomains',        (int) $subdomainCount, 0],
                    ];
                    foreach ($statusRows as [$label, $value, $pct]): ?>
                    <div class="res-row">
                        <span class="res-label"><?php echo htmlspecialchars($label); ?></span>
                        <span class="res-value"><?php echo htmlspecialchars((string) $value); ?></span>
                    </div>
                    <?php if ($pct > 0): ?>
                    <div class="progress" style="margin:2px 0 8px;"><span class="progress-fill" style="width:<?php echo $pct; ?>%"></span></div>
                    <?php endif; endforeach; ?>
                </div>
            </div>

            <div class="dw">
                <div class="dw-head" onclick="toggleWidget('server-info')">
                    <span>&#128187; Server Info</span>
                    <span class="dw-arrow" id="arrow-server-info">&#8250;</span>
                </div>
                <div class="dw-body" id="body-server-info">
                    <div class="info-grid">
                        <div class="info-box">
                            <span class="info-ico">&#128187;</span>
                            <strong>PHP <?php echo htmlspecialchars($phpVersion); ?></strong>
                            <small>Scripting</small>
                        </div>
                        <div class="info-box">
                            <span class="info-ico">&#128451;</span>
                            <strong>MySQL <?php echo htmlspecialchars(explode('-', $mysqlVersion)[0]); ?></strong>
                            <small>Database</small>
                        </div>
                        <div class="info-box">
                            <span class="info-ico">&#127754;</span>
                            <strong><?php echo htmlspecialchars($webServer); ?></strong>
                            <small>Web server</small>
                        </div>
                        <div class="info-box">
                            <span class="info-ico">&#128268;</span>
                            <strong><?php echo htmlspecialchars(PHP_OS_FAMILY); ?></strong>
                            <small>OS</small>
                        </div>
                    </div>
                    <div class="res-row" style="margin-top:6px;">
                        <span class="res-label">Server IP</span>
                        <span class="res-value mono"><?php echo htmlspecialchars($serverIp); ?></span>
                    </div>
                    <div class="res-row">
                        <span class="res-label">Current time</span>
                        <span class="res-value"><?php echo htmlspecialchars($currentTime); ?></span>
                    </div>
                </div>
            </div>

        </div><!-- /dash-right -->
    </div><!-- /dash-wrap -->
</div><!-- /dash -->

<style>
/* ================= AVIRO GREEN THEME (dashboard content) ================= */
.dash.aviro { color: #2b332e; }
.dash.aviro a { color: inherit; }
.dash.aviro a.av-btn-green { color: #fff; }
.dash.aviro a.av-btn-light { color: #2b332e; }
.dash.aviro a.av-btn-yellow { color: #2c3a2e; }

/* ---------- search card ---------- */
.av-search {
    background: #fff;
    border: 1px solid #e3e6da;
    border-radius: 20px;
    padding: 14px 16px;
    margin-bottom: 18px;
    box-shadow: 0 8px 24px color-mix(in srgb, var(--accent-dark) 6%, transparent);
}
.av-search-row { display: flex; gap: 10px; align-items: center; }
.av-field {
    display: flex; align-items: center; gap: 10px;
    background: #f3f4ee; border: 1px solid #e3e6da; border-radius: 999px;
    padding: 0 16px; height: 44px;
}
.av-field-grow { flex: 1; min-width: 0; }
.av-field:focus-within { border-color: #b9cbbd; background: #fff; }
.av-field-ico { color: #7c857d; font-size: 14px; }
.av-field input { flex: 1; min-width: 0; border: none; outline: none; background: transparent; font: inherit; font-size: 14px; color: #2b332e; }
.av-field input::placeholder { color: #8b948c; }
.av-clear { display: none; border: none; background: #e4e7dc; color: #5d665e; width: 24px; height: 24px; border-radius: 50%; cursor: pointer; font-size: 16px; line-height: 1; }
.av-field.has-value .av-clear { display: block; }
.av-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    height: 44px; padding: 0 26px; border-radius: 999px; border: none;
    font-size: 12px; font-weight: 700; letter-spacing: .08em; cursor: pointer;
    white-space: nowrap; transition: transform .1s, filter .15s;
}
.av-btn:hover { transform: translateY(-1px); filter: brightness(1.04); }
.av-btn-yellow { background: var(--gold, #e3b04b); color: #2c3a2e; }
.av-btn-green { background: var(--accent, #3b5648); color: #fff; }
.av-btn-light { background: #fff; color: #2b332e; border: 1px solid #dfe3d6; }
.av-search-quick { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
.av-chip {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 14px; border-radius: 999px; background: #f1f3ea; border: 1px solid #e3e6da;
    font-size: 12px; color: var(--accent, #3b5648); font-weight: 600;
}
.av-chip a:hover { color: var(--gold-dark, #b8862f); }

/* ---------- title row ---------- */
.av-title-row { display: flex; align-items: flex-end; justify-content: space-between; gap: 16px; margin-bottom: 16px; flex-wrap: wrap; }
.av-kicker { font-size: 12px; font-weight: 800; letter-spacing: .18em; color: var(--accent-dark, #2c4235); }
.av-kicker-light { font-size: 11px; font-weight: 700; letter-spacing: .18em; color: color-mix(in srgb, #fff 78%, var(--accent)); }
.av-sub { font-size: 13px; color: #6b756c; margin-top: 4px; }
.av-sub strong { color: var(--accent-dark, #2c4235); }
.av-actions { display: flex; gap: 10px; flex-wrap: wrap; }

/* ---------- top grid ---------- */
.av-top { display: grid; grid-template-columns: minmax(0, 1.75fr) minmax(0, 1fr); gap: 16px; margin-bottom: 18px; }

/* hero */
.av-hero {
    position: relative; overflow: hidden;
    border-radius: 24px; padding: 22px 24px 18px;
    background: linear-gradient(150deg, color-mix(in srgb, var(--accent) 88%, #fff) 0%, color-mix(in srgb, var(--accent) 55%, var(--accent-dark)) 55%, var(--accent-dark) 100%);
    color: #eef4ea;
    box-shadow: 0 16px 36px color-mix(in srgb, var(--accent-dark) 22%, transparent);
    display: flex; flex-direction: column; gap: 14px;
}
.av-hero-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
.av-hero-badge { font-size: 12px; color: #e9f0e5; background: rgba(255,255,255,.08); padding: 5px 12px; border-radius: 999px; }
.av-hero-main { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; }
.av-label { font-size: 10.5px; font-weight: 700; letter-spacing: .14em; color: color-mix(in srgb, #fff 70%, var(--accent)); }
.av-big { font-size: 30px; font-weight: 800; line-height: 1.1; color: #fff; margin-top: 4px; word-break: break-word; }
.av-small { font-size: 12px; color: color-mix(in srgb, #fff 82%, var(--accent)); margin-top: 4px; }
.av-hero-mid { text-align: center; padding-top: 2px; }
.av-gold { font-size: 26px; font-weight: 800; color: var(--gold, #e3b04b); line-height: 1.1; }
.av-right { text-align: right; }

.av-map {
    position: relative; height: 110px; border-radius: 16px; overflow: hidden;
    background-color: var(--accent-dark);
    background-image: radial-gradient(rgba(255,255,255,.20) 1.1px, transparent 1.3px);
    background-size: 11px 11px;
}
.av-map svg { position: absolute; inset: 0; width: 100%; height: 100%; }
.av-pin { position: absolute; font-size: 10px; font-weight: 700; color: #fff; background: rgba(0,0,0,.25); padding: 2px 7px; border-radius: 6px; white-space: nowrap; }
.av-pin-a { left: 9%; top: 64%; }
.av-pin-b { right: 8%; top: 54%; }

.av-timeline {
    display: flex; align-items: flex-end; gap: 18px; flex-wrap: wrap;
    padding-top: 12px; border-top: 1px solid rgba(255,255,255,.12);
}
.av-step { display: flex; flex-direction: column; gap: 3px; min-width: 78px; }
.av-step-dot { width: 9px; height: 9px; border-radius: 50%; background: rgba(255,255,255,.38); margin-bottom: 4px; }
.av-step-dot.is-on { background: var(--gold, #e3b04b); box-shadow: 0 0 0 3px color-mix(in srgb, var(--gold) 22%, transparent); }
.av-step strong { font-size: 12.5px; color: #fff; font-weight: 700; }
.av-step-btn { margin-left: auto; height: 38px; padding: 0 18px; }

/* stat cards */
.av-stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
.av-stat {
    display: flex; flex-direction: column;
    background: #fff; border: 1px solid #e3e6da; border-radius: 20px;
    padding: 14px 16px 12px; min-width: 0;
    box-shadow: 0 4px 14px color-mix(in srgb, var(--accent-dark) 5%, transparent);
    transition: transform .12s, box-shadow .15s, border-color .15s;
}
.av-stat:hover { transform: translateY(-2px); border-color: #c9d6c6; box-shadow: 0 12px 24px color-mix(in srgb, var(--accent-dark) 10%, transparent); }
.av-stat-head { display: flex; align-items: center; gap: 6px; font-size: 10px; font-weight: 700; letter-spacing: .12em; color: #7c857d; }
.av-stat-ico { font-size: 13px; }
.av-stat-val { font-size: 26px; font-weight: 800; color: #24382e; line-height: 1.15; margin: 6px 0 2px; }
.av-stat-note { font-size: 11px; color: #7c857d; margin-top: 4px; }
.av-progress { height: 6px; margin-top: 8px; }
.spk { width: 100%; height: 34px; display: block; margin-top: 2px; }

/* ---------- sections ---------- */
#dash-wrap { display: flex; gap: 18px; align-items: flex-start; }
#dash-left  { flex: 1; min-width: 0; }
#dash-right { width: 300px; flex-shrink: 0; }

.dsec {
    background: #fff;
    border: 1px solid #e3e6da;
    border-radius: 20px;
    margin-bottom: 16px;
    overflow: hidden;
    box-shadow: 0 4px 14px color-mix(in srgb, var(--accent-dark) 5%, transparent);
}
.dsec-head {
    display: flex; align-items: center; gap: 12px;
    padding: 14px 18px;
    cursor: pointer; user-select: none;
    border-bottom: 1px solid #eef0e6;
    background: #fff;
    transition: background .15s;
}
.dsec-head:hover { background: #f7f8f2; }
.dsec-ico { width: 34px; height: 34px; flex-shrink: 0; border-radius: 10px; display: grid; place-items: center; font-size: 16px; }
.dsec-title { font-size: 14px; font-weight: 700; color: #24382e; letter-spacing: .02em; }
.dsec-count { margin-left: 2px; padding: 1px 9px; border-radius: 999px; background: color-mix(in srgb, var(--gold) 18%, #fff); color: var(--gold-dark, #b8862f); font-size: 11px; font-weight: 700; }
.dsec-arrow { margin-left: auto; color: #9aa596; font-size: 18px; line-height: 1; transition: transform .2s; }
.dsec-body { padding: 16px 18px; }
.dtiles { display: grid; grid-template-columns: repeat(auto-fill, minmax(118px, 1fr)); gap: 10px; }
.dtile {
    display: flex; flex-direction: column; align-items: center; gap: 9px;
    padding: 15px 8px 13px;
    border: 1px solid #e7eadf; border-radius: 14px;
    background: #fafbf5; color: #2b332e;
    text-align: center;
    transition: transform .12s, box-shadow .15s, border-color .15s, background .15s;
}
.dtile:hover { transform: translateY(-2px); border-color: var(--gold, #e3b04b); background: #fff; box-shadow: 0 8px 18px color-mix(in srgb, var(--accent-dark) 10%, transparent); }
.dtile-ico { font-size: 21px; line-height: 1; height: 26px; display: grid; place-items: center; color: var(--accent, #3b5648); }
.dtile-label { font-size: 11.5px; font-weight: 600; line-height: 1.3; color: #3d473f; }

/* sidebar widgets */
.dw { background: #fff; border: 1px solid #e3e6da; border-radius: 20px; margin-bottom: 14px; overflow: hidden; box-shadow: 0 4px 14px color-mix(in srgb, var(--accent-dark) 5%, transparent); }
.dw-head {
    display: flex; align-items: center; justify-content: space-between;
    padding: 13px 16px; font-weight: 700; font-size: 12.5px; letter-spacing: .04em; color: #24382e;
    cursor: pointer; user-select: none; background: #f7f8f2; border-bottom: 1px solid #eef0e6;
}
.dw-head:hover { background: #f1f3ea; }
.dw-arrow { color: #9aa596; font-size: 17px; line-height: 1; transition: transform .2s; }
.dw-body { padding: 12px 16px; }
.res-row { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 7px 0; border-bottom: 1px solid #f0f2e8; font-size: 12.5px; }
.res-row:last-child { border-bottom: none; }
.res-label { color: #7c857d; }
.res-value { font-weight: 600; color: #24382e; text-align: right; word-break: break-word; }
.info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.info-box { display: flex; flex-direction: column; align-items: center; gap: 2px; padding: 12px 8px; border-radius: 12px; background: #f7f8f2; border: 1px solid #eef0e6; text-align: center; }
.info-ico { font-size: 21px; line-height: 1.2; color: var(--accent, #3b5648); }
.info-box strong { font-size: 12px; font-weight: 700; color: #24382e; }
.info-box small { font-size: 10.5px; color: #7c857d; }
.dash-search-empty { margin: -6px 0 18px; padding: 22px 18px; text-align: center; font-size: 13px; color: #7c857d; background: #fff; border: 1px dashed #d7dccd; border-radius: 16px; }
.dsh-hide { display: none !important; }

/* progress colors */
.progress { background: #eef0e6; border-radius: 999px; overflow: hidden; }
.progress-fill { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--accent, #3b5648), color-mix(in srgb, var(--accent) 55%, #fff)); }
.progress-fill.is-warn { background: linear-gradient(90deg, #d9a53c, var(--gold, #e3b04b)); }
.progress-fill.is-danger { background: linear-gradient(90deg, #c46a4f, #a2484f); }
.progress-fill.is-ok { background: linear-gradient(90deg, var(--accent, #3b5648), color-mix(in srgb, var(--accent) 55%, #fff)); }

/* responsive */
@media (max-width: 1150px) {
    .av-top { grid-template-columns: 1fr; }
    #dash-right { width: 260px; }
    .dtiles { grid-template-columns: repeat(auto-fill, minmax(104px, 1fr)); }
}
@media (max-width: 860px) {
    .av-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    #dash-wrap { flex-direction: column; }
    #dash-right { width: 100%; }
}
@media (max-width: 520px) {
    .av-search { padding: 12px; border-radius: 16px; }
    .av-search-row { flex-direction: column; align-items: stretch; }
    .av-btn { height: 42px; padding: 0 18px; }
    .av-hero { padding: 18px 16px 14px; border-radius: 18px; }
    .av-big { font-size: 23px; }
    .av-stats { gap: 10px; }
    .av-stat { padding: 12px; border-radius: 16px; }
    .av-stat-val { font-size: 22px; }
    .dsec-body { padding: 14px 12px; }
    .dtiles { grid-template-columns: repeat(3, 1fr); gap: 8px; }
    .dtile { padding: 12px 4px 10px; gap: 7px; }
    .dtile-label { font-size: 11px; }
    .av-step-btn { margin-left: 0; }
}
/* ---------- color theme card ---------- */
.av-theme { background:#fff; border:1px solid #e3e6da; border-radius:16px; padding:14px 16px; margin-bottom:14px; }
.av-theme-head { display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:10px; }
.av-theme-hint { color:#7c857d; font-size:12px; }
.av-theme-reset { margin-left:auto; background:#fff; border:1px solid #e3e6da; color:var(--accent, #3b5648); border-radius:999px; padding:5px 12px; font-size:11.5px; font-weight:700; cursor:pointer; font-family:inherit; }
.av-theme-reset:hover { border-color: var(--gold); }
.av-theme-presets { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:10px; }
.av-theme-preset { display:flex; align-items:center; gap:8px; background:#f7f8f2; border:2px solid #e3e6da; border-radius:10px; padding:6px 10px; font-family:inherit; font-size:12px; font-weight:600; color:#2b332e; cursor:pointer; }
.av-theme-preset:hover { border-color:#b9c7b6; }
.av-theme-preset.is-active { border-color: var(--gold); background:#fff; box-shadow:0 0 0 2px color-mix(in srgb, var(--gold) 25%, transparent); }
.av-theme-dots { display:inline-flex; border-radius:50%; overflow:hidden; border:1px solid rgba(0,0,0,.08); }
.av-theme-dots i { width:12px; height:12px; display:block; }
.av-theme-custom { display:flex; gap:14px; flex-wrap:wrap; align-items:center; }
.av-theme-custom label { display:flex; align-items:center; gap:6px; font-size:11.5px; font-weight:600; color:#5f6b5a; }
.av-theme-custom input[type=color] { width:30px; height:24px; padding:0; border:1px solid #e3e6da; border-radius:6px; background:#fff; cursor:pointer; }
@media (max-width:640px) { .av-theme-custom { gap:10px; } }
/* ---------- live statistics (Webuzo-style) ---------- */
.livestats { background:#fff; border:1px solid #e3e6da; border-radius:20px; padding:0 0 8px; margin:0 0 18px; box-shadow:0 4px 14px color-mix(in srgb, var(--accent-dark) 5%, transparent); overflow:hidden; }
.livestats-head { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; padding:16px 22px 12px; border-bottom:1px solid #eef0e6; }
.livestats-title { font-size:19px; font-weight:800; color:#24382e; padding-left:12px; border-left:3px solid var(--accent, #3b5648); line-height:1.1; }
.livestats-live { display:flex; align-items:center; gap:8px; font-size:12px; color:#7c857d; flex-wrap:wrap; }
.livestats-dot { width:8px; height:8px; border-radius:50%; background:#3fae6a; box-shadow:0 0 0 3px rgba(63,174,106,.2); }
.livestats-dot.is-stale { background:#c0392b; box-shadow:0 0 0 3px rgba(192,57,43,.18); }
.livestats-refresh { border:1px solid #d9ded2; background:#f7f8f2; color:#2b332e; border-radius:8px; padding:5px 12px; font-size:12px; font-weight:700; cursor:pointer; font-family:inherit; }
.livestats-refresh:hover { border-color: var(--accent, #3b5648); }
.livestats-gauges { display:flex; justify-content:space-around; align-items:flex-start; gap:16px; flex-wrap:wrap; padding:24px 18px 18px; border-bottom:1px solid #eef0e6; }
.livestat { display:flex; flex-direction:column; align-items:center; gap:10px; min-width:130px; }
.stg-ring { --pct: 0; width:116px; height:116px; border-radius:50%; background:conic-gradient(var(--accent, #3b5648) calc(var(--pct) * 1%), #e8ecf3 0); display:flex; align-items:center; justify-content:center; }
.stg-inner { width:90px; height:90px; border-radius:50%; background:#fff; display:flex; flex-direction:column; align-items:center; justify-content:center; }
.stg-val { font-size:21px; font-weight:800; color:#1f2933; line-height:1.1; }
.stg-sub { font-size:10.5px; color:#7c857d; margin-top:3px; }
.stg-label { font-size:14px; font-weight:700; color:#24382e; }
.livestats-rows { padding:6px 22px 4px; }
.ls-row { display:flex; align-items:center; gap:14px; padding:9px 0; border-bottom:1px solid #f0f2ea; font-size:13px; }
.ls-row:last-child { border-bottom:none; }
.ls-k { flex:0 0 38%; max-width:320px; font-weight:700; color:#24382e; }
.ls-v { flex:1 1 auto; color:#3a423c; word-break:break-word; }
@media (max-width:520px) {
    .livestats-head { padding:14px 16px 10px; }
    .livestats-gauges { padding:18px 8px 14px; gap:10px; }
    .stg-ring { width:98px; height:98px; }
    .stg-inner { width:76px; height:76px; }
    .stg-val { font-size:18px; }
    .livestats-rows { padding:4px 16px 4px; }
    .ls-row { flex-direction:column; align-items:flex-start; gap:2px; }
    .ls-k { flex:none; max-width:none; }
}
</style>

<script>
function toggleSection(id) {
    const body  = document.getElementById('body-'  + id);
    const arrow = document.getElementById('arrow-' + id);
    if (!body) return;
    const isOpen = body.dataset.open !== 'false';
    body.style.display = isOpen ? 'none' : 'block';
    body.dataset.open  = isOpen ? 'false' : 'true';
    if (arrow) arrow.style.transform = isOpen ? 'rotate(90deg)' : '';
}
function toggleWidget(id) { toggleSection(id); }

/* ---------------- dashboard search ---------------- */
function dshRunSearch() {
    const box   = document.getElementById('dash-search');
    const wrap  = box ? box.closest('.av-field') : null;
    const clear = document.getElementById('dash-search-clear');
    const empty = document.getElementById('dash-search-empty');
    if (!box) return;
    const q = box.value.trim().toLowerCase();
    if (wrap) wrap.classList.toggle('has-value', q !== '');
    if (clear) clear.hidden = q === '';

    let total = 0;
    document.querySelectorAll('#dash-left .dsec').forEach(sec => {
        let shown = 0;
        sec.querySelectorAll('.dtile').forEach(tile => {
            const label = tile.querySelector('.dtile-label');
            const text  = (label ? label.textContent : tile.textContent) || '';
            const hit   = q === '' || text.toLowerCase().indexOf(q) !== -1;
            tile.classList.toggle('dsh-hide', !hit);
            if (hit) shown++;
        });
        sec.classList.toggle('dsh-hide', shown === 0);
        if (q !== '' && shown > 0) {
            const body = sec.querySelector('.dsec-body');
            if (body) { body.style.display = 'block'; body.dataset.open = 'true'; }
        }
        total += shown;
    });
    if (empty) empty.hidden = !(q !== '' && total === 0);
}

/* ---------------- color theme ---------------- */
const AV_THEME_KEY = 'panelThemeColor';
const AV_THEME_MAP = { topbar: '--topbar-bg', sidebar: '--sidebar-bg', accent: '--accent', accentDark: '--accent-dark', gold: '--gold', goldDark: '--gold-dark', content: '--content-bg', section: '--section-bg', onGold: '--on-gold' };
const AV_THEMES = {
    aviro:    { name: 'Aviro Green',  topbar: '#2c4235', sidebar: '#3b5648', accent: '#3b5648', accentDark: '#2c4235', gold: '#e3b04b', goldDark: '#b8862f', content: '#eceee2', section: '#2c4235', onGold: '#24382e' },
    webspace: { name: 'Web Space IT', topbar: '#143d0a', sidebar: '#245f15', accent: '#2b6e1a', accentDark: '#17490c', gold: '#e01818', goldDark: '#b31212', content: '#eef1ec', section: '#17490c', onGold: '#ffffff' },
    ocean:    { name: 'Ocean Blue',   topbar: '#12304a', sidebar: '#1b4a6b', accent: '#1f5f8b', accentDark: '#123b57', gold: '#f0a93b', goldDark: '#c27f1c', content: '#eaf1f6', section: '#12304a', onGold: '#24382e' },
    royal:    { name: 'Royal Purple', topbar: '#2a1e4a', sidebar: '#3d2c66', accent: '#4a377d', accentDark: '#2f2354', gold: '#e3b04b', goldDark: '#b8862f', content: '#f0edf6', section: '#2a1e4a', onGold: '#24382e' },
    sunset:   { name: 'Sunset Red',   topbar: '#4a1414', sidebar: '#6b2020', accent: '#8a2a2a', accentDark: '#4a1414', gold: '#f2b34c', goldDark: '#c88a22', content: '#f5eeea', section: '#4a1414', onGold: '#24382e' },
    midnight: { name: 'Midnight',     topbar: '#111827', sidebar: '#1f2937', accent: '#374151', accentDark: '#111827', gold: '#e3b04b', goldDark: '#b8862f', content: '#eef0f3', section: '#1f2937', onGold: '#24382e' }
};
let avTheme = Object.assign({ preset: 'aviro' }, AV_THEMES.aviro);
function avThemeLum(hex) {
    const n = parseInt(hex.slice(1), 16);
    return (0.299 * ((n >> 16) & 255) + 0.587 * ((n >> 8) & 255) + 0.114 * (n & 255)) / 255;
}
function avThemeShade(hex, f) {
    const n = parseInt(hex.slice(1), 16);
    const ch = [(n >> 16) & 255, (n >> 8) & 255, n & 255].map(v => Math.max(0, Math.min(255, Math.round(v * f))));
    return '#' + ch.map(v => v.toString(16).padStart(2, '0')).join('');
}
function avThemeApply(t) {
    avTheme = Object.assign({ preset: 'aviro' }, AV_THEMES.aviro, t);
    const root = document.documentElement;
    for (const k in AV_THEME_MAP) {
        if (avTheme[k]) root.style.setProperty(AV_THEME_MAP[k], avTheme[k]);
    }
    try { localStorage.setItem(AV_THEME_KEY, JSON.stringify(avTheme)); } catch (e) {}
    avThemeSync();
}
function avThemeSync() {
    const ids = { topbar: 'av-th-topbar', sidebar: 'av-th-sidebar', gold: 'av-th-gold', content: 'av-th-content' };
    for (const k in ids) {
        const el = document.getElementById(ids[k]);
        if (el && avTheme[k]) el.value = avTheme[k];
    }
    document.querySelectorAll('.av-theme-preset').forEach(b => b.classList.toggle('is-active', b.dataset.theme === avTheme.preset));
}
function avThemePreset(key) {
    const p = AV_THEMES[key] || AV_THEMES.aviro;
    avThemeApply(Object.assign({ preset: AV_THEMES[key] ? key : 'aviro' }, p));
}
function avThemeReset() { avThemePreset('aviro'); }
function avThemeCustom(field, value) {
    const t = Object.assign({}, avTheme, { preset: 'custom' });
    const hex = value.toLowerCase();
    if (field === 'topbar') { t.topbar = hex; t.accentDark = hex; t.section = hex; }
    if (field === 'sidebar') { t.sidebar = hex; t.accent = hex; }
    if (field === 'gold') { t.gold = hex; t.goldDark = avThemeShade(hex, 0.8); t.onGold = avThemeLum(hex) > 0.6 ? '#24382e' : '#ffffff'; }
    if (field === 'content') { t.content = hex; }
    avThemeApply(t);
}
function avThemeInit() {
    const wrap = document.getElementById('av-theme-presets');
    if (wrap) {
        Object.keys(AV_THEMES).forEach(key => {
            const p = AV_THEMES[key];
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'av-theme-preset';
            b.dataset.theme = key;
            b.innerHTML = '<span class="av-theme-dots"><i style="background:' + p.topbar + '"></i><i style="background:' + p.sidebar + '"></i><i style="background:' + p.gold + '"></i></span>' + p.name;
            b.addEventListener('click', () => avThemePreset(key));
            wrap.appendChild(b);
        });
    }
    [['av-th-topbar', 'topbar'], ['av-th-sidebar', 'sidebar'], ['av-th-gold', 'gold'], ['av-th-content', 'content']].forEach(pair => {
        const el = document.getElementById(pair[0]);
        if (el) el.addEventListener('input', () => avThemeCustom(pair[1], el.value));
    });
    let saved = {};
    try { saved = JSON.parse(localStorage.getItem(AV_THEME_KEY) || '{}') || {}; } catch (e) {}
    if (saved.section === '#2f2656') saved.section = saved.topbar || AV_THEMES.aviro.topbar;
    avTheme = Object.assign({ preset: 'aviro' }, AV_THEMES.aviro, saved);
    if (!avTheme.preset) avTheme.preset = 'aviro';
    avThemeSync();
}

document.addEventListener('DOMContentLoaded', () => {
    avThemeInit();
    document.querySelectorAll('.dsec-body, .dw-body').forEach(el => {
        el.dataset.open = 'true';
    });
    const box   = document.getElementById('dash-search');
    const clear = document.getElementById('dash-search-clear');
    if (box) box.addEventListener('input', dshRunSearch);
    if (clear) clear.addEventListener('click', () => {
        if (box) { box.value = ''; box.focus(); }
        dshRunSearch();
    });
});

/* ---------------- live statistics ---------------- */
(function () {
    const box = document.getElementById('livestats');
    if (!box) return;
    const url = box.getAttribute('data-url');
    let busy = false;
    const clampPct = v => Math.max(0, Math.min(100, parseFloat(v) || 0));
    function paintStats(d) {
        ['cpu', 'ram', 'disk'].forEach(k => {
            const g = d[k] || {};
            const ring = document.getElementById('ls-ring-' + k);
            const val  = document.getElementById('ls-val-' + k);
            const sub  = document.getElementById('ls-sub-' + k);
            if (ring) ring.style.setProperty('--pct', clampPct(g.pct));
            if (val)  val.textContent = g.available ? (Math.round(clampPct(g.pct) * 10) / 10) + '%' : '\u2014';
            if (sub)  sub.textContent = g.available ? 'Used' : 'N/A';
        });
        const rows = document.getElementById('ls-rows');
        if (rows && d.rows) {
            rows.innerHTML = '';
            Object.keys(d.rows).forEach(label => {
                const row = document.createElement('div');
                row.className = 'ls-row';
                const a = document.createElement('span'); a.className = 'ls-k'; a.textContent = label;
                const b = document.createElement('span'); b.className = 'ls-v'; b.textContent = d.rows[label];
                row.appendChild(a); row.appendChild(b);
                rows.appendChild(row);
            });
        }
        const t = document.getElementById('ls-time');
        if (t) t.textContent = 'Updated ' + (d.time || '');
        const dot = document.getElementById('ls-dot');
        if (dot) dot.classList.remove('is-stale');
    }
    window.lsRefresh = function () {
        if (busy) return;
        busy = true;
        fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'fetch' } })
            .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(paintStats)
            .catch(() => { const dot = document.getElementById('ls-dot'); if (dot) dot.classList.add('is-stale'); })
            .finally(() => { busy = false; });
    };
    setInterval(() => { if (!document.hidden) window.lsRefresh(); }, 5000);
})();
</script>
