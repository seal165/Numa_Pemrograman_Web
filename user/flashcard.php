<?php
require_once __DIR__ . '/../includes/config.php';
wajibLogin('../');
$aktif = 'flashcard';
$base = '../';
$u = user();
$idUser = (int)$u['id'];

// ---- deck: kartu dari kursus Publish, bisa difilter per kursus dan diacak ----
$topik = qAll("SELECT k.id_kursus, k.nama, COUNT(f.id_kartu) AS jml
               FROM tb_kursus k JOIN tb_flashcard f ON f.id_kursus = k.id_kursus
               WHERE k.status = 'Publish' GROUP BY k.id_kursus, k.nama ORDER BY k.id_kursus");
$idTopik = array_map(fn($t) => (int)$t['id_kursus'], $topik);
$filter = (int)($_GET['kursus'] ?? 0);
if (!in_array($filter, $idTopik, true)) {
    $filter = 0;
}
$acak = max(0, (int)($_GET['acak'] ?? 0));       // angka acak -> urutan kartu dikocok (konsisten selama angkanya sama)
$totalSemua = array_sum(array_map(fn($t) => (int)$t['jml'], $topik));

// ---- simpan penilaian diri (POST) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'nilai') {
    $idKartu = (int)($_POST['id_kartu'] ?? 0);
    $tingkat = $_POST['tingkat'] ?? '';
    $ada = qVal("SELECT COUNT(*) FROM tb_flashcard f JOIN tb_kursus k ON k.id_kursus = f.id_kursus WHERE f.id_kartu = ? AND k.status = 'Publish'", [$idKartu], 0);
    if ($ada && in_array($tingkat, ['Paham', 'Ragu', 'Lupa'], true)) {
        qExec("INSERT INTO tb_progres_flashcard (id_user, id_kartu, tingkat_paham, terakhir_review) VALUES (?, ?, ?, NOW())
               ON DUPLICATE KEY UPDATE tingkat_paham = VALUES(tingkat_paham), terakhir_review = NOW()", [$idUser, $idKartu, $tingkat]);
        setFlash('sukses', 'Penilaianmu disimpan.');
    }
    $q = array_filter(['kursus' => $filter, 'acak' => $acak, 'i' => (int)($_POST['next'] ?? 0)], fn($v) => $v);
    redirect('flashcard.php' . ($q ? '?' . http_build_query($q) : ''));
}

$sql = "SELECT f.*, k.nama AS nama_kursus, p.tingkat_paham
        FROM tb_flashcard f
        JOIN tb_kursus k ON k.id_kursus = f.id_kursus
        LEFT JOIN tb_progres_flashcard p ON p.id_kartu = f.id_kartu AND p.id_user = ?
        WHERE k.status = 'Publish'";
$param = [$idUser];
if ($filter) {
    $sql .= ' AND f.id_kursus = ?';
    $param[] = $filter;
}
$sql .= ($acak ? ' ORDER BY RAND(' . $acak . '), f.id_kartu' : ' ORDER BY f.id_kursus, f.id_kartu');
$kartu = qAll($sql, $param);
$jml = count($kartu);
$i = $jml ? max(0, min($jml - 1, (int)($_GET['i'] ?? 0))) : 0;
$c = $kartu[$i] ?? null;

// penguasaan deck yang sedang dibuka
$hitung = ['Paham' => 0, 'Ragu' => 0, 'Lupa' => 0, 'Belum' => 0];
foreach ($kartu as $k) {
    $hitung[$k['tingkat_paham'] ?: 'Belum']++;
}

// pembuat link: pertahankan filter/acak, ganti bagian yang diminta
function urlKartu(array $ubah, int $filter, int $acak, int $i): string
{
    $q = array_merge(['kursus' => $filter, 'acak' => $acak, 'i' => $i], $ubah);
    $q = array_filter($q, fn($v) => $v);
    return 'flashcard.php' . ($q ? '?' . http_build_query($q) : '');
}
$ikonAntrean = ['📐', '📈', '➗', '🧮'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Numa - Flashcard Rumus & Teorema</title>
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

    <!-- Hero Banner Flashcard -->
    <section class="flashcard-hero-banner">
      <div class="flash-badge-tag">
        <span class="icon">🪐</span> SPACED REPETITION ARENA
      </div>
      <h1 class="flash-hero-title">Flashcard Rumus &amp; Teorema</h1>
      <p class="flash-hero-desc">
        Latih daya ingat formula visual tanpa menghafal buta. Putar kartu, telaah jawabannya, dan klasifikasikan penguasaan konsepmu.
      </p>

      <!-- Topic Filter & Actions -->
      <div class="flash-filter-row">
        <div class="filter-pills-row">
          <a class="filter-btn<?= $filter === 0 ? ' active' : '' ?>" style="text-decoration: none;" href="<?= e(urlKartu(['kursus' => 0, 'i' => 0], 0, $acak, 0)) ?>">Semua Topik (<?= $totalSemua ?>)</a>
          <?php foreach ($topik as $t): ?>
          <a class="filter-btn<?= (int)$t['id_kursus'] === $filter ? ' active' : '' ?>" style="text-decoration: none;" href="<?= e(urlKartu(['kursus' => (int)$t['id_kursus'], 'i' => 0], 0, $acak, 0)) ?>"><?= e($t['nama']) ?></a>
          <?php endforeach; ?>
        </div>
        <a class="btn-shuffle" style="text-decoration: none;" href="<?= e(urlKartu(['acak' => random_int(1, 99999), 'i' => 0], $filter, 0, 0)) ?>"><span class="icon">🔀</span> Acak Deck</a>
      </div>
    </section>

    <?php if (!$c): ?>
    <div class="card" style="padding: 32px; text-align: center; color: #64748b;">Belum ada kartu flashcard pada topik ini.</div>
    <?php else: ?>

    <!-- Tracker Progress -->
    <div class="card-tracker-bar">
      <div class="tracker-info">
        <strong>Kartu #<?= $i + 1 ?></strong> <span class="muted">dari <?= $jml ?> Kartu</span>
      </div>
      <div class="progress-bar-sm tracker-progress">
        <div class="progress-fill blue" style="width: <?= (int)round(($i + 1) / $jml * 100) ?>%;"></div>
      </div>
    </div>

    <!-- Main Content Grid -->
    <div class="flashcard-grid">

      <!-- Kolom Kiri: Flashcard Interactive Area -->
      <section class="flashcard-main-area">

        <!-- FLIP CARD CONTAINER -->
        <div class="flip-card-wrapper" id="flashcardWrapper">
          <div class="flip-card-inner">

            <!-- TAMPILAN 1: SISI DEPAN (SOAL) -->
            <div class="card-face card-front">
              <div class="card-header-bar">
                <span class="tag-topic">● <?= e(mb_strtoupper($c['nama_kursus'])) ?></span>
                <button class="btn-flip-trigger" onclick="toggleFlip()">
                  <span class="icon">🎴</span> Klik untuk Balik
                </button>
              </div>

              <div class="card-body-content">
                <span class="badge-subtopic">Tantangan Rumus</span>
                <h2 class="card-question-text"><?= e($c['pertanyaan']) ?></h2>

                <?php if (!empty($c['rumus'])): ?>
                <div class="math-display-box"><?= e($c['rumus']) ?></div>
                <?php endif; ?>

                <?php if (!empty($c['petunjuk'])): ?>
                <div class="hint-box">
                  <span class="icon">💡</span> <?= e($c['petunjuk']) ?>
                </div>
                <?php endif; ?>
              </div>
            </div>

            <!-- TAMPILAN 2: SISI BELAKANG (JAWABAN) -->
            <div class="card-face card-back">
              <div class="card-header-bar">
                <span class="tag-topic">● <?= e(mb_strtoupper($c['nama_kursus'])) ?></span>
                <button class="btn-flip-trigger" onclick="toggleFlip()">
                  <span class="icon">🎴</span> Klik untuk Balik
                </button>
              </div>

              <div class="card-body-content">
                <div class="solution-hero-box">
                  <span class="solution-subtitle">JAWABAN</span>
                  <h2 class="solution-formula"><?= e($c['jawaban']) ?></h2>
                  <?php if (!empty($c['petunjuk'])): ?>
                  <div class="fast-intuition-note">
                    <span class="icon">💡</span> <strong>Intuisi Cepat:</strong> <?= e($c['petunjuk']) ?>
                  </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>

          </div>
        </div>

        <!-- Navigation Controls & Self-Assessment Buttons -->
        <div class="card-controls-row">
          <?php if ($i > 0): ?>
          <a class="btn-nav-prev" style="text-decoration: none;" href="<?= e(urlKartu(['i' => $i - 1], $filter, $acak, $i)) ?>"><span class="icon">←</span> Sebelumnya</a>
          <?php else: ?>
          <span class="btn-nav-prev" style="opacity: .4;"><span class="icon">←</span> Sebelumnya</span>
          <?php endif; ?>
          <?php if ($i < $jml - 1): ?>
          <a class="btn-nav-next" style="text-decoration: none;" href="<?= e(urlKartu(['i' => $i + 1], $filter, $acak, $i)) ?>">Lanjut <span class="icon">→</span></a>
          <?php else: ?>
          <span class="btn-nav-next" style="opacity: .4;">Lanjut <span class="icon">→</span></span>
          <?php endif; ?>
        </div>

        <form method="post" action="<?= e(urlKartu([], $filter, $acak, $i)) ?>" class="assessment-row">
          <input type="hidden" name="aksi" value="nilai">
          <input type="hidden" name="id_kartu" value="<?= (int)$c['id_kartu'] ?>">
          <input type="hidden" name="next" value="<?= min($i + 1, $jml - 1) ?>">
          <button type="submit" name="tingkat" value="Lupa" class="btn-assess assess-red<?= $c['tingkat_paham'] === 'Lupa' ? ' active' : '' ?>"<?= $c['tingkat_paham'] === 'Lupa' ? ' style="background:#fee2e2;"' : '' ?>>
            <span class="emoji">😵</span> Belum Paham
            <span class="icon-refresh">🔄</span>
          </button>
          <button type="submit" name="tingkat" value="Ragu" class="btn-assess assess-yellow<?= $c['tingkat_paham'] === 'Ragu' ? ' active' : '' ?>"<?= $c['tingkat_paham'] === 'Ragu' ? ' style="background:#fef3c7;"' : '' ?>>
            <span class="emoji">🙂</span> Lumayan Paham
            <span class="icon-refresh">🔄</span>
          </button>
          <button type="submit" name="tingkat" value="Paham" class="btn-assess assess-green<?= $c['tingkat_paham'] === 'Paham' ? ' active' : '' ?>">
            <span class="emoji">😎</span> Sangat Paham
            <span class="icon-star">⭐</span>
          </button>
        </form>

      </section>

      <!-- Kolom Kanan: Penguasaan & Antrean Kartu -->
      <aside class="flashcard-sidebar">

        <!-- Penguasaan Deck -->
        <div class="card visual-card">
          <div class="card-title-row">
            <h3><span class="icon">📊</span> Penguasaan Deck</h3>
            <span class="tag-2d"><?= $jml ?> Kartu</span>
          </div>
          <div style="display: grid; gap: 10px; margin-top: 8px;">
            <?php
            $baris = [['Paham', 'Sangat Paham', 'green', '😎'], ['Ragu', 'Lumayan Paham', 'orange', '🙂'], ['Lupa', 'Belum Paham', 'red', '😵'], ['Belum', 'Belum Dinilai', 'gray', '⚪']];
            foreach ($baris as [$kunci, $label, $warna, $emo]): $persen = (int)round($hitung[$kunci] / $jml * 100); ?>
            <div>
              <div style="display: flex; justify-content: space-between; font-size: .8rem; font-weight: 700;">
                <span><?= $emo ?> <?= $label ?></span><span><?= $hitung[$kunci] ?></span>
              </div>
              <div class="progress-bar-sm"><div class="progress-fill <?= $warna ?>" style="width: <?= $persen ?>%;"></div></div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Card Queue List -->
        <div class="card queue-card">
          <div class="card-title-row">
            <h3>Antrean Kartu Berikutnya</h3>
            <span class="queue-count"><?= max(0, $jml - $i - 1) ?> Tersisa</span>
          </div>

          <div class="queue-list">
            <?php foreach (array_slice($kartu, $i + 1, 4, true) as $n => $q): ?>
            <a class="queue-item" style="text-decoration: none; color: inherit;" href="<?= e(urlKartu(['i' => $n], $filter, $acak, $i)) ?>">
              <div class="queue-icon-box"><?= $ikonAntrean[$n % 4] ?></div>
              <div class="queue-info">
                <h4><?= e(mb_substr($q['pertanyaan'], 0, 42)) ?><?= mb_strlen($q['pertanyaan']) > 42 ? '…' : '' ?></h4>
                <p><?= e($q['nama_kursus']) ?></p>
              </div>
              <span class="arrow-icon">❯</span>
            </a>
            <?php endforeach; ?>
            <?php if ($i >= $jml - 1): ?><p style="color: #64748b; font-size: .85rem;">Ini kartu terakhir di deck. Kerja bagus!</p><?php endif; ?>
          </div>

          <div class="queue-footer">
            <span class="view-all-link">👁️ Total <?= $jml ?> kartu di deck ini</span>
          </div>
        </div>

      </aside>

    </div>
    <?php endif; ?>

  </main>

  <?php include __DIR__ . '/../includes/user_footer.php'; ?>

  <!-- SCRIPT UNTUK FLIP KARTU -->
  <script>
    function toggleFlip() {
      const cardWrapper = document.getElementById('flashcardWrapper');
      cardWrapper.classList.toggle('flipped');
    }
  </script>

</body>
</html>