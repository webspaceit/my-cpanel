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
    echo '<span class="dsec-ico" style="background:' . $color . '1f;color:' . $color . ';">' . $icon . '</span>';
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

<div class="dash">

    <!-- ================= HERO ================= -->
    <div class="dash-hero">
        <div class="hero-main">
            <div class="hero-kicker">Dashboard</div>
            <h1>Welcome back, <?php echo htmlspecialchars($userName); ?></h1>
            <p>Here is the current state of <strong><?php echo htmlspecialchars($mainDomain); ?></strong> and the services on this server.</p>
            <div class="hero-actions">
                <a class="hero-btn primary" href="<?php echo $base; ?>/files">Open File Manager</a>
                <a class="hero-btn" href="<?php echo $base; ?>/domains#sec-all">Add a Domain</a>
                <a class="hero-btn" href="<?php echo $base; ?>/status">System Status</a>
            </div>
        </div>
        <div class="hero-meta">
            <div class="hero-row"><span>Server IP</span><strong><?php echo htmlspecialchars($serverIp); ?></strong></div>
            <div class="hero-row"><span>Primary domain</span><strong><?php echo htmlspecialchars($mainDomain); ?></strong></div>
            <div class="hero-row"><span>PHP version</span><strong><?php echo htmlspecialchars($phpVersion); ?></strong></div>
            <div class="hero-date"><?php echo date('D, d M Y'); ?></div>
        </div>
    </div>

    <!-- ================= SEARCH ================= -->
    <div class="dash-search">
        <span class="dash-search-ico">&#128269;</span>
        <input type="search" id="dash-search" placeholder="Search tools and features" autocomplete="off" aria-label="Search tools and features">
        <button type="button" id="dash-search-clear" class="dash-search-clear" aria-label="Clear search">&times;</button>
    </div>
    <p class="dash-search-empty" id="dash-search-empty" hidden>No tools match your search.</p>

    <!-- ================= STAT CARDS ================= -->
    <div class="dash-stats">
        <a class="stat" href="<?php echo $base; ?>/domains">
            <span class="stat-ico" style="background:#e0f2fe;color:#0284c7;">&#127760;</span>
            <div class="stat-body">
                <div class="stat-value"><?php echo (int) $domainCount; ?></div>
                <div class="stat-label">Domains</div>
                <div class="stat-note"><?php echo (int) $addonCount; ?> addon &middot; <?php echo (int) $subdomainCount; ?> sub</div>
            </div>
        </a>
        <a class="stat" href="<?php echo $base; ?>/databases">
            <span class="stat-ico" style="background:#dcfce7;color:#16a34a;">&#128451;</span>
            <div class="stat-body">
                <div class="stat-value"><?php echo (int) $dbCount; ?></div>
                <div class="stat-label">Databases</div>
                <div class="stat-note">MySQL / MariaDB</div>
            </div>
        </a>
        <a class="stat" href="<?php echo $base; ?>/mail/accounts">
            <span class="stat-ico" style="background:#ede9fe;color:#7c3aed;">&#9993;</span>
            <div class="stat-body">
                <div class="stat-value"><?php echo (int) $mailboxCount; ?></div>
                <div class="stat-label">Mailboxes</div>
                <div class="stat-note">Email accounts</div>
            </div>
        </a>
        <a class="stat" href="<?php echo $base; ?>/server/disk">
            <span class="stat-ico" style="background:#ffedd5;color:#ea580c;">&#128190;</span>
            <div class="stat-body">
                <div class="stat-value"><?php echo dshBytes($diskUsed); ?></div>
                <div class="stat-label">Disk used &middot; <?php echo $diskPct; ?>%</div>
                <div class="progress"><span class="progress-fill <?php echo $diskCls; ?>" style="width:<?php echo $diskPct; ?>%"></span></div>
                <div class="stat-note">of <?php echo dshBytes($diskTotal); ?></div>
            </div>
        </a>
    </div>

    <!-- ================= MAIN GRID ================= -->
    <div id="dash-wrap">
        <div id="dash-left">

            <?php dshSection('domain', '&#127760;', '#0284c7', 'Domain', 9); ?>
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

            <?php dshSection('database', '&#128451;', '#16a34a', 'Database', 9); ?>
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

            <?php dshSection('email', '&#9993;', '#7c3aed', 'Email', 21); ?>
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

            <?php dshSection('ssl', '&#128274;', '#e11d48', 'SSL', 5); ?>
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

            <?php dshSection('ftp', '&#128226;', '#ea580c', 'FTP', 3); ?>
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

            <?php dshSection('apps', '&#128241;', '#0d9488', 'Applications', 6); ?>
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

            <?php dshSection('config', '&#9881;', '#475569', 'Configuration', 6); ?>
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

            <?php dshSection('security', '&#128737;', '#b91c1c', 'Security', 6); ?>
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

            <?php dshSection('utils', '&#128736;', '#d97706', 'Server Utilities', 18); ?>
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
                    ['&#128190;',  'Web Disk',                '/server/webdisk'],
                    ['&#128190;',  'Backups &amp; Restore',   '/backups'],
                ];
                foreach ($utilTiles as [$i, $l, $h]) dshTile($i, $l, $h, $base);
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
                    foreach ($statusRows as [$label, $value, $pct]):
                        $c = $pct >= 90 ? '#dc2626' : ($pct >= 70 ? '#d97706' : '#0284c7');
                    ?>
                    <div class="res-row">
                        <span class="res-label"><?php echo htmlspecialchars($label); ?></span>
                        <span class="res-value"><?php echo htmlspecialchars((string) $value); ?></span>
                    </div>
                    <?php if ($pct > 0): ?>
                    <div class="progress" style="margin:2px 0 8px;"><span class="progress-fill" style="width:<?php echo $pct; ?>%;background:<?php echo $c; ?>"></span></div>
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
                            <span class="info-ico" style="color:#7c3aed;">&#128187;</span>
                            <strong>PHP <?php echo htmlspecialchars($phpVersion); ?></strong>
                            <small>Scripting</small>
                        </div>
                        <div class="info-box">
                            <span class="info-ico" style="color:#d97706;">&#128451;</span>
                            <strong>MySQL <?php echo htmlspecialchars(explode('-', $mysqlVersion)[0]); ?></strong>
                            <small>Database</small>
                        </div>
                        <div class="info-box">
                            <span class="info-ico" style="color:#0284c7;">&#127754;</span>
                            <strong><?php echo htmlspecialchars($webServer); ?></strong>
                            <small>Web server</small>
                        </div>
                        <div class="info-box">
                            <span class="info-ico" style="color:#16a34a;">&#128268;</span>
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
/* ---------------- layout ---------------- */
#dash-wrap { display: flex; gap: 20px; align-items: flex-start; }
#dash-left  { flex: 1; min-width: 0; }
#dash-right { width: 300px; flex-shrink: 0; }

