<?php
/*
 * quiz-hasil.php
 * POST  : menerima jawaban dari quiz-kerjakan.php, menilai di server, menyimpan ke database
 *         (tb_sesi_kuis, tb_jawaban_sesi, tb_kesalahan, tb_xp_log, ...), lalu redirect ke halaman ini lagi.
 * GET   : menampilkan hasil terakhir (Post-Redirect-Get supaya refresh tidak menyimpan dua kali).
 */
require_once __DIR__ . '/../includes/config.php';
wajibLogin('../');
$aktif = 'quiz';
$base = '../';
$u = user();
$idUser = (int)$u['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sesi = $_SESSION['kuis_aktif'] ?? null;
    if (!$sesi || !hash_equals($sesi['token'], (string)($_POST['token'] ?? ''))) {
        setFlash('error', 'Sesi kuis tidak valid atau sudah selesai.');
        redirect('quiz.php');
    }
    unset($_SESSION['kuis_aktif']);            // token sekali pakai: kirim ulang tidak menambah XP lagi

    $pilihan = [];
    foreach ((array)($_POST['j'] ?? []) as $idSoal => $idOpsi) {
        $pilihan[(int)$idSoal] = (int)$idOpsi;
    }
    // jawaban yang sudah dikunci server (quiz-cek.php) menang atas kiriman browser
    foreach (($sesi['jawab'] ?? []) as $idSoal => $idOpsi) {
        $pilihan[(int)$idSoal] = (int)$idOpsi;
    }
    try {
        $_SESSION['hasil_kuis'] = selesaikanKuis($idUser, $sesi, $pilihan);
    } catch (Throwable $ex) {
        setFlash('error', 'Maaf, hasil kuis gagal disimpan. Coba kerjakan lagi.');
        redirect('quiz.php');
    }
    redirect('quiz-hasil.php');
}

$h = $_SESSION['hasil_kuis'] ?? null;
if (!$h) {
    redirect('quiz.php');
}
$stat = statUser(true);
$lulus = $h['skor'] >= 60;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Numa - Hasil Kuis</title>
  <link rel="stylesheet" href="../css/style-user.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    .hs-wrap { max-width: 760px; margin: 0 auto; display: grid; gap: 18px; }
    .hs-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 26px; box-shadow: 0 8px 24px rgba(15, 23, 42, .06); }
    .hs-ringkas { text-align: center; }
    .hs-skor { font-size: 3.2rem; font-weight: 800; color: #3730a3; line-height: 1; }
    .hs-skor.rendah { color: #dc2626; }
    .hs-judul { font-size: 1.2rem; font-weight: 800; margin: 6px 0 4px; }
    .hs-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-top: 18px; }
    .hs-kotak { background: #f8fafc; border-radius: 14px; padding: 12px; }
    .hs-kotak b { display: block; font-size: 1.2rem; color: #0f172a; }
    .hs-kotak span { font-size: .72rem; color: #64748b; font-weight: 700; }
    .hs-materi { background: #d1fae5; color: #047857; border-radius: 14px; padding: 12px 16px; font-weight: 700; margin-top: 16px; }
    .hs-soal { border-top: 1px solid #e2e8f0; padding: 16px 0; }
    .hs-soal:first-of-type { border-top: 0; }
    .hs-q { font-weight: 700; margin-bottom: 8px; }
    .hs-j { font-size: .88rem; margin: 3px 0; }
    .hs-ok { color: #047857; font-weight: 700; }
    .hs-no { color: #b91c1c; font-weight: 700; }
    .hs-pemb { background: #eef2ff; color: #3730a3; border-radius: 10px; padding: 10px 12px; font-size: .84rem; margin-top: 8px; }
    .hs-aksi { display: flex; gap: 10px; flex-wrap: wrap; justify-content: center; }
    .hs-btn { text-decoration: none; font-weight: 700; padding: 12px 20px; border-radius: 12px; font-size: .9rem; }
    .hs-btn.utama { background: #3730a3; color: #fff; }
    .hs-btn.lain { background: #fff; color: #3730a3; border: 2px solid #c7d2fe; }
  </style>
</head>
<body>

  <?php include __DIR__ . '/../includes/user_navbar.php'; ?>

  <main class="dashboard-container">
    <div class="hs-wrap">

      <section class="hs-card hs-ringkas">
        <div style="font-size: 2rem;"><?= $lulus ? '🏆' : '💪' ?></div>
        <div class="hs-skor<?= $lulus ? '' : ' rendah' ?>"><?= (int)round($h['skor']) ?>%</div>
        <div class="hs-judul"><?= $lulus ? 'Kerja bagus, ' : 'Terus semangat, ' ?><?= e(namaDepan($u['nama'])) ?>!</div>
        <p style="color: #64748b; font-size: .9rem;"><?= e($h['judul']) ?></p>

        <div class="hs-grid">
          <div class="hs-kotak"><b><?= (int)$h['benar'] ?> / <?= (int)$h['total'] ?></b><span>JAWABAN BENAR</span></div>
          <div class="hs-kotak"><b>+<?= (int)$h['xp'] ?></b><span>XP DIDAPAT</span></div>
          <div class="hs-kotak"><b>+<?= (int)$h['koin'] ?></b><span>KOIN DIDAPAT</span></div>
        </div>

        <?php if ($h['materi']): ?>
        <div class="hs-materi">
          ✅ Materi "<?= e($h['materi']['judul']) ?>" tuntas! <?= str_repeat('⭐', (int)$h['materi']['bintang']) ?> +<?= (int)$h['materi']['xp'] ?> XP bonus materi.
        </div>
        <?php elseif ($h['mode'] === 'kuis' && !$lulus): ?>
        <div class="hs-materi" style="background: #fef3c7; color: #92400e;">Nilai belum cukup untuk menuntaskan materi. Pelajari pembahasan di bawah, lalu coba lagi!</div>
        <?php endif; ?>
      </section>

      <section class="hs-card">
        <h3 style="margin-bottom: 8px;">Pembahasan Soal</h3>
        <?php foreach ($h['detail'] as $i => $d): ?>
        <div class="hs-soal">
          <div class="hs-q"><?= $i + 1 ?>. <?= e($d['soal']['pertanyaan']) ?></div>
          <?php if ($d['ok']): ?>
            <div class="hs-j hs-ok">✓ Jawabanmu benar: <?= e($d['dipilih']['label']) ?>. <?= e($d['dipilih']['teks']) ?></div>
          <?php else: ?>
            <div class="hs-j hs-no">✕ Jawabanmu: <?= $d['dipilih'] ? e($d['dipilih']['label'] . '. ' . $d['dipilih']['teks']) : 'tidak dijawab' ?></div>
            <div class="hs-j hs-ok">✓ Jawaban benar: <?= e(($d['benar_opsi']['label'] ?? '') . '. ' . ($d['benar_opsi']['teks'] ?? '')) ?></div>
          <?php endif; ?>
          <?php if (!empty($d['soal']['pembahasan'])): ?>
            <div class="hs-pemb">💡 <?= e($d['soal']['pembahasan']) ?></div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </section>

      <div class="hs-aksi">
        <a class="hs-btn utama" href="quiz.php">Kuis Lagi</a>
        <a class="hs-btn lain" href="path-learning.php">Kembali ke Belajar</a>
        <?php if ($h['benar'] < $h['total']): ?><a class="hs-btn lain" href="lab-kesalahan.php">Perbaiki di Lab Kesalahan</a><?php endif; ?>
      </div>

    </div>
  </main>

  <?php include __DIR__ . '/../includes/user_footer.php'; ?>
</body>
</html>
