<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin(); requireRole('user'); requireApproved();
$user = currentUser(); $db = getDB();
$stats = getUserStats($user['id']);
$weeklyData = getActivitiesPerWeek($user['id'], 8);
$weekLabels = array_map(fn($r) => formatDate($r['week_start'], 'd M Y'), $weeklyData);
$weekCounts = array_map('intval', array_column($weeklyData, 'total'));
$notifs = getUnreadNotifications($user['id']);
$unreadCount = count($notifs);
$recentActs = $db->prepare("SELECT p.status, p.tanggal_selesai, p.pic, m.aktivitas, m.tanggal FROM user_activity_progress p JOIN activity_master m ON p.master_id=m.id WHERE p.user_id=? ORDER BY COALESCE(p.tanggal_selesai, p.created_at) DESC LIMIT 8");
$recentActs->execute([$user['id']]); $recentActs = $recentActs->fetchAll();
$initials = getInitials($user['name']);
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Dashboard — SIM-MAGANG ICON+</title><link rel="stylesheet" href="../assets/css/style.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>"><link rel="stylesheet" href="../assets/css/dashboard.css?v=<?= filemtime(__DIR__ . '/../assets/css/dashboard.css') ?>"></head>
<body>
<div class="app-layout">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header"><div class="sidebar-brand"><div class="sidebar-logo"><img src="../logo_pln-removebg-preview.png" alt="PLN Logo"></div><div><div class="sidebar-brand-name">SIM-MAGANG ICON+</div><div class="sidebar-brand-sub">User Panel</div></div></div></div>
    <div class="sidebar-user"><div class="avatar avatar-md" style="background:linear-gradient(135deg,#0C2D57,#D4A843);"><?= e($initials) ?></div><div class="sidebar-user-info"><div class="sidebar-user-name"><?= e($user['name']) ?></div><div class="sidebar-user-role">🎓 Peserta Magang</div></div></div>
    <nav class="sidebar-nav"><div class="sidebar-section"><div class="sidebar-section-label">Menu</div>
      <a href="dashboard.php" class="sidebar-item active"><span class="sidebar-icon">🏠</span> Dashboard</a>
      <a href="spreadsheet.php" class="sidebar-item"><span class="sidebar-icon">📊</span> Data Infrastruktur</a>
      <a href="resume.php" class="sidebar-item"><span class="sidebar-icon">📋</span> Monitoring Resume</a>
      <a href="guide.php" class="sidebar-item"><span class="sidebar-icon">📖</span> Panduan</a>
    </div></nav>
    <div class="sidebar-footer"><a href="../logout.php" class="sidebar-logout"><span>🚪</span> Keluar</a></div>
  </aside>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <main class="main-content">
    <header class="topbar"><div class="topbar-left"><button class="topbar-toggle" id="sidebar-toggle">☰</button><div><div class="topbar-title">Dashboard</div><div class="topbar-breadcrumb">SIM-MAGANG ICON+ / <span>Dashboard</span></div></div></div>
    <div class="topbar-right">
