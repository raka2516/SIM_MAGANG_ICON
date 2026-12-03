<?php
// ============================================
// Auth Helper Functions
// SIM-MAGANG ICON+
// ============================================

require_once __DIR__ . '/../config/app.php';

/**
 * Cek apakah user sudah login
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Ambil data user yang sedang login
 */
function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    return $_SESSION['user'] ?? null;
}

/**
 * Cek role user
 */
function isAdmin(): bool {
    $user = currentUser();
    return $user && $user['role'] === 'admin';
}

function isUser(): bool {
    $user = currentUser();
    return $user && $user['role'] === 'user';
}

/**
 * Middleware: wajib login
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        $_SESSION['flash'] = ['type' => 'warning', 'message' => 'Silakan login terlebih dahulu.'];
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
}

/**
 * Middleware: wajib role tertentu
 */
function requireRole(string $role): void {
    requireLogin();
    $user = currentUser();
    if (!$user || $user['role'] !== $role) {
        $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Akses ditolak. Anda tidak memiliki izin.'];
        if ($user['role'] === 'admin') {
            header('Location: ' . APP_URL . '/admin/dashboard.php');
        } else {
            header('Location: ' . APP_URL . '/user/dashboard.php');
        }
        exit;
    }
}

/**
 * Middleware: user harus sudah approved
 */
function requireApproved(): void {
    $user = currentUser();
    if ($user && $user['role'] === 'user' && $user['status'] !== 'approved') {
        header('Location: ' . APP_URL . '/login.php?status=pending');
        exit;
    }
}

/**
 * Proses Login
 */
function attemptLogin(string $email, string $password): array {
    $db   = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE LOWER(email) = ? LIMIT 1');
    $stmt->execute([strtolower(trim($email))]);
    $user = $stmt->fetch();

    if (!$user) {
        return ['success' => false, 'message' => 'Email tidak ditemukan.'];
    }

    $passwordValid = password_verify($password, $user['password'])
        || hash_equals((string)$user['password'], $password);
    if (!$passwordValid) {
        return ['success' => false, 'message' => 'Password salah.'];
    }

    if ($user['role'] === 'user' && $user['status'] === 'pending') {
        return ['success' => false, 'message' => 'Akun Anda sedang menunggu persetujuan admin.', 'status' => 'pending'];
    }

    if ($user['role'] === 'user' && $user['status'] === 'rejected') {
        return ['success' => false, 'message' => 'Akun Anda ditolak. Hubungi administrator.', 'status' => 'rejected'];
    }

    // Simpan session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user']    = [
        'id'         => $user['id'],
        'name'       => $user['name'],
        'email'      => $user['email'],
        'role'       => $user['role'],
        'status'     => $user['status'],
        'university' => $user['university'],
        'major'      => $user['major'],
        'avatar'     => $user['avatar'],
    ];

    return ['success' => true, 'user' => $_SESSION['user']];
}

/**
 * Proses Register
 */
function attemptRegister(array $data): array {
    $db = getDB();

    // Validasi email unik
    $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$data['email']]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Email sudah terdaftar.'];
    }

    $stmt = $db->prepare('
        INSERT INTO users (name, email, password, role, status, university, major, phone)
        VALUES (?, ?, ?, "user", "pending", ?, ?, ?)
    ');
    $stmt->execute([
        trim($data['name']),
        strtolower(trim($data['email'])),
        $data['password'],
        trim($data['university'] ?? ''),
        trim($data['major']      ?? ''),
        trim($data['phone']      ?? ''),
    ]);

    $userId = $db->lastInsertId();

    // Notifikasi ke admin
    $admins = $db->query('SELECT id FROM users WHERE role = "admin"')->fetchAll();
    $notifStmt = $db->prepare('INSERT INTO notifications (user_id, message, type, link) VALUES (?, ?, "info", ?)');
    foreach ($admins as $admin) {
        $notifStmt->execute([
            $admin['id'],
            "Pendaftaran baru dari {$data['name']} ({$data['email']}) menunggu persetujuan.",
            APP_URL . '/admin/approval.php'
        ]);
    }

    return ['success' => true, 'user_id' => $userId, 'message' => 'Registrasi berhasil! Tunggu persetujuan admin.'];
}

/**
 * Logout
 */
function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Refresh session user (update data dari DB)
 */
function refreshUserSession(): void {
    if (!isLoggedIn()) return;
    $db   = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if ($user) {
        $_SESSION['user'] = [
            'id'         => $user['id'],
            'name'       => $user['name'],
            'email'      => $user['email'],
            'role'       => $user['role'],
            'status'     => $user['status'],
            'university' => $user['university'],
            'major'      => $user['major'],
            'avatar'     => $user['avatar'],
        ];
    }
}

/**
 * Pastikan tabel password_resets tersedia
 */
