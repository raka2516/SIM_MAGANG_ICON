-- ================================================
-- Database: sim_magang_iconplus
-- SIM-MAGANG ICON+ — Sistem Monitoring Magang
-- ================================================

CREATE DATABASE IF NOT EXISTS `sim_magang_iconplus`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `sim_magang_iconplus`;

-- ------------------------------------------------
-- Tabel: users
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `name`        VARCHAR(100)  NOT NULL,
    `email`       VARCHAR(100)  NOT NULL UNIQUE,
    `password`    VARCHAR(255)  NOT NULL,
    `role`        ENUM('admin','user') NOT NULL DEFAULT 'user',
    `status`      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    `university`  VARCHAR(150)  DEFAULT NULL,
    `major`       VARCHAR(100)  DEFAULT NULL,
    `phone`       VARCHAR(20)   DEFAULT NULL,
    `bio`         TEXT          DEFAULT NULL,
    `avatar`      VARCHAR(255)  DEFAULT NULL,
    `created_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------
-- Tabel: activity_master
-- Aktivitas master yang dibuat admin via upload Excel
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `activity_master` (
    `id`           INT AUTO_INCREMENT PRIMARY KEY,
    `tanggal`      DATE DEFAULT NULL,
    `aktivitas`    VARCHAR(255) NOT NULL,
    `deskripsi`    LONGTEXT DEFAULT NULL COMMENT 'JSON payload dari Excel',
    `created_by`   INT NOT NULL,
    `urutan`       INT DEFAULT 0,
    `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------
-- Tabel: user_activity_progress
-- Progress per user per aktivitas
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_activity_progress` (
    `id`               INT AUTO_INCREMENT PRIMARY KEY,
    `master_id`        INT NOT NULL,
    `user_id`          INT NOT NULL,
    `status`           ENUM('not_yet','done') NOT NULL DEFAULT 'not_yet',
    `tanggal_selesai`  DATETIME DEFAULT NULL,
    `pic`              VARCHAR(150) DEFAULT NULL,
    `keterangan`       TEXT DEFAULT NULL COMMENT 'Catatan kendala',
    `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_master_user` (`master_id`, `user_id`),
    FOREIGN KEY (`master_id`) REFERENCES `activity_master`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`)   REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------
-- Tabel: guides
-- File panduan yang diupload admin
-- ------------------------------------------------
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------
-- Tabel: notifications
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
    `id`         INT AUTO_INCREMENT PRIMARY KEY,
    `user_id`    INT NOT NULL,
    `message`    TEXT NOT NULL,
    `type`       ENUM('info','success','warning','danger') DEFAULT 'info',
    `link`       VARCHAR(255) DEFAULT NULL,
    `is_read`    TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------
-- Tabel: password_resets
-- Token reset password user via email
-- ------------------------------------------------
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------
-- Seed: Admin default
-- Email: admin@iconplus.co.id | Password: Admin@123
-- ------------------------------------------------
INSERT INTO `users` (`name`, `email`, `password`, `role`, `status`, `university`, `major`) VALUES
('Super Admin', 'admin@iconplus.co.id', 'Admin@123', 'admin', 'approved', 'PLN Icon Plus', 'Administrator');

-- ------------------------------------------------
-- Seed: Contoh user magang (untuk testing)
-- Password: User@123
-- ------------------------------------------------
INSERT INTO `users` (`name`, `email`, `password`, `role`, `status`, `university`, `major`, `phone`) VALUES
('Budi Santoso', 'budi@example.com', 'User@123', 'user', 'approved', 'Universitas Negeri Makassar', 'Teknik Informatika', '085123456789'),
('Siti Rahayu',  'siti@example.com', 'User@123', 'user', 'pending',  'Universitas Hasanuddin',   'Manajemen Informatika', '085198765432');
