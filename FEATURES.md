# Feature coverage

This panel implements the cPanel Jupiter feature groups shown in the reference
screenshot. Each item below is a real route backed by the panel's own database
and, on Linux, by `/usr/local/bin/cpanel-helper` (installed by
`deploy/ubuntu/install.sh`).

Legend:

- **Native** — implemented end-to-end on the VPS (files, services, config).
- **Integrated** — implemented, but needs the matching service/package installed.
- **External** — third-party software/licence that cannot be bundled.
- **Panel-level** — implemented inside the panel (inventory, records, UI).

## Domains

| Feature | Route | Status | What it does |
|---|---|---|---|
| Manage Domains | `/domains` | Native | Lists main, addon, subdomain and alias domains; provision/deprovision actions. |
| Add Domain | `/domains` | Native | Creates the domain, document root, nginx/Apache vhost, DNS zone and BIND include. |
| Add Addon Domain | `/domains#sec-addons` | Native | Adds an addon domain on its own document root. |
| Subdomains | `/domains#sec-subdomains` | Native | Creates `sub.example.com` with its own root under the parent site. |
| Aliases | `/domains#sec-aliases` | Native | Parked/alias domains served by the same vhost. |
| Redirects | `/domains#sec-redirects` | Native | 301/302 redirect records and vhost redirect rules. |
| DNS Zone Settings | `/dns` | Native | Zone editor, record CRUD, BIND zone files, zone sync. |
| Network Tools | `/domains` → Network Tools | Native | DNS/MX/SPF/PTR/WHOIS lookups and TCP port reachability checks. |
| Manage DNSSEC | `/dns/dnssec` | Integrated | Generates KSK/ZSK, signs the zone, shows the DS record for the registrar. Needs BIND9 + `dnssec-keygen`. |

## Database

| Feature | Route | Status | What it does |
|---|---|---|---|
| Database Wizard | `/databases` | Native | Guided create-database flow (same engine as Add Database). |
| Manage Databases | `/databases` | Native | Lists databases with server, user, password change, usage, sign in and options. |
| Add Database | `/databases` | Native | Creates a MySQL database and a matching user with a generated password. |
| Add Database User | `/databases/advanced#tab-users` | Native | Creates a MySQL user with a generated password. |
| Add User To Database | `/databases/advanced#tab-assign` | Native | Grants a user privileges on a database. |
| Current Databases | `/databases` | Native | Live inventory from MySQL. |
| Current Database Users | `/databases/users` | Native | Live MySQL user list and grants. |
| phpMyAdmin | `/phpmyadmin` | Integrated | The Ubuntu `phpmyadmin` package is installed and served by the panel vhost. |
| Remote MySQL Access | `/databases/advanced#remote` | Integrated | Adds `user@host` grants and UFW rules for remote hosts. |

## SSL

| Feature | Route | Status | What it does |
|---|---|---|---|
| Private Keys | `/ssl?tab=keys` | Native | Generates, stores (0600) and downloads RSA/EC private keys. |
| Cert Signing Request | `/ssl?tab=csr` | Native | Generates a CSR from a stored key; downloads the PEM. |
| Certificates | `/ssl?tab=certs` | Native | Lists stored certificates, issuer, expiry and validation state. |
| Install Certificate | `/ssl?tab=install` | Native | Imports a custom certificate + key, deploys it to the vhost. |
| Automatic SSL | `/ssl?tab=auto` | Integrated | Runs certbot for one domain or all domains, installs the certificate, reloads the web server. Needs a public DNS A record and port 80. |

## FTP

| Feature | Route | Status | What it does |
|---|---|---|---|
| Manage FTP | `/ftp` | Native | Lists vsftpd virtual accounts, home paths, quotas and state. |
| Add FTP Account | `/ftp#add` | Native | Creates a virtual user with a SHA-512 crypt hash, per-user chroot and vsftpd config. |
| FTP Connections | `/ftp#connections` | Native | Reads live sessions from `ftpwho`. |

## Applications

| Feature | Route | Status | What it does |
|---|---|---|---|
| WordPress Manager | `/apps/wordpress` | Integrated | Installs WordPress with WP-CLI, creates a dedicated database/user, updates core and installs Backuply. Requires WP-CLI. |
| Softaculous | `/apps/softaculous` | External | Detects an existing licensed installation. Softaculous is commercial and is not bundled. |
| List Applications | `/apps/list` | Native | Scans `/var/www/*/public_html` and reports the detected application type and size. |
| Add Applications | `/apps/list` | Native | Installs a blank PHP app or Laravel (Composer) on a domain. |
| Node.js | `/apps/node` | Integrated | Creates a PM2 app, starts it and writes a reverse-proxy vhost. Requires Node.js + PM2. |
| Backuply | `/apps/backuply` | Integrated | Installs/activates the official Backuply plugin on each WordPress site via WP-CLI. |

