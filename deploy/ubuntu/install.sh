#!/usr/bin/env bash
# =============================================================================
#  Web Control Panel - Ubuntu/Debian installer for an unmanaged VPS
#
#  Installs the panel and the services its features control:
#    nginx or apache + PHP-FPM, MySQL, BIND9 (+DNSSEC), Postfix + Dovecot
#    (+SpamAssassin +OpenDKIM), vsftpd, certbot, UFW, fail2ban,
#    phpMyAdmin, Node.js + PM2, WP-CLI, Composer.
#
#  Usage:
#    sudo bash deploy/ubuntu/install.sh panel.example.com
#    sudo PANEL_FQDN=panel.example.com bash deploy/ubuntu/install.sh
#
#  Optional environment variables:
#    WEB_SERVER=nginx|apache      (default nginx)
#    APP_DIR=/var/www/cpanel
#    DB_NAME=cpanel DB_USER=cpanel
#    ADMIN_EMAIL=admin@example.com
#    ENABLE_FIREWALL=1            (0 leaves UFW untouched)
#    INSTALL_NODE=1               (0 skips Node.js/PM2)
#    SKIP_APT=1                   (packages already installed)
# =============================================================================
set -Eeuo pipefail

log()  { printf '\n\033[1;36m==> %s\033[0m\n' "$*"; }
ok()   { printf '\033[1;32m  ✓ %s\033[0m\n' "$*"; }
warn() { printf '\033[1;33m  ! %s\033[0m\n' "$*" >&2; }
die()  { printf '\033[1;31m  ✗ %s\033[0m\n' "$*" >&2; exit 1; }
trap 'die "Installer failed at line $LINENO. See the message above."' ERR

[[ $EUID -eq 0 ]] || die "Run this installer as root (sudo bash deploy/ubuntu/install.sh)."
[[ -f "$(dirname "${BASH_SOURCE[0]}")/../../index.php" ]] || die "Run this script from the panel source tree."

SRC="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
export DEBIAN_FRONTEND=noninteractive
export NEEDRESTART_MODE=a

FQDN="${1:-${PANEL_FQDN:-$(hostname -f 2>/dev/null || hostname)}}"
FQDN="${FQDN,,}"
[[ "$FQDN" =~ ^[a-z0-9.-]+$ ]] || die "Invalid panel hostname: $FQDN"
APP_DIR="${APP_DIR:-/var/www/cpanel}"
WEB_SERVER="${WEB_SERVER:-nginx}"
DB_NAME="${DB_NAME:-cpanel}"
DB_USER="${DB_USER:-cpanel}"
ADMIN_DB_USER="${ADMIN_DB_USER:-paneladmin}"
ADMIN_EMAIL="${ADMIN_EMAIL:-admin@$FQDN}"
PANEL_ADMIN_USER="${PANEL_ADMIN_USER:-admin}"
ENABLE_FIREWALL="${ENABLE_FIREWALL:-1}"
INSTALL_NODE="${INSTALL_NODE:-1}"
SKIP_APT="${SKIP_APT:-0}"
SERVER_IP="$(hostname -I 2>/dev/null | awk '{print $1}')"
[[ -n "$SERVER_IP" ]] || SERVER_IP="127.0.0.1"

rand() { openssl rand -hex "${1:-12}"; }
DB_PASS="${DB_PASS:-$(rand 16)}"
ADMIN_DB_PASS="${ADMIN_DB_PASS:-$(rand 16)}"
PANEL_ADMIN_PASS="${PANEL_ADMIN_PASS:-$(rand 9)}"

case "$WEB_SERVER" in nginx|apache) ;; *) die "WEB_SERVER must be nginx or apache" ;; esac

log "Panel installer"
echo "  Hostname      : $FQDN"
echo "  Server IP     : $SERVER_IP"
echo "  Source        : $SRC"
echo "  Install to    : $APP_DIR"
echo "  Web server    : $WEB_SERVER"
echo "  Database      : $DB_NAME (user $DB_USER)"

# -----------------------------------------------------------------------------
# 1. Packages
# -----------------------------------------------------------------------------
if [[ "$SKIP_APT" != "1" ]]; then
    log "Installing packages (this takes a few minutes)"
    apt-get update -y

    debconf-set-selections <<EOF
postfix postfix/main_mailer_type select Internet Site
postfix postfix/mailname string $FQDN
phpmyadmin phpmyadmin/dbconfig-install boolean false
phpmyadmin phpmyadmin/reconfigure-webserver multiselect
EOF

    CORE=(curl ca-certificates openssl gnupg jq git unzip zip rsync sudo cron logrotate rsyslog
          mysql-server postfix
          dovecot-core dovecot-imapd dovecot-pop3d dovecot-lmtpd dovecot-sieve dovecot-managesieved
          vsftpd bind9 bind9-utils bind9-dnsutils db-util
          certbot ufw fail2ban
          spamassassin opendkim opendkim-tools
          php-cli php-fpm php-mysql php-curl php-mbstring php-xml php-zip php-gd
          php-intl php-bcmath php-soap php-sqlite3 php-pear composer
          phpmyadmin)
    if [[ "$WEB_SERVER" == "nginx" ]]; then CORE+=(nginx python3-certbot-nginx); else CORE+=(apache2 libapache2-mod-fcgid python3-certbot-apache); fi
    # Ubuntu 26 splits the SpamAssassin daemon into a separate package.
    if apt-cache show spamd >/dev/null 2>&1; then CORE+=(spamd); fi
    apt-get install -y --no-install-recommends "${CORE[@]}" || die "Package installation failed."

    # spamass-milter's postinst starts the daemon immediately and chowns the
    # socket to postfix:postfix. Install it only after Postfix has created that
    # user, otherwise apt aborts the whole transaction on a fresh server.
    install -d -m 755 /var/run/spamass /var/spool/postfix/spamass
    apt-get install -y --no-install-recommends spamass-milter \
        || warn "spamass-milter package setup failed; will retry after mail configuration"

    # Optional pieces: a missing package must not abort the whole install.
    for p in php-imagick php-apcu imagemagick tesseract-ocr; do
        apt-get install -y --no-install-recommends "$p" >/dev/null 2>&1 || warn "optional package $p not installed"
    done
    ok "Packages installed"
