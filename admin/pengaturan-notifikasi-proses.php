<?php
/*
 * pengaturan-notifikasi-proses.php - UPDATE tabel tb_pengaturan_notifikasi milik admin yang login.
 *   aksi=simpan menyimpan form, aksi=reset mengembalikan ke bawaan.
 */
require_once __DIR__ . '/../includes/config.php';
wajibAdmin('../');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin-pengaturan-notifikasi.php');
}
cekCsrf('admin-pengaturan-notifikasi.php');
$id = (int)user()['id'];
$aksi = $_POST['aksi'] ?? '';

try {
    if ($aksi === 'reset') {
        $nilai = [1, 1, 0, 0, 'Instan', null, null];
        $pesan = 'Pengaturan notifikasi dikembalikan ke bawaan.';
    } else {
        $frekuensi = $_POST['frekuensi'] ?? 'Instan';
        if (!in_array($frekuensi, ['Instan', 'Harian', 'Mingguan', 'Nonaktif'], true)) {
            setFlash('error', 'Frekuensi ringkasan tidak valid.');
            redirect('admin-pengaturan-notifikasi.php');
        }
        $jam = function (string $k) {
            $v = trim($_POST[$k] ?? '');
            return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? $v . ':00' : null;
        };
        $nilai = [isset($_POST['kanal_email']) ? 1 : 0, isset($_POST['kanal_push']) ? 1 : 0, isset($_POST['kanal_wa']) ? 1 : 0, isset($_POST['kanal_sms']) ? 1 : 0,
                  $frekuensi, $jam('jam_mulai'), $jam('jam_akhir')];
        $pesan = 'Pengaturan notifikasi berhasil disimpan.';
    }
    qExec('INSERT INTO tb_pengaturan_notifikasi (id_user, kanal_email, kanal_push, kanal_wa, kanal_sms, frekuensi, jam_tenang_mulai, jam_tenang_akhir)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?)
           ON DUPLICATE KEY UPDATE kanal_email = VALUES(kanal_email), kanal_push = VALUES(kanal_push), kanal_wa = VALUES(kanal_wa),
             kanal_sms = VALUES(kanal_sms), frekuensi = VALUES(frekuensi), jam_tenang_mulai = VALUES(jam_tenang_mulai), jam_tenang_akhir = VALUES(jam_tenang_akhir)',
        array_merge([$id], $nilai));
    setFlash('sukses', $pesan);
} catch (Throwable $ex) {
    setFlash('error', 'Terjadi kesalahan pada database, pengaturan tidak disimpan.');
}
redirect('admin-pengaturan-notifikasi.php');
