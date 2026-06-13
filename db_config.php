<?php
/**
 * db_config.php  –  ResumeVault Database Configuration
 * ═══════════════════════════════════════════════════════════════════════
 *
 * ┌─────────────────────────────────────────────────────────────────────┐
 * │  CONFIGURE YOUR DATABASE CREDENTIALS HERE                          │
 * │                                                                     │
 * │  XAMPP (localhost):                                                 │
 * │    DB_HOST = 'localhost'                                            │
 * │    DB_USER = 'root'                                                 │
 * │    DB_PASS = ''          (blank by default in XAMPP)               │
 * │    DB_NAME = 'resumevault'                                          │
 * │                                                                     │
 * │  GoDaddy (cPanel shared hosting):                                   │
 * │    DB_HOST = 'localhost'  (almost always localhost on GoDaddy)      │
 * │    DB_USER = 'your_cpanel_db_username'  (set in cPanel > MySQL)    │
 * │    DB_PASS = 'your_cpanel_db_password'                             │
 * │    DB_NAME = 'your_cpanel_db_name'                                 │
 * │                                                                     │
 * │  HOW TO CREATE THE DATABASE:                                        │
 * │    XAMPP  : Open http://localhost/phpmyadmin                        │
 * │             Click "New" → type "resumevault" → Create              │
 * │             Then open http://localhost/resumevault/setup_db.php     │
 * │                                                                     │
 * │    GoDaddy: cPanel → MySQL Databases → Create Database             │
 * │             Create Database User → Add User To Database            │
 * │             Then visit https://yourdomain.com/resumevault/setup_db.php│
 * └─────────────────────────────────────────────────────────────────────┘
 */

define('DB_HOST', 'localhost');       // ← Change for GoDaddy if needed
define('DB_USER', 'root');            // ← GoDaddy: your cPanel DB username
define('DB_PASS', '');                // ← GoDaddy: your cPanel DB password
define('DB_NAME', 'resumevault');     // ← GoDaddy: your cPanel DB name

/**
 * Returns a connected PDO instance (singleton).
 * Throws PDOException on failure — caught in each script.
 */
function getDB(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
    ]);
    return $pdo;
}
