<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    $user = currentUser();
    header('Location: ' . APP_URL . ($user['role'] === 'admin' ? '/admin/dashboard.php' : '/user/dashboard.php'));
    exit;
}

$error  = '';
$status = $_GET['status'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Email dan password wajib diisi.';
    } else {
        $result = attemptLogin($email, $password);
        if ($result['success']) {
            $user = $result['user'];
            header('Location: ' . APP_URL . ($user['role'] === 'admin' ? '/admin/dashboard.php' : '/user/dashboard.php'));
            exit;
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - SIM-MAGANG ICON+</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>
<div class="auth-page">

  <!-- Left Panel -->
  <div class="auth-left">
    <a href="index.php" class="auth-brand">
      <div class="auth-brand-logo"><img src="logo_pln-removebg-preview.png" alt="PLN Logo"></div>
      <span class="auth-brand-name">SIM-MAGANG ICON+</span>
    </a>

    <div class="auth-left-content">
      <div class="auth-left-tag"><span>🎓</span> Sistem Monitoring Magang</div>
      <h1 class="auth-left-title">Pantau Progres<br>Kegiatan Magang<br>Anda</h1>
      <p class="auth-left-subtitle">
        Upload data infrastruktur, update status real-time, monitoring resume otomatis, dan panduan kerja terpusat dalam satu platform.
      </p>

      <div class="auth-features">
        <div class="auth-feature">
          <div class="auth-feature-icon">📊</div>
          <div class="auth-feature-text">
            <div class="auth-feature-title">Data Infrastruktur</div>
            <div class="auth-feature-desc">Kelola dan update status data dengan mudah</div>
          </div>
        </div>
        <div class="auth-feature">
          <div class="auth-feature-icon">✅</div>
          <div class="auth-feature-text">
            <div class="auth-feature-title">Monitoring Resume</div>
            <div class="auth-feature-desc">Lihat ringkasan aktivitas dan progres magang</div>
          </div>
        </div>
        <div class="auth-feature">
          <div class="auth-feature-icon">📋</div>
          <div class="auth-feature-text">
            <div class="auth-feature-title">Panduan Terpusat</div>
            <div class="auth-feature-desc">Akses panduan kerja yang diupload oleh admin</div>
          </div>
        </div>
      </div>
    </div>

    <div class="auth-left-footer">© 2026 SIM-MAGANG ICON+ · PLN Icon Plus</div>
  </div>

  <!-- Right Panel -->
  <div class="auth-right">
    <div class="auth-form-wrap">
      <div class="auth-form-header">
        <h2 class="auth-form-title">Selamat Datang 👋</h2>
        <p class="auth-form-subtitle">Masuk ke akun SIM-MAGANG ICON+ Anda</p>
      </div>

      <?= renderFlash() ?>

      <?php if ($status === 'pending'): ?>
      <div class="auth-pending-card">
        <div class="auth-pending-icon">⏳</div>
        <div class="auth-pending-title">Akun Menunggu Persetujuan</div>
        <div class="auth-pending-desc">Pendaftaran Anda sedang ditinjau oleh admin. Kami akan menghubungi Anda segera.</div>
      </div>
      <?php elseif (!empty($error)): ?>
      <div class="alert alert-danger">
        <span class="alert-icon">✕</span>
        <span><?= e($error) ?></span>
      </div>
      <?php endif; ?>

      <form method="POST" action="login.php" class="auth-form" id="login-form" novalidate>
        <div class="form-group">
          <label class="form-label" for="email">Alamat Email</label>
          <div class="auth-input-wrap">
            <span class="auth-input-icon">✉</span>
            <input type="email" id="email" name="email" class="form-control"
              placeholder="contoh@email.com"
              value="<?= e($_POST['email'] ?? '') ?>"
              required autocomplete="email">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <div class="auth-input-wrap">
            <span class="auth-input-icon">🔒</span>
            <input type="password" id="password" name="password" class="form-control"
              placeholder="Masukkan password Anda"
              required autocomplete="current-password">
            <button type="button" class="auth-input-toggle" aria-label="Toggle password">👁</button>
          </div>
        </div>

        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:20px;">
          <div style="display:flex;align-items:center;gap:8px;">
            <input type="checkbox" id="remember" name="remember" style="width:16px;height:16px;accent-color:var(--primary);">
            <label for="remember" style="font-size:14px;color:var(--gray-600);cursor:pointer;">Ingat saya</label>
          </div>
          <a href="forgot_password.php" style="font-size:14px;color:var(--primary);font-weight:600;text-decoration:none;">Lupa password?</a>
        </div>

        <button type="submit" class="auth-submit">
          <span>Login</span>
        </button>
      </form>

      <div style="margin-top:24px;">
        <div class="divider-text">atau masuk dengan akun demo</div>
        <div style="display:flex;gap:10px;margin-top:16px;">
          <button onclick="fillDemo('admin@iconplus.co.id','Admin@123')"
            class="btn btn-secondary btn-sm w-full" style="justify-content:center;">
            👨‍💼 Demo Admin
          </button>
          <button onclick="fillDemo('budi@example.com','User@123')"
            class="btn btn-secondary btn-sm w-full" style="justify-content:center;">
            👨‍🎓 Demo User
          </button>
        </div>
      </div>

      <div class="auth-footer-link">
        Belum punya akun? <a href="register.php">Daftar sekarang</a>
      </div>
    </div>
  </div>

</div>

<script src="assets/js/main.js"></script>
<script>
function fillDemo(email, pass) {
  document.getElementById('email').value = email;
  document.getElementById('password').value = pass;
  document.getElementById('login-form').submit();
}
</script>
</body>
</html>
