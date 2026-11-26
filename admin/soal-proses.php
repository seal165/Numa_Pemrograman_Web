<?php
/*
 * soal-proses.php - menyimpan seluruh soal satu kuis (CREATE / UPDATE / DELETE soal + pilihan jawaban).
 * Soal yang ada di database tetapi tidak ikut terkirim dianggap dihapus oleh admin.
 */
require_once __DIR__ . '/../includes/config.php';
wajibAdmin('../');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin-kursus.php');
}
cekCsrf('admin-kursus.php');

$idKuis = (int)($_POST['kuis'] ?? 0);
$kuis = qRow('SELECT * FROM tb_kuis WHERE id_kuis = ?', [$idKuis]);
if (!$kuis) {
    setFlash('error', 'Kuis tidak ditemukan.');
    redirect('admin-kursus.php');
}
$balik = 'admin-kelola-soal.php?id=' . (int)$kuis['id_kursus'] . '&kuis=' . $idKuis;

// ---- rapikan & validasi kiriman form ----
$kiriman = [];
$errors = [];
$nomor = 0;
foreach ((array)($_POST['soal'] ?? []) as $s) {
    $nomor++;
    $pertanyaan = trim($s['pertanyaan'] ?? '');
    $pembahasan = trim($s['pembahasan'] ?? '');
    $benarIdx = (int)($s['benar'] ?? -1);
    $opsiMentah = array_values((array)($s['opsi'] ?? []));
    // buang pilihan kosong; ingat posisi jawaban benar setelah pilihan kosong dibuang
    $opsi = [];
    $benarBaru = -1;
    foreach ($opsiMentah as $j => $teks) {
        $teks = trim((string)$teks);
        if ($teks === '') {
            continue;
        }
        if ($j === $benarIdx) {
            $benarBaru = count($opsi);
        }
        $opsi[] = $teks;
    }
    if ($pertanyaan === '') {
        $errors[] = "Soal $nomor: pertanyaan belum diisi.";
    }
    if (count($opsi) < 2) {
        $errors[] = "Soal $nomor: minimal 2 pilihan jawaban.";
    } elseif (count($opsi) > 4) {
        $errors[] = "Soal $nomor: maksimal 4 pilihan jawaban.";
    }
    if ($benarBaru < 0) {
        $errors[] = "Soal $nomor: tandai satu jawaban yang benar (yang terisi).";
    }
    $kiriman[] = ['id' => (int)($s['id'] ?? 0), 'pertanyaan' => $pertanyaan, 'pembahasan' => $pembahasan, 'opsi' => $opsi, 'benar' => max(0, $benarBaru)];
}

if ($errors) {
    // kembalikan isian (pilihan tetap sesuai yang diketik) supaya admin tidak mengetik ulang
    $_SESSION['old_soal'][$idKuis] = $kiriman;
    setFlash('error', implode(' ', $errors));
    redirect($balik);
}

$pdo = db();
try {
    $pdo->beginTransaction();
    $ada = array_map('intval', array_column(qAll('SELECT id_soal FROM tb_soal WHERE id_kuis = ?', [$idKuis]), 'id_soal'));
    $dipertahankan = [];
    $baru = 0;
    $diubah = 0;

    foreach ($kiriman as $s) {
        if ($s['id'] > 0 && in_array($s['id'], $ada, true)) {
            // UPDATE soal yang sudah ada
            qExec('UPDATE tb_soal SET pertanyaan = ?, pembahasan = ? WHERE id_soal = ?', [$s['pertanyaan'], $s['pembahasan'] !== '' ? $s['pembahasan'] : null, $s['id']]);
            $idSoal = $s['id'];
            $diubah++;
        } else {
            // CREATE soal baru
            qExec('INSERT INTO tb_soal (id_kuis, pertanyaan, pembahasan) VALUES (?, ?, ?)', [$idKuis, $s['pertanyaan'], $s['pembahasan'] !== '' ? $s['pembahasan'] : null]);
            $idSoal = idTerakhir();
            $baru++;
        }
        $dipertahankan[] = $idSoal;

        // sinkronkan pilihan jawaban per label (A, B, C, D) tanpa menghapus-lalu-membuat ulang,
        // supaya riwayat jawaban siswa pada pilihan yang tetap ada tidak hilang
        $opsiAda = [];
        foreach (qAll('SELECT id_opsi, label FROM tb_opsi_jawaban WHERE id_soal = ?', [$idSoal]) as $o) {
            $opsiAda[$o['label']] = (int)$o['id_opsi'];
        }
        foreach ($s['opsi'] as $j => $teks) {
            $label = chr(65 + $j);
            $benar = $j === $s['benar'] ? 1 : 0;
            if (isset($opsiAda[$label])) {
                qExec('UPDATE tb_opsi_jawaban SET teks = ?, is_benar = ? WHERE id_opsi = ?', [$teks, $benar, $opsiAda[$label]]);
                unset($opsiAda[$label]);
            } else {
                qExec('INSERT INTO tb_opsi_jawaban (id_soal, label, teks, is_benar) VALUES (?, ?, ?, ?)', [$idSoal, $label, $teks, $benar]);
            }
        }
        foreach ($opsiAda as $idOpsiSisa) {                 // pilihan yang dikosongkan = dihapus
            qExec('DELETE FROM tb_opsi_jawaban WHERE id_opsi = ?', [$idOpsiSisa]);
        }
    }

    // DELETE soal yang dihapus admin dari form
    $hapus = array_diff($ada, $dipertahankan);
    foreach ($hapus as $idSoal) {
        qExec('DELETE FROM tb_soal WHERE id_soal = ?', [$idSoal]);
    }
    $pdo->commit();
    setFlash('sukses', "Soal tersimpan: $baru ditambahkan, $diubah diperbarui, " . count($hapus) . ' dihapus.');
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('error', 'Terjadi kesalahan pada database, soal tidak disimpan.');
}
redirect($balik);
