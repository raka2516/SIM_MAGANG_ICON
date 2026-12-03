<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin(); requireRole('user'); requireApproved();
$user = currentUser(); $db = getDB();
$stats = getUserStats($user['id']);

// Data done
$doneActs = $db->prepare("
    SELECT p.status, p.tanggal_selesai, p.pic, m.aktivitas, m.deskripsi, m.tanggal
    FROM user_activity_progress p
    JOIN activity_master m ON p.master_id = m.id
    WHERE p.user_id = ? AND p.status = 'done'
    ORDER BY p.tanggal_selesai DESC
");
$doneActs->execute([$user['id']]);
$doneActivities = $doneActs->fetchAll();

// Data not yet
$notYetActs = $db->prepare("
    SELECT p.status, m.aktivitas, m.tanggal
    FROM user_activity_progress p
    JOIN activity_master m ON p.master_id = m.id
    WHERE p.user_id = ? AND p.status = 'not_yet'
    ORDER BY m.id ASC
");
$notYetActs->execute([$user['id']]);
$notYetActivities = $notYetActs->fetchAll();

$initials = getInitials($user['name']);
$pct = $stats['total'] > 0 ? round(($stats['done'] / $stats['total']) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Monitoring Resume — SIM-MAGANG ICON+</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/dashboard.css"></head>
<body>
<div class="app-layout">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header"><div class="sidebar-brand"><div class="sidebar-logo"><img src="../logo_pln-removebg-preview.png" alt="PLN Logo"></div><div><div class="sidebar-brand-name">SIM-MAGANG ICON+</div><div class="sidebar-brand-sub">User Panel</div></div></div></div>
    <div class="sidebar-user"><div class="avatar avatar-md" style="background:linear-gradient(135deg,#0C2D57,#D4A843);"><?= e($initials) ?></div><div class="sidebar-user-info"><div class="sidebar-user-name"><?= e($user['name']) ?></div><div class="sidebar-user-role">🎓 Peserta Magang</div></div></div>
    <nav class="sidebar-nav"><div class="sidebar-section"><div class="sidebar-section-label">Menu</div>
      <a href="dashboard.php" class="sidebar-item"><span class="sidebar-icon">🏠</span> Dashboard</a>
      <a href="spreadsheet.php" class="sidebar-item"><span class="sidebar-icon">📊</span> Data Infrastruktur</a>
      <a href="resume.php" class="sidebar-item active"><span class="sidebar-icon">📋</span> Monitoring Resume</a>
      <a href="guide.php" class="sidebar-item"><span class="sidebar-icon">📖</span> Panduan</a>
    </div></nav>
    <div class="sidebar-footer"><a href="../logout.php" class="sidebar-logout"><span>🚪</span> Keluar</a></div>
  </aside>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <main class="main-content">
    <header class="topbar"><div class="topbar-left"><button class="topbar-toggle" id="sidebar-toggle">☰</button><div><div class="topbar-title">Monitoring Resume</div><div class="topbar-breadcrumb">User / <span>Resume</span></div></div></div></header>

    <div class="page-content">
      <?= renderFlash() ?>

      <div class="page-header">
        <h1 class="page-title">📋 Monitoring Resume</h1>
        <p class="page-subtitle">Ringkasan perkembangan aktivitas magang Anda</p>
      </div>

      <!-- Resume Summary Cards -->
      <div class="resume-grid" style="margin-bottom:24px;">
        <div class="resume-card" style="border-left:4px solid var(--primary);">
          <div class="resume-card-value"><?= $stats['total'] ?></div>
          <div class="resume-card-label">Total Aktivitas</div>
        </div>
        <div class="resume-card" style="border-left:4px solid var(--success);">
          <div class="resume-card-value" style="color:var(--success);"><?= $stats['done'] ?></div>
          <div class="resume-card-label">Sudah Selesai ✅</div>
        </div>
        <div class="resume-card" style="border-left:4px solid var(--warning);">
          <div class="resume-card-value" style="color:var(--warning);"><?= $stats['not_yet'] ?></div>
          <div class="resume-card-label">Belum Selesai ⏳</div>
        </div>
      </div>

      <!-- Progress -->
      <div class="card" style="margin-bottom:20px;">
        <div style="display:flex;justify-content:space-between;margin-bottom:8px;">
          <span style="font-weight:700;">Progres Keseluruhan</span>
          <span style="font-weight:700;color:var(--primary);"><?= $pct ?>%</span>
        </div>
        <div class="hero-progress-bar" style="height:10px;"><div class="hero-progress-fill" style="width:<?= $pct ?>%;"></div></div>
      </div>

      <!-- Done Activities -->
      <div class="card" style="margin-bottom:20px;">
        <div class="card-header"><span class="card-title">✅ Aktivitas Selesai (<?= count($doneActivities) ?>)</span></div>
        <?php if (empty($doneActivities)): ?>
        <div class="empty-state"><div class="empty-state-icon">✅</div><h3>Belum ada aktivitas selesai</h3><p>Selesaikan tugas di halaman Data Infrastruktur.</p></div>
        <?php else: ?>
        <div class="table-wrapper"><table class="table"><thead><tr><th>#</th><th>Aktivitas</th><th>Tanggal</th><th>PIC</th><th>Diselesaikan</th></tr></thead><tbody>
          <?php foreach ($doneActivities as $i => $act): ?>
          <tr><td style="font-size:12px;color:var(--gray-400);"><?= $i+1 ?></td>
          <td style="font-weight:600;"><?= e($act['aktivitas']) ?></td>
          <td style="font-size:13px;"><?= formatDate($act['tanggal']) ?></td>
          <td style="font-size:13px;"><?= e($act['pic']??'—') ?></td>
          <td style="font-size:12px;color:var(--gray-500);"><?= formatDate($act['tanggal_selesai'], 'd M Y H:i') ?></td></tr>
          <?php endforeach; ?>
        </tbody></table></div>
        <?php endif; ?>
      </div>

      <!-- Not Yet Activities -->
      <div class="card">
        <div class="card-header"><span class="card-title">⏳ Belum Selesai (<?= count($notYetActivities) ?>)</span></div>
        <?php if (empty($notYetActivities)): ?>
        <div class="empty-state"><div class="empty-state-icon">🎉</div><h3>Semua sudah selesai!</h3></div>
        <?php else: ?>
        <div class="table-wrapper"><table class="table"><thead><tr><th>#</th><th>Aktivitas</th><th>Tanggal</th><th>Status</th></tr></thead><tbody>
          <?php foreach ($notYetActivities as $i => $act): ?>
          <tr><td style="font-size:12px;color:var(--gray-400);"><?= $i+1 ?></td>
          <td style="font-weight:600;"><?= e($act['aktivitas']) ?></td>
          <td style="font-size:13px;"><?= formatDate($act['tanggal']) ?></td>
          <td><span class="badge badge-warning">Not Yet</span></td></tr>
          <?php endforeach; ?>
        </tbody></table></div>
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
</script>
</body></html>
