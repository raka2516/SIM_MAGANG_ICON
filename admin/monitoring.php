<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin(); requireRole('admin');
$admin = currentUser(); $db = getDB();
$filterStatus = $_GET['status'] ?? ''; $filterUser = (int)($_GET['user_id'] ?? 0); $search = trim($_GET['search'] ?? ''); $filterBatch = $_GET['batch'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1)); $limit = 20; $offset = ($page - 1) * $limit;
$where = ['1=1']; $params = [];
if ($filterBatch) { $where[] = "DATE_FORMAT(m.created_at, '%Y-%m-%d %H:%i:%s') = ?"; $params[] = $filterBatch; }
if ($filterStatus && in_array($filterStatus, ['done','not_yet'])) { $where[] = 'p.status = ?'; $params[] = $filterStatus; }
if ($filterUser > 0) { $where[] = 'p.user_id = ?'; $params[] = $filterUser; }
if ($search) { $where[] = '(m.aktivitas LIKE ? OR m.deskripsi LIKE ? OR u.name LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
$whereStr = implode(' AND ', $where);
$countStmt = $db->prepare("SELECT COUNT(*) FROM user_activity_progress p JOIN activity_master m ON p.master_id=m.id LEFT JOIN users u ON p.user_id=u.id WHERE $whereStr"); $countStmt->execute($params);
$total = (int)$countStmt->fetchColumn(); $totalPages = ceil($total / $limit);
$params[] = $limit; $params[] = $offset;
$stmt = $db->prepare("SELECT p.id, p.status, p.tanggal_selesai, p.pic, p.keterangan, m.tanggal, m.aktivitas, m.deskripsi, DATE_FORMAT(m.created_at, '%Y-%m-%d %H:%i:%s') as batch_time, u.name as user_name, u.university FROM user_activity_progress p JOIN activity_master m ON p.master_id=m.id LEFT JOIN users u ON p.user_id=u.id WHERE $whereStr ORDER BY m.id ASC LIMIT ? OFFSET ?");
$stmt->execute($params); $activities = $stmt->fetchAll();
$totalActs = (int)$db->query("SELECT COUNT(*) FROM user_activity_progress")->fetchColumn();
$pendingActs = (int)$db->query("SELECT COUNT(*) FROM user_activity_progress WHERE status='not_yet'")->fetchColumn();
$doneActs = (int)$db->query("SELECT COUNT(*) FROM user_activity_progress WHERE status='done'")->fetchColumn();
$usersSelect = $db->query("SELECT id, name FROM users WHERE role='user' AND status='approved' ORDER BY name")->fetchAll();
$selectedUser = null;
if ($filterUser > 0) { $s2 = $db->prepare("SELECT * FROM users WHERE id=?"); $s2->execute([$filterUser]); $selectedUser = $s2->fetch(); }
$pendingUsers = (int)$db->query("SELECT COUNT(*) FROM users WHERE role='user' AND status='pending'")->fetchColumn();
$initials = getInitials($admin['name']);

// Fetch available batches for filter
$batchStmt = $db->query("SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') as batch_time FROM activity_master GROUP BY batch_time ORDER BY batch_time DESC LIMIT 50");
$availableBatches = $batchStmt->fetchAll();

// Group activities by batch
$groupedActivities = [];
foreach ($activities as $act) {
    $groupedActivities[$act['batch_time']][] = $act;
}
?>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Monitoring — SIM-MAGANG ICON+</title>
<link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/dashboard.css">
<style>
/* Fix flexbox container expanding */
.main-content { min-width: 0; }
.page-content { min-width: 0; max-width: 100%; }

.bulk-bar{display:none;position:sticky;top:0;z-index:20;background:linear-gradient(135deg,#0C2D57,#1A4A8A);color:#fff;padding:12px 20px;border-radius:10px;margin-bottom:16px;align-items:center;gap:12px;animation:slideDown .3s ease}
.bulk-bar.show{display:flex}
.bulk-bar .bulk-count{font-weight:700;font-size:15px}
.bulk-bar .btn{border:1px solid rgba(255,255,255,.3);color:#fff;font-size:13px;padding:6px 14px}
.bulk-bar .btn:hover{background:rgba(255,255,255,.15)}
.bulk-bar .btn-done{background:#10B981;border-color:#10B981}
.bulk-bar .btn-notyet{background:#F59E0B;border-color:#F59E0B}
@keyframes slideDown{from{opacity:0;transform:translateY(-10px)}to{opacity:1;transform:translateY(0)}}
.status-toggle{cursor:pointer;border:none;padding:4px 12px;border-radius:6px;font-size:12px;font-weight:600;transition:all .2s}
.status-toggle.done{background:#D1FAE5;color:#065F46}.status-toggle.done:hover{background:#A7F3D0}
.status-toggle.not_yet{background:#FEF3C7;color:#92400E}.status-toggle.not_yet:hover{background:#FDE68A}
.ket-cell{position:relative}.ket-input{width:100%;min-width:120px;border:1px solid transparent;background:transparent;padding:4px 6px;border-radius:4px;font-size:12px;resize:none;font-family:inherit;transition:all .2s}
.ket-input:hover{border-color:var(--gray-200);background:#f8fafc}
.ket-input:focus{border-color:var(--primary);background:#fff;outline:none;box-shadow:0 0 0 2px rgba(12,45,87,.1)}
.ket-saved{position:absolute;right:4px;top:4px;font-size:10px;color:#10B981;opacity:0;transition:opacity .3s}
.ket-saved.show{opacity:1}
.check-col{width:40px;text-align:center}
.check-col input[type=checkbox]{width:16px;height:16px;cursor:pointer;accent-color:#0C2D57}
.card{overflow:visible}
.table-scroll{overflow-x:auto;max-width:100%;display:block;-webkit-overflow-scrolling:touch;padding-bottom:4px}
.table-scroll::-webkit-scrollbar{height:8px}
.table-scroll::-webkit-scrollbar-track{background:#f1f5f9;border-radius:4px}
.table-scroll::-webkit-scrollbar-thumb{background:#94a3b8;border-radius:4px}
.table-scroll::-webkit-scrollbar-thumb:hover{background:#64748b}
.table{min-width:1200px;width:max-content}
.table th,.table td{white-space:nowrap;font-size:12px;padding:8px 10px}
.dyn-col{max-width:180px;overflow:hidden;text-overflow:ellipsis}
.pic-info{font-size:11px;color:var(--gray-400);line-height:1.4}
.pic-info .pic-name{color:var(--primary);font-weight:600}
</style>
</head>
<body>
<div class="app-layout">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header"><div class="sidebar-brand"><div class="sidebar-logo"><img src="../logo_pln-removebg-preview.png" alt="PLN Logo"></div><div><div class="sidebar-brand-name">SIM-MAGANG ICON+</div><div class="sidebar-brand-sub">Admin Panel</div></div></div></div>
    <div class="sidebar-user"><div class="avatar avatar-md" style="background:linear-gradient(135deg,#0C2D57,#1A4A8A);"><?= e($initials) ?></div><div class="sidebar-user-info"><div class="sidebar-user-name"><?= e($admin['name']) ?></div><div class="sidebar-user-role">👨‍💼 Administrator</div></div></div>
    <nav class="sidebar-nav"><div class="sidebar-section"><div class="sidebar-section-label">Manajemen</div>
      <a href="dashboard.php" class="sidebar-item"><span class="sidebar-icon">🏠</span> Dashboard</a>
      <a href="users.php" class="sidebar-item"><span class="sidebar-icon">👥</span> Kelola User</a>
      <a href="approval.php" class="sidebar-item"><span class="sidebar-icon">✅</span> Approval User <?php if ($pendingUsers>0): ?><span class="sidebar-badge"><?= $pendingUsers ?></span><?php endif; ?></a>
      <a href="monitoring.php" class="sidebar-item active"><span class="sidebar-icon">📊</span> Monitoring</a>
      <a href="guides.php" class="sidebar-item"><span class="sidebar-icon">📋</span> Panduan</a>
    </div></nav>
    <div class="sidebar-footer"><a href="../logout.php" class="sidebar-logout"><span>🚪</span> Keluar</a></div>
  </aside>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <main class="main-content">
    <header class="topbar"><div class="topbar-left"><button class="topbar-toggle" id="sidebar-toggle">☰</button><div><div class="topbar-title">Monitoring Aktivitas</div><div class="topbar-breadcrumb">Admin / <span>Monitoring</span></div></div></div>
    <div class="topbar-right"><?php if ($filterUser > 0 && $selectedUser): ?><span class="badge badge-primary" style="padding:6px 12px;">👤 <?= e($selectedUser['name']) ?></span><a href="monitoring.php" class="btn btn-secondary btn-sm">✕ Hapus</a><?php endif; ?></div></header>

    <div class="page-content">
      <?= renderFlash() ?>
      <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px;">
        <div class="stat-card"><div class="stat-icon blue">📋</div><div><div class="stat-value"><?= $totalActs ?></div><div class="stat-label">Total Aktivitas</div></div></div>
        <div class="stat-card"><div class="stat-icon yellow">⏳</div><div><div class="stat-value"><?= $pendingActs ?></div><div class="stat-label">Belum Selesai</div></div></div>
        <div class="stat-card"><div class="stat-icon green">✅</div><div><div class="stat-value"><?= $doneActs ?></div><div class="stat-label">Telah Selesai</div></div></div>
      </div>

      <!-- Bulk Action Bar -->
      <div class="bulk-bar" id="bulk-bar">
        <span class="bulk-count"><span id="bulk-count-num">0</span> item dipilih</span>
        <div style="flex:1"></div>
        <button class="btn btn-done" onclick="bulkUpdateStatus('done')">✅ Set Done</button>
        <button class="btn btn-notyet" onclick="bulkUpdateStatus('not_yet')">⏳ Set Not Yet</button>
        <button class="btn" style="background:#EF4444;border-color:#EF4444;color:#fff;" onclick="bulkDeleteActivities()">🗑️ Hapus</button>
        <button class="btn" onclick="clearSelection()">✕ Batal</button>
      </div>

      <div class="card">
        <div class="table-toolbar">
          <div style="display:flex;gap:12px;margin-right:16px;">
            <button onclick="openModal('modal-upload')" class="btn btn-primary"><span style="margin-right:6px;">⬆️</span> Bulk Upload</button>
            <button onclick="openDeleteBatchModal()" class="btn" style="background:#EF4444;color:#fff;border-color:#EF4444;"><span style="margin-right:6px;">🗑️</span> Hapus Upload</button>
            <a href="../api/export.php?user_id=<?= $filterUser ?: 'all' ?>&status=<?= e($filterStatus) ?>&batch=<?= urlencode($filterBatch) ?>" class="btn btn-secondary" style="text-decoration:none;display:inline-flex;align-items:center;"><span style="margin-right:6px;">📥</span> Export Excel</a>
          </div>
          <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;flex:1;">
            <div class="search-box"><span class="search-icon">🔍</span><input type="text" name="search" class="form-control" placeholder="Cari aktivitas atau user..." value="<?= e($search) ?>" style="min-width:180px;"></div>
            <select name="batch" class="form-control" style="width:auto; max-width:200px;" onchange="this.form.submit()">
              <option value="">📁 Semua File Upload</option>
              <?php foreach ($availableBatches as $b): ?>
              <option value="<?= $b['batch_time'] ?>" <?= $filterBatch===$b['batch_time']?'selected':'' ?>>Upload: <?= $b['batch_time'] ?></option>
              <?php endforeach; ?>
            </select>
            <select name="user_id" class="form-control" style="width:auto; max-width:150px;"><option value="">Semua User</option><?php foreach ($usersSelect as $u): ?><option value="<?= $u['id'] ?>" <?= $filterUser==$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select>
            <select name="status" class="form-control" style="width:auto;" onchange="this.form.submit()"><option value="">Semua Status</option><option value="not_yet" <?= $filterStatus==='not_yet'?'selected':'' ?>>Belum Selesai</option><option value="done" <?= $filterStatus==='done'?'selected':'' ?>>Selesai</option></select>
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            <?php if ($search||$filterStatus||$filterUser||$filterBatch): ?><a href="monitoring.php" class="btn btn-sm" style="background:var(--danger);color:#fff;">✕ Reset</a><?php endif; ?>
          </form>
          <div class="table-info">Menampilkan <?= count($activities) ?> dari <?= $total ?></div>
        </div>

        <div class="quick-filters">
          <a href="monitoring.php<?= "?user_id=$filterUser&batch=".urlencode($filterBatch) ?>" class="quick-filter filter-all <?= !$filterStatus?'active':'' ?>">Semua (<?= $totalActs ?>)</a>
          <a href="?status=not_yet&user_id=<?=$filterUser?>&batch=<?=urlencode($filterBatch)?>" class="quick-filter filter-pending <?= $filterStatus==='not_yet'?'active':'' ?>">⏳ Belum (<?= $pendingActs ?>)</a>
          <a href="?status=done&user_id=<?=$filterUser?>&batch=<?=urlencode($filterBatch)?>" class="quick-filter filter-approved <?= $filterStatus==='done'?'active':'' ?>">✅ Selesai (<?= $doneActs ?>)</a>
        </div>

        <?php if (empty($activities)): ?>
        <div class="empty-state"><div class="empty-state-icon">📊</div><h3>Tidak ada aktivitas ditemukan</h3><p>Upload file Excel/CSV untuk menambahkan data aktivitas.</p></div>
        <?php else: ?>
        <?php foreach ($groupedActivities as $batchTime => $batchActs): 
          // Collect dynamic headers for this specific batch
          $allDynCols = [];
          $excludeCols = ['id', 'created_at', 'modified_at', 'validasi sbu', 'tanggal update', 'pic update', 'keterangan', 'status', 'status_sbu', 'tanggal_update', 'pic_update'];
          foreach ($batchActs as $act) {
              $json = json_decode($act['deskripsi'] ?? '{}', true);
              if (is_array($json)) { 
                  foreach (array_keys($json) as $k) { 
                      if (!in_array(strtolower(trim($k)), $excludeCols)) {
                          $allDynCols[$k] = true; 
                      }
                  } 
              }
          }
          $dynColKeys = array_keys($allDynCols);
        ?>
        <div class="table-scroll" style="margin-bottom: 24px; border: 1px solid var(--border-color); border-radius: 8px;">
          <div style="padding: 12px 16px; background: #f8fafc; border-bottom: 1px solid var(--border-color); font-weight: 600; font-size: 13px; color: var(--gray-600); display: flex; align-items: center; gap: 8px;">
            <span>📁 File Upload: <?= e($batchTime) ?></span>
            <span class="badge badge-secondary"><?= count($batchActs) ?> data</span>
          </div>
          <table class="table"><thead><tr>
            <th class="check-col"><input type="checkbox" class="check-all-batch" title="Pilih Semua"></th>
            <th>#</th>
            <th>User</th>
            <?php foreach ($dynColKeys as $col): ?>
            <th><?= e(strtoupper(str_replace('_',' ',$col))) ?></th>
            <?php endforeach; ?>
            <th>Validasi SBU</th>
            <th>PIC Update</th>
            <th>Tanggal Update</th>
            <th style="min-width:160px;">Keterangan</th>
          </tr></thead><tbody>
            <?php foreach ($batchActs as $i => $act):
              $json = json_decode($act['deskripsi'] ?? '{}', true);
              if (!is_array($json)) $json = [];
            ?>
            <tr data-id="<?= $act['id'] ?>" data-batch="<?= $act['batch_time'] ?>">
              <td class="check-col"><input type="checkbox" class="row-check" value="<?= $act['id'] ?>"></td>
              <td style="color:var(--gray-400);font-size:11px;"><?= $offset+$i+1 ?></td>
              <td><div style="display:flex;align-items:center;gap:6px;"><div class="avatar avatar-sm" style="background:#0C2D57;font-size:10px;"><?= strtoupper(substr($act['user_name']??'?',0,1)) ?></div><div><div style="font-weight:600;font-size:11px;"><?= e($act['user_name']??'—') ?></div><div style="font-size:10px;color:var(--gray-400);"><?= e($act['university']??'') ?></div></div></div></td>
              <?php foreach ($dynColKeys as $col): ?>
              <td class="dyn-col" title="<?= e($json[$col] ?? '') ?>"><?= e($json[$col] ?? '—') ?></td>
              <?php endforeach; ?>
              <td>
                <button class="status-toggle <?= $act['status'] ?>" data-id="<?= $act['id'] ?>" data-status="<?= $act['status'] ?>" onclick="toggleStatus(this)">
                  <?= $act['status']==='done' ? '✅ Done' : '⏳ Not Yet' ?>
                </button>
              </td>
              <td class="pic-info"><?php if ($act['pic']): ?><span class="pic-name"><?= e($act['pic']) ?></span><?php else: ?>—<?php endif; ?></td>
              <td class="pic-info"><?php if ($act['tanggal_selesai']): ?><?= formatDate($act['tanggal_selesai'], 'd M Y H:i') ?><?php else: ?>—<?php endif; ?></td>
              <td class="ket-cell">
                <textarea class="ket-input" data-id="<?= $act['id'] ?>" rows="1" placeholder="Tulis keterangan..."><?= e($act['keterangan'] ?? '') ?></textarea>
                <span class="ket-saved" id="ket-saved-<?= $act['id'] ?>">✓ Tersimpan</span>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody></table>
        </div>
        <?php endforeach; ?>
        <?php if ($totalPages > 1): ?><div style="display:flex;justify-content:center;margin-top:20px;"><div class="pagination">
          <?php if ($page>1): ?><a href="?page=<?=$page-1?>&status=<?=$filterStatus?>&user_id=<?=$filterUser?>&search=<?=$search?>&batch=<?=urlencode($filterBatch)?>" class="page-item">‹</a><?php else: ?><span class="page-item disabled">‹</span><?php endif; ?>
          <?php for ($p=max(1,$page-2);$p<=min($totalPages,$page+2);$p++): ?><a href="?page=<?=$p?>&status=<?=$filterStatus?>&user_id=<?=$filterUser?>&search=<?=$search?>&batch=<?=urlencode($filterBatch)?>" class="page-item <?=$p==$page?'active':''?>"><?=$p?></a><?php endfor; ?>
          <?php if ($page<$totalPages): ?><a href="?page=<?=$page+1?>&status=<?=$filterStatus?>&user_id=<?=$filterUser?>&search=<?=$search?>&batch=<?=urlencode($filterBatch)?>" class="page-item">›</a><?php else: ?><span class="page-item disabled">›</span><?php endif; ?>
        </div></div><?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>

<!-- Modal: Bulk Upload -->
<div class="modal-overlay" id="modal-upload"><div class="modal"><div class="modal-header"><span class="modal-title">⬆️ Bulk Upload Aktivitas (Master)</span><button class="modal-close" data-modal-close="modal-upload">×</button></div>
<form id="form-upload" onsubmit="handleBulkUpload(event)">
  <div style="display:flex;gap:10px;margin-bottom:15px;border-bottom:1px solid var(--border-color);">
    <button type="button" class="upload-tab active" data-tab="csv" style="background:none;border:none;padding:10px;cursor:pointer;font-weight:600;color:var(--primary);border-bottom:2px solid var(--primary);">Format CSV</button>
    <button type="button" class="upload-tab" data-tab="excel" style="background:none;border:none;padding:10px;cursor:pointer;font-weight:600;color:var(--gray-500);">Format Excel (.xlsx)</button>
  </div>
  <div class="form-group"><label class="form-label">Pilih File</label><input type="file" id="upload-file" name="file" class="form-control" accept=".csv,.xlsx" required><p class="form-text" id="upload-help-text">Unggah file CSV dengan header: <b>aktivitas, deskripsi, tanggal</b></p></div>
  <div class="form-group" style="margin-top:15px;border-top:1px solid var(--border-color);padding-top:15px;">
    <label class="form-label" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;"><span>Tugaskan Ke (Pilih Mahasiswa)</span><label style="font-weight:normal;font-size:12px;cursor:pointer;"><input type="checkbox" id="check-all-users" checked> Pilih Semua</label></label>
    <div style="max-height:150px;overflow-y:auto;border:1px solid #e2e8f0;border-radius:6px;padding:12px;display:grid;grid-template-columns:1fr 1fr;gap:8px;background:#f8fafc;">
      <?php foreach ($usersSelect as $u): ?><label style="cursor:pointer;display:flex;gap:6px;align-items:center;font-size:13px;"><input type="checkbox" name="assigned_users[]" value="<?= $u['id'] ?>" class="user-checkbox" checked> <?= e($u['name']) ?></label><?php endforeach; ?>
    </div>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-secondary" data-modal-close="modal-upload">Batal</button><button type="submit" class="btn btn-primary">Upload</button></div>
</form></div></div>

<!-- Modal: Hapus Upload Batch -->
<div class="modal-overlay" id="modal-delete-batch"><div class="modal"><div class="modal-header"><span class="modal-title">🗑️ Hapus File / Upload</span><button class="modal-close" data-modal-close="modal-delete-batch">×</button></div>
<div style="padding:16px;">
  <p style="font-size:13px;color:var(--gray-500);margin-bottom:16px;">Pilih sesi upload yang ingin dihapus. Tindakan ini akan menghapus semua aktivitas dari sesi tersebut beserta progress dari mahasiswa.</p>
  <div id="batch-list-container" style="max-height:300px;overflow-y:auto;border:1px solid var(--border-color);border-radius:6px;">
    <div style="padding:20px;text-align:center;font-size:13px;color:var(--gray-500);">Memuat data...</div>
  </div>
</div>
</div></div>

<script src="../assets/js/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('sidebar-toggle'), sidebar = document.getElementById('sidebar'), overlay = document.getElementById('sidebar-overlay');
  if (toggle) toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
  if (overlay) overlay.addEventListener('click', () => sidebar.classList.remove('open'));

  // Upload tabs
  document.querySelectorAll('.upload-tab').forEach(tab => {
    tab.addEventListener('click', (e) => {
      document.querySelectorAll('.upload-tab').forEach(t => { t.style.color='var(--gray-500)'; t.style.borderBottom='none'; });
      e.target.style.color='var(--primary)'; e.target.style.borderBottom='2px solid var(--primary)';
      const type = e.target.dataset.tab;
      document.getElementById('upload-file').accept = type==='csv'?'.csv':'.xlsx';
      document.getElementById('upload-help-text').innerHTML = type==='csv'?'Unggah file .csv dengan header: <b>aktivitas, deskripsi, tanggal</b>':'Unggah file .xlsx dengan header: <b>CABLE_NAME, MONTHYEAR</b>';
    });
  });

  const checkAllUsers = document.getElementById('check-all-users');
  if (checkAllUsers) checkAllUsers.addEventListener('change', (e) => document.querySelectorAll('.user-checkbox').forEach(cb => cb.checked = e.target.checked));

  // Check All rows per table
  document.querySelectorAll('.check-all-batch').forEach(ca => {
    ca.addEventListener('change', (e) => {
      const table = e.target.closest('table');
      table.querySelectorAll('.row-check').forEach(cb => cb.checked = e.target.checked);
      updateBulkBar();
    });
  });
  document.querySelectorAll('.row-check').forEach(cb => cb.addEventListener('change', updateBulkBar));

  // Keterangan debounce save
  let ketTimers = {};
  document.querySelectorAll('.ket-input').forEach(ta => {
    ta.addEventListener('input', function() {
      const id = this.dataset.id;
      clearTimeout(ketTimers[id]);
      ketTimers[id] = setTimeout(() => saveKeterangan(id, this.value), 800);
    });
  });
});

function updateBulkBar() {
  const checked = document.querySelectorAll('.row-check:checked');
  const bar = document.getElementById('bulk-bar');
  document.getElementById('bulk-count-num').textContent = checked.length;
  bar.classList.toggle('show', checked.length > 0);
}

function clearSelection() {
  document.querySelectorAll('.row-check').forEach(cb => cb.checked = false);
  document.querySelectorAll('.check-all-batch').forEach(ca => ca.checked = false);
  updateBulkBar();
}

function getSelectedIds() {
  return Array.from(document.querySelectorAll('.row-check:checked')).map(cb => parseInt(cb.value));
}

// Toggle single status
async function toggleStatus(btn) {
  const id = parseInt(btn.dataset.id);
  const current = btn.dataset.status;
  const newStatus = current === 'done' ? 'not_yet' : 'done';
  btn.disabled = true; btn.style.opacity = '0.5';
  try {
    const res = await fetch('../api/activities.php', {
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({action:'update_status', progress_id: id, status: newStatus})
    });
    const data = await res.json();
    if (data.success) {
      btn.dataset.status = newStatus;
      btn.className = 'status-toggle ' + newStatus;
      btn.innerHTML = newStatus === 'done' ? '✅ Done' : '⏳ Not Yet';
      // Update PIC and Date cells
      const row = btn.closest('tr');
      const cells = row.querySelectorAll('td');
      const picCell = cells[cells.length - 3];
      const dateCell = cells[cells.length - 2];
      if (data.pic) { picCell.innerHTML = '<span class="pic-name">' + data.pic + '</span>'; }
      if (data.tanggal) { dateCell.textContent = formatDateJS(data.tanggal); } else { dateCell.textContent = '—'; }
      showToast(data.message, 'success');
    } else { showToast(data.message || 'Gagal update.', 'danger'); }
  } catch(e) { showToast('Terjadi kesalahan.', 'danger'); }
  btn.disabled = false; btn.style.opacity = '1';
}

// Bulk update status
async function bulkUpdateStatus(status) {
  const ids = getSelectedIds();
  if (!ids.length) return;
  const label = status === 'done' ? 'Done' : 'Not Yet';
  if (!confirm('Set ' + ids.length + ' item menjadi "' + label + '"?')) return;
  try {
    const res = await fetch('../api/activities.php', {
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({action:'bulk_update_status', ids: ids, status: status})
    });
    const data = await res.json();
    if (data.success) {
      showToast(data.message, 'success');
      setTimeout(() => location.reload(), 1000);
    } else { showToast(data.message || 'Gagal bulk update.', 'danger'); }
  } catch(e) { showToast('Terjadi kesalahan.', 'danger'); }
}

// Bulk delete activities
async function bulkDeleteActivities() {
  const ids = getSelectedIds();
  if (!ids.length) return;
  if (!confirm('Peringatan: Menghapus aktivitas ini akan menghapus data tersebut dari semua peserta magang (Master Data). Lanjutkan?')) return;
  try {
    const res = await fetch('../api/activities.php', {
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({action:'bulk_delete_activities', ids: ids})
    });
    const data = await res.json();
    if (data.success) {
      showToast(data.message, 'success');
      setTimeout(() => location.reload(), 1000);
    } else { showToast(data.message || 'Gagal menghapus data.', 'danger'); }
  } catch(e) { showToast('Terjadi kesalahan.', 'danger'); }
}

// Save keterangan
async function saveKeterangan(id, value) {
  try {
    const res = await fetch('../api/activities.php', {
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({action:'update_keterangan', progress_id: parseInt(id), keterangan: value})
    });
    const data = await res.json();
    if (data.success) {
      const badge = document.getElementById('ket-saved-' + id);
      badge.classList.add('show');
      setTimeout(() => badge.classList.remove('show'), 2000);
    }
  } catch(e) { console.error('Gagal simpan keterangan', e); }
}

function formatDateJS(dateStr) {
  if (!dateStr) return '—';
  const d = new Date(dateStr);
  const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
  const dd = String(d.getDate()).padStart(2,'0');
  const mm = months[d.getMonth()];
  const yy = d.getFullYear();
  const hh = String(d.getHours()).padStart(2,'0');
  const mi = String(d.getMinutes()).padStart(2,'0');
  return dd + ' ' + mm + ' ' + yy + ' ' + hh + ':' + mi;
}

async function handleBulkUpload(e) {
  e.preventDefault();
  const formData = new FormData(e.target); formData.append('action', 'bulk_upload_master');
  if (!formData.getAll('assigned_users[]').length) { alert('Pilih minimal satu mahasiswa!'); return; }
  const res = await fetch('../api/activities.php', { method:'POST', body:formData });
  const data = await res.json();
  if (data.success) { showToast(data.message, 'success'); setTimeout(()=>location.reload(), 1500); }
  else { showToast(data.message, 'danger'); }
}

// Load and show Delete Batch Modal
async function openDeleteBatchModal() {
  openModal('modal-delete-batch');
  const container = document.getElementById('batch-list-container');
  container.innerHTML = '<div style="padding:20px;text-align:center;font-size:13px;color:var(--gray-500);">Memuat data...</div>';
  
  try {
    const res = await fetch('../api/activities.php?action=get_upload_batches');
    const json = await res.json();
    if (json.success) {
      if (!json.data.length) {
        container.innerHTML = '<div style="padding:20px;text-align:center;font-size:13px;color:var(--gray-500);">Belum ada data upload.</div>';
        return;
      }
      let html = '<ul style="list-style:none;padding:0;margin:0;">';
      json.data.forEach(batch => {
        html += `
          <li style="display:flex;justify-content:space-between;align-items:center;padding:12px;border-bottom:1px solid var(--border-color);">
            <div>
              <div style="font-weight:600;font-size:13px;">Upload pada: ${batch.batch_time}</div>
              <div style="font-size:11px;color:var(--gray-500);">${batch.total} baris data</div>
            </div>
            <button class="btn btn-sm" style="background:#EF4444;color:#fff;border-color:#EF4444;" onclick="deleteUploadBatch('${batch.batch_time}')">Hapus</button>
          </li>
        `;
      });
      html += '</ul>';
      container.innerHTML = html;
    }
  } catch(e) {
    container.innerHTML = '<div style="padding:20px;text-align:center;color:var(--danger);">Gagal memuat data.</div>';
  }
}

async function deleteUploadBatch(batchTime) {
  if (!confirm('Peringatan: Menghapus data ini akan menghapus semua aktivitas yang diupload pada '+batchTime+' beserta progress mahasiswa terkait. Lanjutkan?')) return;
  try {
    const res = await fetch('../api/activities.php', {
      method:'POST', headers:{'Content-Type':'application/json'},
      body: JSON.stringify({action:'delete_upload_batch', batch_time: batchTime})
    });
    const data = await res.json();
    if (data.success) {
      showToast(data.message, 'success');
      setTimeout(() => location.reload(), 1500);
    } else { showToast(data.message || 'Gagal menghapus.', 'danger'); }
  } catch(e) { showToast('Terjadi kesalahan.', 'danger'); }
}
</script>
</body></html>
