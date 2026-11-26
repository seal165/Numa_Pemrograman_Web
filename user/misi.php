<?php
require_once __DIR__ . '/../includes/config.php';
wajibLogin('../');
$aktif = 'misi';
$base = '../';
$u = user();
$idUser = (int)$u['id'];

// ---- proses form (POST): beli hati & klaim misi, semuanya tersimpan di database ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'beli_hati') {
        [$ok, $pesan] = beliHati($idUser, (int)($_POST['id_paket'] ?? 0));
        setFlash($ok ? 'sukses' : 'error', $pesan);
    } elseif ($aksi === 'klaim') {
        [$ok, $pesan] = klaimMisi($idUser, (int)($_POST['id_misi'] ?? 0));
        setFlash($ok ? 'sukses' : 'error', $pesan);
    }
    redirect('misi.php');      // pola Post-Redirect-Get biar gak kirim ulang pas di-refresh
}

$misiHarian = daftarMisi($idUser, 'Harian');
$misiMingguan = daftarMisi($idUser, 'Mingguan');
$misiSpesial = daftarMisi($idUser, 'Spesial');
$paketHati = qAll('SELECT * FROM tb_paket_hati ORDER BY jumlah');
$pencapaian = daftarPencapaian($idUser);
$sisaHari = sisaHariIni();
$hariKeMinggu = 7 - (int)date('N');                       // sisa hari sampai Minggu
$selesaiHarian = count(array_filter($misiHarian, fn($m) => $m['diklaim']));