function ensurePasswordResetsTable(PDO $db): void {
    $db->exec("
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
}

/**
 * Dapatkan base URL aplikasi saat ini
 */
function getAppBaseUrl(): string {
    return rtrim(APP_URL, '/');
}

/**
 * Buat permintaan reset password untuk user dan kirim link ke inbox email user di database
 */
function requestPasswordReset(string $email): array {
    require_once __DIR__ . '/mailer.php';

    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Format email tidak valid.'];
    }

    $db = getDB();
    ensurePasswordResetsTable($db);

    $stmt = $db->prepare("SELECT id, name, email, role, status FROM users WHERE LOWER(email) = ? AND role = 'user' LIMIT 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        return ['success' => false, 'message' => 'Email tidak ditemukan atau tidak terdaftar sebagai user di database.'];
    }

    if ($user['status'] === 'rejected') {
        return ['success' => false, 'message' => 'Akun Anda ditolak oleh admin. Hubungi administrator.'];
    }

    $rawToken  = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $expiresAt = date('Y-m-d H:i:s', time() + 3600);

    // Hapus token aktif sebelumnya milik user ini
    $db->prepare('DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL')
       ->execute([(int)$user['id']]);

    $db->prepare('INSERT INTO password_resets (user_id, email, token_hash, expires_at) VALUES (?, ?, ?, ?)')
       ->execute([(int)$user['id'], $user['email'], $tokenHash, $expiresAt]);
    $resetId = (int)$db->lastInsertId();

    $resetUrl = getAppBaseUrl() . '/reset_password.php?token=' . urlencode($rawToken);
    $safeName = htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8');
    $safeUrl  = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');

    $htmlBody = "
        <div style=\"font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;padding:24px;background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0;\">
          <div style=\"background:#0C2D57;color:#ffffff;padding:20px 24px;border-radius:10px 10px 0 0;\">
            <h2 style=\"margin:0;font-size:18px;\">SIM-MAGANG ICON+</h2>
            <p style=\"margin:4px 0 0;font-size:13px;color:#cbd5e1;\">Permintaan Reset Password Akun Peserta Magang</p>
          </div>
          <div style=\"background:#ffffff;padding:24px;border-radius:0 0 10px 10px;\">
            <p style=\"margin-top:0;color:#1e293b;\">Halo <strong>{$safeName}</strong>,</p>
            <p style=\"color:#475569;line-height:1.6;\">
              Kami menerima permintaan untuk mereset password akun Anda di <strong>SIM-MAGANG ICON+</strong>.
              Klik tombol di bawah ini untuk membuat password baru:
            </p>
            <div style=\"text-align:center;margin:28px 0;\">
              <a href=\"{$safeUrl}\" style=\"display:inline-block;background:#0C2D57;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 24px;border-radius:8px;\">
                Reset Password Sekarang
              </a>
            </div>
            <p style=\"color:#64748b;font-size:13px;line-height:1.6;\">
              Link ini berlaku selama <strong>60 menit</strong>. Jika tombol di atas tidak berfungsi, salin dan buka tautan berikut di browser Anda:<br>
              <a href=\"{$safeUrl}\" style=\"color:#0C2D57;word-break:break-all;\">{$safeUrl}</a>
            </p>
            <p style=\"color:#94a3b8;font-size:12px;margin-bottom:0;\">
              Jika Anda tidak merasa meminta reset password, abaikan email ini. Password akun Anda tetap aman.
            </p>
          </div>
        </div>
    ";

    $mailResult = sendEmail(
        $user['email'],
        $user['name'],
        'Reset Password - SIM-MAGANG ICON+',
        $htmlBody
    );

    if (!$mailResult['success']) {
        $db->prepare('DELETE FROM password_resets WHERE id = ?')->execute([$resetId]);
        return ['success' => false, 'message' => $mailResult['message']];
    }

    return [
        'success' => true,
        'message' => 'Link reset password telah dikirim ke inbox email ' . $user['email'] . '. Silakan cek kotak masuk atau folder spam Anda.',
    ];
}

/**
 * Validasi token reset password
 */
function verifyResetToken(string $rawToken): ?array {
    if (!preg_match('/^[a-f0-9]{64}$/', $rawToken)) {
        return null;
    }

    $db = getDB();
    ensurePasswordResetsTable($db);

    $tokenHash = hash('sha256', $rawToken);
    $now       = date('Y-m-d H:i:s');

    $stmt = $db->prepare("
        SELECT pr.*, u.name AS user_name, u.email AS user_email
        FROM password_resets pr
        JOIN users u ON u.id = pr.user_id
        WHERE pr.token_hash = ?
          AND pr.used_at IS NULL
          AND pr.expires_at >= ?
          AND u.role = 'user'
        LIMIT 1
    ");
    $stmt->execute([$tokenHash, $now]);
    $row = $stmt->fetch();

    return $row ?: null;
}

/**
 * Proses simpan password baru berdasarkan token reset
 */
function completePasswordReset(string $rawToken, string $newPassword): array {
    if (strlen($newPassword) < 6) {
        return ['success' => false, 'message' => 'Password baru minimal 6 karakter.'];
    }

    $reset = verifyResetToken($rawToken);
    if (!$reset) {
        return ['success' => false, 'message' => 'Token reset password tidak valid atau sudah kedaluwarsa.'];
    }

    $db         = getDB();
    $hashedPass = password_hash($newPassword, PASSWORD_DEFAULT);
    $now        = date('Y-m-d H:i:s');

    $db->beginTransaction();
    try {
        $db->prepare('UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?')
           ->execute([$hashedPass, (int)$reset['user_id']]);

        $db->prepare('UPDATE password_resets SET used_at = ? WHERE id = ?')
           ->execute([$now, (int)$reset['id']]);

        $db->prepare('DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL')
           ->execute([(int)$reset['user_id']]);

        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        return ['success' => false, 'message' => 'Gagal menyimpan password baru. Silakan coba lagi.'];
    }

    return ['success' => true, 'message' => 'Password berhasil direset! Silakan login dengan password baru Anda.'];
}
