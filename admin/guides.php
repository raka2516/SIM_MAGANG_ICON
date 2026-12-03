<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin(); requireRole('admin');
$admin = currentUser(); $db = getDB();
$guides = $db->query("SELECT g.*, u.name as uploader_name FROM guides g LEFT JOIN users u ON g.uploaded_by=u.id ORDER BY g.created_at DESC")->fetchAll();
$pendingUsers = (int)$db->query("SELECT COUNT(*) FROM users WHERE role='user' AND status='pending'")->fetchColumn();
$initials = getInitials($admin['name']);
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Panduan — SIM-MAGANG ICON+</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/dashboard.css"></head>
<body>
<div class="app-layout">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header"><div class="sidebar-brand"><div class="sidebar-logo"><img src="../logo_pln-removebg-preview.png" alt="PLN Logo"></div><div><div class="sidebar-brand-name">SIM-MAGANG ICON+</div><div class="sidebar-brand-sub">Admin</div></div></div></div>
    <div class="sidebar-user"><div class="avatar avatar-md" style="background:linear-gradient(135deg,#0C2D57,#1A4A8A);"><?= e($initials) ?></div><div class="sidebar-user-info"><div class="sidebar-user-name"><?= e($admin['name']) ?></div><div class="sidebar-user-role">👨‍💼 Administrator</div></div></div>
    <nav class="sidebar-nav"><div class="sidebar-section"><div class="sidebar-section-label">Manajemen</div>
      <a href="dashboard.php" class="sidebar-item"><span class="sidebar-icon">🏠</span> Dashboard</a>
      <a href="users.php" class="sidebar-item"><span class="sidebar-icon">👥</span> Kelola User</a>
      <a href="approval.php" class="sidebar-item"><span class="sidebar-icon">✅</span> Approval User <?php if ($pendingUsers>0): ?><span class="sidebar-badge"><?= $pendingUsers ?></span><?php endif; ?></a>
      <a href="monitoring.php" class="sidebar-item"><span class="sidebar-icon">📊</span> Monitoring</a>
      <a href="guides.php" class="sidebar-item active"><span class="sidebar-icon">📋</span> Panduan</a>
    </div></nav>
    <div class="sidebar-footer"><a href="../logout.php" class="sidebar-logout"><span>🚪</span> Keluar</a></div>
  </aside>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <main class="main-content">
    <header class="topbar"><div class="topbar-left"><button class="topbar-toggle" id="sidebar-toggle">☰</button><div><div class="topbar-title">Kelola Panduan</div><div class="topbar-breadcrumb">Admin / <span>Panduan</span></div></div></div>
    <div class="topbar-right"><button onclick="openModal('modal-upload-guide')" class="btn btn-primary btn-sm">📤 Upload Panduan</button></div></header>

    <div class="page-content">
      <?= renderFlash() ?>

      <div class="page-header">
        <h1 class="page-title">📋 File Panduan</h1>
        <p class="page-subtitle">Upload dan kelola file panduan pengerjaan tugas untuk peserta magang</p>
      </div>

      <?php if (empty($guides)): ?>
      <div class="card"><div class="empty-state"><div class="empty-state-icon">📋</div><h3>Belum ada file panduan</h3><p>Klik tombol "Upload Panduan" di atas untuk menambahkan file panduan pertama.</p></div></div>
      <?php else: ?>
      <div class="guide-list">
        <?php foreach ($guides as $g): ?>
        <div class="guide-item" id="guide-<?= $g['id'] ?>">
          <div class="guide-icon">📄</div>
          <div class="guide-info">
            <div class="guide-title"><?= e($g['judul']) ?></div>
            <?php if ($g['deskripsi']): ?><div class="guide-desc"><?= e($g['deskripsi']) ?></div><?php endif; ?>
            <div class="guide-meta">📁 <?= e($g['file_name']) ?> · <?= number_format($g['file_size']/1024, 1) ?> KB · Di-upload oleh <?= e($g['uploader_name']??'Admin') ?> · <?= timeAgo($g['created_at']) ?></div>
          </div>
          <div style="display:flex;gap:8px;">
            <a href="../<?= e($g['file_path']) ?>" download class="btn btn-secondary btn-sm">📥 Download</a>
            <button onclick="deleteGuide(<?= $g['id'] ?>, '<?= e(addslashes($g['judul'])) ?>')" class="btn btn-sm" style="background:var(--danger);color:#fff;">🗑️</button>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </main>
</div>

<!-- Modal: Upload Guide -->
<div class="modal-overlay" id="modal-upload-guide"><div class="modal"><div class="modal-header"><span class="modal-title">📤 Upload File Panduan</span><button class="modal-close" data-modal-close="modal-upload-guide">×</button></div>
<form id="form-upload-guide" onsubmit="handleUploadGuide(event)">
  <div class="form-group"><label class="form-label">Judul Panduan <span style="color:var(--danger);">*</span></label><input type="text" name="judul" class="form-control" placeholder="Contoh: Panduan Pengerjaan Data FO" required></div>
  <div class="form-group"><label class="form-label">Deskripsi (opsional)</label><textarea name="deskripsi" class="form-control" rows="3" placeholder="Deskripsi singkat tentang panduan ini..."></textarea></div>
  <div class="form-group"><label class="form-label">File <span style="color:var(--danger);">*</span></label><input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip" required><p class="form-text">Format: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, TXT, ZIP</p></div>
  <div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close="modal-upload-guide">Batal</button><button type="submit" class="btn btn-primary">Upload</button></div>
</form></div></div>

<script src="../assets/js/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('sidebar-toggle'), sidebar = document.getElementById('sidebar'), overlay = document.getElementById('sidebar-overlay');
  if (toggle) toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
  if (overlay) overlay.addEventListener('click', () => sidebar.classList.remove('open'));
});
async function handleUploadGuide(e) {
  e.preventDefault();
  const formData = new FormData(e.target); formData.append('action', 'upload');
  const res = await fetch('../api/guides.php', { method:'POST', body:formData });
  const data = await res.json();
  if (data.success) { showToast(data.message, 'success'); setTimeout(()=>location.reload(), 1500); }
  else { showToast(data.message, 'danger'); }
}
async function deleteGuide(id, title) {
  if (!confirm(`Hapus panduan "${title}"?`)) return;
  const res = await fetch('../api/guides.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({action:'delete',id}) });
  const data = await res.json();
  if (data.success) { showToast(data.message, 'success'); document.getElementById('guide-'+id).remove(); }
  else { showToast(data.message, 'danger'); }
}
</script>
</body></html>
