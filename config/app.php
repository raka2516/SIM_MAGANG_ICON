<?php
// ============================================
// Konfigurasi Aplikasi Global
// SIM-MAGANG ICON+
// ============================================

if (!function_exists('appEnv')) {
    /**
     * Ambil environment variable dari getenv(), $_ENV, atau $_SERVER.
     */
    function appEnv(array $keys, string $default = ''): string {
        foreach ($keys as $key) {
            $val = getenv($key);
            if ($val !== false && $val !== '') {
                return (string)$val;
            }
            if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
                return (string)$_ENV[$key];
            }
            if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
                return (string)$_SERVER[$key];
            }
        }
        return $default;
    }
}

// Deteksi HTTPS (termasuk di balik reverse proxy Railway)
$forwardedProto = strtolower(appEnv(['HTTP_X_FORWARDED_PROTO']));
$isHttps = ($forwardedProto === 'https')
    || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (int)($_SERVER['SERVER_PORT'] ?? 80) === 443;

$isRailway = appEnv(['RAILWAY_ENVIRONMENT', 'RAILWAY_PROJECT_ID', 'RAILWAY_PUBLIC_DOMAIN']) !== '';
$appEnvVal = appEnv(['APP_ENV'], $isRailway ? 'production' : 'development');

$appUrlEnv = appEnv(['APP_URL']);
if ($appUrlEnv !== '') {
    $detectedAppUrl = rtrim($appUrlEnv, '/');
} elseif (!empty($_SERVER['HTTP_HOST'])) {
    $scheme  = $isHttps ? 'https' : 'http';
    $appRoot = realpath(__DIR__ . '/..');
    $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $subPath = '';
    if ($appRoot && $docRoot) {
        $appNorm = str_replace('\\', '/', $appRoot);
        $docNorm = rtrim(str_replace('\\', '/', $docRoot), '/');
        if ($docNorm !== '' && stripos($appNorm, $docNorm) === 0) {
            $subPath = substr($appNorm, strlen($docNorm));
        }
    }
    $detectedAppUrl = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim($subPath, '/');
} elseif (($railwayDomain = appEnv(['RAILWAY_PUBLIC_DOMAIN'])) !== '') {
    $detectedAppUrl = 'https://' . $railwayDomain;
} else {
    $detectedAppUrl = 'http://localhost/SIM_MAGANG_ICON+';
}

define('APP_NAME',    'SIM-MAGANG ICON+');
define('APP_VERSION', '1.0.0');
define('APP_URL',     $detectedAppUrl);
define('APP_ENV',     $appEnvVal);

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Error reporting
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Auto-load config
require_once __DIR__ . '/database.php';
