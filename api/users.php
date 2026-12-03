<?php
// =============================================
// API: Users (Admin only)
// SIM-MAGANG ICON+
// =============================================
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

requireLogin();
requireRole('admin');

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $page   = max(1, (int)($_GET['page']   ?? 1));
    $limit  = min(100, (int)($_GET['limit'] ?? 20));
    $status = $_GET['status'] ?? '';
    $search = $_GET['search'] ?? '';
    $offset = ($page - 1) * $limit;

    $where  = ["role = 'user'"];
    $params = [];

    if ($status && in_array($status, ['pending','approved','rejected'])) {
        $where[] = 'status = ?';
        $params[] = $status;
    }
    if ($search) {
        $where[] = '(name LIKE ? OR email LIKE ? OR university LIKE ?)';
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $whereStr = implode(' AND ', $where);
    $countStmt = $db->prepare("SELECT COUNT(*) FROM users WHERE $whereStr");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $params[] = $limit;
    $params[] = $offset;
    $stmt = $db->prepare("
        SELECT u.id, u.name, u.email, u.role, u.status, u.university, u.major, u.phone, u.created_at,
               (SELECT COUNT(*) FROM user_activity_progress p WHERE p.user_id = u.id) as activity_count,
               (SELECT COUNT(*) FROM user_activity_progress p WHERE p.user_id = u.id AND p.status='done') as done_count
        FROM users u
        WHERE $whereStr
        ORDER BY u.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute($params);

    jsonResponse([
        'success'     => true,
        'data'        => $stmt->fetchAll(),
        'total'       => $total,
        'page'        => $page,
        'total_pages' => ceil($total / $limit),
    ]);
}

jsonResponse(['success'=>false,'message'=>'Method tidak diizinkan.'], 405);
