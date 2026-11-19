<?php
require_once __DIR__ . '/../includes/config.php';
wajibAdmin('../');
$aktif = 'kursus';

// Mode LIHAT SAJA: menampilkan kuis & soal dari database. Simpan/tambah/hapus soal menyusul di tahap CRUD.
$idKursus = (int)($_GET['id'] ?? 0);
$kursus = qRow('SELECT * FROM tb_kursus WHERE id_kursus = ?', [$idKursus]);
if (!$kursus) {
    setFlash('error', 'Kursus tidak ditemukan.');
    redirect('admin-kursus.php');
}
$daftarKuis = qAll('SELECT q.*, m.judul AS judul_materi, (SELECT COUNT(*) FROM tb_soal s WHERE s.id_kuis = q.id_kuis) AS jml_soal
                    FROM tb_kuis q LEFT JOIN tb_materi m ON m.id_materi = q.id_materi
                    WHERE q.id_kursus = ? ORDER BY q.id_kuis', [$idKursus]);
$idKuis = (int)($_GET['kuis'] ?? 0);
$kuis = null;
foreach ($daftarKuis as $q) {
    if ((int)$q['id_kuis'] === $idKuis) {
        $kuis = $q;
    }
}
if (!$kuis && $daftarKuis) {
    $kuis = $daftarKuis[0];
}
$soal = $kuis ? lengkapiOpsi(qAll('SELECT id_soal, pertanyaan, pembahasan FROM tb_soal WHERE id_kuis = ? ORDER BY id_soal', [(int)$kuis['id_kuis']])) : [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Numa Admin Pusat — Kelola Soal Kuis</title>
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
      <!-- Judul & Breadcrumb -->
      <div style="margin-top: 8px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
          <h2 style="font-size: 24px; font-weight: 800; color: var(--text-main);">Soal Kuis</h2>
          <p class="subtitle" style="font-size: 14px;"><?= e($kursus['nama']) ?><?= $kuis ? ' • ' . e($kuis['judul']) : '' ?></p>
        </div>
        <div style="display: flex; gap: 12px;">
          <a href="admin-kursus.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
        </div>
      </div>

      <div class="flash flash-info" style="margin: 0;">Mode lihat saja: menambah, mengubah, dan menghapus soal akan tersedia di tahap CRUD berikutnya.</div>

      <?php if (count($daftarKuis) > 1): ?>
      <section class="card" style="padding: 14px 20px; display: flex; gap: 8px; flex-wrap: wrap;">
        <?php foreach ($daftarKuis as $q): $pilih = $kuis && (int)$q['id_kuis'] === (int)$kuis['id_kuis']; ?>
        <a href="admin-kelola-soal.php?id=<?= $idKursus ?>&kuis=<?= (int)$q['id_kuis'] ?>" class="btn <?= $pilih ? 'btn-primary' : 'btn-outline' ?>" style="text-decoration: none;"><?= e($q['judul']) ?></a>
        <?php endforeach; ?>
      </section>
      <?php endif; ?>

      <?php if (!$kuis): ?>
      <section class="card" style="padding: 28px; text-align: center; color: var(--text-muted);">Kursus ini belum memiliki kuis.</section>
      <?php else: ?>

      <!-- Info Kuis -->
      <section class="card" style="padding: 20px;">
        <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
          <div class="stat-icon purple"><i class="fa-solid fa-clipboard-question"></i></div>
          <div style="flex: 1;">
            <h3 style="font-size: 16px; font-weight: 700;"><?= e($kuis['judul']) ?></h3>
            <p class="subtitle">Total <?= (int)$kuis['jml_soal'] ?> soal • Durasi <?= (int)$kuis['durasi_menit'] ?> menit • Nilai kelulusan <?= (int)$kuis['nilai_lulus'] ?>%<?= $kuis['judul_materi'] ? ' • Materi: ' . e($kuis['judul_materi']) : '' ?></p>
          </div>
          <span class="badge-status <?= $kuis['status'] === 'Aktif' ? 'green' : 'orange' ?>"><?= e($kuis['status']) ?></span>
        </div>
      </section>

      <!-- Daftar Soal (hanya baca) -->
      <section class="card form-card">
        <?php foreach ($soal as $i => $s): ?>
        <div class="soal-card">
          <div class="soal-header">
            <div style="display: flex; align-items: center; gap: 12px;">
              <span class="soal-number"><?= $i + 1 ?></span>
              <strong style="font-size: 14px;">Soal Pilihan Ganda</strong>
            </div>
          </div>

          <div class="form-group" style="margin-bottom: 12px;">
            <label>Pertanyaan</label>
            <textarea class="form-control" readonly><?= e($s['pertanyaan']) ?></textarea>
          </div>

          <label style="font-size: 13px; font-weight: 700; color: var(--text-main); display: block; margin-bottom: 8px;">Pilihan Jawaban</label>
          <div class="opsi-list">
            <?php foreach ($s['opsi'] as $o): ?>
            <div class="opsi-item<?= (int)$o['is_benar'] === 1 ? ' correct' : '' ?>">
              <input type="radio" disabled <?= (int)$o['is_benar'] === 1 ? 'checked' : '' ?>>
              <span class="label-abjad"><?= e($o['label']) ?></span>
              <input type="text" value="<?= e($o['teks']) ?>" readonly>
            </div>
            <?php endforeach; ?>
          </div>

          <div class="tips-box">
            <div class="tips-header">
              <i class="fa-regular fa-lightbulb"></i>
              <span>Tips & Pembahasan Jawaban</span>
            </div>
            <textarea readonly><?= e($s['pembahasan']) ?></textarea>
          </div>
        </div>
        <?php endforeach; ?>
        <?php if (!$soal): ?><p style="text-align: center; color: var(--text-muted); padding: 20px;">Belum ada soal pada kuis ini.</p><?php endif; ?>
      </section>

      <?php endif; ?>
    </div>
  </main>
</body>
</html>