<?= renderNotificationWidget($notifs, '#D1FAE5') ?>
      <div class="topbar-avatar"><?= e($initials) ?></div>
    </div></header>

    <div class="page-content">
      <?= renderFlash() ?>
      <div class="page-header">
        <h1 class="page-title">Halo, <?= e(explode(' ', $user['name'])[0]) ?>! 👋</h1>
        <p class="page-subtitle"><?= date('l, d F Y') ?> · Semangat menyelesaikan tugas hari ini!</p>
      </div>

      <!-- Stats -->
      <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:24px;">
        <div class="stat-card"><div class="stat-icon blue">📋</div><div><div class="stat-value" data-animate><?= $stats['total'] ?></div><div class="stat-label">Total Aktivitas</div></div></div>
        <div class="stat-card"><div class="stat-icon green">✅</div><div><div class="stat-value" data-animate><?= $stats['done'] ?></div><div class="stat-label">Selesai (Done)</div></div></div>
        <div class="stat-card"><div class="stat-icon yellow">⏳</div><div><div class="stat-value" data-animate><?= $stats['not_yet'] ?></div><div class="stat-label">Belum (Not Yet)</div></div></div>
        <div class="stat-card"><div class="stat-icon purple">🔥</div><div><div class="stat-value" data-animate><?= $stats['this_week'] ?></div><div class="stat-label">Minggu Ini</div></div></div>
      </div>

      <!-- Progress Bar -->
      <?php $pct = $stats['total'] > 0 ? round(($stats['done'] / $stats['total']) * 100) : 0; ?>
      <div class="card" style="margin-bottom:20px;">
        <div style="display:flex;justify-content:space-between;margin-bottom:8px;"><span style="font-weight:700;">Progres Keseluruhan</span><span style="font-weight:700;color:var(--primary);"><?= $pct ?>%</span></div>
        <div class="hero-progress-bar" style="height:10px;"><div class="hero-progress-fill" style="width:<?= $pct ?>%;"></div></div>
        <div style="font-size:12px;color:var(--gray-500);margin-top:6px;"><?= $stats['done'] ?> dari <?= $stats['total'] ?> aktivitas telah diselesaikan</div>
      </div>

      <!-- Charts -->
      <div class="dashboard-grid" style="margin-bottom:20px;">
        <div class="chart-card">
          <div class="card-header"><span class="card-title">📊 Aktivitas per Minggu</span></div>
          <?php if (!empty($weekCounts)): ?>
          <div class="chart-wrapper"><canvas id="weeklyChart"></canvas></div>
          <?php else: ?><div class="empty-state"><div class="empty-state-icon">📊</div><h3>Belum ada data</h3><p>Selesaikan aktivitas untuk melihat grafik.</p></div><?php endif; ?>
        </div>
        <div class="chart-card">
          <div class="card-header"><span class="card-title">🎯 Distribusi Status</span></div>
          <?php if ($stats['total'] > 0): ?>
          <div class="chart-wrapper"><canvas id="statusChart"></canvas></div>
          <?php else: ?><div class="empty-state"><div class="empty-state-icon">🎯</div><h3>Belum ada data</h3></div><?php endif; ?>
        </div>
      </div>

      <!-- Recent Activities -->
      <div class="card">
        <div class="card-header"><span class="card-title">📋 Aktivitas Terbaru</span><a href="spreadsheet.php" class="btn btn-secondary btn-sm">Lihat Semua →</a></div>
        <?php if (empty($recentActs)): ?><div class="empty-state"><div class="empty-state-icon">📋</div><h3>Belum ada aktivitas</h3></div>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;">
          <?php foreach ($recentActs as $act): ?>
          <div class="activity-item">
            <div class="activity-dot" style="background:<?= $act['status']==='done'?'var(--success)':'var(--warning)' ?>;"></div>
            <div class="activity-content">
              <div class="activity-title"><?= e($act['aktivitas']) ?></div>
              <div class="activity-meta"><?= formatDate($act['tanggal']) ?><?= $act['status']==='done'?' · Selesai '.formatDate($act['tanggal_selesai']):'' ?></div>
            </div>
            <?= statusBadge($act['status']) ?>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="../assets/js/main.js?v=<?= filemtime(__DIR__ . '/../assets/js/main.js') ?>"></script>
<script src="../assets/js/charts.js?v=<?= filemtime(__DIR__ . '/../assets/js/charts.js') ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('sidebar-toggle'), sidebar = document.getElementById('sidebar'), overlay = document.getElementById('sidebar-overlay');
  if (toggle) toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
  if (overlay) overlay.addEventListener('click', () => sidebar.classList.remove('open'));
  createActivityBarChart('weeklyChart', <?= json_encode($weekLabels) ?>, <?= json_encode($weekCounts) ?>);
  createStatusBarChart('statusChart', <?= $stats['done'] ?>, <?= $stats['not_yet'] ?>, 0);
});
</script>
</body></html>
