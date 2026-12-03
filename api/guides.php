<?php
// =============================================
// API: Guides (Upload/List/Delete)
// SIM-MAGANG ICON+
// =============================================
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

requireLogin();

$user   = currentUser();
$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? $_POST['action'] ?? $_GET['action'] ?? '';

// ---- GET: List panduan ----
if ($method === 'GET') {
    $stmt = $db->query('SELECT g.*, u.name as uploader_name FROM guides g LEFT JOIN users u ON g.uploaded_by = u.id ORDER BY g.created_at DESC');
    jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
}

// ---- POST: Upload panduan (admin only) ----
if ($method === 'POST' && $action === 'upload') {
    if ($user['role'] !== 'admin') {
        jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    $judul    = trim($_POST['judul'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if (empty($judul)) {
        jsonResponse(['success' => false, 'message' => 'Judul panduan wajib diisi.']);
    }

    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(['success' => false, 'message' => 'Gagal upload file.']);
    }

    $uploadDir = __DIR__ . '/../uploads/guides/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $originalName = $_FILES['file']['name'];
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip'];

    if (!in_array($ext, $allowedExts)) {
        jsonResponse(['success' => false, 'message' => 'Format file tidak didukung.']);
    }

    $fileName = 'guide_' . time() . '_' . uniqid() . '.' . $ext;
    $filePath = $uploadDir . $fileName;

    if (!move_uploaded_file($_FILES['file']['tmp_name'], $filePath)) {
        jsonResponse(['success' => false, 'message' => 'Gagal menyimpan file.']);
    }

    $fileSize = $_FILES['file']['size'];

    $stmt = $db->prepare('INSERT INTO guides (judul, deskripsi, file_name, file_path, file_size, uploaded_by) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([$judul, $deskripsi, $originalName, 'uploads/guides/' . $fileName, $fileSize, $user['id']]);

    jsonResponse(['success' => true, 'message' => 'Panduan berhasil diupload.', 'id' => $db->lastInsertId()]);
}

// ---- POST: Delete panduan (admin only) ----
if ($method === 'POST' && $action === 'delete') {
    if ($user['role'] !== 'admin') {
        jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
    }

    $id = (int)($input['id'] ?? $_POST['id'] ?? 0);
    if (!$id) {
        jsonResponse(['success' => false, 'message' => 'ID tidak valid.']);
    }

    $stmt = $db->prepare('SELECT * FROM guides WHERE id = ?');
    $stmt->execute([$id]);
    $guide = $stmt->fetch();

    if (!$guide) {
        jsonResponse(['success' => false, 'message' => 'Panduan tidak ditemukan.']);
    }

    // Hapus file fisik
    $fullPath = __DIR__ . '/../' . $guide['file_path'];
    if (file_exists($fullPath)) {
        unlink($fullPath);
    }

    $db->prepare('DELETE FROM guides WHERE id = ?')->execute([$id]);

    jsonResponse(['success' => true, 'message' => 'Panduan berhasil dihapus.']);
}

jsonResponse(['success' => false, 'message' => 'Method tidak diizinkan.'], 405);
