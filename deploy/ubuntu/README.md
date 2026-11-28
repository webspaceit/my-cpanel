# Install on an Ubuntu VPS

This installs the panel and the services it manages on a fresh **Ubuntu 22.04 /
24.04 / 26.04** (or Debian 12) VPS: nginx or Apache, PHP-FPM, MySQL, BIND9, Postfix,
Dovecot, vsftpd, OpenDKIM, SpamAssassin, UFW, fail2ban, certbot, phpMyAdmin,
Node.js/PM2, WP-CLI and the privileged helper.

> The panel needs root on the box it manages. Run it on a dedicated VPS, not on
> a shared host. The installer changes system services and firewall rules.

## 1. Prerequisites

- A fresh Ubuntu 22.04/24.04/26.04 VPS with root or sudo.
- A hostname for the panel (e.g. `panel.example.com`) with an A record pointing
  at the VPS. You can install before DNS propagates and use the IP.
- Ports 22, 80, 443 open. For mail also 25, 465, 587, 993, 995, 110, 143, and
  for passive FTP 40000–40100. Many providers block 25; ask them to unblock it.
- About 2 GB RAM recommended (MySQL + mail + Node).

## 2. Upload and install

From your workstation:

```bash
rsync -av --exclude '.git' --exclude '.env' \
  ./ root@YOUR_SERVER_IP:/root/cpanel/
```

On the server:

```bash
cd /root/cpanel
sudo bash deploy/ubuntu/install.sh panel.example.com
```

Choose Apache instead of nginx:

```bash
sudo WEB_SERVER=apache bash deploy/ubuntu/install.sh panel.example.com
```

Useful variables (all optional):

| Variable | Default | Meaning |
|---|---|---|
| `WEB_SERVER` | `nginx` | `nginx` or `apache` |
| `APP_DIR` | `/var/www/cpanel` | Install directory |
| `DB_NAME` / `DB_USER` | `cpanel` / `cpanel` | Panel database and app user |
| `ADMIN_DB_USER` | `paneladmin` | MySQL admin used by the Database section |
| `ADMIN_EMAIL` | `admin@$FQDN` | Let's Encrypt contact |
| `PUBLIC_IP` | first `hostname -I` address | Public IPv4 written into new DNS zones; set it behind NAT |
| `ENABLE_FIREWALL` | `1` | Set `0` to leave UFW untouched |
| `INSTALL_NODE` | `1` | Set `0` to skip Node.js/PM2 |
| `SKIP_APT` | `0` | Set `1` if packages are already installed |

The installer prints a generated admin password and saves it to
`/root/.cpanel/credentials.txt` (mode 0600). It also backs up an existing
`.env` to `/root/.cpanel/`.

## 3. First login

Open `http://YOUR_SERVER_IP/` (or `http://panel.example.com/`) and log in with
the generated username/password from the installer output.

Then:

1. Change the password under **Account**.
2. Enable HTTPS:
   ```bash
   sudo certbot --nginx -d panel.example.com --redirect \
        -m you@example.com --agree-tos
   ```
   (replace `--nginx` with `--apache` if you chose Apache)
3. Add your first domain under **Domains**. This creates
   `/var/www/<domain>/public_html`, the vhost and the DNS zone.
4. In **DNS Zone Editor**, add the records you need. Point the domain's
   nameservers at this server, or delegate the zone.
5. Use **Automatic SSL** for the domain once its A record resolves here.

## 4. What gets installed and configured

| Area | Configuration |
|---|---|
| Web | Panel vhost with PHP-FPM; per-domain vhosts written by the helper. `/data`, `/app`, `/deploy`, `/runtime`, `/bin`, `.env` and dotfiles are denied. |
| PHP | Default `php-fpm` plus extensions (mysql, curl, mbstring, xml, zip, gd, intl, bcmath, soap, sqlite3). Extra versions can be installed with apt and selected in MultiPHP. |
| MySQL | Panel DB + app user; `paneladmin` with `GRANT OPTION` for database management; credentials in `/etc/cpanel/mysql-admin.cnf` (0600). |
| phpMyAdmin | Package at `/usr/share/phpmyadmin`, exposed at `/phpmyadmin` with cookie auth and a generated blowfish secret. |
| DNS | BIND9 authoritative, `include "/etc/bind/cpanel/*.conf"`, listening on all interfaces, recursion disabled, DNSSEC tools installed. |
| Mail | Postfix virtual mailboxes + Dovecot LMTP/IMAP/POP3/Sieve, submission on 587 and SMTPS on 465, OpenDKIM milter, SpamAssassin milter, Maildir under `/var/mail/vhosts`. On Dovecot 2.4 the installer writes `mail_driver = maildir`, `mail_path = %{home}/Maildir` and `mail_inbox_path =` so LMTP and IMAP use the same INBOX. |
| FTP | vsftpd virtual users from `pam_userdb`, per-user chroot configs, passive ports 40000–40100, explicit FTPS with the snakeoil cert until you install a real one. |
| Security | UFW rules, fail2ban jails for sshd/Postfix SASL/Dovecot/vsftpd. |
| Apps | Node.js 20 (NodeSource) + PM2 running as `www-data`, WP-CLI, Composer. |
| Cron | `runtime/cron.php` every minute as `www-data`; `runtime/boxtrapper.php` every minute as root. |

