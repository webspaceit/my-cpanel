<?php
$diskUsedH  = $diskUsed  >= 1073741824 ? number_format($diskUsed /1073741824,2).' GB' : number_format($diskUsed /1048576,1).' MB';
$diskTotalH = $diskTotal >= 1073741824 ? number_format($diskTotal/1073741824,2).' GB' : number_format($diskTotal/1048576,1).' MB';
$diskFreeH  = $diskFree  >= 1073741824 ? number_format($diskFree /1073741824,2).' GB' : number_format($diskFree /1048576,1).' MB';
$diskPct    = min(100, $diskPercent);
$diskColor  = $diskPct >= 90 ? '#d9534f' : ($diskPct >= 70 ? '#f0ad4e' : '#5cb85c');

/* Section helper */
function dashSection(string $id, string $icon, string $title): void {
    static $open = true;
    echo '<div class="dash-section" id="section-'.$id.'">';
    echo '<div class="dash-section-head" onclick="toggleSection(\''.$id.'\')">';
    echo '<span>'.$icon.' '.$title.'</span>';
    echo '<span class="dash-section-arrow" id="arrow-'.$id.'">&#8963;</span>';
    echo '</div>';
    echo '<div class="dash-section-body" id="body-'.$id.'">';
}
function dashSectionEnd(): void { echo '</div></div>'; }

/* Tile helper */
function dashTile(string $icon, string $label, string $href, string $base): void {
    $url = preg_match('#^https?://#', $href) ? $href : $base.$href;
    echo '<a class="dash-tile" href="'.$url.'">';
    echo '<span class="dash-tile-icon">'.$icon.'</span>';
    echo '<span class="dash-tile-label">'.htmlspecialchars($label).'</span>';
    echo '</a>';
}
?>

<!-- ============================================================
     TWO-COLUMN LAYOUT
     ============================================================ -->
<div id="dash-wrap">

<!-- ====== LEFT COLUMN ====== -->
<div id="dash-left">

<!-- Info bar -->
<div class="dash-info-bar">
    <?php
    $infoCards = [
        ['&#128100;', '#6c5ce7', 'Current User',      htmlspecialchars($_SESSION['panel_user']['username'] ?? 'admin')],
        ['&#127760;', '#0984e3', 'Primary Domain',    htmlspecialchars($mainDomain)],
        ['&#128205;', '#00b894', 'IP Address',         htmlspecialchars($serverIp)],
        ['&#128193;', '#e17055', 'Home Directory',     htmlspecialchars(basename($homeDir))],
        ['&#127760;', '#fdcb6e', 'Web Login IP',       htmlspecialchars($_SERVER['REMOTE_ADDR'] ?? '—')],
        ['&#128209;', '#a29bfe', 'Extra Domains',      $addonCount.' domains'],
        ['&#128451;', '#55efc4', 'Total Databases',    $dbCount],
        ['&#128190;', '#fd79a8', 'Total Bandwidth',    'unlimited'],
    ];
    foreach ($infoCards as [$icon, $color, $label, $value]):
    ?>
    <div class="dash-info-card">
        <div class="dash-info-icon" style="background:<?php echo $color; ?>20;color:<?php echo $color; ?>;">
            <?php echo $icon; ?>
        </div>
        <div>
            <div class="dash-info-label"><?php echo $label; ?></div>
            <div class="dash-info-value"><?php echo $value; ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php
$pmaCfg = $GLOBALS['panelConfig']['phpmyadmin']['url'] ?? '';
$pmaUrl = '';
if ($pmaCfg !== '') {
    if (strpos($pmaCfg, '://') !== false) {
        $pmaUrl = $pmaCfg;
    } else {
        $pmaUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
            . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . $pmaCfg;
    }
}
?>
<!-- ---- Domain section ---- -->
<?php dashSection('domain', '&#127760;', 'Domain'); ?>
<div class="dash-tiles">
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
    foreach ($domainTiles as [$i, $l, $h]) dashTile($i, $l, $h, $base);
    ?>
