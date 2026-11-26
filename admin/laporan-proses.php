<?php
/*
 * laporan-proses.php - CREATE (buat) dan DELETE (hapus) laporan di tabel tb_laporan.
 * Laporan dibuat dari data nyata di database; file unduhan dibangun saat diunduh (laporan-unduh.php).
 */
require_once __DIR__ . '/../includes/config.php';
wajibAdmin('../');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin-laporan.php');
}
cekCsrf('admin-laporan.php');

try {
    // ---------------------------------------------------------------- CREATE
    if (isset($_POST['buat'])) {
        $jenisKode = $_POST['jenis_laporan'] ?? '';
        if (!isset(JENIS_LAPORAN[$jenisKode])) {
            setFlash('error', 'Pilih jenis laporan terlebih dahulu.');
            redirect('admin-buat-laporan.php');
        }
        $mulai = $_POST['tgl_mulai'] ?? '';
        $akhir = $_POST['tgl_akhir'] ?? '';
        $valid = fn($t) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) && strtotime($t) !== false;
        if (!$valid($mulai) || !$valid($akhir)) {
            [$mulai, $akhir] = periodePreset((string)($_POST['preset'] ?? ''));
        }
        if ($mulai > $akhir) {
            setFlash('error', 'Tanggal mulai tidak boleh setelah tanggal akhir.');
            redirect('admin-buat-laporan.php');
        }
        $formatMap = ['pdf' => 'PDF', 'excel' => 'XLSX', 'csv' => 'CSV'];
        $format = $formatMap[$_POST['format'] ?? 'pdf'] ?? 'PDF';

        [$kolom, $baris] = dataLaporan($jenisKode, $mulai, $akhir, [
            'kategori' => str_starts_with((string)($_POST['kategori'] ?? ''), 'Semua') ? '' : (string)($_POST['kategori'] ?? ''),
            'tingkat'  => str_starts_with((string)($_POST['tingkat'] ?? ''), 'Semua') ? '' : (string)($_POST['tingkat'] ?? ''),
            'aktif' => isset($_POST['f_aktif']), 'nonaktif' => isset($_POST['f_nonaktif']), 'publish' => isset($_POST['f_publish']),
        ]);
        [$jenisNama, $judul] = JENIS_LAPORAN[$jenisKode];
        $nama = $judul . ' ' . date('j M', strtotime($mulai)) . ' - ' . date('j M Y', strtotime($akhir));

        qExec('INSERT INTO tb_laporan (id_admin, nama, jenis, periode_mulai, periode_akhir, format, ukuran, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [(int)user()['id'], mb_substr($nama, 0, 150), $jenisNama, $mulai, $akhir, $format, ukuranTeks(strlen(csvString($kolom, $baris))), 'Selesai']);
        setFlash('sukses', 'Laporan berhasil dibuat (' . count($baris) . ' baris data). Klik Unduh pada daftar laporan.');
        redirect('admin-laporan.php');
    }

    // ---------------------------------------------------------------- DELETE
    if (isset($_POST['hapus'])) {
        $id = (int)($_POST['id'] ?? 0);
        $ada = qRow('SELECT nama FROM tb_laporan WHERE id_laporan = ?', [$id]);
        if (!$ada) {
            setFlash('error', 'Laporan tidak ditemukan.');
            redirect('admin-laporan.php');
        }
        qExec('DELETE FROM tb_laporan WHERE id_laporan = ?', [$id]);
        setFlash('sukses', 'Laporan "' . $ada['nama'] . '" berhasil dihapus.');
        redirect('admin-laporan.php');
    }
} catch (Throwable $ex) {
    setFlash('error', 'Terjadi kesalahan pada database, laporan tidak diproses.');
}
redirect('admin-laporan.php');
