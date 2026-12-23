<?php
/**
 * Hosting - turns panel records into real websites on the server.
 *
 * Nginx/Apache vhosts, document roots, PHP-FPM version, Let's Encrypt and
 * BIND zones are written through cpanel-helper. Every method fails safely
 * when the panel is not running on a provisioned Linux server.
 */
class Hosting {
    private $store;

    public function __construct() {
        $this->store = new FeatureStore();
    }

    public function siteBase($domain) {
        return '/var/www/' . strtolower($domain);
    }

    public function defaultDocRoot($domain) {
        return $this->siteBase($domain) . '/public_html';
    }

    /** Resolve a user supplied document root to a safe path under /var/www. */
    public function resolveDocRoot($domain, $given = '') {
        $given = trim((string)$given);
        if ($given === '' || $given === '/') {
            return $this->defaultDocRoot($domain);
        }
        if (str_starts_with($given, '/')) {
            $real = rtrim($given, '/');
            if (str_starts_with($real, '/var/www/')) return $real;
            return $this->defaultDocRoot($domain);
        }
        $clean = trim(preg_replace('#\.\.+#', '', $given), '/');
        return $this->siteBase($domain) . '/' . ($clean === '' ? 'public_html' : $clean);
    }

    public function meta($domain = null) {
        $all = $this->store->get('domains', []);
        if ($domain === null) return $all;
        return $all[strtolower($domain)] ?? [];
    }

    public function saveMeta($domain, array $patch) {
        $all = $this->store->get('domains', []);
        $key = strtolower($domain);
        $all[$key] = array_merge($all[$key] ?? [], $patch);
        $this->store->put('domains', $all);
        return $all[$key];
    }

    public function status() {
        $caps = Host::capabilities();
        return [
            'available'   => $caps['linux'] && $caps['helper'],
            'webserver'   => $caps['webserver'],
            'helper'      => $caps['helper'],
            'php_versions'=> $caps['php_sockets'],
            'certbot'     => !empty($caps['binaries']['certbot']),
            'bind'        => !empty($caps['binaries']['named-checkzone']),
        ];
    }

    public function provision($domain, $type = 'main', $docroot = '', $phpVersion = '') {
        $domain = strtolower(trim($domain));
        if (!preg_match('/^[a-z0-9][a-z0-9.-]*\.[a-z]{2,}$/', $domain)) {
            return ['ok' => false, 'message' => 'Invalid domain name'];
        }
        if (!Host::hasHelper()) {
            return ['ok' => false, 'message' => 'Hosting engine is not installed (run deploy/ubuntu/install.sh on the VPS).'];
        }
        $root = $this->resolveDocRoot($domain, $docroot);
        $php  = $phpVersion ?: $this->defaultPhpVersion();
        $meta = $this->meta($domain);
        $ssl  = !empty($meta['ssl'])
            && is_file('/etc/ssl/cpanel/' . $domain . '.crt')
            && is_file('/etc/ssl/cpanel/' . $domain . '.key');

        $create = Host::priv(['site-create', $domain, $root]);
        if (!$create['ok']) {
            return ['ok' => false, 'message' => 'Could not create site: ' . $create['output']];
        }

        $vhost = $this->writeVhost($domain, $root, $ssl, $php);
        if (!$vhost['ok']) {
            return ['ok' => false, 'message' => 'Could not write web server config: ' . $vhost['output']];
        }

        $this->saveMeta($domain, [
            'docroot'        => $root,
            'php'            => $php,
            'type'           => $type,
            'ssl'            => $ssl,
            'provisioned_at' => date('Y-m-d H:i:s'),
        ]);

        $dns = $this->syncDns($domain);
        return [
            'ok'      => true,
            'message' => 'Website provisioned at ' . $root,
            'docroot' => $root,
            'dns'     => $dns,
        ];
    }

