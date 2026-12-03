<?php
// =============================================
// API: Export Data ke CSV
// SIM-MAGANG ICON+
// =============================================
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$user = currentUser();
$db   = getDB();

$targetUserParam = $_GET['user_id'] ?? '';
$targetStatusParam = $_GET['status'] ?? '';
$targetUserId = $user['id'];
$selectAll = false;

if ($user['role'] === 'admin') {
    if ($targetUserParam === 'all' || empty($targetUserParam)) {
        $selectAll = true;
    } else {
        $targetUserId = (int)$targetUserParam;
    }
}

$whereParts = [];
$params = [];

if ($selectAll) {
    $whereParts[] = "1=1";
} else {
    $whereParts[] = "p.user_id = ?";
    $params[] = $targetUserId;
}

if ($targetStatusParam === 'done' || $targetStatusParam === 'not_yet') {
    $whereParts[] = "p.status = ?";
    $params[] = $targetStatusParam;
}

$targetBatch = $_GET['batch'] ?? '';
if ($targetBatch) {
    $whereParts[] = "DATE_FORMAT(a.created_at, '%Y-%m-%d %H:%i:%s') = ?";
    $params[] = $targetBatch;
}

$where = implode(' AND ', $whereParts);

$stmt = $db->prepare("
    SELECT a.deskripsi, p.status, p.tanggal_selesai, p.pic, u.name as user_name
    FROM user_activity_progress p 
    JOIN activity_master a ON p.master_id = a.id
    JOIN users u ON p.user_id = u.id
    WHERE $where
");
$stmt->execute($params);
$rows = $stmt->fetchAll();

if (empty($rows)) {
    die("Tidak ada data untuk diekspor.");
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="export_sim_magang_' . date('Y-m-d') . '.csv"');
$output = fopen('php://output', 'w');
fputs($output, "\xEF\xBB\xBF");

// Ekstrak header dari JSON payload
$headers = [];
foreach ($rows as $r) {
    $j = json_decode($r['deskripsi'], true);
    if (is_array($j) && !empty($j)) {
        $headers = array_keys($j);
        break;
    }
}

if (empty($headers)) {
    die("Format data internal tidak valid.");
}

if ($selectAll) {
    array_unshift($headers, 'PENANGGUNG_JAWAB');
}

fputcsv($output, $headers);

foreach ($rows as $r) {
    $j = json_decode($r['deskripsi'], true);
    if (!is_array($j)) continue;

    $statusValue = $r['status'] === 'done' ? 'DONE' : 'NOT YET';
    
    // Update status-related columns
    $statusKeys = ['STATUS_SBU', 'STATUS SBU', 'STATUS', 'ACTIVATION_STAGE'];
    foreach ($statusKeys as $sk) {
        foreach ($j as $k => $v) {
            if (strtoupper($k) === $sk) $j[$k] = $statusValue;
            if (strtoupper($k) === 'TANGGAL_UPDATE') {
                $j[$k] = $r['tanggal_selesai'] ? date('Y-m-d H:i', strtotime($r['tanggal_selesai'])) : '';
            }
            if (strtoupper($k) === 'PIC_UPDATE') {
                $j[$k] = $r['pic'] ?: '';
            }
        }
    }

    $outRow = [];
    if ($selectAll) $outRow[] = $r['user_name'];
    
    foreach ($headers as $h) {
        if ($h === 'PENANGGUNG_JAWAB') continue;
        $outRow[] = $j[$h] ?? '';
    }
    
    fputcsv($output, $outRow);
}

fclose($output);
exit;
