<div class="page-head">
    <h1>&#128230; PHP PEAR Packages</h1>
</div>

<div class="grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--accent, #3b5648);">&#128230;</div>
        <div><div class="stat-value"><?php echo count($packages); ?></div><div class="stat-label">Installed Packages</div></div>
    </div>
</div>

<?php if (empty($packages)): ?>
<div class="panel">
    <div class="panel-head">PEAR Packages</div>
    <div class="panel-body" style="font-size:14px;line-height:1.9;">
        <p>No PEAR packages detected. The <code>pear</code> command is either not installed or not in PATH.</p>
        <p style="margin-top:10px;color:var(--muted);">To install PEAR, run:</p>
        <pre style="background:#0b1511;color:#abb2bf;padding:12px;border-radius:6px;font-size:13px;margin-top:8px;">php -r "copy('https://pear.php.net/go-pear.phar', 'go-pear.phar');"
php go-pear.phar</pre>
        <p style="margin-top:12px;color:var(--muted);">Common packages:</p>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px;margin-top:10px;">
            <?php
            $commonPear = [
                ['Mail',          'Sending email via PHP mail()'],
                ['Net_SMTP',      'Pure PHP SMTP implementation'],
                ['Mail_Mime',     'MIME message creation'],
                ['DB',            'Database abstraction layer'],
                ['MDB2',          'Database abstraction layer v2'],
                ['HTTP_Request2', 'HTTP client library'],
                ['XML_Parser',    'XML parsing utilities'],
                ['Console_Table', 'Console table formatting'],
            ];
            foreach ($commonPear as [$name, $desc]):
            ?>
            <div style="padding:12px;background:#f7f8f2;border-radius:8px;border:1px solid var(--border);">
                <div style="font-weight:600;font-size:13px;">&#128230; <?php echo htmlspecialchars($name); ?></div>
                <div style="font-size:12px;color:var(--muted);margin-top:4px;"><?php echo htmlspecialchars($desc); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php else: ?>
<div class="panel">
    <div class="panel-head">Installed PEAR Packages</div>
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead><tr><th>Package</th><th>Version</th><th>State</th></tr></thead>
            <tbody>
                <?php foreach ($packages as $p): ?>
                <tr>
                    <td style="font-weight:600;font-family:monospace;">&#128230; <?php echo htmlspecialchars($p['name']); ?></td>
                    <td><?php echo htmlspecialchars($p['version']); ?></td>
                    <td><span class="badge <?php echo $p['state']==='stable' ? 'badge-ok' : 'badge-warn'; ?>">
                        <?php echo htmlspecialchars($p['state']); ?>
                    </span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
