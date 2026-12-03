<?php
// ============================================
// Konfigurasi Koneksi Database
// SIM-MAGANG ICON+
// ============================================

define('DB_HOST',    getenv('MYSQLHOST') ?: 'localhost');
define('DB_PORT',    getenv('MYSQLPORT') ?: '3306');
define('DB_NAME',    getenv('MYSQLDATABASE') ?: 'sim_magang_iconplus');
define('DB_USER',    getenv('MYSQLUSER') ?: 'root');
define('DB_PASS',    getenv('MYSQLPASSWORD') ?: '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Singleton PDO connection
 */
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
            );
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode([
                'success' => false,
                'message' => 'Koneksi database gagal. Pastikan MySQL berjalan dan database sudah dibuat.',
                'debug'   => $e->getMessage()
            ]));
        }
    }
    return $pdo;
}
