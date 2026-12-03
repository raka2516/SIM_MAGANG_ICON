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
    $data = [
        'name'       => trim($_POST['name'] ?? ''),
        'email'      => trim($_POST['email'] ?? ''),
        'password'   => $_POST['password'] ?? '',
        'password2'  => $_POST['password2'] ?? '',
        'university' => trim($_POST['university'] ?? ''),
        'major'      => trim($_POST['major'] ?? ''),
        'phone'      => trim($_POST['phone'] ?? ''),
    ];

    if (empty($data['name']) || empty($data['email']) || empty($data['password'])) {
        $error = 'Nama, email, dan password wajib diisi.';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($data['password']) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($data['password'] !== $data['password2']) {
        $error = 'Konfirmasi password tidak cocok.';
    } elseif (empty($data['university']) || empty($data['major'])) {
        $error = 'Universitas dan program studi wajib diisi.';
    } else {
        $result = attemptRegister($data);
        if ($result['success']) {
            $success = 'Registrasi berhasil! Akun Anda sedang menunggu persetujuan admin. Silakan <a href="login.php">login</a> setelah disetujui.';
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
  <title>Daftar - SIM-MAGANG ICON+</title>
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
      <div class="auth-left-tag"><span>🎓</span> Buat Akun Baru</div>
      <h1 class="auth-left-title">Mulai<br>Perjalanan Magang<br>Anda</h1>
      <p class="auth-left-subtitle">Daftarkan diri dan mulai monitoring kegiatan magang Anda secara profesional dan terstruktur.</p>

      <div class="auth-features">
        <div class="auth-feature">
          <div class="auth-feature-icon">🆓</div>
          <div class="auth-feature-text">
            <div class="auth-feature-title">Gratis Sepenuhnya</div>
            <div class="auth-feature-desc">Tidak ada biaya tersembunyi, gunakan semua fitur secara gratis</div>
          </div>
        </div>
        <div class="auth-feature">
          <div class="auth-feature-icon">⚡</div>
          <div class="auth-feature-text">
            <div class="auth-feature-title">Setup Cepat</div>
            <div class="auth-feature-desc">Daftar dan tunggu approval admin, langsung mulai bekerja</div>
          </div>
        </div>
        <div class="auth-feature">
          <div class="auth-feature-icon">🔒</div>
          <div class="auth-feature-text">
            <div class="auth-feature-title">Data Aman</div>
            <div class="auth-feature-desc">Data hanya bisa diakses oleh Anda dan admin</div>
          </div>
        </div>
      </div>
    </div>

    <div class="auth-left-footer">© 2026 SIM-MAGANG ICON+ · PLN Icon Plus</div>
  </div>

  <!-- Right Panel -->
  <div class="auth-right">
    <div class="auth-form-wrap" style="max-width:480px;">
      <div class="auth-form-header">
        <h2 class="auth-form-title">Buat Akun ✨</h2>
        <p class="auth-form-subtitle">Isi form berikut untuk mendaftar sebagai peserta magang</p>
      </div>

      <?php if (!empty($success)): ?>
      <div class="alert alert-success">
        <span class="alert-icon">✓</span>
        <span><?= $success ?></span>
      </div>
      <?php elseif (!empty($error)): ?>
      <div class="alert alert-danger">
        <span class="alert-icon">✕</span>
        <span><?= e($error) ?></span>
      </div>
      <?php endif; ?>

      <?php if (empty($success)): ?>
      <form method="POST" action="register.php" class="auth-form" id="register-form" novalidate>
        <div class="form-group">
          <label class="form-label" for="name">Nama Lengkap <span style="color:var(--danger);">*</span></label>
          <div class="auth-input-wrap">
            <span class="auth-input-icon">👤</span>
            <input type="text" id="name" name="name" class="form-control"
              placeholder="Nama lengkap" value="<?= e($_POST['name'] ?? '') ?>" required>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="email">Alamat Email <span style="color:var(--danger);">*</span></label>
          <div class="auth-input-wrap">
            <span class="auth-input-icon">✉</span>
            <input type="email" id="email" name="email" class="form-control"
              placeholder="contoh@email.com" value="<?= e($_POST['email'] ?? '') ?>" required autocomplete="email">
          </div>
        </div>

        <div class="auth-form-grid">
          <div class="form-group">
            <label class="form-label" for="university">Universitas <span style="color:var(--danger);">*</span></label>
            <input type="text" id="university" name="university" class="form-control"
              placeholder="Nama universitas" value="<?= e($_POST['university'] ?? '') ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="major">Program Studi <span style="color:var(--danger);">*</span></label>
            <input type="text" id="major" name="major" class="form-control"
              placeholder="Prodi Anda" value="<?= e($_POST['major'] ?? '') ?>" required>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="phone">Nomor WhatsApp</label>
          <div class="auth-input-wrap">
            <span class="auth-input-icon">📱</span>
            <input type="tel" id="phone" name="phone" class="form-control"
              placeholder="08xxxxxxxxxx (opsional)" value="<?= e($_POST['phone'] ?? '') ?>">
          </div>
        </div>

        <div class="auth-form-grid">
          <div class="form-group">
            <label class="form-label" for="password">Password <span style="color:var(--danger);">*</span></label>
            <div class="auth-input-wrap">
              <span class="auth-input-icon">🔒</span>
              <input type="password" id="password" name="password" class="form-control"
                placeholder="Min. 6 karakter" required autocomplete="new-password">
              <button type="button" class="auth-input-toggle">👁</button>
            </div>
          </div>
          <div class="form-group">
            <label class="form-label" for="password2">Konfirmasi <span style="color:var(--danger);">*</span></label>
            <div class="auth-input-wrap">
              <span class="auth-input-icon">🔒</span>
              <input type="password" id="password2" name="password2" class="form-control"
                placeholder="Ulangi password" required autocomplete="new-password">
            </div>
          </div>
        </div>

        <div style="display:flex;align-items:flex-start;gap:10px;margin-bottom:20px;">
          <input type="checkbox" id="terms" name="terms" required
            style="width:16px;height:16px;margin-top:2px;accent-color:var(--primary);flex-shrink:0;">
          <label for="terms" style="font-size:13px;color:var(--gray-600);cursor:pointer;line-height:1.5;">
            Saya menyetujui <a href="#" style="color:var(--primary);">Syarat & Ketentuan</a> dan 
            <a href="#" style="color:var(--primary);">Kebijakan Privasi</a> SIM-MAGANG ICON+
          </label>
        </div>

        <button type="submit" class="auth-submit" id="submit-btn">
          <span>Daftar Sekarang →</span>
        </button>
      </form>
      <?php endif; ?>

      <div class="auth-footer-link">
        Sudah punya akun? <a href="login.php">Masuk di sini</a>
      </div>
    </div>
  </div>

</div>

<script src="assets/js/main.js"></script>
<script>
const p1 = document.getElementById('password');
const p2 = document.getElementById('password2');
function checkMatch() {
  if (p2 && p2.value) {
    p2.style.borderColor = p1.value !== p2.value ? 'var(--danger)' : 'var(--success)';
  }
}
if (p1) p1.addEventListener('input', checkMatch);
if (p2) p2.addEventListener('input', checkMatch);

const form = document.getElementById('register-form');
const termsChk = document.getElementById('terms');
if (form) {
  form.addEventListener('submit', (e) => {
    if (!termsChk.checked) {
      e.preventDefault();
      alert('Anda harus menyetujui Syarat & Ketentuan terlebih dahulu.');
    }
  });
}
</script>
</body>
</html>
