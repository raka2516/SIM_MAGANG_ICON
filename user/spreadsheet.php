<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin(); requireRole('user'); requireApproved();
$user = currentUser(); $db = getDB();
$stats = getUserStats($user['id']);

$filterBatch = $_GET['batch'] ?? 'all';

// Ambil daftar batch untuk filter dropdown
$batchStmt = $db->prepare("
    SELECT DATE_FORMAT(m.created_at, '%Y-%m-%d %H:%i:%s') as batch_time, COUNT(*) as total
    FROM user_activity_progress p
    JOIN activity_master m ON p.master_id = m.id
    WHERE p.user_id = ?
    GROUP BY batch_time
    ORDER BY batch_time DESC
");
$batchStmt->execute([$user['id']]);
$batches = [];
foreach ($batchStmt->fetchAll() as $b) {
    $batches[$b['batch_time']] = $b['total'];
}

// Ambil progress user sesuai filter batch
$where = "p.user_id = ?";
$params = [$user['id']];
if ($filterBatch !== 'all') {
    $where .= " AND DATE_FORMAT(m.created_at, '%Y-%m-%d %H:%i:%s') = ?";
    $params[] = $filterBatch;
}

$stmt = $db->prepare("
    SELECT p.id, p.status, p.tanggal_selesai, p.pic, p.keterangan, m.tanggal, m.aktivitas, m.deskripsi,
           DATE_FORMAT(m.created_at, '%Y-%m-%d %H:%i:%s') as batch_time
    FROM user_activity_progress p
    JOIN activity_master m ON p.master_id = m.id
    WHERE $where
    ORDER BY m.id ASC
");
$stmt->execute($params);
$activities = $stmt->fetchAll();

// Group activities by batch
$groupedActivities = [];
foreach ($activities as $act) {
    $groupedActivities[$act['batch_time']][] = $act;
}

$initials = getInitials($user['name']);
?>
<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Data Infrastruktur — SIM-MAGANG ICON+</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/dashboard.css">
<style>
/* Fix flexbox container expanding */
.main-content { min-width: 0; }
.page-content { min-width: 0; max-width: 100%; }

/* Bulk action bar */
.bulk-bar{display:none;position:sticky;top:0;z-index:20;background:linear-gradient(135deg,#0C2D57,#1A4A8A);color:#fff;padding:12px 20px;border-radius:10px;margin-bottom:16px;align-items:center;gap:12px;animation:slideDown .3s ease}
.bulk-bar.show{display:flex}
.bulk-bar .bulk-count{font-weight:700;font-size:15px}
.bulk-bar .btn{border:1px solid rgba(255,255,255,.3);color:#fff;font-size:13px;padding:6px 14px}
.bulk-bar .btn:hover{background:rgba(255,255,255,.15)}
.bulk-bar .btn-done{background:#10B981;border-color:#10B981}
.bulk-bar .btn-notyet{background:#F59E0B;border-color:#F59E0B}
@keyframes slideDown{from{opacity:0;transform:translateY(-10px)}to{opacity:1;transform:translateY(0)}}

/* Make spreadsheet wrapper scroll horizontally */
.spreadsheet-outer{max-width:100%;overflow:hidden;}
.spreadsheet-wrapper{overflow-x:auto;overflow-y:auto;max-height:70vh;-webkit-overflow-scrolling:touch;border:1px solid var(--border-color);border-radius:var(--radius-sm);width:100%;display:block;}
.spreadsheet-wrapper::-webkit-scrollbar{height:10px;width:8px}
.spreadsheet-wrapper::-webkit-scrollbar-track{background:#f1f5f9;border-radius:4px}
.spreadsheet-wrapper::-webkit-scrollbar-thumb{background:#94a3b8;border-radius:4px}
.spreadsheet-wrapper::-webkit-scrollbar-thumb:hover{background:#64748b}
.spreadsheet-table{min-width:100%;width:max-content;}

/* Status toggle button */
.sbu-toggle{cursor:pointer;border:none;padding:5px 14px;border-radius:6px;font-size:12px;font-weight:700;transition:all .2s;white-space:nowrap}
.sbu-toggle.done{background:#D1FAE5;color:#065F46}.sbu-toggle.done:hover{background:#A7F3D0}
.sbu-toggle.not_yet{background:#FEF3C7;color:#92400E}.sbu-toggle.not_yet:hover{background:#FDE68A}

/* Keterangan inline edit */
.ket-cell{position:relative}
.ket-input{width:100%;min-width:140px;border:1px solid transparent;background:transparent;padding:4px 6px;border-radius:4px;font-size:12px;resize:none;font-family:inherit;transition:all .2s}
.ket-input:hover{border-color:var(--gray-200);background:#f8fafc}
.ket-input:focus{border-color:var(--primary);background:#fff;outline:none;box-shadow:0 0 0 2px rgba(12,45,87,.1)}
.ket-saved{position:absolute;right:4px;top:2px;font-size:10px;color:#10B981;opacity:0;transition:opacity .3s}
.ket-saved.show{opacity:1}

/* Checkbox column */
.check-col{width:36px;text-align:center}
.check-col input[type=checkbox]{width:15px;height:15px;cursor:pointer;accent-color:#0C2D57}

/* PIC/date info */
.meta-info{font-size:11px;color:var(--gray-400);white-space:nowrap}
.meta-info .pic-name{color:var(--primary);font-weight:600}

/* Filter bar */
.filter-bar{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:14px;}
.filter-btn{display:inline-flex;align-items:center;gap:6px;padding:7px 16px;border-radius:50px;border:1.5px solid var(--gray-200);background:#fff;font-size:13px;font-weight:600;cursor:pointer;color:var(--gray-600);transition:all .18s;}
.filter-btn:hover{border-color:var(--primary);color:var(--primary);background:#EFF6FF;}
.filter-btn.active{border-color:var(--primary);background:var(--primary);color:#fff;box-shadow:0 2px 8px rgba(12,45,87,.2);}
.filter-btn.active-done{border-color:#10B981;background:#10B981;color:#fff;box-shadow:0 2px 8px rgba(16,185,129,.2);}
.filter-btn.active-notyet{border-color:#F59E0B;background:#F59E0B;color:#fff;box-shadow:0 2px 8px rgba(245,158,11,.2);}
.filter-count{display:inline-flex;align-items:center;justify-content:center;min-width:20px;height:20px;padding:0 5px;border-radius:50px;font-size:11px;font-weight:700;background:rgba(255,255,255,.25);}
.filter-btn:not(.active) .filter-count{background:var(--gray-100);color:var(--gray-600);}
#visible-count{font-size:13px;color:var(--gray-500);margin-left:auto;}
</style>
</head>
<body>
<div class="app-layout">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-header"><div class="sidebar-brand"><div class="sidebar-logo"><img src="../logo_pln-removebg-preview.png" alt="PLN Logo"></div><div><div class="sidebar-brand-name">SIM-MAGANG ICON+</div><div class="sidebar-brand-sub">User Panel</div></div></div></div>
    <div class="sidebar-user"><div class="avatar avatar-md" style="background:linear-gradient(135deg,#0C2D57,#D4A843);"><?= e($initials) ?></div><div class="sidebar-user-info"><div class="sidebar-user-name"><?= e($user['name']) ?></div><div class="sidebar-user-role">🎓 Peserta Magang</div></div></div>
    <nav class="sidebar-nav"><div class="sidebar-section"><div class="sidebar-section-label">Menu</div>
      <a href="dashboard.php" class="sidebar-item"><span class="sidebar-icon">🏠</span> Dashboard</a>
      <a href="spreadsheet.php" class="sidebar-item active"><span class="sidebar-icon">📊</span> Data Infrastruktur</a>
      <a href="resume.php" class="sidebar-item"><span class="sidebar-icon">📋</span> Monitoring Resume</a>
      <a href="guide.php" class="sidebar-item"><span class="sidebar-icon">📖</span> Panduan</a>
    </div></nav>
    <div class="sidebar-footer"><a href="../logout.php" class="sidebar-logout"><span>🚪</span> Keluar</a></div>
  </aside>
  <div class="sidebar-overlay" id="sidebar-overlay"></div>

  <main class="main-content">
    <header class="topbar"><div class="topbar-left"><button class="topbar-toggle" id="sidebar-toggle">☰</button><div><div class="topbar-title">Data Infrastruktur</div><div class="topbar-breadcrumb">User / <span>Data Infrastruktur</span></div></div></div></header>

    <div class="page-content">
      <?= renderFlash() ?>

      <!-- Progress Bar -->
      <?php $pct = $stats['total'] > 0 ? round(($stats['done'] / $stats['total']) * 100) : 0; ?>
      <div class="card" style="margin-bottom:20px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
          <div>
            <span style="font-weight:700;font-size:16px;">📊 Data Infrastruktur</span>
            <span style="font-size:13px;color:var(--gray-500);margin-left:12px;" id="total-count"><?= count($activities) ?> data</span>
          </div>
          <div style="display:flex;gap:8px;align-items:center;">
            <span class="badge badge-success">✅ <?= $stats['done'] ?> Done</span>
            <span class="badge badge-warning">⏳ <?= $stats['not_yet'] ?> Not Yet</span>
            <span style="font-weight:700;color:var(--primary);"><?= $pct ?>%</span>
          </div>
        </div>
        <div class="hero-progress-bar" style="height:8px;"><div class="hero-progress-fill" style="width:<?= $pct ?>%;"></div></div>
      </div>

      <!-- Filter Bar -->
      <?php if (!empty($activities)): ?>
      <div class="filter-bar" id="filter-bar">
        <button class="filter-btn active" id="filter-all" onclick="applyFilter('all')">
          📋 Semua <span class="filter-count" id="fc-all"><?= count($activities) ?></span>
        </button>
        <button class="filter-btn" id="filter-done" onclick="applyFilter('done')">
          ✅ Done <span class="filter-count" id="fc-done"><?= $stats['done'] ?></span>
        </button>
        <button class="filter-btn" id="filter-notyet" onclick="applyFilter('not_yet')">
          ⏳ Not Yet <span class="filter-count" id="fc-notyet"><?= $stats['not_yet'] ?></span>
        </button>
        <div style="width:1px;height:24px;background:var(--gray-300);margin:0 4px;"></div>
        <form method="GET" style="display:inline-block; margin:0;">
          <input type="hidden" name="filter" value="" id="form-filter-input">
          <select name="batch" id="batch-filter" class="filter-btn" style="appearance:none; padding-right:32px; background-image:url('data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%234b5563%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13-5.4H18.4c-5%200-9.3%201.8-12.9%205.4A17.6%2017.6%200%200%200%200%2082.2c0%205%201.8%209.3%205.4%2012.9l128%20127.9c3.6%203.6%207.8%205.4%2012.8%205.4s9.2-1.8%2012.8-5.4L287%2095c3.5-3.5%205.4-7.8%205.4-12.8%200-5-1.9-9.2-5.4-12.8z%22%2F%3E%3C%2Fsvg%3E'); background-repeat:no-repeat; background-position:right 12px top 50%; background-size:10px auto;" onchange="document.getElementById('form-filter-input').value = currentFilter; this.form.submit()">
            <option value="all" <?= $filterBatch==='all'?'selected':'' ?>>📁 Semua File Upload</option>
            <?php foreach ($batches as $bt => $count): ?>
            <option value="<?= $bt ?>" <?= $filterBatch===$bt?'selected':'' ?>>📄 Upload: <?= $bt ?> (<?= $count ?> data)</option>
            <?php endforeach; ?>
          </select>
        </form>
        <span id="visible-count"></span>
      </div>
      <?php endif; ?>

      <?php if (empty($activities)): ?>
      <div class="card"><div class="empty-state"><div class="empty-state-icon">📊</div><h3>Belum ada data infrastruktur</h3><p>Admin belum menugaskan data kepada Anda. Silakan tunggu.</p></div></div>

      <?php else: ?>
      <!-- Bulk Action Bar -->
      <div class="bulk-bar" id="bulk-bar">
        <span class="bulk-count"><span id="bulk-count-num">0</span> item dipilih</span>
        <div style="flex:1"></div>
        <button class="btn btn-done" onclick="bulkUpdateStatus('done')">✅ Set Done</button>
        <button class="btn btn-notyet" onclick="bulkUpdateStatus('not_yet')">⏳ Set Not Yet</button>
        <button class="btn" onclick="clearSelection()">✕ Batal</button>
      </div>

      <?php 
      foreach ($groupedActivities as $batchTime => $batchActs): 
        // Collect dynamic headers for this specific batch
        $allDynCols = [];
        $excludeCols = ['id', 'created_at', 'modified_at', 'validasi sbu', 'tanggal update', 'pic update', 'keterangan', 'status', 'status_sbu', 'tanggal_update', 'pic_update'];
        foreach ($batchActs as $act) {
            $json = json_decode($act['deskripsi'], true);
            if (is_array($json) && !empty($json)) {
                foreach (array_keys($json) as $k) { 
                    if (!in_array(strtolower(trim($k)), $excludeCols)) {
                        $allDynCols[$k] = true; 
                    }
                }
            }
        }
        $headers = array_keys($allDynCols);
      ?>
      <div class="card spreadsheet-outer" style="padding:16px; margin-bottom:24px;">
        <div style="font-weight:600;font-size:14px;margin-bottom:12px;display:flex;align-items:center;gap:8px;color:var(--gray-600);">
          <span>📁 File Upload: <?= e($batchTime) ?></span>
          <span class="filter-count"><?= count($batchActs) ?> data</span>
        </div>
        <div class="spreadsheet-wrapper">
          <table class="spreadsheet-table">
            <thead><tr>
              <th class="check-col" style="background:var(--primary);"><input type="checkbox" class="check-all-batch" title="Pilih Semua" style="accent-color:#fff;"></th>
              <th style="width:40px;">#</th>
              <?php foreach ($headers as $h): ?><th><?= e($h) ?></th><?php endforeach; ?>
              <th style="min-width:110px;">VALIDASI SBU</th>
              <th>PIC UPDATE</th>
              <th>TGL UPDATE</th>
              <th style="min-width:170px;">KETERANGAN</th>
            </tr></thead>
            <tbody class="data-tbody">
              <?php foreach ($batchActs as $i => $act):
                $json = json_decode($act['deskripsi'], true) ?: [];
              ?>
              <tr id="row-<?= $act['id'] ?>" data-status="<?= $act['status'] ?>" data-batch="<?= $act['batch_time'] ?>" style="<?= $act['status']==='done'?'background:#F0FDF4;':'' ?>">
                <td class="check-col"><input type="checkbox" class="row-check" value="<?= $act['id'] ?>"></td>
                <td style="font-size:11px;color:var(--gray-400);"><?= $i+1 ?></td>
                <?php foreach ($headers as $h): ?>
                <td title="<?= e($json[$h]??'') ?>"><?= e($json[$h]??'') ?></td>
                <?php endforeach; ?>
                <td>
                  <button class="sbu-toggle <?= $act['status'] ?>" data-id="<?= $act['id'] ?>" data-status="<?= $act['status'] ?>" onclick="toggleStatus(this)">
                    <?= $act['status']==='done' ? '✅ Done' : '⏳ Not Yet' ?>
                  </button>
                </td>
                <td class="meta-info" id="pic-<?= $act['id'] ?>"><?php if ($act['pic']): ?><span class="pic-name"><?= e($act['pic']) ?></span><?php else: ?>—<?php endif; ?></td>
                <td class="meta-info" id="date-<?= $act['id'] ?>"><?= $act['tanggal_selesai'] ? formatDate($act['tanggal_selesai'],'d M Y H:i') : '—' ?></td>
                <td class="ket-cell">
                  <textarea class="ket-input" data-id="<?= $act['id'] ?>" rows="1" placeholder="Tulis keterangan..."><?= e($act['keterangan'] ?? '') ?></textarea>
                  <span class="ket-saved" id="ket-saved-<?= $act['id'] ?>">✓ Tersimpan</span>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </main>
</div>

<script src="../assets/js/main.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('sidebar-toggle'), sidebar = document.getElementById('sidebar'), overlay = document.getElementById('sidebar-overlay');
  if (toggle) toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
  if (overlay) overlay.addEventListener('click', () => sidebar.classList.remove('open'));

  // Check All rows (per table)
  document.querySelectorAll('.check-all-batch').forEach(ca => {
    ca.addEventListener('change', (e) => {
      const table = e.target.closest('table');
      table.querySelectorAll('.row-check').forEach(cb => {
        // Only check visible rows
        if (cb.closest('tr').style.display !== 'none') {
          cb.checked = e.target.checked;
        }
      });
      updateBulkBar();
    });
  });
  document.querySelectorAll('.row-check').forEach(cb => cb.addEventListener('change', updateBulkBar));

  // Keterangan debounce auto-save
  let ketTimers = {};
  document.querySelectorAll('.ket-input').forEach(ta => {
    ta.addEventListener('input', function() {
      const id = this.dataset.id;
      clearTimeout(ketTimers[id]);
      ketTimers[id] = setTimeout(() => saveKeterangan(id, this.value), 800);
    });
  });

  // Apply filter from URL param on load
  const urlFilter = new URLSearchParams(location.search).get('filter') || 'all';
  applyFilter(urlFilter, false);
});

// ---- Filter logic ----
let currentFilter = 'all';
function applyFilter(status, updateUrl = true) {
  currentFilter = status;
  const rows = document.querySelectorAll('.data-tbody tr');
  let visible = 0;
  
  rows.forEach(row => {
    const s = row.dataset.status;
    const show = status === 'all' || s === status;
    row.style.display = show ? '' : 'none';
    if (show) visible++;
  });

  // Update active button states
  document.getElementById('filter-all').className    = 'filter-btn' + (status === 'all'     ? ' active'        : '');
  document.getElementById('filter-done').className   = 'filter-btn' + (status === 'done'    ? ' active-done'   : '');
  document.getElementById('filter-notyet').className = 'filter-btn' + (status === 'not_yet' ? ' active-notyet' : '');

  // Update visible count label
  const vc = document.getElementById('visible-count');
  if (vc) vc.textContent = status !== 'all' ? visible + ' data ditampilkan' : '';

  // Sync URL param (for refresh/share)
  if (updateUrl) {
    const url = new URL(location.href);
    if (status === 'all') url.searchParams.delete('filter');
    else url.searchParams.set('filter', status);
    
    // Batch is handled by page reload, so we leave it as is in URL
    
    history.replaceState(null, '', url);
  }

  // Uncheck hidden rows and refresh bulk bar
  document.querySelectorAll('.data-tbody tr[style*="display: none"] .row-check').forEach(cb => cb.checked = false);
  updateBulkBar();
}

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

function formatDateJS(dateStr) {
  if (!dateStr) return '—';
  const d = new Date(dateStr);
  const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
  return String(d.getDate()).padStart(2,'0') + ' ' + months[d.getMonth()] + ' ' + d.getFullYear() + ' ' + String(d.getHours()).padStart(2,'0') + ':' + String(d.getMinutes()).padStart(2,'0');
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
      btn.className = 'sbu-toggle ' + newStatus;
      btn.innerHTML = newStatus === 'done' ? '✅ Done' : '⏳ Not Yet';
      const row = document.getElementById('row-' + id);
      const picCell = document.getElementById('pic-' + id);
      const dateCell = document.getElementById('date-' + id);
      if (data.pic) picCell.innerHTML = '<span class="pic-name">' + data.pic + '</span>';
      else picCell.textContent = '—';
      dateCell.textContent = data.tanggal ? formatDateJS(data.tanggal) : '—';
      if (row) {
        row.style.background = newStatus === 'done' ? '#F0FDF4' : '';
        row.dataset.status = newStatus;
      }
      // Re-apply current filter so toggled row hides/shows correctly
      applyFilter(currentFilter, false);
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
</script>
</body></html>
