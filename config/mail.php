<?php
// ============================================
// Konfigurasi Email / SMTP
// SIM-MAGANG ICON+ (Laragon & Railway Ready)
// ============================================
// Di Railway, Anda dapat mengatur variabel berikut di tab Variables:
//   MAIL_HOST, MAIL_PORT, MAIL_ENCRYPTION, MAIL_USERNAME,
//   MAIL_PASSWORD, MAIL_FROM_EMAIL, MAIL_FROM_NAME
//
// Di lokal (Laragon), buat file config/mail.local.php atau isi di bawah.

if (file_exists(__DIR__ . '/mail.local.php')) {
    require_once __DIR__ . '/mail.local.php';
}

$env = function (string $key, string $default = ''): string {
    if (function_exists('appEnv')) {
        return appEnv([$key], $default);
    }
    $val = getenv($key);
    return ($val !== false && $val !== '') ? (string)$val : $default;
};

if (!defined('MAIL_HOST'))       define('MAIL_HOST',       $env('MAIL_HOST', 'smtp.gmail.com'));
if (!defined('MAIL_PORT'))       define('MAIL_PORT',       (int)$env('MAIL_PORT', '587'));
if (!defined('MAIL_ENCRYPTION')) define('MAIL_ENCRYPTION', $env('MAIL_ENCRYPTION', 'tls'));
if (!defined('MAIL_USERNAME'))   define('MAIL_USERNAME',   $env('MAIL_USERNAME', ''));
if (!defined('MAIL_PASSWORD'))   define('MAIL_PASSWORD',   $env('MAIL_PASSWORD', ''));
if (!defined('MAIL_FROM_EMAIL')) define('MAIL_FROM_EMAIL', $env('MAIL_FROM_EMAIL', MAIL_USERNAME ?: 'noreply@iconplus.co.id'));
if (!defined('MAIL_FROM_NAME'))  define('MAIL_FROM_NAME',  $env('MAIL_FROM_NAME', defined('APP_NAME') ? APP_NAME : 'SIM-MAGANG ICON+'));