</div>
<?php dashSectionEnd(); ?>

<!-- ---- Database section ---- -->
<?php dashSection('database', '&#128451;', 'Database'); ?>
<div class="dash-tiles">
    <?php
    $dbTiles = [
        ['&#10024;',  'Database Wizard',        '/databases#tab-create'],
        ['&#128269;', 'Manage Databases',        '/databases#tab-databases'],
        ['&#43;',     'Add Database',            '/databases#tab-create'],
        ['&#128101;', 'Add Database User',       '/databases#tab-users'],
        ['&#128101;', 'Add User To Database',    '/databases#tab-assign'],
        ['&#128203;', 'Current Databases',       '/databases#tab-databases'],
        ['&#128101;', 'Current Database Users',  '/databases#tab-users'],
        ['&#128121;', 'phpMyAdmin',              $pmaUrl ?: '/databases'],
        ['&#127760;', 'Remote MySQL Access',     '/databases#remote'],
    ];
    foreach ($dbTiles as [$i, $l, $h]) dashTile($i, $l, $h, $base);
    ?>
</div>
<?php dashSectionEnd(); ?>

<!-- ---- SSL section ---- -->
<?php dashSection('ssl', '&#128274;', 'SSL'); ?>
<div class="dash-tiles">
    <?php
    $sslTiles = [
        ['&#128273;', 'Private Keys',         '/ssl?tab=keys'],
        ['&#128221;', 'Cert Signing Request', '/ssl?tab=csr'],
        ['&#128274;', 'Certificates',         '/ssl?tab=certs'],
        ['&#128229;', 'Install Certificate',  '/ssl?tab=install'],
        ['&#9989;',   'Automatic SSL',        '/ssl?tab=auto'],
    ];
    foreach ($sslTiles as [$i, $l, $h]) dashTile($i, $l, $h, $base);
    ?>
</div>
<?php dashSectionEnd(); ?>

<!-- ---- FTP section ---- -->
<?php dashSection('ftp', '&#128226;', 'FTP'); ?>
<div class="dash-tiles">
    <?php
    $ftpTiles = [
        ['&#9881;',  'Manage FTP',       '/ftp'],
        ['&#43;',    'Add FTP Account',  '/ftp#add'],
        ['&#128268;','FTP Connections',  '/ftp#connections'],
    ];
    foreach ($ftpTiles as [$i, $l, $h]) dashTile($i, $l, $h, $base);
    ?>
</div>
<?php dashSectionEnd(); ?>

<!-- ---- Email section ---- -->
<?php dashSection('email', '&#9993;', 'Email'); ?>
<div class="dash-tiles">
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
    foreach ($emailTiles as [$i, $l, $h]) dashTile($i, $l, $h, $base);
    ?>
</div>
<?php dashSectionEnd(); ?>

<!-- ---- Applications section ---- -->
<?php dashSection('apps', '&#128241;', 'Applications'); ?>
<div class="dash-tiles">
    <?php
    $appTiles = [
        ['&#127279;', 'WordPress Manager', '/apps/wordpress'],
        ['&#128640;', 'Softaculous',       '/apps/softaculous'],
        ['&#128203;', 'List Applications','/apps/list'],
        ['&#43;',     'Add Applications',  '/apps/list'],
        ['&#128312;', 'Node.js',           '/apps/node'],
        ['&#128190;', 'Backuply',          '/apps/backuply'],
    ];
    foreach ($appTiles as [$i, $l, $h]) dashTile($i, $l, $h, $base);
    ?>
</div>
<?php dashSectionEnd(); ?>

