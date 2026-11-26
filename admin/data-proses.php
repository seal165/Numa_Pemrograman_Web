<?php
/*
 * data-proses.php - memproses form dari admin-data.php (padanan categories-proses.php di modul).
 *   tombol "simpan" = CREATE, "edit" = UPDATE, "hapus" = DELETE.
 */
require_once __DIR__ . '/../includes/config.php';
wajibAdmin('../');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin-data.php');
}
cekCsrf('admin-data.php');

$kode = $_POST['t'] ?? '';
$cfg = crudCfg($kode);
if (!$cfg) {
    setFlash('error', 'Data yang diminta tidak dikenal.');
    redirect('admin-data.php');
}
$filter = (int)($_POST['f'] ?? 0);
$balik = 'admin-data.php?t=' . urlencode($kode) . ($filter ? '&f=' . $filter : '');

try {
    if (isset($_POST['simpan']) || isset($_POST['edit'])) {
        $id = isset($_POST['edit']) ? (int)($_POST['id'] ?? 0) : 0;
        if (isset($_POST['edit']) && !qRow('SELECT 1 FROM ' . $cfg['tabel'] . ' WHERE ' . $cfg['pk'] . ' = ?', [$id])) {
            setFlash('error', 'Data yang mau diubah tidak ditemukan.');
            redirect($balik);
        }
        [$nilai, $errors] = crudValidasi($cfg, $_POST);
        if ($errors) {
            $_SESSION['old_crud'][$kode] = array_map(fn($x) => (string)($x ?? ''), $nilai);
            setFlash('error', implode(' ', $errors));
            redirect($balik . ($id ? '&edit=' . $id : ''));
        }
        if ($id) {
            crudUbah($cfg, $id, $nilai);
            setFlash('sukses', $cfg['judul'] . ' berhasil diperbarui.');
        } else {
            crudTambah($cfg, $nilai);
            setFlash('sukses', $cfg['judul'] . ' baru berhasil ditambahkan.');
        }
        redirect($balik);
    }

    if (isset($_POST['hapus'])) {
        $id = (int)($_POST['id'] ?? 0);
        if (!qRow('SELECT 1 FROM ' . $cfg['tabel'] . ' WHERE ' . $cfg['pk'] . ' = ?', [$id])) {
            setFlash('error', 'Data tidak ditemukan.');
            redirect($balik);
        }
        crudHapus($cfg, $id);
        setFlash('sukses', $cfg['judul'] . ' berhasil dihapus.');
        redirect($balik);
    }
} catch (Throwable $ex) {
    setFlash('error', 'Terjadi kesalahan pada database, perubahan tidak disimpan.');
}
redirect($balik);
