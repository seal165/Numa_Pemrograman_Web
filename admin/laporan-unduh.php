<?php
/*
 * laporan-unduh.php
 *   ?id=ID                  -> unduh laporan yang sudah dibuat (sesuai format: CSV / Excel / PDF-cetak)
 *   ?pratinjau=1&...        -> pratinjau data dari form Buat Laporan (tabel HTML, 50 baris pertama)
 *   ?cepat=pengguna         -> ekspor cepat data pengguna (CSV)
 * Data selalu diambil langsung dari database saat itu juga.
 */
require_once __DIR__ . '/../includes/config.php';
wajibAdmin('../');

$pratinjau = isset($_GET['pratinjau']);
$format = 'CSV';
$namaFile = 'laporan';

if (isset($_GET['id'])) {
    $lap = qRow('SELECT * FROM tb_laporan WHERE id_laporan = ?', [(int)$_GET['id']]);
    if (!$lap) {
        setFlash('error', 'Laporan tidak ditemukan.');
        redirect('admin-laporan.php');
    }
    $kodeJenis = array_search($lap['jenis'], array_map(fn($j) => $j[0], JENIS_LAPORAN), true) ?: 'pengguna';
    $mulai = $lap['periode_mulai'];
    $akhir = $lap['periode_akhir'];
    $format = $lap['format'];
    $judul = $lap['nama'];
    $f = [];
} elseif (isset($_GET['cepat'])) {
    $kodeJenis = 'pengguna';
    [$mulai, $akhir] = periodePreset('');
    $akhir = date('Y-m-d');
    $judul = 'Ekspor Data Pengguna';
    $f = [];
} else {
    $kodeJenis = $_GET['jenis_laporan'] ?? 'pengguna';
    if (!isset(JENIS_LAPORAN[$kodeJenis])) {
        $kodeJenis = 'pengguna';
    }
    $mulai = $_GET['tgl_mulai'] ?? '';
    $akhir = $_GET['tgl_akhir'] ?? '';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $mulai) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $akhir)) {
        [$mulai, $akhir] = periodePreset((string)($_GET['preset'] ?? ''));
    }
    $judul = 'Pratinjau ' . JENIS_LAPORAN[$kodeJenis][1];
    $f = [
        'kategori' => str_starts_with((string)($_GET['kategori'] ?? ''), 'Semua') ? '' : (string)($_GET['kategori'] ?? ''),
        'tingkat'  => str_starts_with((string)($_GET['tingkat'] ?? ''), 'Semua') ? '' : (string)($_GET['tingkat'] ?? ''),
        'aktif' => isset($_GET['f_aktif']), 'nonaktif' => isset($_GET['f_nonaktif']), 'publish' => isset($_GET['f_publish']),
    ];
}
[$kolom, $baris] = dataLaporan($kodeJenis, $mulai, $akhir, $f);
$namaFile = 'numa-' . $kodeJenis . '-' . $mulai . '_' . $akhir;

if (!$pratinjau && $format === 'CSV') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $namaFile . '.csv"');
    echo "\xEF\xBB\xBF" . csvString($kolom, $baris);        // BOM supaya Excel membaca UTF-8 dengan benar
    exit;
}
if (!$pratinjau && $format === 'XLSX') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $namaFile . '.xls"');
    echo "\xEF\xBB\xBF";
}
$batas = $pratinjau ? 50 : count($baris);
$cetakOtomatis = !$pratinjau && $format === 'PDF';
?>
<?php if ($pratinjau || $format !== 'XLSX'): ?><!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><title><?= e($judul) ?></title>
<style>
  body { font-family: system-ui, sans-serif; margin: 24px; color: #0f172a; }
  h1 { font-size: 20px; margin: 0 0 4px; } p { color: #64748b; font-size: 13px; margin: 0 0 16px; }
  table { border-collapse: collapse; width: 100%; font-size: 12.5px; }
  th, td { border: 1px solid #cbd5e1; padding: 6px 9px; text-align: left; vertical-align: top; }
  th { background: #eef2ff; }
  @media print { body { margin: 8px; } }
</style></head><body>
<?php endif; ?>
<h1><?= e($judul) ?></h1>
<p>Periode <?= e($mulai) ?> s/d <?= e($akhir) ?> &bull; <?= count($baris) ?> baris<?= $pratinjau && count($baris) > 50 ? ' (pratinjau menampilkan 50 pertama)' : '' ?> &bull; dibuat <?= e(tanggalIndo()) ?></p>
<table>
  <thead><tr><?php foreach ($kolom as $k): ?><th><?= e($k) ?></th><?php endforeach; ?></tr></thead>
  <tbody>
  <?php foreach (array_slice($baris, 0, $batas) as $b): ?>
    <tr><?php foreach ($b as $sel): ?><td><?= e((string)$sel) ?></td><?php endforeach; ?></tr>
  <?php endforeach; ?>
  <?php if (!$baris): ?><tr><td colspan="<?= max(1, count($kolom)) ?>">Tidak ada data pada periode ini.</td></tr><?php endif; ?>
  </tbody>
</table>
<?php if ($cetakOtomatis): ?><script>window.onload = function () { window.print(); };</script><?php endif; ?>
<?php if ($pratinjau || $format !== 'XLSX'): ?></body></html><?php endif; ?>
