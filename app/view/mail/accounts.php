<?php
$webmailMode = $GLOBALS['panelConfig']['webmail']['mode'] ?? 'local';
$totalDisk   = array_sum($diskByBox);
?>

<div class="page-head">
    <h1>Email</h1>
    <a class="btn btn-secondary" href="<?php echo $base; ?>/webmail">&#128231;&nbsp; Open Webmail</a>
</div>

<!-- Stats -->
<div class="grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--accent, #3b5648);">&#9993;</div>
        <div><div class="stat-value"><?php echo count($mailboxes); ?></div><div class="stat-label">Email Accounts</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#4f8a5f;">&#8626;</div>
        <div><div class="stat-value"><?php echo count($aliases); ?></div><div class="stat-label">Forwarders</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#5f6b5a;">&#128233;</div>
        <div><div class="stat-value"><?php echo count($autoresponders); ?></div><div class="stat-label">Autoresponders</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#a86a3d;">&#128190;</div>
        <div>
            <div class="stat-value"><?php
                echo $totalDisk >= 1048576
                    ? number_format($totalDisk / 1048576, 1) . ' MB'
                    : ($totalDisk >= 1024 ? number_format($totalDisk / 1024, 1) . ' KB' : $totalDisk . ' B');
            ?></div>
            <div class="stat-label">Disk Used</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#3d7a72;">&#127760;</div>
        <div><div class="stat-value"><?php echo count($mxEntries); ?></div><div class="stat-label">MX Entries</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#a2484f;">&#9881;</div>
        <div><div class="stat-value"><?php echo $webmailMode === 'local' ? 'Local' : 'IMAP'; ?></div><div class="stat-label">Mail Mode</div></div>
    </div>
</div>

<!-- Feature Tiles -->
<div class="panel" style="margin-bottom:24px;">
    <div class="panel-head">Email</div>
    <div class="panel-body">
        <div class="mail-tiles">

            <button class="mail-tile" onclick="scrollToSection('sec-accounts')">
                <span class="mail-tile-icon">&#9993;&#128100;</span>
                <span class="mail-tile-label">Email Account</span>
            </button>

            <button class="mail-tile" onclick="scrollToSection('sec-mx')">
                <span class="mail-tile-icon">&#127760;&#9993;</span>
                <span class="mail-tile-label">MX Entry</span>
            </button>

            <button class="mail-tile" onclick="scrollToSection('sec-accounts')">
                <span class="mail-tile-icon">&#128274;&#9993;</span>
                <span class="mail-tile-label">Access Email</span>
            </button>

            <button class="mail-tile" onclick="openSpamAssassin()">
                <span class="mail-tile-icon">&#128027;&#128683;</span>
                <span class="mail-tile-label">SpamAssassin</span>
            </button>

            <button class="mail-tile" onclick="scrollToSection('sec-forwarders')">
                <span class="mail-tile-icon">&#8626;&#9993;</span>
                <span class="mail-tile-label">Email Forwarders</span>
            </button>

            <button class="mail-tile" onclick="openEmailRouter()">
                <span class="mail-tile-icon">&#128260;&#9993;</span>
                <span class="mail-tile-label">Email Router</span>
            </button>

            <button class="mail-tile" onclick="scrollToSection('sec-autoresponders')">
                <span class="mail-tile-icon">&#9654;&#9993;</span>
                <span class="mail-tile-label">Autoresponders</span>
            </button>

            <button class="mail-tile" onclick="scrollToSection('sec-default')">
                <span class="mail-tile-icon">&#128235;&#128204;</span>
                <span class="mail-tile-label">Default Address</span>
            </button>

            <button class="mail-tile" onclick="openTrackDelivery()">
                <span class="mail-tile-icon">&#128270;&#9993;</span>
                <span class="mail-tile-label">Track Email Delivery</span>
            </button>

            <button class="mail-tile" onclick="scrollToSection('sec-filters')">
                <span class="mail-tile-icon">&#128295;&#9993;</span>
                <span class="mail-tile-label">Email Filters</span>
            </button>

            <button class="mail-tile" onclick="openEmailQueue()">
                <span class="mail-tile-icon">&#128228;&#8987;</span>
                <span class="mail-tile-label">Email Queue</span>
            </button>

            <button class="mail-tile" onclick="openDeliverability()">
                <span class="mail-tile-icon">&#9989;&#9993;</span>
                <span class="mail-tile-label">Email Deliverability</span>
            </button>

            <button class="mail-tile" onclick="openAddressImporter()">
                <span class="mail-tile-icon">&#128229;&#128100;</span>
                <span class="mail-tile-label">Address Importer</span>
            </button>

            <button class="mail-tile" onclick="openRelayers()">
                <span class="mail-tile-icon">&#8646;&#9993;</span>
                <span class="mail-tile-label">Email Relayers</span>
            </button>

            <button class="mail-tile" onclick="scrollToSection('sec-sent-summary')">
                <span class="mail-tile-icon">&#128200;&#9993;</span>
                <span class="mail-tile-label">Email Sent Summary</span>
            </button>

            <button class="mail-tile" onclick="openEncryption()">
                <span class="mail-tile-icon">&#128272;&#9993;</span>
                <span class="mail-tile-label">Encryption</span>
            </button>

            <button class="mail-tile" onclick="openBoxtrapper()">
                <span class="mail-tile-icon">&#128230;&#128274;</span>
                <span class="mail-tile-label">Boxtrapper</span>
            </button>

            <button class="mail-tile" onclick="openSplitDelivery()">
                <span class="mail-tile-icon">&#128257;&#9993;</span>
                <span class="mail-tile-label">Email Split Delivery</span>
            </button>

            <button class="mail-tile" onclick="scrollToSection('sec-lists')">
                <span class="mail-tile-icon">&#128101;&#9993;</span>
                <span class="mail-tile-label">Mailing List</span>
            </button>

            <button class="mail-tile" onclick="scrollToSection('sec-disk')">
                <span class="mail-tile-icon">&#128190;&#9993;</span>
                <span class="mail-tile-label">Email Disk Usage</span>
            </button>

        </div>
    </div>
</div>

<!-- ============================================================
     Email Accounts
     ============================================================ -->