## 5. Verify

```bash
systemctl status nginx "php$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')-fpm" \
  mysql bind9 postfix dovecot vsftpd spamd spamass-milter opendkim fail2ban
named-checkconf
postfix check
curl -I http://127.0.0.1/login -H 'Host: panel.example.com'
```

From another machine:

```bash
dig @YOUR_SERVER_IP example.com A
dig +short MX example.com
openssl s_client -connect panel.example.com:993 -servername panel.example.com
```

Send a test message to a mailbox you created, then check **Track Email
Delivery** and **Email Queue** in the panel.

## 6. Security notes

- The helper is whitelisted in `/etc/sudoers.d/cpanel` for `www-data` only, with
  fixed subcommands. Do not add arbitrary shell commands to it.
- The browser terminal is enabled by default (`PANEL_TERMINAL=1`). Set it to
  `0` in `.env` if you do not want it.
- Panel code is owned by `root:www-data`; only `data/` and `runtime/` are
  writable by the web user.
- Keep MySQL on localhost. Do not expose 3306.
- Use HTTPS for the panel before adding real credentials or API keys.
- The panel is a single-tenant administration tool. Hosting sites all run as
  `www-data`; use separate VPS/containers for mutually untrusted customers.

## 7. Updating the panel

```bash
rsync -av --exclude '.env' --exclude 'data/' ./ root@YOUR_SERVER_IP:/root/cpanel/
ssh root@YOUR_SERVER_IP 'bash /root/cpanel/deploy/ubuntu/install.sh panel.example.com'
```

The installer is idempotent for packages, helper, services and vhosts. It
re-deploys the application files and preserves `data/` (the `--delete` rsync
excludes imports and feature JSON). A re-run backs up the old `.env` and
generates new database passwords, then alters the MySQL users to match, so the
panel keeps working. Backups and site files are untouched.

## 8. Troubleshooting

| Symptom | Check |
|---|---|
| 502 from the panel | `systemctl status php*-fpm`; socket path in the vhost (`ls /run/php/`). |
| 403/404 on a site | vhost exists in `/etc/nginx/sites-enabled` (or `a2ensite`), DNS points here, document root exists. |
| SSL issuance fails | A record must resolve to the VPS; port 80 reachable; `certbot certificates`. |
| Mail not delivered | provider port 25 block; `postfix check`; `/var/log/mail.log`; MX/SPF/DKIM/DMARC. |
| IMAP login fails | `/etc/dovecot/cpanel-users` has the mailbox; `doveconf -n`; restart Dovecot after changes. On Dovecot 2.4 check `doveadm user user@domain` returns the real `home` and `/var/mail/vhosts/<domain>/<user>/Maildir` exists. |
| FTP login fails | `/etc/vsftpd/virtual_users.db`, PAM file, `journalctl -u vsftpd`; per-user config in `/etc/vsftpd/user_conf`. |
| DNSSEC not validating | DS record at registrar must match **Manage DNSSEC**; `dig +dnssec`; `rndc reload`. |
| Helper errors | `sudo -u www-data sudo -n /usr/local/bin/cpanel-helper disk`; `visudo -c`. |
| Locked out of the panel | `php /var/www/cpanel/bin/panel-passwd --list`, then `php /var/www/cpanel/bin/panel-passwd admin` (see below). |

### Reset a panel login password

From a root shell on the server, no panel login needed:

```bash
cd /var/www/cpanel
php bin/panel-passwd --list                 # show panel users
php bin/panel-passwd admin                  # generate a new password and print it
php bin/panel-passwd admin 'NewPass123!'    # set a specific password (8+ characters)
```
