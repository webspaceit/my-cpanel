<?php
$rec = $recommended;
$on  = fn($v) => !empty($v) ? 'checked' : '';
$suffix = fn($s) => $s !== '' ? '<span class="pc-suffix">' . e($s) . '</span>' : '';
?>
<div class="page-head">
    <div>
        <h1>&#9881; Panel Configuration</h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">Change the panel domain, PHP limits, service settings and ports.</p>
    </div>
    <a class="btn btn-secondary" href="<?php echo $base; ?>/status">&#9889; System Status</a>
</div>

<?php if (!$helperOk): ?>
<div class="alert info">Server-wide changes need the Linux helper. The settings are saved now and apply on the Linux server.</div>
<?php endif; ?>

<form class="panel" onsubmit="return savePanelConfig(event, 'info', this)">
    <div class="panel-head"><span>&#9881; Update Panel Configuration</span></div>
    <div class="panel-body">
        <div class="pc-grid">
            <div class="pc-field" id="hostname">
                <label for="pc-hostname">Hostname / Panel Domain <span class="pc-info" title="The domain name used to open this panel.">i</span></label>
                <input type="text" id="pc-hostname" name="hostname" value="<?php echo e($cfg['hostname']); ?>" placeholder="cpanel.example.com" required>
            </div>
            <div class="pc-field">
                <label>Enable Quota</label>
                <label class="pc-switch" title="Turn mailbox quota on or off.">
                    <input type="checkbox" name="enable_quota" <?php echo $on($cfg['enable_quota']); ?>>
                    <span class="pc-slider"></span>
                </label>
            </div>
            <div class="pc-field">
                <label for="pc-primary-ip">Primary IP <span class="pc-info" title="The main IPv4 address of the server.">i</span></label>
                <input type="text" id="pc-primary-ip" name="primary_ip" value="<?php echo e($cfg['primary_ip']); ?>" placeholder="203.0.113.10">
            </div>
            <div class="pc-field">
                <label for="pc-primary-ipv6">Primary IPv6 <span class="pc-info" title="Optional IPv6 address of the server.">i</span></label>
                <input type="text" id="pc-primary-ipv6" name="primary_ipv6" value="<?php echo e($cfg['primary_ipv6']); ?>" placeholder="2001:db8::1">
            </div>
            <div class="pc-field">
                <label for="pc-ns1">NS1</label>
                <input type="text" id="pc-ns1" name="ns1" value="<?php echo e($cfg['ns1']); ?>" placeholder="ns1.example.com">
            </div>
            <div class="pc-field">
                <label for="pc-ns2">NS2</label>
                <input type="text" id="pc-ns2" name="ns2" value="<?php echo e($cfg['ns2']); ?>" placeholder="ns2.example.com">
            </div>
            <div class="pc-field">
                <label for="pc-ns3">NS3</label>
                <input type="text" id="pc-ns3" name="ns3" value="<?php echo e($cfg['ns3']); ?>" placeholder="ns3.example.com">
            </div>
            <div class="pc-field">
                <label for="pc-ns4">NS4</label>
                <input type="text" id="pc-ns4" name="ns4" value="<?php echo e($cfg['ns4']); ?>" placeholder="ns4.example.com">
            </div>
            <div class="pc-field">
                <label for="pc-admin-email">Admin Email Address <span class="pc-info" title="The contact email of the panel administrator.">i</span></label>
                <input type="email" id="pc-admin-email" name="admin_email" value="<?php echo e($cfg['admin_email']); ?>" placeholder="admin@example.com">
            </div>
            <div class="pc-field">
                <label for="pc-from-email">From Email Address <span class="pc-info" title="The sender address for panel email.">i</span></label>
                <input type="email" id="pc-from-email" name="from_email" value="<?php echo e($cfg['from_email']); ?>" placeholder="noreply@example.com">
            </div>
        </div>
        <p class="pc-note">The hostname is applied to the panel web server. The primary IP, IPv6, nameservers and admin email are used for new DNS zones. The from email is used as the panel mail sender.</p>
        <div class="pc-actions"><button type="submit" class="btn btn-primary">Update</button></div>
    </div>
</form>

<form class="panel" onsubmit="return savePanelConfig(event, 'php', this)">
    <div class="panel-head"><span>&#9881; Panel Settings</span></div>
    <div class="panel-body">
        <div class="pc-rows">
            <?php
            $rows = [
                ['php_max_execution_time',        'PHP Max Execution Time',            'seconds', 'Sec', 30,   0],
                ['php_max_post_size',             'PHP Max POST Size',                 'MB',      'MB',  128,  16384],
                ['php_max_upload_size',           'PHP Max Upload Size',               'MB',      'MB',  128,  16384],
                ['php_max_input_vars',            'PHP Max Input Variables',           '',        '',    1000, 0],
                ['client_max_body_size',          'Service Client Max Body Size',      'MB',      'MB',  1,    0],
                ['fpm_max_children',              'PHP-FPM Max Children',              '',        '',    1,    0],
                ['fpm_start_servers',             'PHP-FPM Start Servers',             '',        '',    1,    0],
                ['fpm_min_spare_servers',         'PHP-FPM Min Spare Servers',         '',        '',    1,    0],
                ['fpm_max_spare_servers',         'PHP-FPM Max Spare Servers',         '',        '',    1,    0],
                ['fpm_max_requests',              'PHP-FPM Max Request',               '',        '',    1,    0],
                ['fpm_request_terminate_timeout', 'PHP-FPM Request Terminate Timeout', 'seconds', 'Sec', 1,    0],
                ['php_memory_limit',              'PHP Memory Limit',                  'MB',      'MB',  128,  0],
            ];
            foreach ($rows as [$name, $label, $unit, $suf, $min, $max]): ?>
            <div class="pc-row">
                <div class="pc-row-main">
                    <label for="pc-<?php echo e($name); ?>"><?php echo e($label); ?></label>
                    <div class="pc-hint">Minimum: <?php echo (int)$min; ?><?php echo $max > 0 ? ' &middot; Maximum: ' . (int)$max : ''; ?></div>
                </div>
                <div class="pc-row-input">
                    <div class="pc-rec"><span class="pc-rec-dot"></span><?php echo (int)$rec[$name]; ?><?php echo $unit !== '' ? ' ' . e($unit) : ''; ?></div>
                    <div class="pc-input-wrap">
                        <input type="number" id="pc-<?php echo e($name); ?>" name="<?php echo e($name); ?>" value="<?php echo (int)$cfg[$name]; ?>" min="<?php echo (int)$min; ?>" required>
                        <?php echo $suffix($suf); ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="pc-actions"><button type="submit" class="btn btn-primary">Update</button></div>
    </div>
