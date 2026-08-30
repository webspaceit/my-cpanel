<?php

return [
    'host' => env('VPS_HOST', ''),
    'port' => env('VPS_PORT', 22),
    'username' => env('VPS_USERNAME', 'root'),
    'password' => env('VPS_PASSWORD', ''),
    'key_path' => env('VPS_KEY_PATH', ''),
    'key_password' => env('VPS_KEY_PASSWORD', ''),

    'main_domain' => env('VPS_MAIN_DOMAIN', 'example.com'),
    'user_home' => env('VPS_USER_HOME', '/home/user'),
    'php_version' => env('VPS_PHP_VERSION', '8.3'),
    'mysql_root_user' => env('VPS_MYSQL_ROOT_USER', 'root'),
    'mysql_root_password' => env('VPS_MYSQL_ROOT_PASSWORD', ''),
];
