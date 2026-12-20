<?php
$tabs = [
    'spam' => ['SpamAssassin', '&#128027;'],
    'router' => ['Email Router', '&#128260;'],
    'track' => ['Track Delivery', '&#128270;'],
    'queue' => ['Email Queue', '&#128228;'],
    'deliverability' => ['Deliverability', '&#9989;'],
    'importer' => ['Address Importer', '&#128229;'],
    'relayers' => ['Relayers', '&#8646;'],
    'sent' => ['Sent Summary', '&#128200;'],
    'encryption' => ['Encryption / DKIM', '&#128272;'],
    'boxtrapper' => ['BoxTrapper', '&#128230;'],
    'split' => ['Split Delivery', '&#128257;'],
];
$svc = $status;
?>
<div class="page-head">
    <div>
        <h1>&#9993; Email Tools</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Spam, routing, queue, deliverability and DKIM tools for your mail server.</p>
    </div>
    <a class="btn btn-secondary" href="<?php echo $base; ?>/mail/accounts">&#128100; Email Accounts</a>
</div>

<div class="tabs">
    <?php foreach ($tabs as $key => [$label, $icon]): ?>
        <a href="<?php echo $base; ?>/mail/tools?tab=<?php echo $key; ?>" class="<?php echo $tab === $key ? 'active' : ''; ?>">
            <span class="tab-ico"><?php echo $icon; ?></span> <?php echo $label; ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if (!$svc['postfix'] && !$svc['dovecot']): ?>
<div class="alert">
    Postfix/Dovecot are not running on this host. The configuration is saved, but mail delivery requires the full stack installed by <code>deploy/ubuntu/install.sh</code>.
</div>
<?php endif; ?>

<?php if ($tab === 'spam'): ?>
<div class="tool-grid">
    <div class="panel">
        <div class="panel-head">&#128027; SpamAssassin</div>
        <div class="panel-body">
            <p class="muted" style="font-size:13px;margin-bottom:14px;">
                Service: <span class="status-dot <?php echo $svc['spamassassin'] ? 'up' : 'down'; ?>"></span>
                <?php echo $svc['spamassassin'] ? 'running' : 'not running'; ?>
            </p>
            <label style="display:flex;align-items:center;gap:8px;font-weight:400;">
                <input type="checkbox" id="spam-enabled" style="width:auto;" <?php echo !empty($spam['enabled']) ? 'checked' : ''; ?>>
                Enable SpamAssassin filtering
            </label>
            <label for="spam-score">Required score</label>
            <input type="number" id="spam-score" min="0.5" max="20" step="0.5" value="<?php echo e($spam['score'] ?? 5); ?>">
            <label style="display:flex;align-items:center;gap:8px;font-weight:400;margin-top:12px;">
                <input type="checkbox" id="spam-rewrite" style="width:auto;" <?php echo !empty($spam['rewrite']) ? 'checked' : ''; ?>>
                Add <code>[SPAM]</code> to the subject
            </label>
            <label for="spam-white">Whitelist (one address or @domain per line)</label>
            <textarea id="spam-white" rows="4"><?php echo e(implode("\n", $spam['whitelist'] ?? [])); ?></textarea>
            <label for="spam-black">Blacklist</label>
            <textarea id="spam-black" rows="4"><?php echo e(implode("\n", $spam['blacklist'] ?? [])); ?></textarea>
            <div style="margin-top:14px;"><button class="btn btn-primary" onclick="saveSpam(this)">Save settings</button></div>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">&#9432; How it works</div>
        <div class="panel-body" style="font-size:13px;line-height:1.8;color:var(--muted);">
            <p>SpamAssassin scans incoming mail through the <code>spamass-milter</code> milter configured by the installer.</p>
            <p>Rules are written to <code>/etc/spamassassin/local.cf</code> and both services are restarted.</p>
            <p>Use a score of 5.0 for balanced filtering; lower values are stricter.</p>
            <p>Per-mailbox filtering is also available in <a href="<?php echo $base; ?>/mail/accounts#sec-filters">Email Filters</a>.</p>
        </div>
    </div>