    public function deprovision($domain, $removeFiles = false) {
        if (!Host::hasHelper()) return ['ok' => false, 'message' => 'Hosting engine is not installed'];
        $out = Host::priv(['site-delete', strtolower($domain), $removeFiles ? 'files' : 'config']);
        $all = $this->store->get('domains', []);
        unset($all[strtolower($domain)]);
        $this->store->put('domains', $all);
        return ['ok' => $out['ok'], 'message' => $out['output']];
    }

    public function defaultPhpVersion() {
        $versions = $this->phpVersions();
        if (!$versions) return PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
        return array_key_last($versions);
    }

    public function phpVersions() {
        $caps = Host::capabilities();
        $out = [];
        foreach (($caps['php_sockets'] ?? []) as $ver => $sock) {
            $out[$ver] = $sock;
        }
        if (!$out) {
            $out[PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION] = '/run/php/php' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '-fpm.sock';
        }
        return $out;
    }

    public function socketFor($version) {
        $versions = $this->phpVersions();
        if (isset($versions[$version])) return $versions[$version];
        $v = preg_replace('/[^0-9.]/', '', $version);
        return '/run/php/php' . $v . '-fpm.sock';
    }

    public function setPhpVersion($domain, $version) {
        $domain = strtolower($domain);
        $meta = $this->meta($domain);
        if (!$meta) return ['ok' => false, 'message' => 'Domain has not been provisioned'];
        $version = preg_replace('/[^0-9.]/', '', $version);
        $sock = $this->socketFor($version) ?: '';
        if ($sock === '') return ['ok' => false, 'message' => 'Unknown PHP version'];
        $out = $this->writeVhost($domain, $meta['docroot'], !empty($meta['ssl']), $version);
        if ($out['ok']) $this->saveMeta($domain, ['php' => $version]);
        return ['ok' => $out['ok'], 'message' => $out['ok'] ? 'PHP ' . $version . ' applied' : $out['output']];
    }

    public function writeVhost($domain, $root, $ssl = false, $phpVersion = '') {
        $domain = strtolower($domain);
        $caps = Host::capabilities();
        $server = $caps['webserver'] === 'apache' ? 'apache' : 'nginx';
        $phpVersion = $phpVersion ?: ($this->meta($domain)['php'] ?? $this->defaultPhpVersion());
        $sock = $this->socketFor($phpVersion);
        $config = $server === 'apache'
            ? $this->apacheVhost($domain, $root, $ssl, $sock)
            : $this->nginxVhost($domain, $root, $ssl, $sock);
        $out = Host::priv(['vhost-write', $domain, $server], $config);
        return ['ok' => $out['ok'], 'output' => $out['output'], 'server' => $server];
    }

