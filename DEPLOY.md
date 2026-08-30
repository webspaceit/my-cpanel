# Deploying the cPanel-style panel on an unmanaged VPS

This guide walks through installing the panel on a blank Ubuntu/Debian VPS. The panel
manages the server it runs on by SSH-ing into localhost (itself) as `root`, so no extra
cPanel license or remote host setup is required.

## Requirements

- Ubuntu 22.04 / 24.04 (Debian 12 works too) with SSH access
- PHP `^8.3` with `openssl`, `gmp`, `mbstring`, `xml`, `curl`, `zip`, `bcmath`, `intl`, `mysql`, `sqlite3`
- Composer, Node.js (22 LTS), Nginx, MariaDB/MySQL

`php-gmp` and `php-openssl` are important — `phpseclib` requires them for the SSH connections.

---

## 1. Server prep

```bash
sudo apt update && sudo apt upgrade -y
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable
```

## 2. Install the stack

```bash
sudo apt install -y nginx mariadb-server composer

sudo add-apt-repository -y ppa:ondrej/php
sudo apt update
sudo apt install -y php8.3-fpm php8.3-cli php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip \
  php8.3-bcmath php8.3-intl php8.3-mysql php8.3-sqlite3 php8.3-redis php8.3-gmp php8.3-opcache

curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs

sudo systemctl enable --now nginx php8.3-fpm mariadb
```

## 3. Place the code

```bash
sudo mkdir -p /var/www && cd /var/www
sudo git clone <your-repo-url> my-cpanel   # or copy the project files up
cd my-cpanel
sudo chown -R $USER:www-data .
find . -type d -exec chmod 775 {} \;
chmod -R 664 storage bootstrap/cache
```

## 4. Configure `.env`

`APP_KEY` is generated below. Otherwise use the values from `.env.example` as a base.

```env
APP_NAME=My cPanel
APP_ENV=production
APP_DEBUG=false
APP_URL=https://panel.yourdomain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=my_cpanel
DB_USERNAME=my_cpanel
DB_PASSWORD=YOUR_DB_PASSWORD

# The panel connects to ITSELF via SSH on localhost
VPS_HOST=127.0.0.1
VPS_PORT=22
VPS_USERNAME=root
VPS_KEY_PATH=/var/www/my-cpanel/storage/keys/panel_ed25519

VPS_MAIN_DOMAIN=yourdomain.com
VPS_USER_HOME=/home/siteuser
VPS_MYSQL_ROOT_USER=root
VPS_MYSQL_ROOT_PASSWORD=YOUR_MYSQL_ROOT_PASS
```

Generate the app key:

```bash
php artisan key:generate
```

> `VPS_USER_HOME` should point at the account that owns your websites (e.g. `/home/siteuser`).
> That path is what the File Manager, Domains, and Backups views manage.

## 5. Database + VPS login key

```bash
sudo mysql -e "CREATE DATABASE my_cpanel; CREATE USER 'my_cpanel'@'localhost' IDENTIFIED BY 'YOUR_DB_PASSWORD'; GRANT ALL ON my_cpanel.* TO 'my_cpanel'@'localhost'; FLUSH PRIVILEGES;"

# root SSH key for the panel -> localhost
sudo mkdir -p /var/www/my-cpanel/storage/keys
sudo ssh-keygen -t ed25519 -f /var/www/my-cpanel/storage/keys/panel_ed25519 -N '' -C 'panel'
cat /var/www/my-cpanel/storage/keys/panel_ed25519.pub | sudo tee -a /root/.ssh/authorized_keys
sudo chown -R www-data:www-data /var/www/my-cpanel/storage/keys
sudo chmod 600 /var/www/my-cpanel/storage/keys/panel_ed25519
```

Make sure `/etc/ssh/sshd_config` has:

```
PermitRootLogin prohibit-password
PubkeyAuthentication yes
```

Then restart SSH:

```bash
sudo systemctl restart ssh
```

## 6. Install dependencies + build

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
sudo chown -R www-data:www-data /var/www/my-cpanel
```

## 7. Nginx site

`/etc/nginx/sites-available/my-cpanel`:

```nginx
server {
    listen 80;
    server_name panel.yourdomain.com;
    root /var/www/my-cpanel/public;

    index index.php;
    charset utf-8;
    client_max_body_size 100M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
```

Enable it:

```bash
sudo ln -s /etc/nginx/sites-available/my-cpanel /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

## 8. SSL

Point a `panel.yourdomain.com` A record at the VPS IP first, then:

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d panel.yourdomain.com
```

Open `https://panel.yourdomain.com`, register an account, and log in.

---

## Notes & gotchas

- The web process runs as `www-data`, but management commands run over SSH as `root`. Keep the private
  key at `storage/keys/panel_ed25519` owned by `www-data` with mode `600`, and do not commit it.
- `APP_DEBUG=false` in production so SSH errors are not leaked to visitors.
- Passwords in `.env` are read by the panel only; keep the file `chmod 600` and outside the web root
  is not required (Laravel blocks direct access via Nginx location rules).
- If you switch ports or SSH host keys, update `VPS_HOST`/`VPS_PORT` accordingly.

## Updating the panel

```bash
cd /var/www/my-cpanel
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
sudo chown -R www-data:www-data /var/www/my-cpanel
```