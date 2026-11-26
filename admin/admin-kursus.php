<?php
require_once __DIR__ . '/../includes/config.php';
wajibAdmin('../');
$aktif = 'kursus';

// Daftar kursus dari tb_kursus (READ). Tambah/ubah/hapus ada di kursus-proses.php.
$daftarKursus = [];
foreach (qAll("SELECT k.*,
                 (SELECT COUNT(*) FROM tb_materi m WHERE m.id_kursus = k.id_kursus) AS materi,
                 (SELECT COUNT(DISTINCT ss.id_user) FROM tb_sesi_kuis ss JOIN tb_kuis q ON q.id_kuis = ss.id_kuis WHERE q.id_kursus = k.id_kursus) AS siswa,
                 (SELECT COUNT(*) FROM tb_soal s JOIN tb_kuis q2 ON q2.id_kuis = s.id_kuis WHERE q2.id_kursus = k.id_kursus) AS soal
               FROM tb_kursus k ORDER BY k.id_kursus") as $k) {
    $daftarKursus[] = $k;
}
$totalKursus = count($daftarKursus);
$kursusPublish = count(array_filter($daftarKursus, fn($k) => $k['status'] === 'Publish'));
$totalMateri = (int)qVal('SELECT COUNT(*) FROM tb_materi', [], 0);
$totalSoal = (int)qVal('SELECT COUNT(*) FROM tb_soal', [], 0);
$totalSiswa = (int)qVal("SELECT COUNT(*) FROM tb_users WHERE role = 'Siswa'", [], 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Numa Admin Pusat — Kursus & Materi</title>
  <link rel="stylesheet" href="../css/style-admin.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

  <!-- Sidebar Navigasi Admin -->
  <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <!-- Main Content Wrapper -->
  <main class="admin-wrapper">

    <!-- Top Header -->
    <?php include __DIR__ . '/../includes/admin_topbar.php'; ?>

    <!-- Dashboard Body -->
    <div class="dashboard-body">

      <!-- Judul Halaman -->
      <div style="margin-top: 8px; margin-bottom: 8px;">
        <h2 style="font-size: 24px; font-weight: 800; color: var(--text-main);">Kursus & Materi</h2>
        <p class="subtitle" style="font-size: 14px;">Kelola kurikulum dan modul pembelajaran: tambah, ubah, dan hapus kursus.</p>
      </div>

      <!-- Statistik Ringkas Kursus (Menggunakan 4 kolom bawaan CSS) -->
      <section class="stats-grid">
        <div class="stat-card">
          <div class="stat-header">
            <div class="stat-icon purple"><i class="fa-solid fa-book-open"></i></div>
            <span class="badge-growth purple"><?= $kursusPublish ?> Publish</span>
          </div>
          <div class="stat-number"><?= $totalKursus ?></div>
          <div class="stat-desc"><strong>Total Kursus</strong></div>
          <div class="stat-sub"><?= $totalKursus - $kursusPublish ?> kursus masih Draft</div>
        </div>

        <div class="stat-card">
          <div class="stat-header">
            <div class="stat-icon blue"><i class="fa-solid fa-file-lines"></i></div>
            <span class="badge-growth blue">Terdata</span>
          </div>
          <div class="stat-number"><?= $totalMateri ?></div>
          <div class="stat-desc"><strong>Total Materi</strong></div>
          <div class="stat-sub">Modul & kuis interaktif</div>
        </div>

        <div class="stat-card">
          <div class="stat-header">
            <div class="stat-icon green"><i class="fa-solid fa-users"></i></div>
            <span class="badge-growth green">Aktif</span>
          </div>
          <div class="stat-number"><?= $totalSiswa ?></div>
          <div class="stat-desc"><strong>Siswa Terdaftar</strong></div>
          <div class="stat-sub">Di seluruh kursus</div>
        </div>

        <div class="stat-card">
          <div class="stat-header">
            <div class="stat-icon orange"><i class="fa-solid fa-circle-question"></i></div>
            <span class="badge-growth orange">Bank soal</span>
          </div>
          <div class="stat-number"><?= $totalSoal ?></div>
          <div class="stat-desc"><strong>Total Soal</strong></div>
          <div class="stat-sub">Tersimpan di tb_soal</div>
        </div>
      </section>

      <!-- Tabel Kursus -->
      <section class="card table-card">
        <div class="card-header">
          <div>
            <h3>Daftar Kursus</h3>
            <p class="subtitle">Menampilkan seluruh kursus yang tersedia di platform.</p>
          </div>
          <div class="header-actions">
            <a href="admin-data.php" class="btn btn-outline"><i class="fa-solid fa-sliders"></i> Kelola Data</a>
            <a href="admin-tambah-kursus.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Tambah Kursus</a>
          </div>
        </div>

        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>NAMA KURSUS</th>
                <th>KATEGORI</th>
                <th>MATERI</th>
                <th>SISWA</th>
                <th>STATUS</th>
                <th class="text-right">TINDAKAN</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($daftarKursus as $k): $warna = preg_match('/^#[0-9A-Fa-f]{6}$/', (string)$k['warna']) ? $k['warna'] : '#7C3AED'; ?>
              <tr>
                <td>
                  <div class="user-profile-cell">
                    <?php if (!empty($k['thumbnail']) && is_file(KURSUS_UPLOAD_DIR . '/' . basename($k['thumbnail']))): ?>
                    <img src="../<?= e(KURSUS_UPLOAD_URL . $k['thumbnail']) ?>" alt="" style="width: 44px; height: 44px; border-radius: 12px; object-fit: cover;">
                    <?php else: ?>
                    <div class="avatar-circle" style="background: <?= e($warna) ?>22; color: <?= e($warna) ?>;"><i class="fa-solid <?= e(str_replace('fa-solid ', '', (string)$k['ikon'])) ?>"></i></div>
                    <?php endif; ?>
                    <div>
                      <div class="user-name"><?= e($k['nama']) ?></div>
                      <div class="user-email"><?= e($k['tingkat']) ?> &bull; <?= (int)$k['soal'] ?> soal</div>
                    </div>
                  </div>
                </td>
                <td><span class="badge-status purple"><?= e($k['kategori']) ?></span></td>
                <td><strong><?= (int)$k['materi'] ?></strong> <span class="sub-text">Materi</span></td>
                <td><strong><?= (int)$k['siswa'] ?></strong> <span class="sub-text">Siswa</span></td>
                <td><span class="badge-status <?= $k['status'] === 'Publish' ? 'green' : 'orange' ?>"><?= e($k['status']) ?></span></td>
                <td class="text-right">
                  <a href="admin-kelola-soal.php?id=<?= (int)$k['id_kursus'] ?>" class="btn-table"><i class="fa-solid fa-eye"></i> Lihat Soal</a>
                  <a href="admin-edit-kursus.php?id=<?= (int)$k['id_kursus'] ?>" class="btn-table"><i class="fa-solid fa-pen"></i> Edit</a>
                  <a href="admin-hapus-kursus.php?id=<?= (int)$k['id_kursus'] ?>" class="btn-table" style="color: #dc2626;"><i class="fa-solid fa-trash"></i> Hapus</a>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (!$daftarKursus): ?><tr><td colspan="6" style="text-align:center; padding:24px;">Belum ada kursus.</td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="table-footer">
          <span class="table-info">Menampilkan <?= $totalKursus ?> dari <?= $totalKursus ?> kursus</span>
          <div class="pagination">
            <button class="btn-page"><i class="fa-solid fa-chevron-left"></i></button>
            <button class="btn-page active">1</button>
            <button class="btn-page">2</button>
            <button class="btn-page">3</button>
            <button class="btn-page">...</button>
            <button class="btn-page"><i class="fa-solid fa-chevron-right"></i></button>
          </div>
        </div>
      </section>

    </div>
  </main>

</body>
</html>