<div class="panel" id="sec-accounts" style="margin-bottom:24px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <div style="display:flex;align-items:center;gap:10px;">
            <span style="font-size:22px;">&#9993;&#128100;</span>
            <span style="font-size:16px;font-weight:700;">Add Email Account</span>
        </div>
        <span style="font-size:13px;color:var(--muted);">
            &#8734; Available &nbsp;&#183;&nbsp; <?php echo count($mailboxes); ?> Used
        </span>
    </div>

    <!-- Add Account form -->
    <div class="panel-body" style="border-bottom:1px solid var(--border);">
        <div style="max-width:600px;">

            <!-- Email row: local @ domain -->
            <label style="margin-top:0;">Email</label>
            <div style="display:flex;gap:0;align-items:stretch;">
                <div style="position:relative;flex:1;">
                    <input type="text" id="box-local" placeholder=""
                           autocomplete="off"
                           style="border-radius:6px 0 0 6px;border-right:none;padding-right:36px;width:100%;box-sizing:border-box;">
                    <span style="position:absolute;right:10px;top:50%;transform:translateY(-50%);
                                 color:var(--muted);font-size:15px;pointer-events:none;">@</span>
                </div>
                <select id="box-domain"
                        style="border-radius:0 6px 6px 0;width:auto;min-width:160px;flex:0 0 auto;">
                    <?php
                    /* collect unique domains from existing mailboxes, fall back to registered domains */
                    $emailDomains = array_unique(array_column($mailboxes, 'domain'));
                    if (empty($emailDomains)) {
                        try {
                            $allDomains = (new Domain())->getAll();
                            $emailDomains = array_column($allDomains, 'name');
                        } catch (Exception $e) {}
                    }
                    if (empty($emailDomains)) $emailDomains = ['cpanel.local'];
                    foreach ($emailDomains as $d): ?>
                    <option value="<?php echo htmlspecialchars($d); ?>"><?php echo htmlspecialchars($d); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Password -->
            <label style="margin-top:18px;">
                Password
                <span title="Min 6 characters. Use the generator for a strong password."
                      style="display:inline-flex;align-items:center;justify-content:center;
                             width:16px;height:16px;background:var(--accent, #3b5648);color:#fff;
                             border-radius:50%;font-size:10px;font-weight:700;
                             cursor:default;margin-left:4px;">i</span>
            </label>
            <div style="display:flex;align-items:center;gap:6px;">
                <div style="position:relative;flex:1;">
                    <input type="password" id="box-pass" autocomplete="new-password"
                           oninput="updateStrengthBar(this.value,'box-strength')"
                           style="padding-right:44px;width:100%;box-sizing:border-box;">
                    <button type="button" onclick="togglePassVis('box-pass',this)"
                            title="Show / hide"
                            style="position:absolute;right:8px;top:50%;transform:translateY(-50%);
                                   background:none;border:none;cursor:pointer;font-size:16px;
                                   color:var(--muted);padding:0;">&#128065;</button>
                </div>
                <button type="button" style="padding:7px 10px;background:#a2484f;border:none;
                        border-radius:6px;color:#fff;font-size:13px;cursor:default;letter-spacing:2px;"
                        title="Password strength">&#8226;&#8226;&#8226;</button>
                <button type="button" onclick="generatePassword('box-pass','box-strength')"
                        title="Generate strong password"
                        style="padding:7px 10px;background:#f1f3ea;border:1px solid var(--border);
                               border-radius:6px;font-size:16px;cursor:pointer;">&#128273;</button>
            </div>
            <div style="height:5px;background:#e6e9ee;border-radius:3px;margin-top:7px;overflow:hidden;">
                <div id="box-strength" style="height:100%;width:0;border-radius:3px;
                     transition:width .3s,background .3s;background:#a2484f;"></div>
            </div>

            <!-- Password confirm -->
            <label style="margin-top:18px;">Password (Again)</label>
            <div style="position:relative;">
                <input type="password" id="box-pass2" autocomplete="new-password"
                       style="padding-right:44px;width:100%;box-sizing:border-box;">
                <button type="button" onclick="togglePassVis('box-pass2',this)"
                        title="Show / hide"
                        style="position:absolute;right:8px;top:50%;transform:translateY(-50%);
                               background:none;border:none;cursor:pointer;font-size:16px;
                               color:var(--muted);padding:0;">&#128065;</button>
            </div>

            <!-- Email quota -->
            <label style="margin-top:18px;">Email quota</label>
            <div style="display:flex;align-items:center;gap:16px;">
                <label style="margin:0;font-weight:400;display:flex;align-items:center;gap:6px;cursor:pointer;">
                    <input type="radio" name="box-quota-type" id="quota-unlimited" value="unlimited"
                           onchange="toggleQuotaInput()"
                           style="width:auto;cursor:pointer;">
                    Unlimited
                </label>
                <label style="margin:0;font-weight:400;display:flex;align-items:center;gap:6px;cursor:pointer;">
                    <input type="radio" name="box-quota-type" id="quota-custom" value="custom"
                           checked onchange="toggleQuotaInput()"
                           style="width:auto;cursor:pointer;">
                    <input type="number" id="box-quota" value="1024" min="1"
                           style="width:120px;display:inline-block;">
                    MB
                </label>
            </div>

            <!-- Email Restriction collapsible -->
            <div style="margin-top:20px;border:1px solid var(--border);border-radius:8px;overflow:hidden;">
                <button type="button" onclick="toggleRestriction()"
                        style="width:100%;display:flex;justify-content:space-between;align-items:center;
                               padding:12px 16px;background:#f7f8f2;border:none;cursor:pointer;
                               font-size:14px;font-weight:600;">
                    <span>Email Restriction</span>
                    <span id="restriction-arrow" style="font-size:18px;color:var(--muted);">&#8964;</span>
                </button>
                <div id="restriction-body" style="display:none;padding:14px 16px;font-size:14px;">
                    <label style="margin-top:0;font-weight:400;display:flex;align-items:center;gap:8px;cursor:pointer;">
                        <input type="checkbox" id="restrict-incoming" style="width:auto;">
                        Block incoming mail (reject all inbound messages)
                    </label>
                    <label style="font-weight:400;display:flex;align-items:center;gap:8px;cursor:pointer;margin-top:8px;">
                        <input type="checkbox" id="restrict-outgoing" style="width:auto;">
                        Block outgoing mail (prevent sending)
                    </label>
                    <p style="color:var(--muted);font-size:12px;margin-top:10px;">
                        Restrictions apply immediately. The account will still exist but sending/receiving will be disabled.
                    </p>
                </div>
            </div>

            <!-- Save button -->
            <div style="margin-top:22px;">
                <button class="btn btn-primary" onclick="saveNewMailbox()" id="btn-save-mailbox">
                    Save Account
                </button>
            </div>
            <div id="mailbox-create-msg" style="margin-top:12px;font-size:14px;display:none;"></div>
        </div>
    </div>

    <!-- Mail Client Settings collapsible -->
    <div style="border-bottom:1px solid var(--border);">
        <button type="button" onclick="toggleMailClientSettings()"
                style="width:100%;display:flex;justify-content:space-between;align-items:center;
                       padding:14px 18px;background:#e8f4ff;border:none;cursor:pointer;
                       font-size:14px;font-weight:600;color:#0055aa;">
            <span>&#128233; Mail Client Settings</span>
            <span id="mcs-arrow" style="font-size:18px;">&#8963;</span>
        </button>
        <div id="mcs-body" style="padding:0 18px 18px;">
            <?php
            $serverIp = $_SERVER['SERVER_ADDR'] ?? gethostbyname(gethostname());
            $imapHost = $GLOBALS['panelConfig']['webmail']['imap_host'] ?? 'localhost';
            $smtpHost = $GLOBALS['panelConfig']['webmail']['smtp_host'] ?? 'localhost';
            $imapPort = $GLOBALS['panelConfig']['webmail']['imap_port'] ?? 993;
            $smtpPort = $GLOBALS['panelConfig']['webmail']['smtp_port'] ?? 587;
            ?>
            <p style="font-size:13px;color:var(--muted);margin:10px 0 14px;">
                Primary IP &mdash; <strong><?php echo htmlspecialchars($serverIp); ?></strong>
            </p>

            <!-- SSL/TLS settings -->
            <div style="border:1px solid var(--border);border-radius:8px;overflow:hidden;margin-bottom:14px;">
                <div style="padding:10px 16px;background:#f7f8f2;font-weight:600;font-size:13px;border-bottom:1px solid var(--border);">
                    &#128274; Secure SSL/TLS Settings
                </div>
                <div style="padding:14px 16px;">
                    <table class="data" style="font-size:13px;">
                        <thead><tr><th>Protocol</th><th>Server</th><th>Port</th><th>Security</th><th>Username</th></tr></thead>
                        <tbody>
                            <tr>
                                <td><strong>IMAP</strong></td>
                                <td><?php echo htmlspecialchars($imapHost); ?></td>
                                <td><?php echo (int)$imapPort; ?></td>
                                <td><span class="badge badge-ok">SSL/TLS</span></td>
                                <td style="color:var(--muted);">your full email address</td>
                            </tr>
                            <tr>
                                <td><strong>SMTP</strong></td>
                                <td><?php echo htmlspecialchars($smtpHost); ?></td>
                                <td><?php echo (int)$smtpPort; ?></td>
                                <td><span class="badge badge-ok">STARTTLS</span></td>
                                <td style="color:var(--muted);">your full email address</td>
                            </tr>
                            <tr>
                                <td><strong>POP3</strong></td>
                                <td><?php echo htmlspecialchars($imapHost); ?></td>
                                <td>995</td>
                                <td><span class="badge badge-ok">SSL/TLS</span></td>
                                <td style="color:var(--muted);">your full email address</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Non-SSL settings -->
            <div style="border:1px solid var(--border);border-radius:8px;overflow:hidden;">
                <div style="padding:10px 16px;background:#f7f8f2;font-weight:600;font-size:13px;border-bottom:1px solid var(--border);">
                    &#9888; Non-SSL Settings (not recommended)
                </div>
                <div style="padding:14px 16px;">
                    <table class="data" style="font-size:13px;">
                        <thead><tr><th>Protocol</th><th>Server</th><th>Port</th><th>Security</th><th>Username</th></tr></thead>
                        <tbody>
                            <tr>
                                <td><strong>IMAP</strong></td>
                                <td><?php echo htmlspecialchars($imapHost); ?></td>
                                <td>143</td>
                                <td><span class="badge badge-warn">None</span></td>
                                <td style="color:var(--muted);">your full email address</td>
                            </tr>
                            <tr>
                                <td><strong>SMTP</strong></td>
                                <td><?php echo htmlspecialchars($smtpHost); ?></td>
                                <td>25</td>
                                <td><span class="badge badge-warn">None</span></td>
                                <td style="color:var(--muted);">your full email address</td>
                            </tr>
                            <tr>
                                <td><strong>POP3</strong></td>
                                <td><?php echo htmlspecialchars($imapHost); ?></td>
                                <td>110</td>
                                <td><span class="badge badge-warn">None</span></td>
                                <td style="color:var(--muted);">your full email address</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Existing accounts table -->
    <div class="panel-body" style="padding:0;">
        <?php if (empty($mailboxes)): ?>
            <div class="empty-state">No email accounts yet.</div>
        <?php else: ?>
        <table class="data">
            <thead>
                <tr>
                    <th>Email Address</th>
                    <th>Quota</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($mailboxes as $mb): ?>
                <tr data-id="<?php echo $mb['id']; ?>"
                    data-address="<?php echo htmlspecialchars($mb['local_part'].'@'.$mb['domain']); ?>">
                    <td style="font-weight:600;">
                        <a href="<?php echo $base; ?>/webmail?email=<?php echo urlencode($mb['local_part'].'@'.$mb['domain']); ?>">
                            <?php echo htmlspecialchars($mb['local_part'].'@'.$mb['domain']); ?>
                        </a>
                    </td>
                    <td><?php echo $mb['quota_mb'] > 0 ? $mb['quota_mb'].' MB' : 'Unlimited'; ?></td>
                    <td><span class="badge <?php echo $mb['enabled'] ? 'badge-ok' : 'badge-warn'; ?>"><?php echo $mb['enabled'] ? 'Enabled' : 'Disabled'; ?></span></td>
                    <td style="font-size:13px;color:var(--muted);"><?php echo htmlspecialchars($mb['created_at']); ?></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <button class="btn btn-secondary btn-sm" onclick="openChangePassword(this)">Password</button>
                        <button class="btn btn-secondary btn-sm" onclick="openChangeQuota(this)">Quota</button>
                        <button class="btn btn-secondary btn-sm" onclick="toggleMailboxEnabled(this)"
                                data-state="<?php echo $mb['enabled'] ? '1' : '0'; ?>"><?php echo $mb['enabled'] ? 'Disable' : 'Enable'; ?></button>
                        <a class="btn btn-secondary btn-sm"
                           href="<?php echo $base; ?>/webmail?email=<?php echo urlencode($mb['local_part'].'@'.$mb['domain']); ?>">
                            Webmail
                        </a>
                        <button class="btn btn-danger btn-sm" onclick="deleteMailbox(this)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================
     MX Entries
     ============================================================ -->
<div class="panel" id="sec-mx" style="margin-bottom:24px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#127760; MX Entries</span>
        <button class="btn btn-success btn-sm" onclick="openAddMx()">+ Add MX Record</button>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($mxEntries)): ?>
            <div class="empty-state">No MX entries configured. Add one to route your mail.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Domain</th><th>Priority</th><th>Mail Server (Destination)</th><th style="text-align:right;">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($mxEntries as $mx): ?>
                <tr data-id="<?php echo $mx['id']; ?>">
                    <td><?php echo htmlspecialchars($mx['domain']); ?></td>
                    <td><?php echo (int)$mx['priority']; ?></td>
                    <td style="font-weight:600;"><?php echo htmlspecialchars($mx['destination']); ?></td>
                    <td style="text-align:right;">
                        <button class="btn btn-danger btn-sm" onclick="deleteMx(this)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================
     Email Forwarders / Aliases
     ============================================================ -->