</div>

<?php elseif ($tab === 'router'): ?>
<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head">&#128260; Email Router (transport maps)</div>
    <div class="panel-body">
        <p class="muted" style="font-size:13px;margin-bottom:12px;">Route all mail for a domain to another host. Example destination: <code>smtp:[mx.example.net]:25</code>.</p>
        <?php if (empty($routes['transports'])): ?>
            <div class="empty-state">No custom routes. Mail is delivered locally.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Domain</th><th>Destination</th><th class="right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($routes['transports'] as $dom => $dest): ?>
                <tr><td><strong><?php echo e($dom); ?></strong></td><td class="mono"><?php echo e($dest); ?></td>
                <td class="right"><button class="btn btn-danger btn-sm" onclick="removeRoute('<?php echo e($dom); ?>',this)">Delete</button></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<div class="panel">
    <div class="panel-head">Add route</div>
    <div class="panel-body">
        <div style="display:grid;grid-template-columns:1fr 1fr auto;gap:12px;align-items:end;">
            <div><label style="margin-top:0;">Domain</label><input id="route-domain" placeholder="example.com"></div>
            <div><label style="margin-top:0;">Destination</label><input id="route-dest" placeholder="smtp:[mx.example.net]:25"></div>
            <button class="btn btn-primary" onclick="addRoute(this)">Add route</button>
        </div>
    </div>
</div>

<?php elseif ($tab === 'track'): ?>
<div class="panel">
    <div class="panel-head">&#128270; Track Email Delivery</div>
    <div class="panel-body">
        <form method="get" action="<?php echo $base; ?>/mail/tools" style="display:flex;gap:10px;align-items:end;">
            <input type="hidden" name="tab" value="track">
            <div style="flex:1;"><label style="margin-top:0;">Recipient, sender or queue ID</label>
                <input name="q" value="<?php echo e($query ?? ''); ?>" placeholder="user@example.com or 4F2A1B3C"></div>
            <button class="btn btn-primary">Search mail log</button>
        </form>
        <?php if (!empty($track)): ?>
            <div class="mt">
                <?php if (!$track['ok']): ?><div class="alert err"><?php echo e($track['message']); ?></div>
                <?php elseif (empty($track['lines'])): ?><div class="alert info">No log lines matched “<?php echo e($query); ?>”.</div>
                <?php else: ?>
                <pre class="codebox" style="max-height:460px;"><?php echo e(implode("\n", $track['lines'])); ?></pre>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($tab === 'queue'): ?>
