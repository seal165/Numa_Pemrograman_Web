<?php
require_once __DIR__ . '/../includes/config.php';
wajibAdmin('../');
$aktif = 'pengaturan';
$me = qRow('SELECT * FROM tb_users WHERE id_user = ?', [(int)user()['id']]);
$adaFoto = !empty($me['foto']) && is_file(FOTO_UPLOAD_DIR . '/' . basename($me['foto']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Numa Admin Pusat — Pengaturan</title>
  <link rel="stylesheet" href="../css/style-admin.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
  <form id="formPengaturan" method="POST" action="pengaturan-proses.php" enctype="multipart/form-data"><?= csrfField() ?></form>
  <input type="file" id="inputFoto" name="foto" form="formPengaturan" accept="image/png,image/jpeg,image/webp" hidden
         onchange="var i = document.createElement('input'); i.type = 'hidden'; i.name = 'aksi'; i.value = 'foto'; this.form.appendChild(i); this.form.submit();">
  <input type="hidden" id="konfirmasiReset" name="konfirmasi" form="formPengaturan" value="">

  <!-- Sidebar Navigasi Admin -->
  <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <!-- Main Content Wrapper -->
  <main class="admin-wrapper">
    <?php include __DIR__ . '/../includes/admin_topbar.php'; ?>

    <div class="dashboard-body">

      <!-- Judul Halaman -->
      <div class="page-header">
        <div>
          <h2 class="page-title">Pengaturan</h2>
          <p class="subtitle">Kelola profil, keamanan, preferensi sistem, dan konfigurasi platform.</p>
        </div>
      </div>

      <!-- Layout 2 Kolom: Menu Tab & Konten -->
      <div class="grid-2-col grid-sidebar-reverse">

        <!-- Kolom Kiri: Konten Utama -->
        <div class="stack-col">

          <!-- Section: Profil Admin -->
          <section class="card">
            <div class="card-header">
              <div>
                <h3><i class="fa-solid fa-user icon-inline"></i> Profil Admin</h3>
                <p class="subtitle">Informasi akun administrator Anda.</p>
              </div>
            </div>

            <div class="profile-block">
              <div class="profile-avatar-lg"><?php if ($adaFoto): ?><img src="../<?= e(FOTO_UPLOAD_URL . $me['foto']) ?>" alt="Foto profil" style="width: 100%; height: 100%; object-fit: cover; border-radius: inherit;"><?php else: ?><?= e(inisial($me['nama'])) ?><?php endif; ?></div>
              <div class="profile-block-info">
                <strong><?= e($me['nama']) ?></strong>
                <span class="sub-text"><?= e($me['jabatan'] ?: 'Administrator') ?> • Bergabung sejak <?= e(date('M Y', strtotime($me['dibuat_at']))) ?></span>
                <div class="profile-block-actions">
                  <button type="button" class="btn btn-outline" onclick="document.getElementById('inputFoto').click()"><i class="fa-solid fa-upload"></i> Ganti Foto</button>
                  <button type="submit" form="formPengaturan" name="aksi" value="hapus_foto" class="btn btn-outline" onclick="return confirm('Hapus foto profil?');"><i class="fa-solid fa-trash"></i> Hapus</button>
                </div>
              </div>
            </div>

            <div class="form-grid form-grid-flush">
              <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" class="form-control" form="formPengaturan" name="nama" value="<?= e($me['nama']) ?>" required>
              </div>
              <div class="form-group">
                <label>Email</label>
                <input type="email" class="form-control" form="formPengaturan" name="email" value="<?= e($me['email']) ?>" required>
              </div>
            </div>

            <div class="form-grid form-grid-flush">
              <div class="form-group">
                <label>Nomor Telepon</label>
                <input type="tel" class="form-control" form="formPengaturan" name="no_telepon" value="<?= e($me['no_telepon']) ?>">
              </div>
              <div class="form-group">
                <label>Jabatan</label>
                <input type="text" class="form-control" form="formPengaturan" name="jabatan" value="<?= e($me['jabatan']) ?>">
              </div>
            </div>

            <div class="form-group">
              <label>Bio Singkat</label>
              <textarea class="form-control" form="formPengaturan" name="bio"><?= e($me['bio']) ?></textarea>
            </div>
          </section>

          <!-- Section: Keamanan -->
          <section class="card">
            <div class="card-header">
              <div>
                <h3><i class="fa-solid fa-shield-halved icon-inline"></i> Keamanan Akun</h3>
                <p class="subtitle">Perbarui kata sandi dan pengaturan keamanan.</p>
              </div>
            </div>

            <div class="form-grid form-grid-flush">
              <div class="form-group">
                <label>Kata Sandi Lama</label>
                <input type="password" class="form-control" form="formPengaturan" name="password_lama" placeholder="••••••••" autocomplete="new-password">
              </div>
              <div class="form-group">
                <label>Kata Sandi Baru</label>
                <input type="password" class="form-control" form="formPengaturan" name="password_baru" placeholder="••••••••" autocomplete="new-password">
              </div>
            </div>

            <div class="form-group">
              <label>Konfirmasi Kata Sandi Baru</label>
              <input type="password" class="form-control" form="formPengaturan" name="password_konfirmasi" placeholder="••••••••" autocomplete="new-password">
            </div>

            <div class="pref-row">
              <div class="pref-info">
                <strong>Autentikasi Dua Faktor (2FA)</strong>
                <p>Tambahkan lapisan keamanan ekstra untuk akun Anda.</p>
              </div>
              <label class="switch">
                <input type="checkbox" checked>
                <span class="slider"></span>
              </label>
            </div>

            <div class="pref-row">
              <div class="pref-info">
                <strong>Notifikasi Login Baru</strong>
                <p>Kirim email saat ada login dari perangkat baru.</p>
              </div>
              <label class="switch">
                <input type="checkbox" checked>
                <span class="slider"></span>
              </label>
            </div>
          </section>

          <!-- Section: Preferensi Platform -->
          <section class="card">
            <div class="card-header">
              <div>
                <h3><i class="fa-solid fa-sliders icon-inline"></i> Preferensi Platform</h3>
                <p class="subtitle">Atur tampilan dan perilaku default platform.</p>
              </div>
            </div>

            <div class="form-grid form-grid-flush">
              <div class="form-group">
                <label>Bahasa</label>
                <select class="form-control">
                  <option selected>Bahasa Indonesia</option>
                  <option>English</option>
                  <option>Bahasa Melayu</option>
                </select>
              </div>
              <div class="form-group">
                <label>Zona Waktu</label>
                <select class="form-control">
                  <option selected>WIB (UTC+7) — Jakarta</option>
                  <option>WITA (UTC+8) — Makassar</option>
                  <option>WIT (UTC+9) — Jayapura</option>
                </select>
              </div>
            </div>

            <div class="form-grid form-grid-flush">
              <div class="form-group">
                <label>Format Tanggal</label>
                <select class="form-control">
                  <option selected>DD/MM/YYYY</option>
                  <option>MM/DD/YYYY</option>
                  <option>YYYY-MM-DD</option>
                </select>
              </div>
            </div>
          </section>

          <!-- Section: Integrasi -->
          <section class="card">
            <div class="card-header">
              <div>
                <h3><i class="fa-solid fa-plug icon-inline"></i> Integrasi</h3>
                <p class="subtitle">Hubungkan platform dengan layanan eksternal.</p>
              </div>
            </div>

            <div class="integration-list">
              <div class="integration-item">
                <div class="integration-icon bg-red-light"><i class="fa-brands fa-google"></i></div>
                <div class="integration-info">
                  <strong>Google Workspace</strong>
                  <span class="sub-text">Login SSO & sinkronisasi kalender</span>
                </div>
                <span class="badge-status green">Terhubung</span>
                <button class="btn btn-outline">Kelola</button>
              </div>

              <div class="integration-item">
                <div class="integration-icon bg-green-light"><i class="fa-brands fa-whatsapp"></i></div>
                <div class="integration-info">
                  <strong>WhatsApp Business</strong>
                  <span class="sub-text">Kirim notifikasi ke pengguna</span>
                </div>
                <span class="badge-status green">Terhubung</span>
                <button class="btn btn-outline">Kelola</button>
              </div>

              <div class="integration-item">
                <div class="integration-icon bg-blue-light"><i class="fa-solid fa-envelope"></i></div>
                <div class="integration-info">
                  <strong>SendGrid Email</strong>
                  <span class="sub-text">Pengiriman email transaksional</span>
                </div>
                <span class="badge-status orange">Belum Terhubung</span>
                <button class="btn btn-primary">Hubungkan</button>
              </div>

              <div class="integration-item">
                <div class="integration-icon bg-purple-light"><i class="fa-solid fa-cloud"></i></div>
                <div class="integration-info">
                  <strong>AWS S3 Storage</strong>
                  <span class="sub-text">Penyimpanan file materi kursus</span>
                </div>
                <span class="badge-status green">Terhubung</span>
                <button class="btn btn-outline">Kelola</button>
              </div>
            </div>
          </section>

          <!-- Section: Zona Berbahaya -->
          <section class="card danger-zone">
            <div class="card-header">
              <div>
                <h3><i class="fa-solid fa-triangle-exclamation icon-inline-danger"></i> Zona Berbahaya</h3>
                <p class="subtitle">Tindakan di bawah ini tidak dapat dibatalkan.</p>
              </div>
            </div>

            <div class="danger-item">
              <div class="danger-info">
                <strong>Reset Semua Data</strong>
                <p class="sub-text">Hapus semua data pengguna, kursus, dan aktivitas secara permanen.</p>
              </div>
              <button type="submit" form="formPengaturan" name="aksi" value="reset_data" class="btn btn-danger-outline" onclick="var t = prompt('Ini menghapus SEMUA siswa, kursus, laporan, dan notifikasi.\nKetik RESET untuk melanjutkan:'); if (t !== 'RESET') { return false; } document.getElementById('konfirmasiReset').value = t;">Reset Data</button>
            </div>

            <div class="danger-item">
              <div class="danger-info">
                <strong>Hapus Akun</strong>
                <p class="sub-text">Hapus akun admin ini secara permanen dari sistem.</p>
              </div>
              <button type="submit" form="formPengaturan" name="aksi" value="hapus_akun" class="btn btn-danger" onclick="return confirm('Hapus akun admin ini secara permanen? Kamu akan langsung keluar.');">Hapus Akun</button>
            </div>
          </section>

          <!-- Tombol Aksi -->
          <section class="card card-pad-sm">
            <div class="form-actions form-actions-flush">
              <button type="reset" form="formPengaturan" class="btn btn-outline"><i class="fa-solid fa-rotate-left"></i> Reset</button>
              <button type="submit" form="formPengaturan" name="aksi" value="simpan" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Semua Perubahan</button>
            </div>
          </section>

        </div>

        <!-- Kolom Kanan: Menu Tab Sidebar -->
        <div class="stack-col">

          <!-- Navigasi Pengaturan -->
          <div class="card">
            <div class="card-header">
              <div>
                <h3>Kategori Pengaturan</h3>
                <p class="subtitle">Pilih topik untuk mempercepat navigasi</p>
              </div>
            </div>

            <nav class="settings-nav">
              <a href="#" class="settings-nav-item active">
                <i class="fa-solid fa-user"></i>
                <span>Profil</span>
                <i class="fa-solid fa-chevron-right"></i>
              </a>
              <a href="#" class="settings-nav-item">
                <i class="fa-solid fa-shield-halved"></i>
                <span>Keamanan</span>
                <i class="fa-solid fa-chevron-right"></i>
              </a>
              <a href="#" class="settings-nav-item">
                <i class="fa-solid fa-sliders"></i>
                <span>Preferensi</span>
                <i class="fa-solid fa-chevron-right"></i>
              </a>
              <a href="admin-pengaturan-notifikasi.php" class="settings-nav-item">
                <i class="fa-regular fa-bell"></i>
                <span>Notifikasi</span>
                <i class="fa-solid fa-chevron-right"></i>
              </a>
              <a href="#" class="settings-nav-item">
                <i class="fa-solid fa-plug"></i>
                <span>Integrasi</span>
                <i class="fa-solid fa-chevron-right"></i>
              </a>
              <a href="#" class="settings-nav-item">
                <i class="fa-solid fa-users-gear"></i>
                <span>Manajemen Tim</span>
                <i class="fa-solid fa-chevron-right"></i>
              </a>
              <a href="#" class="settings-nav-item">
                <i class="fa-solid fa-file-shield"></i>
                <span>Log Aktivitas</span>
                <i class="fa-solid fa-chevron-right"></i>
              </a>
            </nav>
          </div>

          <!-- Info Akun -->
          <div class="card">
            <div class="card-header">
              <div>
                <h3>Info Akun</h3>
                <p class="subtitle">Ringkasan status akun Anda</p>
              </div>
            </div>

            <div class="summary-item">
              <span class="summary-label">Role</span>
              <span class="summary-value">Super Admin</span>
            </div>
            <div class="summary-item">
              <span class="summary-label">ID Admin</span>
              <span class="summary-value">ADM-0001</span>
            </div>
            <div class="summary-item">
              <span class="summary-label">Login Terakhir</span>
              <span class="summary-value">Hari ini, 06:42</span>
            </div>
            <div class="summary-item">
              <span class="summary-label">Status 2FA</span>
              <span class="summary-value text-active">Aktif</span>
            </div>
            <div class="summary-item">
              <span class="summary-label">Paket</span>
              <span class="summary-value">Enterprise</span>
            </div>
          </div>

          <!-- Butuh Bantuan -->
          <div class="card">
            <div class="card-header">
              <div>
                <h3>Butuh Bantuan?</h3>
                <p class="subtitle">Panduan pengaturan akun</p>
              </div>
            </div>

            <div class="activity-list">
              <div class="activity-item">
                <div class="user-avatar-tag bg-blue-light"><i class="fa-solid fa-book"></i></div>
                <div class="activity-content">
                  <a href="#">Panduan profil & keamanan</a>
                </div>
              </div>

              <div class="activity-item">
                <div class="user-avatar-tag bg-green-light"><i class="fa-solid fa-circle-question"></i></div>
                <div class="activity-content">
                  <a href="#">FAQ — Pengaturan akun</a>
                </div>
              </div>

              <div class="activity-item">
                <div class="user-avatar-tag bg-purple-light"><i class="fa-solid fa-headset"></i></div>
                <div class="activity-content">
                  <a href="#">Hubungi tim support</a>
                </div>
              </div>
            </div>
          </div>

        </div>
      </div>

    </div>
  </main>
</body>
</html>