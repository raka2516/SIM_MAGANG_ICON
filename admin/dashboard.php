<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
requireRole('admin');

$admin = currentUser();
$db    = getDB();

// Stats
$totalUsers      = (int)$db->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$pendingUsers    = (int)$db->query("SELECT COUNT(*) FROM users WHERE role='user' AND status='pending'")->fetchColumn();
$approvedUsers   = (int)$db->query("SELECT COUNT(*) FROM users WHERE role='user' AND status='approved'")->fetchColumn();
$totalActivities = (int)$db->query("SELECT COUNT(*) FROM user_activity_progress")->fetchColumn();
$pendingActs     = (int)$db->query("SELECT COUNT(*) FROM user_activity_progress WHERE status='not_yet'")->fetchColumn();
$doneActs        = (int)$db->query("SELECT COUNT(*) FROM user_activity_progress WHERE status='done'")->fetchColumn();

// Chart data
$userActStmt = $db->query("
    SELECT u.name, COUNT(p.id) as total
    FROM users u
    LEFT JOIN user_activity_progress p ON p.user_id = u.id AND p.status='done'
    WHERE u.role = 'user' AND u.status = 'approved'
    GROUP BY u.id, u.name ORDER BY total DESC LIMIT 8
");
$userActs    = $userActStmt->fetchAll();
$chartNames  = array_column($userActs, 'name');
$chartCounts = array_map('intval', array_column($userActs, 'total'));

// Recent
$recentUsers = $db->query("SELECT * FROM users WHERE role='user' ORDER BY created_at DESC LIMIT 5")->fetchAll();
$recentActs = $db->query("
    SELECT p.status, p.tanggal_selesai, m.aktivitas, m.tanggal, u.name as user_name
    FROM user_activity_progress p
    JOIN activity_master m ON p.master_id = m.id
    JOIN users u ON p.user_id = u.id
    ORDER BY COALESCE(p.tanggal_selesai, p.created_at) DESC LIMIT 5
")->fetchAll();

$notifs      = getUnreadNotifications($admin['id']);
$unreadCount = count($notifs);
$initials    = getInitials($admin['name']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard — SIM-MAGANG ICON+</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>">
  <link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= filemtime(__DIR__ . '/../assets/css/dashboard.css') ?>">
</head>
<body>
<div class="app-layout">

  <!-- Sidebar -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
      <div class="sidebar-brand">
        <div class="sidebar-logo"><img src="../logo_pln-removebg-preview.png" alt="PLN Logo"></div>
        <div><div class="sidebar-brand-name">SIM-MAGANG ICON+</div><div class="sidebar-brand-sub">ADMIN</div></div>
      </div>
    </div>
    <div class="sidebar-user">
      <div class="avatar avatar-md" style="background:linear-gradient(135deg,#0C2D57,#1A4A8A);"><?= e($initials) ?></div>
      <div class="sidebar-user-info">
        <div class="sidebar-user-name"><?= e($admin['name']) ?> ⚡</div>
        <div class="sidebar-user-role">👨‍💼 Administrator</div>
      </div>
    </div>
    <nav class="sidebar-nav">
      <div class="sidebar-section">
        <div class="sidebar-section-label">Manajemen</div>
        <a href="dashboard.php" class="sidebar-item active"><span class="sidebar-icon">🏠</span> Dashboard</a>
        <a href="users.php" class="sidebar-item">
          <span class="sidebar-icon">👥</span> Kelola User
          <?php if ($pendingUsers > 0): ?><span class="sidebar-badge"><?= $pendingUsers ?></span><?php endif; ?>
        </a>
        <a href="approval.php" class="sidebar-item">
          <span class="sidebar-icon">✅</span> Approval User
          <?php if ($pendingUsers > 0): ?><span class="sidebar-badge"><?= $pendingUsers ?></span><?php endif; ?>
        </a>
        <a href="monitoring.php" class="sidebar-item"><span class="sidebar-icon">📊</span> Monitoring</a>
        <a href="guides.php" class="sidebar-item"><span class="sidebar-icon">📋</span> Panduan</a>
      </div>
    </nav>
    <div class="sidebar-footer">
      <a href="../logout.php" class="sidebar-logout"><span>🚪</span> Keluar</a>
    </div>
  </aside>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <main class="main-content">
    <header class="topbar">
      <div class="topbar-left">
        <button class="topbar-toggle" id="sidebar-toggle">☰</button>
        <div>
          <div class="topbar-title">Admin Dashboard</div>
          <div class="topbar-breadcrumb">SIM-MAGANG ICON+ / <span>Dashboard</span></div>
        </div>
      </div>
      <div class="topbar-right">
<?= renderNotificationWidget($notifs, '#FEF3C7') ?>
        <div class="dropdown">
          <div class="topbar-avatar" data-dropdown-trigger><?= e($initials) ?></div>
          <div class="dropdown-menu">
            <div style="padding:12px 16px;border-bottom:1px solid var(--gray-100);">
              <div style="font-weight:700;"><?= e($admin['name']) ?></div>
              <div style="font-size:12px;color:var(--gray-500);">Administrator</div>
            </div>
            <a href="../logout.php" class="dropdown-item danger">🚪 Keluar</a>
          </div>
        </div>
      </div>
    </header>

    <div class="page-content">
      <?= renderFlash() ?>

      <div class="page-header">
        <h1 class="page-title">Selamat Datang 👨‍💼</h1>
        <p class="page-subtitle"><?= date('l, d F Y') ?> · Panel monitoring seluruh aktivitas magang</p>
      </div>

      <?php if ($pendingUsers > 0): ?>
      <div class="sync-bar" style="background:#FEF3C7;border-color:#FDE68A;color:#92400E;margin-bottom:16px;">
        <span class="sync-icon">⚠</span>
        <span class="sync-text"><?= $pendingUsers ?> pendaftaran user baru menunggu persetujuan Anda.</span>
        <a href="approval.php" class="sync-action" style="color:#92400E;">Review Sekarang →</a>
      </div>
      <?php endif; ?>

      <!-- Stats -->
      <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:24px;">
        <div class="stat-card">
          <div class="stat-icon blue">👥</div>
          <div><div class="stat-value" data-animate><?= $approvedUsers ?></div><div class="stat-label">User Aktif</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon yellow">⏳</div>
          <div><div class="stat-value" data-animate><?= $pendingUsers ?></div><div class="stat-label">Menunggu Approval</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon green">📋</div>
          <div><div class="stat-value" data-animate><?= $totalActivities ?></div><div class="stat-label">Total Aktivitas</div></div>
        </div>
        <div class="stat-card">
          <div class="stat-icon purple">⏳</div>
          <div><div class="stat-value" data-animate><?= $pendingActs ?></div><div class="stat-label">Aktivitas Belum</div></div>
        </div>
      </div>

      <!-- Charts -->
      <div class="dashboard-grid" style="margin-bottom:20px;">
        <div class="chart-card">
          <div class="card-header">
            <span class="card-title">📊 Aktivitas per User</span>
            <a href="monitoring.php" style="font-size:13px;color:var(--primary);">Lihat Semua →</a>
          </div>
          <?php if (!empty($chartCounts)): ?>
          <div class="chart-wrapper" style="height:280px;"><canvas id="userActivityChart"></canvas></div>
          <?php else: ?>
          <div class="empty-state"><div class="empty-state-icon">📊</div><h3>Belum ada data</h3></div>
          <?php endif; ?>
        </div>
        <div class="chart-card">
          <div class="card-header"><span class="card-title">🎯 Distribusi Status</span></div>
          <?php if ($totalActivities > 0): ?>
          <div class="chart-wrapper" style="height:220px;"><canvas id="statusChart"></canvas></div>
          <?php else: ?>
          <div class="empty-state"><div class="empty-state-icon">🎯</div><h3>Belum ada aktivitas</h3></div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Tables -->
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <div class="card">
          <div class="card-header">
            <span class="card-title">👥 Registrasi Terbaru</span>
            <a href="users.php" class="btn btn-secondary btn-sm">Lihat Semua</a>
          </div>
          <?php if (empty($recentUsers)): ?>
          <div class="empty-state"><div class="empty-state-icon">👥</div><h3>Belum ada user</h3></div>
          <?php else: ?>
          <div style="display:flex;flex-direction:column;gap:12px;">
            <?php foreach ($recentUsers as $u): ?>
            <div style="display:flex;align-items:center;gap:12px;padding:10px;border-radius:var(--radius);background:var(--gray-50);">
              <div class="avatar avatar-sm" style="background:<?= ['#0C2D57','#1A4A8A','#10B981','#F59E0B','#EF4444'][crc32($u['name'])%5] ?>;">
                <?= strtoupper(substr($u['name'],0,1)) ?>
              </div>
              <div style="flex:1;min-width:0;">
                <div style="font-weight:600;font-size:13px;"><?= e($u['name']) ?></div>
                <div style="font-size:11px;color:var(--gray-500);"><?= e($u['university']??'—') ?></div>
              </div>
              <?= statusBadge($u['status']) ?>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

        <div class="card">
          <div class="card-header">
            <span class="card-title">📋 Aktivitas Terbaru</span>
            <a href="monitoring.php" class="btn btn-secondary btn-sm">Lihat Semua</a>
          </div>
          <?php if (empty($recentActs)): ?>
          <div class="empty-state"><div class="empty-state-icon">📋</div><h3>Belum ada aktivitas</h3></div>
          <?php else: ?>
          <div style="display:flex;flex-direction:column;gap:0;">
            <?php foreach ($recentActs as $act): ?>
            <div class="activity-item">
              <div class="activity-dot" style="background:<?= $act['status']==='done'?'var(--success)':'var(--warning)' ?>;"></div>
              <div class="activity-content">
                <div class="activity-title"><?= e($act['aktivitas']??'—') ?></div>
                <div class="activity-meta"><?= e($act['user_name']) ?> · <?= formatDate($act['tanggal']) ?></div>
              </div>
              <?= statusBadge($act['status']) ?>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="../assets/js/main.js?v=<?= filemtime(__DIR__ . '/../assets/js/main.js') ?>"></script>
<script src="../assets/js/charts.js?v=<?= filemtime(__DIR__ . '/../assets/js/charts.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const toggle  = document.getElementById('sidebar-toggle');
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebar-overlay');
  if (toggle) toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
  if (overlay) overlay.addEventListener('click', () => sidebar.classList.remove('open'));

  createUserActivityChart('userActivityChart', <?= json_encode($chartNames) ?>, <?= json_encode($chartCounts) ?>);
  createStatusBarChart('statusChart', <?= $doneActs ?>, <?= $pendingActs ?>, 0);
});
</script>
</body>
</html>