<?php
$qCount = (int) ($queue['summary']['requests'] ?? 0);
$qKb = (float) ($queue['summary']['kb'] ?? 0);
$qSize = $qKb >= 1024 ? number_format($qKb / 1024, 1) . ' MB' : number_format($qKb) . ' KB';
?>
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(190px,1fr));margin-bottom:22px;">
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--accent, #3b5648);">&#128228;</div>
        <div><div class="stat-value"><?php echo $qCount; ?></div><div class="stat-label">Queued Messages</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--gold, var(--gold, #e3b04b));color:var(--on-gold, #24382e);">&#128202;</div>
        <div><div class="stat-value"><?php echo $qSize; ?></div><div class="stat-label">Queue Size</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:<?php echo $svc['postfix'] ? '#4f8a5f' : '#b9554a'; ?>;">&#9993;</div>
        <div><div class="stat-value"><?php echo $svc['postfix'] ? 'Running' : 'Stopped'; ?></div><div class="stat-label">Postfix</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:<?php echo $svc['dovecot'] ? '#4f8a5f' : '#b9554a'; ?>;">&#128229;</div>
        <div><div class="stat-value"><?php echo $svc['dovecot'] ? 'Running' : 'Stopped'; ?></div><div class="stat-label">Dovecot</div></div>
    </div>
</div>
<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
        <span>Mail Queue <span class="badge badge-ok" style="margin-left:6px;"><?php echo $qCount; ?> message<?php echo $qCount !== 1 ? 's' : ''; ?></span></span>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button class="btn btn-primary btn-sm" onclick="queueAction('flush',this)">&#8635; Flush queue</button>
            <button class="btn btn-danger btn-sm" onclick="if(confirm('Delete every queued message?')) queueAction('delete-all',this)">Delete all</button>
        </div>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($queue['entries'])): ?>
            <div class="empty-state" style="padding:52px 20px;">
                <div style="font-size:32px;line-height:1;margin-bottom:10px;">&#128228;</div>
                <strong style="display:block;color:var(--text);font-size:15px;margin-bottom:4px;">The mail queue is empty</strong>
                <span style="font-size:13px;">New messages appear here while they wait to be delivered.</span>
            </div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Queue ID</th><th>Size</th><th>Arrival</th><th>Sender / Recipient</th><th class="right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($queue['entries'] as $q): ?>
                <tr><td class="mono"><?php echo e($q['id']); ?></td><td><?php echo number_format($q['size']); ?> B</td>
                <td class="muted"><?php echo e($q['arrival']); ?></td>
                <td><div style="font-weight:600;"><?php echo e($q['sender']); ?></div><div class="muted" style="font-size:12px;"><?php echo e($q['to']); ?></div></td>
                <td class="right" style="white-space:nowrap;">
                    <button class="btn btn-secondary btn-sm" onclick="queueAction('hold','<?php echo e($q['id']); ?>',this)">Hold</button>
                    <button class="btn btn-danger btn-sm" onclick="queueAction('delete','<?php echo e($q['id']); ?>',this)">Delete</button>
                </td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<details class="raw-box mt"><summary>Raw postqueue output</summary><pre class="codebox mt"><?php echo e($queue['raw']); ?></pre></details>

