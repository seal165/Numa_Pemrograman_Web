<?php
require_once __DIR__ . '/../includes/config.php';
wajibAdmin('../');
$aktif = 'kursus';
$idKursus = (int)($_GET['id'] ?? 0);
$kursus = qRow('SELECT * FROM tb_kursus WHERE id_kursus = ?', [$idKursus]);
if (!$kursus) {
    setFlash('error', 'Kursus yang mau dihapus tidak ditemukan.');
    redirect('admin-kursus.php');
}
// hitung data yang ikut terhapus supaya admin sadar dampaknya
$jmlMateri = (int)qVal('SELECT COUNT(*) FROM tb_materi WHERE id_kursus = ?', [$idKursus], 0);
$jmlKuis = (int)qVal('SELECT COUNT(*) FROM tb_kuis WHERE id_kursus = ?', [$idKursus], 0);
$jmlSoal = (int)qVal('SELECT COUNT(*) FROM tb_soal s JOIN tb_kuis q ON q.id_kuis = s.id_kuis WHERE q.id_kursus = ?', [$idKursus], 0);
$jmlKartu = (int)qVal('SELECT COUNT(*) FROM tb_flashcard WHERE id_kursus = ?', [$idKursus], 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Numa Admin Pusat — Tambah Kursus</title>
  <link rel="stylesheet" href="../css/style-admin.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- Style khusus untuk elemen Form (Hanya berlaku di halaman ini) -->
  <style>
    .form-card { padding: 32px; }
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px; }
    .form-group { display: flex; flex-direction: column; margin-bottom: 24px; }
    .form-group label { font-size: 13px; font-weight: 700; color: var(--text-main); margin-bottom: 8px; }
    .form-control {
      width: 100%; padding: 12px 16px; border: 1px solid var(--border-color);
      border-radius: 8px; font-family: inherit; font-size: 14px; color: var(--text-main);
      background: white; outline: none; transition: all 0.2s ease;
    }
    .form-control:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(91, 76, 230, 0.1); }
    .form-control::placeholder { color: #94a3b8; }
    textarea.form-control { resize: vertical; min-height: 120px; }
    .form-actions { display: flex; justify-content: flex-end; gap: 12px; border-top: 1px solid var(--border-color); padding-top: 24px; margin-top: 8px; }
    @media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } .form-card { padding: 20px; } }
  </style>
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
      <div style="margin-top: 8px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center;">
        <div>
          <h2 style="font-size: 24px; font-weight: 800; color: var(--text-main);">Hapus Kursus</h2>
          <p class="subtitle" style="font-size: 14px;">Konfirmasi dulu sebelum menghapus.</p>
        </div>
        <a href="admin-kursus.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
      </div>

      <section class="card form-card" style="max-width: 640px;">
        <h3 style="font-size: 18px; font-weight: 800; margin-bottom: 8px;">Ingin menghapus kursus ini?</h3>
        <p style="font-size: 15px; font-weight: 700; margin-bottom: 4px;"><?= e($kursus['nama']) ?></p>
        <p class="subtitle" style="margin-bottom: 16px;"><?= e($kursus['kategori']) ?> &bull; <?= e($kursus['tingkat']) ?> &bull; <?= e($kursus['status']) ?></p>

        <div class="alert-form" style="margin-bottom: 20px;">
          <b>Data berikut ikut terhapus permanen:</b>
          <ul>
            <li><?= $jmlMateri ?> materi</li>
            <li><?= $jmlKuis ?> kuis dengan <?= $jmlSoal ?> soal</li>
            <li><?= $jmlKartu ?> kartu flashcard</li>
            <li>Progres belajar siswa pada materi dan kuis tersebut</li>
          </ul>
        </div>

        <form action="kursus-proses.php" method="POST" style="display: flex; gap: 12px;">
          <?= csrfField() ?>
          <input type="hidden" name="id" value="<?= (int)$idKursus ?>">
          <button type="submit" name="hapus" class="btn btn-primary" style="background: #dc2626;"><i class="fa-solid fa-trash"></i> Ya, Hapus</button>
          <a href="admin-kursus.php" class="btn btn-outline">Tidak, Batal</a>
        </form>
      </section>
    </div>
  </main>
</body>
</html>
