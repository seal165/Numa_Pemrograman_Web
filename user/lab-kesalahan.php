<?php
require_once __DIR__ . '/../includes/config.php';
wajibLogin('../');
$aktif = 'lab';
$base = '../';
$u = user();
$idUser = (int)$u['id'];
$jenisFilter = trim($_GET['jenis'] ?? '');

// ---- verifikasi perbaikan (POST): siswa memilih jawaban yang benar ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'verifikasi') {
    [$ok, $pesan] = verifikasiRemedial($idUser, (int)($_POST['id_kesalahan'] ?? 0), (int)($_POST['id_opsi'] ?? 0));
    setFlash($ok ? 'sukses' : 'error', $pesan);
    $kembali = $ok ? '' : '?id=' . (int)($_POST['id_kesalahan'] ?? 0);       // kalau salah, tetap di soal yang sama
    redirect('lab-kesalahan.php' . $kembali);
}

// ---- semua kesalahan milik siswa ini ----
$semua = qAll("SELECT kes.*, s.pertanyaan, s.pembahasan, q.judul AS judul_kuis, k.nama AS nama_kursus
               FROM tb_kesalahan kes
               JOIN tb_soal s ON s.id_soal = kes.id_soal
               JOIN tb_kuis q ON q.id_kuis = s.id_kuis
               JOIN tb_kursus k ON k.id_kursus = q.id_kursus
               WHERE kes.id_user = ? ORDER BY kes.id_kesalahan DESC", [$idUser]);
$belum = array_values(array_filter($semua, fn($r) => $r['status_remedial'] !== 'Selesai'));
$jmlSelesai = count($semua) - count($belum);

// hitung per jenis kesalahan (untuk tombol filter)
$perJenis = [];
foreach ($belum as $r) {
    $j = $r['jenis_kesalahan'] ?: 'Lainnya';
    $perJenis[$j] = ($perJenis[$j] ?? 0) + 1;
}
$daftar = $jenisFilter === '' ? $belum : array_values(array_filter($belum, fn($r) => ($r['jenis_kesalahan'] ?: 'Lainnya') === $jenisFilter));

// kartu aktif: dari ?id=, kalau tidak ada pakai yang paling atas
$idAktif = (int)($_GET['id'] ?? 0);
$kartuAktif = null;
foreach ($daftar as $r) {
    if ((int)$r['id_kesalahan'] === $idAktif) {
        $kartuAktif = $r;
    }
}
if (!$kartuAktif && $daftar) {
    $kartuAktif = $daftar[0];
}
$opsiAktif = [];
if ($kartuAktif) {
    $tmp = lengkapiOpsi([['id_soal' => (int)$kartuAktif['id_soal']]]);
    $opsiAktif = $tmp[0]['opsi'] ?? [];
}

// ---- sidebar: titik lemah per kursus + tips ----
$statK = statistikKursus($idUser);
uasort($statK, fn($a, $b) => $a['persen'] <=> $b['persen']);
$stat = statUser();
$adaJawaban = (bool)$statK;
$rentan = $adaJawaban ? max(0, min(100, 100 - (int)round($stat['akurasi']))) : 0;
$tips = [
    'Ketelitian Tanda (+/-)'       => 'Berikan tanda kurung tambahan pada angka negatif seperti <code>(-3)</code> di kertas coretan agar tidak tertukar tanda minus dan kurang.',
    'Salah Perhitungan Aritmatika' => 'Tulis langkah hitungmu satu per satu dan periksa ulang hasil tiap langkah sebelum memilih jawaban.',
    'Keliru Konsep Rumus'          => 'Buka menu Flashcard untuk mengulang rumus terkait, lalu coba kerjakan soalnya lagi tanpa melihat pembahasan.',
    'Waktu Habis'                  => 'Kerjakan soal yang kamu yakin lebih dulu, lalu kembali ke soal sulit. Latihan rutin akan mempercepat hitunganmu.',
];
$jenisTerbanyak = $perJenis ? array_search(max($perJenis), $perJenis) : '';
$teksTips = $tips[$jenisTerbanyak] ?? 'Kerjakan kuis secara rutin. Soal yang salah akan otomatis tersimpan di sini untuk kamu perbaiki.';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Numa - Lab Kesalahan</title>
  <link rel="stylesheet" href="../css/style-user.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

  <!-- Top Navbar -->
  <?php include __DIR__ . '/../includes/user_navbar.php'; ?>

  <!-- Container Utama -->
  <main class="dashboard-container">

    <!-- Hero Banner Lab Kesalahan -->
    <section class="lab-hero-banner">
      <div class="lab-badge-tag">
        <span class="icon">🧬</span> DIAGNOSTIK ADAPTIF BERBASIS AI
      </div>
      <h1 class="lab-hero-title">Lab Kesalahan &amp; Diagnostik Pintar</h1>
      <p class="lab-hero-desc">
        Pahami letak kesalahanmu di kuis &amp; modul sebelumnya. Perbaiki untuk memulihkan hati dan raih kembali XP penuh!
        <?php if ($jmlSelesai > 0): ?><b>(<?= $jmlSelesai ?> soal sudah kamu perbaiki 🎉)</b><?php endif; ?>
      </p>

      <!-- Category Filter Pills -->
      <div class="filter-pills-row">
        <a class="filter-btn<?= $jenisFilter === '' ? ' active' : '' ?>" style="text-decoration: none;" href="lab-kesalahan.php">Semua <span class="badge-count navy"><?= count($belum) ?></span></a>
        <?php foreach ($perJenis as $jenis => $n): ?>
        <a class="filter-btn<?= $jenisFilter === $jenis ? ' active' : '' ?>" style="text-decoration: none;" href="lab-kesalahan.php?jenis=<?= urlencode($jenis) ?>"><?= e($jenis) ?> <span class="badge-count"><?= $n ?></span></a>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Main Content Layout -->
    <div class="lab-grid">

      <!-- Kolom Kiri: Daftar Soal & Remedial -->
      <section class="lab-main-section">

        <?php if (!$kartuAktif): ?>
        <div class="remedial-card active-item" style="text-align: center; padding: 40px 24px;">
          <div style="font-size: 2.4rem;">🎉</div>
          <h3 style="margin: 8px 0;">Tidak ada soal yang perlu dibenahi</h3>
          <p style="color: #64748b;">Soal yang kamu jawab salah di kuis akan muncul di sini. Yuk latihan lagi!</p>
          <a href="quiz.php" class="btn btn-verify" style="display: inline-flex; margin-top: 14px; text-decoration: none;">Mulai Kuis Kilat</a>
        </div>
        <?php else: ?>

        <!-- Active Remedial Card (Soal Utamakan Pembenahan) -->
        <div class="remedial-card active-item">

          <div class="card-top-bar">
            <div class="tag-group">
              <span class="tag-blue">⚡ <?= e($kartuAktif['judul_kuis']) ?></span>
              <span class="tag-orange-light"><?= e($kartuAktif['jenis_kesalahan'] ?: 'Perlu Dibenahi') ?></span>
            </div>
            <div class="potential-xp">
              <span class="star-icon">⭐</span> +<?= (int)$kartuAktif['xp_potensial'] ?> XP Potensial
            </div>
          </div>

          <div class="question-box">
            <span class="question-label">SOAL MATEMATIKA</span>
            <div class="question-math"><?= e($kartuAktif['pertanyaan']) ?></div>
          </div>

          <!-- Diagnostic Explanation Grid -->
          <div class="diagnostic-grid">
            <div class="wrong-answer-box">
              <div class="box-title text-red">
                <span class="icon-close">✕</span> JAWABAN KAMU SEBELUMNYA
              </div>
              <div class="wrong-val"><?= e($kartuAktif['jawaban_salah']) ?></div>
              <p class="wrong-desc"><?= e($kartuAktif['catatan']) ?></p>
            </div>

            <div class="solution-box">
              <div class="box-title text-purple">
                <span class="icon-bulb">💡</span> PENJELASAN KUNCI &amp; DIAGNOSTIK
              </div>
              <div class="solution-text">
                <?= $kartuAktif['pembahasan'] ? e($kartuAktif['pembahasan']) : 'Baca ulang soal dengan teliti, lalu pilih jawaban yang menurutmu paling tepat.' ?>
              </div>
            </div>
          </div>

          <!-- Verifikasi: pilih jawaban yang benar -->
          <form method="post" action="lab-kesalahan.php" class="verification-area">
            <input type="hidden" name="aksi" value="verifikasi">
            <input type="hidden" name="id_kesalahan" value="<?= (int)$kartuAktif['id_kesalahan'] ?>">
            <label class="input-label"><span class="icon-bars">☰</span> Pilih jawaban yang benar sekarang:</label>

            <div style="display: grid; gap: 8px; margin: 10px 0 14px;">
              <?php foreach ($opsiAktif as $o): ?>
              <label style="display: flex; gap: 10px; align-items: center; border: 2px solid #e2e8f0; border-radius: 12px; padding: 10px 14px; cursor: pointer; font-weight: 600;">
                <input type="radio" name="id_opsi" value="<?= (int)$o['id_opsi'] ?>" required>
                <span><?= e($o['label']) ?>. <?= e($o['teks']) ?></span>
              </label>
              <?php endforeach; ?>
            </div>

            <button type="submit" class="btn btn-verify">
              <span class="icon-check">✓</span> Verifikasi Perbaikan (+<?= (int)$kartuAktif['xp_potensial'] ?> XP)
            </button>
          </form>

        </div>

        <!-- Remedial Item lain (Mini) -->
        <?php foreach ($daftar as $r): if ((int)$r['id_kesalahan'] === (int)$kartuAktif['id_kesalahan']) { continue; } ?>
        <div class="remedial-card mini-item">
          <div class="mini-card-header">
            <div class="tag-group">
              <span class="tag-gray"><?= e($r['nama_kursus']) ?></span>
              <span class="tag-warning-text">⚠️ <?= e($r['jenis_kesalahan'] ?: 'Perlu Dibenahi') ?></span>
            </div>
            <span class="xp-tag">💎 +<?= (int)$r['xp_potensial'] ?> XP</span>
          </div>
          <div class="mini-question-title">
            <span class="muted">Soal Menunggu Remedial:</span>
            <h3><?= e($r['pertanyaan']) ?></h3>
          </div>
          <p class="mini-eval-note"><strong>Catatan Evaluasi:</strong> <?= e($r['catatan']) ?></p>
          <div class="mini-action-row">
            <a href="lab-kesalahan.php?id=<?= (int)$r['id_kesalahan'] ?><?= $jenisFilter !== '' ? '&jenis=' . urlencode($jenisFilter) : '' ?>" class="btn btn-retry" style="text-decoration: none;">
              Latih Ulang Soal Ini <span>❯</span>
            </a>
          </div>
        </div>
        <?php endforeach; ?>

        <?php endif; ?>

      </section>

      <!-- Kolom Kanan: Pola Titik Lemah & Tips AI -->
      <aside class="lab-sidebar">

        <!-- Pola Titik Lemah Donut Widget -->
        <div class="card weakpoint-card">
          <div class="card-title-row">
            <h3><span class="icon-donut">🍩</span> Pola Titik Lemah</h3>
            <span class="time-reset">Update Otomatis</span>
          </div>
          <p class="widget-desc">Algoritma kami mendeteksi materi yang memerlukan perhatian ekstra berdasarkan riwayat kuis:</p>

          <!-- Donut Chart -->
          <div class="donut-container">
            <div class="donut-chart" style="background: conic-gradient(#dc2626 0% <?= $rentan ?>%, #e2e8f0 <?= $rentan ?>% 100%);">
              <div class="donut-inner">
                <span class="percentage"><?= $rentan ?>%</span>
                <span class="status-label"><?= $adaJawaban ? ($rentan >= 40 ? 'RENTAN' : 'AMAN') : 'BELUM ADA DATA' ?></span>
              </div>
            </div>
          </div>

          <!-- Weakness Progress Bars (akurasi per kursus, dari yang terendah) -->
          <div class="weakness-list">
            <?php foreach ($statK as $s): $w = $s['persen'] < 70 ? 'red' : ($s['persen'] < 85 ? 'blue' : 'green'); ?>
            <div class="weakness-item">
              <div class="weakness-label">
                <span class="dot <?= $w ?>">●</span> <?= e($s['nama']) ?>
                <span class="val <?= $w ?>"><?= $s['persen'] ?>% (<?= $s['persen'] < 70 ? 'Perlu Latihan' : 'Aman' ?>)</span>
              </div>
              <div class="progress-bar-sm"><div class="progress-fill <?= $w ?>" style="width: <?= $s['persen'] ?>%;"></div></div>
            </div>
            <?php endforeach; ?>
            <?php if (!$statK): ?><p style="color: #64748b; font-size: .85rem;">Kerjakan kuis dulu supaya pola titik lemahmu bisa dianalisis.</p><?php endif; ?>
          </div>

          <!-- AI Advice Card -->
          <div class="ai-tips-box">
            <span class="ai-icon">💡</span>
            <p><strong>Tips AI Numa:</strong> <?= $teksTips ?></p>
          </div>

        </div>

      </aside>

    </div>

  </main>

  <?php include __DIR__ . '/../includes/user_footer.php'; ?>

</body>
</html>