## Email

| Feature | Route | Status | What it does |
|---|---|---|---|
| Email Account | `/mail/accounts#sec-accounts` | Native | Creates Dovecot virtual mailboxes with SHA-512 crypt passwords and Maildir storage. |
| MX Entry | `/mail/accounts#sec-mx` | Native | Manages MX records and syncs the DNS zone. |
| Access Email | `/webmail` | Integrated | Roundcube-style webmail UI; IMAP/SMTP mode points at local Dovecot/Postfix. |
| SpamAssassin | `/mail/tools?tab=spam` | Integrated | Writes SpamAssassin rules, toggles spamd/spamass-milter and Postfix milter integration. |
| Email Forwarders | `/mail/accounts#sec-forwarders` | Native | Alias/forwarder CRUD and Postfix virtual alias maps. |
| Email Router | `/mail/tools?tab=router` | Native | Per-domain routing through the Postfix transport map. |
| Autoresponders | `/mail/accounts#sec-autoresponders` | Native | Writes Sieve vacation rules per mailbox. |
| Default Address | `/mail/accounts#sec-default` | Native | Catch-all action (discard/forward/fail) in the virtual alias map. |
| Track Email Delivery | `/mail/tools?tab=track` | Native | Searches the mail log by recipient/message id. |
| Email Filters | `/mail/accounts#sec-filters` | Native | Sieve filter rules per mailbox. |
| Email Queue | `/mail/tools?tab=queue` | Integrated | `mailq` view with flush/hold/release/delete. Needs Postfix. |
| Email Deliverability | `/mail/tools?tab=deliverability` | Native | Checks SPF, DKIM, DMARC, MX, rDNS and TLS readiness. |
| Address Importer | `/mail/tools?tab=importer` | Native | CSV import of mailboxes with generated passwords. |
| Email Relayers | `/mail/tools?tab=relayers` | Integrated | Postfix smarthost/SASL relay configuration. |
| Email Sent Summary | `/mail/accounts#sec-sent-summary` | Native | Aggregates sent mail from the mail log. |
| Encryption | `/mail/tools?tab=encryption` | Integrated | Postfix/Dovecot TLS certificate checks and deployment. |
| Boxtrapper | `/mail/tools?tab=boxtrapper` | Native | Challenge/response quarantine processor (`runtime/boxtrapper.php`, cron). |
| Email Split Delivery | `/mail/tools?tab=split` | Native | Routes selected domains to a remote MX via the transport map. |
| Mailing List | `/mail/accounts#sec-lists` | Native | Mailman-style list membership stored by the panel and expanded into aliases. |
| Email Disk Usage | `/mail/accounts#sec-disk` | Native | Maildir sizes per mailbox. |

## Configuration

| Feature | Route | Status | What it does |
|---|---|---|---|
| API Keys | `/config/api-keys` | Panel-level | Stores service API keys for the panel's integrations. |
| MCP Configuration | `/config/mcp` | Native | Read-only MCP JSON-RPC endpoint (`/mcp`) with hashed bearer tokens. |
| MultiPHP Manager | `/config/multiphp` | Native | Lists installed PHP-FPM versions and rewrites a domain's vhost to the chosen socket. |
| PHP INI Editor | `/config/php-editor` | Native | Writes `.user.ini` overrides for the panel/site. |
| PHP PEAR Packages | `/config/pear` | Integrated | Lists installed PEAR packages (`php-pear`). |
| PHP Extensions | `/config/extensions` | Native | Enables/disables `mods-available` extensions and reloads PHP-FPM. |

## Networking

| Feature | Route | Status | What it does |
|---|---|---|---|
| WireGuard VPN | `/network/wireguard` | Integrated | Shows the WireGuard tunnel status and peers; adds or removes PC peers, turns the tunnel on/off, and shows or downloads the client config. Manages `/etc/wireguard` through the helper. |

## Security

| Feature | Route | Status | What it does |
|---|---|---|---|
| Security Center | `/security` | Native | Audit score, failed logins, certificate state. |
| Firewall | `/security/firewall` | Integrated | UFW rule management through the helper. |
| Fail2ban | `/security/fail2ban` | Integrated | Jail status, banned IPs, unban; installer enables sshd/Postfix/Dovecot/vsftpd jails. |
| SSH Access | `/security/ssh` | Native | Reads/writes `sshd_config` port/password/root settings, validates and reloads. |
| IP Blocker | `/security/ip-blocker` | Native | UFW deny rules. |

## Server Utilities