<div class="panel" id="sec-forwarders" style="margin-bottom:24px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#8626; Email Forwarders</span>
        <button class="btn btn-success btn-sm" onclick="openAddForwarder()">+ Add Forwarder</button>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($aliases)): ?>
            <div class="empty-state">No forwarders yet.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Forwarding Address</th><th>Destination</th><th style="text-align:right;">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($aliases as $al): ?>
                <tr data-id="<?php echo $al['id']; ?>">
                    <td style="font-weight:600;"><?php echo htmlspecialchars($al['local_part'].'@'.$al['domain']); ?></td>
                    <td><?php echo htmlspecialchars($al['destination']); ?></td>
                    <td style="text-align:right;">
                        <button class="btn btn-danger btn-sm" onclick="deleteForwarder(this)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================
     Autoresponders
     ============================================================ -->
<div class="panel" id="sec-autoresponders" style="margin-bottom:24px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#9654; Autoresponders</span>
        <button class="btn btn-success btn-sm" onclick="openAddAutoresponder()">+ Add Autoresponder</button>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($autoresponders)): ?>
            <div class="empty-state">No autoresponders configured.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Address</th><th>Subject</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($autoresponders as $ar): ?>
                <tr data-id="<?php echo $ar['id']; ?>"
                    data-body="<?php echo htmlspecialchars($ar['body'], ENT_QUOTES); ?>">
                    <td style="font-weight:600;"><?php echo htmlspecialchars($ar['local_part'].'@'.$ar['domain']); ?></td>
                    <td><?php echo htmlspecialchars($ar['subject']); ?></td>
                    <td><span class="badge <?php echo $ar['enabled'] ? 'badge-ok' : 'badge-warn'; ?>"><?php echo $ar['enabled'] ? 'Active' : 'Disabled'; ?></span></td>
                    <td style="text-align:right;">
                        <button class="btn btn-secondary btn-sm" onclick="openEditAutoresponder(this,'<?php echo htmlspecialchars(addslashes($ar['local_part'])); ?>','<?php echo htmlspecialchars(addslashes($ar['domain'])); ?>','<?php echo htmlspecialchars(addslashes($ar['subject'])); ?>')">Edit</button>
                        <button class="btn btn-danger btn-sm" onclick="deleteAutoresponder(this)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================
     Default Address
     ============================================================ -->
