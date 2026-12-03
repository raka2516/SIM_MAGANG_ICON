<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    $user = currentUser();
    header('Location: ' . APP_URL . ($user['role'] === 'admin' ? '/admin/dashboard.php' : '/user/dashboard.php'));
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (empty($email)) {
        $error = 'Alamat email wajib diisi.';
    } else {
        $result = requestPasswordReset($email);
        if ($result['success']) {
            $success = $result['message'];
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
  <title>Lupa Password - SIM-MAGANG ICON+</title>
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
      <div class="auth-left-tag"><span>🔐</span> Pemulihan Akun</div>
      <h1 class="auth-left-title">Reset Password<br>Akun Magang<br>Anda</h1>
      <p class="auth-left-subtitle">
        Masukkan alamat email yang terdaftar di database. Kami akan mengirimkan tautan reset password langsung ke inbox email Anda.
      </p>

      <div class="auth-features">
        <div class="auth-feature">
          <div class="auth-feature-icon">✉</div>
          <div class="auth-feature-text">
            <div class="auth-feature-title">Kirim ke Inbox Email</div>
            <div class="auth-feature-desc">Link reset dikirim langsung ke email user yang terdaftar</div>
          </div>
        </div>
        <div class="auth-feature">
          <div class="auth-feature-icon">⏱️</div>
          <div class="auth-feature-text">
            <div class="auth-feature-title">Berlaku 60 Menit</div>
            <div class="auth-feature-desc">Token unik hanya bisa dipakai satu kali demi keamanan</div>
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
        <h2 class="auth-form-title">Lupa Password? 🔑</h2>
        <p class="auth-form-subtitle">Masukkan email user Anda untuk menerima link reset password</p>
      </div>

      <?php if (!empty($success)): ?>
      <div class="alert alert-success">
        <span class="alert-icon">✓</span>
        <span><?= e($success) ?></span>
      </div>
      <?php elseif (!empty($error)): ?>
      <div class="alert alert-danger">
        <span class="alert-icon">✕</span>
        <span><?= e($error) ?></span>
      </div>
      <?php endif; ?>

      <form method="POST" action="forgot_password.php" class="auth-form" novalidate>
        <div class="form-group">
          <label class="form-label" for="email">Alamat Email Terdaftar</label>
          <div class="auth-input-wrap">
            <span class="auth-input-icon">✉</span>
            <input type="email" id="email" name="email" class="form-control"
              placeholder="contoh@email.com"
              value="<?= e($_POST['email'] ?? '') ?>"
              required autocomplete="email">
          </div>
        </div>

        <button type="submit" class="auth-submit">
          <span>Kirim Link Reset Password</span>
        </button>
      </form>

      <div class="auth-footer-link">
        Ingat password Anda? <a href="login.php">Kembali ke Login</a>
      </div>
    </div>
  </div>

</div>

<script src="assets/js/main.js"></script>
</body>
</html>