fi

PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;' 2>/dev/null || true)"
[[ -n "$PHP_VER" ]] || die "PHP CLI is not available after package installation."
ok "PHP $PHP_VER"

PHP_SOCK="$(ls -1 /run/php/php*-fpm.sock 2>/dev/null | head -1 || true)"
[[ -n "$PHP_SOCK" ]] || PHP_SOCK="/run/php/php${PHP_VER}-fpm.sock"

# Larger uploads for the File Manager (default 2M/8M is too small).
PHP_INI="/etc/php/${PHP_VER}/fpm/php.ini"
if [[ -f "$PHP_INI" ]]; then
    sed -i 's/^upload_max_filesize = .*/upload_max_filesize = 512M/; s/^post_max_size = .*/post_max_size = 512M/; s/^max_execution_time = .*/max_execution_time = 300/' "$PHP_INI"
    ok "PHP upload limit set to 512M"
fi

# -----------------------------------------------------------------------------
# 2. Directories and system users
# -----------------------------------------------------------------------------
log "Creating panel directories and mail user"
getent group vmail >/dev/null || groupadd -g 5000 vmail
getent passwd vmail >/dev/null || useradd -g vmail -u 5000 -d /var/mail/vhosts -s /usr/sbin/nologin vmail

install -d -m 755 -o www-data -g www-data /var/www
install -d -m 755 /var/www/git /var/www/webdisk "$APP_DIR"
install -d -m 775 -o www-data -g www-data /var/www/.wp-cli /var/www/.pm2 /var/www/.composer
install -d -m 755 -o vmail -g vmail /var/mail/vhosts
install -d -m 750 -o root -g www-data /etc/ssl/cpanel
install -d -m 750 /etc/cpanel /var/backups/cpanel
install -d -m 775 -o www-data -g www-data /var/log/cpanel
install -d -m 755 /etc/bind/cpanel /etc/bind/cpanel/keys
[ -f /etc/bind/cpanel/00-empty.conf ] || echo '// Panel-managed zones are added here.' > /etc/bind/cpanel/00-empty.conf
install -d -m 700 /root/.cpanel 2>/dev/null || true
chown -R www-data:www-data /var/backups/cpanel /var/www/git /var/www/webdisk

# -----------------------------------------------------------------------------
# 3. MySQL databases
# -----------------------------------------------------------------------------
log "Creating MySQL databases and users"
systemctl enable --now mysql >/dev/null 2>&1 || true
mysql --protocol=socket -uroot <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
CREATE USER IF NOT EXISTS '${ADMIN_DB_USER}'@'localhost' IDENTIFIED BY '${ADMIN_DB_PASS}';
ALTER USER '${ADMIN_DB_USER}'@'localhost' IDENTIFIED BY '${ADMIN_DB_PASS}';
GRANT ALL PRIVILEGES ON *.* TO '${ADMIN_DB_USER}'@'localhost' WITH GRANT OPTION;
FLUSH PRIVILEGES;
SQL

cat > /etc/cpanel/mysql-admin.cnf <<EOF
[client]
user=${ADMIN_DB_USER}
password=${ADMIN_DB_PASS}
host=localhost
EOF
chmod 600 /etc/cpanel/mysql-admin.cnf
ok "MySQL ready"

# -----------------------------------------------------------------------------
# 4. Deploy application files and .env
# -----------------------------------------------------------------------------
log "Deploying panel files to $APP_DIR"
if [[ -f "$APP_DIR/.env" ]]; then
    cp "$APP_DIR/.env" "/root/.cpanel/env.backup.$(date +%s)"
fi

rsync -a --delete \
    --exclude '.git' --exclude '.env' --exclude 'node_modules' \
    --exclude '.cloud-attachments' --exclude '.kilo' --exclude 'testregex.php' --exclude '.user.ini' \
    --exclude 'data/imports/*' --exclude 'data/backups/*' --exclude 'data/mail/*' \
    --exclude 'data/features/*' --exclude 'phpmyadmin' \
    "$SRC/" "$APP_DIR/"

install -d -m 775 -o www-data -g www-data "$APP_DIR/data" "$APP_DIR/data/features" "$APP_DIR/data/imports" "$APP_DIR/runtime"