<div class="panel" id="sec-default" style="margin-bottom:24px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#128235; Default Address</span>
        <button class="btn btn-success btn-sm" onclick="openSetDefaultAddress()">+ Set Default Address</button>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($defaultAddresses)): ?>
            <div class="empty-state">No default addresses configured. Unrouted mail will be rejected.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Domain</th><th>Action</th><th>Forward To</th><th style="text-align:right;">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($defaultAddresses as $da): ?>
                <tr data-id="<?php echo $da['id']; ?>">
                    <td style="font-weight:600;">*@<?php echo htmlspecialchars($da['domain']); ?></td>
                    <td><span class="badge <?php echo $da['action']==='forward' ? 'badge-ok' : ($da['action']==='discard' ? 'badge-warn' : 'badge-file'); ?>"><?php echo ucfirst($da['action']); ?></span></td>
                    <td><?php echo $da['action']==='forward' ? htmlspecialchars($da['forward_to']) : '&mdash;'; ?></td>
                    <td style="text-align:right;">
                        <button class="btn btn-danger btn-sm" onclick="deleteDefaultAddress(this)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================
     Email Filters
     ============================================================ -->
<div class="panel" id="sec-filters" style="margin-bottom:24px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#128295; Email Filters</span>
        <button class="btn btn-success btn-sm" onclick="openAddFilter()">+ Add Filter</button>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($filters)): ?>
            <div class="empty-state">No email filters defined.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Mailbox</th><th>Filter Name</th><th>Condition</th><th>Action</th><th style="text-align:right;">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($filters as $f): ?>
                <tr data-id="<?php echo $f['id']; ?>">
                    <td><?php echo htmlspecialchars($f['mailbox_address'] ?? ''); ?></td>
                    <td style="font-weight:600;"><?php echo htmlspecialchars($f['name']); ?></td>
                    <td><?php echo htmlspecialchars($f['condition']); ?></td>
                    <td><?php echo htmlspecialchars($f['action']); ?></td>
                    <td style="text-align:right;">
                        <button class="btn btn-danger btn-sm" onclick="deleteFilter(this)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================
     Mailing Lists
     ============================================================ -->
<div class="panel" id="sec-lists" style="margin-bottom:24px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#128101; Mailing Lists</span>
        <button class="btn btn-success btn-sm" onclick="openCreateList()">+ Create List</button>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($mailingLists)): ?>
            <div class="empty-state">No mailing lists yet.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>List Address</th><th>Description</th><th>Members</th><th style="text-align:right;">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($mailingLists as $ml): ?>
                <?php
                    $memberArr = array_filter(array_map('trim', explode("\n", $ml['members'])));
                    $memberCount = count($memberArr);
                ?>
                <tr data-id="<?php echo $ml['id']; ?>">
                    <td style="font-weight:600;"><?php echo htmlspecialchars($ml['list_name'].'@'.$ml['domain']); ?></td>
                    <td><?php echo htmlspecialchars($ml['description']); ?></td>
                    <td><?php echo $memberCount; ?> member<?php echo $memberCount !== 1 ? 's' : ''; ?></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <button class="btn btn-secondary btn-sm" onclick="openManageList(this,'<?php echo htmlspecialchars(addslashes($ml['members'])); ?>')">Manage Members</button>
                        <button class="btn btn-danger btn-sm" onclick="deleteList(this)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================
     Email Sent Summary
     ============================================================ -->
