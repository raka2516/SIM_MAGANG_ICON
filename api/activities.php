<?php
// =============================================
// API: Activities CRUD + Bulk Upload
// SIM-MAGANG ICON+
// =============================================
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

requireLogin();
requireApproved();

$user   = currentUser();
$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];
$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? $_POST['action'] ?? $_GET['action'] ?? '';

// ---- GET: Ambil aktivitas ----
if ($method === 'GET' && empty($action)) {
    $page     = max(1, (int)($_GET['page']   ?? 1));
    $limit    = min(50, (int)($_GET['limit']  ?? 20));
    $status   = $_GET['status']  ?? '';
    $search   = $_GET['search']  ?? '';
    $userId   = (int)($_GET['user_id'] ?? $user['id']);
    $offset   = ($page - 1) * $limit;

    if ($user['role'] !== 'admin') $userId = $user['id'];

    $where  = ['1=1'];
    $params = [];

    if ($userId > 0) {
        $where[] = 'p.user_id = ?';
        $params[] = $userId;
    }
    if ($status && in_array($status, ['done','not_yet'])) {
        $where[] = 'p.status = ?';
        $params[] = $status;
    }
    if ($search) {
        $where[] = '(m.aktivitas LIKE ? OR m.deskripsi LIKE ?)';
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $whereStr = implode(' AND ', $where);

    $countStmt = $db->prepare("SELECT COUNT(*) FROM user_activity_progress p JOIN activity_master m ON p.master_id=m.id WHERE $whereStr");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $params[] = $limit;
    $params[] = $offset;
    $stmt = $db->prepare("
        SELECT p.id, p.status, p.tanggal_selesai, p.pic, p.keterangan,
               m.tanggal, m.aktivitas, m.deskripsi,
               u.name as user_name
        FROM user_activity_progress p
        JOIN activity_master m ON p.master_id = m.id
        LEFT JOIN users u ON p.user_id = u.id
        WHERE $whereStr
        ORDER BY m.id DESC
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

// ---- POST: Toggle Update Status (done / not_yet) ----
if ($method === 'POST' && $action === 'update_status') {
    $progressId = (int)($input['progress_id'] ?? $_POST['progress_id'] ?? 0);
    $newStatus  = in_array($input['status'] ?? $_POST['status'] ?? '', ['done', 'not_yet'])
                  ? ($input['status'] ?? $_POST['status']) : 'not_yet';

    if (!$progressId) jsonResponse(['success'=>false,'message'=>'ID tidak valid.']);

    // Cek kepemilikan jika bukan admin
    if ($user['role'] !== 'admin') {
        $check = $db->prepare('SELECT id FROM user_activity_progress WHERE id = ? AND user_id = ?');
        $check->execute([$progressId, $user['id']]);
        if (!$check->fetch()) {
            jsonResponse(['success'=>false,'message'=>'Tidak memiliki izin.'], 403);
        }
    }

    $pic        = $user['name'];
    $dateUpdate = ($newStatus === 'done') ? date('Y-m-d H:i:s') : null;

    $stmt = $db->prepare('UPDATE user_activity_progress SET status=?, pic=?, tanggal_selesai=?, updated_at=NOW() WHERE id=?');
    if ($stmt->execute([$newStatus, $pic, $dateUpdate, $progressId])) {
        jsonResponse([
            'success'  => true,
            'message'  => 'Status berhasil diupdate.',
            'pic'      => $pic,
            'tanggal'  => $dateUpdate,
            'status'   => $newStatus,
        ]);
    } else {
        jsonResponse(['success'=>false,'message'=>'Gagal menyimpan ke database.']);
    }
}

// ---- POST: Bulk Update Status ----
if ($method === 'POST' && $action === 'bulk_update_status') {
    $ids       = $input['ids'] ?? [];
    $newStatus = in_array($input['status'] ?? '', ['done','not_yet']) ? $input['status'] : 'done';

    if (empty($ids) || !is_array($ids)) {
        jsonResponse(['success'=>false,'message'=>'Tidak ada item yang dipilih.']);
    }

    $ids       = array_map('intval', $ids);
    $pic       = $user['name'];
    $dateUpdate = ($newStatus === 'done') ? date('Y-m-d H:i:s') : null;

    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    // Users can only bulk update their own progress items
    if ($user['role'] !== 'admin') {
        $params = array_merge([$newStatus, $pic, $dateUpdate], $ids, [$user['id']]);
        $stmt = $db->prepare("UPDATE user_activity_progress SET status=?, pic=?, tanggal_selesai=?, updated_at=NOW() WHERE id IN ($placeholders) AND user_id = ?");
    } else {
        $params = array_merge([$newStatus, $pic, $dateUpdate], $ids);
        $stmt = $db->prepare("UPDATE user_activity_progress SET status=?, pic=?, tanggal_selesai=?, updated_at=NOW() WHERE id IN ($placeholders)");
    }

    if ($stmt->execute($params)) {
        jsonResponse([
            'success' => true,
            'message' => 'Berhasil update ' . count($ids) . ' item.',
            'count'   => count($ids),
            'pic'     => $pic,
            'tanggal' => $dateUpdate,
            'status'  => $newStatus,
        ]);
    } else {
        jsonResponse(['success'=>false,'message'=>'Gagal update bulk.']);
    }
}

// ---- POST: Update Keterangan ----
if ($method === 'POST' && $action === 'update_keterangan') {
    $progressId  = (int)($input['progress_id'] ?? 0);
    $keterangan  = trim($input['keterangan'] ?? '');

    if (!$progressId) jsonResponse(['success'=>false,'message'=>'ID tidak valid.']);

    // Cek kepemilikan jika bukan admin
    if ($user['role'] !== 'admin') {
        $check = $db->prepare('SELECT id FROM user_activity_progress WHERE id = ? AND user_id = ?');
        $check->execute([$progressId, $user['id']]);
        if (!$check->fetch()) {
            jsonResponse(['success'=>false,'message'=>'Tidak memiliki izin.'], 403);
        }
    }

    $stmt = $db->prepare('UPDATE user_activity_progress SET keterangan=?, updated_at=NOW() WHERE id=?');
    if ($stmt->execute([$keterangan ?: null, $progressId])) {
        jsonResponse(['success'=>true,'message'=>'Keterangan berhasil disimpan.','keterangan'=>$keterangan]);
    } else {
        jsonResponse(['success'=>false,'message'=>'Gagal menyimpan keterangan.']);
    }
}

// ---- POST: Bulk Delete Activities (Admin Only) ----
if ($method === 'POST' && $action === 'bulk_delete_activities') {
    if ($user['role'] !== 'admin') {
        jsonResponse(['success'=>false,'message'=>'Unauthorized'], 403);
    }
    $ids = $input['ids'] ?? [];
    if (empty($ids) || !is_array($ids)) {
        jsonResponse(['success'=>false,'message'=>'Tidak ada item yang dipilih.']);
    }

    $ids = array_map('intval', $ids);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    // Find distinct master_id for these progress ids
    $stmtMaster = $db->prepare("SELECT DISTINCT master_id FROM user_activity_progress WHERE id IN ($placeholders)");
    $stmtMaster->execute($ids);
    $masterIds = $stmtMaster->fetchAll(PDO::FETCH_COLUMN);

    if (empty($masterIds)) {
        jsonResponse(['success'=>false,'message'=>'Data tidak ditemukan.']);
    }

    $placeholdersMaster = implode(',', array_fill(0, count($masterIds), '?'));
    // DELETE cascade is configured, so deleting master will delete progress rows too
    $stmtDelete = $db->prepare("DELETE FROM activity_master WHERE id IN ($placeholdersMaster)");
    
    if ($stmtDelete->execute($masterIds)) {
        jsonResponse([
            'success' => true,
            'message' => 'Berhasil menghapus ' . count($masterIds) . ' master aktivitas.'
        ]);
    } else {
        jsonResponse(['success'=>false,'message'=>'Gagal menghapus data.']);
    }
}

// ---- GET: Ambil daftar upload batch (Hapus File) ----
if ($method === 'GET' && $action === 'get_upload_batches') {
    if ($user['role'] !== 'admin') jsonResponse(['success'=>false,'message'=>'Unauthorized'], 403);
    
    $stmt = $db->query("
        SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') as batch_time, COUNT(*) as total 
        FROM activity_master 
        GROUP BY batch_time 
        ORDER BY batch_time DESC 
        LIMIT 20
    ");
    $batches = $stmt->fetchAll();
    jsonResponse(['success'=>true, 'data'=>$batches]);
}

// ---- POST: Delete Upload Batch ----
if ($method === 'POST' && $action === 'delete_upload_batch') {
    if ($user['role'] !== 'admin') jsonResponse(['success'=>false,'message'=>'Unauthorized'], 403);
    
    $batchTime = $input['batch_time'] ?? '';
    if (!$batchTime) jsonResponse(['success'=>false,'message'=>'Batch time tidak valid.']);
    
    $stmt = $db->prepare("DELETE FROM activity_master WHERE DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') = ?");
    if ($stmt->execute([$batchTime])) {
        $count = $stmt->rowCount();
        jsonResponse(['success'=>true, 'message'=>"Berhasil menghapus $count data dari upload tersebut."]);
    } else {
        jsonResponse(['success'=>false, 'message'=>'Gagal menghapus data.']);
    }
}

// ---- POST: Bulk Upload Master (Excel / CSV) ----
if ($method === 'POST' && $action === 'bulk_upload_master') {
    if ($user['role'] !== 'admin') {
        jsonResponse(['success'=>false,'message'=>'Unauthorized'], 403);
    }
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        jsonResponse(['success'=>false,'message'=>'Gagal mengupload file.']);
    }

    $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
    $headers  = [];
    $dataRows = [];

    if ($ext === 'csv') {
        $file = fopen($_FILES['file']['tmp_name'], 'r');
        if ($file) {
            $headers = fgetcsv($file);
            while (($row = fgetcsv($file)) !== false) {
                $assoc = [];
                foreach ($headers as $i => $h) {
                    $assoc[trim($h)] = $row[$i] ?? '';
                }
                $dataRows[] = $assoc;
            }
            fclose($file);
        }
    } elseif ($ext === 'xlsx') {
        require_once __DIR__ . '/../includes/xlsx_parser.php';
        list($headers, $dataRows) = parseXlsxWithHeaders($_FILES['file']['tmp_name']);
    } else {
        jsonResponse(['success'=>false,'message'=>'Format tidak didukung. Gunakan .csv atau .xlsx']);
    }

    if (empty($dataRows)) {
        jsonResponse(['success'=>false,'message'=>'File kosong atau header tidak terbaca.']);
    }

    // Ambil user yang dipilih
    $assignedUsers = $_POST['assigned_users'] ?? [];
    if (empty($assignedUsers)) {
        $userStmt      = $db->query("SELECT id FROM users WHERE role='user' AND status='approved'");
        $assignedUsers = array_column($userStmt->fetchAll(), 'id');
    }

    $count = 0;
    foreach ($dataRows as $row) {
        $cableName = $row['CABLE_NAME'] ?? $row['aktivitas'] ?? array_values($row)[0] ?? '';
        $rawDate   = $row['MONTHYEAR']  ?? $row['tanggal']   ?? '';

        if (!empty($cableName)) {
            $tanggal = null;
            if (preg_match('/^([A-Z]{3})(\d{2})$/i', $rawDate, $m)) {
                $monthStr = strtoupper($m[1]);
                $year     = "20" . $m[2];
                $months   = ['JAN'=>1,'FEB'=>2,'MAR'=>3,'APR'=>4,'MAY'=>5,'JUN'=>6,'JUL'=>7,'AUG'=>8,'SEP'=>9,'OCT'=>10,'NOV'=>11,'DEC'=>12];
                if (isset($months[$monthStr])) {
                    $tanggal = sprintf('%04d-%02d-01', $year, $months[$monthStr]);
                }
            }

            $jsonPayload = json_encode($row, JSON_UNESCAPED_UNICODE);

            $stmt = $db->prepare('INSERT INTO activity_master (aktivitas, deskripsi, tanggal, created_by) VALUES (?, ?, ?, ?)');
            $stmt->execute([$cableName, $jsonPayload, $tanggal, $user['id']]);
            $masterId = $db->lastInsertId();

            $insertSeed = $db->prepare('INSERT IGNORE INTO user_activity_progress (master_id, user_id, status) VALUES (?, ?, "not_yet")');
            foreach ($assignedUsers as $uid) {
                $insertSeed->execute([$masterId, (int)$uid]);
            }
            $count++;
        }
    }
    jsonResponse(['success'=>true,'message'=>"Berhasil mengimpor $count data aktivitas."]);
}

jsonResponse(['success'=>false,'message'=>'Method tidak diizinkan.'], 405);
