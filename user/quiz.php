<?php
require_once __DIR__ . '/../includes/config.php';
wajibLogin('../');
$aktif = 'quiz';
$base = '../';
$u = user();
$idUser = (int)$u['id'];

// topik = kursus yang sudah Publish; penguasaan dihitung dari jawaban siswa di database
$daftarKursus = kursusPublish();
$statKursus = statistikKursus($idUser);
$pilih = (int)($_GET['kursus'] ?? 0);
$idValid = array_map(fn($k) => (int)$k['id_kursus'], $daftarKursus);
if (!in_array($pilih, $idValid, true)) {
    $pilih = $idValid[0] ?? 0;
}
$namaPilih = '';
foreach ($daftarKursus as $k) {
    if ((int)$k['id_kursus'] === $pilih) {
        $namaPilih = $k['nama'];
    }
}

// 5 sesi kuis terakhir siswa ini
$riwayat = qAll("SELECT ss.mode, ss.jumlah_benar, ss.xp_didapat, ss.waktu_mulai, q.judul,
                   (SELECT COUNT(*) FROM tb_jawaban_sesi j WHERE j.id_sesi = ss.id_sesi) AS dijawab
                 FROM tb_sesi_kuis ss JOIN tb_kuis q ON q.id_kuis = ss.id_kuis
                 WHERE ss.id_user = ? ORDER BY ss.waktu_mulai DESC, ss.id_sesi DESC LIMIT 5", [$idUser]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Numa - Kuis Matematika</title>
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
    
    <!-- Hero Banner Arena Kuis -->
    <section class="quiz-hero-banner">
      <div class="quiz-badge-tag">
        <span class="icon">⚙️</span> KONFIGURASI SESI ADAPTIF
      </div>
      <h1 class="quiz-hero-title">Siapkan Arena <span class="highlight-purple">Kuis Matematika</span></h1>
      <p class="quiz-hero-desc">
        Uji pemahaman kalkulasi, asah kecepatan logika, dan kumpulkan XP untuk naik ke Liga Berlian minggu ini.
      </p>
    </section>

    <!-- Main Grid Content -->
    <div class="quiz-grid">

      <!-- Kolom Kiri: Konfigurasi Mode & Topik -->
      <section class="quiz-main-card">
        
        <div class="section-header">
          <h2>Pilih Mode Pertanyaan</h2>
          <p>Tentukan apakah ingin fokus pada 1 materi khusus atau tantangan campur.</p>
        </div>

        <form method="get" action="quiz-kerjakan.php" id="formQuiz">

        <!-- Selection Cards (Mode) -->
        <div class="mode-selector-grid">

          <label class="mode-card selected" data-mode="spesifik">
            <input type="radio" name="mode" value="spesifik" checked hidden>
            <div class="mode-icon-box">
              <span class="icon">📑</span>
            </div>
            <div class="mode-info">
              <div class="mode-title-row">
                <h3>Materi Spesifik</h3>
                <span class="check-badge">✓</span>
              </div>
              <p>Latihan terfokus pada sub-topik tertentu yang ingin diperdalam.</p>
            </div>
          </label>

          <label class="mode-card" data-mode="acak">
            <input type="radio" name="mode" value="acak" hidden>
            <div class="mode-icon-box">
              <span class="icon">🔀</span>
            </div>
            <div class="mode-info">
              <div class="mode-title-row">
                <h3>Mix Adaptif (Acak)</h3>
                <span class="xp-bonus-tag">+25% XP</span>
              </div>
              <p>Dikocok pintar dari seluruh materi dengan algoritma retensi spasial.</p>
            </div>
          </label>

        </div>

        <!-- Topik Selector -->
        <div class="topic-section-header">
          <span>Pilih Satu Topik Materi:</span>
          <span class="topic-count"><?= count($daftarKursus) ?> Topik Tersedia</span>
        </div>

        <div class="topic-list-container">
          <?php foreach ($daftarKursus as $t): $idk = (int)$t['id_kursus']; $st = $statKursus[$idk] ?? null; ?>
          <label class="topic-card<?= $idk === $pilih ? ' active' : '' ?>" data-nama="<?= e($t['nama']) ?>" style="cursor: pointer;">
            <input type="radio" name="kursus" value="<?= $idk ?>" <?= $idk === $pilih ? 'checked' : '' ?> hidden>
            <div class="topic-icon-placeholder"></div>
            <div class="topic-details">
              <h3><?= e($t['nama']) ?></h3>
              <p><?= e($t['deskripsi']) ?></p>
            </div>
            <div class="topic-action">
              <?php if ($st): ?>
                <span class="badge-mastery <?= $st['persen'] >= 80 ? 'green' : ($st['persen'] >= 60 ? 'orange' : 'gray') ?>"><?= (int)$st['persen'] ?>% Dikuasai</span>
              <?php else: ?>
                <span class="badge-mastery gray">Belum dicoba</span>
              <?php endif; ?>
              <?php if ((int)$t['jml_soal'] > 0): ?><span class="arrow-icon">❯</span><?php endif; ?>
            </div>
          </label>
          <?php endforeach; ?>
          <?php if (!$daftarKursus): ?><p style="color: #64748b;">Belum ada kursus yang dipublikasikan.</p><?php endif; ?>
        </div>

        </form>

      </section>

      <!-- Kolom Kanan: Sidebar Ringkasan & Tips -->
      <aside class="quiz-sidebar">

        <!-- Detail Persiapan -->
        <div class="card summary-card">
          <div class="summary-header">
            <div>
              <span class="summary-subtitle">RINGKASAN SESI</span>
              <h2>Detail Persiapan</h2>
            </div>
            <div class="icon-circle-purple">
              <span>📈</span>
            </div>
          </div>

          <div class="summary-info-row">
            <span class="label"><span class="icon">📑</span> Materi</span>
            <span class="value" id="ringkasanMateri"><?= e($namaPilih ?: '-') ?></span>
          </div>

          <button type="submit" form="formQuiz" class="btn btn-start-quiz"<?= $daftarKursus ? '' : ' disabled' ?>>
            <span class="icon">🚀</span> Mulai Kuis Kilat Sekarang
          </button>
        </div>

        <!-- Tips Numa -->
        <div class="card tips-card">
          <div class="tips-icon-box">
            💡
          </div>
          <div class="tips-content">
            <h4>Tips Kilat Numa</h4>
            <p>"Kuis kilat melatih insting komputasi tanpa takut kehilangan nyawa atau hati. Jawab dengan cepat untuk melipatgandakan multiplier bonus combo!"</p>
          </div>
        </div>

        <!-- Riwayat Terakhir -->
        <div class="card history-card">
          <div class="history-header">
            <h3>Riwayat Terakhir</h3>
            <a href="#" class="link-all">Lihat Semua</a>
          </div>

          <div class="history-list">
            <?php foreach ($riwayat as $r): ?>
            <div class="history-item">
              <div class="history-status check">✓</div>
              <div class="history-info">
                <h4><?= e($r['judul']) ?><?= $r['mode'] === 'Remedial' ? ' (Remedial)' : '' ?></h4>
                <p><?= e(waktuRelatif($r['waktu_mulai'])) ?> • <?= (int)$r['jumlah_benar'] ?>/<?= max((int)$r['dijawab'], (int)$r['jumlah_benar']) ?> Benar</p>
              </div>
              <span class="history-xp">+<?= (int)$r['xp_didapat'] ?> XP</span>
            </div>
            <?php endforeach; ?>
            <?php if (!$riwayat): ?><p style="color: #64748b; font-size: 0.85rem;">Belum ada riwayat. Yuk mulai kuis pertamamu!</p><?php endif; ?>
          </div>
        </div>

      </aside>

    </div>

  </main>

  <?php include __DIR__ . '/../includes/user_footer.php'; ?>

  <script>
    // klik kartu mode / topik -> tandai terpilih + update ringkasan
    document.querySelectorAll('.mode-card').forEach(function (kartu) {
      kartu.addEventListener('click', function () {
        document.querySelectorAll('.mode-card').forEach(function (k) { k.classList.remove('selected'); });
        kartu.classList.add('selected');
        kartu.querySelector('input').checked = true;
        var acak = kartu.dataset.mode === 'acak';
        document.getElementById('ringkasanMateri').textContent = acak ? 'Campuran semua materi' : (document.querySelector('.topic-card.active') || {dataset: {nama: '-'}}).dataset.nama;
      });
    });
    document.querySelectorAll('.topic-card').forEach(function (kartu) {
      kartu.addEventListener('click', function () {
        document.querySelectorAll('.topic-card').forEach(function (k) { k.classList.remove('active'); });
        kartu.classList.add('active');
        kartu.querySelector('input').checked = true;
        if (document.querySelector('input[name="mode"]:checked').value !== 'acak') {
          document.getElementById('ringkasanMateri').textContent = kartu.dataset.nama;
        }
      });
    });
  </script>

</body>
</html>