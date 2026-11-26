<?php
require_once __DIR__ . '/../includes/config.php';
wajibAdmin('../');
$aktif = 'pengguna';

// semua pengguna dari tabel tb_users + statistik (XP) + aktivitas terakhir dari tb_xp_log
$warna = ['purple-bg', 'green-bg', 'orange-bg', 'blue-bg'];
$rows = qAll("SELECT u.*, s.xp, s.streak, s.akurasi,
                (SELECT MAX(x.tanggal) FROM tb_xp_log x WHERE x.id_user = u.id_user) AS terakhir_aktif
              FROM tb_users u LEFT JOIN tb_statistik_user s ON s.id_user = u.id_user
              ORDER BY u.id_user DESC");
$semuaPengguna = [];
foreach ($rows as $i => $usr) {
    $admin = $usr['role'] === 'Admin';
    $aktifAkun = $usr['status'] === 'Aktif';
    $semuaPengguna[] = [
        'id' => (int)$usr['id_user'], 'inisial' => inisial($usr['nama']), 'warna' => $warna[$i % 4], 'nama' => $usr['nama'], 'email' => $usr['email'],
        'peran' => $usr['role'], 'peran_warna' => $admin ? 'green' : 'purple',
        'status' => $usr['status'], 'status_warna' => $aktifAkun ? 'green' : 'red',
        'terakhir' => $usr['terakhir_aktif'] ? tanggalIndo($usr['terakhir_aktif']) : 'Belum pernah belajar',
        'metrik' => $admin ? '@' . $usr['username'] : (int)$usr['xp'] . ' XP',
        'metrik_ket' => $admin ? ($usr['jabatan'] ?: 'Administrator') : 'Streak ' . (int)$usr['streak'] . ' hari • Akurasi ' . (int)round($usr['akurasi']) . '%',
    ];
}
$totalPengguna = count($rows);
$penggunaAktif = count(array_filter($rows, fn($r) => $r['status'] === 'Aktif'));
$penggunaNonaktif = $totalPengguna - $penggunaAktif;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Numa Admin Pusat — Manajemen Pengguna</title>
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
        <h2 style="font-size: 24px; font-weight: 800; color: var(--text-main);">Manajemen Pengguna</h2>
        <p class="subtitle" style="font-size: 14px;">Kelola siswa dan administrator platform Numa: tambah, ubah, dan hapus akun.</p>
      </div>

      <!-- Statistik Ringkas Pengguna -->
      <section class="stats-grid" style="grid-template-columns: repeat(3, 1fr);">
        <div class="stat-card">
          <div class="stat-header">
            <div class="stat-icon purple"><i class="fa-solid fa-users"></i></div>
          </div>
          <div class="stat-number"><?= $totalPengguna ?></div>
          <div class="stat-desc"><strong>Total Pengguna</strong></div>
        </div>
        <div class="stat-card">
          <div class="stat-header">
            <div class="stat-icon green"><i class="fa-solid fa-user-check"></i></div>
          </div>
          <div class="stat-number"><?= $penggunaAktif ?></div>
          <div class="stat-desc"><strong>Pengguna Aktif</strong></div>
        </div>
        <div class="stat-card">
          <div class="stat-header">
            <div class="stat-icon orange"><i class="fa-solid fa-user-clock"></i></div>
          </div>
          <div class="stat-number"><?= $penggunaNonaktif ?></div>
          <div class="stat-desc"><strong>Tidak Aktif</strong></div>
        </div>
      </section>

      <!-- Tabel Pengguna -->
      <section class="card table-card">
        <div class="card-header">
          <div>
            <h3>Daftar Pengguna</h3>
            <p class="subtitle">Menampilkan seluruh pengguna yang terdaftar di platform.</p>
          </div>
          <div class="header-actions">
            <a href="laporan-unduh.php?cepat=pengguna" class="btn btn-outline"><i class="fa-solid fa-download"></i> Ekspor Data</a>
            <a href="admin-tambah-pengguna.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Tambah Pengguna</a>
          </div>
        </div>

        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>PENGGUNA</th>
                <th>PERAN</th>
                <th>STATUS</th>
                <th>TERAKHIR AKTIF</th>
                <th>PROGRES</th>
                <th class="text-right">TINDAKAN</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($semuaPengguna as $p): ?>
              <tr>
                <td>
                  <div class="user-profile-cell">
                    <div class="avatar-circle <?= e($p['warna']) ?>"><?= e($p['inisial']) ?></div>
                    <div>
                      <div class="user-name"><?= e($p['nama']) ?></div>
                      <div class="user-email"><?= e($p['email']) ?></div>
                    </div>
                  </div>
                </td>
                <td><span class="badge-status <?= e($p['peran_warna']) ?>"><?= e($p['peran']) ?></span></td>
                <td><span class="badge-status <?= e($p['status_warna']) ?>"><?= e($p['status']) ?></span></td>
                <td><?= e($p['terakhir']) ?></td>
                <td>
                  <strong><?= e($p['metrik']) ?></strong>
                  <div class="sub-text"><?= e($p['metrik_ket']) ?></div>
                </td>
                <td class="text-right">
                  <a href="admin-edit-pengguna.php?id=<?= (int)$p['id'] ?>" class="btn-table"><i class="fa-solid fa-pen"></i> Edit</a>
                  <a href="admin-hapus-pengguna.php?id=<?= (int)$p['id'] ?>" class="btn-table" style="color: #dc2626;"><i class="fa-solid fa-trash"></i> Hapus</a>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="table-footer">
          <span class="table-info">Menampilkan <?= $totalPengguna ?> dari <?= $totalPengguna ?> pengguna</span>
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