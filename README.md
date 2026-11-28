# Web Control Panel

A self-hosted cPanel-style control panel in plain PHP. It manages real Linux
services through a small root helper: nginx/Apache vhosts, PHP-FPM versions,
MySQL, BIND9 + DNSSEC, Postfix + Dovecot, vsftpd, certbot, UFW and fail2ban.

The feature list mirrors the cPanel Jupiter grid; see **[FEATURES.md](FEATURES.md)**
for every tile, its route and its implementation status.

## Install on an unmanaged Ubuntu VPS

On a fresh Ubuntu 22.04/24.04/26.04 server:

```bash
# from your workstation
rsync -av --exclude '.git' --exclude '.env' ./ root@YOUR_SERVER_IP:/root/cpanel/

# on the server
cd /root/cpanel
sudo bash deploy/ubuntu/install.sh panel.example.com
```

The installer prints a generated admin password and saves it to
`/root/.cpanel/credentials.txt`. Open `http://panel.example.com/` (or the
server IP), log in, and change the password.

Full instructions, ports, TLS, mail and troubleshooting:
**[deploy/ubuntu/README.md](deploy/ubuntu/README.md)**.

## Run locally (development)

Point `DB_*` at a MySQL database and serve the project through WAMP/XAMPP (the
included `.htaccess` rewrites routes to `index.php`).

On Windows the panel UI works, but hosting/mail/DNS/FTP actions report that the
Linux helper is not installed. The default development login is `admin` /
`admin123`; `PANEL_DEMO=0` disables demo domains and mailboxes.

## Notes

- Softaculous is commercial and is detected, not bundled. The built-in
  installer covers WordPress, Laravel, PHP and Node.js.
- Hosting sites run as `www-data` with per-domain roots and vhosts. The panel
  does not reproduce cPanel's per-account Unix isolation; use separate VPS or
  containers for mutually untrusted customers.
