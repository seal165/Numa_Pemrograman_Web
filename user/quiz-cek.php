<?php
/*
 * quiz-cek.php - dipanggil lewat fetch() dari quiz-kerjakan.php setiap kali siswa menjawab satu soal.
 * Server membalas: benar/salah, jawaban yang benar, dan CARA PENYELESAIAN CEPAT (pembahasan).
 * Jawaban pertama dikunci di session, jadi tidak bisa diganti setelah kunci jawaban terlihat.
 */
require_once __DIR__ . '/../includes/config.php';
header('Content-Type: application/json; charset=utf-8');

function keluarJson(int $kode, array $isi): void
{
    http_response_code($kode);
    echo json_encode($isi, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!sudahLogin() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    keluarJson(403, ['ok' => false, 'pesan' => 'Tidak diizinkan']);
}
$sesi = $_SESSION['kuis_aktif'] ?? null;
if (!$sesi || !hash_equals($sesi['token'], (string)($_POST['token'] ?? ''))) {
    keluarJson(422, ['ok' => false, 'pesan' => 'Sesi kuis tidak valid']);
}
$idSoal = (int)($_POST['id_soal'] ?? 0);
if (!in_array($idSoal, $sesi['soal'], true)) {
    keluarJson(422, ['ok' => false, 'pesan' => 'Soal tidak ada di sesi ini']);
}

$opsi = qAll('SELECT id_opsi, label, teks, is_benar FROM tb_opsi_jawaban WHERE id_soal = ? ORDER BY label', [$idSoal]);
$pembahasan = (string)qVal('SELECT pembahasan FROM tb_soal WHERE id_soal = ?', [$idSoal], '');

if (isset($sesi['jawab'][$idSoal])) {
    $idPilih = (int)$sesi['jawab'][$idSoal];                 // sudah pernah dijawab: pakai jawaban pertama
} else {
    $idPilih = (int)($_POST['id_opsi'] ?? 0);
    $valid = false;
    foreach ($opsi as $o) {
        if ((int)$o['id_opsi'] === $idPilih) {
            $valid = true;
        }
    }
    if (!$valid) {
        $idPilih = 0;                                         // 0 = tidak dijawab / waktu habis
    }
    $_SESSION['kuis_aktif']['jawab'][$idSoal] = $idPilih;
}

$benar = null;
foreach ($opsi as $o) {
    if ((int)$o['is_benar'] === 1) {
        $benar = $o;
    }
}
keluarJson(200, [
    'ok'          => true,
    'habis'       => $idPilih === 0,
    'benar'       => $benar !== null && (int)$benar['id_opsi'] === $idPilih,
    'id_pilih'    => $idPilih,
    'id_benar'    => $benar ? (int)$benar['id_opsi'] : 0,
    'label_benar' => $benar['label'] ?? '',
    'teks_benar'  => $benar['teks'] ?? '',
    'pembahasan'  => $pembahasan,
]);
