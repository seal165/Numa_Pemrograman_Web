<?php
require_once __DIR__ . '/../includes/config.php';
wajibAdmin('../');
$aktif = 'kursus';

$daftarEntitas = crudDefinisi();
$kode = $_GET['t'] ?? '';
$cfg = $kode !== '' ? crudCfg($kode) : null;
if ($kode !== '' && !$cfg) {
    setFlash('error', 'Data yang diminta tidak dikenal.');
    redirect('admin-data.php');
}

if ($cfg) {
    $filter = !empty($cfg['filter']) ? (int)($_GET['f'] ?? 0) : 0;
    $idEdit = (int)($_GET['edit'] ?? 0);
    $barisEdit = $idEdit ? qRow('SELECT * FROM ' . $cfg['tabel'] . ' WHERE ' . $cfg['pk'] . ' = ?', [$idEdit]) : null;
    if ($idEdit && !$barisEdit) {
        setFlash('error', 'Data yang mau diedit tidak ditemukan.');
        redirect('admin-data.php?t=' . urlencode($kode));
    }
    // isi form: dari input sebelumnya (kalau validasi gagal) -> dari baris yang diedit -> nilai awal
    $nilai = $_SESSION['old_crud'][$kode] ?? null;
    unset($_SESSION['old_crud'][$kode]);
    if ($nilai === null) {
        if ($barisEdit) {
            $nilai = [];
            foreach ($cfg['kolom'] as $f) {
                $x = $barisEdit[$f['n']];
                $nilai[$f['n']] = $f['t'] === 'select_db' ? (string)($x ?? '') : (string)($x ?? '');
            }
        } else {
            $nilai = crudNilaiAwal($cfg);
            if ($filter && !empty($cfg['filter'])) {
                $nilai[$cfg['filter']] = (string)$filter;      // form tambah ikut filter yang sedang dipilih
            }
        }
    }
    $baris = crudDaftar($cfg, $filter ?: null);
    $opsiFilter = !empty($cfg['filter']) ? qAll($cfg['filter_sql']) : [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Numa Admin Pusat — Kelola Data</title>
  <link rel="stylesheet" href="../css/style-admin.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  
  <!-- Style khusus untuk elemen Form (Hanya berlaku di halaman ini) -->
  <style>
    .form-card { padding: 32px; }
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 24px; }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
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
    @media (max-width: 768px) { .form-grid, .form-row { grid-template-columns: 1fr; } .form-card { padding: 20px; } }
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
      <?php if (!$cfg): ?>
      <!-- ============ HUB: daftar semua data yang bisa dikelola ============ -->
      <div style="margin-top: 8px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center;">
        <div>
          <h2 style="font-size: 24px; font-weight: 800; color: var(--text-main);">Kelola Data</h2>
          <p class="subtitle" style="font-size: 14px;">Tambah, ubah, dan hapus data platform Numa.</p>
        </div>
        <a href="admin-kursus.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
      </div>

      <section class="stats-grid">
        <a href="admin-kursus.php" class="stat-card" style="text-decoration: none; color: inherit;">
          <div class="stat-header"><div class="stat-icon purple"><i class="fa-solid fa-book-open"></i></div></div>
          <div class="stat-number"><?= (int)qVal('SELECT COUNT(*) FROM tb_kursus', [], 0) ?></div>
          <div class="stat-desc"><strong>Kursus</strong></div>
        </a>
        <a href="admin-pengguna.php" class="stat-card" style="text-decoration: none; color: inherit;">
          <div class="stat-header"><div class="stat-icon green"><i class="fa-solid fa-users"></i></div></div>
          <div class="stat-number"><?= (int)qVal('SELECT COUNT(*) FROM tb_users', [], 0) ?></div>
          <div class="stat-desc"><strong>Pengguna</strong></div>
        </a>
        <?php foreach ($daftarEntitas as $k => $d): ?>
        <a href="admin-data.php?t=<?= e($k) ?>" class="stat-card" style="text-decoration: none; color: inherit;">
          <div class="stat-header"><div class="stat-icon <?= e($d['warna']) ?>"><i class="fa-solid <?= e($d['ikon']) ?>"></i></div></div>
          <div class="stat-number"><?= (int)qVal('SELECT COUNT(*) FROM ' . $d['tabel'], [], 0) ?></div>
          <div class="stat-desc"><strong><?= e($d['judul']) ?></strong></div>
        </a>
        <?php endforeach; ?>
        <a href="admin-kursus.php" class="stat-card" style="text-decoration: none; color: inherit;">
          <div class="stat-header"><div class="stat-icon blue"><i class="fa-solid fa-circle-question"></i></div></div>
          <div class="stat-number"><?= (int)qVal('SELECT COUNT(*) FROM tb_soal', [], 0) ?></div>
          <div class="stat-desc"><strong>Soal (lewat Kursus &rarr; Soal)</strong></div>
        </a>
      </section>

      <?php else: ?>
      <!-- ============ HALAMAN KELOLA SATU JENIS DATA ============ -->
      <div style="margin-top: 8px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
          <h2 style="font-size: 24px; font-weight: 800; color: var(--text-main);">Kelola <?= e($cfg['judul']) ?></h2>
          <p class="subtitle" style="font-size: 14px;"><?= $barisEdit ? 'Ubah data lalu simpan perubahannya.' : 'Tambah data baru atau pilih Edit pada tabel.' ?></p>
        </div>
        <a href="admin-data.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
      </div>

      <?php if (!empty($cfg['catatan'])): ?>
      <div class="alert-form" style="background: #e0e7ff; color: #3730a3; margin: 0;"><?= e($cfg['catatan']) ?></div>
      <?php endif; ?>

      <!-- Form Tambah / Edit (CREATE & UPDATE) -->
      <section class="card form-card">
        <form action="data-proses.php" method="POST">
          <?= csrfField() ?>
          <input type="hidden" name="t" value="<?= e($kode) ?>">
          <input type="hidden" name="f" value="<?= (int)$filter ?>">
          <?php if ($barisEdit): ?><input type="hidden" name="id" value="<?= (int)$idEdit ?>"><?php endif; ?>

          <?php
          $kompak = [];
          $cetak = function (array $f) use ($nilai) {
              $n = $f['n']; $val = (string)($nilai[$n] ?? '');
              echo '<div class="form-group"><label for="f_' . e($n) . '">' . e($f['l']) . (!empty($f['req']) ? ' <span style="color:#dc2626">*</span>' : '') . '</label>';
              switch ($f['t']) {
                  case 'textarea':
                      echo '<textarea id="f_' . e($n) . '" name="' . e($n) . '" class="form-control" rows="' . (int)($f['rows'] ?? 3) . '">' . e($val) . '</textarea>';
                      break;
                  case 'int':
                      echo '<input type="number" id="f_' . e($n) . '" name="' . e($n) . '" class="form-control"' . (isset($f['min']) ? ' min="' . (int)$f['min'] . '"' : '') . (isset($f['max']) ? ' max="' . (int)$f['max'] . '"' : '') . ' value="' . e($val) . '">';
                      break;
                  case 'enum':
                      echo '<select id="f_' . e($n) . '" name="' . e($n) . '" class="form-control">';
                      foreach ($f['opsi'] as $o) { echo '<option value="' . e($o) . '"' . ($val === $o ? ' selected' : '') . '>' . e($o) . '</option>'; }
                      echo '</select>';
                      break;
                  case 'bool':
                      echo '<select id="f_' . e($n) . '" name="' . e($n) . '" class="form-control"><option value="0"' . ($val !== '1' ? ' selected' : '') . '>' . e($f['tidak'] ?? 'Tidak') . '</option><option value="1"' . ($val === '1' ? ' selected' : '') . '>' . e($f['ya'] ?? 'Ya') . '</option></select>';
                      break;
                  case 'select_db':
                      echo '<select id="f_' . e($n) . '" name="' . e($n) . '" class="form-control">';
                      if (isset($f['kosong'])) { echo '<option value="">' . e($f['kosong']) . '</option>'; } else { echo '<option value="">Pilih...</option>'; }
                      foreach (crudOpsiDb($f) as $o) { echo '<option value="' . e($o['v']) . '"' . ($val === (string)$o['v'] ? ' selected' : '') . '>' . e($o['l']) . '</option>'; }
                      echo '</select>';
                      break;
                  case 'datetime':
                      echo '<input type="datetime-local" id="f_' . e($n) . '" name="' . e($n) . '" class="form-control" value="' . e(str_replace(' ', 'T', substr($val, 0, 16))) . '">';
                      break;
                  default:
                      echo '<input type="text" id="f_' . e($n) . '" name="' . e($n) . '" class="form-control"' . (!empty($f['max']) ? ' maxlength="' . (int)$f['max'] . '"' : '') . ' value="' . e($val) . '">';
              }
              echo '</div>';
          };
          $keluarkanKompak = function () use (&$kompak, $cetak) {
              foreach (array_chunk($kompak, 2) as $pasang) { echo '<div class="form-row">'; foreach ($pasang as $f) { $cetak($f); } echo '</div>'; }
              $kompak = [];
          };
          foreach ($cfg['kolom'] as $f) {
              if (in_array($f['t'], ['text', 'textarea'], true)) { $keluarkanKompak(); $cetak($f); }
              else { $kompak[] = $f; }
          }
          $keluarkanKompak();
          ?>

          <div class="form-actions">
            <?php if ($barisEdit): ?>
            <a href="admin-data.php?t=<?= e($kode) ?><?= $filter ? '&f=' . (int)$filter : '' ?>" class="btn btn-outline">Batal</a>
            <button type="submit" name="edit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan</button>
            <?php else: ?>
            <button type="submit" name="simpan" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Tambah <?= e($cfg['judul']) ?></button>
            <?php endif; ?>
          </div>
        </form>
      </section>

      <!-- Tabel Data (READ + tombol Edit/Hapus) -->
      <section class="card table-card">
        <div class="card-header">
          <div>
            <h3>Daftar <?= e($cfg['judul']) ?></h3>
            <p class="subtitle"><?= count($baris) ?> data ditampilkan.</p>
          </div>
          <?php if ($opsiFilter): ?>
          <form method="get" action="admin-data.php" class="header-actions">
            <input type="hidden" name="t" value="<?= e($kode) ?>">
            <select name="f" class="form-control" style="min-width: 220px;" onchange="this.form.submit()">
              <option value="0">Semua (<?= e($cfg['filter_label']) ?>)</option>
              <?php foreach ($opsiFilter as $o): ?>
              <option value="<?= e($o['v']) ?>" <?= (int)$o['v'] === $filter ? 'selected' : '' ?>><?= e($o['l']) ?></option>
              <?php endforeach; ?>
            </select>
          </form>
          <?php endif; ?>
        </div>

        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <?php foreach ($cfg['tabel_kolom'] as [$kol, $label]): ?><th><?= e(mb_strtoupper($label)) ?></th><?php endforeach; ?>
                <th class="text-right">AKSI</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($baris as $r): $idBaris = (int)$r[$cfg['pk']]; ?>
              <tr>
                <?php foreach ($cfg['tabel_kolom'] as [$kol, $label]):
                    $isi = $r[$kol] ?? '';
                    if ($kol === 'sudah_dibaca') { $isi = (int)$isi === 1 ? 'Ya' : 'Belum'; }
                    $isi = (string)$isi;
                    if (mb_strlen($isi) > 70) { $isi = mb_substr($isi, 0, 70) . '…'; }
                ?>
                <td><?= e($isi) ?></td>
                <?php endforeach; ?>
                <td class="text-right">
                  <?php if (!empty($cfg['link_ekstra'])): ?>
                  <a class="btn-table" href="<?= e(str_replace(['{id}', '{id_kursus}'], [$idBaris, (int)($r['id_kursus'] ?? 0)], $cfg['link_ekstra'][1])) ?>"><i class="fa-solid fa-circle-question"></i> <?= e($cfg['link_ekstra'][0]) ?></a>
                  <?php endif; ?>
                  <a class="btn-table" href="admin-data.php?t=<?= e($kode) ?>&edit=<?= $idBaris ?><?= $filter ? '&f=' . (int)$filter : '' ?>"><i class="fa-solid fa-pen"></i> Edit</a>
                  <form action="data-proses.php" method="POST" style="display: inline;" onsubmit="return confirm('Hapus data ini?\n<?= e(addslashes($cfg['info_hapus'] ?? '')) ?>');">
                    <?= csrfField() ?>
                    <input type="hidden" name="t" value="<?= e($kode) ?>">
                    <input type="hidden" name="f" value="<?= (int)$filter ?>">
                    <input type="hidden" name="id" value="<?= $idBaris ?>">
                    <button type="submit" name="hapus" class="btn-table" style="color: #dc2626; background: none; border: 0; cursor: pointer; font: inherit;"><i class="fa-solid fa-trash"></i> Hapus</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php if (!$baris): ?>
              <tr><td colspan="<?= count($cfg['tabel_kolom']) + 1 ?>" style="text-align: center; color: var(--text-muted); padding: 24px;">Belum ada data.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>