<div class="panel" id="sec-sent-summary" style="margin-bottom:24px;">
    <div class="panel-head">&#128200; Email Sent Summary</div>
    <div class="panel-body" style="padding:0;">
        <?php
        $sentRows = [];
        foreach (($sentSummary['by_sender'] ?? []) as $address => $count) {
            $sentRows[] = ['address' => $address, 'count' => (int)$count];
        }
        if (empty($sentRows)) {
            foreach ($mailboxes as $mb) {
                $sentDir = DATA_DIR . '/mail/' . $mb['domain'] . '/' . $mb['local_part'] . '/Sent';
                $count = is_dir($sentDir) ? count(glob($sentDir . '/*.json') ?: []) : 0;
                if ($count > 0) {
                    $sentRows[] = ['address' => $mb['local_part'].'@'.$mb['domain'], 'count' => $count];
                }
            }
        }
        ?>
        <?php if (empty($sentRows)): ?>
            <div class="empty-state">No sent mail recorded yet.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Account</th><th>Messages Sent</th></tr></thead>
            <tbody>
                <?php foreach ($sentRows as $r): ?>
                <tr>
                    <td style="font-weight:600;"><?php echo htmlspecialchars($r['address']); ?></td>
                    <td><?php echo $r['count']; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================
     Email Disk Usage
     ============================================================ -->
<div class="panel" id="sec-disk" style="margin-bottom:24px;">
    <div class="panel-head">&#128190; Email Disk Usage</div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($mailboxes)): ?>
            <div class="empty-state">No mailboxes to report.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Account</th><th>Used</th><th>Quota</th><th style="width:200px;">Usage</th></tr></thead>
            <tbody>
                <?php foreach ($mailboxes as $mb): ?>
                <?php
                    $used  = $diskByBox[$mb['id']] ?? 0;
                    $quota = $mb['quota_mb'] * 1048576;
                    $pct   = $quota > 0 ? min(100, round($used / $quota * 100)) : 0;
                    $color = $pct >= 90 ? '#a2484f' : ($pct >= 70 ? 'var(--gold-dark, #b8862f)' : '#4f8a5f');
                    $label = $used >= 1048576 ? number_format($used/1048576,2).' MB'
                           : ($used >= 1024 ? number_format($used/1024,1).' KB' : $used.' B');
                ?>
                <tr>
                    <td style="font-weight:600;"><?php echo htmlspecialchars($mb['local_part'].'@'.$mb['domain']); ?></td>
                    <td><?php echo $label; ?></td>
                    <td><?php echo $mb['quota_mb']; ?> MB</td>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div class="progress" style="flex:1;margin:0;">
                                <div class="progress-fill" style="width:<?php echo $pct; ?>%;background:<?php echo $color; ?>;"></div>
                            </div>
                            <span style="font-size:12px;color:var(--muted);white-space:nowrap;"><?php echo $pct; ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================
     Tile CSS
     ============================================================ -->