cat > "$APP_DIR/.env" <<EOF
APP_ENV=production
APP_URL=https://${FQDN}
PANEL_DEMO=0
PANEL_HELPER=/usr/local/bin/cpanel-helper
PANEL_TERMINAL=1
PANEL_HOME=/var/www
PHPMYADMIN_URL=/phpmyadmin
PANEL_PUBLIC_IP=${PUBLIC_IP:-${SERVER_IP}}
WEBMAIL_MODE=imap
WEBMAIL_TLS_VERIFY=0
BACKUPS_DIR=/var/backups/cpanel
DB_HOST=localhost
DB_NAME=${DB_NAME}
DB_USER=${DB_USER}
DB_PASS=${DB_PASS}
DB_ADMIN_HOST=localhost
DB_ADMIN_USER=${ADMIN_DB_USER}
DB_ADMIN_PASS=${ADMIN_DB_PASS}
EOF

chown -R root:www-data "$APP_DIR"
find "$APP_DIR" -type d -exec chmod 755 {} \;
find "$APP_DIR" -type f -exec chmod 644 {} \;
chmod 640 "$APP_DIR/.env"
chown root:www-data "$APP_DIR/.env"
chown -R www-data:www-data "$APP_DIR/data" "$APP_DIR/runtime"
chmod -R 775 "$APP_DIR/data" "$APP_DIR/runtime"
ok "Files deployed"

# -----------------------------------------------------------------------------
# 5. Privileged helper + restricted sudo
# -----------------------------------------------------------------------------
log "Installing root helper"
install -m 755 "$SRC/bin/cpanel-helper" /usr/local/bin/cpanel-helper
cat > /etc/sudoers.d/cpanel <<'EOF'
www-data ALL=(root) NOPASSWD: /usr/local/bin/cpanel-helper *
EOF
chmod 440 /etc/sudoers.d/cpanel
visudo -cf /etc/sudoers.d/cpanel >/dev/null || die "sudoers validation failed"
ok "Helper installed"

# -----------------------------------------------------------------------------
# 6. Web server + panel vhost
# -----------------------------------------------------------------------------
log "Configuring $WEB_SERVER"
if [[ "$WEB_SERVER" == "nginx" ]]; then
    rm -f /etc/nginx/sites-enabled/default
    cat > /etc/nginx/sites-available/cpanel.conf <<EOF
server {
    listen 80;
    listen [::]:80;
    server_name ${FQDN} ${SERVER_IP};
    root ${APP_DIR};
    index index.php index.html;
    client_max_body_size 2048m;
    client_body_timeout 600s;

    gzip on;
    gzip_vary on;
    gzip_proxied any;
    gzip_comp_level 6;
    gzip_min_length 256;
    gzip_types text/plain text/css application/json application/javascript text/javascript text/xml application/xml application/xml+rss image/svg+xml;

    access_log /var/log/nginx/cpanel.access.log;
    error_log  /var/log/nginx/cpanel.error.log;

    location ~* ^/(data|app|deploy|runtime|bin)(/|$) {
        deny all;
        return 404;
    }
    location ~ /\.(?!well-known) {
        deny all;
    }
    location = /favicon.ico { access_log off; log_not_found off; }
    location /public/ {
        expires 30d;
        access_log off;
    }
    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }
    location ~ \\.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:${PHP_SOCK};
        fastcgi_read_timeout 600s;
    }
}
EOF
    ln -sfn /etc/nginx/sites-available/cpanel.conf /etc/nginx/sites-enabled/cpanel.conf
    # Catch-all vhost: an unknown domain must not show another customer's site.
    install -d -m 750 -o root -g www-data /etc/ssl/cpanel
    if [[ ! -f /etc/ssl/cpanel/default.crt || ! -f /etc/ssl/cpanel/default.key ]]; then
        openssl req -x509 -nodes -newkey rsa:2048 -days 3650 -subj "/CN=default" \
            -keyout /etc/ssl/cpanel/default.key -out /etc/ssl/cpanel/default.crt >/dev/null 2>&1
        chown root:www-data /etc/ssl/cpanel/default.key /etc/ssl/cpanel/default.crt
        chmod 640 /etc/ssl/cpanel/default.key
        chmod 644 /etc/ssl/cpanel/default.crt
    fi
    cat > /etc/nginx/sites-available/00-default.conf <<'EOF'
server {
    listen 80 default_server;
    listen [::]:80 default_server;
    listen 443 ssl default_server;
    listen [::]:443 ssl default_server;
    ssl_certificate     /etc/ssl/cpanel/default.crt;
    ssl_certificate_key /etc/ssl/cpanel/default.key;
    ssl_protocols TLSv1.2 TLSv1.3;
    server_name _;
    default_type text/plain;
    return 404 "No website is configured for this domain.\n";
}
EOF
    ln -sfn /etc/nginx/sites-available/00-default.conf /etc/nginx/sites-enabled/00-default.conf
    nginx -t || die "nginx configuration test failed"
    systemctl enable --now nginx
    systemctl reload nginx
else
    a2enmod proxy_fcgi setenvif rewrite headers >/dev/null
    a2dissite 000-default >/dev/null 2>&1 || true
    a2disconf phpmyadmin >/dev/null 2>&1 || true
    cat > /etc/apache2/sites-available/cpanel.conf <<EOF