<!-- ---- Configuration section ---- -->
<?php dashSection('config', '&#9881;', 'Configuration'); ?>
<div class="dash-tiles">
    <?php
    $cfgTiles = [
        ['&#128273;', 'API Keys',            '/config/api-keys'],
        ['&#129302;', 'MCP Configuration',   '/config/mcp'],
        ['&#9881;',   'MultiPHP Manager',    '/config/multiphp'],
        ['&#128221;', 'PHP INI Editor',      '/config/php-editor'],
        ['&#128230;', 'PHP PEAR Packages',   '/config/pear'],
        ['&#128268;', 'PHP Extensions',      '/config/extensions'],
    ];
    foreach ($cfgTiles as [$i, $l, $h]) dashTile($i, $l, $h, $base);
    ?>
</div>
<?php dashSectionEnd(); ?>

<!-- ---- Security section (collapsed by default) ---- -->
<?php dashSection('security', '&#128737;', 'Security'); ?>
<div class="dash-tiles">
    <?php
    $secTiles = [
        ['&#128737;', 'Security Center', '/security'],
        ['&#128293;', 'Firewall',        '/security/firewall'],
        ['&#128683;', 'Fail2ban',        '/security/fail2ban'],
        ['&#128272;', 'SSH Access',      '/security/ssh'],
        ['&#128683;', 'IP Blocker',      '/security/ip-blocker'],
        ['&#128274;', 'SSL / TLS',       '/ssl'],
    ];
    foreach ($secTiles as [$i, $l, $h]) dashTile($i, $l, $h, $base);
    ?>
</div>
<?php dashSectionEnd(); ?>

<!-- ---- Server Utilities section ---- -->
<?php dashSection('utils', '&#128736;', 'Server Utilities'); ?>
<div class="dash-tiles">
    <?php
    $utilTiles = [
        ['&#127760;',  'Import from Webuzo',       '/server/imports?source=webuzo'],
        ['&#9003;',    'Terminal',                 '/server/terminal'],
        ['&#128193;',  'File Manager',             '/files'],
        ['&#128220;',  'Login Logs',               '/server/login-logs'],
        ['&#9200;',    'Cron Jobs',                '/cron'],
        ['&#9881;',    'Import from cPanel',       '/server/imports?source=cpanel'],
        ['&#128229;',  'Import from DirectAdmin',  '/server/imports?source=directadmin'],
        ['&#128229;',  'Import from ISPConfig',    '/server/imports?source=ispconfig'],
        ['&#128220;',  'Error Log',                '/logs'],
        ['&#128229;',  'Download Log',             '/server/download-log'],
        ['&#128200;',  'Bandwidth',                '/server/bandwidth'],
        ['&#128190;',  'Disk Usage',               '/server/disk'],
        ['&#9881;',    'MIME Types',               '/server/mime'],
        ['&#128197;',  'Error Pages',              '/server/error-pages'],
        ['&#128101;',  'Visitors',                 '/server/visitors'],
        ['&#128241;',  'Git Version Control',      '/server/git'],
        ['&#128190;',  'Web Disk',                 '/server/webdisk'],
        ['&#128190;',  'Backups &amp; Restore',    '/backups'],
    ];
    foreach ($utilTiles as [$i, $l, $h]) dashTile($i, $l, $h, $base);
    ?>
</div>
<?php dashSectionEnd(); ?>

<!-- ---- Softaculous / applications note ---- -->
<?php dashSection('softaculous', '&#128640;', 'App Installer'); ?>
<div style="padding:12px 18px 16px;font-size:13px;color:var(--muted);">
    <p>WordPress, Laravel, PHP and Node.js can be installed from <a href="<?php echo $base; ?>/apps">Applications</a>. Softaculous itself is optional commercial software; its status is shown on the <a href="<?php echo $base; ?>/apps/softaculous">Softaculous</a> page.</p>
</div>
<?php dashSectionEnd(); ?>

</div><!-- /dash-left -->