// hiasan (ikon/warna) tiap kartu misi - tidak disimpan di database
$ikonHarian = [['🔥', 'green', 'green'], ['⏱️', 'orange', 'orange'], ['🎖️', 'blue', 'blue']];
$ikonMingguan = [['🏋️', 'gray-bg', 'teal', '🏆', 'Peti Harta Emas', ''], ['📈', 'pink-bg', 'blue-purple', '💎', 'Lab Analisis', 'purple-theme']];
// ke mana tombol "Lanjut/Mulai" mengarah
function tujuanMisi(int $idMisi): array
{
    return $idMisi === 5 ? ['lab-kesalahan.php', 'Buka Lab'] : ['quiz.php', 'Mulai'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Numa - Pusat Misi & Tantangan</title>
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

    <!-- Hero Banner Misi -->
    <section class="misi-hero-banner">
      <div class="hero-left-content">
        <div class="misi-badge-tag">
          <span class="icon">🎯</span> NUMA QUEST ARENA
        </div>
        <h1 class="misi-hero-title">Pusat Misi &amp; Tantangan</h1>
        <p class="misi-hero-desc">
          Selesaikan target harian, mingguan, dan pencapaian khusus untuk meraih XP, dan Lencana Kehormatan.
        </p>
      </div>

      <div class="timer-card-box">
        <div class="timer-icon-box">⏱️</div>
        <div class="timer-details">
          <span class="timer-label">RESET MISI HARIAN</span>
          <div class="timer-countdown">
            <span class="time-val"><?= str_pad((string)$sisaHari['jam'], 2, '0', STR_PAD_LEFT) ?></span> <span class="time-unit">jam</span> : <span class="time-val"><?= str_pad((string)$sisaHari['menit'], 2, '0', STR_PAD_LEFT) ?></span> <span class="time-unit">menit</span>
          </div>
        </div>
      </div>
    </section>

    <!-- Main Content Layout -->
    <div class="misi-grid">

      <!-- Kolom Kiri: Misi Harian & Mingguan -->
      <section class="misi-main-section">

        <!-- SECTION: MISI HARIAN -->
        <div class="section-title-row">
          <div class="title-with-icon">
            <div class="icon-circle purple">☀️</div>
            <div>
              <h2>Misi Harian</h2>
              <p class="sub-title">Kumpulkan reward untuk mengamankan streak harian</p>
            </div>
          </div>
          <span class="badge-counter"><?= $selesaiHarian ?> / <?= count($misiHarian) ?> Selesai</span>
        </div>

        <div class="misi-list">
          <?php foreach ($misiHarian as $i => $m): [$ikon, $warnaIkon, $warnaBar] = $ikonHarian[$i % 3]; [$urlTujuan, $teksTujuan] = tujuanMisi((int)$m['id_misi']); ?>
          <div class="misi-card<?= $m['siap'] ? ' ready' : '' ?>">
            <div class="misi-icon-box <?= $warnaIkon ?>"><?= $ikon ?></div>
            <div class="misi-info">
              <div class="misi-header">
                <h3><?= e($m['judul']) ?></h3>
                <?php if ($m['diklaim']): ?><span class="tag-status green">✓ Sudah Diklaim</span>
                <?php elseif ($m['siap']): ?><span class="tag-status green">✓ Siap Klaim</span>
                <?php elseif ($m['nilai'] > 0): ?><span class="tag-status gray">Berjalan</span>
                <?php else: ?><span class="tag-status gray">Belum Dimulai</span><?php endif; ?>
              </div>
              <p class="misi-desc"><?= e($m['deskripsi']) ?></p>
              <div class="progress-wrapper">
                <div class="progress-bar-sm"><div class="progress-fill <?= $warnaBar ?>" style="width: <?= (int)$m['persen'] ?>%;"></div></div>
                <span class="progress-text"><?= (int)$m['nilai'] ?>/<?= (int)$m['target'] ?> (<?= (int)$m['persen'] ?>%)</span>
              </div>
            </div>
            <?php if ($m['siap']): ?>
            <form method="post" action="misi.php" style="margin: 0;">
              <input type="hidden" name="aksi" value="klaim">
              <input type="hidden" name="id_misi" value="<?= (int)$m['id_misi'] ?>">
              <button type="submit" class="btn btn-claim">
                <span class="icon">🧰</span> Klaim +<?= (int)$m['reward_xp'] ?> XP<?= (int)$m['reward_koin'] > 0 ? ' & ' . (int)$m['reward_koin'] . ' Koin' : '' ?>
              </button>
            </form>
            <?php else: ?>
            <div class="action-reward-group">
              <span class="reward-pill">+<?= (int)$m['reward_xp'] ?> XP</span>
              <?php if (!$m['diklaim']): ?><a href="<?= $urlTujuan ?>" class="btn <?= $m['nilai'] > 0 ? 'btn-secondary' : 'btn-primary' ?>" style="text-decoration: none;"><?= $m['nilai'] > 0 ? 'Lanjut' : $teksTujuan ?></a><?php endif; ?>
            </div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
          <?php if (!$misiHarian): ?><p style="color: #64748b;">Belum ada misi harian.</p><?php endif; ?>
        </div>

        <!-- SECTION: MISI MINGGUAN -->
        <div class="section-title-row margin-top-lg">
          <div class="title-with-icon">
            <div class="icon-circle orange">📅</div>
            <div>
              <h2>Misi Mingguan (Pekan <?= (int)date('W') ?>)</h2>
              <p class="sub-title">Berakhir dalam <?= $hariKeMinggu ?> hari pada hari Minggu pukul 23:59 WIB</p>
            </div>
          </div>
          <span class="tag-grand-quest">⭐ Grand Quest</span>
        </div>

        <div class="misi-list">
          <?php foreach ($misiMingguan as $i => $m): [$ikon, $warnaIkon, $warnaBar, $ikonPeti, $judulPeti, $temaPeti] = $ikonMingguan[$i % 2]; [$urlTujuan, $teksTujuan] = tujuanMisi((int)$m['id_misi']); ?>
          <div class="misi-card weekly-card">
            <div class="misi-icon-box <?= $warnaIkon ?>"><?= $ikon ?></div>
            <div class="misi-info">
              <div class="misi-header">
                <h3><?= e($m['judul']) ?></h3>
                <span class="tag-status <?= $m['diklaim'] || $m['siap'] ? 'green-light' : 'gray' ?>"><?= $m['diklaim'] ? 'Sudah Diklaim' : (int)$m['persen'] . '% Selesai' ?></span>
              </div>
              <p class="misi-desc"><?= e($m['deskripsi']) ?></p>
              <div class="progress-wrapper">
                <div class="progress-bar-sm"><div class="progress-fill <?= $warnaBar ?>" style="width: <?= (int)$m['persen'] ?>%;"></div></div>
                <div class="progress-labels">
                  <span><?= (int)$m['nilai'] ?> dari target</span>
                  <span>Target: <?= (int)$m['target'] ?></span>
                </div>
              </div>
            </div>

            <div class="chest-reward-box <?= $temaPeti ?>">
              <div class="chest-icon"><?= $ikonPeti ?></div>
              <div class="chest-title">+<?= (int)$m['reward_xp'] ?> XP</div>
              <div class="chest-sub"><?= e($judulPeti) ?></div>
              <?php if ($m['siap']): ?>
              <form method="post" action="misi.php" style="margin: 0;">
                <input type="hidden" name="aksi" value="klaim">
                <input type="hidden" name="id_misi" value="<?= (int)$m['id_misi'] ?>">
                <button type="submit" class="btn btn-claim btn-sm">Klaim</button>
              </form>
              <?php elseif (!$m['diklaim']): ?>
              <a href="<?= $urlTujuan ?>" class="btn btn-secondary btn-sm" style="text-decoration: none;"><?= $m['id_misi'] == 5 ? 'Buka Lab' : 'Lanjut Soal' ?></a>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
          <?php if (!$misiMingguan): ?><p style="color: #64748b;">Belum ada misi mingguan.</p><?php endif; ?>
        </div>

      </section>

      <!-- Kolom Kanan: Shop Hati & Pencapaian Spesial -->
      <aside class="misi-sidebar">

        <!-- Widget Shop Hati -->
        <div class="card shop-card">
          <div class="shop-header">
            <div class="shop-icon">🔥</div>
            <div>
              <h3>Shop Hati</h3>
              <p>Beli nyawa untuk melanjutkan permainan</p>
            </div>
          </div>
          <p class="shop-note">Koinmu: <b>🪙 <?= (int)statUser()['koin'] ?></b> &bull; Hati: <b>❤️ <?= (int)statUser()['hati'] ?>/5</b>. Pilih paket hati yang sesuai untuk melanjutkan permainan tanpa menunggu waktu regenerasi.</p>

          <div class="shop-items-list">
            <?php foreach ($paketHati as $sh): ?>
            <form method="post" action="misi.php" style="margin: 0;" onsubmit="return confirm('Beli <?= (int)$sh['jumlah'] ?> hati seharga <?= (int)$sh['harga_koin'] ?> koin?');">
              <input type="hidden" name="aksi" value="beli_hati">
              <input type="hidden" name="id_paket" value="<?= (int)$sh['id_paket'] ?>">
              <button type="submit" class="shop-item" style="width: 100%; border: 0; font: inherit; cursor: pointer; text-align: left;">
                <div class="item-left"><span class="heart-icon">💙</span> <?= (int)$sh['jumlah'] ?> Hati</div>
                <div class="item-price"><?= (int)$sh['harga_koin'] ?> Koin</div>
              </button>
            </form>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Widget Pencapaian Spesial -->
        <div class="card achievement-card">
          <div class="card-title-row">
            <h3>🏆 Pencapaian Spesial</h3>
            <span class="link-see-all">Total <?= count($pencapaian) ?></span>
          </div>

          <div class="achievement-list">
            <?php foreach ($pencapaian as $a): $penuh = $a['persen'] >= 100; ?>
            <div class="achievement-item<?= $a['persen'] <= 0 ? ' locked' : '' ?>">
              <div class="achieve-icon <?= e($a['warna']) ?>"><?= e($a['ikon']) ?></div>
              <div class="achieve-info">
                <div class="achieve-header">
                  <h4><?= e($a['judul']) ?></h4>
                  <?php if ($penuh): ?><span class="level-badge <?= e($a['warna']) ?>">Selesai</span><?php endif; ?>
                </div>
                <p><?= e($a['deskripsi']) ?></p>
                <div class="progress-bar-sm"><div class="progress-fill <?= e($a['warna']) ?>" style="width: <?= (int)$a['persen'] ?>%;"></div></div>
                <span class="stat-count">(<?= (int)$a['id_pencapaian'] === 4 ? ($a['nilai'] ? '#' . (int)$a['nilai'] : '-') . ' / top ' . (int)$a['target'] : (int)$a['nilai'] . '/' . (int)$a['target'] ?>)</span>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

      </aside>

    </div>

  </main>

  <?php include __DIR__ . '/../includes/user_footer.php'; ?>

</body>
</html>