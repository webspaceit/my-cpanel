#!/bin/bash
set -euo pipefail
STAMP=$(date +%Y%m%d_%H%M%S)
DUMP="/root/cpanel_db_backup_${STAMP}.sql"
ENVB="/root/cpanel_env_backup_${STAMP}.bak"

echo "[1/7] Dump old cpanel database to $DUMP"
mysqldump --single-transaction --routines --triggers --events cpanel > "$DUMP"
ls -l "$DUMP"

echo "[2/7] Create wsit_cpanel database"
mysql -e "CREATE DATABASE wsit_cpanel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

echo "[3/7] Import dump into wsit_cpanel"
mysql wsit_cpanel < "$DUMP"

echo "[4/7] Grant panel user access to wsit_cpanel"
mysql -e "GRANT ALL PRIVILEGES ON wsit_cpanel.* TO 'cpanel'@'localhost'; FLUSH PRIVILEGES;"

echo "[5/7] Compare table counts and row totals"
mysql -N -e "SELECT 'cpanel_tables', COUNT(*) FROM information_schema.tables WHERE table_schema='cpanel'; SELECT 'wsit_tables', COUNT(*) FROM information_schema.tables WHERE table_schema='wsit_cpanel';"
for t in $(mysql -N -e "SHOW TABLES FROM cpanel;"); do
  a=$(mysql -N -e "SELECT COUNT(*) FROM \`cpanel\`.\`$t\`;")
  b=$(mysql -N -e "SELECT COUNT(*) FROM \`wsit_cpanel\`.\`$t\`;")
  if [ "$a" != "$b" ]; then echo "MISMATCH $t old=$a new=$b"; exit 1; fi
  echo "ok $t rows=$a"
done

echo "[6/7] Update /var/www/cpanel/.env DB_NAME"
cp -p /var/www/cpanel/.env "$ENVB"
sed -i 's/^DB_NAME=cpanel$/DB_NAME=wsit_cpanel/' /var/www/cpanel/.env
grep -n '^DB_' /var/www/cpanel/.env | sed -E 's/(PASS)=.*/\1=<hidden>/'

echo "[7/7] Verify panel app can query new database"
cd /var/www/cpanel
sudo -u www-data php -r '
require "app/helpers.php";
require "app/env.php"; env_load("/var/www/cpanel");
require "app/model/Database.php";
$pdo = Database::getInstance()->getConnection();
echo "users=" . $pdo->query("SELECT COUNT(*) FROM panel_users")->fetchColumn();
echo " domains=" . $pdo->query("SELECT COUNT(*) FROM domains")->fetchColumn();
echo " db=" . $pdo->query("SELECT DATABASE()")->fetchColumn() . "\n";
'
echo "DONE dump=$DUMP env=$ENVB"
