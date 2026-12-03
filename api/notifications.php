<?php
// =============================================
// API: Notifications
// SIM-MAGANG ICON+
// =============================================
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Sesi login telah berakhir.'], 401);
}

$user   = currentUser();
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $_GET['action'] ?? $_POST['action'] ?? ($input['action'] ?? '');

if ($action === 'mark_read') {
    markNotificationsRead((int)$user['id']);
    jsonResponse(['success' => true, 'unread_count' => 0]);
}

if ($action === 'mark_one') {
    $notifId = (int)($_GET['id'] ?? $_POST['id'] ?? ($input['id'] ?? 0));
    if ($notifId <= 0) {
        jsonResponse(['success' => false, 'message' => 'ID notifikasi tidak valid.'], 400);
    }
    $remaining = markNotificationRead((int)$user['id'], $notifId);
    jsonResponse(['success' => true, 'unread_count' => $remaining]);
}

jsonResponse(['success' => false, 'message' => 'Action tidak valid.'], 400);
