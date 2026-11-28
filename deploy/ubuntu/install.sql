-- Web Control Panel - Ubuntu VPS database setup
-- Placeholders are substituted by deploy/ubuntu/install.sh.
-- Run as the MySQL root user (Unix socket / auth_socket):  sudo mysql < install.sql

CREATE DATABASE IF NOT EXISTS __DB_NAME__
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- App user: full rights on the panel's own database only.
CREATE USER IF NOT EXISTS '__APP_USER__'@'localhost' IDENTIFIED BY '__APP_PASS__';
GRANT ALL PRIVILEGES ON __DB_NAME__.* TO '__APP_USER__'@'localhost';

-- Admin user: used by the Database Manager section to create/drop databases,
-- users and grants across the server. Requires GRANT OPTION (root uses
-- auth_socket on Ubuntu and cannot be used from PHP).
CREATE USER IF NOT EXISTS '__ADMIN_USER__'@'localhost' IDENTIFIED BY '__ADMIN_PASS__';
GRANT ALL PRIVILEGES ON *.* TO '__ADMIN_USER__'@'localhost' WITH GRANT OPTION;

FLUSH PRIVILEGES;