    private function nginxVhost($domain, $root, $ssl, $sock) {
        $logs = '/var/log/nginx/' . $domain;
        $errorPages = $this->errorPageDirectives('nginx');
        $http = <<<CONF
# Managed by Web Control Panel - do not edit by hand
server {
    listen 80;
    listen [::]:80;
    server_name {$domain} www.{$domain};
    root {$root};
    index index.php index.html index.htm;
    access_log {$logs}.access.log;
    error_log  {$logs}.error.log;
    client_max_body_size 512m;
    location / { try_files \$uri \$uri/ /index.php?\$query_string; }
    location ~ \\.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:{$sock};
        fastcgi_read_timeout 300;
    }
    location ~ /\\.(?!well-known) { deny all; }
    location = /favicon.ico { log_not_found off; access_log off; }
{$errorPages}
}
CONF;
        if (!$ssl) return $http;
        $cert = '/etc/ssl/cpanel/' . $domain . '.crt';
        $key  = '/etc/ssl/cpanel/' . $domain . '.key';
        return <<<CONF
# Managed by Web Control Panel - do not edit by hand
server {
    listen 80;
    listen [::]:80;
    server_name {$domain} www.{$domain};
    return 301 https://\$host\$request_uri;
}
server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name {$domain} www.{$domain};
    root {$root};
    index index.php index.html index.htm;
    ssl_certificate     {$cert};
    ssl_certificate_key {$key};
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_prefer_server_ciphers off;
    add_header X-Content-Type-Options nosniff;
    add_header X-Frame-Options SAMEORIGIN;
    access_log {$logs}.access.log;
    error_log  {$logs}.error.log;
    client_max_body_size 512m;
    location / { try_files \$uri \$uri/ /index.php?\$query_string; }
    location ~ \\.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:{$sock};
        fastcgi_read_timeout 300;
    }
    location ~ /\\.(?!well-known) { deny all; }
    location = /favicon.ico { log_not_found off; access_log off; }
{$errorPages}
}
CONF;
    }

    private function apacheVhost($domain, $root, $ssl, $sock) {
        $log = '/var/log/apache2/' . $domain;
        $handler = 'SetHandler "proxy:unix:' . $sock . '|fcgi://localhost/"';
        $base = <<<CONF
# Managed by Web Control Panel - do not edit by hand
<VirtualHost *:80>
    ServerName {$domain}
    ServerAlias www.{$domain}
    DocumentRoot {$root}
    <Directory {$root}>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    <FilesMatch \\.php\$>
        {$handler}
    </FilesMatch>
    ErrorLog \${APACHE_LOG_DIR}/{$domain}.error.log
    CustomLog \${APACHE_LOG_DIR}/{$domain}.access.log combined
    ErrorDocument 403 /error_docs/403.html
    ErrorDocument 404 /error_docs/404.html
    ErrorDocument 500 /error_docs/500.html
</VirtualHost>
CONF;
        if (!$ssl) return $base;
        $cert = '/etc/ssl/cpanel/' . $domain . '.crt';
        $key  = '/etc/ssl/cpanel/' . $domain . '.key';
        return $base . "\n" . <<<CONF
<VirtualHost *:443>
    ServerName {$domain}
    ServerAlias www.{$domain}
    DocumentRoot {$root}
    SSLEngine on
    SSLCertificateFile {$cert}
    SSLCertificateKeyFile {$key}
    <Directory {$root}>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    <FilesMatch \\.php\$>
        {$handler}
    </FilesMatch>
    ErrorLog \${APACHE_LOG_DIR}/{$domain}.error.log
    CustomLog \${APACHE_LOG_DIR}/{$domain}.access.log combined
    ErrorDocument 403 /error_docs/403.html
    ErrorDocument 404 /error_docs/404.html
    ErrorDocument 500 /error_docs/500.html
</VirtualHost>
CONF;
    }

    private function errorPageDirectives($server) {
        if ($server === 'apache') return ''; // handled with ErrorDocument
        return "    error_page 403 /error_docs/403.html;\n"
             . "    error_page 404 /error_docs/404.html;\n"
             . "    error_page 500 502 503 504 /error_docs/500.html;\n"
             . "    location ^~ /error_docs/ { internal; }";
    }

    /** Point a domain at a local Node.js/Python application (reverse proxy). */
    public function writeProxyVhost($domain, $port) {
        $domain = strtolower($domain);
        $port = (int)$port;
        if ($port < 1 || $port > 65535) return ['ok' => false, 'output' => 'Invalid port'];
        $caps = Host::capabilities();
        $server = $caps['webserver'] === 'apache' ? 'apache' : 'nginx';
        $meta = $this->meta($domain);
        $ssl = !empty($meta['ssl']);
        if ($server === 'apache') {
            $config = "<VirtualHost *:80>\n    ServerName {$domain}\n    ServerAlias www.{$domain}\n"
                . "    ProxyPreserveHost On\n    ProxyPass / http://127.0.0.1:{$port}/\n    ProxyPassReverse / http://127.0.0.1:{$port}/\n"
                . "    ErrorLog \${APACHE_LOG_DIR}/{$domain}.error.log\n    CustomLog \${APACHE_LOG_DIR}/{$domain}.access.log combined\n</VirtualHost>\n";
        } else {
            $config = "# Managed by Web Control Panel - reverse proxy\nserver {\n    listen 80;\n    listen [::]:80;\n"
                . "    server_name {$domain} www.{$domain};\n"
                . "    location / {\n        proxy_pass http://127.0.0.1:{$port};\n        proxy_http_version 1.1;\n"
                . "        proxy_set_header Upgrade \$http_upgrade;\n        proxy_set_header Connection 'upgrade';\n"
                . "        proxy_set_header Host \$host;\n        proxy_set_header X-Real-IP \$remote_addr;\n"
                . "        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;\n        proxy_set_header X-Forwarded-Proto \$scheme;\n"
                . "        proxy_cache_bypass \$http_upgrade;\n    }\n"
                . "    access_log /var/log/nginx/{$domain}.access.log;\n    error_log /var/log/nginx/{$domain}.error.log;\n}\n";
        }
        $out = Host::priv(['vhost-write', $domain, $server], $config);
        if ($out['ok']) $this->saveMeta($domain, ['proxy' => 'http://127.0.0.1:' . $port, 'ssl' => $ssl]);
        return ['ok' => $out['ok'], 'output' => $out['output']];
    }

    public function siteInfo($domain) {
        $meta = $this->meta($domain);
        $root = $meta['docroot'] ?? $this->defaultDocRoot($domain);
        return [
            'domain'      => $domain,
            'docroot'     => $root,
            'exists'      => is_dir($root),
            'php'         => $meta['php'] ?? '',
            'ssl'         => !empty($meta['ssl']),
            'provisioned' => !empty($meta['provisioned_at']),
            'disk'        => is_dir($root) ? $this->dirSize($root) : 0,
        ];
    }

    public function dirSize($path) {
        if (!is_dir($path)) return 0;
        $out = Host::run('du -sk ' . escapeshellarg($path) . ' 2>/dev/null', 30);
        if ($out['ok'] && preg_match('/^(\d+)/', trim($out['output']), $m)) {
            return (int)$m[1] * 1024;
        }
        return 0;
    }

    public function syncDns($domain) {
        if (!Host::hasHelper()) return ['ok' => false, 'message' => 'helper not installed'];
        $zone = (new DnsZone())->getZoneByDomain($domain);
        if (!$zone) return ['ok' => false, 'message' => 'No DNS zone'];
        $zoneFile = (new DnsZone())->zoneFile($zone['id']);
        $out = Host::priv(['dns-write', strtolower($domain)], $zoneFile);
        return ['ok' => $out['ok'], 'message' => $out['output']];
    }

    public function syncAllDns() {
        $results = [];
        foreach ((new DnsZone())->getZones() as $zone) {
            $results[$zone['domain']] = $this->syncDns($zone['domain']);
        }
        return $results;
    }

    public function issueSsl($domain, $email = '', $auto = true) {
        $domain = strtolower($domain);
        if (!Host::hasHelper()) return ['ok' => false, 'message' => 'Hosting engine is not installed'];
        $caps = Host::capabilities();
        if (empty($caps['binaries']['certbot'])) {
            return ['ok' => false, 'message' => 'certbot is not installed (apt install certbot python3-certbot-nginx).'];
        }
        $meta = $this->meta($domain);
        $root = $meta['docroot'] ?? $this->defaultDocRoot($domain);
        if (!is_dir($root)) {
            return ['ok' => false, 'message' => 'Document root does not exist: ' . $root];
        }
        $email = filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : ('admin@' . $domain);
        $out = Host::priv(['certbot-issue', $domain, $email, $root], null, 300);
        if (!$out['ok']) {
            return ['ok' => false, 'message' => trim($out['output'])];
        }
        $ssl = $this->readIssuedCert($domain);
        if (!$ssl['ok']) {
            return ['ok' => false, 'message' => 'Certificate issued but could not be exported: ' . $ssl['message']];
        }
        $stored = (new SslCert())->save($domain, $ssl['cert'], $ssl['key'], 'custom');
        $vhost = $this->writeVhost($domain, $root, true, $meta['php'] ?? $this->defaultPhpVersion());
        if (!$vhost['ok']) {
            return ['ok' => false, 'message' => 'Certificate installed but vhost failed: ' . $vhost['output']];
        }
        $this->saveMeta($domain, ['ssl' => true, 'ssl_auto' => $auto]);
        return ['ok' => true, 'message' => 'Let\'s Encrypt certificate installed for ' . $domain, 'store_id' => $stored];
    }

    private function readIssuedCert($domain) {
        $out = Host::priv(['cert-export', $domain]);
        if (!$out['ok']) return ['ok' => false, 'message' => $out['output']];
        $data = json_decode($out['output'], true);
        if (!is_array($data) || empty($data['cert']) || empty($data['key'])) {
            return ['ok' => false, 'message' => 'Unexpected helper output'];
        }
        return ['ok' => true, 'cert' => $data['cert'], 'key' => $data['key']];
    }

    public function installSsl($domain, $certPem, $keyPem) {
        $domain = strtolower(trim($domain));
        if (!preg_match('/^[a-z0-9][a-z0-9.-]*\.[a-z]{2,}$/', $domain)) {
            return ['ok' => false, 'message' => 'Invalid domain'];
        }
        if (!str_contains($certPem, 'BEGIN CERTIFICATE') || !str_contains($keyPem, 'PRIVATE KEY')) {
            return ['ok' => false, 'message' => 'Certificate and private key are required'];
        }
        if (!Host::hasHelper()) return ['ok' => false, 'message' => 'Hosting engine is not installed'];
        $payload = json_encode(['cert' => $certPem, 'key' => $keyPem]);
        $out = Host::priv(['cert-install', $domain], $payload);
        if (!$out['ok']) return ['ok' => false, 'message' => $out['output']];
        $meta = $this->meta($domain);
        $root = $meta['docroot'] ?? $this->defaultDocRoot($domain);
        $vhost = $this->writeVhost($domain, $root, true, $meta['php'] ?? $this->defaultPhpVersion());
        if (!$vhost['ok']) return ['ok' => false, 'message' => $vhost['output']];
        $this->saveMeta($domain, ['ssl' => true]);
        return ['ok' => true, 'message' => 'Certificate installed for ' . $domain];
    }

    public function disableSsl($domain) {
        $meta = $this->meta($domain);
        if (!$meta) return ['ok' => false, 'message' => 'Unknown domain'];
        $out = $this->writeVhost($domain, $meta['docroot'], false, $meta['php'] ?? $this->defaultPhpVersion());
        if ($out['ok']) $this->saveMeta($domain, ['ssl' => false]);
        return ['ok' => $out['ok'], 'message' => $out['ok'] ? 'HTTPS disabled' : $out['output']];
    }

    /* ---------------------------------------------------------------- errors */

    public function errorPages($domain) {
        $result = [];
        foreach ([403, 404, 500] as $code) {
            $file = $this->siteBase($domain) . '/public_html/error_docs/' . $code . '.html';
            $result[$code] = is_file($file) ? (string)@file_get_contents($file) : '';
        }
        return $result;
    }

    public function saveErrorPage($domain, $code, $html) {
        $code = (int)$code;
        if (!in_array($code, [400, 401, 403, 404, 500, 502, 503], true)) {
            return ['ok' => false, 'message' => 'Unsupported status code'];
        }
        if (strlen($html) > 262144) return ['ok' => false, 'message' => 'Page is too large (256 KB max)'];
        $out = Host::priv(['site-write', strtolower($domain), 'public_html/error_docs/' . $code . '.html'], $html);
        return ['ok' => $out['ok'], 'message' => $out['ok'] ? 'Error page saved and published' : $out['output']];
    }
}
