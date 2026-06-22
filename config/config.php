<?php
/* ============================================================
 *  config/config.php
 *  Database connection + global bootstrap
 *  ----> EDIT THE DB CREDENTIALS BELOW <----
 * ============================================================ */

// ---- Database credentials --------------------------------
define('DB_HOST', 'localhost');
define('DB_NAME', 'tribute_db');
define('DB_USER', 'root');      // <-- your MySQL username
define('DB_PASS', 'root');          // <-- your MySQL password

// ---- Error display (set to false in production) ----------
define('DEBUG', true);
if (DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// ---- Timezone --------------------------------------------
date_default_timezone_set('Africa/Accra');

// ---- PDO connection --------------------------------------
try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    die('Database connection failed: ' . ($e->getMessage()));
}

// ---- Start session ---------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---- Load helpers ----------------------------------------
require_once __DIR__ . '/../includes/functions.php';