<VirtualHost *:80>
    ServerName ${FQDN}
    ServerAlias ${SERVER_IP}
    DocumentRoot ${APP_DIR}
    <Directory ${APP_DIR}>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    <DirectoryMatch "^${APP_DIR}/(data|app|deploy|runtime|bin)">
        Require all denied
    </DirectoryMatch>
    <FilesMatch "^\.">
        Require all denied
    </FilesMatch>
    <FilesMatch "\.php\$">
        SetHandler "proxy:unix:${PHP_SOCK}|fcgi://localhost"
    </FilesMatch>
    Alias /phpmyadmin /usr/share/phpmyadmin
    <Directory /usr/share/phpmyadmin>
        Options -Indexes +FollowSymLinks
        DirectoryIndex index.php
        Require all granted
    </Directory>
    ErrorLog \${APACHE_LOG_DIR}/cpanel-error.log
    CustomLog \${APACHE_LOG_DIR}/cpanel-access.log combined
</VirtualHost>
EOF
    a2ensite cpanel >/dev/null
    apache2ctl configtest || die "Apache configuration test failed"
    systemctl enable --now apache2
    systemctl reload apache2
fi
ok "$WEB_SERVER configured"

# -----------------------------------------------------------------------------
# 7. phpMyAdmin
# -----------------------------------------------------------------------------
log "Configuring phpMyAdmin"
ln -sfn /usr/share/phpmyadmin "$APP_DIR/phpmyadmin"
if [[ -d /etc/phpmyadmin/conf.d ]]; then
    BLOWFISH="$(openssl rand -base64 24 | tr -d '\n')"
    cat > /etc/phpmyadmin/conf.d/99-cpanel.php <<EOF
<?php
\$cfg['blowfish_secret'] = '${BLOWFISH}';
\$cfg['Servers'][1]['auth_type'] = 'cookie';
\$cfg['Servers'][1]['AllowNoPassword'] = false;
\$cfg['MaxRows'] = 200;
\$cfg['UploadDir'] = '';
\$cfg['SaveDir'] = '';
EOF
    chown root:www-data /etc/phpmyadmin/conf.d/99-cpanel.php
    chmod 640 /etc/phpmyadmin/conf.d/99-cpanel.php
fi
ok "phpMyAdmin available at /phpmyadmin"

# -----------------------------------------------------------------------------
# 8. BIND9 (authoritative DNS + DNSSEC)
# -----------------------------------------------------------------------------
log "Configuring BIND9"
if ! grep -q 'include "/etc/bind/cpanel/\*.conf"' /etc/bind/named.conf.local 2>/dev/null; then
    echo 'include "/etc/bind/cpanel/*.conf";' >> /etc/bind/named.conf.local
fi
sed -i 's/listen-on { 127.0.0.1; };/listen-on { any; };/' /etc/bind/named.conf.options || true
sed -i 's/listen-on-v6 { any; };/listen-on-v6 { any; };/' /etc/bind/named.conf.options || true
sed -i 's/allow-query { localhost; };/allow-query { any; };/' /etc/bind/named.conf.options || true
sed -i 's/recursion yes;/recursion no;/' /etc/bind/named.conf.options || true
named-checkconf || warn "named-checkconf reported a problem"
systemctl enable --now bind9 >/dev/null 2>&1 || systemctl enable --now named >/dev/null 2>&1 || warn "BIND did not start"
ok "BIND ready (zones are added from the panel)"

