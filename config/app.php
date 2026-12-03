<?php
// ============================================
// Konfigurasi Aplikasi Global
// SIM-MAGANG ICON+
// ============================================

define('APP_NAME',    'SIM-MAGANG ICON+');
define('APP_VERSION', '1.0.0');
define('APP_URL',     'http://localhost/SIM_MAGANG_ICON+');
define('APP_ENV',     'development');

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Error reporting
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400,
        'path'     => '/',
        'secure'   => false,
        'httponly'  => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// Auto-load config
require_once __DIR__ . '/database.php';
