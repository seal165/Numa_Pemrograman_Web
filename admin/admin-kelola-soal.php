<?php
require_once __DIR__ . '/../includes/config.php';
wajibAdmin('../');
$aktif = 'kursus';

$idKursus = (int)($_GET['id'] ?? 0);
$kursus = qRow('SELECT * FROM tb_kursus WHERE id_kursus = ?', [$idKursus]);
if (!$kursus) {
    setFlash('error', 'Kursus tidak ditemukan.');
    redirect('admin-kursus.php');
}
$daftarKuis = qAll('SELECT q.*, m.judul AS judul_materi FROM tb_kuis q LEFT JOIN tb_materi m ON m.id_materi = q.id_materi WHERE q.id_kursus = ? ORDER BY q.id_kuis', [$idKursus]);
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

// daftar soal: dari input sebelumnya (kalau validasi gagal) atau dari database
$daftarSoal = [];
if ($kuis) {
    if (isset($_SESSION['old_soal'][(int)$kuis['id_kuis']])) {
        $daftarSoal = $_SESSION['old_soal'][(int)$kuis['id_kuis']];
        unset($_SESSION['old_soal'][(int)$kuis['id_kuis']]);
    } else {
        foreach (lengkapiOpsi(qAll('SELECT id_soal, pertanyaan, pembahasan FROM tb_soal WHERE id_kuis = ? ORDER BY id_soal', [(int)$kuis['id_kuis']])) as $s) {
            $opsi = [];
            $benar = 0;
            foreach ($s['opsi'] as $j => $o) {
                $opsi[] = $o['teks'];
                if ((int)$o['is_benar'] === 1) {
                    $benar = $j;
                }
            }
            $daftarSoal[] = ['id' => (int)$s['id_soal'], 'pertanyaan' => $s['pertanyaan'], 'pembahasan' => (string)$s['pembahasan'], 'opsi' => $opsi, 'benar' => $benar];
        }
    }
}
$jmlSoal = count($daftarSoal);

