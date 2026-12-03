<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    $user = currentUser();
    header('Location: ' . APP_URL . ($user['role'] === 'admin' ? '/admin/dashboard.php' : '/user/dashboard.php'));
    exit;
}

$approvedUsers = 0;
try {
    $db = getDB(true);
    $approvedUsers = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'user' AND status = 'approved'")->fetchColumn();
} catch (Throwable $e) {
    $approvedUsers = 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="SIM-MAGANG ICON+ — Sistem Monitoring Magang PLN Icon Plus. Pantau aktivitas, kelola data infrastruktur, dan monitoring resume secara real-time.">
  <title>SIM-MAGANG ICON+ - Sistem Monitoring Magang</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/landing.css">
</head>
<body>

<!-- ============ NAVBAR ============ -->
<nav class="navbar" id="navbar">
  <a href="index.php" class="navbar-brand">
    <div class="navbar-logo"><img src="logo_pln-removebg-preview.png" alt="PLN Logo"></div>
    SIM-MAGANG<span class="brand-dot"> ICON+</span>
  </a>

  <ul class="navbar-nav">
    <li><a href="#features" class="nav-link">Fitur</a></li>
    <li><a href="#how-it-works" class="nav-link">Cara Kerja</a></li>
    <li><a href="#about" class="nav-link">Tentang</a></li>
  </ul>

  <div class="navbar-actions">
    <a href="login.php" class="btn btn-secondary btn-sm">Masuk</a>
    <a href="register.php" class="btn btn-primary btn-sm">Daftar Sekarang</a>
  </div>

  <button class="hamburger" aria-label="Toggle menu">
    <span></span><span></span><span></span>
  </button>
</nav>

<!-- ============ HERO ============ -->
<section class="hero">
  <div class="hero-bg">
    <div class="hero-grid"></div>
    <div class="hero-circle hero-circle-1"></div>
    <div class="hero-circle hero-circle-2"></div>
  </div>

  <div class="hero-container">
    <div class="hero-content fade-in">
      <div class="hero-tag">
        <span class="hero-tag-dot"></span>
        Sistem Monitoring Magang #1
      </div>

      <h1 class="hero-title">
        Selamat Datang<br>
        <span class="highlight">Anak Magang ICON+</span>
      </h1>

      <p class="hero-subtitle">
        Pantau, catat, dan kelola seluruh aktivitas magang Anda dalam satu platform terintegrasi. Monitoring real-time, laporan otomatis, dan panduan kerja terpusat.
      </p>

      <div class="hero-actions">
        <a href="register.php" class="btn btn-primary btn-lg">
          🚀 Mulai Sekarang
        </a>
        <a href="login.php" class="btn btn-secondary btn-lg">
          Sudah punya akun?
        </a>
      </div>

      <div class="hero-stats">
        <div>
          <div class="hero-stat-value" data-animate><?= $approvedUsers ?></div>
          <div class="hero-stat-label">Peserta Magang</div>
        </div>
        <div>
          <div class="hero-stat-value" data-animate>5K+</div>
          <div class="hero-stat-label">Data Infrastruktur</div>
        </div>
        <div>
          <div class="hero-stat-value" data-animate>99%</div>
          <div class="hero-stat-label">Efisiensi Monitoring</div>
        </div>
      </div>
    </div>

    <!-- Right: Mockup -->
    <div class="hero-visual">
      <div class="hero-card-stack">
        <div class="hero-mockup-card slide-up">
          <div class="hero-mockup-title">📊 Dashboard Aktivitas</div>

          <div style="margin-bottom:20px;">
            <div style="display:flex;justify-content:space-between;font-size:12px;color:var(--gray-500);margin-bottom:6px;">
              <span>Progres Bulan Ini</span><span style="font-weight:700;color:var(--primary);">78%</span>
            </div>
            <div class="hero-progress-bar">
              <div class="hero-progress-fill" style="width:78%;"></div>
            </div>
          </div>

          <div class="hero-activity-item">
            <div class="hero-activity-dot" style="background:var(--success);"></div>
            <div class="hero-activity-text">Update Data Kabel FO</div>
            <span class="hero-activity-badge" style="background:#D1FAE5;color:#065F46;">Done</span>
          </div>
          <div class="hero-activity-item">
            <div class="hero-activity-dot" style="background:var(--warning);"></div>
            <div class="hero-activity-text">Rekap Infrastruktur SBU</div>
            <span class="hero-activity-badge" style="background:#FEF3C7;color:#92400E;">Not Yet</span>
          </div>
          <div class="hero-activity-item">
            <div class="hero-activity-dot" style="background:var(--success);"></div>
            <div class="hero-activity-text">Monitoring Resume Cable</div>
            <span class="hero-activity-badge" style="background:#D1FAE5;color:#065F46;">Done</span>
          </div>
          <div class="hero-activity-item">
            <div class="hero-activity-dot" style="background:var(--warning);"></div>
            <div class="hero-activity-text">Verifikasi Data KP</div>
            <span class="hero-activity-badge" style="background:#FEF3C7;color:#92400E;">Not Yet</span>
          </div>

          <div style="margin-top:16px;background:var(--gray-50);border-radius:10px;padding:12px;">
            <div style="font-size:11px;color:var(--gray-500);margin-bottom:8px;font-weight:600;">Aktivitas 4 Minggu Terakhir</div>
            <div style="display:flex;align-items:flex-end;gap:6px;height:40px;">
              <div style="flex:1;background:var(--primary);opacity:.3;border-radius:3px 3px 0 0;height:60%;"></div>
              <div style="flex:1;background:var(--primary);opacity:.5;border-radius:3px 3px 0 0;height:80%;"></div>
              <div style="flex:1;background:var(--primary);opacity:.7;border-radius:3px 3px 0 0;height:50%;"></div>
              <div style="flex:1;background:var(--primary);border-radius:3px 3px 0 0;height:100%;"></div>
            </div>
          </div>
        </div>

        <div class="hero-mockup-card-2">
          <div style="font-size:11px;opacity:.8;margin-bottom:8px;">Total Bulan Ini</div>
          <div style="font-size:28px;font-weight:900;margin-bottom:4px;">56</div>
          <div style="font-size:11px;opacity:.7;">Data Diproses</div>
          <div style="margin-top:10px;font-size:11px;opacity:.8;">↑ 23% dari bulan lalu</div>
        </div>

        <div class="float-badge" style="position:absolute;top:-20px;left:-30px;z-index:3;">
          <span style="font-size:20px;">✅</span>
          <div>
            <div style="font-size:12px;font-weight:700;color:var(--gray-900);">12 Data</div>
            <div style="font-size:11px;color:var(--gray-500);">Selesai hari ini</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============ PARTNERS ============ -->
<section class="partners">
  <div class="partners-inner">
    <div class="partners-label">Dipercaya oleh peserta magang dari berbagai universitas</div>
    <div class="partners-logos">
      <div class="partner-logo">UIN</div>
      <div class="partner-logo">UGM</div>
      <div class="partner-logo">ITB</div>
      <div class="partner-logo">UNHAS</div>
      <div class="partner-logo">PNUP</div>
      <div class="partner-logo">UI</div>
      <div class="partner-logo">UDIPA</div>
      <div class="partner-logo">UNM</div>
    </div>
  </div>
</section>

<!-- ============ FEATURES ============ -->
<section class="section features" id="features">
  <div class="container">
    <div class="section-header text-center" style="margin:0 auto 48px;max-width:600px;">
      <div class="section-tag">— Fitur Unggulan</div>
      <h2 class="section-title">Semua yang Anda butuhkan dalam satu platform</h2>
      <p class="section-subtitle">Dari monitoring data infrastruktur hingga export laporan otomatis, kami menyediakan solusi lengkap untuk pengalaman magang yang terstruktur.</p>
    </div>

    <div class="features-grid">
      <div class="feature-card fade-in">
        <div class="feature-icon blue">📊</div>
        <h3 class="feature-title">Data Infrastruktur</h3>
        <p class="feature-desc">Upload file Excel dan kelola data infrastruktur secara langsung. Update status Done/Not Yet dengan otomatis tanggal dan PIC tercatat.</p>
      </div>
      <div class="feature-card fade-in">
        <div class="feature-icon green">✅</div>
        <h3 class="feature-title">Monitoring Resume</h3>
        <p class="feature-desc">Lihat ringkasan progres aktivitas magang secara real-time. Data otomatis terupdate setiap kali status diubah oleh peserta magang.</p>
      </div>
      <div class="feature-card fade-in">
        <div class="feature-icon purple">📈</div>
        <h3 class="feature-title">Dashboard Analitik</h3>
        <p class="feature-desc">Visualisasi data aktivitas dalam bentuk grafik interaktif. Pantau perkembangan mingguan dan capaian target magang.</p>
      </div>
      <div class="feature-card fade-in">
        <div class="feature-icon orange">📥</div>
        <h3 class="feature-title">Export Otomatis</h3>
        <p class="feature-desc">Admin dapat mengekspor seluruh data yang telah diupdate oleh peserta magang ke format CSV/Excel dengan satu klik.</p>
      </div>
      <div class="feature-card fade-in">
        <div class="feature-icon pink">🛡️</div>
        <h3 class="feature-title">Sistem Approval</h3>
        <p class="feature-desc">Admin dapat menyetujui atau menolak pendaftaran user baru. Hanya peserta resmi yang dapat mengakses sistem.</p>
      </div>
      <div class="feature-card fade-in">
        <div class="feature-icon cyan">📋</div>
        <h3 class="feature-title">Panduan Terpusat</h3>
        <p class="feature-desc">Akses panduan cara pengerjaan tugas secara terpusat. Admin upload dokumen, peserta magang download langsung dari sistem.</p>
      </div>
    </div>
  </div>
</section>

<!-- ============ HOW IT WORKS ============ -->
<section class="section how-it-works" id="how-it-works">
  <div class="container">
    <div class="section-header text-center" style="margin:0 auto 48px;max-width:600px;">
      <div class="section-tag">— Cara Kerja</div>
      <h2 class="section-title">Mulai dalam 4 langkah mudah</h2>
      <p class="section-subtitle">Proses onboarding yang simpel memastikan Anda bisa langsung mulai memantau aktivitas magang.</p>
    </div>

    <div class="how-grid">
      <div class="how-step fade-in">
        <div class="how-step-num">1</div>
        <h3 class="how-step-title">Daftar Akun</h3>
        <p class="how-step-desc">Buat akun dengan mengisi data diri, universitas, dan program studi Anda.</p>
      </div>
      <div class="how-step fade-in">
        <div class="how-step-num">2</div>
        <h3 class="how-step-title">Tunggu Persetujuan</h3>
        <p class="how-step-desc">Admin akan memverifikasi dan menyetujui akun Anda dalam waktu singkat.</p>
      </div>
      <div class="how-step fade-in">
        <div class="how-step-num">3</div>
        <h3 class="how-step-title">Kerjakan Tugas</h3>
        <p class="how-step-desc">Update status pekerjaan Anda pada data infrastruktur yang telah ditugaskan admin.</p>
      </div>
      <div class="how-step fade-in">
        <div class="how-step-num">4</div>
        <h3 class="how-step-title">Pantau Progres</h3>
        <p class="how-step-desc">Lihat monitoring resume, dashboard analitik, dan download panduan kerja.</p>
      </div>
    </div>
  </div>
</section>

<!-- ============ ABOUT ============ -->
<section class="section" id="about" style="background:var(--gray-50);">
  <div class="container">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:60px;align-items:center;max-width:1000px;margin:0 auto;">
      <div class="fade-in">
        <div class="section-tag">— Tentang Platform</div>
        <h2 class="section-title">Sistem monitoring magang yang modern & efisien</h2>
        <p style="color:var(--gray-500);line-height:1.8;margin-bottom:20px;">
          SIM-MAGANG ICON+ dibangun untuk mengatasi permasalahan monitoring magang yang selama ini dilakukan secara manual menggunakan spreadsheet. Dengan sistem ini, data terintegrasi, monitoring real-time, dan laporan otomatis.
        </p>
        <p style="color:var(--gray-500);line-height:1.8;margin-bottom:32px;">
          Admin dapat memantau seluruh aktivitas peserta magang, mengelola tugas, dan mengekspor laporan. Peserta magang dapat melihat progres, mengakses panduan, dan menyusun resume secara sistematis.
        </p>
        <a href="register.php" class="btn btn-primary">Mulai Sekarang →</a>
      </div>
      <div class="fade-in">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
          <div class="stat-card" style="flex-direction:column;text-align:center;">
            <div class="stat-icon blue" style="margin:0 auto 12px;">📊</div>
            <div class="stat-value" data-animate><?= $approvedUsers ?></div>
            <div class="stat-label">Peserta Aktif</div>
          </div>
          <div class="stat-card" style="flex-direction:column;text-align:center;">
            <div class="stat-icon green" style="margin:0 auto 12px;">✅</div>
            <div class="stat-value" data-animate>5000</div>
            <div class="stat-label">Data Diproses</div>
          </div>
          <div class="stat-card" style="flex-direction:column;text-align:center;">
            <div class="stat-icon purple" style="margin:0 auto 12px;">🏢</div>
            <div class="stat-value" data-animate>15</div>
            <div class="stat-label">SBU Terlayani</div>
          </div>
          <div class="stat-card" style="flex-direction:column;text-align:center;">
            <div class="stat-icon yellow" style="margin:0 auto 12px;">⭐</div>
            <div class="stat-value" data-animate>99</div>
            <div class="stat-label">% Efisiensi</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============ CTA ============ -->
<section class="cta-section">
  <div class="cta-content">
    <h2 class="cta-title">Siap memulai perjalanan magang Anda?</h2>
    <p class="cta-subtitle">Bergabung dengan peserta magang ICON+ lainnya dan mulai monitoring kegiatan magang secara profesional dan terstruktur.</p>
    <div class="cta-actions">
      <a href="register.php" class="btn btn-white btn-lg">🚀 Daftar Gratis</a>
      <a href="login.php" class="btn btn-ghost btn-lg">Sudah punya akun</a>
    </div>
  </div>
</section>

<!-- ============ FOOTER ============ -->
<footer class="footer">
  <div class="footer-inner">
    <div class="footer-brand">
      <div class="navbar-logo"><img src="logo_pln-removebg-preview.png" alt="PLN Logo"></div>
      <span class="footer-brand-name">SIM-MAGANG ICON+</span>
    </div>
    <div class="footer-links">
      <a href="#features" class="footer-link">Fitur</a>
      <a href="#how-it-works" class="footer-link">Cara Kerja</a>
      <a href="login.php" class="footer-link">Login</a>
      <a href="register.php" class="footer-link">Register</a>
    </div>
    <div class="footer-copy">© 2026 SIM-MAGANG ICON+ · PLN Icon Plus. All rights reserved.</div>
  </div>
</footer>

<script src="assets/js/main.js"></script>
</body>
</html>
