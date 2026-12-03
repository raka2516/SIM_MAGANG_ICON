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
    $db  = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        return ['success' => false, 'message' => 'Email tidak ditemukan.'];
    }

    if ($password !== $user['password']) {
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
