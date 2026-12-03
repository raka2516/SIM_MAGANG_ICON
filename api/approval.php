<?php
// =============================================
// API: User Approval (Admin only)
// SIM-MAGANG ICON+
// =============================================
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

requireLogin();
requireRole('admin');

$db    = getDB();
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$admin = currentUser();

$userId    = (int)($input['user_id'] ?? 0);
$newStatus = $input['status'] ?? '';
$reason    = $input['reason'] ?? '';

if (!$userId || !in_array($newStatus, ['approved', 'rejected', 'pending'])) {
    jsonResponse(['success' => false, 'message' => 'Parameter tidak valid.'], 400);
}

$stmt = $db->prepare('SELECT * FROM users WHERE id = ? AND role = "user"');
$stmt->execute([$userId]);
$targetUser = $stmt->fetch();

if (!$targetUser) {
    jsonResponse(['success' => false, 'message' => 'User tidak ditemukan.'], 404);
}

$db->prepare('UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?')
   ->execute([$newStatus, $userId]);

// Jika approved, seed semua activity_master yang ada ke user
if ($newStatus === 'approved') {
    $masters = $db->query('SELECT id FROM activity_master')->fetchAll();
    $seedStmt = $db->prepare('INSERT IGNORE INTO user_activity_progress (master_id, user_id, status) VALUES (?, ?, "not_yet")');
    foreach ($masters as $m) {
        $seedStmt->execute([$m['id'], $userId]);
    }
}

$messages = [
    'approved' => '🎉 Selamat! Akun Anda telah disetujui. Silakan login dan mulai gunakan SIM-MAGANG ICON+.',
    'rejected' => "❌ Maaf, pendaftaran akun Anda ditolak." . ($reason ? " Alasan: $reason" : ''),
    'pending'  => 'ℹ Akun Anda dikembalikan ke status pending.',
];
$notifTypes = ['approved' => 'success', 'rejected' => 'danger', 'pending' => 'info'];

$db->prepare('INSERT INTO notifications (user_id, message, type) VALUES (?, ?, ?)')
   ->execute([$userId, $messages[$newStatus], $notifTypes[$newStatus]]);

jsonResponse([
    'success' => true,
    'message' => "User {$targetUser['name']} berhasil di-{$newStatus}.",
    'user'    => ['id' => $userId, 'name' => $targetUser['name'], 'status' => $newStatus]
]);
