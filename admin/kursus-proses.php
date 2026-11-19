<?php
/*
 * kursus-proses.php - memproses form kursus (padanan categories-proses.php di Modul CRUD I).
 *   tombol "simpan" = CREATE, tombol "edit" = UPDATE, tombol "hapus" = DELETE.
 * Halaman daftar (READ) ada di admin-kursus.php.
 */
require_once __DIR__ . '/../includes/config.php';
wajibAdmin('../');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin-kursus.php');
}
cekCsrf('admin-kursus.php');

try {
    // ---------------------------------------------------------------- CREATE
    if (isset($_POST['simpan'])) {
        [$nilai, $errors] = inputKursus($_POST);
        $thumb = null;
        if (!$errors) {
            $thumb = uploadThumbnail($_FILES['thumbnail'] ?? null, $errUpload);
            if ($errUpload) {
                $errors[] = $errUpload;
            }
        }
        if ($errors) {
            $_SESSION['old_kursus'] = $nilai;                 // isi form dipertahankan
            setFlash('error', implode(' ', $errors));
            redirect('admin-tambah-kursus.php');
        }
        qExec('INSERT INTO tb_kursus (nama, kategori, tingkat, deskripsi, thumbnail, status, ikon, warna, dibuat_oleh) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$nilai['nama'], $nilai['kategori'], $nilai['tingkat'], $nilai['deskripsi'], $thumb, $nilai['status'], $nilai['ikon'], $nilai['warna'], (int)user()['id']]);
        setFlash('sukses', 'Kursus "' . $nilai['nama'] . '" berhasil ditambahkan.');
        redirect('admin-kursus.php');
    }

    // ---------------------------------------------------------------- UPDATE
    if (isset($_POST['edit'])) {
        $id = (int)($_POST['id'] ?? 0);
        $lama = qRow('SELECT * FROM tb_kursus WHERE id_kursus = ?', [$id]);
        if (!$lama) {
            setFlash('error', 'Kursus yang mau diubah tidak ditemukan.');
            redirect('admin-kursus.php');
        }
        [$nilai, $errors] = inputKursus($_POST);
        $thumbBaru = null;
        if (!$errors) {
            $thumbBaru = uploadThumbnail($_FILES['thumbnail'] ?? null, $errUpload);
            if ($errUpload) {
                $errors[] = $errUpload;
            }
        }
        if ($errors) {
            $_SESSION['old_kursus'] = $nilai;
            setFlash('error', implode(' ', $errors));
            redirect('admin-edit-kursus.php?id=' . $id);
        }
        $thumb = $lama['thumbnail'];
        if ($thumbBaru) {                                     // ganti gambar: file lama dihapus
            hapusThumbnail($lama['thumbnail']);
            $thumb = $thumbBaru;
        } elseif (!empty($_POST['hapus_thumbnail'])) {        // centang "hapus gambar"
            hapusThumbnail($lama['thumbnail']);
            $thumb = null;
        }
        qExec('UPDATE tb_kursus SET nama = ?, kategori = ?, tingkat = ?, deskripsi = ?, thumbnail = ?, status = ?, ikon = ?, warna = ? WHERE id_kursus = ?',
            [$nilai['nama'], $nilai['kategori'], $nilai['tingkat'], $nilai['deskripsi'], $thumb, $nilai['status'], $nilai['ikon'], $nilai['warna'], $id]);
        setFlash('sukses', 'Perubahan kursus "' . $nilai['nama'] . '" berhasil disimpan.');
        redirect('admin-kursus.php');
    }

    // ---------------------------------------------------------------- DELETE
    if (isset($_POST['hapus'])) {
        $id = (int)($_POST['id'] ?? 0);
        $lama = qRow('SELECT * FROM tb_kursus WHERE id_kursus = ?', [$id]);
        if (!$lama) {
            setFlash('error', 'Kursus tidak ditemukan.');
            redirect('admin-kursus.php');
        }
        hapusThumbnail($lama['thumbnail']);
        // materi, kuis, soal, dan flashcard milik kursus ikut terhapus (ON DELETE CASCADE di database)
        qExec('DELETE FROM tb_kursus WHERE id_kursus = ?', [$id]);
        setFlash('sukses', 'Kursus "' . $lama['nama'] . '" berhasil dihapus.');
        redirect('admin-kursus.php');
    }
} catch (Throwable $ex) {
    setFlash('error', 'Terjadi kesalahan pada database, perubahan tidak disimpan.');
}
redirect('admin-kursus.php');