| Feature | Route | Status | What it does |
|---|---|---|---|
| Import from Webuzo | `/server/imports?source=webuzo` | Native | Upload/extract/scan a Webuzo backup and import files, databases and mail. |
| Terminal | `/server/terminal` | Native | Whitelisted command runner through the helper with an audit log. Set `PANEL_TERMINAL=0` to disable. |
| File Manager | `/files` | Panel-level | Browse/edit/upload/download site files under the panel's home. |
| Login Logs | `/server/login-logs` | Native | Successful and failed SSH logins from the auth log. |
| Cron Jobs | `/cron` | Native | Per-user cron management, run-now and crontab export. |
| Import from cPanel | `/server/imports?source=cpanel` | Native | cPanel backup (`cpmove`) extraction and import. |
| Import from DirectAdmin | `/server/imports?source=directadmin` | Native | DirectAdmin backup import. |
| Import from ISPConfig | `/server/imports?source=ispconfig` | Native | ISPConfig backup import. |
| Error Log | `/logs` | Native | Log viewer for nginx/Apache/PHP/MySQL/mail/auth. |
| Download Log | `/server/download-log` | Native | Streams a selected server log as a download. |
| Bandwidth | `/server/bandwidth` | Native | Parses web access logs for per-domain and per-day bytes. |
| Disk Usage | `/server/disk` | Native | `df`, site sizes, maildir sizes and database sizes. |
| MIME Types | `/server/mime` | Native | Reads `/etc/mime.types`, appends new mappings. |
| Error Pages | `/server/error-pages` | Native | Edits per-domain 403/404/500 pages and enables vhost directives. |
| Visitors | `/server/visitors` | Native | Access-log visitor report (IPs, pages, user agents). |
| Git Version Control | `/server/git` | Native | Creates bare repositories under `/var/www/git`, shows branches, recent commits and working-tree status. |
| Git Deployment | `/git-deploy` | Native | Clones or updates a Git repository into a website folder under `/var/www`, runs as `www-data` through the helper, and keeps the last deploy log. |
| Statistics (live) | `/` | Native | Dashboard block with CPU, RAM and disk ring gauges and server details. It reads `/api/statistics` every 5 seconds, or when you press Refresh. |
| Web Disk | `/server/webdisk` | Native | WebDAV accounts and endpoint `/webdav/`. |
| Backups & Restore | `/backups` | Native | Creates archives, restores databases/mail, downloads backups. |

## Plans

| Feature | Route | Status | What it does |
|---|---|---|---|
| List Plans | `/plans` | Panel-level | Lists hosting plans (packages) with resource limits. |
| Add Plan | `/plans` | Panel-level | Creates a hosting plan with disk, bandwidth, domain and mailbox limits. |
| Feature Sets | `/plans` | Panel-level | Defines reusable feature lists for plans. |
| Add Feature Sets | `/plans` | Panel-level | Creates a feature set. |
| Disable Features | `/plans` | Panel-level | Disables a feature set. |

## Resellers

| Feature | Route | Status | What it does |
|---|---|---|---|
| List Resellers | `/resellers` | Panel-level | Lists reseller accounts. |
| Reseller Privileges | `/resellers/privileges` | Panel-level | Global reseller privileges and limits. |
| Reseller Privileges Plan | `/resellers/privilege-plan` | Panel-level | Lists reseller privilege plans. |
| Add Reseller Privileges | `/resellers/add-privileges` | Panel-level | Creates a reseller privilege plan. |
| Email All Resellers | `/resellers/email-all` | Panel-level | Sends an email to all resellers. |
| Reseller's Shared IP | `/resellers/shared-ip` | Panel-level | Assigns a shared IP to a reseller. |
| Reseller's IP Delegation | `/resellers/ip-delegation` | Panel-level | Delegates IPs to a reseller. |
| Change Ownership | `/resellers/ownership` | Panel-level | Bulk changes account ownership. |
| Show Reseller Accounts | `/resellers/show-accounts` | Panel-level | Lists accounts owned by each reseller and root. |
| Reseller Resource Usage | `/resellers/resource-usage` | Panel-level | Shows resource usage per reseller. |

## Requirements and honest limits

- **Linux only.** The hosting, mail, DNS, FTP and security features call the
  root helper. On Windows/WAMP the panel runs, but those actions report
  "not installed" instead of pretending to work.
- **Softaculous** is proprietary. The panel detects an existing installation
  and provides its own WordPress/Laravel/PHP/Node installer, but does not ship
  a Softaculous licence.
- **phpMyAdmin** is the distribution package, configured with cookie auth; the
  panel admin MySQL account can log in there.
- **Mail delivery** depends on your VPS provider allowing ports 25/465/587 and
  on correct PTR/SPF/DKIM/DMARC records. The panel configures the services and
  records but cannot control provider blocks.
- **DNSSEC** requires you to publish the generated DS record at the registrar;
  the panel cannot do that for you.
- **Automatic SSL** requires the domain's A record to point at the server and
  port 80 to be reachable. Certbot runs through the helper.
- **cPanel account isolation** (separate Unix users per hosting account) is not
  reproduced. Sites run as `www-data` with per-domain document roots and
  vhosts. For untrusted tenants, use separate servers or containers.
