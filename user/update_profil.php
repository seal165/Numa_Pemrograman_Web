<?php
/*
 * update_profil.php
 * Dipanggil lewat fetch() dari dashboard.js pas siswa menyimpan perubahan profil.
 * Perubahan disimpan ke database (tb_users) dan session, jadi nama di navbar semua halaman ikut berubah.
 */
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json; charset=utf-8');

function jsonKeluar(int $kode, array $isi): void
{
    http_response_code($kode);
    echo json_encode($isi, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!sudahLogin() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonKeluar(403, ['ok' => false, 'pesan' => 'Tidak diizinkan']);
}

$idUser = (int)user()['id'];
$nama = trim($_POST['nama'] ?? '');
$email = trim($_POST['email'] ?? user()['email']);
$sandi = $_POST['sandi'] ?? '';

if (mb_strlen($nama) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonKeluar(422, ['ok' => false, 'pesan' => 'Nama minimal 3 huruf dan email harus valid']);
}
if ($sandi !== '' && strlen($sandi) < 6) {
    jsonKeluar(422, ['ok' => false, 'pesan' => 'Kata sandi baru minimal 6 karakter']);
}
// email tidak boleh dipakai akun lain
if (qVal('SELECT COUNT(*) FROM tb_users WHERE LOWER(email) = ? AND id_user <> ?', [mb_strtolower($email), $idUser], 0) > 0) {
    jsonKeluar(422, ['ok' => false, 'pesan' => 'Email itu sudah dipakai akun lain']);
}

if ($sandi !== '') {
    qExec('UPDATE tb_users SET nama = ?, email = ?, password_hash = ? WHERE id_user = ?', [$nama, $email, password_hash($sandi, PASSWORD_DEFAULT), $idUser]);
} else {
    qExec('UPDATE tb_users SET nama = ?, email = ? WHERE id_user = ?', [$nama, $email, $idUser]);
}

// session ikut diperbarui
$_SESSION['user']['nama'] = $nama;
$_SESSION['user']['email'] = $email;

echo json_encode(['ok' => true, 'nama' => $nama, 'email' => $email], JSON_UNESCAPED_UNICODE);
