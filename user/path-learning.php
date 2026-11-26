<?php
require_once __DIR__ . '/../includes/config.php';
wajibLogin('../');
$aktif = 'belajar';
$base = '../';
$u = user();
$idUser = (int)$u['id'];

// klaim peti harian (POST) lalu redirect biar refresh gak mengirim ulang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'klaim_peti') {
    if (klaimPetiHarian($idUser)) {
        setFlash('sukses', 'Peti harian dibuka: +20 XP dan +15 koin!');
    } else {
        setFlash('error', 'Peti harian hari ini sudah kamu buka. Kembali lagi besok ya!');
    }
    redirect('path-learning.php' . (isset($_GET['kursus']) ? '?kursus=' . (int)$_GET['kursus'] : ''));
}

// ---- pilih kursus yang ditampilkan di jalur belajar ----
$daftarKursus = kursusPublish();
$idValid = array_map(fn($k) => (int)$k['id_kursus'], $daftarKursus);
$idKursus = (int)($_GET['kursus'] ?? 0);
if (!in_array($idKursus, $idValid, true)) {
    $lanjut = materiBerikutnya($idUser);
    $idKursus = $lanjut ? (int)$lanjut['id_kursus'] : ($idValid[0] ?? 0);
}
$kursus = null;
$kursusBerikut = null;
foreach ($daftarKursus as $k) {
    if ((int)$k['id_kursus'] === $idKursus) {
        $kursus = $k;
    } elseif ($kursus !== null && $kursusBerikut === null) {
        $kursusBerikut = $k;           // kursus setelah yang sedang dibuka
    }
}
$materi = $kursus ? jalurBelajar($idUser, $idKursus) : [];
$jmlMateri = count($materi);
$jmlSelesai = count(array_filter($materi, fn($m) => $m['state'] === 'selesai'));
$jmlBintang = array_sum(array_map(fn($m) => $m['state'] === 'selesai' ? (int)$m['bintang'] : 0, $materi));
$persenUnit = $jmlMateri ? (int)round($jmlSelesai / $jmlMateri * 100) : 0;

