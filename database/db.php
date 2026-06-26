<?php
// ════════════════════════════════════════
// SFMS - config/db.php
// Database connection + session start
// ════════════════════════════════════════

define('DB_HOST', 'localhost');
define('DB_USER', 'root');   // XAMPP default
define('DB_PASS', '');       // XAMPP default — empty
define('DB_NAME', 'sfms');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("<h3 style='color:red;font-family:sans-serif;padding:20px;'>
        ❌ Database connection failed!<br>
        <small>Please import database.sql in phpMyAdmin first.</small><br>
        <small>Error: " . mysqli_connect_error() . "</small>
    </h3>");
}

mysqli_set_charset($conn, "utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Role check helpers ────────────────────────
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: " . getBaseUrl() . "index.php");
        exit();
    }
}

function requireRole($role) {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        header("Location: " . getBaseUrl() . "index.php");
        exit();
    }
}

function getBaseUrl() {
    // Works for both localhost/sfms and any subfolder
    $base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    // Go up to sfms root
    while (!file_exists(str_replace('/', DIRECTORY_SEPARATOR, $_SERVER['DOCUMENT_ROOT'] . $base . '/database/db.php'))) {
        $base = dirname($base);
        if ($base === '/' || $base === '.') break;
    }
    return rtrim($base, '/') . '/';
}
?>