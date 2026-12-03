<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin(); requireRole('admin');
$admin = currentUser(); $db = getDB();
$filterStatus = $_GET['status'] ?? ''; $search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1)); $limit = 15; $offset = ($page - 1) * $limit;
$where = ["u.role = 'user'"]; $params = [];
if ($filterStatus && in_array($filterStatus, ['pending','approved','rejected'])) { $where[] = 'u.status = ?'; $params[] = $filterStatus; }
if ($search) { $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.university LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
$whereStr = implode(' AND ', $where);
$countStmt = $db->prepare("SELECT COUNT(*) FROM users u WHERE $whereStr"); $countStmt->execute($params);
$total = (int)$countStmt->fetchColumn(); $totalPages = ceil($total / $limit);
$params[] = $limit; $params[] = $offset;
$stmt = $db->prepare("SELECT u.*, (SELECT COUNT(*) FROM user_activity_progress p WHERE p.user_id = u.id) as activity_count, (SELECT COUNT(*) FROM user_activity_progress p WHERE p.user_id = u.id AND p.status='done') as done_count FROM users u WHERE $whereStr ORDER BY u.created_at DESC LIMIT ? OFFSET ?");
$stmt->execute($params); $users = $stmt->fetchAll();
$counts = [
    'all' => (int)$db->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn(),
    'approved' => (int)$db->query("SELECT COUNT(*) FROM users WHERE role='user' AND status='approved'")->fetchColumn(),
    'pending' => (int)$db->query("SELECT COUNT(*) FROM users WHERE role='user' AND status='pending'")->fetchColumn(),
    'rejected' => (int)$db->query("SELECT COUNT(*) FROM users WHERE role='user' AND status='rejected'")->fetchColumn(),
];
$initials = getInitials($admin['name']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola User — SIM-MAGANG ICON+</title>
  <link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<div class="app-layout">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header"><div class="sidebar-brand"><div class="sidebar-logo"><img src="../logo_pln-removebg-preview.png" alt="PLN Logo"></div><div><div class="sidebar-brand-name">SIM-MAGANG ICON+</div><div class="sidebar-brand-sub">Admin</div></div></div></div>
    <div class="sidebar-user"><div class="avatar avatar-md" style="background:linear-gradient(135deg,#0C2D57,#1A4A8A);"><?= e($initials) ?></div><div class="sidebar-user-info"><div class="sidebar-user-name"><?= e($admin['name']) ?></div><div class="sidebar-user-role">👨‍💼 Administrator</div></div></div>
    <nav class="sidebar-nav"><div class="sidebar-section"><div class="sidebar-section-label">Manajemen</div>
      <a href="dashboard.php" class="sidebar-item"><span class="sidebar-icon">🏠</span> Dashboard</a>
      <a href="users.php" class="sidebar-item active"><span class="sidebar-icon">👥</span> Kelola User <?php if ($counts['pending']>0): ?><span class="sidebar-badge"><?= $counts['pending'] ?></span><?php endif; ?></a>
      <a href="approval.php" class="sidebar-item"><span class="sidebar-icon">✅</span> Approval User <?php if ($counts['pending']>0): ?><span class="sidebar-badge"><?= $counts['pending'] ?></span><?php endif; ?></a>
      <a href="monitoring.php" class="sidebar-item"><span class="sidebar-icon">📊</span> Monitoring</a>
      <a href="guides.php" class="sidebar-item"><span class="sidebar-icon">📋</span> Panduan</a>
    </div></nav>
    <div class="sidebar-footer"><a href="../logout.php" class="sidebar-logout"><span>🚪</span> Keluar</a></div>
  </aside>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <main class="main-content">
    <header class="topbar"><div class="topbar-left"><button class="topbar-toggle" id="sidebar-toggle">☰</button><div><div class="topbar-title">Kelola User</div><div class="topbar-breadcrumb">Admin / <span>Users</span></div></div></div></header>

    <div class="page-content">
      <?= renderFlash() ?>
      <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:20px;">
        <div class="stat-card"><div class="stat-icon blue">👥</div><div><div class="stat-value"><?= $counts['all'] ?></div><div class="stat-label">Total User</div></div></div>
        <div class="stat-card"><div class="stat-icon green">✅</div><div><div class="stat-value"><?= $counts['approved'] ?></div><div class="stat-label">Aktif/Approved</div></div></div>
        <div class="stat-card"><div class="stat-icon yellow">⏳</div><div><div class="stat-value"><?= $counts['pending'] ?></div><div class="stat-label">Menunggu</div></div></div>
        <div class="stat-card"><div class="stat-icon purple">❌</div><div><div class="stat-value"><?= $counts['rejected'] ?></div><div class="stat-label">Ditolak</div></div></div>
      </div>

      <div class="card">
        <div class="table-toolbar">
          <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <div class="search-box"><span class="search-icon">🔍</span><input type="text" name="search" class="form-control" placeholder="Cari nama, email, universitas..." value="<?= e($search) ?>" style="min-width:240px;"></div>
            <select name="status" class="form-control" style="width:auto;" onchange="this.form.submit()">
              <option value="">Semua Status</option>
              <option value="approved" <?= $filterStatus==='approved'?'selected':'' ?>>Approved</option>
              <option value="pending" <?= $filterStatus==='pending'?'selected':'' ?>>Pending</option>
              <option value="rejected" <?= $filterStatus==='rejected'?'selected':'' ?>>Rejected</option>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            <?php if ($search||$filterStatus): ?><a href="users.php" class="btn btn-sm" style="background:var(--danger);color:#fff;">✕ Reset</a><?php endif; ?>
          </form>
          <div class="table-info">Menampilkan <?= count($users) ?> dari <?= $total ?> user</div>
        </div>

        <div class="quick-filters">
          <a href="users.php" class="quick-filter filter-all <?= !$filterStatus?'active':'' ?>">Semua (<?= $counts['all'] ?>)</a>
          <a href="?status=approved" class="quick-filter filter-approved <?= $filterStatus==='approved'?'active':'' ?>">✅ Approved (<?= $counts['approved'] ?>)</a>
          <a href="?status=pending" class="quick-filter filter-pending <?= $filterStatus==='pending'?'active':'' ?>">⏳ Pending (<?= $counts['pending'] ?>)</a>
          <a href="?status=rejected" class="quick-filter <?= $filterStatus==='rejected'?'active':'' ?>">❌ Rejected (<?= $counts['rejected'] ?>)</a>
        </div>

        <?php if (empty($users)): ?>
        <div class="empty-state"><div class="empty-state-icon">👥</div><h3>Tidak ada user ditemukan</h3></div>
        <?php else: ?>
        <div class="table-wrapper">
          <table class="table">
            <thead><tr><th>#</th><th>User</th><th>Universitas / Prodi</th><th>Status</th><th>Aktivitas</th><th>Progress</th><th>Daftar</th><th>Aksi</th></tr></thead>
            <tbody>
              <?php foreach ($users as $i => $u): ?>
              <tr id="user-row-<?= $u['id'] ?>">
                <td style="color:var(--gray-400);font-size:12px;"><?= $offset+$i+1 ?></td>
                <td><div style="display:flex;align-items:center;gap:10px;"><div class="avatar avatar-sm" style="background:<?= ['#0C2D57','#1A4A8A','#10B981','#F59E0B','#EF4444'][crc32($u['name'])%5] ?>;"><?= strtoupper(substr($u['name'],0,1)) ?></div><div><div style="font-weight:600;font-size:13px;"><?= e($u['name']) ?></div><div style="font-size:12px;color:var(--gray-400);"><?= e($u['email']) ?></div></div></div></td>
                <td style="font-size:13px;"><?= e($u['university']??'—') ?><br><span style="color:var(--gray-400);font-size:11px;"><?= e($u['major']??'') ?></span></td>
                <td data-status="<?= $u['status'] ?>"><?= statusBadge($u['status']) ?></td>
                <td><div style="font-weight:700;font-size:14px;"><?= $u['activity_count'] ?></div><div style="font-size:11px;color:var(--success);">✅ <?= $u['done_count'] ?> selesai</div></td>
                <td style="font-size:12px;color:var(--gray-400);"><?= $u['done_count'] > 0 ? $u['done_count'].' selesai' : '—' ?></td>
                <td style="font-size:12px;color:var(--gray-400);"><?= formatDate($u['created_at']) ?></td>
                <td><div style="display:flex;gap:6px;">
                  <?php if ($u['status'] !== 'approved'): ?><button onclick="approveUser(<?= $u['id'] ?>, 'approved', '<?= e(addslashes($u['name'])) ?>')" class="btn btn-sm" style="background:var(--success);color:#fff;" title="Setujui">✓</button><?php endif; ?>
                  <?php if ($u['status'] !== 'rejected'): ?><button onclick="approveUser(<?= $u['id'] ?>, 'rejected', '<?= e(addslashes($u['name'])) ?>')" class="btn btn-sm" style="background:var(--danger);color:#fff;" title="Tolak">✕</button><?php endif; ?>
                  <a href="monitoring.php?user_id=<?= $u['id'] ?>" class="btn btn-secondary btn-sm">📋</a>
                </div></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php if ($totalPages > 1): ?>
        <div style="display:flex;justify-content:center;margin-top:20px;"><div class="pagination">
          <?php if ($page>1): ?><a href="?page=<?=$page-1?>&status=<?=$filterStatus?>&search=<?=$search?>" class="page-item">‹</a><?php else: ?><span class="page-item disabled">‹</span><?php endif; ?>
          <?php for ($p=max(1,$page-2);$p<=min($totalPages,$page+2);$p++): ?><a href="?page=<?=$p?>&status=<?=$filterStatus?>&search=<?=$search?>" class="page-item <?=$p==$page?'active':''?>"><?=$p?></a><?php endfor; ?>
          <?php if ($page<$totalPages): ?><a href="?page=<?=$page+1?>&status=<?=$filterStatus?>&search=<?=$search?>" class="page-item">›</a><?php else: ?><span class="page-item disabled">›</span><?php endif; ?>
        </div></div>
        <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>
<script src="../assets/js/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('sidebar-toggle'), sidebar = document.getElementById('sidebar'), overlay = document.getElementById('sidebar-overlay');
  if (toggle) toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
  if (overlay) overlay.addEventListener('click', () => sidebar.classList.remove('open'));
});
async function approveUser(userId, status, name) {
  const action = status === 'approved' ? 'menyetujui' : 'menolak';
  if (!confirm(`Apakah Anda yakin ingin ${action} akun "${name}"?`)) return;
  const reason = status === 'rejected' ? (prompt('Alasan penolakan (opsional):') ?? '') : '';
  const res = await fetch('../api/approval.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({user_id:userId,status,reason}) });
  const data = await res.json();
  if (data.success) { showToast(data.message, 'success'); setTimeout(() => location.reload(), 1500); }
  else { showToast(data.message || 'Terjadi kesalahan.', 'danger'); }
}
</script>
</body></html>