// ---- data sidebar ----
$stat = statUser();
$lv = levelInfo((int)$stat['xp']);
$misiHarian = array_slice(daftarMisi($idUser, 'Harian'), 0, 2);
$sisaHari = sisaHariIni();
$liga = ligaSaya($idUser);
$topLiga = topLiga(3);
$petiSudah = petiHarianSudahDiklaim($idUser);
$posisiNode = ['node-center', 'node-right', 'node-center', 'node-right'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Numa - Path Learning</title>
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
    <div class="learning-grid">

      <!-- Kolom Kiri: Path Learning -->
      <section class="path-section">

        <!-- Pilih kursus -->
        <?php if (count($daftarKursus) > 1): ?>
        <div class="filter-pills-row" style="margin-bottom: 16px;">
          <?php foreach ($daftarKursus as $k): ?>
          <a class="filter-btn<?= (int)$k['id_kursus'] === $idKursus ? ' active' : '' ?>" style="text-decoration: none;" href="path-learning.php?kursus=<?= (int)$k['id_kursus'] ?>"><?= e($k['nama']) ?></a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (!$kursus): ?>
        <div class="unit-banner"><div class="unit-content"><h2>Belum ada kursus</h2><p>Admin belum mempublikasikan kursus apa pun.</p></div></div>
        <?php else: ?>

        <!-- Header Unit Kurikulum -->
        <div class="unit-banner">
          <div class="unit-content">
            <span class="unit-tag">📖 <?= e(mb_strtoupper($kursus['kategori'])) ?> • <?= e(mb_strtoupper($kursus['tingkat'])) ?></span>
            <h2><?= e($kursus['nama']) ?></h2>
            <p><?= e($kursus['deskripsi']) ?></p>

            <div class="unit-progress-row">
              <div class="progress-bar-sm">
                <div class="progress-fill green" style="width: <?= $persenUnit ?>%;"></div>
              </div>
              <span class="progress-stars">★ <?= $jmlBintang ?> / <?= $jmlMateri * 3 ?> Bintang</span>
            </div>
          </div>

          <a class="btn btn-concept" href="flashcard.php?kursus=<?= $idKursus ?>" style="text-decoration: none;">
            <span>💡</span> Panduan Konsep
          </a>
        </div>

        <!-- Tree / Node Path Pembelajaran -->
        <div class="path-tree-container">
          <?php if (!$materi): ?>
            <p style="text-align: center; color: #64748b;">Materi untuk kursus ini belum tersedia.</p>
          <?php endif; ?>

          <?php foreach ($materi as $i => $m):
              $posisi = $posisiNode[$i % 4];
              $terakhir = ($i === $jmlMateri - 1 && $jmlMateri > 1);
          ?>
          <?php if ($i > 0): ?>
          <!-- Connecting Line -->
          <svg class="connector-line" width="100%" height="60" viewBox="0 0 400 60">
            <path d="M 200 0 Q 200 30 200 60" stroke="<?= $m['state'] === 'terkunci' ? '#cbd5e1' : '#4f46e5' ?>" stroke-width="4" <?= $m['state'] === 'terkunci' ? 'stroke-dasharray="6,6"' : '' ?> fill="none" />
          </svg>
          <?php endif; ?>

          <?php if ($m['state'] === 'selesai'): ?>
          <!-- Node: Completed -->
          <div class="path-node-wrapper <?= $posisi ?>">
            <div class="node-circle completed">
              <span class="check-icon">✓</span>
              <span class="node-star">★ <?= (int)$m['bintang'] ?>/3</span>
            </div>
            <div class="node-title"><?= e($m['judul']) ?></div>
            <div class="node-subtitle green">Tuntas • +<?= (int)$m['xp_didapat'] ?> XP Didapat</div>
          </div>

          <?php elseif ($m['state'] === 'aktif'): ?>
          <!-- Node: Current Active Level -->
          <div class="floating-tooltip-wrapper">
            <div class="floating-tooltip">🚩 Mulai Latihan Level <?= $i + 1 ?>!</div>
          </div>
          <div class="path-node-wrapper <?= $posisi ?>">
            <?php if ($m['id_kuis']): ?>
            <a href="quiz-kerjakan.php?kuis=<?= (int)$m['id_kuis'] ?>" style="text-decoration: none; color: inherit; display: flex; flex-direction: column; align-items: center;">
            <?php endif; ?>
              <div class="node-circle active-play">
                <span class="play-icon">▶</span>
              </div>
              <div class="node-title large"><?= e($m['judul']) ?></div>
              <div class="node-tag-pill">⚡ <?= $m['id_kuis'] ? 'Mulai Kuis +' . (int)$m['xp_reward'] . ' XP' : 'Kuis belum tersedia' ?></div>
            <?php if ($m['id_kuis']): ?></a><?php endif; ?>
          </div>

          <?php elseif ($terakhir): ?>
          <!-- Node: Reward / Chest Locked -->
          <div class="path-node-wrapper node-center">
            <div class="reward-xp-tag">💎 +<?= (int)$m['xp_reward'] ?> XP</div>
            <div class="node-box-reward locked">
              <span class="star-icon">⭐</span>
              <span class="lock-overlay">🔒</span>
            </div>
            <div class="node-title bold"><?= e($m['judul']) ?></div>
            <div class="node-subtitle muted">Klaim Lencana Emas &amp; Harta Karun</div>
          </div>

          <?php else: ?>
          <!-- Node: Locked -->
          <div class="path-node-wrapper node-center">
            <div class="node-circle locked">
              <span class="lock-icon">🔒</span>
            </div>
            <div class="node-title muted"><?= e($m['judul']) ?></div>
            <div class="node-subtitle muted">Selesaikan level sebelumnya dahulu</div>
          </div>
          <?php endif; ?>
          <?php endforeach; ?>

        </div>

        <!-- Next Unit Card -->
        <?php if ($kursusBerikut): $bukaBerikut = $jmlMateri > 0 && $jmlSelesai === $jmlMateri; ?>
        <div class="next-unit-card">
          <div class="next-unit-icon"><?= $bukaBerikut ? '🔓' : '🔒' ?></div>
          <div class="next-unit-info">
            <span class="next-unit-tag">UNIT BERIKUTNYA</span>
            <h3><?= e($kursusBerikut['nama']) ?></h3>
            <p><?= e($kursusBerikut['deskripsi']) ?></p>
          </div>
          <?php if ($bukaBerikut): ?>
            <a class="btn btn-concept" style="text-decoration: none;" href="path-learning.php?kursus=<?= (int)$kursusBerikut['id_kursus'] ?>">Buka Unit</a>
          <?php else: ?>
            <button class="btn btn-disabled" disabled>Buka setelah unit ini selesai</button>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php endif; ?>

      </section>

      <!-- Kolom Kanan: Sidebar Stats & Mission -->
      <aside class="sidebar-section">

        <!-- Status Pembelajaran -->
        <div class="card status-card">
          <div class="card-title-row">
            <h3>Status Pembelajaran</h3>
            <span class="tag-level-purple">Level <?= $lv['level'] ?></span>
          </div>

          <div class="stats-mini-grid">
            <div class="stat-mini-box">
              <span class="stat-icon">🔥</span>
              <div class="stat-num"><?= (int)$stat['streak'] ?> Hari</div>
              <div class="stat-label">Streak Aktif</div>
            </div>
            <div class="stat-mini-box">
              <span class="stat-icon">💎</span>
              <div class="stat-num"><?= (int)$stat['xp'] ?></div>
              <div class="stat-label">Total XP</div>
            </div>
            <div class="stat-mini-box highlight-green">
              <span class="stat-icon">🏼</span>
              <div class="stat-num text-green"><?= (int)round($stat['akurasi']) ?>%</div>
              <div class="stat-label">Akurasi</div>
            </div>
          </div>
        </div>

        <!-- Misi Harian -->
        <div class="card mission-card">
          <div class="card-title-row">
            <h3><span class="icon-check">🎯</span> Misi Harian</h3>
            <span class="time-reset">Reset dalam <?= $sisaHari['jam'] ?> jam</span>
          </div>

          <?php foreach ($misiHarian as $mi => $m): ?>
          <div class="mission-item">
            <div class="mission-label">
              <span><?= e($m['judul']) ?></span>
              <span class="mission-count"><?= (int)$m['nilai'] ?> / <?= (int)$m['target'] ?></span>
            </div>
            <div class="progress-bar-sm">
              <div class="progress-fill <?= $mi % 2 === 0 ? 'purple' : 'green' ?>" style="width: <?= (int)$m['persen'] ?>%;"></div>
            </div>
            <div class="mission-reward">🎁 Hadiah: +<?= (int)$m['reward_xp'] ?> XP<?= (int)$m['reward_koin'] > 0 ? ' & ' . (int)$m['reward_koin'] . ' koin' : '' ?></div>
          </div>
          <?php endforeach; ?>
          <?php if (!$misiHarian): ?><p style="color: #64748b; font-size: .85rem;">Belum ada misi harian.</p><?php endif; ?>
          <a href="misi.php" class="link-see-all" style="display: inline-block; margin-top: 8px;">Lihat semua misi</a>
        </div>

        <!-- Liga Pythagoras -->
        <div class="card league-card">
          <div class="card-title-row">
            <h3>🥉 Liga Pythagoras</h3>
            <span class="tag-promo-green"><?= $liga && (int)$liga['peringkat'] <= 3 ? 'Zona Promosi' : 'Terus Naik' ?></span>
          </div>
          <?php if ($liga): ?>
          <p class="league-desc">Kamu berada di peringkat #<?= (int)$liga['peringkat'] ?> dari <?= (int)$liga['total'] ?> siswa minggu ini. Pertahankan posisimu!</p>
          <?php endif; ?>

          <div class="league-list">
            <?php foreach ($topLiga as $t): $saya = (int)$t['id_user'] === $idUser; ?>
            <div class="league-item<?= $saya ? ' active-user' : '' ?>">
              <span class="rank-no"><?= (int)$t['peringkat'] ?></span>
              <span class="user-name"><?= $saya ? 'Kamu (' . e(namaDepan($t['nama'])) . ')' : e($t['nama']) ?></span>
              <span class="xp-value"><?= (int)$t['xp_mingguan'] ?> XP</span>
            </div>
            <?php endforeach; ?>
            <?php if ($liga && (int)$liga['peringkat'] > 3): ?>
            <div class="league-item active-user">
              <span class="rank-no"><?= (int)$liga['peringkat'] ?></span>
              <span class="user-name">Kamu (<?= e(namaDepan($u['nama'])) ?>)</span>
              <span class="xp-value"><?= (int)$liga['xp_mingguan'] ?> XP</span>
            </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Peti Harian -->
        <form method="post" action="path-learning.php<?= $idKursus ? '?kursus=' . $idKursus : '' ?>" class="chest-card">
          <input type="hidden" name="aksi" value="klaim_peti">
          <div class="chest-info">
            <span class="chest-icon">🎁</span>
            <div>
              <h4><?= $petiSudah ? 'Peti Harian Sudah Dibuka' : 'Peti Harian Siap Dibuka' ?></h4>
              <p>Dapatkan koin &amp; boost XP gratis</p>
            </div>
          </div>
          <button type="submit" class="btn btn-claim"<?= $petiSudah ? ' disabled style="opacity:.5;cursor:not-allowed;"' : '' ?>>Klaim</button>
        </form>

      </aside>

    </div>
  </main>

  <?php include __DIR__ . '/../includes/user_footer.php'; ?>

</body>
</html>