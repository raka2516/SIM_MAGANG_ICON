<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    $user = currentUser();
    header('Location: ' . APP_URL . ($user['role'] === 'admin' ? '/admin/dashboard.php' : '/user/dashboard.php'));
    exit;
}

$token   = trim($_GET['token'] ?? $_POST['token'] ?? '');
$error   = '';
$success = '';
$reset   = $token !== '' ? verifyResetToken($token) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password  = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if (!$reset) {
        $error = 'Link reset password tidak valid atau sudah kedaluwarsa.';
    } elseif (strlen($password) < 6) {
        $error = 'Password baru minimal 6 karakter.';
    } elseif ($password !== $password2) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $result = completePasswordReset($token, $password);
        if ($result['success']) {
            setFlash('success', $result['message']);
            header('Location: login.php');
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
  <title>Reset Password - SIM-MAGANG ICON+</title>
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
      <div class="auth-left-tag"><span>🔒</span> Keamanan Akun</div>
      <h1 class="auth-left-title">Buat Password<br>Baru yang<br>Lebih Aman</h1>
      <p class="auth-left-subtitle">
        Gunakan minimal 6 karakter kombinasi huruf dan angka untuk menjaga keamanan akun magang Anda.
      </p>
    </div>

    <div class="auth-left-footer">© 2026 SIM-MAGANG ICON+ · PLN Icon Plus</div>
  </div>

  <!-- Right Panel -->
  <div class="auth-right">
    <div class="auth-form-wrap">
      <div class="auth-form-header">
        <h2 class="auth-form-title">Password Baru 🔐</h2>
        <?php if ($reset): ?>
        <p class="auth-form-subtitle">Atur ulang password untuk <strong><?= e($reset['user_email']) ?></strong></p>
        <?php else: ?>
        <p class="auth-form-subtitle">Verifikasi tautan reset password Anda</p>
        <?php endif; ?>
      </div>

      <?php if (!empty($error)): ?>
      <div class="alert alert-danger">
        <span class="alert-icon">✕</span>
        <span><?= e($error) ?></span>
      </div>
      <?php endif; ?>

      <?php if (!$reset): ?>
      <div class="alert alert-danger">
        <span class="alert-icon">✕</span>
        <span>Link reset password tidak valid, sudah digunakan, atau sudah kedaluwarsa.</span>
      </div>
      <a href="forgot_password.php" class="auth-submit" style="display:block;text-align:center;text-decoration:none;margin-top:16px;">
        Minta Link Reset Baru
      </a>
      <?php else: ?>
      <form method="POST" action="reset_password.php?token=<?= urlencode($token) ?>" class="auth-form" novalidate>
        <input type="hidden" name="token" value="<?= e($token) ?>">

        <div class="form-group">
          <label class="form-label" for="password">Password Baru</label>
          <div class="auth-input-wrap">
            <span class="auth-input-icon">🔒</span>
            <input type="password" id="password" name="password" class="form-control"
              placeholder="Minimal 6 karakter" required autocomplete="new-password">
            <button type="button" class="auth-input-toggle" aria-label="Toggle password">👁</button>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="password2">Konfirmasi Password Baru</label>
          <div class="auth-input-wrap">
            <span class="auth-input-icon">🔒</span>
            <input type="password" id="password2" name="password2" class="form-control"
              placeholder="Ulangi password baru" required autocomplete="new-password">
            <button type="button" class="auth-input-toggle" aria-label="Toggle password">👁</button>
          </div>
        </div>

        <button type="submit" class="auth-submit">
          <span>Simpan Password Baru</span>
        </button>
      </form>
      <?php endif; ?>

      <div class="auth-footer-link">
        <a href="login.php">Kembali ke Login</a>
      </div>
    </div>
  </div>

</div>

<script src="assets/js/main.js"></script>
</body>
</html>