/* ---------------- hero ---------------- */
.dash-hero {
    position: relative;
    display: flex;
    justify-content: space-between;
    gap: 24px;
    padding: 26px 28px;
    margin-bottom: 20px;
    border-radius: 18px;
    overflow: hidden;
    background:
        radial-gradient(900px 220px at 92% -30%, rgba(56,189,248,.45), transparent 60%),
        linear-gradient(135deg, #0f172a 0%, #12324d 55%, #0b4a6f 100%);
    color: #e7eef7;
    box-shadow: 0 12px 30px rgba(15, 23, 42, .18);
}
.dash-hero::after {
    content: "";
    position: absolute;
    right: -70px; bottom: -90px;
    width: 260px; height: 260px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(14,165,233,.35), transparent 65%);
}
.hero-main { position: relative; z-index: 1; }
.hero-kicker {
    font-size: 11px; font-weight: 700; letter-spacing: .16em;
    text-transform: uppercase; color: #7dd3fc;
}
.dash-hero h1 {
    margin: 8px 0 8px;
    font-size: 27px;
    line-height: 1.15;
    font-weight: 700;
    color: #fff;
}
.dash-hero p { font-size: 13.5px; color: #b7c4d4; max-width: 56ch; }
.dash-hero p strong { color: #e8f3ff; }
.hero-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; }
.hero-btn {
    display: inline-flex; align-items: center; gap: 8px;
    padding: 9px 16px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 600;
    color: #dbeafe;
    background: rgba(255,255,255,.08);
    border: 1px solid rgba(255,255,255,.16);
    transition: background .15s, transform .1s;
}
.hero-btn:hover { background: rgba(255,255,255,.16); color: #fff; transform: translateY(-1px); }
.hero-btn.primary { background: #0ea5e9; border-color: #0ea5e9; color: #fff; }
.hero-btn.primary:hover { background: #0284c7; }
.hero-meta {
    position: relative; z-index: 1;
    min-width: 210px;
    display: flex; flex-direction: column; gap: 10px;
    padding: 14px 16px;
    border-radius: 12px;
    background: rgba(255,255,255,.06);
    border: 1px solid rgba(255,255,255,.12);
}
.hero-row { display: flex; justify-content: space-between; gap: 14px; font-size: 12px; }
.hero-row span { color: #93a8c2; }
.hero-row strong { color: #eaf4ff; font-weight: 600; text-align: right; word-break: break-all; }
.hero-date {
    margin-top: 2px; padding-top: 10px;
    border-top: 1px solid rgba(255,255,255,.12);
    font-size: 12px; color: #7dd3fc; font-weight: 600;
}

/* ---------------- search ---------------- */
.dash-search {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 14px;
    margin-bottom: 20px;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 14px;
    box-shadow: 0 1px 2px rgba(16,24,40,.04);
    transition: border-color .15s, box-shadow .15s;
}
.dash-search:focus-within { border-color: #7dd3fc; box-shadow: 0 0 0 3px rgba(14,165,233,.12); }
.dash-search-ico { font-size: 15px; line-height: 1; color: #94a3b8; }
.dash-search input {
    flex: 1; min-width: 0;
    border: none; outline: none;
    background: transparent;
    font: inherit; font-size: 14px;
    color: var(--text);
}
.dash-search input::placeholder { color: #94a3b8; }
.dash-search-clear {
    display: none;
    width: 26px; height: 26px; flex-shrink: 0;
    border: none; border-radius: 50%;
    background: #f1f5f9; color: #64748b;
    font-size: 17px; line-height: 1; cursor: pointer;
}
.dash-search-clear:hover { background: #e2e8f0; color: #0f172a; }
.dash-search.has-value .dash-search-clear { display: block; }
.dash-search-empty {
    margin: -8px 0 20px;
    padding: 22px 18px;
    text-align: center;
    font-size: 13px;
    color: var(--muted);
    background: #fff;
    border: 1px dashed var(--border);
    border-radius: 14px;
}
.dsh-hide { display: none !important; }

/* ---------------- stat cards ---------------- */
.dash-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}
.stat {
    display: flex; align-items: center; gap: 14px;
    padding: 16px 18px;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 14px;
    color: var(--text);
    box-shadow: 0 1px 2px rgba(16,24,40,.04);
    transition: transform .12s, box-shadow .15s, border-color .15s;
}
.stat:hover {
    transform: translateY(-2px);
    border-color: #bae6fd;
    box-shadow: 0 10px 24px rgba(2,132,199,.12);
}
.stat-ico {
    width: 48px; height: 48px; flex-shrink: 0;
    border-radius: 12px;
    display: grid; place-items: center;
    font-size: 22px;
}
.stat-body { min-width: 0; flex: 1; }
.stat-value { font-size: 23px; font-weight: 700; line-height: 1.15; }
.stat-label { font-size: 12px; color: var(--muted); margin-top: 1px; }
.stat-note { font-size: 11px; color: var(--muted); margin-top: 4px; }
.stat .progress { height: 6px; margin-top: 7px; }

/* ---------------- sections ---------------- */
.dsec {
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 14px;
    margin-bottom: 16px;
    overflow: hidden;
    box-shadow: 0 1px 2px rgba(16,24,40,.04);
}
.dsec-head {
    display: flex; align-items: center; gap: 12px;
    padding: 13px 18px;
    cursor: pointer;
    user-select: none;
    border-bottom: 1px solid #eef1f5;
    background: #fff;
    transition: background .15s;
}
.dsec-head:hover { background: #f8fafc; }
.dsec-ico {
    width: 34px; height: 34px; flex-shrink: 0;
    border-radius: 9px;
    display: grid; place-items: center;
    font-size: 16px;
}
.dsec-title { font-size: 14px; font-weight: 600; }
.dsec-count {
    margin-left: 2px;
    padding: 1px 8px;
    border-radius: 20px;
    background: #f1f5f9;
    color: #64748b;
    font-size: 11px;
    font-weight: 600;
}
.dsec-arrow {
    margin-left: auto;
    color: #94a3b8;
    font-size: 18px;
    line-height: 1;
    transition: transform .2s;
}
.dsec-body { padding: 16px 18px; }
.dtiles {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(112px, 1fr));
    gap: 10px;
}
.dtile {
    display: flex; flex-direction: column; align-items: center;
    gap: 9px;
    padding: 14px 8px 12px;
    border: 1px solid #eef1f5;
    border-radius: 12px;
    background: #fff;
    color: var(--text);
    text-align: center;
    transition: transform .12s, box-shadow .15s, border-color .15s, background .15s;
}
.dtile:hover {
    transform: translateY(-2px);
    border-color: #bae6fd;
    background: #f0f9ff;
    color: #0369a1;
    box-shadow: 0 8px 18px rgba(2,132,199,.12);
}
.dtile-ico { font-size: 22px; line-height: 1; height: 26px; display: grid; place-items: center; }
.dtile-label { font-size: 11.5px; font-weight: 500; line-height: 1.3; }

/* ---------------- sidebar widgets ---------------- */
.dw {
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 14px;
    margin-bottom: 14px;
    overflow: hidden;
    box-shadow: 0 1px 2px rgba(16,24,40,.04);
}
.dw-head {
    display: flex; align-items: center; justify-content: space-between;
    padding: 12px 16px;
    font-weight: 600; font-size: 13px;
    cursor: pointer; user-select: none;
    background: #fbfcfe;
    border-bottom: 1px solid #eef1f5;
}
.dw-head:hover { background: #f1f5f9; }
.dw-arrow { color: #94a3b8; font-size: 17px; line-height: 1; transition: transform .2s; }
.dw-body { padding: 12px 16px; }
.res-row {
    display: flex; justify-content: space-between; align-items: center;
    gap: 10px;
    padding: 7px 0;
    border-bottom: 1px solid #f2f5f8;
    font-size: 12.5px;
}
.res-row:last-child { border-bottom: none; }
.res-label { color: var(--muted); }
.res-value { font-weight: 600; color: var(--text); text-align: right; word-break: break-word; }
.info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.info-box {
    display: flex; flex-direction: column; align-items: center; gap: 2px;
    padding: 12px 8px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #eef1f5;
    text-align: center;
}
.info-ico { font-size: 22px; line-height: 1.2; }
.info-box strong { font-size: 12px; font-weight: 700; }
.info-box small { font-size: 10.5px; color: var(--muted); }

/* progress colors */
.progress { background: #eef2f7; border-radius: 999px; overflow: hidden; }
.progress-fill { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, #0ea5e9, #22c55e); }
.progress-fill.is-warn { background: linear-gradient(90deg, #f59e0b, #f97316); }
.progress-fill.is-danger { background: linear-gradient(90deg, #ef4444, #b91c1c); }
.progress-fill.is-ok { background: linear-gradient(90deg, #0ea5e9, #22c55e); }

/* ---------------- responsive ---------------- */
@media (max-width: 1150px) {
    #dash-right { width: 260px; }
    .dtiles { grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); }
}
@media (max-width: 860px) {
    .dash-hero { flex-direction: column; padding: 22px; }
    .hero-meta { width: 100%; }
    #dash-wrap { flex-direction: column; }
    #dash-right { width: 100%; }
}
@media (max-width: 520px) {
    .dash-hero { padding: 18px; border-radius: 14px; }
    .dash-hero h1 { font-size: 21px; }
    .dsec-body { padding: 14px 12px; }
    .dtiles { grid-template-columns: repeat(3, 1fr); gap: 8px; }
    .dtile { padding: 12px 4px 10px; gap: 7px; }
    .dtile-label { font-size: 11px; }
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
    const wrap  = box ? box.closest('.dash-search') : null;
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

document.addEventListener('DOMContentLoaded', () => {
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
</script>