# Copy renewed Let's Encrypt certificates into the panel's SSL directory and
# reload the web server, so Automatic SSL keeps working after renewals.
install -d -m 755 /etc/letsencrypt/renewal-hooks/deploy
cat > /etc/letsencrypt/renewal-hooks/deploy/cpanel-copy.sh <<'EOF'
#!/bin/bash
set -e
for live in /etc/letsencrypt/live/*/; do
    domain="$(basename "$live")"
    [ "$domain" = "README" ] && continue
    [ -f "$live/fullchain.pem" ] || continue
    install -d -m 750 -o root -g www-data /etc/ssl/cpanel
    install -m 644 "$live/fullchain.pem" "/etc/ssl/cpanel/$domain.crt"
    install -m 640 "$live/privkey.pem" "/etc/ssl/cpanel/$domain.key"
    chown root:www-data "/etc/ssl/cpanel/$domain.key"
done
systemctl reload nginx 2>/dev/null || systemctl reload apache2 2>/dev/null || true
EOF
chmod 755 /etc/letsencrypt/renewal-hooks/deploy/cpanel-copy.sh

# -----------------------------------------------------------------------------
# 9. Postfix + Dovecot
# -----------------------------------------------------------------------------
log "Configuring mail (Postfix + Dovecot)"
echo "$FQDN" > /etc/mailname
postconf -e "myhostname = ${FQDN}"
postconf -e "mydomain = ${FQDN}"
postconf -e 'myorigin = /etc/mailname'
postconf -e 'mydestination = localhost, localhost.localdomain, $myhostname'
postconf -e 'inet_interfaces = all'
postconf -e 'inet_protocols = ipv4'
postconf -e 'virtual_mailbox_domains = hash:/etc/postfix/virtual_domains'
postconf -e 'virtual_mailbox_maps = hash:/etc/postfix/virtual_mailbox_maps'
postconf -e 'virtual_alias_maps = hash:/etc/postfix/virtual_alias_maps'
postconf -e 'virtual_mailbox_base = /var/mail/vhosts'
postconf -e 'virtual_transport = lmtp:unix:private/dovecot-lmtp'
postconf -e 'virtual_uid_maps = static:5000'
postconf -e 'virtual_gid_maps = static:5000'
postconf -e 'home_mailbox = Maildir/'
postconf -e 'smtpd_tls_security_level = may'
postconf -e 'smtpd_tls_cert_file = /etc/ssl/certs/ssl-cert-snakeoil.pem'
postconf -e 'smtpd_tls_key_file = /etc/ssl/private/ssl-cert-snakeoil.key'
postconf -e 'smtp_tls_security_level = may'
postconf -e 'smtpd_sasl_type = dovecot'
postconf -e 'smtpd_sasl_path = private/auth'
postconf -e 'smtpd_sasl_auth_enable = yes'
postconf -e 'smtpd_relay_restrictions = permit_mynetworks permit_sasl_authenticated defer_unauth_destination'
postconf -e 'smtpd_recipient_restrictions = permit_mynetworks permit_sasl_authenticated reject_unauth_destination'
postconf -e 'message_size_limit = 52428800'
postconf -e 'mailbox_size_limit = 0'
postconf -e 'recipient_delimiter = +'
postconf -e 'milter_default_action = accept'
postconf -e 'milter_protocol = 6'
postconf -e 'smtpd_milters = inet:127.0.0.1:12301 unix:/spamass/spamass.sock'
postconf -e 'non_smtpd_milters = inet:127.0.0.1:12301'

touch /etc/postfix/virtual_domains /etc/postfix/virtual_mailbox_maps /etc/postfix/virtual_alias_maps
postmap /etc/postfix/virtual_domains /etc/postfix/virtual_mailbox_maps /etc/postfix/virtual_alias_maps
chown root:postfix /etc/postfix/virtual_domains /etc/postfix/virtual_mailbox_maps /etc/postfix/virtual_alias_maps
chmod 644 /etc/postfix/virtual_domains
chmod 640 /etc/postfix/virtual_mailbox_maps /etc/postfix/virtual_alias_maps

# Submission (587) and SMTPS (465)
postconf -M submission/inet='submission inet n - y - - smtpd'
postconf -P 'submission/inet/syslog_name=postfix/submission'
postconf -P 'submission/inet/smtpd_tls_security_level=encrypt'
postconf -P 'submission/inet/smtpd_sasl_auth_enable=yes'
postconf -P 'submission/inet/smtpd_client_restrictions=permit_sasl_authenticated,reject'
postconf -M smtps/inet='smtps inet n - y - - smtpd'
postconf -P 'smtps/inet/syslog_name=postfix/smtps'
postconf -P 'smtps/inet/smtpd_tls_wrappermode=yes'
postconf -P 'smtps/inet/smtpd_sasl_auth_enable=yes'
postconf -P 'smtps/inet/smtpd_client_restrictions=permit_sasl_authenticated,reject'

# Dovecot: virtual mailboxes, LMTP, Sieve, quota
sed -i 's|^#mail_location =.*|mail_location = maildir:/var/mail/vhosts/%d/%n/Maildir|' /etc/dovecot/conf.d/10-mail.conf
sed -i 's|^mail_location =.*|mail_location = maildir:/var/mail/vhosts/%d/%n/Maildir|' /etc/dovecot/conf.d/10-mail.conf
sed -i 's|^#mail_privileged_group =.*|mail_privileged_group = mail|' /etc/dovecot/conf.d/10-mail.conf
sed -i 's|^disable_plaintext_auth =.*|disable_plaintext_auth = yes|' /etc/dovecot/conf.d/10-auth.conf
sed -i 's|^auth_mechanisms =.*|auth_mechanisms = plain login|' /etc/dovecot/conf.d/10-auth.conf
sed -i 's|^!include auth-system.conf.ext|#!include auth-system.conf.ext|' /etc/dovecot/conf.d/10-auth.conf
DOVECOT_VERSION="$(dovecot --version 2>/dev/null | awk '{print $1}')"
# The packaged 10-auth.conf already contains a commented
# "#!include auth-passwdfile.conf.ext"; match only the active line.
grep -q '^!include auth-passwdfile.conf.ext' /etc/dovecot/conf.d/10-auth.conf || \
    echo '!include auth-passwdfile.conf.ext' >> /etc/dovecot/conf.d/10-auth.conf

cat > /etc/dovecot/conf.d/auth-passwdfile.conf.ext <<'EOF'
passdb {
  driver = passwd-file
  args = scheme=SHA512-CRYPT username_format=%u /etc/dovecot/cpanel-users
}
userdb {
  driver = passwd-file
  args = username_format=%u /etc/dovecot/cpanel-users
  default_fields = uid=5000 gid=5000 home=/var/mail/vhosts/%d/%n
}
EOF

# Dovecot 2.4 uses named passdb/userdb sections and new field syntax.
if dpkg --compare-versions "${DOVECOT_VERSION:-0}" ge 2.4; then
cat > /etc/dovecot/conf.d/auth-passwdfile.conf.ext <<'EOF'
passdb passwd-file {
  auth_username_format = %{user}
  passwd_file_path = /etc/dovecot/cpanel-users
}
userdb passwd-file {
  auth_username_format = %{user}
  passwd_file_path = /etc/dovecot/cpanel-users
  fields {
    uid=5000
    gid=5000
  }
}
EOF
fi

# Dovecot runs as the dovecot user and cannot read the snakeoil key from
# /etc/ssl/private, so give it a private copy with the right group.
install -d -m 750 -o root -g dovecot /etc/dovecot/private
install -m 640 -o root -g dovecot /etc/ssl/certs/ssl-cert-snakeoil.pem /etc/dovecot/private/cpanel.crt
install -m 640 -o root -g dovecot /etc/ssl/private/ssl-cert-snakeoil.key /etc/dovecot/private/cpanel.key

cat > /etc/dovecot/conf.d/99-cpanel.conf <<'EOF'
mail_privileged_group = mail
mail_plugins = $mail_plugins quota
ssl = required
ssl_cert = </etc/dovecot/private/cpanel.crt
ssl_key = </etc/dovecot/private/cpanel.key
ssl_min_protocol = TLSv1.2
postmaster_address = postmaster@localhost
protocol imap {
  mail_plugins = $mail_plugins imap_quota
}
protocol lmtp {
  mail_plugins = $mail_plugins sieve
}
plugin {
  sieve = ~/sieve/cpanel.sieve
  sieve_dir = ~/sieve
  quota = maildir:User quota
  quota_rule = *:storage=1G
}
EOF
sed -i "s|postmaster_address = postmaster@localhost|postmaster_address = postmaster@${FQDN}|" /etc/dovecot/conf.d/99-cpanel.conf

# Dovecot 2.4 renamed the TLS settings, removed the plugin section and no
# longer expands the $mail_plugins variable inside protocol blocks.
if dpkg --compare-versions "${DOVECOT_VERSION:-0}" ge 2.4; then
    sed -i 's|^ssl_cert = <|ssl_server_cert_file = |; s|^ssl_key = <|ssl_server_key_file = |' /etc/dovecot/conf.d/99-cpanel.conf
    sed -i 's|^mail_plugins = \$mail_plugins quota|mail_plugins = quota|; s|^  mail_plugins = \$mail_plugins imap_quota|  mail_plugins = quota imap_quota|; s|^  mail_plugins = \$mail_plugins sieve|  mail_plugins = quota sieve|' /etc/dovecot/conf.d/99-cpanel.conf
    sed -i '/^plugin {/,/^}/d' /etc/dovecot/conf.d/99-cpanel.conf
    cat >> /etc/dovecot/conf.d/99-cpanel.conf <<'EOF'
quota_driver = maildir
quota_storage_size = 1G
mail_driver = maildir
mail_path = %{home}/Maildir
mail_inbox_path =
protocol lmtp {
  auth_username_format = %{user | lower}
}
EOF
fi

# Add the Postfix sockets only when 10-master.conf does not already define them.
if ! grep -qE '^[[:space:]]*unix_listener /var/spool/postfix/private/auth' /etc/dovecot/conf.d/10-master.conf; then
cat >> /etc/dovecot/conf.d/99-cpanel.conf <<'EOF'
service auth {
  unix_listener /var/spool/postfix/private/auth {
    mode = 0666
    user = postfix
    group = postfix
  }
}
EOF
fi
if ! grep -qE '^[[:space:]]*unix_listener /var/spool/postfix/private/dovecot-lmtp' /etc/dovecot/conf.d/10-master.conf; then
cat >> /etc/dovecot/conf.d/99-cpanel.conf <<'EOF'
service lmtp {
  unix_listener /var/spool/postfix/private/dovecot-lmtp {
    mode = 0600
    user = postfix
    group = postfix
  }
}
EOF
fi

install -d -m 750 -o vmail -g vmail /var/mail/vhosts
touch /etc/dovecot/cpanel-users
chown root:dovecot /etc/dovecot/cpanel-users
chmod 640 /etc/dovecot/cpanel-users

# SpamAssassin
cat > /etc/spamassassin/local.cf <<'EOF'
required_score 5.0
rewrite_header Subject [SPAM]
report_safe 0
EOF
mkdir -p /var/spool/postfix/spamass /var/run/opendkim
chown spamass-milter:spamass-milter /var/spool/postfix/spamass 2>/dev/null || chown debian-spamd:debian-spamd /var/spool/postfix/spamass 2>/dev/null || true
chmod 755 /var/spool/postfix/spamass
chown opendkim:opendkim /var/run/opendkim 2>/dev/null || true
cat > /etc/default/spamass-milter <<'EOF'
# Managed by the panel installer
ENABLED=1
SOCKET=/var/spool/postfix/spamass/spamass.sock
SOCKETMODE=0666
EXTRA_FLAGS="-r 15"
EOF

# OpenDKIM
install -d -m 755 /etc/opendkim/keys
touch /etc/opendkim/KeyTable /etc/opendkim/SigningTable /etc/opendkim/TrustedHosts
printf '127.0.0.1\nlocalhost\n%s\n' "$SERVER_IP" > /etc/opendkim/TrustedHosts
cat > /etc/opendkim.conf <<'EOF'
Syslog yes
UMask 002
UserID opendkim
Socket inet:12301@127.0.0.1
PidFile /var/run/opendkim/opendkim.pid
Mode sv
Canonicalization relaxed/simple
KeyTable /etc/opendkim/KeyTable
SigningTable refile:/etc/opendkim/SigningTable
ExternalIgnoreList /etc/opendkim/TrustedHosts
InternalHosts /etc/opendkim/TrustedHosts
OversignHeaders From
EOF
if [[ -f /etc/default/opendkim ]]; then
    sed -i 's|^SOCKET=.*|SOCKET="inet:12301@127.0.0.1"|' /etc/default/opendkim
    grep -q '^SOCKET=' /etc/default/opendkim || echo 'SOCKET="inet:12301@127.0.0.1"' >> /etc/default/opendkim
fi

# Postfix copies the host resolver file into its chroot; make sure the copy
# is root-owned so `postfix check` does not warn on every restart.
[ -f /var/spool/postfix/etc/resolv.conf ] && chown root:root /var/spool/postfix/etc/resolv.conf
postfix check || warn "postfix check reported a problem"
doveconf -n >/dev/null 2>&1 || warn "doveconf reported a problem"
SPAM_SERVICE=spamassassin
systemctl cat spamd.service >/dev/null 2>&1 && SPAM_SERVICE=spamd
for svc in postfix dovecot "$SPAM_SERVICE" spamass-milter opendkim; do
    systemctl enable --now "$svc" >/dev/null 2>&1 || true
    systemctl restart "$svc" >/dev/null 2>&1 && ok "$svc started" || warn "$svc did not start"
done
systemctl restart postfix dovecot >/dev/null 2>&1 || true
[ -f /var/spool/postfix/etc/resolv.conf ] && chown root:root /var/spool/postfix/etc/resolv.conf
ok "Mail stack configured"

# -----------------------------------------------------------------------------
# 10. FTP (vsftpd virtual users)
# -----------------------------------------------------------------------------
log "Configuring vsftpd"
mkdir -p /etc/vsftpd/user_conf
cat > /etc/vsftpd.conf <<'EOF'
listen=YES
listen_ipv6=NO
anonymous_enable=NO
local_enable=YES
write_enable=YES
local_umask=022
dirmessage_enable=YES
use_localtime=YES
xferlog_enable=YES
connect_from_port_20=YES
chroot_local_user=YES
allow_writeable_chroot=YES
secure_chroot_dir=/var/run/vsftpd/empty
pam_service_name=vsftpd
guest_enable=YES
guest_username=www-data
virtual_use_local_privs=YES
user_sub_token=$USER
local_root=/var/www
user_config_dir=/etc/vsftpd/user_conf
log_ftp_protocol=YES
xferlog_file=/var/log/vsftpd.log
vsftpd_log_file=/var/log/vsftpd.log
pasv_enable=YES
pasv_min_port=40000
pasv_max_port=40100
ssl_enable=YES
rsa_cert_file=/etc/ssl/certs/ssl-cert-snakeoil.pem
rsa_private_key_file=/etc/ssl/private/ssl-cert-snakeoil.key
force_local_logins_ssl=NO
force_local_data_ssl=NO
EOF
cat > /etc/pam.d/vsftpd <<'EOF'
# Managed by the panel installer: virtual users from pam_userdb
auth    required pam_userdb.so db=/etc/vsftpd/virtual_users
account required pam_userdb.so db=/etc/vsftpd/virtual_users
session required pam_loginuid.so
EOF
touch /etc/vsftpd/virtual_users.txt
[[ -f /etc/vsftpd/virtual_users.db ]] || db_load -T -t hash -f /etc/vsftpd/virtual_users.txt /etc/vsftpd/virtual_users.db
chmod 600 /etc/vsftpd/virtual_users.txt /etc/vsftpd/virtual_users.db
touch /var/log/vsftpd.log
chown root:adm /var/log/vsftpd.log
chmod 640 /var/log/vsftpd.log
systemctl enable --now vsftpd >/dev/null 2>&1 && ok "vsftpd started" || warn "vsftpd did not start"

# -----------------------------------------------------------------------------
# 11. Node.js + PM2, WP-CLI
# -----------------------------------------------------------------------------
if [[ "$INSTALL_NODE" == "1" ]]; then
    log "Installing Node.js + PM2"
    NODE_MAJOR="$(node -v 2>/dev/null | sed 's/v\([0-9]*\).*/\1/' || echo 0)"
    if [[ "${NODE_MAJOR:-0}" -lt 18 ]]; then
        curl -fsSL https://deb.nodesource.com/setup_20.x | bash - >/dev/null 2>&1 || warn "NodeSource setup failed; using distribution Node.js"
        apt-get install -y nodejs >/dev/null 2>&1 || warn "Node.js install failed"
    fi
    if command -v npm >/dev/null; then
        npm install -g pm2 >/dev/null 2>&1 || warn "PM2 install failed"
        install -d -m 775 -o www-data -g www-data /var/www/.pm2
        if command -v pm2 >/dev/null; then
            env PM2_HOME=/var/www/.pm2 pm2 startup systemd -u www-data --hp /var/www >/dev/null 2>&1 || true
            ok "PM2 installed for www-data"
        fi
    fi
