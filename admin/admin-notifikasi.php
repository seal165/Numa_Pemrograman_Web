<?php
require_once __DIR__ . '/../includes/config.php';
wajibAdmin('../');
$aktif = 'notifikasi';
$idAdmin = (int)user()['id'];

// tandai semua notifikasi sudah dibaca
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'baca_semua') {
    qExec('UPDATE tb_notifikasi SET sudah_dibaca = 1 WHERE id_user = ?', [$idAdmin]);
    setFlash('sukses', 'Semua notifikasi ditandai sudah dibaca.');
    redirect('admin-notifikasi.php');
}

$filter = $_GET['f'] ?? 'semua';
$jenisValid = ['Laporan', 'Pengguna', 'Kursus', 'Sistem'];
$sql = 'SELECT * FROM tb_notifikasi WHERE id_user = ?';
$param = [$idAdmin];
if ($filter === 'belum') {
    $sql .= ' AND sudah_dibaca = 0';
} elseif (in_array($filter, $jenisValid, true)) {
    $sql .= ' AND jenis = ?';
    $param[] = $filter;
} else {
    $filter = 'semua';
}
$daftarNotif = qAll($sql . ' ORDER BY waktu DESC, id_notifikasi DESC', $param);
$totalNotif = (int)qVal('SELECT COUNT(*) FROM tb_notifikasi WHERE id_user = ?', [$idAdmin], 0);
$belumDibaca = (int)qVal('SELECT COUNT(*) FROM tb_notifikasi WHERE id_user = ? AND sudah_dibaca = 0', [$idAdmin], 0);
$jmlLaporan = (int)qVal("SELECT COUNT(*) FROM tb_notifikasi WHERE id_user = ? AND jenis = 'Laporan'", [$idAdmin], 0);
$hiasan = [
    'Laporan'  => ['fa-triangle-exclamation', 'bg-red-light', 'red'],
    'Pengguna' => ['fa-user-clock', 'bg-orange-light', 'orange'],
    'Kursus'   => ['fa-book', 'bg-blue-light', 'blue'],
    'Sistem'   => ['fa-server', 'bg-green-light', 'green'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Numa Admin Pusat — Notifikasi</title>
  <link rel="stylesheet" href="../css/style-admin.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

  <!-- Sidebar Navigasi Admin -->
  <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <!-- Main Content Wrapper -->
  <main class="admin-wrapper">
    <?php include __DIR__ . '/../includes/admin_topbar.php'; ?>

    <div class="dashboard-body">

      <!-- Judul Halaman -->
      <div style="margin-top: 8px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
          <h2 style="font-size: 24px; font-weight: 800; color: var(--text-main);">Notifikasi</h2>
          <p class="subtitle" style="font-size: 14px;">Pemberitahuan penting terkait pengguna, kursus, dan sistem.</p>
        </div>
        <div style="display: flex; gap: 12px;">
          <form method="post" action="admin-notifikasi.php" style="margin: 0;"><input type="hidden" name="aksi" value="baca_semua"><button type="submit" class="btn btn-outline"><i class="fa-solid fa-check-double"></i> Tandai Semua Dibaca</button></form>
          <a href="admin-data.php?t=notifikasi" class="btn btn-outline"><i class="fa-solid fa-sliders"></i> Kelola</a>
          <a href="admin-pengaturan-notifikasi.php">
            <button class="btn btn-primary"><i class="fa-solid fa-gear"></i> Pengaturan Notifikasi</button>
          </a>
        </div>
      </div>

      <!-- Statistik Notifikasi -->
      <section class="stats-grid">
        <div class="stat-card">
          <div class="stat-header">
            <div class="stat-icon purple"><i class="fa-solid fa-bell"></i></div>
          </div>
          <div class="stat-number"><?= $totalNotif ?></div>
          <div class="stat-desc"><strong>Total Notifikasi</strong></div>
          <div class="stat-sub">7 hari terakhir</div>
        </div>

        <div class="stat-card">
          <div class="stat-header">
            <div class="stat-icon red"><i class="fa-solid fa-circle-exclamation"></i></div>
            <span class="badge-growth red" style="background: var(--red-light); color: var(--red-dark);">Baru</span>
          </div>
          <div class="stat-number"><?= $belumDibaca ?></div>
          <div class="stat-desc"><strong>Belum Dibaca</strong></div>
          <div class="stat-sub">Perlu tindakan segera</div>
        </div>

        <div class="stat-card">
          <div class="stat-header">
            <div class="stat-icon orange"><i class="fa-solid fa-triangle-exclamation"></i></div>
          </div>
          <div class="stat-number"><?= $jmlLaporan ?></div>
          <div class="stat-desc"><strong>Laporan Konten</strong></div>
          <div class="stat-sub">Dari pengguna</div>
        </div>

        <div class="stat-card">
          <div class="stat-header">
            <div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div>
          </div>
          <div class="stat-number"><?= $totalNotif - $belumDibaca ?></div>
          <div class="stat-desc"><strong>Sudah Dibaca</strong></div>
          <div class="stat-sub">Arsip notifikasi</div>
        </div>
      </section>

      <!-- Filter Tab -->
      <section class="card" style="padding: 16px 24px;">
        <div style="display: flex; gap: 12px; flex-wrap: wrap;">
          <a href="admin-notifikasi.php" class="btn <?= $filter === 'semua' ? 'btn-primary' : 'btn-outline' ?>" style="text-decoration: none;"><i class="fa-solid fa-inbox"></i> Semua</a>
          <a href="admin-notifikasi.php?f=belum" class="btn <?= $filter === 'belum' ? 'btn-primary' : 'btn-outline' ?>" style="text-decoration: none;"><i class="fa-solid fa-bell"></i> Belum Dibaca</a>
          <a href="admin-notifikasi.php?f=Laporan" class="btn <?= $filter === 'Laporan' ? 'btn-primary' : 'btn-outline' ?>" style="text-decoration: none;"><i class="fa-solid fa-triangle-exclamation"></i> Laporan</a>
          <a href="admin-notifikasi.php?f=Pengguna" class="btn <?= $filter === 'Pengguna' ? 'btn-primary' : 'btn-outline' ?>" style="text-decoration: none;"><i class="fa-solid fa-user-check"></i> Pengguna</a>
          <a href="admin-notifikasi.php?f=Kursus" class="btn <?= $filter === 'Kursus' ? 'btn-primary' : 'btn-outline' ?>" style="text-decoration: none;"><i class="fa-solid fa-book"></i> Kursus</a>
          <a href="admin-notifikasi.php?f=Sistem" class="btn <?= $filter === 'Sistem' ? 'btn-primary' : 'btn-outline' ?>" style="text-decoration: none;"><i class="fa-solid fa-gear"></i> Sistem</a>
        </div>
      </section>

      <!-- Daftar Notifikasi -->
      <div class="grid-2-col" style="grid-template-columns: 2fr 1fr;">

        <!-- Kolom Kiri: Daftar Notifikasi -->
        <div class="card">
          <div class="card-header">
            <h3>Terbaru</h3>
            <form method="post" action="admin-notifikasi.php" style="margin: 0;"><input type="hidden" name="aksi" value="baca_semua"><button type="submit" class="btn-link" style="background: none; border: 0; cursor: pointer; font: inherit;">Tandai semua dibaca</button></form>
          </div>

          <div class="activity-list">
            <?php foreach ($daftarNotif as $n): [$ikon, $bg, $wTag] = $hiasan[$n['jenis']] ?? ['fa-bell', 'bg-purple-light', 'purple']; $baru = (int)$n['sudah_dibaca'] === 0; ?>
            <div class="activity-item" style="<?= $baru ? 'background: #f8fafc; border-left: 4px solid var(--primary-color); ' : '' ?>padding: 14px; border-radius: 12px;">
              <div class="user-avatar-tag <?= $bg ?>"><i class="fa-solid <?= $ikon ?>"></i></div>
              <div class="activity-content">
                <strong><?= e($n['judul']) ?></strong>
                <div class="sub-text" style="margin-top: 4px;"><?= e(tanggalIndo($n['waktu'])) ?> &bull; <?= e($n['jenis']) ?></div>
              </div>
              <span class="time-tag <?= $baru ? $wTag : 'green' ?>"><?= $baru ? 'Baru' : 'Dibaca' ?></span>
            </div>
            <?php endforeach; ?>
            <?php if (!$daftarNotif): ?><p style="text-align: center; color: var(--text-muted); padding: 20px;">Tidak ada notifikasi.</p><?php endif; ?>
          </div>

          <div class="table-footer">
            <span class="table-info">Menampilkan <?= count($daftarNotif) ?> dari <?= $totalNotif ?> notifikasi</span>
            <div class="pagination">
              <button class="btn-page"><i class="fa-solid fa-chevron-left"></i></button>
              <button class="btn-page active">1</button>
              <button class="btn-page">2</button>
              <button class="btn-page"><i class="fa-solid fa-chevron-right"></i></button>
            </div>
          </div>
        </div>

        <!-- Kolom Kanan: Sidebar Notifikasi -->
        <div style="display: flex; flex-direction: column; gap: 24px;">

          <!-- Kategori Notifikasi -->
          <div class="card">
            <div class="card-header">
              <h3>Kategori</h3>
            </div>

            <div class="course-list">
              <div class="course-item">
                <div class="course-icon bg-red"><i class="fa-solid fa-triangle-exclamation"></i></div>
                <div class="course-info">
                  <div class="course-top">
                    <h4>Laporan Konten</h4>
                    <span class="course-percent">3</span>
                  </div>
                  <div class="progress-bar-sm"><div class="fill red" style="width: 30%; background: #ef4444;"></div></div>
                </div>
              </div>

              <div class="course-item">
                <div class="course-icon bg-purple"><i class="fa-solid fa-user-check"></i></div>
                <div class="course-info">
                  <div class="course-top">
                    <h4>Pengguna</h4>
                    <span class="course-percent">4</span>
                  </div>
                  <div class="progress-bar-sm"><div class="fill purple" style="width: 40%;"></div></div>
                </div>
              </div>

              <div class="course-item">
                <div class="course-icon bg-green"><i class="fa-solid fa-book"></i></div>
                <div class="course-info">
                  <div class="course-top">
                    <h4>Kursus</h4>
                    <span class="course-percent">3</span>
                  </div>
                  <div class="progress-bar-sm"><div class="fill green" style="width: 30%;"></div></div>
                </div>
              </div>

              <div class="course-item">
                <div class="course-icon bg-blue"><i class="fa-solid fa-gear"></i></div>
                <div class="course-info">
                  <div class="course-top">
                    <h4>Sistem</h4>
                    <span class="course-percent">2</span>
                  </div>
                  <div class="progress-bar-sm"><div class="fill blue" style="width: 20%;"></div></div>
                </div>
              </div>
            </div>
          </div>

          <!-- Prioritas Tindakan -->
          <div class="card">
            <div class="card-header">
              <div>
                <h3>Perlu Tindakan</h3>
                <p class="subtitle">Notifikasi dengan prioritas tinggi</p>
              </div>
            </div>

            <div class="activity-list">
              <div class="activity-item">
                <div class="user-avatar-tag bg-red-light"><i class="fa-solid fa-fire"></i></div>
                <div class="activity-content">
                  <strong>3 laporan konten</strong> menunggu tinjauan.
                </div>
              </div>

              <div class="activity-item">
                <div class="user-avatar-tag bg-orange-light"><i class="fa-solid fa-user-clock"></i></div>
                <div class="activity-content">
                  <strong>12 pengguna</strong> tidak aktif >14 hari.
                </div>
              </div>

              <div class="activity-item">
                <div class="user-avatar-tag bg-purple-light"><i class="fa-solid fa-clipboard-check"></i></div>
                <div class="activity-content">
                  <strong>18 materi</strong> perlu ditinjau ulang.
                </div>
              </div>
            </div>

            <div class="alert-box orange-alert" style="margin-top: 16px;">
              <i class="fa-regular fa-lightbulb"></i>
              <span>Tinjau laporan konten dalam 24 jam untuk menjaga kualitas.</span>
            </div>
          </div>

          <!-- Preferensi Notifikasi -->
          <div class="card">
            <div class="card-header">
              <h3>Preferensi Cepat</h3>
            </div>

            <div class="metrics-list">
              <div class="metric-item">
                <div class="metric-label">
                  <span>Email Notifikasi</span>
                  <strong style="color: #10b981;"><i class="fa-solid fa-circle-check"></i> Aktif</strong>
                </div>
              </div>

              <div class="metric-item">
                <div class="metric-label">
                  <span>Push Notifikasi</span>
                  <strong style="color: #10b981;"><i class="fa-solid fa-circle-check"></i> Aktif</strong>
                </div>
              </div>

              <div class="metric-item">
                <div class="metric-label">
                  <span>Ringkasan Harian</span>
                  <strong style="color: var(--text-muted);"><i class="fa-solid fa-circle-xmark"></i> Nonaktif</strong>
                </div>
              </div>
            </div>

            <a href="#" class="btn btn-outline" style="width: 100%; justify-content: center; margin-top: 8px;">
              <i class="fa-solid fa-gear"></i> Kelola Preferensi
            </a>
          </div>

        </div>
      </div>

    </div>
  </main>
</body>
</html>