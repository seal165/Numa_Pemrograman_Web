<?php
/*
 * pengaturan-proses.php - memproses form di admin-pengaturan.php:
 *   simpan      = UPDATE profil admin (+ ganti kata sandi bila diisi)
 *   foto        = UPDATE foto profil (upload)       hapus_foto = hapus foto profil
 *   hapus_akun  = DELETE akun admin ini             reset_data = hapus data pengguna siswa, kursus, laporan, notifikasi
 */
require_once __DIR__ . '/../includes/config.php';
wajibAdmin('../');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin-pengaturan.php');
}
cekCsrf('admin-pengaturan.php');
$id = (int)user()['id'];
$aksi = $_POST['aksi'] ?? '';
$saya = qRow('SELECT * FROM tb_users WHERE id_user = ?', [$id]);

try {
    // ------------------------------------------------------------ UPDATE profil + kata sandi
    if ($aksi === 'simpan') {
        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telp = trim($_POST['no_telepon'] ?? '');
        $jabatan = trim($_POST['jabatan'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $lama = (string)($_POST['password_lama'] ?? '');
        $baru = (string)($_POST['password_baru'] ?? '');
        $konfirmasi = (string)($_POST['password_konfirmasi'] ?? '');
        $err = [];
        if (mb_strlen($nama) < 3 || mb_strlen($nama) > 150) {
            $err[] = 'Nama harus 3-150 karakter.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $err[] = 'Email tidak valid.';
        } elseif (qVal('SELECT COUNT(*) FROM tb_users WHERE LOWER(email) = ? AND id_user <> ?', [mb_strtolower($email), $id], 0) > 0) {
            $err[] = 'Email sudah dipakai akun lain.';
        }
        if (mb_strlen($telp) > 20 || !preg_match('/^[0-9+\-\s()]*$/', $telp)) {
            $err[] = 'Nomor telepon maksimal 20 karakter (angka, +, -, spasi).';
        }
        if (mb_strlen($jabatan) > 100 || mb_strlen($bio) > 1000) {
            $err[] = 'Jabatan maksimal 100 dan bio maksimal 1000 karakter.';
        }
        $gantiSandi = ($lama !== '' || $baru !== '' || $konfirmasi !== '');
        if ($gantiSandi) {
            if (!password_verify($lama, $saya['password_hash'])) {
                $err[] = 'Kata sandi lama salah.';
            } elseif (strlen($baru) < 6) {
                $err[] = 'Kata sandi baru minimal 6 karakter.';
            } elseif ($baru !== $konfirmasi) {
                $err[] = 'Konfirmasi kata sandi baru tidak sama.';
            }
        }
        if ($err) {
            setFlash('error', implode(' ', $err));
            redirect('admin-pengaturan.php');
        }
        if ($gantiSandi) {
            qExec('UPDATE tb_users SET nama = ?, email = ?, no_telepon = ?, jabatan = ?, bio = ?, password_hash = ? WHERE id_user = ?',
                [$nama, $email, $telp ?: null, $jabatan ?: null, $bio ?: null, password_hash($baru, PASSWORD_DEFAULT), $id]);
        } else {
            qExec('UPDATE tb_users SET nama = ?, email = ?, no_telepon = ?, jabatan = ?, bio = ? WHERE id_user = ?',
                [$nama, $email, $telp ?: null, $jabatan ?: null, $bio ?: null, $id]);
        }
        setFlash('sukses', 'Pengaturan berhasil disimpan' . ($gantiSandi ? ' (kata sandi ikut diganti).' : '.'));
        redirect('admin-pengaturan.php');
    }

    // ------------------------------------------------------------ UPDATE / DELETE foto
    if ($aksi === 'foto') {
        $baru = uploadFotoProfil($_FILES['foto'] ?? null, $errUpload);
        if (!$baru) {
            setFlash('error', $errUpload ?: 'Foto gagal diupload.');
            redirect('admin-pengaturan.php');
        }
        hapusFotoProfil($saya['foto']);
        qExec('UPDATE tb_users SET foto = ? WHERE id_user = ?', [$baru, $id]);
        setFlash('sukses', 'Foto profil berhasil diganti.');
        redirect('admin-pengaturan.php');
    }
    if ($aksi === 'hapus_foto') {
        hapusFotoProfil($saya['foto']);
        qExec('UPDATE tb_users SET foto = NULL WHERE id_user = ?', [$id]);
        setFlash('sukses', 'Foto profil dihapus.');
        redirect('admin-pengaturan.php');
    }

    // ------------------------------------------------------------ DELETE akun sendiri
    if ($aksi === 'hapus_akun') {
        if (jumlahAdminAktif($id) < 1) {
            setFlash('error', 'Akun ini adalah satu-satunya admin aktif, tidak bisa dihapus.');
            redirect('admin-pengaturan.php');
        }
        hapusFotoProfil($saya['foto']);
        qExec('DELETE FROM tb_users WHERE id_user = ?', [$id]);
        keluarkanUser();
        session_start();
        setFlash('sukses', 'Akun admin berhasil dihapus.');
        redirect('../login.php');
    }

    // ------------------------------------------------------------ DELETE massal
    if ($aksi === 'reset_data') {
        if (($_POST['konfirmasi'] ?? '') !== 'RESET') {
            setFlash('error', 'Reset dibatalkan: kata konfirmasi tidak sesuai.');
            redirect('admin-pengaturan.php');
        }
        foreach (qAll('SELECT thumbnail FROM tb_kursus WHERE thumbnail IS NOT NULL') as $k) {
            hapusThumbnail($k['thumbnail']);
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            qExec("DELETE FROM tb_users WHERE role = 'Siswa'");     // sesi, progres, statistik, dll. ikut terhapus
            qExec('DELETE FROM tb_kursus');                           // materi, kuis, soal, flashcard ikut terhapus
            qExec('DELETE FROM tb_laporan');
            qExec('DELETE FROM tb_laporan_konten');
            qExec('DELETE FROM tb_notifikasi');
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        setFlash('sukses', 'Data siswa, kursus, laporan, dan notifikasi sudah direset. Akun admin tetap ada.');
        redirect('admin-pengaturan.php');
    }
} catch (Throwable $ex) {
    setFlash('error', 'Terjadi kesalahan pada database, perubahan tidak disimpan.');
}
redirect('admin-pengaturan.php');