fi

if ! command -v wp >/dev/null; then
    log "Installing WP-CLI"
    curl -fsSL -o /usr/local/bin/wp https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar \
        && chmod 755 /usr/local/bin/wp && ok "WP-CLI installed" || warn "WP-CLI download failed"
fi

# -----------------------------------------------------------------------------
# 12. Firewall + fail2ban
# -----------------------------------------------------------------------------
log "Configuring firewall and fail2ban"
if [[ "$ENABLE_FIREWALL" == "1" ]] && command -v ufw >/dev/null; then
    ufw allow 22/tcp >/dev/null
    ufw allow 80,443/tcp >/dev/null
    ufw allow 25,465,587/tcp >/dev/null
    ufw allow 110,995,143,993/tcp >/dev/null
    ufw allow 20,21/tcp >/dev/null
    ufw allow 40000:40100/tcp >/dev/null
    ufw allow 53/tcp >/dev/null
    ufw allow 53/udp >/dev/null
    ufw --force enable >/dev/null
    ok "UFW enabled (SSH, HTTP/S, mail, FTP, DNS)"
fi

cat > /etc/fail2ban/jail.d/cpanel.local <<'EOF'
[DEFAULT]
bantime  = 1h
findtime = 10m
maxretry = 5
backend  = auto

