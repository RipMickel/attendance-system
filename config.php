<?php
// ============================================================
// config.php — Central configuration (LOCALHOST)
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'attendance_db');
define('DB_USER', 'root');
define('DB_PASS', '');              // default XAMPP/WAMP: empty | Laragon: empty | MAMP: root
define('DB_CHARSET', 'utf8mb4');

// Base URL of your site (no trailing slash)
define('BASE_URL', 'http://localhost/attendance-system');

// Path to qrcodes folder (writable)
define('QR_DIR', __DIR__ . '/qrcodes/');
define('QR_URL', BASE_URL . '/qrcodes/');

// Session name (prevents collision with PHP built-in)
define('APP_SESSION', 'att_sess');

// Timezone
date_default_timezone_set('Asia/Manila');

// Error display: ON for local development
define('DEBUG_MODE', true);
if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// ============================================================
// PDO connection (singleton)
// ============================================================
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }
    return $pdo;
}