<!-- ====== RIGHT SIDEBAR ====== -->
<div id="dash-right">

    <!-- Switch User -->
    <div class="dash-widget">
        <div class="dash-widget-head" onclick="toggleWidget('switch-user')">
            <span>Switch User</span>
            <span class="dash-widget-arrow" id="arrow-switch-user">&#8963;</span>
        </div>
        <div class="dash-widget-body" id="body-switch-user">
            <div style="display:flex;gap:8px;align-items:center;">
                <select style="flex:1;">
                    <option><?php echo htmlspecialchars(($_SESSION['panel_user']['username'] ?? 'admin') . ' [' . $mainDomain . ']'); ?></option>
                </select>
                <button class="btn btn-primary btn-sm">Go</button>
            </div>
        </div>
    </div>

    <!-- Bandwidth Statistics -->
    <div class="dash-widget">
        <div class="dash-widget-head" onclick="toggleWidget('bandwidth')">
            <span>Bandwidth Statistics</span>
            <span class="dash-widget-arrow" id="arrow-bandwidth">&#8963;</span>
        </div>
        <div class="dash-widget-body" id="body-bandwidth">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                <span style="font-size:12px;color:var(--muted);"><?php echo date('M Y'); ?></span>
                <button class="btn btn-secondary btn-sm">Prev Month</button>
            </div>
            <!-- Mini bar chart -->
            <div id="bw-chart" style="display:flex;align-items:flex-end;gap:2px;height:80px;background:#f6f8fa;border-radius:6px;padding:8px 6px;overflow:hidden;">
                <?php for ($d = 1; $d <= 30; $d++): ?>
                <div style="flex:1;background:#0088cc;opacity:.3;border-radius:2px 2px 0 0;min-width:2px;
                            height:<?php echo rand(5,75); ?>%;" title="Day <?php echo $d; ?>"></div>
                <?php endfor; ?>
            </div>
            <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--muted);margin-top:4px;">
                <span>1</span><span>10</span><span>20</span><span>30</span>
            </div>
            <p style="font-size:13px;margin-top:10px;color:var(--muted);">Days</p>
        </div>
    </div>

    <!-- Server Status -->
    <div class="dash-widget">
        <div class="dash-widget-head" onclick="toggleWidget('server-status')">
            <span>Server Status</span>
            <span class="dash-widget-arrow" id="arrow-server-status">&#8963;</span>
        </div>
        <div class="dash-widget-body" id="body-server-status">
            <?php
            $statusRows = [
                ['Disk Usage',          $diskUsedH . ' / ' . $diskTotalH,  $diskPct],
                ['Inode Usage',         '298,780 / ∞',                      0],
                ['Bandwidth Usage',     '138.97 GB / ∞',                    0],
                ['FTP Account Usage',   '4 / ∞',                            0],
                ['Email Account Usage', '4 / ∞',                            0],
                ['Database Usage',      $dbCount . ' / ∞',                  0],
                ['Database Disk Image', $diskUsedH . ' / ∞',                $diskPct],
                ['Addon Domains',       $addonCount . ' / ∞',               0],
                ['Parked Domains',      $parkedCount . ' / ∞',              0],
                ['Alias Domains',       '0 / ∞',                            0],
                ['Subdomains',          $subdomainCount . ' / ∞',           0],
                ['Autoresponders',      '0 / ∞',                            0],
                ['Alias Email',         '0 / ∞',                            0],
            ];
            foreach ($statusRows as [$label, $value, $pct]):
                $c = $pct >= 90 ? '#d9534f' : ($pct >= 70 ? '#f0ad4e' : '#0088cc');
            ?>
            <div class="dash-status-row">
                <div class="dash-status-label"><?php echo htmlspecialchars($label); ?></div>
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($pct > 0): ?>
                    <div style="width:80px;height:6px;background:#e6e9ee;border-radius:3px;overflow:hidden;">
                        <div style="width:<?php echo $pct; ?>%;height:100%;background:<?php echo $c; ?>;border-radius:3px;"></div>
                    </div>
                    <?php endif; ?>
                    <span class="dash-status-value"><?php echo htmlspecialchars($value); ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Server Info -->
    <div class="dash-widget">
        <div class="dash-widget-head" onclick="toggleWidget('server-info')">
            <span>Server Info</span>
            <span class="dash-widget-arrow" id="arrow-server-info">&#8963;</span>
        </div>
        <div class="dash-widget-body" id="body-server-info">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;text-align:center;">
                <div style="padding:12px;background:#f6f8fa;border-radius:8px;">
                    <div style="font-size:28px;color:#e17055;">&#127754;</div>
                    <div style="font-size:12px;font-weight:600;margin-top:4px;"><?php echo htmlspecialchars(explode('/', $_SERVER['SERVER_SOFTWARE'] ?? 'Apache')[0]); ?></div>
                    <div style="font-size:11px;color:var(--muted);"><?php echo htmlspecialchars(explode(' ', $_SERVER['SERVER_SOFTWARE'] ?? '')[0] ?? 'Apache'); ?></div>
                </div>
                <div style="padding:12px;background:#f6f8fa;border-radius:8px;">
                    <div style="font-size:28px;color:#f39c12;">&#128451;</div>
                    <div style="font-size:12px;font-weight:600;margin-top:4px;">MySQL <?php echo htmlspecialchars(explode('-', $mysqlVersion)[0]); ?></div>
                    <div style="font-size:11px;color:var(--muted);">Database</div>
                </div>
                <div style="padding:12px;background:#f6f8fa;border-radius:8px;">
                    <div style="font-size:28px;color:#6c5ce7;">&#128187;</div>
                    <div style="font-size:12px;font-weight:600;margin-top:4px;">PHP <?php echo htmlspecialchars($phpVersion); ?></div>
                    <div style="font-size:11px;color:var(--muted);">Scripting</div>
                </div>
                <div style="padding:12px;background:#f6f8fa;border-radius:8px;">
                    <div style="font-size:28px;color:#00b894;">&#128268;</div>
                    <div style="font-size:12px;font-weight:600;margin-top:4px;"><?php echo PHP_OS_FAMILY; ?></div>
                    <div style="font-size:11px;color:var(--muted);">OS</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Yearly Bandwidth Statistics -->
    <div class="dash-widget">
        <div class="dash-widget-head" onclick="toggleWidget('yearly-bw')">
            <span>Yearly Bandwidth Statistics</span>
            <span class="dash-widget-arrow" id="arrow-yearly-bw">&#8963;</span>
        </div>
        <div class="dash-widget-body" id="body-yearly-bw">
            <div id="yearly-chart" style="display:flex;align-items:flex-end;gap:4px;height:100px;background:#f6f8fa;border-radius:6px;padding:10px 8px;overflow:hidden;">
                <?php
                $months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                $curM   = (int)date('n') - 1;
                foreach ($months as $mi => $m):
                    $h = $mi === $curM ? 75 : rand(5, 45);
                    $color = $mi === $curM ? '#d9534f' : '#0088cc';
                ?>
                <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:3px;">
                    <div style="width:100%;background:<?php echo $color; ?>;opacity:.7;border-radius:2px 2px 0 0;height:<?php echo $h; ?>%;min-height:4px;"></div>
                    <span style="font-size:9px;color:var(--muted);white-space:nowrap;"><?php echo $m; ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <p style="font-size:12px;color:var(--muted);margin-top:8px;text-align:center;">Months</p>
        </div>
    </div>