// satu kartu soal (dipakai untuk soal yang sudah ada dan template soal baru)
function kartuSoal($i, array $s, int $nomor): void
{
    $opsi = $s['opsi'];
    while (count($opsi) < 2) {
        $opsi[] = '';
    }
    ?>
          <div class="soal-card">
            <div class="soal-header">
              <div style="display: flex; align-items: center; gap: 12px;">
                <span class="soal-number"><?= $nomor ?></span>
                <strong style="font-size: 14px;">Soal Pilihan Ganda</strong>
              </div>
              <button type="button" class="btn-remove"><i class="fa-solid fa-trash"></i> Hapus</button>
            </div>

            <input type="hidden" name="soal[<?= $i ?>][id]" value="<?= (int)$s['id'] ?>">
            <div class="form-group" style="margin-bottom: 12px;">
              <label>Pertanyaan</label>
              <textarea class="form-control" name="soal[<?= $i ?>][pertanyaan]" placeholder="Tulis pertanyaan di sini..."><?= e($s['pertanyaan']) ?></textarea>
            </div>

            <label style="font-size: 13px; font-weight: 700; color: var(--text-main); display: block; margin-bottom: 8px;">
              Pilihan Jawaban <span style="color: var(--text-muted); font-weight: 500;">(Pilih radio untuk menandai jawaban benar)</span>
            </label>

            <div class="opsi-list">
              <?php foreach ($opsi as $j => $teks): ?>
              <div class="opsi-item<?= (int)$s['benar'] === $j ? ' correct' : '' ?>">
                <input type="radio" name="soal[<?= $i ?>][benar]" value="<?= $j ?>" <?= (int)$s['benar'] === $j ? 'checked' : '' ?>>
                <span class="label-abjad"><?= chr(65 + $j) ?></span>
                <input type="text" name="soal[<?= $i ?>][opsi][<?= $j ?>]" value="<?= e($teks) ?>" placeholder="Tulis pilihan jawaban...">
              </div>
              <?php endforeach; ?>
            </div>

            <!-- Tips & Pembahasan -->
            <div class="tips-box">
              <div class="tips-header">
                <i class="fa-regular fa-lightbulb"></i>
                <span>Tips & Pembahasan Jawaban</span>
              </div>
              <textarea name="soal[<?= $i ?>][pembahasan]" placeholder="Tulis penjelasan mengapa jawaban tersebut benar, atau tips untuk membantu siswa..."><?= e($s['pembahasan']) ?></textarea>
            </div>
          </div>
    <?php
}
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
          <h2 style="font-size: 24px; font-weight: 800; color: var(--text-main);">Kelola Soal Kuis</h2>
          <p class="subtitle" style="font-size: 14px;"><?= e($kursus['nama']) ?><?= $kuis && $kuis['judul_materi'] ? ' • ' . e($kuis['judul_materi']) : '' ?></p>
        </div>
        <div style="display: flex; gap: 12px;">
          <a href="admin-kursus.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
          <?php if ($kuis): ?><a href="../user/quiz-kerjakan.php?kuis=<?= (int)$kuis['id_kuis'] ?>" target="_blank" class="btn btn-primary"><i class="fa-solid fa-eye"></i> Pratinjau Kuis</a><?php endif; ?>
        </div>
      </div>

      <?php if (count($daftarKuis) > 1): ?>
      <section class="card" style="padding: 14px 20px; display: flex; gap: 8px; flex-wrap: wrap;">
        <?php foreach ($daftarKuis as $q): $pilih = $kuis && (int)$q['id_kuis'] === (int)$kuis['id_kuis']; ?>
        <a href="admin-kelola-soal.php?id=<?= $idKursus ?>&kuis=<?= (int)$q['id_kuis'] ?>" class="btn <?= $pilih ? 'btn-primary' : 'btn-outline' ?>" style="text-decoration: none;"><?= e($q['judul']) ?></a>
        <?php endforeach; ?>
      </section>
      <?php endif; ?>

      <?php if (!$kuis): ?>
      <section class="card" style="padding: 28px; text-align: center; color: var(--text-muted);">
        Kursus ini belum memiliki kuis.
        <div style="margin-top: 14px;"><a href="admin-data.php?t=kuis&f=<?= $idKursus ?>" class="btn btn-primary" style="text-decoration: none;"><i class="fa-solid fa-plus"></i> Tambah Kuis</a></div>
      </section>
      <?php else: ?>

      <!-- Info Kuis -->
      <section class="card" style="padding: 20px;">
        <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
          <div class="stat-icon purple"><i class="fa-solid fa-clipboard-question"></i></div>
          <div style="flex: 1;">
            <h3 style="font-size: 16px; font-weight: 700;"><?= e($kuis['judul']) ?></h3>
            <p class="subtitle">Total <?= $jmlSoal ?> soal • Waktu pengerjaan <?= (int)$kuis['durasi_menit'] ?> menit • Nilai kelulusan <?= (int)$kuis['nilai_lulus'] ?>%</p>
          </div>
          <span class="badge-status <?= $kuis['status'] === 'Aktif' ? 'green' : 'orange' ?>"><?= e($kuis['status']) ?></span>
        </div>
      </section>

      <!-- Form Soal -->
      <section class="card form-card">
        <form action="soal-proses.php" method="POST" id="formSoal">
          <?= csrfField() ?>
          <input type="hidden" name="kuis" value="<?= (int)$kuis['id_kuis'] ?>">
          <input type="hidden" name="kursus" value="<?= $idKursus ?>">

          <div id="daftarSoal">
          <?php foreach ($daftarSoal as $i => $s): kartuSoal($i, $s, $i + 1); endforeach; ?>
          </div>

          <!-- Tombol Tambah Soal -->
          <button type="button" class="btn-tambah-soal" id="btnTambahSoal">
            <i class="fa-solid fa-plus"></i> Tambah Soal Baru
          </button>

          <!-- Tombol Aksi -->
          <div class="form-actions">
            <a href="admin-kursus.php" class="btn btn-outline">Batal</a>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Semua Soal</button>
          </div>

        </form>
      </section>

      <!-- cetakan soal baru (4 pilihan kosong) -->
      <template id="tplSoal"><?php kartuSoal('__I__', ['id' => 0, 'pertanyaan' => '', 'pembahasan' => '', 'opsi' => ['', '', '', ''], 'benar' => 0], 0); ?></template>
      <?php endif; ?>
    </div>
  </main>

  <script>
    (function () {
      var daftar = document.getElementById('daftarSoal');
      var tpl = document.getElementById('tplSoal');
      if (!daftar || !tpl) return;
      var counter = <?= max(1, $jmlSoal + 100) ?>;          // indeks unik untuk soal baru

      function nomori() {
        daftar.querySelectorAll('.soal-card').forEach(function (k, n) { k.querySelector('.soal-number').textContent = n + 1; });
      }
      document.getElementById('btnTambahSoal').addEventListener('click', function () {
        var html = tpl.innerHTML.split('__I__').join(counter++);
        var wadah = document.createElement('div');
        wadah.innerHTML = html;
        var kartu = wadah.querySelector('.soal-card');
        daftar.appendChild(kartu);
        nomori();
        kartu.scrollIntoView({ behavior: 'smooth', block: 'center' });
      });
      daftar.addEventListener('click', function (e) {
        var tombol = e.target.closest('.btn-remove');
        if (!tombol) return;
        if (confirm('Hapus soal ini? Soal baru terhapus dari database setelah kamu menekan "Simpan Semua Soal".')) {
          tombol.closest('.soal-card').remove();
          nomori();
        }
      });
      // tandai pilihan benar secara visual
      daftar.addEventListener('change', function (e) {
        if (e.target.type !== 'radio') return;
        var list = e.target.closest('.opsi-list');
        list.querySelectorAll('.opsi-item').forEach(function (it) { it.classList.remove('correct'); });
        e.target.closest('.opsi-item').classList.add('correct');
      });
    })();
  </script>
</body>
</html>