<style>
.mail-tiles {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(118px, 1fr));
    gap: 10px;
}
.mail-tile {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 15px 8px 13px;
    background: #fafbf5;
    border: 1px solid #e7eadf;
    border-radius: 14px;
    cursor: pointer;
    transition: box-shadow .15s, border-color .15s, transform .12s, background .15s;
    font-family: inherit;
    font-size: 13px;
    color: inherit;
    text-align: center;
    text-decoration: none;
}
.mail-tile:hover {
    border-color: var(--gold, #e3b04b);
    background: #fff;
    box-shadow: 0 8px 18px color-mix(in srgb, var(--accent-dark) 10%, transparent);
    transform: translateY(-2px);
}
.mail-tile-icon  { font-size: 21px; line-height: 1; height: 26px; display: grid; place-items: center; color: var(--accent, #3b5648); }
.mail-tile-label { font-size: 11.5px; font-weight: 600; line-height: 1.3; color: #3d473f; }
</style>

<!-- ============================================================
     JavaScript
     ============================================================ -->
<script>
/* helper – scroll section into view (not named scrollTo: collides with native Element#scrollTo in inline handlers) */
function scrollToSection(id) {
    const el = document.getElementById(id);
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

/* ---- Mailboxes ---- */
function saveNewMailbox() {
    const local  = document.getElementById('box-local').value.trim();
    const domain = document.getElementById('box-domain').value;
    const pass   = document.getElementById('box-pass').value;
    const pass2  = document.getElementById('box-pass2').value;
    const isUnlimited = document.getElementById('quota-unlimited').checked;
    const quota  = isUnlimited ? 0 : parseInt(document.getElementById('box-quota').value, 10);
    const restricted = document.getElementById('restrict-incoming').checked || document.getElementById('restrict-outgoing').checked;
    const msg    = document.getElementById('mailbox-create-msg');

    if (!local)             { showMailMsg('Local part is required.', false); return; }
    if (!/^\w[\w.\-]*$/.test(local)) { showMailMsg('Local part contains invalid characters.', false); return; }
    if (!pass)              { showMailMsg('Password is required.', false); return; }
    if (pass.length < 6)    { showMailMsg('Password must be at least 6 characters.', false); return; }
    if (pass !== pass2)     { showMailMsg('Passwords do not match.', false); return; }

    const btn = document.getElementById('btn-save-mailbox');
    btn.disabled = true; btn.textContent = 'Saving…';

    apiRequest('/mailboxes', 'POST', {
        local_part: local,
        domain:     domain,
        password:   pass,
        quota_mb:   quota || 100,
        enabled:    restricted ? 0 : 1
    })
    .then(() => {
        showMailMsg('&#9989; Account ' + local + '@' + domain + ' created ' + (restricted ? 'but disabled (restrictions set).' : 'successfully.'), true);
        document.getElementById('box-local').value  = '';
        document.getElementById('box-pass').value   = '';
        document.getElementById('box-pass2').value  = '';
        updateStrengthBar('', 'box-strength');
        btn.disabled = false; btn.textContent = 'Save Account';
        setTimeout(() => location.reload(), 900);
    })
    .catch(e => {
        showMailMsg('&#9888; ' + e.message, false);
        btn.disabled = false; btn.textContent = 'Save Account';
    });
}

function toggleMailboxEnabled(btn) {
    const tr = btn.closest('tr');
    const next = btn.dataset.state === '1' ? 0 : 1;
    btn.disabled = true;
    apiRequest('/mailboxes/enable', 'POST', { id: tr.dataset.id, enabled: next })
        .then(() => { toast(next ? 'Mailbox enabled' : 'Mailbox disabled'); location.reload(); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}

function showMailMsg(html, ok) {
    const el = document.getElementById('mailbox-create-msg');
    el.style.display = 'block';
    el.style.color   = ok ? '#1e7d34' : '#a12633';
    el.innerHTML     = html;
}

function toggleRestriction() {
    const body  = document.getElementById('restriction-body');
    const arrow = document.getElementById('restriction-arrow');
    const open  = body.style.display !== 'none';
    body.style.display  = open ? 'none' : 'block';
    arrow.textContent   = open ? '&#8964;' : '&#8963;';
}

function toggleMailClientSettings() {
    const body  = document.getElementById('mcs-body');
    const arrow = document.getElementById('mcs-arrow');
    const open  = body.style.display !== 'none';
    body.style.display  = open ? 'none' : 'block';
    arrow.textContent   = open ? '&#8963;' : '&#8964;';
}

async function toggleQuotaInput() {
    const isUnlimited = document.getElementById('quota-unlimited').checked;
    document.getElementById('box-quota').disabled = isUnlimited;
    document.getElementById('box-quota').style.opacity = isUnlimited ? '0.4' : '1';
}

/* ---- Password helpers ---- */
async function togglePassVis(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const isText = input.type === 'text';
    input.type   = isText ? 'password' : 'text';
    btn.style.color = isText ? 'var(--muted)' : 'var(--accent, #3b5648)';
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
    /* also copy to confirm field if it exists next to this one */
    const pass2 = document.getElementById('box-pass2');
    if (pass2 && inputId === 'box-pass') pass2.value = pwd;
}

async function updateStrengthBar(val, barId) {
    const bar = document.getElementById(barId);
    if (!bar) return;
    let score = 0;
    if (val.length >= 6)           score++;
    if (val.length >= 10)          score++;
    if (/[A-Z]/.test(val))         score++;
    if (/[0-9]/.test(val))         score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const pct   = score * 20;
    const color = score <= 1 ? '#a2484f' : score <= 2 ? 'var(--gold-dark, #b8862f)' : score <= 3 ? '#f0e04e' : score <= 4 ? '#4f8a5f' : '#4f8a5f';
    bar.style.width      = pct + '%';
    bar.style.background = color;
}

async function openChangePassword(btn) {
    const tr = btn.closest('tr');
    openModal({
        title: 'Change Password — ' + tr.dataset.address,
        fields: [{ id: 'chg-pass', label: 'New Password (min 6)', type: 'password' }],
        submit: 'Update Password',
        onSave: () => apiRequest('/mailboxes/password', 'POST', {
            id: tr.dataset.id,
            password: document.getElementById('chg-pass').value
        })
    });
}

async function openChangeQuota(btn) {
    const tr = btn.closest('tr');
    openModal({
        title: 'Change Quota — ' + tr.dataset.address,
        fields: [{ id: 'chg-quota', label: 'Quota (MB)', type: 'number', value: '100' }],
        submit: 'Update Quota',
        onSave: () => apiRequest('/mailboxes/quota', 'POST', {
            id:       tr.dataset.id,
            quota_mb: document.getElementById('chg-quota').value
        })
    });
}

async function deleteMailbox(btn) {
    const tr = btn.closest('tr');
    if (!(await confirmDialog('Delete mailbox ' + tr.dataset.address + '? This permanently removes all mail.'))) return;
    apiRequest('/mailboxes/' + tr.dataset.id, 'DELETE')
        .then(() => { toast('Mailbox deleted'); tr.remove(); })
        .catch(e => toast(e.message, 'err'));
}

/* ---- MX Entries ---- */
async function openAddMx() {
    openModal({
        title: 'Add MX Entry',
        fields: [
            { id: 'mx-domain',      label: 'Domain',           type: 'text', placeholder: 'example.com' },
            { id: 'mx-priority',    label: 'Priority',         type: 'number', value: '10' },
            { id: 'mx-destination', label: 'Mail Server',      type: 'text', placeholder: 'mail.example.com' }
        ],
        submit: 'Add MX',
        onSave: () => apiRequest('/mx-entries', 'POST', {
            domain:      document.getElementById('mx-domain').value.trim(),
            priority:    document.getElementById('mx-priority').value,
            destination: document.getElementById('mx-destination').value.trim()
        })
    });
}

async function deleteMx(btn) {
    const tr = btn.closest('tr');
    if (!(await confirmDialog('Delete this MX entry?'))) return;
    apiRequest('/mx-entries/' + tr.dataset.id, 'DELETE')
        .then(() => { toast('MX entry deleted'); tr.remove(); })
        .catch(e => toast(e.message, 'err'));
}

/* ---- Forwarders ---- */
async function openAddForwarder() {
    openModal({
        title: 'Add Email Forwarder',
        fields: [
            { id: 'fwd-local',  label: 'Local Part',        type: 'text', placeholder: 'e.g. info' },
            { id: 'fwd-domain', label: 'Domain',             type: 'text', value: 'cpanel.local' },
            { id: 'fwd-dest',   label: 'Forward To (email)', type: 'email' }
        ],
        submit: 'Add Forwarder',
        onSave: () => apiRequest('/aliases', 'POST', {
            local_part:  document.getElementById('fwd-local').value.trim(),
            domain:      document.getElementById('fwd-domain').value.trim(),
            destination: document.getElementById('fwd-dest').value.trim()
        })
    });
}

async function deleteForwarder(btn) {
    const tr = btn.closest('tr');
    if (!(await confirmDialog('Delete this forwarder?'))) return;
    apiRequest('/aliases/' + tr.dataset.id, 'DELETE')
        .then(() => { toast('Forwarder deleted'); tr.remove(); })
        .catch(e => toast(e.message, 'err'));
}

/* ---- Autoresponders ---- */
async function openAddAutoresponder() {
    openModal({
        title: 'Add Autoresponder',
        fields: [
            { id: 'ar-local',   label: 'Local Part',   type: 'text', placeholder: 'e.g. support' },
            { id: 'ar-domain',  label: 'Domain',        type: 'text', value: 'cpanel.local' },
            { id: 'ar-subject', label: 'Subject',       type: 'text', value: 'Out of Office' },
            { id: 'ar-body',    label: 'Message Body',  type: 'textarea', rows: 5, placeholder: 'I am currently out of office...' }
        ],
        submit: 'Save Autoresponder',
        onSave: () => apiRequest('/autoresponders', 'POST', {
            local_part: document.getElementById('ar-local').value.trim(),
            domain:     document.getElementById('ar-domain').value.trim(),
            subject:    document.getElementById('ar-subject').value.trim(),
            body:       document.getElementById('ar-body').value.trim()
        })
    });
}

async function openEditAutoresponder(btn, local, domain, subject) {
    const body = btn.closest('tr').dataset.body || '';
    openModal({
        title: 'Edit Autoresponder — ' + local + '@' + domain,
        fields: [
            { id: 'ar-subject', label: 'Subject',      type: 'text',     value: subject },
            { id: 'ar-body',    label: 'Message Body', type: 'textarea', rows: 5, value: body }
        ],
        submit: 'Save',
        onSave: () => apiRequest('/autoresponders', 'POST', {
            local_part: local,
            domain:     domain,
            subject:    document.getElementById('ar-subject').value.trim(),
            body:       document.getElementById('ar-body').value.trim()
        })
    });
}

async function deleteAutoresponder(btn) {
    const tr = btn.closest('tr');
    if (!(await confirmDialog('Delete this autoresponder?'))) return;
    apiRequest('/autoresponders/' + tr.dataset.id, 'DELETE')
        .then(() => { toast('Autoresponder deleted'); tr.remove(); })
        .catch(e => toast(e.message, 'err'));
}

/* ---- Default Address ---- */
async function openSetDefaultAddress() {
    openModal({
        title: 'Set Default Address',
        fields: [
            { id: 'da-domain',  label: 'Domain',   type: 'text',   placeholder: 'example.com' },
            { id: 'da-action',  label: 'Action',   type: 'select', options: [
                { value: 'fail',    label: 'Fail (bounce unrouted mail)' },
                { value: 'discard', label: 'Discard (silently drop)'    },
                { value: 'forward', label: 'Forward to address'         }
            ]},
            { id: 'da-fwd', label: 'Forward To (if action = forward)', type: 'email', placeholder: 'catchall@example.com' }
        ],
        submit: 'Save',
        onSave: () => apiRequest('/default-address', 'POST', {
            domain:     document.getElementById('da-domain').value.trim(),
            action:     document.getElementById('da-action').value,
            forward_to: document.getElementById('da-fwd').value.trim()
        })
    });
}

async function deleteDefaultAddress(btn) {
    const tr = btn.closest('tr');
    if (!(await confirmDialog('Remove this default address rule?'))) return;
    apiRequest('/default-address/' + tr.dataset.id, 'DELETE')
        .then(() => { toast('Default address removed'); tr.remove(); })
        .catch(e => toast(e.message, 'err'));
}

/* ---- Email Filters ---- */
async function openAddFilter() {
    /* Build mailbox options from the accounts table */
    const opts = Array.from(document.querySelectorAll('#sec-accounts tbody tr'))
        .map(tr => ({ value: tr.dataset.id, label: tr.dataset.address }));
    if (!opts.length) { toast('Create an email account first.', 'err'); return; }
    openModal({
        title: 'Add Email Filter',
        fields: [
            { id: 'flt-box',       label: 'Mailbox',   type: 'select', options: opts },
            { id: 'flt-name',      label: 'Filter Name',   type: 'text', placeholder: 'e.g. Block spam' },
            { id: 'flt-condition', label: 'Condition',      type: 'text', placeholder: 'Subject contains [SPAM]' },
            { id: 'flt-action',    label: 'Action',         type: 'text', placeholder: 'Move to Spam / Discard' }
        ],
        submit: 'Add Filter',
        onSave: () => apiRequest('/mail-filters', 'POST', {
            mailbox_id: document.getElementById('flt-box').value,
            name:       document.getElementById('flt-name').value.trim(),
            condition:  document.getElementById('flt-condition').value.trim(),
            action:     document.getElementById('flt-action').value.trim()
        })
    });
}

async function deleteFilter(btn) {
    const tr = btn.closest('tr');
    if (!(await confirmDialog('Delete this filter?'))) return;
    apiRequest('/mail-filters/' + tr.dataset.id, 'DELETE')
        .then(() => { toast('Filter deleted'); tr.remove(); })
        .catch(e => toast(e.message, 'err'));
}

/* ---- Mailing Lists ---- */
async function openCreateList() {
    openModal({
        title: 'Create Mailing List',
        fields: [
            { id: 'ml-name',   label: 'List Name',    type: 'text', placeholder: 'e.g. newsletter' },
            { id: 'ml-domain', label: 'Domain',        type: 'text', value: 'cpanel.local' },
            { id: 'ml-desc',   label: 'Description',   type: 'text', placeholder: 'Monthly newsletter' },
            { id: 'ml-members',label: 'Members (one email per line)', type: 'textarea', rows: 4 }
        ],
        submit: 'Create List',
        onSave: () => apiRequest('/mailing-lists', 'POST', {
            list_name:   document.getElementById('ml-name').value.trim(),
            domain:      document.getElementById('ml-domain').value.trim(),
            description: document.getElementById('ml-desc').value.trim(),
            members:     document.getElementById('ml-members').value.trim()
        })
    });
}

async function openManageList(btn, currentMembers) {
    const tr  = btn.closest('tr');
    const id  = tr.dataset.id;
    openModal({
        title: 'Manage Members',
        fields: [{ id: 'ml-edit-members', label: 'Members (one email per line)', type: 'textarea', rows: 8, value: currentMembers }],
        submit: 'Save Members',
        onSave: () => apiRequest('/mailing-lists/' + id, 'PUT', {
            members: document.getElementById('ml-edit-members').value.trim()
        })
    });
}

async function deleteList(btn) {
    const tr = btn.closest('tr');
    if (!(await confirmDialog('Delete this mailing list?'))) return;
    apiRequest('/mailing-lists/' + tr.dataset.id, 'DELETE')
        .then(() => { toast('Mailing list deleted'); tr.remove(); })
        .catch(e => toast(e.message, 'err'));
}

/* ---- Info-only tiles (no dedicated DB table — show informational modal) ---- */
function openSpamAssassin() {
    openModal({ title: 'SpamAssassin', fields: [], submit: 'Close', onSave: () => 'close' });
    document.getElementById('modal-fields').innerHTML = `
        <div style="font-size:14px;line-height:1.9;">
            <p>&#9989; SpamAssassin integration depends on your mail server configuration.</p>
            <p>In <strong>local/demo mode</strong> all mail is accepted without spam filtering.</p>
            <p>In <strong>IMAP mode</strong>, configure SpamAssassin directly on your mail server
            (<code>/etc/spamassassin/local.cf</code>) and it will apply automatically.</p>
        </div>`;
}

function openTrackDelivery() {
    openModal({ title: 'Track Email Delivery', fields: [], submit: 'Close', onSave: () => 'close' });
    document.getElementById('modal-fields').innerHTML = `
        <div style="font-size:14px;line-height:1.9;">
            <p>Delivery tracking in <strong>local mode</strong> shows sent messages counted under
            <strong>Email Sent Summary</strong> below; inbound mail is stored per mailbox under
            <code>data/mail/&lt;domain&gt;/&lt;user&gt;/INBOX</code>.</p>
            <p>For bounced or deferred mail in <strong>IMAP/SMTP mode</strong>, review your mail server logs:</p>
            <pre style="background:#f7f8f2;padding:10px;border-radius:6px;font-size:13px;margin-top:8px;">tail -f /var/log/maillog        # Postfix
journalctl -u postfix --no-pager # systemd</pre>
            <p style="margin-top:10px;color:var(--muted);">Use the <strong>Sent Summary</strong> tile for messages sent through webmail.</p>
        </div>`;
}

function openEmailRouter() {
    openModal({ title: 'Email Router', fields: [], submit: 'Close', onSave: () => 'close' });
    document.getElementById('modal-fields').innerHTML = `
        <div style="font-size:14px;line-height:1.9;">
            <p>The email router determines how incoming mail is handled:</p>
            <ul style="margin:8px 0 0 20px;">
                <li><strong>Local</strong> — delivered to mailboxes on this server</li>
                <li><strong>Remote</strong> — forwarded to an external mail server via MX records</li>
                <li><strong>Backup</strong> — acts as a secondary MX for failover</li>
            </ul>
            <p style="margin-top:10px;color:var(--muted);">Configure routing via the MX Entries section and your DNS zone editor.</p>
        </div>`;
}

function openEmailQueue() {
    openModal({ title: 'Email Queue', fields: [], submit: 'Close', onSave: () => 'close' });
    document.getElementById('modal-fields').innerHTML = `
        <div style="font-size:14px;line-height:1.9;">
            <p>In <strong>local mode</strong> mail is delivered synchronously — there is no queue.</p>
            <p>In <strong>IMAP/SMTP mode</strong>, manage the mail queue directly on your server:</p>
            <pre style="background:#f7f8f2;padding:10px;border-radius:6px;font-size:13px;margin-top:8px;">mailq          # list queue
postsuper -d ALL   # flush/delete all</pre>
        </div>`;
}

function openDeliverability() {
    openModal({ title: 'Email Deliverability', fields: [], submit: 'Close', onSave: () => 'close' });
    document.getElementById('modal-fields').innerHTML = `
        <div style="font-size:14px;line-height:1.9;">
            <p>Improve deliverability by adding these DNS records for your domain:</p>
            <table class="data" style="margin-top:8px;">
                <thead><tr><th>Type</th><th>Purpose</th><th>Example</th></tr></thead>
                <tbody>
                    <tr><td>SPF</td><td>Authorise sending servers</td><td><code>v=spf1 mx ~all</code></td></tr>
                    <tr><td>DKIM</td><td>Sign outgoing mail</td><td>Generated by mail server</td></tr>
                    <tr><td>DMARC</td><td>Policy enforcement</td><td><code>v=DMARC1; p=quarantine</code></td></tr>
                    <tr><td>PTR</td><td>Reverse DNS</td><td>Set via your hosting provider</td></tr>
                </tbody>
            </table>
            <p style="margin-top:10px;color:var(--muted);">Add these via the <a href="${window.BASE_URL}/dns">DNS Zone Editor</a>.</p>
        </div>`;
}

function openAddressImporter() {
    openModal({
        title: 'Address Importer',
        fields: [
            { id: 'imp-domain',  label: 'Domain',                               type: 'text',     value: 'cpanel.local' },
            { id: 'imp-data',    label: 'Addresses (one per line: email,password or email:forward_to)', type: 'textarea', rows: 8, placeholder: 'user@example.com,password123\ninfo@example.com:admin@example.com' }
        ],
        submit: 'Import',
        onSave: () => {
            const domain = document.getElementById('imp-domain').value.trim();
            const lines  = document.getElementById('imp-data').value.trim().split('\n').filter(l => l.trim());
            const calls  = lines.map(line => {
                const [addr, rest] = line.split(/[,:]/, 2);
                const parts = addr.trim().split('@');
                const local = parts[0], d = parts[1] || domain;
                if (rest && rest.includes('@')) {
                    return apiRequest('/aliases', 'POST', { local_part: local, domain: d, destination: rest.trim() });
                } else {
                    return apiRequest('/mailboxes', 'POST', { local_part: local, domain: d, password: rest ? rest.trim() : 'changeme1', quota_mb: 100 });
                }
            });
            return Promise.allSettled(calls).then(results => {
                const ok  = results.filter(r => r.status === 'fulfilled').length;
                const err = results.filter(r => r.status === 'rejected').length;
                toast('Imported ' + ok + ' address(es)' + (err ? ', ' + err + ' failed.' : '.'));
            });
        }
    });
}

function openRelayers() {
    openModal({ title: 'Email Relayers', fields: [], submit: 'Close', onSave: () => 'close' });
    document.getElementById('modal-fields').innerHTML = `
        <div style="font-size:14px;line-height:1.9;">
            <p>Email relayers are SMTP servers authorised to relay mail on behalf of your domain.</p>
            <p>Configure relay hosts in your SMTP server settings (e.g. Postfix <code>/etc/postfix/main.cf</code>):</p>
            <pre style="background:#f7f8f2;padding:10px;border-radius:6px;font-size:13px;margin-top:8px;">relayhost = [smtp.relay.example.com]:587</pre>
            <p style="margin-top:8px;color:var(--muted);">Your SPF record should also list the relay server: <code>include:relay.example.com</code></p>
        </div>`;
}

function openEncryption() {
    openModal({ title: 'Encryption (S/MIME & PGP)', fields: [], submit: 'Close', onSave: () => 'close' });
    document.getElementById('modal-fields').innerHTML = `
        <div style="font-size:14px;line-height:1.9;">
            <p>End-to-end email encryption options:</p>
            <ul style="margin:8px 0 0 20px;">
                <li><strong>S/MIME</strong> — certificate-based encryption, supported natively by most mail clients</li>
                <li><strong>PGP/GPG</strong> — key-based encryption via browser extensions or desktop clients</li>
            </ul>
            <p style="margin-top:10px;color:var(--muted);">Generate and install certificates/keys in your email client (Thunderbird, Outlook, etc.).</p>
        </div>`;
}

function openBoxtrapper() {
    openModal({ title: 'Boxtrapper', fields: [], submit: 'Close', onSave: () => 'close' });
    document.getElementById('modal-fields').innerHTML = `
        <div style="font-size:14px;line-height:1.9;">
            <p>Boxtrapper requires senders to reply to a verification email before their messages are delivered — preventing most spam.</p>
            <p style="margin-top:8px;color:var(--muted);">This feature requires server-side procmail/filter support. Configure it in your mail server's filter rules.</p>
        </div>`;
}

function openSplitDelivery() {
    openModal({ title: 'Email Split Delivery', fields: [], submit: 'Close', onSave: () => 'close' });
    document.getElementById('modal-fields').innerHTML = `
        <div style="font-size:14px;line-height:1.9;">
            <p>Split delivery routes mail for a domain to two different servers simultaneously — useful when migrating between mail servers.</p>
            <p style="margin-top:8px;color:var(--muted);">Configure by adding multiple MX records with different priorities in the <strong>MX Entries</strong> section above.</p>
        </div>`;
}
</script>
