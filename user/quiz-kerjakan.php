<?php
/*
 * quiz-kerjakan.php - halaman mengerjakan kuis.
 * Soal diambil dari database. KUNCI JAWABAN tidak pernah dikirim ke browser;
 * penilaian dilakukan server di quiz-hasil.php.
 * Dipanggil dengan:  ?kuis=ID  (dari jalur belajar)  atau  ?mode=spesifik&kursus=ID / ?mode=acak
 */
require_once __DIR__ . '/../includes/config.php';
wajibLogin('../');
$aktif = 'quiz';
$base = '../';
$u = user();

$idKuis = (int)($_GET['kuis'] ?? 0);
if ($idKuis > 0) {
    // kuis milik satu materi di jalur belajar
    $kuis = qRow("SELECT q.* FROM tb_kuis q JOIN tb_kursus k ON k.id_kursus = q.id_kursus
                  WHERE q.id_kuis = ? AND q.status = 'Aktif' AND k.status = 'Publish'", [$idKuis]);
    if (!$kuis) {
        setFlash('error', 'Kuis itu tidak ditemukan atau belum dipublikasikan.');
        redirect('path-learning.php');
    }
    $soal = soalDariKuis($idKuis);
    $judul = $kuis['judul'];
    $modeSesi = 'kuis';
    $idKuisSesi = $idKuis;
} else {
    $modeSesi = (($_GET['mode'] ?? '') === 'acak') ? 'acak' : 'spesifik';
    $idKursus = (int)($_GET['kursus'] ?? 0);
    $soal = soalAcak($modeSesi === 'acak' ? null : ($idKursus ?: null), 5);
    $judul = 'Mix Adaptif';
    if ($modeSesi === 'spesifik') {
        $judul = (string)qVal("SELECT nama FROM tb_kursus WHERE id_kursus = ? AND status = 'Publish'", [$idKursus], 'Kuis Kilat');
    }
    $idKuisSesi = $soal ? (int)$soal[0]['id_kuis'] : 0;     // sesi dicatat pada kuis dari soal pertama
}

// buang soal yang belum punya pilihan jawaban
$soal = array_values(array_filter($soal, fn($s) => count($s['opsi']) >= 2));
if (!$soal) {
    setFlash('error', 'Belum ada soal untuk topik itu. Coba topik lain ya.');
    redirect('quiz.php');
}

// sesi kuis disimpan di session; quiz-hasil.php akan mencocokkan token ini (sekali pakai)
$token = bin2hex(random_bytes(16));
$_SESSION['kuis_aktif'] = [
    'token'   => $token,
    'id_kuis' => $idKuisSesi,
    'mode'    => $modeSesi,
    'judul'   => $judul,
    'soal'    => array_map(fn($s) => (int)$s['id_soal'], $soal),
    'jawab'   => [],          // jawaban final per soal, diisi quiz-cek.php (tidak bisa diubah setelah kunci terlihat)
    'mulai'   => time(),
];

// data untuk javascript: tanpa kunci jawaban (is_benar sengaja tidak ikut)
$dataJs = array_map(fn($s) => [
    'id'   => (int)$s['id_soal'],
    'q'    => $s['pertanyaan'],
    'opsi' => array_map(fn($o) => ['id' => (int)$o['id_opsi'], 'label' => $o['label'], 'teks' => $o['teks']], $s['opsi']),
], $soal);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Numa - Kerjakan Kuis</title>
  <link rel="stylesheet" href="../css/style-user.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    .kk-wrap { max-width: 720px; margin: 0 auto; }
    .kk-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 28px; box-shadow: 0 8px 24px rgba(15, 23, 42, .06); }
    .kk-top { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 14px; }
    .kk-tag { font-size: .72rem; font-weight: 800; color: #4338ca; background: #e0e7ff; padding: 6px 12px; border-radius: 999px; }
    .kk-timer { font-weight: 800; font-size: .9rem; color: #0f172a; background: #f1f5f9; padding: 6px 12px; border-radius: 999px; }
    .kk-timer.bahaya { color: #b91c1c; background: #fee2e2; }
    .kk-bar { height: 8px; background: #e2e8f0; border-radius: 999px; overflow: hidden; margin-bottom: 22px; }
    .kk-bar > div { height: 100%; width: 0; background: #4f46e5; transition: width .3s; }
    .kk-no { font-size: .75rem; font-weight: 800; color: #64748b; letter-spacing: .04em; }
    .kk-q { font-size: 1.35rem; font-weight: 800; color: #0f172a; margin: 8px 0 20px; line-height: 1.4; }
    .kk-opsi { display: grid; gap: 10px; }
    .kk-pilihan { text-align: left; background: #fff; border: 2px solid #e2e8f0; border-radius: 14px; padding: 14px 16px; font: inherit; font-weight: 600; color: #0f172a; cursor: pointer; transition: all .15s; }
    .kk-pilihan:hover { border-color: #a5b4fc; background: #f8faff; }
    .kk-pilihan.dipilih { border-color: #4f46e5; background: #eef2ff; color: #3730a3; }
    .kk-aksi { display: flex; justify-content: space-between; align-items: center; margin-top: 22px; gap: 12px; }
    .kk-info { font-size: .8rem; color: #64748b; }
    .kk-lanjut { background: #3730a3; color: #fff; border: 0; border-radius: 12px; padding: 12px 22px; font: inherit; font-weight: 700; cursor: pointer; }
    .kk-lanjut:hover { background: #312e81; }
    .kk-pilihan.benar { border-color: #059669; background: #ecfdf5; color: #047857; }
    .kk-pilihan.salah { border-color: #dc2626; background: #fef2f2; color: #b91c1c; }
    .kk-pilihan:disabled { cursor: default; }
    .kk-fb { display: none; margin-top: 18px; border-radius: 14px; padding: 14px 16px; border: 2px solid; }
    .kk-fb.ok { display: block; background: #ecfdf5; border-color: #a7f3d0; }
    .kk-fb.no { display: block; background: #fef2f2; border-color: #fecaca; }
    .kk-fb.habis { display: block; background: #fffbeb; border-color: #fde68a; }
    .kk-fb-judul { font-weight: 800; font-size: 1rem; margin-bottom: 4px; }
    .kk-fb.ok .kk-fb-judul { color: #047857; } .kk-fb.no .kk-fb-judul { color: #b91c1c; } .kk-fb.habis .kk-fb-judul { color: #b45309; }
    .kk-fb-benar { font-size: .9rem; font-weight: 700; color: #0f172a; margin-bottom: 8px; }
    .kk-cepat { background: #fff; border-radius: 10px; padding: 10px 12px; font-size: .88rem; color: #1e293b; line-height: 1.55; }
    .kk-cepat b { color: #3730a3; display: block; margin-bottom: 2px; }
    .kk-sekunder { background: #fff; color: #3730a3; border: 2px solid #c7d2fe; border-radius: 12px; padding: 10px 14px; font: inherit; font-weight: 700; cursor: pointer; font-size: .85rem; }
    .kk-sekunder:hover { background: #eef2ff; }
    .kk-kiri { display: flex; gap: 8px; flex-wrap: wrap; }
    .kk-lanjut:disabled { background: #cbd5e1; cursor: not-allowed; }
    .kk-coret { display: none; margin-top: 16px; border: 2px dashed #c7d2fe; border-radius: 14px; padding: 10px; background: #fafaff; }
    .kk-coret.buka { display: block; }
    .kk-coret-bar { display: flex; gap: 8px; align-items: center; margin-bottom: 8px; flex-wrap: wrap; }
    .kk-coret-bar span { font-size: .78rem; font-weight: 800; color: #4338ca; margin-right: auto; }
    .kk-coret-bar button { background: #fff; border: 1px solid #c7d2fe; border-radius: 8px; padding: 5px 10px; font: inherit; font-size: .78rem; font-weight: 700; cursor: pointer; color: #3730a3; }
    .kk-coret-bar button.aktif { background: #3730a3; color: #fff; }
    #kkCanvas { width: 100%; height: 220px; background: #fff; border-radius: 10px; touch-action: none; cursor: crosshair; display: block; }
  </style>
</head>
<body>

  <?php include __DIR__ . '/../includes/user_navbar.php'; ?>

  <main class="dashboard-container">
    <div class="kk-wrap">
      <div class="kk-card">
        <div class="kk-top">
          <span class="kk-tag">⚡ <?= e(mb_strtoupper($judul)) ?></span>
          <span class="kk-timer" id="kkTimer">⏱ 01:00</span>
        </div>
        <div class="kk-bar"><div id="kkBar"></div></div>

        <span class="kk-no" id="kkNo"></span>
        <h2 class="kk-q" id="kkQ"></h2>
        <div class="kk-opsi" id="kkOpsi"></div>

        <!-- Umpan balik + cara penyelesaian cepat (muncul setelah menjawab, benar maupun salah) -->
        <div class="kk-fb" id="kkFb">
          <div class="kk-fb-judul" id="kkFbJudul"></div>
          <div class="kk-fb-benar" id="kkFbBenar"></div>
          <div class="kk-cepat"><b>⚡ Cara Penyelesaian Cepat</b><span id="kkFbCepat"></span></div>
        </div>

        <!-- Kertas coretan -->
        <div class="kk-coret" id="kkCoret">
          <div class="kk-coret-bar">
            <span>✏️ Kertas Coretan</span>
            <button type="button" id="kkPena" class="aktif">Pena</button>
            <button type="button" id="kkHapus">Penghapus</button>
            <button type="button" id="kkBersih">Bersihkan</button>
          </div>
          <canvas id="kkCanvas" width="680" height="220"></canvas>
        </div>

        <div class="kk-aksi">
          <div class="kk-kiri">
            <button type="button" class="kk-sekunder" id="kkBtnCoret">✏️ Kertas Coretan</button>
            <button type="button" class="kk-sekunder" id="kkLewati">Lewati &amp; lihat cara cepat</button>
          </div>
          <button type="button" class="kk-lanjut" id="kkLanjut" disabled>Lanjut →</button>
        </div>
      </div>
    </div>

    <!-- form tersembunyi: dikirim ke server setelah soal terakhir -->
    <form method="post" action="quiz-hasil.php" id="kkForm">
      <input type="hidden" name="token" value="<?= e($token) ?>">
    </form>
  </main>

  <?php include __DIR__ . '/../includes/user_footer.php'; ?>

  <script>
    const SOAL = <?= json_encode($dataJs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    const TOKEN = <?= json_encode($token) ?>;
    const WAKTU = 60;
    let idx = 0, pilihan = {}, sisa = WAKTU, timer = null, sudahJawab = false;

    const $ = function (id) { return document.getElementById(id); };
    const elNo = $('kkNo'), elQ = $('kkQ'), elOpsi = $('kkOpsi'), elTimer = $('kkTimer'), elBar = $('kkBar');
    const tombol = $('kkLanjut'), elFb = $('kkFb'), btnLewati = $('kkLewati');

    function fmt(d) { return String(Math.floor(d / 60)).padStart(2, '0') + ':' + String(d % 60).padStart(2, '0'); }

    function tampil() {
      const s = SOAL[idx];
      sudahJawab = false;
      elNo.textContent = 'SOAL ' + (idx + 1) + ' DARI ' + SOAL.length;
      elQ.textContent = s.q;                       // textContent: aman dari XSS
      elBar.style.width = (idx / SOAL.length * 100) + '%';
      tombol.textContent = idx === SOAL.length - 1 ? 'Lihat Hasil ✓' : 'Lanjut →';
      tombol.disabled = true;
      btnLewati.disabled = false;
      elFb.className = 'kk-fb';
      bersihkanCoretan();
      elOpsi.innerHTML = '';
      s.opsi.forEach(function (o) {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'kk-pilihan';
        b.dataset.id = o.id;
        b.textContent = o.label + '. ' + o.teks;
        b.addEventListener('click', function () { jawab(o.id); });
        elOpsi.appendChild(b);
      });
      mulaiTimer();
    }

    function mulaiTimer() {
      clearInterval(timer);
      sisa = WAKTU;
      elTimer.textContent = '⏱ ' + fmt(sisa);
      elTimer.classList.remove('bahaya');
      timer = setInterval(function () {
        sisa--;
        elTimer.textContent = '⏱ ' + fmt(Math.max(sisa, 0));
        if (sisa <= 10) elTimer.classList.add('bahaya');
        if (sisa <= 0) { jawab(0); }               // waktu habis -> tampilkan cara cepat
      }, 1000);
    }

    // kirim jawaban ke server; server membalas benar/salah + cara penyelesaian cepat
    function jawab(idOpsi) {
      if (sudahJawab) return;
      sudahJawab = true;
      clearInterval(timer);
      btnLewati.disabled = true;
      elOpsi.querySelectorAll('.kk-pilihan').forEach(function (b) { b.disabled = true; });
      const s = SOAL[idx];
      pilihan[s.id] = idOpsi;

      const fd = new FormData();
      fd.append('token', TOKEN); fd.append('id_soal', s.id); fd.append('id_opsi', idOpsi);
      fetch('quiz-cek.php', { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (h) {
          if (!h.ok) throw new Error(h.pesan || 'gagal');
          elOpsi.querySelectorAll('.kk-pilihan').forEach(function (b) {
            const id = parseInt(b.dataset.id, 10);
            if (id === h.id_benar) b.classList.add('benar');
            else if (id === h.id_pilih) b.classList.add('salah');
          });
          if (h.habis) { elFb.className = 'kk-fb habis'; $('kkFbJudul').textContent = '⏰ Soal dilewati / waktu habis'; }
          else if (h.benar) { elFb.className = 'kk-fb ok'; $('kkFbJudul').textContent = '✓ Jawabanmu benar!'; }
          else { elFb.className = 'kk-fb no'; $('kkFbJudul').textContent = '✕ Belum tepat, tidak apa-apa!'; }
          $('kkFbBenar').textContent = 'Jawaban benar: ' + h.label_benar + '. ' + h.teks_benar;
          $('kkFbCepat').textContent = h.pembahasan || 'Belum ada pembahasan untuk soal ini.';
          tombol.disabled = false;
          tombol.focus();
        })
        .catch(function () {
          // kalau server tidak terjangkau, tetap bisa lanjut (jawaban dinilai saat dikirim)
          elFb.className = 'kk-fb habis';
          $('kkFbJudul').textContent = 'Tidak bisa memuat pembahasan';
          $('kkFbBenar').textContent = '';
          $('kkFbCepat').textContent = 'Jawabanmu tetap tersimpan. Pembahasan lengkap ada di halaman hasil.';
          tombol.disabled = false;
        });
    }

    function lanjut() {
      if (!sudahJawab) return;
      if (idx < SOAL.length - 1) { idx++; tampil(); return; }
      tombol.disabled = true;
      const f = $('kkForm');
      SOAL.forEach(function (s) {
        const i = document.createElement('input');
        i.type = 'hidden'; i.name = 'j[' + s.id + ']'; i.value = pilihan[s.id] || 0;
        f.appendChild(i);
      });
      f.submit();
    }

    tombol.addEventListener('click', lanjut);
    btnLewati.addEventListener('click', function () { jawab(0); });

    // ---------- kertas coretan (canvas) ----------
    const cv = $('kkCanvas'), ctx = cv.getContext('2d');
    let menggambar = false, mode = 'pena';
    ctx.lineCap = 'round'; ctx.lineJoin = 'round';

    function titik(e) {
      const r = cv.getBoundingClientRect();
      return { x: (e.clientX - r.left) * (cv.width / r.width), y: (e.clientY - r.top) * (cv.height / r.height) };
    }
    cv.addEventListener('pointerdown', function (e) {
      menggambar = true; cv.setPointerCapture(e.pointerId);
      const t = titik(e); ctx.beginPath(); ctx.moveTo(t.x, t.y);
    });
    cv.addEventListener('pointermove', function (e) {
      if (!menggambar) return;
      const t = titik(e);
      ctx.strokeStyle = mode === 'pena' ? '#1e1b4b' : '#ffffff';
      ctx.lineWidth = mode === 'pena' ? 2.5 : 16;
      ctx.lineTo(t.x, t.y); ctx.stroke();
    });
    ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (n) { cv.addEventListener(n, function () { menggambar = false; }); });

    function bersihkanCoretan() { ctx.clearRect(0, 0, cv.width, cv.height); }
    $('kkBtnCoret').addEventListener('click', function () { $('kkCoret').classList.toggle('buka'); });
    $('kkBersih').addEventListener('click', bersihkanCoretan);
    $('kkPena').addEventListener('click', function () { mode = 'pena'; $('kkPena').classList.add('aktif'); $('kkHapus').classList.remove('aktif'); });
    $('kkHapus').addEventListener('click', function () { mode = 'hapus'; $('kkHapus').classList.add('aktif'); $('kkPena').classList.remove('aktif'); });

    tampil();
  </script>
</body>
</html>