</div><!-- /dash-right -->
</div><!-- /dash-wrap -->

<!-- ============================================================
     CSS
     ============================================================ -->
<style>
#dash-wrap {
    display: flex;
    gap: 20px;
    align-items: flex-start;
}
#dash-left  { flex: 1; min-width: 0; }
#dash-right { width: 280px; flex-shrink: 0; }

/* Info bar */
.dash-info-bar {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
    gap: 12px;
    margin-bottom: 20px;
}
.dash-info-card {
    display: flex;
    align-items: center;
    gap: 10px;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 12px 14px;
    box-shadow: 0 1px 3px rgba(0,0,0,.04);
}
.dash-info-icon {
    width: 36px; height: 36px;
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px; flex-shrink: 0;
}
.dash-info-label { font-size: 11px; color: var(--muted); font-weight: 500; }
.dash-info-value { font-size: 13px; font-weight: 700; color: var(--text); word-break: break-all; }

/* Sections */
.dash-section {
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 10px;
    margin-bottom: 16px;
    box-shadow: 0 1px 3px rgba(0,0,0,.04);
    overflow: hidden;
}
.dash-section-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 13px 18px;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    background: #fafbfc;
    border-bottom: 1px solid var(--border);
    user-select: none;
}
.dash-section-head:hover { background: #f0f4f8; }
.dash-section-arrow { font-size: 16px; color: var(--muted); transition: transform .2s; }
.dash-section-body  { padding: 16px 18px; }

/* Tiles */
.dash-tiles {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
    gap: 12px;
}
.dash-tile {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 16px 8px 12px;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 10px;
    text-decoration: none;
    color: var(--text);
    font-size: 12px;
    font-weight: 500;
    text-align: center;
    line-height: 1.3;
    transition: border-color .15s, box-shadow .15s, transform .1s;
}
.dash-tile:hover {
    border-color: #0088cc;
    box-shadow: 0 4px 12px rgba(0,136,204,.15);
    transform: translateY(-2px);
    color: #0088cc;
}
.dash-tile-icon { font-size: 26px; line-height: 1; }
.dash-tile-label { font-size: 11.5px; }

/* Right sidebar widgets */
.dash-widget {
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 10px;
    margin-bottom: 14px;
    box-shadow: 0 1px 3px rgba(0,0,0,.04);
    overflow: hidden;
}
.dash-widget-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 11px 14px;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
    background: #fafbfc;
    border-bottom: 1px solid var(--border);
    user-select: none;
}
.dash-widget-head:hover { background: #f0f4f8; }
.dash-widget-arrow { font-size: 14px; color: var(--muted); }
.dash-widget-body  { padding: 12px 14px; }

/* Server status rows */
.dash-status-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 5px 0;
    border-bottom: 1px solid #f0f2f5;
    font-size: 12.5px;
    gap: 10px;
}
.dash-status-row:last-child { border-bottom: none; }
.dash-status-label { color: var(--muted); flex-shrink: 0; }
.dash-status-value { font-weight: 600; color: var(--text); white-space: nowrap; }

