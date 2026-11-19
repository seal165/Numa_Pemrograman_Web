<?php
require_once __DIR__ . '/includes/config.php';

if (sudahLogin()) {
    redirect('user/dashboard.php');
}

$errors = [];
$isi = ['fullname' => '', 'email' => ''];     // biar isi form gak hilang kalau ada error

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isi['fullname'] = trim($_POST['fullname'] ?? '');
    $isi['email'] = trim($_POST['email'] ?? '');
    $sandi = $_POST['password'] ?? '';

    // ---- validasi di sisi server ----
    if (mb_strlen($isi['fullname']) < 3) {
        $errors[] = 'Nama lengkap minimal 3 karakter.';
    }
    if (!filter_var($isi['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email belum benar.';
    } elseif (cariUser($isi['email'])) {
        $errors[] = 'Email itu sudah terdaftar, silakan masuk.';
    }
    if (strlen($sandi) < 8 || !preg_match('/[A-Za-z]/', $sandi) || !preg_match('/\d/', $sandi)) {
        $errors[] = 'Kata sandi minimal 8 karakter dan harus ada huruf + angka.';
    }

    if (!$errors) {
        // username dibuat dari bagian depan email, kalau udah dipake ditambah angka
        $username = preg_replace('/[^a-z0-9_]/', '', strtolower(explode('@', $isi['email'])[0]));
        $username = $username ?: 'siswa';
        $dasar = $username;
        for ($i = 1; cariUser($username); $i++) {
            $username = $dasar . $i;
        }
        // simpan ke tabel tb_users (+ baris statistik & pengaturan notifikasi bawaannya)
        try {
            buatUser($username, $isi['email'], $isi['fullname'], password_hash($sandi, PASSWORD_DEFAULT));   // password JANGAN disimpan polos
        } catch (Throwable $ex) {
            $errors[] = 'Akun gagal dibuat, coba lagi sebentar lagi.';
        }
    }

    if (!$errors) {
        setFlash('sukses', 'Akun berhasil dibuat! Username kamu: ' . $username . '. Silakan masuk.');
        redirect('login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Numa - Halaman Daftar (Register)</title>
  <link rel="stylesheet" href="css/style.css">
  <!-- Font Awesome untuk ikon -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

  <!-- Header Logo & Right Link -->
  <header class="header header-between">
    <div class="logo">
      <div class="logo-icon">
        <span class="plus">+</span>
        <span class="dot"></span>
      </div>
      <span class="logo-text">numa<span class="dot-purple">•</span></span>
    </div>
    <div class="header-nav">
      Sudah gabung? <a href="login.php" class="nav-link-bold">Masuk</a>
    </div>
  </header>

  <!-- Container Utama -->
  <main class="login-container">
    <div class="card">
      
      <!-- Green Badge -->
      <div class="badge badge-green">
        <i class="fa-regular fa-shield-check"></i>
        <i class="fa-solid fa-shield-cat"></i> Profil Akun
      </div>

      <!-- Title & Subtitle -->
      <h1 class="title">Mulai Petualangan Matematikamu!</h1>
      <p class="subtitle">
        Daftar sekarang untuk mendapatkan lencana penjelajah pertamamu serta, meningkatkan kemampuanmu.
      </p>

      <!-- Register Form -->
      <?php if ($errors): ?>
      <div class="alert alert-error"><b>Periksa lagi:</b><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>
      <form action="register.php" method="POST">
        
        <!-- Input Nama Lengkap -->
        <div class="form-group">
          <div class="label-row">
            <label for="fullname">Nama Lengkap atau Panggilan</label>
            <span class="label-hint">Tampil di Leaderboard</span>
          </div>
          <div class="input-wrapper">
            <i class="fa-regular fa-face-smile input-icon"></i>
            <input type="text" id="fullname" name="fullname" value="<?= e($isi['fullname']) ?>" placeholder="Contoh: Raditya Pratama" required>
          </div>
        </div>

        <!-- Input Email -->
        <div class="form-group">
          <div class="label-row">
            <label for="email">Email Siswa atau Orang Tua</label>
            <span class="label-hint hint-green">Verifikasi Cepat</span>
          </div>
          <div class="input-wrapper">
            <i class="fa-regular fa-envelope input-icon"></i>
            <input type="email" id="email" name="email" value="<?= e($isi['email']) ?>" placeholder="nama@sekolah.sch.id atau gmail.com" required>
          </div>
        </div>

        <!-- Input Password & Strength Bars -->
        <div class="form-group">
          <div class="label-row">
            <label for="password">Buat Kata Sandi Rahasia</label>
            <span class="label-hint">Minimal 8 Karakter</span>
          </div>
          <div class="input-wrapper">
            <i class="fa-solid fa-lock input-icon"></i>
            <input type="password" id="password" name="password" placeholder="Kombinasi huruf & angka" required>
            <i class="fa-regular fa-eye toggle-password"></i>
          </div>
          <!-- Indicator Strength Bars -->
          <div class="password-strength">
            <span class="bar active"></span>
            <span class="bar"></span>
            <span class="bar"></span>
            <span class="bar"></span>
          </div>
        </div>

        <!-- Submit Button -->
        <button type="submit" class="btn-submit">
          Lanjut: Pilih Jenjang Belajar <i class="fa-solid fa-arrow-right"></i>
        </button>
      </form>

      <!-- Divider -->
      <div class="divider">
        <span>ATAU DAFTAR INSTAN</span>
      </div>

      <!-- Social Register Buttons -->
      <div class="social-login">
        <button type="button" class="btn-social">
          <svg class="google-icon" width="18" height="18" viewBox="0 0 18 18">
            <path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844a4.14 4.14 0 0 1-1.796 2.716v2.259h2.908c1.702-1.567 2.684-3.875 2.684-6.616z"/>
            <path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.18l-2.908-2.259c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332A8.997 8.997 0 0 0 9 18z"/>
            <path fill="#FBBC05" d="M3.964 10.71A5.41 5.41 0 0 1 3.682 9c0-.593.102-1.17.282-1.71V4.958H.957A8.996 8.996 0 0 0 0 9c0 1.452.348 2.827.957 4.042l3.007-2.332z"/>
            <path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0A8.997 8.997 0 0 0 .957 4.958L3.964 7.29C4.672 5.163 6.656 3.58 9 3.58z"/>
          </svg>
          Akun Google
        </button>
        <button type="button" class="btn-social">
          <i class="fa-solid fa-building-columns icon-purple"></i>
          Akun Belajar.id / Sekolah
        </button>
      </div>

      <!-- Bottom Login Redirect -->
      <div class="bottom-redirect">
        Sudah punya akun Numa? <a href="login.php" class="link-purple">Masuk di sini <i class="fa-solid fa-arrow-right"></i></a>
      </div>

    </div>
  </main>

  <!-- Page Footer Info -->
  <footer class="footer-info">
    <span><i class="fa-solid fa-lock green-text"></i> Enkripsi Data SSL 256-bit</span>
    <span class="dot-separator">•</span>
    <span><i class="fa-solid fa-graduation-cap purple-text"></i> Sesuai Kurikulum Merdeka & Nasional</span>
    <span class="dot-separator">•</span>
    <span><i class="fa-solid fa-people-group orange-text"></i> Aman & Ramah Pelajar</span>
  </footer>

</body>
</html>