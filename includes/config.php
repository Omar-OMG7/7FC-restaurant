<?php
/**
 * 7FC Restaurant Web Application
 * ---------------------------------------------------------------------------
 * includes/config.php - central configuration.
 *
 * Database strategy (CNC111 requirement: PHP + a simple related database):
 *   PRIMARY  : MySQL (XAMPP / phpMyAdmin). Import database/schema.sql, or let
 *              this app create the database and tables automatically on the
 *              first request when the MySQL server is reachable.
 *   FALLBACK : SQLite file with identical tables, used automatically when no
 *              MySQL server is reachable, so the project also runs anywhere
 *              with nothing but PHP installed (php -S localhost:8000).
 *
 * Every value can be overridden with an environment variable, e.g.
 *   DB_DRIVER=mysql DB_HOST=localhost DB_NAME=7fc_restaurant php -S localhost:8000
 *   DB_DRIVER=sqlite SQLITE_PATH=/tmp/7fc.sqlite php -S localhost:8000
 */

declare(strict_types=1);

/** Read an environment variable with a default value. */
function env_value(string $name, string $default): string
{
    $value = getenv($name);
    return ($value === false || $value === '') ? $default : $value;
}

$config = [
    // 'auto' = try MySQL first, fall back to SQLite. Or force 'mysql'/'sqlite'.
    'db_driver'   => env_value('DB_DRIVER', 'auto'),

    // MySQL settings - these match a default XAMPP installation.
    'db_host'     => env_value('DB_HOST', 'localhost'),
    'db_port'     => env_value('DB_PORT', '3306'),
    'db_name'     => env_value('DB_NAME', '7fc_restaurant'),
    'db_user'     => env_value('DB_USER', 'root'),
    'db_password' => env_value('DB_PASS', ''),

    // SQLite fallback file (created automatically, identical schema).
    'sqlite_path' => env_value('SQLITE_PATH', __DIR__ . '/../database/7fc.sqlite'),

    // Staff account seeded on first run (password is stored hashed).
    // Change these before the first run on a fresh database.
    'staff_username' => env_value('STAFF_USERNAME', 'admin'),
    'staff_password' => env_value('STAFF_PASSWORD', '7fc-admin-2026'),
];

return $config;
