<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin(); requireRole('admin');
$admin = currentUser(); $db = getDB();
$pendingUsers = $db->query("SELECT * FROM users WHERE role='user' AND status='pending' ORDER BY created_at ASC")->fetchAll();
$recentProcessed = $db->query("SELECT * FROM users WHERE role='user' AND status != 'pending' ORDER BY updated_at DESC LIMIT 10")->fetchAll();
$counts = ['pending'=>count($pendingUsers), 'approved'=>(int)$db->query("SELECT COUNT(*) FROM users WHERE role='user' AND status='approved'")->fetchColumn(), 'rejected'=>(int)$db->query("SELECT COUNT(*) FROM users WHERE role='user' AND status='rejected'")->fetchColumn()];
$initials = getInitials($admin['name']);
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Approval User — SIM-MAGANG ICON+</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/dashboard.css"></head>
<body>
<div class="app-layout">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header"><div class="sidebar-brand"><div class="sidebar-logo"><img src="../logo_pln-removebg-preview.png" alt="PLN Logo"></div><div><div class="sidebar-brand-name">SIM-MAGANG ICON+</div><div class="sidebar-brand-sub">Admin</div></div></div></div>
    <div class="sidebar-user"><div class="avatar avatar-md" style="background:linear-gradient(135deg,#0C2D57,#1A4A8A);"><?= e($initials) ?></div><div class="sidebar-user-info"><div class="sidebar-user-name"><?= e($admin['name']) ?></div><div class="sidebar-user-role">👨‍💼 Administrator</div></div></div>
    <nav class="sidebar-nav"><div class="sidebar-section"><div class="sidebar-section-label">Manajemen</div>
      <a href="dashboard.php" class="sidebar-item"><span class="sidebar-icon">🏠</span> Dashboard</a>
      <a href="users.php" class="sidebar-item"><span class="sidebar-icon">👥</span> Kelola User</a>
      <a href="approval.php" class="sidebar-item active"><span class="sidebar-icon">✅</span> Approval User <?php if ($counts['pending']>0): ?><span class="sidebar-badge"><?= $counts['pending'] ?></span><?php endif; ?></a>
      <a href="monitoring.php" class="sidebar-item"><span class="sidebar-icon">📊</span> Monitoring</a>
      <a href="guides.php" class="sidebar-item"><span class="sidebar-icon">📋</span> Panduan</a>
    </div></nav>
    <div class="sidebar-footer"><a href="../logout.php" class="sidebar-logout"><span>🚪</span> Keluar</a></div>
  </aside>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <main class="main-content">
    <header class="topbar"><div class="topbar-left"><button class="topbar-toggle" id="sidebar-toggle">☰</button><div><div class="topbar-title">Approval User</div><div class="topbar-breadcrumb">Admin / <span>Approval</span></div></div></div>
    <div class="topbar-right"><?php if ($counts['pending'] > 0): ?><button onclick="approveAllPending()" class="btn btn-sm" style="background:var(--success);color:#fff;">✅ Approve Semua (<?= $counts['pending'] ?>)</button><?php endif; ?></div></header>

    <div class="page-content">
      <?= renderFlash() ?>
      <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px;">
        <div class="stat-card"><div class="stat-icon yellow">⏳</div><div><div class="stat-value"><?= $counts['pending'] ?></div><div class="stat-label">Menunggu Review</div></div></div>
        <div class="stat-card"><div class="stat-icon green">✅</div><div><div class="stat-value"><?= $counts['approved'] ?></div><div class="stat-label">Sudah Disetujui</div></div></div>
        <div class="stat-card"><div class="stat-icon purple">❌</div><div><div class="stat-value"><?= $counts['rejected'] ?></div><div class="stat-label">Ditolak</div></div></div>
      </div>

      <div class="card" style="margin-bottom:20px;">
        <div class="card-header"><span class="card-title">⏳ Menunggu Persetujuan</span><span class="badge badge-warning"><?= $counts['pending'] ?> user</span></div>
        <?php if (empty($pendingUsers)): ?>
        <div class="empty-state"><div class="empty-state-icon">🎉</div><h3>Semua sudah diproses!</h3><p>Tidak ada pendaftaran yang perlu disetujui saat ini.</p></div>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:0;">
          <?php foreach ($pendingUsers as $u): ?>
          <div id="approval-card-<?= $u['id'] ?>" style="display:flex;align-items:center;gap:16px;padding:16px;border-bottom:1px solid var(--gray-100);transition:all .3s;">
            <div class="avatar avatar-lg" style="background:<?= ['#0C2D57','#1A4A8A','#10B981','#F59E0B','#EF4444'][crc32($u['name'])%5] ?>;"><?= strtoupper(substr($u['name'],0,1)) ?></div>
            <div style="flex:1;min-width:0;">
              <div style="font-weight:700;font-size:15px;margin-bottom:2px;"><?= e($u['name']) ?></div>
              <div style="font-size:13px;color:var(--gray-500);margin-bottom:4px;">✉ <?= e($u['email']) ?> <?= $u['phone']?'· 📱 '.e($u['phone']):'' ?></div>
              <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <?php if ($u['university']): ?><span class="badge badge-primary">🎓 <?= e($u['university']) ?></span><?php endif; ?>
                <?php if ($u['major']): ?><span class="badge badge-info">📚 <?= e($u['major']) ?></span><?php endif; ?>
                <span class="badge badge-secondary">📅 <?= formatDate($u['created_at']) ?></span>
              </div>
            </div>
            <div style="display:flex;gap:8px;flex-shrink:0;">
              <button onclick="processApproval(<?= $u['id'] ?>, 'approved', '<?= e(addslashes($u['name'])) ?>')" class="btn" style="background:var(--success);color:#fff;">✅ Setujui</button>
              <button onclick="processApproval(<?= $u['id'] ?>, 'rejected', '<?= e(addslashes($u['name'])) ?>')" class="btn" style="background:var(--danger);color:#fff;">❌ Tolak</button>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="card-header"><span class="card-title">📋 Riwayat Proses</span><a href="users.php" class="btn btn-secondary btn-sm">Lihat Semua</a></div>
        <?php if (empty($recentProcessed)): ?><div class="empty-state"><div class="empty-state-icon">📋</div><h3>Belum ada riwayat</h3></div>
        <?php else: ?>
        <div class="table-wrapper"><table class="table"><thead><tr><th>User</th><th>Universitas</th><th>Status</th><th>Diproses</th><th>Aksi</th></tr></thead><tbody>
          <?php foreach ($recentProcessed as $u): ?>
          <tr><td><div style="font-weight:600;"><?= e($u['name']) ?></div><div style="font-size:12px;color:var(--gray-400);"><?= e($u['email']) ?></div></td>
          <td style="font-size:13px;"><?= e($u['university']??'—') ?></td><td><?= statusBadge($u['status']) ?></td>
          <td style="font-size:12px;color:var(--gray-400);"><?= timeAgo($u['updated_at']) ?></td>
          <td><?php if ($u['status']==='approved'): ?><button onclick="processApproval(<?= $u['id'] ?>, 'rejected', '<?= e(addslashes($u['name'])) ?>')" class="btn btn-sm" style="background:var(--danger);color:#fff;">❌ Tolak</button><?php else: ?><button onclick="processApproval(<?= $u['id'] ?>, 'approved', '<?= e(addslashes($u['name'])) ?>')" class="btn btn-sm" style="background:var(--success);color:#fff;">✅ Setujui</button><?php endif; ?></td></tr>
          <?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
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
async function processApproval(userId, status, name) {
  const action = status === 'approved' ? 'menyetujui' : 'menolak';
  if (!confirm(`Apakah Anda yakin ingin ${action} akun "${name}"?`)) return;
  const reason = status === 'rejected' ? (prompt('Alasan penolakan (opsional):') ?? '') : '';
  const res = await fetch('../api/approval.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({user_id:userId,status,reason}) });
  const data = await res.json();
  if (data.success) { showToast(data.message, 'success'); const card = document.getElementById('approval-card-'+userId); if (card) { card.style.opacity='0'; card.style.transform='translateX(-20px)'; setTimeout(()=>{card.remove();},300); } setTimeout(()=>location.reload(),1500); }
  else { showToast(data.message||'Terjadi kesalahan.','danger'); }
}
async function approveAllPending() {
  if (!confirm('Setujui SEMUA user yang pending?')) return;
  const cards = document.querySelectorAll('[id^="approval-card-"]');
  for (const card of cards) { const id = parseInt(card.id.replace('approval-card-','')); await fetch('../api/approval.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({user_id:id,status:'approved',reason:''}) }); card.style.opacity='0'; }
  showToast('Semua user berhasil disetujui!','success'); setTimeout(()=>location.reload(),1500);
}
</script>
</body></html>