</form>

<form class="panel" onsubmit="return savePanelConfig(event, 'ports', this)">
    <div class="panel-head"><span>&#9881; Panel Ports</span></div>
    <div class="panel-body">
        <div class="pc-grid">
            <div class="pc-field">
                <label class="pc-check"><input type="checkbox" name="redirect_ssl" <?php echo $on($cfg['redirect_ssl']); ?>> Redirect to SSL Ports <span class="pc-info" title="Send panel traffic to the SSL port.">i</span></label>
            </div>
            <div class="pc-field">
                <label class="pc-check"><input type="checkbox" name="redirect_hostname" <?php echo $on($cfg['redirect_hostname']); ?>> Redirect to Hostname <span class="pc-info" title="Send panel traffic to the panel hostname.">i</span></label>
            </div>
            <div class="pc-field">
                <label class="pc-check"><input type="checkbox" name="disable_panel_alias" <?php echo $on($cfg['disable_panel_alias']); ?>> Disable Panel Aliases <span class="pc-info" title="Accept only the panel hostname, not the aliases below.">i</span></label>
            </div>
            <div class="pc-field"></div>
            <div class="pc-field">
                <label for="pc-admin-port-ssl">Custom Admin Port SSL <span class="pc-info" title="Optional custom port for admin access over SSL. Use 0 for the default.">i</span></label>
                <input type="number" id="pc-admin-port-ssl" name="admin_port_ssl" value="<?php echo (int)$cfg['admin_port_ssl']; ?>" min="0" max="65535">
            </div>
            <div class="pc-field">
                <label for="pc-admin-port">Admin Port Non SSL <span class="pc-info" title="Optional custom port for admin access without SSL. Use 0 for the default.">i</span></label>
                <input type="number" id="pc-admin-port" name="admin_port_non_ssl" value="<?php echo (int)$cfg['admin_port_non_ssl']; ?>" min="0" max="65535">
            </div>
            <div class="pc-field">
                <label for="pc-eu-port-ssl">Enduser Port SSL <span class="pc-info" title="Optional custom SSL port for user access. Use 0 for the default.">i</span></label>
                <input type="number" id="pc-eu-port-ssl" name="enduser_port_ssl" value="<?php echo (int)$cfg['enduser_port_ssl']; ?>" min="0" max="65535">
            </div>
            <div class="pc-field">
                <label for="pc-eu-port">Enduser Port Non SSL <span class="pc-info" title="Optional custom port for user access without SSL. Use 0 for the default.">i</span></label>
                <input type="number" id="pc-eu-port" name="enduser_port_non_ssl" value="<?php echo (int)$cfg['enduser_port_non_ssl']; ?>" min="0" max="65535">
            </div>
            <div class="pc-field">
                <label for="pc-eu-alias">Enduser Panel Aliases <span class="pc-info" title="Extra hostnames that open the panel. Separate them with commas.">i</span></label>
                <input type="text" id="pc-eu-alias" name="enduser_alias" value="<?php echo e($cfg['enduser_alias']); ?>" placeholder="panel.example.com, cp.example.com">
            </div>
            <div class="pc-field">
                <label for="pc-admin-alias">Admin Panel Aliases <span class="pc-info" title="Extra admin hostnames for the panel. Separate them with commas.">i</span></label>
                <input type="text" id="pc-admin-alias" name="admin_alias" value="<?php echo e($cfg['admin_alias']); ?>" placeholder="admin.example.com">
            </div>
        </div>
        <p class="pc-note">Hostname, panel aliases, redirects and custom ports are applied to the panel web server config on the Linux server. Custom ports are added next to 80 and 443, so the panel stays reachable on the current port.</p>
        <div class="pc-actions"><button type="submit" class="btn btn-primary">Update</button></div>
    </div>
</form>

<script>
function savePanelConfig(event, section, form) {
    event.preventDefault();
    const payload = { section: section };
    for (const el of form.elements) {
        if (!el.name) continue;
        payload[el.name] = el.type === 'checkbox' ? el.checked : el.value.trim();
    }
    const btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;
    apiRequest('/config/panel', 'POST', payload)
        .then(r => {
            toast(r.message || 'Settings saved');
            if (btn) btn.disabled = false;
        })
        .catch(e => {
            toast(e.message, 'err');
            if (btn) btn.disabled = false;
        });
    return false;
}
</script>