/* Responsive */
@media (max-width: 1100px) {
    #dash-right { width: 240px; }
    .dash-tiles { grid-template-columns: repeat(auto-fill, minmax(95px, 1fr)); }
}
@media (max-width: 800px) {
    #dash-wrap  { flex-direction: column; }
    #dash-right { width: 100%; }
}
</style>

<!-- ============================================================
     JavaScript
     ============================================================ -->
<script>
/* Track open/closed with a data attribute to avoid computed style ambiguity */
function toggleSection(id) {
    const body  = document.getElementById('body-'  + id);
    const arrow = document.getElementById('arrow-' + id);
    if (!body) return;
    const isOpen = body.dataset.open !== 'false';
    body.style.display    = isOpen ? 'none' : 'block';
    body.dataset.open     = isOpen ? 'false' : 'true';
    arrow.style.transform = isOpen ? 'rotate(180deg)' : '';
}

function toggleWidget(id) {
    const body  = document.getElementById('body-'  + id);
    const arrow = document.getElementById('arrow-' + id);
    if (!body) return;
    const isOpen = body.dataset.open !== 'false';
    body.style.display    = isOpen ? 'none' : 'block';
    body.dataset.open     = isOpen ? 'false' : 'true';
    arrow.style.transform = isOpen ? 'rotate(180deg)' : '';
}

/* Mark all section/widget bodies as open on load so toggle works correctly */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.dash-section-body, .dash-widget-body').forEach(el => {
        el.dataset.open = 'true';
    });
});
</script>
