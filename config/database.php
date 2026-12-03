<?php
// ============================================
// Konfigurasi Koneksi Database
// SIM-MAGANG ICON+ (Laragon & Railway Ready)
// ============================================

$dbHost = appEnv(['MYSQLHOST', 'MYSQL_HOST', 'DB_HOST'], 'localhost');
$dbPort = appEnv(['MYSQLPORT', 'MYSQL_PORT', 'DB_PORT'], '3306');
$dbName = appEnv(['MYSQLDATABASE', 'MYSQL_DATABASE', 'DB_DATABASE', 'DB_NAME'], 'sim_magang_iconplus');
$dbUser = appEnv(['MYSQLUSER', 'MYSQL_USER', 'DB_USERNAME', 'DB_USER'], 'root');
$dbPass = appEnv(['MYSQLPASSWORD', 'MYSQL_PASSWORD', 'DB_PASSWORD', 'DB_PASS'], '');

// Jika Railway menyediakan connection URL (MYSQL_URL / DATABASE_URL / DB_URL)
$dbUrl = appEnv(['MYSQL_URL', 'DATABASE_URL', 'DB_URL', 'MYSQL_PUBLIC_URL']);
if ($dbUrl !== '') {
    $parts = parse_url($dbUrl);
    if ($parts !== false && isset($parts['host'])) {
        $dbHost = $parts['host'];
        $dbPort = (string)($parts['port'] ?? $dbPort);
        $dbUser = isset($parts['user']) ? urldecode($parts['user']) : $dbUser;
        $dbPass = isset($parts['pass']) ? urldecode($parts['pass']) : $dbPass;
        if (!empty($parts['path'])) {
            $dbName = ltrim($parts['path'], '/');
        }
    }
}

define('DB_HOST',    $dbHost);
define('DB_PORT',    $dbPort);
define('DB_NAME',    $dbName);
define('DB_USER',    $dbUser);
define('DB_PASS',    $dbPass);
define('DB_CHARSET', 'utf8mb4');

/**
 * Inisialisasi tabel database otomatis jika database Railway masih kosong
 */
function ensureDatabaseSchema(PDO $pdo): void {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $hasUsersTable = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
    if ($hasUsersTable) {
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `users` (
            `id`         INT AUTO_INCREMENT PRIMARY KEY,
            `name`       VARCHAR(100) NOT NULL,
            `email`      VARCHAR(100) NOT NULL UNIQUE,
            `password`   VARCHAR(255) NOT NULL,
            `role`       ENUM('admin','user') NOT NULL DEFAULT 'user',
            `status`     ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
            `university` VARCHAR(150) DEFAULT NULL,
            `major`      VARCHAR(100) DEFAULT NULL,
            `phone`      VARCHAR(20)  DEFAULT NULL,
            `bio`        TEXT         DEFAULT NULL,
            `avatar`     VARCHAR(255) DEFAULT NULL,
            `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `activity_master` (
            `id`         INT AUTO_INCREMENT PRIMARY KEY,
            `tanggal`    DATE DEFAULT NULL,
            `aktivitas`  VARCHAR(255) NOT NULL,
            `deskripsi`  LONGTEXT DEFAULT NULL COMMENT 'JSON payload dari Excel',
            `created_by` INT NOT NULL,
            `urutan`     INT DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `user_activity_progress` (
            `id`              INT AUTO_INCREMENT PRIMARY KEY,
            `master_id`       INT NOT NULL,
            `user_id`         INT NOT NULL,
            `status`          ENUM('not_yet','done') NOT NULL DEFAULT 'not_yet',
            `tanggal_selesai` DATETIME DEFAULT NULL,
            `pic`             VARCHAR(150) DEFAULT NULL,
            `keterangan`      TEXT DEFAULT NULL COMMENT 'Catatan kendala',
            `created_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY `uq_master_user` (`master_id`, `user_id`),
            FOREIGN KEY (`master_id`) REFERENCES `activity_master`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`user_id`)   REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `guides` (
            `id`          INT AUTO_INCREMENT PRIMARY KEY,
            `judul`       VARCHAR(255) NOT NULL,
            `deskripsi`   TEXT DEFAULT NULL,
            `file_name`   VARCHAR(255) NOT NULL,
            `file_path`   VARCHAR(500) NOT NULL,
            `file_size`   INT DEFAULT 0,
            `uploaded_by` INT NOT NULL,
            `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `notifications` (
            `id`         INT AUTO_INCREMENT PRIMARY KEY,
            `user_id`    INT NOT NULL,
            `message`    TEXT NOT NULL,
            `type`       ENUM('info','success','warning','danger') DEFAULT 'info',
            `link`       VARCHAR(255) DEFAULT NULL,
            `is_read`    TINYINT(1) DEFAULT 0,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `password_resets` (
            `id`         INT AUTO_INCREMENT PRIMARY KEY,
            `user_id`    INT NOT NULL,
            `email`      VARCHAR(100) NOT NULL,
            `token_hash` CHAR(64) NOT NULL,
            `expires_at` DATETIME NOT NULL,
            `used_at`    DATETIME DEFAULT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_token_hash` (`token_hash`),
            INDEX `idx_email` (`email`),
            FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $userCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($userCount === 0) {
        $pdo->exec("
            INSERT INTO `users` (`name`, `email`, `password`, `role`, `status`, `university`, `major`) VALUES
            ('Super Admin', 'admin@iconplus.co.id', 'Admin@123', 'admin', 'approved', 'PLN Icon Plus', 'Administrator')
        ");
        $pdo->exec("
            INSERT INTO `users` (`name`, `email`, `password`, `role`, `status`, `university`, `major`, `phone`) VALUES
            ('Budi Santoso', 'budi@example.com', 'User@123', 'user', 'approved', 'Universitas Negeri Makassar', 'Teknik Informatika', '085123456789'),
            ('Siti Rahayu',  'siti@example.com', 'User@123', 'user', 'pending',  'Universitas Hasanuddin',   'Manajemen Informatika', '085198765432')
        ");
    }
}

/**
 * Singleton PDO connection
 */
function getDB(bool $throwOnError = false): PDO {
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
            $pdo->exec("SET time_zone = '+07:00'");
            ensureDatabaseSchema($pdo);
        } catch (PDOException $e) {
            if ($throwOnError) {
                throw $e;
            }
            http_response_code(500);
            $isRailway = function_exists('appEnv')
                && appEnv(['RAILWAY_ENVIRONMENT', 'RAILWAY_PROJECT_ID', 'RAILWAY_PUBLIC_DOMAIN']) !== '';
            $message = $isRailway
                ? 'Koneksi database gagal. Di Railway, pastikan layanan MySQL aktif dan variabel MYSQL_URL (atau MYSQLHOST, MYSQLPORT, MYSQLDATABASE, MYSQLUSER, MYSQLPASSWORD) sudah ditambahkan di tab Variables.'
                : 'Koneksi database gagal. Pastikan MySQL berjalan dan database sudah dibuat.';
            $payload = [
                'success' => false,
                'message' => $message,
            ];
            if (defined('APP_ENV') && APP_ENV === 'development') {
                $payload['debug'] = $e->getMessage();
            }
            die(json_encode($payload));
        }
    }
    return $pdo;
}
