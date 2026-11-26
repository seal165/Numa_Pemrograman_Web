<?php
/*
 * pengguna-proses.php - CREATE / UPDATE / DELETE pengguna (tabel tb_users).
 *   tombol "simpan" = CREATE, "edit" = UPDATE, "hapus" = DELETE.
 */
require_once __DIR__ . '/../includes/config.php';
wajibAdmin('../');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin-pengguna.php');
}
cekCsrf('admin-pengguna.php');
$idSaya = (int)user()['id'];

try {
    // ---------------------------------------------------------------- CREATE
    if (isset($_POST['simpan'])) {
        [$n, $errors] = inputPengguna($_POST, null);
        if ($errors) {
            unset($n['password']);
            $_SESSION['old_pengguna'] = $n;
            setFlash('error', implode(' ', $errors));
            redirect('admin-tambah-pengguna.php');
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            qExec('INSERT INTO tb_users (username, email, nama, password_hash, role, status, no_telepon, jabatan, bio) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$n['username'], $n['email'], $n['nama'], password_hash($n['password'], PASSWORD_DEFAULT), $n['role'], $n['status'],
                 $n['no_telepon'] ?: null, $n['jabatan'] ?: null, $n['bio'] ?: null]);
            $idBaru = idTerakhir();
            qExec('INSERT INTO tb_statistik_user (id_user) VALUES (?)', [$idBaru]);
            qExec('INSERT INTO tb_pengaturan_notifikasi (id_user) VALUES (?)', [$idBaru]);
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        setFlash('sukses', 'Pengguna "' . $n['nama'] . '" berhasil ditambahkan.');
        redirect('admin-pengguna.php');
    }

    // ---------------------------------------------------------------- UPDATE
    if (isset($_POST['edit'])) {
        $id = (int)($_POST['id'] ?? 0);
        $lama = qRow('SELECT * FROM tb_users WHERE id_user = ?', [$id]);
        if (!$lama) {
            setFlash('error', 'Pengguna yang mau diubah tidak ditemukan.');
            redirect('admin-pengguna.php');
        }
        [$n, $errors] = inputPengguna($_POST, $id);
        // jangan sampai admin terakhir kehilangan akses
        $adminAktifLama = $lama['role'] === 'Admin' && $lama['status'] === 'Aktif';
        $adminAktifBaru = $n['role'] === 'Admin' && $n['status'] === 'Aktif';
        if (!$errors && $adminAktifLama && !$adminAktifBaru) {
            if ($id === $idSaya) {
                $errors[] = 'Kamu tidak bisa menurunkan atau menonaktifkan akunmu sendiri.';
            } elseif (jumlahAdminAktif($id) < 1) {
                $errors[] = 'Harus tersisa minimal satu admin aktif.';
            }
        }
        if ($errors) {
            unset($n['password']);
            $_SESSION['old_pengguna'] = $n;
            setFlash('error', implode(' ', $errors));
            redirect('admin-edit-pengguna.php?id=' . $id);
        }
        $kolom = 'nama = ?, username = ?, email = ?, role = ?, status = ?, no_telepon = ?, jabatan = ?, bio = ?';
        $param = [$n['nama'], $n['username'], $n['email'], $n['role'], $n['status'], $n['no_telepon'] ?: null, $n['jabatan'] ?: null, $n['bio'] ?: null];
        if ($n['password'] !== '') {
            $kolom .= ', password_hash = ?';
            $param[] = password_hash($n['password'], PASSWORD_DEFAULT);
        }
        $param[] = $id;
        qExec("UPDATE tb_users SET $kolom WHERE id_user = ?", $param);
        setFlash('sukses', 'Data pengguna "' . $n['nama'] . '" berhasil diperbarui.');
        redirect('admin-pengguna.php');
    }

    // ---------------------------------------------------------------- DELETE
    if (isset($_POST['hapus'])) {
        $id = (int)($_POST['id'] ?? 0);
        $lama = qRow('SELECT * FROM tb_users WHERE id_user = ?', [$id]);
        if (!$lama) {
            setFlash('error', 'Pengguna tidak ditemukan.');
            redirect('admin-pengguna.php');
        }
        if ($id === $idSaya) {
            setFlash('error', 'Kamu tidak bisa menghapus akunmu sendiri lewat halaman ini.');
            redirect('admin-pengguna.php');
        }
        if ($lama['role'] === 'Admin' && $lama['status'] === 'Aktif' && jumlahAdminAktif($id) < 1) {
            setFlash('error', 'Harus tersisa minimal satu admin aktif.');
            redirect('admin-pengguna.php');
        }
        // sesi, jawaban, progres, statistik, pertemanan, dll. ikut terhapus (ON DELETE CASCADE)
        qExec('DELETE FROM tb_users WHERE id_user = ?', [$id]);
        setFlash('sukses', 'Pengguna "' . $lama['nama'] . '" berhasil dihapus.');
        redirect('admin-pengguna.php');
    }
} catch (Throwable $ex) {
    setFlash('error', 'Terjadi kesalahan pada database, perubahan tidak disimpan.');
}
redirect('admin-pengguna.php');