<?php elseif ($tab === 'deliverability'): ?>
<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head">&#9989; Email Deliverability</div>
    <div class="panel-body">
        <form method="get" action="<?php echo $base; ?>/mail/tools" style="display:flex;gap:10px;align-items:end;margin-bottom:16px;">
            <input type="hidden" name="tab" value="deliverability">
            <div><label style="margin-top:0;">Domain</label>
                <select name="domain" onchange="this.form.submit()">
                    <?php foreach ($domains as $d): ?>
                        <option value="<?php echo e($d['name']); ?>" <?php echo $selected === $d['name'] ? 'selected' : ''; ?>><?php echo e($d['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-secondary">Check</button>
        </form>
        <?php if ($report): ?>
        <table class="data table-compact">
            <tbody>
                <tr><th style="width:170px;">SPF</th><td><?php echo $report['spf'] ? '<span class="badge badge-ok">Found</span><div class="mono mt">'.e($report['spf']).'</div>' : '<span class="badge badge-warn">Missing</span>'; ?></td></tr>
                <tr><th>DMARC</th><td><?php echo $report['dmarc'] ? '<span class="badge badge-ok">Found</span><div class="mono mt">'.e($report['dmarc']).'</div>' : '<span class="badge badge-warn">Missing</span>'; ?></td></tr>
                <tr><th>DKIM (mail selector)</th><td><?php echo $report['dkim'] ? '<span class="badge badge-ok">Found</span><div class="codebox mt">'.e($report['dkim']).'</div>' : '<span class="badge badge-warn">Not generated</span>'; ?></td></tr>
                <tr><th>MX records</th><td><?php if (!$report['mx']): ?><span class="badge badge-warn">None</span><?php else: foreach ($report['mx'] as $mx): ?><div class="mono"><?php echo (int)($mx['pri'] ?? 0); ?> <?php echo e($mx['target'] ?? ''); ?></div><?php endforeach; endif; ?></td></tr>
            </tbody>
        </table>
        <?php if ($report['recommendations']): ?>
            <h3 style="font-size:14px;margin:18px 0 8px;">Recommended DNS records</h3>
            <?php foreach ($report['recommendations'] as $r): ?>
                <div class="codebox" style="margin-bottom:8px;"><strong><?php echo e($r['purpose']); ?></strong> &nbsp; <?php echo e($r['type']); ?> &nbsp; <?php echo e($r['name']); ?><br><?php echo e($r['value']); ?></div>
            <?php endforeach; ?>
        <?php endif; ?>
        <div style="margin-top:14px;display:flex;gap:8px;flex-wrap:wrap;">
            <button class="btn btn-primary" onclick="enableDkim('<?php echo e($selected); ?>',this)">Generate DKIM key</button>
            <a class="btn btn-secondary" target="_blank" rel="noopener" href="https://dns.google/query?name=<?php echo urlencode($selected); ?>&type=TXT">Check public DNS</a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($tab === 'importer'): ?>
<div class="tool-grid">
    <div class="panel">
        <div class="panel-head">&#128229; Address Importer</div>
        <div class="panel-body">
            <p class="muted" style="font-size:13px;margin-bottom:12px;">CSV columns: <code>email,password,quota_mb</code>. A blank password generates a random one. Existing addresses are skipped.</p>
            <form id="import-form" onsubmit="return importAddresses(event)">
                <label for="import-csv">CSV file</label>
                <input type="file" id="import-csv" name="csv" accept=".csv,text/csv" required>
                <div style="margin-top:14px;"><button class="btn btn-primary" id="import-btn">Import addresses</button></div>
            </form>
            <div id="import-result" class="mt"></div>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">&#9432; Example</div>
        <div class="panel-body"><pre class="codebox">email,password,quota_mb
sales@example.com,Str0ngPass,1024
support@example.com,,500
info@example.com,Welcome2026,250</pre></div>
    </div>
</div>

<?php elseif ($tab === 'relayers'): ?>
<div class="panel">
    <div class="panel-head">&#8646; Email Relayers (SMTP smart host)</div>
    <div class="panel-body">
        <p class="muted" style="font-size:13px;margin-bottom:14px;">Send all outbound mail through your provider when the VPS IP cannot deliver mail directly.</p>
        <?php $relay = $relay ?? ['enabled'=>false,'host'=>'','port'=>587,'user'=>'']; ?>
        <label style="display:flex;align-items:center;gap:8px;font-weight:400;">
            <input type="checkbox" id="relay-enabled" style="width:auto;" <?php echo !empty($relay['enabled']) ? 'checked' : ''; ?>> Use an SMTP relay
        </label>
        <div style="display:grid;grid-template-columns:2fr 1fr;gap:12px;margin-top:12px;">
            <div><label style="margin-top:0;">Relay host</label><input id="relay-host" value="<?php echo e($relay['host'] ?? ''); ?>" placeholder="smtp.mailprovider.com"></div>
            <div><label style="margin-top:0;">Port</label><input type="number" id="relay-port" value="<?php echo (int)($relay['port'] ?? 587); ?>"></div>
            <div><label style="margin-top:0;">Username</label><input id="relay-user" value="<?php echo e($relay['user'] ?? ''); ?>" autocomplete="off"></div>
            <div><label style="margin-top:0;">Password</label><input type="password" id="relay-pass" placeholder="<?php echo !empty($relay['enabled']) ? 'leave blank to keep' : ''; ?>" autocomplete="new-password"></div>
        </div>
        <div class="mt"><button class="btn btn-primary" onclick="saveRelay(this)">Save relay</button></div>
        <p class="muted" style="font-size:12px;margin-top:12px;">Credentials are written to <code>/etc/postfix/sasl_passwd</code> with 0600 permissions and are never stored in the panel database.</p>
    </div>
</div>

<?php elseif ($tab === 'sent'): ?>
<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#128200; Email Sent Summary — last <?php echo (int)$days; ?> days</span>
        <form method="get" action="<?php echo $base; ?>/mail/tools" style="display:flex;gap:6px;">
            <input type="hidden" name="tab" value="sent">
            <select name="days" onchange="this.form.submit()" style="width:auto;">
                <?php foreach ([1,7,14,30,60] as $d): ?><option value="<?php echo $d; ?>" <?php echo (int)$days === $d ? 'selected' : ''; ?>>Last <?php echo $d; ?> days</option><?php endforeach; ?>
            </select>
        </form>
    </div>
    <div class="panel-body">
        <div class="grid" style="margin-bottom:18px;">
            <div class="stat-card"><div class="stat-icon" style="background:#4f8a5f;">&#9993;</div><div><div class="stat-value"><?php echo number_format($sent['total']); ?></div><div class="stat-label">Messages sent</div></div></div>
            <div class="stat-card"><div class="stat-icon" style="background:var(--accent, #3b5648);">&#128200;</div><div><div class="stat-value"><?php echo number_format(count($sent['by_day'])); ?></div><div class="stat-label">Active days</div></div></div>
        </div>
        <div class="tool-grid">
            <div>
                <h3 style="font-size:14px;margin-bottom:8px;">By day</h3>
                <?php if (empty($sent['by_day'])): ?><div class="empty-state">No “status=sent” lines in the mail log.</div>
                <?php else: ?>
                <table class="data table-compact"><thead><tr><th>Date</th><th class="right">Sent</th></tr></thead><tbody>
                <?php foreach ($sent['by_day'] as $day => $count): ?><tr><td><?php echo e($day); ?></td><td class="right"><?php echo number_format($count); ?></td></tr><?php endforeach; ?>
                </tbody></table>
                <?php endif; ?>
            </div>
            <div>
                <h3 style="font-size:14px;margin-bottom:8px;">Top senders</h3>
                <?php if (empty($sent['by_sender'])): ?><div class="empty-state">No senders found.</div>
                <?php else: ?>
                <table class="data table-compact"><thead><tr><th>Sender</th><th class="right">Sent</th></tr></thead><tbody>
                <?php foreach ($sent['by_sender'] as $sender => $count): ?><tr><td class="mono"><?php echo e($sender); ?></td><td class="right"><?php echo number_format($count); ?></td></tr><?php endforeach; ?>
                </tbody></table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php elseif ($tab === 'encryption'): ?>
<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head">&#128272; Mail TLS</div>
    <div class="panel-body">
        <dl class="kv">
            <dt>Certificate</dt><dd class="mono"><?php echo e($tls['cert_path']); ?></dd>
            <dt>Common name</dt><dd><?php echo e($tls['cert']['subject'] ?? '—'); ?></dd>
            <dt>Issuer</dt><dd><?php echo e($tls['cert']['issuer'] ?? '—'); ?></dd>
            <dt>Expires</dt><dd><?php echo e($tls['cert']['valid_to'] ?? '—'); ?> <?php echo isset($tls['cert']['days']) ? '(' . (int)$tls['cert']['days'] . ' days)' : ''; ?></dd>
            <dt>Postfix TLS</dt><dd class="mono"><?php echo e($tls['postfix'] ?: '—'); ?></dd>
            <dt>Dovecot TLS</dt><dd class="mono"><?php echo e($tls['dovecot'] ?: '—'); ?></dd>
        </dl>
    </div>
</div>
<div class="panel">
    <div class="panel-head">&#128273; DomainKeys Identified Mail (DKIM)</div>
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead><tr><th>Domain</th><th>DKIM record</th><th class="right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($domains as $d): $rec = $dkim[$d['name']] ?? ''; ?>
                <tr>
                    <td><strong><?php echo e($d['name']); ?></strong></td>
                    <td><?php echo $rec ? '<span class="badge badge-ok">Configured</span><div class="mono" style="font-size:11px;max-width:520px;word-break:break-all;">' . e(substr($rec, 0, 160)) . (strlen($rec) > 160 ? '…' : '') . '</div>' : '<span class="badge badge-warn">No key</span>'; ?></td>
                    <td class="right"><button class="btn btn-secondary btn-sm" onclick="enableDkim('<?php echo e($d['name']); ?>',this)"><?php echo $rec ? 'Regenerate' : 'Generate key'; ?></button></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ($tab === 'boxtrapper'): ?>
<div class="tool-grid">
    <div class="panel">
        <div class="panel-head">&#128230; BoxTrapper</div>
        <div class="panel-body">
            <p class="muted" style="font-size:13px;margin-bottom:12px;">Unknown senders receive a verification challenge. Whitelisted senders are delivered immediately. The <code>runtime/boxtrapper.php</code> cron process handles the Maildir queue.</p>
            <label style="display:flex;align-items:center;gap:8px;font-weight:400;">
                <input type="checkbox" id="box-enabled" style="width:auto;" <?php echo !empty($box['enabled']) ? 'checked' : ''; ?>> Enable BoxTrapper
            </label>
            <label>Protected mailboxes</label>
            <select id="box-mailboxes" multiple size="6">
                <?php foreach ($mailboxes as $mb): $addr = $mb['local_part'] . '@' . $mb['domain']; ?>
                    <option value="<?php echo e($addr); ?>" <?php echo in_array($addr, $box['mailboxes'] ?? [], true) ? 'selected' : ''; ?>><?php echo e($addr); ?></option>
                <?php endforeach; ?>
            </select>
            <label>Always allow</label>
            <textarea id="box-white" rows="3"><?php echo e(implode("\n", $box['whitelist'] ?? [])); ?></textarea>
            <label>Always block</label>
            <textarea id="box-black" rows="3"><?php echo e(implode("\n", $box['blacklist'] ?? [])); ?></textarea>
            <div class="mt"><button class="btn btn-primary" onclick="saveBox(this)">Save BoxTrapper</button></div>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head">&#9432; Requirements</div>
        <div class="panel-body" style="font-size:13px;line-height:1.8;color:var(--muted);">
            <p>BoxTrapper works on Dovecot Maildir stores at <code>/var/mail/vhosts/&lt;domain&gt;/&lt;user&gt;/Maildir</code>.</p>
            <p>Add this cron entry (the installer does it). It runs as root so it can read Dovecot's vmail-owned Maildir files:</p>
            <pre class="codebox">* * * * * root php /var/www/cpanel/runtime/boxtrapper.php</pre>
            <p>Challenges are sent through the local Postfix queue. Replies are matched by the token in the subject.</p>
        </div>
    </div>
</div>

<?php elseif ($tab === 'split'): ?>
<div class="panel" style="margin-bottom:18px;">
    <div class="panel-head">&#128257; Email Split Delivery</div>
    <div class="panel-body">
        <p class="muted" style="font-size:13px;margin-bottom:12px;">Deliver a domain's mail to a remote server while keeping the rest local (Postfix transport map).</p>
        <?php if (empty($routes['split'])): ?>
            <div class="empty-state">No split-delivery domains.</div>
        <?php else: ?>
        <table class="data"><thead><tr><th>Domain</th><th>Remote destination</th><th class="right">Actions</th></tr></thead><tbody>
        <?php foreach ($routes['split'] as $dom => $dest): ?>
            <tr><td><strong><?php echo e($dom); ?></strong></td><td class="mono"><?php echo e($dest); ?></td>
            <td class="right"><button class="btn btn-danger btn-sm" onclick="removeSplit('<?php echo e($dom); ?>',this)">Delete</button></td></tr>
        <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
    </div>
</div>
<div class="panel">
    <div class="panel-head">Add split delivery</div>
    <div class="panel-body">
        <div style="display:grid;grid-template-columns:1fr 1fr 100px auto;gap:12px;align-items:end;">
            <div><label style="margin-top:0;">Domain</label><input id="split-domain" placeholder="example.com"></div>
            <div><label style="margin-top:0;">Remote mail host</label><input id="split-host" placeholder="mail.remote.net"></div>
            <div><label style="margin-top:0;">Port</label><input type="number" id="split-port" value="25"></div>
            <button class="btn btn-primary" onclick="addSplit(this)">Add</button>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
async function postJson(url, method, payload) {
    return apiRequest(url, method, payload);
}
async function saveSpam(btn) {
    btn.disabled = true;
    postJson('/mail/spam', 'POST', {
        enabled: document.getElementById('spam-enabled').checked,
        score: document.getElementById('spam-score').value,
        rewrite: document.getElementById('spam-rewrite').checked,
        whitelist: document.getElementById('spam-white').value,
        blacklist: document.getElementById('spam-black').value
    }).then(r => toast(r.message || 'Saved')).catch(e => toast(e.message, 'err')).finally(() => btn.disabled = false);
}
async function addRoute(btn) {
    btn.disabled = true;
    postJson('/mail/router', 'POST', {domain: document.getElementById('route-domain').value, destination: document.getElementById('route-dest').value})
        .then(r => { toast(r.message || 'Route added'); setTimeout(() => location.reload(), 500); })
        .catch(e => toast(e.message, 'err')).finally(() => btn.disabled = false);
}
async function removeRoute(domain, btn) {
    if (!(await confirmDialog('Remove route for ' + domain + '?'))) return;
    postJson('/mail/router', 'DELETE', {domain}).then(() => { toast('Route removed'); btn.closest('tr').remove(); }).catch(e => toast(e.message, 'err'));
}
async function queueAction(action, id, btn) {
    if (btn) btn.disabled = true;
    postJson('/mail/queue', 'POST', {action: action, id: id || ''})
        .then(r => { toast(r.message || 'Done'); setTimeout(() => location.reload(), 600); })
        .catch(e => { toast(e.message, 'err'); if (btn) btn.disabled = false; });
}
async function enableDkim(domain, btn) {
    btn.disabled = true;
    postJson('/mail/dkim', 'POST', {domain}).then(r => { toast(r.message || 'DKIM enabled'); setTimeout(() => location.reload(), 700); })
        .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
async function saveRelay(btn) {
    btn.disabled = true;
    postJson('/mail/relay', 'POST', {
        enabled: document.getElementById('relay-enabled').checked,
        host: document.getElementById('relay-host').value,
        port: document.getElementById('relay-port').value,
        user: document.getElementById('relay-user').value,
        pass: document.getElementById('relay-pass').value
    }).then(r => toast(r.message || 'Relay saved')).catch(e => toast(e.message, 'err')).finally(() => btn.disabled = false);
}
async function saveBox(btn) {
    btn.disabled = true;
    const boxes = Array.from(document.getElementById('box-mailboxes').selectedOptions).map(o => o.value);
    postJson('/mail/boxtrapper', 'POST', {
        enabled: document.getElementById('box-enabled').checked,
        mailboxes: boxes,
        whitelist: document.getElementById('box-white').value,
        blacklist: document.getElementById('box-black').value
    }).then(r => toast(r.message || 'Saved')).catch(e => toast(e.message, 'err')).finally(() => btn.disabled = false);
}
async function addSplit(btn) {
    btn.disabled = true;
    postJson('/mail/split', 'POST', {
        domain: document.getElementById('split-domain').value,
        host: document.getElementById('split-host').value,
        port: document.getElementById('split-port').value
    }).then(r => { toast(r.message || 'Saved'); setTimeout(() => location.reload(), 500); })
      .catch(e => toast(e.message, 'err')).finally(() => btn.disabled = false);
}
async function removeSplit(domain, btn) {
    if (!(await confirmDialog('Remove split delivery for ' + domain + '?'))) return;
    postJson('/mail/split', 'DELETE', {domain}).then(() => { toast('Removed'); btn.closest('tr').remove(); }).catch(e => toast(e.message, 'err'));
}
function importAddresses(e) {
    e.preventDefault();
    const fd = new FormData();
    fd.append('csv', document.getElementById('import-csv').files[0]);
    const btn = document.getElementById('import-btn');
    btn.disabled = true;
    fetch(window.BASE_URL + '/api/mail/import-addresses', {method: 'POST', headers: csrfHeaders(), body: fd})
        .then(r => r.json())
        .then(d => {
            if (!d.success) throw new Error(d.error || 'Import failed');
            let html = '<div class="alert ok">' + d.message + '</div>';
            if (d.skipped && d.skipped.length) html += '<div class="alert">Skipped: ' + d.skipped.join(', ') + '</div>';
            document.getElementById('import-result').innerHTML = html;
        })
        .catch(err => { document.getElementById('import-result').innerHTML = '<div class="alert err">' + err.message + '</div>'; })
        .finally(() => btn.disabled = false);
    return false;
}
</script>