[sshd]
enabled = true

[postfix-sasl]
enabled = true

[dovecot]
enabled = true

[vsftpd]
enabled = true
EOF
systemctl enable --now fail2ban >/dev/null 2>&1 && systemctl restart fail2ban >/dev/null 2>&1 && ok "fail2ban active" || warn "fail2ban did not start"

# -----------------------------------------------------------------------------
# 13. Panel cron jobs
# -----------------------------------------------------------------------------
log "Installing panel cron jobs"
cat > /etc/cron.d/cpanel <<EOF
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
* * * * * www-data php ${APP_DIR}/runtime/cron.php >> /var/log/cpanel/cron.log 2>&1
* * * * * root php ${APP_DIR}/runtime/boxtrapper.php >> /var/log/cpanel/boxtrapper.log 2>&1
EOF
chmod 644 /etc/cron.d/cpanel
touch /var/log/cpanel/cron.log /var/log/cpanel/boxtrapper.log
chown www-data:www-data /var/log/cpanel/cron.log /var/log/cpanel/boxtrapper.log

# -----------------------------------------------------------------------------
# 14. Seed the production admin account
# -----------------------------------------------------------------------------
log "Creating the panel administrator"
SETUP_OUT="$(cd "$APP_DIR" && PANEL_DEMO=0 PANEL_ADMIN_USER="$PANEL_ADMIN_USER" PANEL_ADMIN_PASS="$PANEL_ADMIN_PASS" php runtime/setup.php)"
echo "$SETUP_OUT"
cat > /root/.cpanel/credentials.txt <<EOF
Panel URL:  http://${FQDN}/  (use https after certbot)
Username:   ${PANEL_ADMIN_USER}
Password:   ${PANEL_ADMIN_PASS}
Database:   ${DB_NAME}
DB user:    ${DB_USER}
DB password: ${DB_PASS}
MySQL admin: ${ADMIN_DB_USER} / ${ADMIN_DB_PASS}
Created:    $(date -Is)
EOF
chmod 600 /root/.cpanel/credentials.txt

