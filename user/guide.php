<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin(); requireRole('user'); requireApproved();
$user = currentUser(); $db = getDB();
$guides = $db->query("SELECT g.*, u.name as uploader_name FROM guides g LEFT JOIN users u ON g.uploaded_by=u.id ORDER BY g.created_at DESC")->fetchAll();
$initials = getInitials($user['name']);
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Panduan — SIM-MAGANG ICON+</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/dashboard.css"></head>
<body>
<div class="app-layout">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header"><div class="sidebar-brand"><div class="sidebar-logo"><img src="../logo_pln-removebg-preview.png" alt="PLN Logo"></div><div><div class="sidebar-brand-name">SIM-MAGANG ICON+</div><div class="sidebar-brand-sub">User Panel</div></div></div></div>
    <div class="sidebar-user"><div class="avatar avatar-md" style="background:linear-gradient(135deg,#0C2D57,#D4A843);"><?= e($initials) ?></div><div class="sidebar-user-info"><div class="sidebar-user-name"><?= e($user['name']) ?></div><div class="sidebar-user-role">🎓 Peserta Magang</div></div></div>
    <nav class="sidebar-nav"><div class="sidebar-section"><div class="sidebar-section-label">Menu</div>
      <a href="dashboard.php" class="sidebar-item"><span class="sidebar-icon">🏠</span> Dashboard</a>
      <a href="spreadsheet.php" class="sidebar-item"><span class="sidebar-icon">📊</span> Data Infrastruktur</a>
      <a href="resume.php" class="sidebar-item"><span class="sidebar-icon">📋</span> Monitoring Resume</a>
      <a href="guide.php" class="sidebar-item active"><span class="sidebar-icon">📖</span> Panduan</a>
    </div></nav>
    <div class="sidebar-footer"><a href="../logout.php" class="sidebar-logout"><span>🚪</span> Keluar</a></div>
  </aside>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <main class="main-content">
    <header class="topbar"><div class="topbar-left"><button class="topbar-toggle" id="sidebar-toggle">☰</button><div><div class="topbar-title">Panduan</div><div class="topbar-breadcrumb">User / <span>Panduan</span></div></div></div></header>

    <div class="page-content">
      <div class="page-header">
        <h1 class="page-title">📖 Panduan Pengerjaan Tugas</h1>
        <p class="page-subtitle">Berikut adalah dokumen panduan cara pengerjaan tugas/kegiatan di tempat magang</p>
      </div>

      <?php if (empty($guides)): ?>
      <div class="card"><div class="empty-state"><div class="empty-state-icon">📖</div><h3>Belum ada file panduan</h3><p>Admin belum mengupload file panduan. Silakan hubungi admin Anda.</p></div></div>
      <?php else: ?>
      <div class="guide-list">
        <?php foreach ($guides as $g): ?>
        <div class="guide-item">
          <div class="guide-icon">
            <?php
            $ext = strtolower(pathinfo($g['file_name'], PATHINFO_EXTENSION));
            $icons = ['pdf'=>'📕','doc'=>'📘','docx'=>'📘','xls'=>'📗','xlsx'=>'📗','ppt'=>'📙','pptx'=>'📙','txt'=>'📄','zip'=>'📦'];
            echo $icons[$ext] ?? '📄';
            ?>
          </div>
          <div class="guide-info">
            <div class="guide-title"><?= e($g['judul']) ?></div>
            <?php if ($g['deskripsi']): ?><div class="guide-desc"><?= e($g['deskripsi']) ?></div><?php endif; ?>
            <div class="guide-meta">
              📁 <?= e($g['file_name']) ?> · 
              <?= number_format($g['file_size']/1024, 1) ?> KB · 
              Di-upload oleh <?= e($g['uploader_name']??'Admin') ?> · 
              <?= timeAgo($g['created_at']) ?>
            </div>
          </div>
          <a href="../<?= e($g['file_path']) ?>" download class="btn btn-primary btn-sm" style="text-decoration:none;flex-shrink:0;">
            📥 Download
          </a>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <!-- Info Box -->
      <div class="card" style="margin-top:24px;background:var(--gray-50);border:1px dashed var(--gray-300);">
        <div style="display:flex;align-items:flex-start;gap:16px;">
          <span style="font-size:32px;">💡</span>
          <div>
            <div style="font-weight:700;margin-bottom:4px;">Petunjuk</div>
            <ul style="font-size:13px;color:var(--gray-600);margin:0;padding-left:16px;line-height:2;">
              <li>Download file panduan yang tersedia di atas</li>
              <li>Baca dan pahami instruksi dalam dokumen sebelum mengerjakan tugas</li>
              <li>Jika ada pertanyaan, hubungi admin melalui contact yang tersedia</li>
              <li>Gunakan panduan sebagai referensi saat mengerjakan Data Infrastruktur</li>
            </ul>
          </div>
        </div>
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