# -----------------------------------------------------------------------------
# 15. Health check
# -----------------------------------------------------------------------------
log "Running health check"
systemctl restart "php${PHP_VER}-fpm" >/dev/null 2>&1 || true
HTTP_CODE="$(curl -s -o /dev/null -w '%{http_code}' --max-time 10 -H "Host: ${FQDN}" "http://127.0.0.1/login" || true)"
case "$HTTP_CODE" in
    200|302) ok "Panel responds (HTTP $HTTP_CODE)" ;;
    *) warn "Panel did not respond as expected (HTTP $HTTP_CODE). Check $WEB_SERVER and PHP-FPM logs." ;;
esac

cat <<EOF

=============================================================================
  Installation complete
=============================================================================
  Panel:      http://${FQDN}/
              http://${SERVER_IP}/  (before DNS points at this server)
  Username:   ${PANEL_ADMIN_USER}
  Password:   ${PANEL_ADMIN_PASS}
  Saved to:   /root/.cpanel/credentials.txt

  Services:   ${WEB_SERVER}, PHP ${PHP_VER}-FPM, MySQL, BIND9, Postfix,
              Dovecot, vsftpd, OpenDKIM, SpamAssassin, fail2ban, UFW

  Next steps:
   1. Point the A record for ${FQDN} at ${SERVER_IP}.
   2. Enable HTTPS:
        certbot --${WEB_SERVER} -d ${FQDN} --redirect -m ${ADMIN_EMAIL} --agree-tos
   3. Open the panel, add your domain under Domains, then use
      DNS Zone Editor and Automatic SSL.
   4. For mail, set an MX record to ${FQDN} and open ports 25/465/587/993
      at your VPS provider (many block 25 by default).
   5. DNS is authoritative on this server. At your registrar, set the
      nameservers to ns1.${FQDN} / ns2.${FQDN} (create those A records
      in the DNS Zone Editor) or delegate individual zones.
   6. Change the panel password under Account after the first login.

  Logs: /var/log/cpanel/  ·  nginx: /var/log/nginx/
=============================================================================
EOF
