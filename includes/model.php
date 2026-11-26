<?php
/*
 * model.php
 * Logika aplikasi yang bicara ke database: XP & streak, kuis, kesalahan, misi,
 * toko hati, liga, pencapaian, dan jalur belajar.
 * (Bagian CRUD admin untuk kursus/soal/pengguna belum dibuat - menyusul di tahap berikutnya.)
 */

// =====================================================================
// XP, KOIN, STREAK, AKURASI
// =====================================================================

// tambah XP/koin ke user + catat di tb_xp_log. Streak naik kalau ini aktivitas pertama hari ini
// dan kemarin juga ada aktivitas; kalau kemarin kosong, streak mulai lagi dari 1.
function tambahXp(int $idUser, int $xp, string $sumber, int $koin = 0): void
{
    if ($xp <= 0 && $koin <= 0) {
        return;
    }
    qExec('INSERT IGNORE INTO tb_statistik_user (id_user) VALUES (?)', [$idUser]);

    if ($xp > 0) {
        $hariIni = (int)qVal('SELECT COUNT(*) FROM tb_xp_log WHERE id_user = ? AND DATE(tanggal) = CURDATE()', [$idUser], 0);
        if ($hariIni === 0) {
            $kemarin = (int)qVal('SELECT COUNT(*) FROM tb_xp_log WHERE id_user = ? AND DATE(tanggal) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)', [$idUser], 0);
            if ($kemarin > 0) {
                qExec('UPDATE tb_statistik_user SET streak = streak + 1 WHERE id_user = ?', [$idUser]);
            } else {
                qExec('UPDATE tb_statistik_user SET streak = 1 WHERE id_user = ?', [$idUser]);
            }
        }
        qExec('INSERT INTO tb_xp_log (id_user, sumber, xp) VALUES (?, ?, ?)', [$idUser, mb_substr($sumber, 0, 100), $xp]);
    }
    qExec('UPDATE tb_statistik_user SET xp = xp + ?, koin = koin + ? WHERE id_user = ?', [$xp, $koin, $idUser]);
    statUser(true);
}

// akurasi = persen jawaban benar dari semua jawaban kuis mode Normal
function perbaruiAkurasi(int $idUser): void
{
    $r = qRow("SELECT COUNT(*) AS total, COALESCE(SUM(js.is_benar), 0) AS benar
               FROM tb_jawaban_sesi js JOIN tb_sesi_kuis ss ON ss.id_sesi = js.id_sesi
               WHERE ss.id_user = ? AND ss.mode = 'Normal'", [$idUser]);
    $akurasi = ($r && (int)$r['total'] > 0) ? round($r['benar'] / $r['total'] * 100, 2) : 0;
    qExec('UPDATE tb_statistik_user SET akurasi = ? WHERE id_user = ?', [$akurasi, $idUser]);
}

// =====================================================================
// KURSUS & SOAL
// =====================================================================

// kursus yang sudah Publish (yang boleh dilihat siswa), lengkap dengan jumlah materi & soal
function kursusPublish(): array
{
    return qAll("SELECT k.*,
                   (SELECT COUNT(*) FROM tb_materi m WHERE m.id_kursus = k.id_kursus) AS jml_materi,
                   (SELECT COUNT(*) FROM tb_soal s JOIN tb_kuis q ON q.id_kuis = s.id_kuis WHERE q.id_kursus = k.id_kursus) AS jml_soal
                 FROM tb_kursus k WHERE k.status = 'Publish' ORDER BY k.id_kursus");
}

// akurasi per kursus untuk satu siswa, hasilnya [id_kursus => ['nama','total','benar','persen']]
function statistikKursus(int $idUser): array
{
    $rows = qAll("SELECT k.id_kursus, k.nama, COUNT(*) AS total, SUM(js.is_benar) AS benar
                  FROM tb_jawaban_sesi js
                  JOIN tb_sesi_kuis ss ON ss.id_sesi = js.id_sesi
                  JOIN tb_soal s ON s.id_soal = js.id_soal
                  JOIN tb_kuis q ON q.id_kuis = s.id_kuis
                  JOIN tb_kursus k ON k.id_kursus = q.id_kursus
                  WHERE ss.id_user = ?
                  GROUP BY k.id_kursus, k.nama", [$idUser]);
    $hasil = [];
    foreach ($rows as $r) {
        $total = (int)$r['total'];
        $hasil[(int)$r['id_kursus']] = [
            'nama'   => $r['nama'],
            'total'  => $total,
            'benar'  => (int)$r['benar'],
            'persen' => $total > 0 ? (int)round($r['benar'] / $total * 100) : 0,
        ];
    }
    return $hasil;
}

// tempelkan daftar opsi jawaban (A-D) ke tiap soal
function lengkapiOpsi(array $daftarSoal): array
{
    if (!$daftarSoal) {
        return [];
    }
    $ids = array_map(fn($s) => (int)$s['id_soal'], $daftarSoal);
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $opsi = qAll("SELECT id_opsi, id_soal, label, teks, is_benar FROM tb_opsi_jawaban WHERE id_soal IN ($ph) ORDER BY id_soal, label", $ids);
    $per = [];
    foreach ($opsi as $o) {
        $per[(int)$o['id_soal']][] = $o;
    }
    foreach ($daftarSoal as $i => $s) {
        $daftarSoal[$i]['opsi'] = $per[(int)$s['id_soal']] ?? [];
    }
    return $daftarSoal;
}

// semua soal milik satu kuis (kuis dari jalur belajar)
function soalDariKuis(int $idKuis): array
{
    return lengkapiOpsi(qAll('SELECT id_soal, id_kuis, pertanyaan, pembahasan FROM tb_soal WHERE id_kuis = ? ORDER BY id_soal', [$idKuis]));
}

// soal acak: dari satu kursus (materi spesifik) atau dari semua kursus Publish (mix adaptif)
function soalAcak(?int $idKursus, int $jumlah = 5): array
{
    $sql = "SELECT s.id_soal, s.id_kuis, s.pertanyaan, s.pembahasan
            FROM tb_soal s
            JOIN tb_kuis q ON q.id_kuis = s.id_kuis
            JOIN tb_kursus k ON k.id_kursus = q.id_kursus
            WHERE k.status = 'Publish' AND q.status = 'Aktif'";
    $param = [];
    if ($idKursus) {
        $sql .= ' AND k.id_kursus = ?';
        $param[] = $idKursus;
    }
    $sql .= ' ORDER BY RAND() LIMIT ' . (int)$jumlah;
    return lengkapiOpsi(qAll($sql, $param));
}

// =====================================================================
// DIAGNOSA KESALAHAN (Lab Kesalahan)
// =====================================================================

// ubah jawaban seperti "-39", "15 cm", "50%" jadi angka. Kalau bukan angka murni -> null
function angkaDari(string $s): ?float
{
    $s = str_replace(['−', '–', '—'], '-', trim($s));
    if (preg_match('/^(-?\d+(?:[.,]\d+)?)\s*(?:cm|°|%)?$/u', $s, $m)) {
        return (float)str_replace(',', '.', $m[1]);
    }
    return null;
}

// tebak jenis kesalahan dari jawaban salah vs jawaban benar. return [jenis, catatan]
function diagnosaKesalahan(string $salah, string $benar): array
{
    $a = angkaDari($salah);
    $b = angkaDari($benar);
    $dasar = "Kamu memilih $salah, sedangkan jawaban yang benar adalah $benar.";
    if ($a !== null && $b !== null) {
        if (abs(abs($a) - abs($b)) < 1e-9 && abs($a - $b) > 1e-9) {
            return ['Ketelitian Tanda (+/-)', $dasar . ' Angkanya sama tetapi tandanya terbalik, periksa lagi tanda + dan -.'];
        }
        return ['Salah Perhitungan Aritmatika', $dasar . ' Cek ulang langkah hitungmu satu per satu.'];
    }
    return ['Keliru Konsep Rumus', $dasar . ' Pelajari lagi konsep atau rumus yang dipakai pada soal ini.'];
}

// simpan (atau perbarui) soal yang salah ke tb_kesalahan
function catatKesalahan(int $idUser, array $d): void
{
    $benarTeks = $d['benar_opsi']['teks'] ?? '';
    if ($d['dipilih']) {
        $salah = $d['dipilih']['teks'];
        [$jenis, $catatan] = diagnosaKesalahan($salah, $benarTeks);
    } else {
        $salah = '(tidak dijawab)';
        $jenis = 'Waktu Habis';
        $catatan = "Soal belum dijawab sebelum waktu habis. Jawaban yang benar adalah $benarTeks.";
    }
    $idSoal = (int)$d['soal']['id_soal'];
    $ada = (int)qVal("SELECT id_kesalahan FROM tb_kesalahan WHERE id_user = ? AND id_soal = ? AND status_remedial = 'Belum' LIMIT 1", [$idUser, $idSoal], 0);
    if ($ada) {
        qExec('UPDATE tb_kesalahan SET jawaban_salah = ?, jenis_kesalahan = ?, catatan = ? WHERE id_kesalahan = ?', [$salah, $jenis, $catatan, $ada]);
    } else {
        qExec("INSERT INTO tb_kesalahan (id_user, id_soal, jawaban_salah, jenis_kesalahan, catatan, status_remedial, xp_potensial) VALUES (?, ?, ?, ?, ?, 'Belum', 20)",
            [$idUser, $idSoal, $salah, $jenis, $catatan]);
    }
}

// =====================================================================
// MENYELESAIKAN KUIS
// =====================================================================

/*
 * Dipanggil dari quiz-hasil.php setelah siswa selesai menjawab.
 * $aktif   = data sesi yang disimpan di $_SESSION['kuis_aktif'] waktu kuis dimulai
 * $pilihan = [id_soal => id_opsi yang dipilih] (0 / kosong = tidak dijawab)
 * Penilaian dilakukan di SERVER (kunci jawaban gak pernah dikirim ke browser).
 */
function selesaikanKuis(int $idUser, array $aktif, array $pilihan): array
{
    $ids = array_map('intval', $aktif['soal']);
    if (!$ids) {
        throw new RuntimeException('Sesi kuis kosong.');
    }
    $ph = implode(',', array_fill(0, count($ids), '?'));

    $soalMap = [];
    foreach (qAll("SELECT s.id_soal, s.id_kuis, s.pertanyaan, s.pembahasan, q.id_kursus
                   FROM tb_soal s JOIN tb_kuis q ON q.id_kuis = s.id_kuis WHERE s.id_soal IN ($ph)", $ids) as $s) {
        $soalMap[(int)$s['id_soal']] = $s;
    }
    $opsiMap = [];
    $opsiPerSoal = [];
    foreach (qAll("SELECT id_opsi, id_soal, label, teks, is_benar FROM tb_opsi_jawaban WHERE id_soal IN ($ph) ORDER BY label", $ids) as $o) {
        $opsiMap[(int)$o['id_opsi']] = $o;
        $opsiPerSoal[(int)$o['id_soal']][] = $o;
    }

    $detail = [];
    $benar = 0;
    foreach ($ids as $idSoal) {
        if (!isset($soalMap[$idSoal])) {
            continue;
        }
        $pil = (int)($pilihan[$idSoal] ?? 0);
        // opsi yang dikirim harus benar-benar milik soal tersebut
        $dipilih = ($pil > 0 && isset($opsiMap[$pil]) && (int)$opsiMap[$pil]['id_soal'] === $idSoal) ? $opsiMap[$pil] : null;
        $opsiBenar = null;
        foreach ($opsiPerSoal[$idSoal] ?? [] as $o) {
            if ((int)$o['is_benar'] === 1) {
                $opsiBenar = $o;
            }
        }
        $ok = $dipilih !== null && (int)$dipilih['is_benar'] === 1;
        if ($ok) {
            $benar++;
        }
        $detail[] = ['soal' => $soalMap[$idSoal], 'dipilih' => $dipilih, 'benar_opsi' => $opsiBenar, 'ok' => $ok];
    }
    $total = count($detail);
    if ($total === 0) {
        throw new RuntimeException('Soal untuk sesi ini tidak ditemukan.');
    }

    $skor = round($benar / $total * 100, 2);
    $xp = $benar * 10;
    if ($aktif['mode'] === 'acak') {
        $xp = (int)ceil($xp * 1.25);        // bonus +25% XP untuk Mix Adaptif
    }
    $koin = $benar;
    $detik = max(1, time() - (int)$aktif['mulai']);
    $idKursus = (int)$soalMap[$ids[0]]['id_kursus'];
    $materi = null;

    $pdo = db();
    $pdo->beginTransaction();
    try {
        qExec("INSERT INTO tb_sesi_kuis (id_user, id_kuis, mode, skor, jumlah_benar, xp_didapat) VALUES (?, ?, 'Normal', ?, ?, ?)",
            [$idUser, (int)$aktif['id_kuis'], $skor, $benar, $xp]);
        $idSesi = idTerakhir();
        $perSoal = max(1, intdiv($detik, $total));

        foreach ($detail as $d) {
            if ($d['dipilih']) {
                qExec('INSERT INTO tb_jawaban_sesi (id_sesi, id_soal, id_opsi, is_benar, waktu_jawab_detik) VALUES (?, ?, ?, ?, ?)',
                    [$idSesi, (int)$d['soal']['id_soal'], (int)$d['dipilih']['id_opsi'], $d['ok'] ? 1 : 0, $perSoal]);
            }
            if (!$d['ok']) {
                catatKesalahan($idUser, $d);
            }
        }

        tambahXp($idUser, $xp, 'Kuis: ' . $aktif['judul'], $koin);
        qExec('INSERT INTO tb_aktivitas_belajar (id_user, id_kursus, jenis, durasi_menit) VALUES (?, ?, ?, ?)',
            [$idUser, $idKursus, 'Kuis', max(1, (int)ceil($detik / 60))]);

        // kuis dari jalur belajar: kalau nilainya cukup, materinya dinyatakan Selesai
        if ($aktif['mode'] === 'kuis') {
            $kuis = qRow('SELECT q.id_materi, q.nilai_lulus, m.judul AS judul_materi, m.xp_reward
                          FROM tb_kuis q LEFT JOIN tb_materi m ON m.id_materi = q.id_materi WHERE q.id_kuis = ?', [(int)$aktif['id_kuis']]);
            if ($kuis && $kuis['id_materi'] && $skor >= (int)$kuis['nilai_lulus']) {
                $bintang = $skor >= 90 ? 3 : ($skor >= 75 ? 2 : 1);
                $pm = qRow('SELECT id_progres, status, bintang FROM tb_progres_materi WHERE id_user = ? AND id_materi = ?', [$idUser, (int)$kuis['id_materi']]);
                $xpMateri = (int)$kuis['xp_reward'];
                if (!$pm) {
                    qExec("INSERT INTO tb_progres_materi (id_user, id_materi, bintang, status, xp_didapat) VALUES (?, ?, ?, 'Selesai', ?)",
                        [$idUser, (int)$kuis['id_materi'], $bintang, $xpMateri]);
                    tambahXp($idUser, $xpMateri, 'Materi: ' . $kuis['judul_materi']);
                    $materi = ['judul' => $kuis['judul_materi'], 'bintang' => $bintang, 'xp' => $xpMateri];
                } elseif ($pm['status'] !== 'Selesai') {
                    qExec("UPDATE tb_progres_materi SET status = 'Selesai', bintang = ?, xp_didapat = ? WHERE id_progres = ?", [$bintang, $xpMateri, $pm['id_progres']]);
                    tambahXp($idUser, $xpMateri, 'Materi: ' . $kuis['judul_materi']);
                    $materi = ['judul' => $kuis['judul_materi'], 'bintang' => $bintang, 'xp' => $xpMateri];
                } elseif ($bintang > (int)$pm['bintang']) {
                    qExec('UPDATE tb_progres_materi SET bintang = ? WHERE id_progres = ?', [$bintang, $pm['id_progres']]);
                }
            }
        }
        perbaruiAkurasi($idUser);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }

    perbaruiLiga();
    perbaruiPencapaian($idUser);
    statUser(true);

    return ['id_sesi' => $idSesi, 'judul' => $aktif['judul'], 'skor' => $skor, 'benar' => $benar, 'total' => $total,
            'xp' => $xp, 'koin' => $koin, 'detail' => $detail, 'materi' => $materi, 'detik' => $detik, 'mode' => $aktif['mode']];
}

// =====================================================================
// LAB KESALAHAN - perbaikan (remedial)
// =====================================================================

// siswa memilih jawaban untuk soal yang dulu salah. return [berhasil(bool), pesan]
function verifikasiRemedial(int $idUser, int $idKesalahan, int $idOpsi): array
{
    $k = qRow("SELECT kes.*, s.id_kuis FROM tb_kesalahan kes JOIN tb_soal s ON s.id_soal = kes.id_soal
               WHERE kes.id_kesalahan = ? AND kes.id_user = ?", [$idKesalahan, $idUser]);
    if (!$k) {
        return [false, 'Soal remedial tidak ditemukan.'];
    }
    if ($k['status_remedial'] === 'Selesai') {
        return [false, 'Soal ini sudah kamu perbaiki sebelumnya.'];
    }
    $opsi = qRow('SELECT id_opsi, is_benar FROM tb_opsi_jawaban WHERE id_opsi = ? AND id_soal = ?', [$idOpsi, (int)$k['id_soal']]);
    if (!$opsi) {
        return [false, 'Pilih salah satu jawaban dulu ya.'];
    }
    if ((int)$opsi['is_benar'] !== 1) {
        return [false, 'Belum tepat. Baca penjelasan di kartu, lalu coba lagi!'];
    }

    $xp = (int)$k['xp_potensial'];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        qExec("INSERT INTO tb_sesi_kuis (id_user, id_kuis, mode, skor, jumlah_benar, xp_didapat) VALUES (?, ?, 'Remedial', 100, 1, ?)",
            [$idUser, (int)$k['id_kuis'], $xp]);
        $idSesi = idTerakhir();
        qExec('INSERT INTO tb_jawaban_sesi (id_sesi, id_soal, id_opsi, is_benar, waktu_jawab_detik) VALUES (?, ?, ?, 1, 0)',
            [$idSesi, (int)$k['id_soal'], $idOpsi]);
        qExec("UPDATE tb_kesalahan SET status_remedial = 'Selesai' WHERE id_kesalahan = ?", [$idKesalahan]);
        tambahXp($idUser, $xp, 'Remedial: Lab Kesalahan');
        qExec('UPDATE tb_statistik_user SET hati = LEAST(5, hati + 1) WHERE id_user = ?', [$idUser]);   // hati pulih +1
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    perbaruiLiga();
    perbaruiPencapaian($idUser);
    statUser(true);
    return [true, "Mantap! Soal berhasil diperbaiki: +$xp XP dan +1 hati."];
}

// =====================================================================
// MISI
// =====================================================================

/*
 * Progres misi dihitung langsung dari data belajar siswa (bukan disimpan manual).
 * Aturan di bawah ini dipasangkan lewat id_misi pada data contoh (lihat db_numa.sql):
 *   1 = jumlah sesi kuis hari ini      4 = jumlah soal dijawab pekan ini
 *   2 = menit belajar hari ini         5 = jumlah soal diperbaiki di Lab pekan ini
 *   3 = sesi kuis skor >= 90% hari ini
 * Misi baru yang ditambah admin nanti (tahap CRUD) bisa ditambahkan aturannya di sini.
 */
function metrikMisi(int $idUser, int $idMisi): int
{
    switch ($idMisi) {
        case 1:
            return (int)qVal("SELECT COUNT(*) FROM tb_sesi_kuis WHERE id_user = ? AND mode = 'Normal' AND DATE(waktu_mulai) = CURDATE()", [$idUser], 0);
        case 2:
            return (int)qVal('SELECT COALESCE(SUM(durasi_menit), 0) FROM tb_aktivitas_belajar WHERE id_user = ? AND DATE(waktu) = CURDATE()', [$idUser], 0);
        case 3:
            return (int)qVal("SELECT COUNT(*) FROM tb_sesi_kuis WHERE id_user = ? AND mode = 'Normal' AND skor >= 90 AND DATE(waktu_mulai) = CURDATE()", [$idUser], 0);
        case 4:
            return (int)qVal("SELECT COUNT(*) FROM tb_jawaban_sesi js JOIN tb_sesi_kuis ss ON ss.id_sesi = js.id_sesi
                              WHERE ss.id_user = ? AND YEARWEEK(ss.waktu_mulai, 1) = YEARWEEK(CURDATE(), 1)", [$idUser], 0);
        case 5:
            return (int)qVal("SELECT COUNT(*) FROM tb_sesi_kuis WHERE id_user = ? AND mode = 'Remedial' AND YEARWEEK(waktu_mulai, 1) = YEARWEEK(CURDATE(), 1)", [$idUser], 0);
    }
    return 0;
}

// sudah diklaim di periode ini? (harian = hari ini, mingguan = pekan ini, spesial = sekali seumur hidup)
function misiSudahDiklaim(int $idUser, array $misi): bool
{
    $kondisi = 'diklaim_at IS NOT NULL';
    if ($misi['jenis'] === 'Harian') {
        $kondisi = 'DATE(diklaim_at) = CURDATE()';
    } elseif ($misi['jenis'] === 'Mingguan') {
        $kondisi = 'YEARWEEK(diklaim_at, 1) = YEARWEEK(CURDATE(), 1)';
    }
    return (int)qVal("SELECT COUNT(*) FROM tb_misi_user WHERE id_user = ? AND id_misi = ? AND $kondisi", [$idUser, (int)$misi['id_misi']], 0) > 0;
}

// daftar misi satu jenis, sudah dilengkapi progres/status klaim
function daftarMisi(int $idUser, string $jenis): array
{
    $hasil = qAll('SELECT * FROM tb_misi WHERE jenis = ? ORDER BY id_misi', [$jenis]);
    foreach ($hasil as $i => $m) {
        $target = max(1, (int)$m['target']);
        $nilai = metrikMisi($idUser, (int)$m['id_misi']);
        $hasil[$i]['nilai']   = min($nilai, $target);
        $hasil[$i]['persen']  = (int)min(100, round($nilai / $target * 100));
        $hasil[$i]['diklaim'] = misiSudahDiklaim($idUser, $m);
        $hasil[$i]['siap']    = !$hasil[$i]['diklaim'] && $nilai >= $target;
    }
    return $hasil;
}

// klaim hadiah misi. return [berhasil, pesan]
function klaimMisi(int $idUser, int $idMisi): array
{
    $m = qRow('SELECT * FROM tb_misi WHERE id_misi = ?', [$idMisi]);
    if (!$m) {
        return [false, 'Misi tidak ditemukan.'];
    }
    if (misiSudahDiklaim($idUser, $m)) {
        return [false, 'Hadiah misi ini sudah kamu klaim.'];
    }
    $nilai = metrikMisi($idUser, $idMisi);
    if ($nilai < (int)$m['target']) {
        return [false, 'Misi belum selesai, kumpulkan progresnya dulu.'];
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        qExec("INSERT INTO tb_misi_user (id_user, id_misi, progres, status, diklaim_at) VALUES (?, ?, ?, 'Diklaim', NOW())",
            [$idUser, $idMisi, min($nilai, (int)$m['target'])]);
        tambahXp($idUser, (int)$m['reward_xp'], 'Misi: ' . $m['judul'], (int)$m['reward_koin']);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    perbaruiLiga();
    perbaruiPencapaian($idUser);
    $teks = '+' . (int)$m['reward_xp'] . ' XP';
    if ((int)$m['reward_koin'] > 0) {
        $teks .= ' dan +' . (int)$m['reward_koin'] . ' koin';
    }
    return [true, 'Hadiah diklaim: ' . $teks . '.'];
}

// ---------- peti harian (bonus sekali sehari, dicatat di tb_xp_log) ----------
function petiHarianSudahDiklaim(int $idUser): bool
{
    return (int)qVal("SELECT COUNT(*) FROM tb_xp_log WHERE id_user = ? AND sumber = 'Peti Harian' AND DATE(tanggal) = CURDATE()", [$idUser], 0) > 0;
}

function klaimPetiHarian(int $idUser): bool
{
    if (petiHarianSudahDiklaim($idUser)) {
        return false;
    }
    tambahXp($idUser, 20, 'Peti Harian', 15);
    perbaruiLiga();
    return true;
}

// =====================================================================
// TOKO HATI
// =====================================================================
function beliHati(int $idUser, int $idPaket): array
{
    $p = qRow('SELECT * FROM tb_paket_hati WHERE id_paket = ?', [$idPaket]);   // harga selalu dari database, bukan dari form
    if (!$p) {
        return [false, 'Paket hati tidak dikenal.'];
    }
    $stat = statUser(true);
    if ((int)$stat['hati'] >= 5) {
        return [false, 'Hati kamu sudah penuh.'];
    }
    if ((int)$stat['koin'] < (int)$p['harga_koin']) {
        return [false, 'Koin kamu belum cukup (butuh ' . (int)$p['harga_koin'] . ', punya ' . (int)$stat['koin'] . ').'];
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $kena = qExec('UPDATE tb_statistik_user SET koin = koin - ?, hati = LEAST(5, hati + ?) WHERE id_user = ? AND koin >= ? AND hati < 5',
            [(int)$p['harga_koin'], (int)$p['jumlah'], $idUser, (int)$p['harga_koin']]);
        if ($kena < 1) {
            $pdo->rollBack();
            return [false, 'Pembelian gagal, coba lagi.'];
        }
        qExec('INSERT INTO tb_transaksi_hati (id_user, id_paket, harga) VALUES (?, ?, ?)', [$idUser, $idPaket, (int)$p['harga_koin']]);
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    $stat = statUser(true);
    return [true, 'Pembelian berhasil! Hati kamu sekarang ' . (int)$stat['hati'] . '.'];
}

// =====================================================================
// LIGA MINGGUAN
// =====================================================================
function seninMingguIni(): string
{
    return date('Y-m-d', strtotime('monday this week'));
}

// hitung ulang XP mingguan & peringkat semua siswa (tb_liga_peringkat), dipanggil sekali per request
function perbaruiLiga(): void
{
    static $sudah = false;
    if ($sudah) {
        return;
    }
    $sudah = true;
    $minggu = seninMingguIni();
    $rows = qAll("SELECT u.id_user, COALESCE(SUM(x.xp), 0) AS xp_total
                  FROM tb_users u LEFT JOIN tb_xp_log x ON x.id_user = u.id_user AND x.tanggal >= ?
                  WHERE u.role = 'Siswa' AND u.status = 'Aktif'
                  GROUP BY u.id_user ORDER BY xp_total DESC, u.id_user ASC", [$minggu . ' 00:00:00']);
    foreach ($rows as $i => $r) {
        qExec("INSERT INTO tb_liga_peringkat (id_user, nama_liga, minggu, xp_mingguan, peringkat) VALUES (?, 'Liga Pythagoras', ?, ?, ?)
               ON DUPLICATE KEY UPDATE xp_mingguan = VALUES(xp_mingguan), peringkat = VALUES(peringkat)",
            [(int)$r['id_user'], $minggu, (int)$r['xp_total'], $i + 1]);
    }
}

// posisi user di liga pekan ini + jumlah peserta
function ligaSaya(int $idUser): ?array
{
    perbaruiLiga();
    $r = qRow('SELECT * FROM tb_liga_peringkat WHERE id_user = ? AND minggu = ?', [$idUser, seninMingguIni()]);
    if ($r) {
        $r['total'] = (int)qVal('SELECT COUNT(*) FROM tb_liga_peringkat WHERE minggu = ?', [seninMingguIni()], 0);
    }
    return $r;
}

// N peserta teratas liga pekan ini
function topLiga(int $n = 3): array
{
    perbaruiLiga();
    return qAll('SELECT l.id_user, l.xp_mingguan, l.peringkat, u.nama FROM tb_liga_peringkat l JOIN tb_users u ON u.id_user = l.id_user
                 WHERE l.minggu = ? ORDER BY l.peringkat ASC LIMIT ' . (int)$n, [seninMingguIni()]);
}

// =====================================================================
// PENCAPAIAN
// =====================================================================

// hitung [nilai, persen] satu pencapaian. Aturan dipasangkan lewat id_pencapaian pada data contoh:
//  1 = streak hari, 2 = total XP, 3 = jumlah sesi skor 100%, 4 = peringkat liga, 5 = jumlah materi selesai
function hitungPencapaian(int $idUser, array $p): array
{
    $target = max(1, (int)$p['target']);
    $stat = statUser();
    switch ((int)$p['id_pencapaian']) {
        case 1:
            $nilai = (int)qVal('SELECT streak FROM tb_statistik_user WHERE id_user = ?', [$idUser], 0);
            break;
        case 2:
            $nilai = (int)qVal('SELECT xp FROM tb_statistik_user WHERE id_user = ?', [$idUser], 0);
            break;
        case 3:
            $nilai = (int)qVal("SELECT COUNT(*) FROM tb_sesi_kuis WHERE id_user = ? AND mode = 'Normal' AND skor >= 100", [$idUser], 0);
            break;
        case 4:
            $liga = qRow('SELECT peringkat, xp_mingguan FROM tb_liga_peringkat WHERE id_user = ? AND minggu = ?', [$idUser, seninMingguIni()]);
            if (!$liga || (int)$liga['xp_mingguan'] <= 0) {
                return [0, 0];
            }
            $rank = max(1, (int)$liga['peringkat']);
            return [$rank, $rank <= $target ? 100 : (int)round($target / $rank * 100)];
        case 5:
            $nilai = (int)qVal("SELECT COUNT(*) FROM tb_progres_materi WHERE id_user = ? AND status = 'Selesai'", [$idUser], 0);
            break;
        default:
            $nilai = 0;
    }
    return [$nilai, (int)min(100, round($nilai / $target * 100))];
}

// simpan persen pencapaian ke tb_pencapaian_user (tanggal_raih diisi saat mencapai 100%)
function perbaruiPencapaian(int $idUser): void
{
    perbaruiLiga();
    foreach (qAll('SELECT * FROM tb_pencapaian ORDER BY id_pencapaian') as $p) {
        [, $persen] = hitungPencapaian($idUser, $p);
        $ada = qRow('SELECT id_pencapaian_user, tanggal_raih FROM tb_pencapaian_user WHERE id_user = ? AND id_pencapaian = ?', [$idUser, (int)$p['id_pencapaian']]);
        if (!$ada) {
            qExec('INSERT INTO tb_pencapaian_user (id_user, id_pencapaian, persen, tanggal_raih) VALUES (?, ?, ?, ?)',
                [$idUser, (int)$p['id_pencapaian'], $persen, $persen >= 100 ? date('Y-m-d H:i:s') : null]);
        } else {
            $raih = $persen >= 100 ? ($ada['tanggal_raih'] ?: date('Y-m-d H:i:s')) : null;
            qExec('UPDATE tb_pencapaian_user SET persen = ?, tanggal_raih = ? WHERE id_pencapaian_user = ?', [$persen, $raih, $ada['id_pencapaian_user']]);
        }
    }
}

// daftar pencapaian + persen + nilai saat ini, diurutkan dari persen tertinggi
function daftarPencapaian(int $idUser): array
{
    perbaruiPencapaian($idUser);
    $rows = qAll('SELECT p.*, pu.persen, pu.tanggal_raih FROM tb_pencapaian p
                  LEFT JOIN tb_pencapaian_user pu ON pu.id_pencapaian = p.id_pencapaian AND pu.id_user = ?
                  ORDER BY pu.persen DESC, p.id_pencapaian ASC', [$idUser]);
    $warna = ['orange', 'purple', 'green', 'gold', 'gray'];
    foreach ($rows as $i => $r) {
        [$nilai] = hitungPencapaian($idUser, $r);
        $rows[$i]['nilai'] = $nilai;
        $rows[$i]['persen'] = (int)($r['persen'] ?? 0);
        $rows[$i]['warna'] = $warna[((int)$r['id_pencapaian'] - 1) % 5];
    }
    return $rows;
}

// =====================================================================
// JALUR BELAJAR
// =====================================================================

// daftar materi satu kursus + status tiap materi untuk satu siswa.
// status: selesai / aktif (materi berikutnya yang harus dikerjakan) / terkunci
function jalurBelajar(int $idUser, int $idKursus): array
{
    $rows = qAll("SELECT m.*, p.status AS status_progres, p.bintang, p.xp_didapat,
                    (SELECT q.id_kuis FROM tb_kuis q WHERE q.id_materi = m.id_materi AND q.status = 'Aktif' ORDER BY q.id_kuis LIMIT 1) AS id_kuis
                  FROM tb_materi m
                  LEFT JOIN tb_progres_materi p ON p.id_materi = m.id_materi AND p.id_user = ?
                  WHERE m.id_kursus = ? ORDER BY m.urutan, m.id_materi", [$idUser, $idKursus]);
    $aktifSudah = false;
    foreach ($rows as $i => $r) {
        if ($r['status_progres'] === 'Selesai') {
            $rows[$i]['state'] = 'selesai';
        } elseif (!$aktifSudah) {
            $rows[$i]['state'] = 'aktif';
            $aktifSudah = true;
        } else {
            $rows[$i]['state'] = 'terkunci';
        }
    }
    return $rows;
}

// kuis berikutnya yang harus dikerjakan siswa (untuk banner dashboard)
function materiBerikutnya(int $idUser): ?array
{
    return qRow("SELECT m.id_materi, m.judul, m.id_kursus, k.nama AS nama_kursus,
                   (SELECT COUNT(*) FROM tb_materi mm WHERE mm.id_kursus = k.id_kursus) AS total_materi,
                   (SELECT COUNT(*) FROM tb_progres_materi pp JOIN tb_materi m2 ON m2.id_materi = pp.id_materi
                      WHERE pp.id_user = ? AND pp.status = 'Selesai' AND m2.id_kursus = k.id_kursus) AS selesai_materi
                 FROM tb_materi m JOIN tb_kursus k ON k.id_kursus = m.id_kursus
                 WHERE k.status = 'Publish'
                   AND NOT EXISTS (SELECT 1 FROM tb_progres_materi p WHERE p.id_user = ? AND p.id_materi = m.id_materi AND p.status = 'Selesai')
                 ORDER BY k.id_kursus, m.urutan LIMIT 1", [$idUser, $idUser]);
}

// sisa jam & menit sampai tengah malam (untuk "reset misi harian")
function sisaHariIni(): array
{
    $sisa = strtotime('tomorrow') - time();
    return ['jam' => intdiv($sisa, 3600), 'menit' => intdiv($sisa % 3600, 60)];
}


// =====================================================================
// CRUD KURSUS (dipakai admin/kursus-proses.php) - mengikuti pola Modul CRUD I
// =====================================================================
const KURSUS_UPLOAD_DIR = ROOT_DIR . '/uploads/kursus';      // folder gambar (seperti img_categories di modul)
const KURSUS_UPLOAD_URL = 'uploads/kursus/';                 // alamat relatif dari root project

const OPSI_KATEGORI = ['Matematika', 'Sains', 'Bahasa', 'Sosial'];
const OPSI_TINGKAT  = ['Kelas 4–6', 'Kelas 7–8', 'Kelas 8–9', 'Kelas 9'];
const OPSI_IKON     = [
    'fa-xmark' => 'Silang (aljabar)', 'fa-leaf' => 'Daun', 'fa-shapes' => 'Bangun datar', 'fa-chart-column' => 'Grafik',
    'fa-flask' => 'Labu sains', 'fa-book' => 'Buku', 'fa-calculator' => 'Kalkulator',
    'fa-square-root-variable' => 'Akar kuadrat', 'fa-atom' => 'Atom', 'fa-globe' => 'Bumi',
];

// rapikan & validasi isi form kursus. return [nilai, daftar_error]
function inputKursus(array $post): array
{
    $nilai = [
        'nama'      => trim($post['nama'] ?? ''),
        'kategori'  => trim($post['kategori'] ?? ''),
        'tingkat'   => trim($post['tingkat'] ?? ''),
        'deskripsi' => trim($post['deskripsi'] ?? ''),
        'status'    => $post['status'] ?? 'Draft',
        'ikon'      => $post['ikon'] ?? 'fa-book',
        'warna'     => $post['warna'] ?? '#7C3AED',
    ];
    $err = [];
    if (mb_strlen($nilai['nama']) < 3 || mb_strlen($nilai['nama']) > 150) {
        $err[] = 'Nama kursus harus 3-150 karakter.';
    }
    if ($nilai['kategori'] === '' || mb_strlen($nilai['kategori']) > 100) {
        $err[] = 'Kategori wajib dipilih.';
    }
    if ($nilai['tingkat'] === '' || mb_strlen($nilai['tingkat']) > 50) {
        $err[] = 'Tingkat kelas wajib dipilih.';
    }
    if (mb_strlen($nilai['deskripsi']) > 1000) {
        $err[] = 'Deskripsi maksimal 1000 karakter.';
    }
    if (!in_array($nilai['status'], ['Draft', 'Publish'], true)) {
        $err[] = 'Status tidak valid.';
    }
    if (!array_key_exists($nilai['ikon'], OPSI_IKON)) {
        $nilai['ikon'] = 'fa-book';
    }
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $nilai['warna'])) {
        $nilai['warna'] = '#7C3AED';
    }
    return [$nilai, $err];
}

// upload thumbnail (jpg/jpeg/png/webp, maks 2 MB). return nama file baru, atau null kalau tidak ada file / gagal
// ($pesanError diisi kalau gagal). Nama file diacak pakai uniqid() seperti di modul.
function uploadThumbnail(?array $file, ?string &$pesanError): ?string
{
    $pesanError = null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;                                    // tidak memilih gambar: bukan error
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $pesanError = 'Upload gambar gagal (kode ' . (int)$file['error'] . ').';
        return null;
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        $pesanError = 'Ukuran gambar maksimal 2 MB.';
        return null;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $pesanError = 'File harus berupa gambar (jpg, jpeg, png, atau webp).';
        return null;
    }
    if (@getimagesize($file['tmp_name']) === false) {
        $pesanError = 'File yang diupload bukan gambar yang valid.';
        return null;
    }
    if (!is_dir(KURSUS_UPLOAD_DIR) && !@mkdir(KURSUS_UPLOAD_DIR, 0775, true)) {
        $pesanError = 'Folder uploads/kursus tidak bisa dibuat. Buat manual lalu coba lagi.';
        return null;
    }
    $namaBaru = uniqid('kursus_') . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], KURSUS_UPLOAD_DIR . '/' . $namaBaru)) {
        $pesanError = 'Gambar gagal disimpan ke folder uploads/kursus.';
        return null;
    }
    return $namaBaru;
}

// hapus file gambar lama dari folder (basename() mencegah path aneh)
function hapusThumbnail(?string $nama): void
{
    if ($nama) {
        $path = KURSUS_UPLOAD_DIR . '/' . basename($nama);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}


// =====================================================================
// CRUD PENGGUNA (dipakai admin/pengguna-proses.php)
// =====================================================================
const OPSI_ROLE   = ['Siswa', 'Admin'];
const OPSI_STATUS = ['Aktif', 'Tidak Aktif'];

// validasi form pengguna. $idEdit = null untuk akun baru. return [nilai, daftar_error]
function inputPengguna(array $post, ?int $idEdit = null): array
{
    $n = [
        'nama'       => trim($post['nama'] ?? ''),
        'username'   => trim($post['username'] ?? ''),
        'email'      => trim($post['email'] ?? ''),
        'role'       => $post['role'] ?? 'Siswa',
        'status'     => $post['status'] ?? 'Aktif',
        'no_telepon' => trim($post['no_telepon'] ?? ''),
        'jabatan'    => trim($post['jabatan'] ?? ''),
        'bio'        => trim($post['bio'] ?? ''),
    ];
    $sandi = (string)($post['password'] ?? '');
    $err = [];
    if (mb_strlen($n['nama']) < 3 || mb_strlen($n['nama']) > 150) {
        $err[] = 'Nama harus 3-150 karakter.';
    }
    if (!preg_match('/^[A-Za-z0-9_.]{3,100}$/', $n['username'])) {
        $err[] = 'Username 3-100 karakter, hanya huruf, angka, titik, dan garis bawah.';
    } elseif (qVal('SELECT COUNT(*) FROM tb_users WHERE LOWER(username) = ? AND id_user <> ?', [mb_strtolower($n['username']), (int)$idEdit], 0) > 0) {
        $err[] = 'Username sudah dipakai akun lain.';
    }
    if (!filter_var($n['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($n['email']) > 150) {
        $err[] = 'Email tidak valid.';
    } elseif (qVal('SELECT COUNT(*) FROM tb_users WHERE LOWER(email) = ? AND id_user <> ?', [mb_strtolower($n['email']), (int)$idEdit], 0) > 0) {
        $err[] = 'Email sudah dipakai akun lain.';
    }
    if ($idEdit === null && strlen($sandi) < 6) {
        $err[] = 'Kata sandi minimal 6 karakter.';
    } elseif ($sandi !== '' && strlen($sandi) < 6) {
        $err[] = 'Kata sandi baru minimal 6 karakter.';
    }
    if (!in_array($n['role'], OPSI_ROLE, true)) {
        $err[] = 'Peran tidak valid.';
    }
    if (!in_array($n['status'], OPSI_STATUS, true)) {
        $err[] = 'Status tidak valid.';
    }
    if (mb_strlen($n['no_telepon']) > 20 || !preg_match('/^[0-9+\-\s()]*$/', $n['no_telepon'])) {
        $err[] = 'Nomor telepon maksimal 20 karakter (angka, +, -, spasi).';
    }
    if (mb_strlen($n['jabatan']) > 100) {
        $err[] = 'Jabatan maksimal 100 karakter.';
    }
    if (mb_strlen($n['bio']) > 1000) {
        $err[] = 'Bio maksimal 1000 karakter.';
    }
    $n['password'] = $sandi;
    return [$n, $err];
}

// jumlah admin aktif (untuk mencegah sistem tanpa admin)
function jumlahAdminAktif(?int $kecuali = null): int
{
    return (int)qVal("SELECT COUNT(*) FROM tb_users WHERE role = 'Admin' AND status = 'Aktif' AND id_user <> ?", [(int)$kecuali], 0);
}


// =====================================================================
// LAPORAN (dipakai admin/laporan-proses.php dan admin/laporan-unduh.php)
// =====================================================================
const JENIS_LAPORAN = [
    'pengguna'  => ['Pengguna', 'Laporan Pengguna'],
    'kursus'    => ['Kursus', 'Performa Kursus'],
    'aktivitas' => ['Aktivitas', 'Aktivitas Belajar'],
    'konten'    => ['Konten', 'Laporan Konten Bermasalah'],
    'sistem'    => ['Sistem', 'Log Aktivitas XP'],
];

// pilihan periode siap pakai -> [mulai, akhir] (format Y-m-d)
function periodePreset(string $teks): array
{
    $hari = date('Y-m-d');
    switch (true) {
        case str_starts_with($teks, 'Hari ini'):        return [$hari, $hari];
        case str_starts_with($teks, '7 hari'):          return [date('Y-m-d', strtotime('-6 days')), $hari];
        case str_starts_with($teks, 'Bulan ini'):       return [date('Y-m-01'), $hari];
        case str_starts_with($teks, 'Bulan lalu'):      return [date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))];
        case str_starts_with($teks, 'Kuartal'):         $q = (int)ceil(date('n') / 3); return [date('Y') . '-' . str_pad((string)(($q - 1) * 3 + 1), 2, '0', STR_PAD_LEFT) . '-01', $hari];
        case str_starts_with($teks, 'Tahun ini'):       return [date('Y-01-01'), $hari];
    }
    return [date('Y-m-d', strtotime('-29 days')), $hari];       // default: 30 hari terakhir
}

// ambil data laporan. return [judul_kolom[], baris[][]]
// $f = filter opsional: kategori, tingkat, aktif(bool), nonaktif(bool), publish(bool)
function dataLaporan(string $jenis, string $mulai, string $akhir, array $f = []): array
{
    $aktif = $f['aktif'] ?? true;
    $nonaktif = $f['nonaktif'] ?? true;
    switch ($jenis) {
        case 'pengguna':
            $sql = "SELECT u.id_user, u.username, u.nama, u.email, u.role, u.status, u.dibuat_at,
                           COALESCE(s.xp, 0), COALESCE(s.streak, 0), COALESCE(s.akurasi, 0)
                    FROM tb_users u LEFT JOIN tb_statistik_user s ON s.id_user = u.id_user
                    WHERE DATE(u.dibuat_at) <= ?";
            $param = [$akhir];
            if ($aktif && !$nonaktif) {
                $sql .= " AND u.status = 'Aktif'";
            } elseif (!$aktif && $nonaktif) {
                $sql .= " AND u.status <> 'Aktif'";
            } elseif (!$aktif && !$nonaktif) {
                $sql .= ' AND 1 = 0';
            }
            return [['ID', 'Username', 'Nama', 'Email', 'Peran', 'Status', 'Terdaftar', 'XP', 'Streak', 'Akurasi (%)'], qFetchNum($sql . ' ORDER BY u.id_user', $param)];
        case 'kursus':
            $sql = "SELECT k.id_kursus, k.nama, k.kategori, k.tingkat, k.status,
                      (SELECT COUNT(*) FROM tb_materi m WHERE m.id_kursus = k.id_kursus),
                      (SELECT COUNT(*) FROM tb_soal s JOIN tb_kuis q ON q.id_kuis = s.id_kuis WHERE q.id_kursus = k.id_kursus),
                      (SELECT COUNT(*) FROM tb_sesi_kuis ss JOIN tb_kuis q2 ON q2.id_kuis = ss.id_kuis WHERE q2.id_kursus = k.id_kursus AND DATE(ss.waktu_mulai) BETWEEN ? AND ?),
                      (SELECT COUNT(DISTINCT ss2.id_user) FROM tb_sesi_kuis ss2 JOIN tb_kuis q3 ON q3.id_kuis = ss2.id_kuis WHERE q3.id_kursus = k.id_kursus AND DATE(ss2.waktu_mulai) BETWEEN ? AND ?)
                    FROM tb_kursus k WHERE 1 = 1";
            $param = [$mulai, $akhir, $mulai, $akhir];
            if (!empty($f['kategori'])) {
                $sql .= ' AND k.kategori = ?';
                $param[] = $f['kategori'];
            }
            if (!empty($f['tingkat'])) {
                $sql .= ' AND k.tingkat = ?';
                $param[] = $f['tingkat'];
            }
            if (!empty($f['publish'])) {
                $sql .= " AND k.status = 'Publish'";
            }
            return [['ID', 'Kursus', 'Kategori', 'Tingkat', 'Status', 'Jumlah Materi', 'Jumlah Soal', 'Sesi Kuis (periode)', 'Siswa Aktif (periode)'], qFetchNum($sql . ' ORDER BY k.id_kursus', $param)];
        case 'aktivitas':
            return [['Waktu', 'Siswa', 'Kursus', 'Jenis', 'Durasi (menit)'], qFetchNum(
                "SELECT a.waktu, u.nama, COALESCE(k.nama, '-'), a.jenis, a.durasi_menit
                 FROM tb_aktivitas_belajar a JOIN tb_users u ON u.id_user = a.id_user LEFT JOIN tb_kursus k ON k.id_kursus = a.id_kursus
                 WHERE DATE(a.waktu) BETWEEN ? AND ? ORDER BY a.waktu DESC", [$mulai, $akhir])];
        case 'konten':
            return [['Waktu', 'Pelapor', 'Soal', 'Alasan', 'Status'], qFetchNum(
                "SELECT l.waktu, COALESCE(u.nama, '-'), CONCAT('#', l.id_soal, ' ', LEFT(s.pertanyaan, 60)), l.alasan, l.status
                 FROM tb_laporan_konten l LEFT JOIN tb_users u ON u.id_user = l.id_pelapor JOIN tb_soal s ON s.id_soal = l.id_soal
                 WHERE DATE(l.waktu) BETWEEN ? AND ? ORDER BY l.waktu DESC", [$mulai, $akhir])];
        case 'sistem':
            return [['Waktu', 'Pengguna', 'Sumber', 'XP'], qFetchNum(
                "SELECT x.tanggal, u.nama, x.sumber, x.xp FROM tb_xp_log x JOIN tb_users u ON u.id_user = x.id_user
                 WHERE DATE(x.tanggal) BETWEEN ? AND ? ORDER BY x.tanggal DESC", [$mulai, $akhir])];
    }
    return [[], []];
}

// seperti qAll tapi barisnya berindeks angka (cocok untuk CSV/tabel)
function qFetchNum(string $sql, array $param = []): array
{
    $st = db()->prepare($sql);
    $st->execute($param);
    return $st->fetchAll(PDO::FETCH_NUM);
}

// ukuran teks CSV -> "2,4 MB" / "850 KB"
function ukuranTeks(int $byte): string
{
    if ($byte >= 1048576) {
        return number_format($byte / 1048576, 1, ',', '.') . ' MB';
    }
    return max(1, (int)round($byte / 1024)) . ' KB';
}

function csvString(array $kolom, array $baris): string
{
    $h = fopen('php://temp', 'r+');
    fputcsv($h, $kolom);
    foreach ($baris as $b) {
        fputcsv($h, $b);
    }
    rewind($h);
    $isi = stream_get_contents($h);
    fclose($h);
    return $isi;
}


// =====================================================================
// FOTO PROFIL (dipakai admin/pengaturan-proses.php)
// =====================================================================
const FOTO_UPLOAD_DIR = ROOT_DIR . '/uploads/profil';
const FOTO_UPLOAD_URL = 'uploads/profil/';

function uploadFotoProfil(?array $file, ?string &$pesanError): ?string
{
    $pesanError = null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $pesanError = 'Pilih file foto dulu.';
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $pesanError = 'Upload foto gagal (kode ' . (int)$file['error'] . ').';
        return null;
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        $pesanError = 'Ukuran foto maksimal 2 MB.';
        return null;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || @getimagesize($file['tmp_name']) === false) {
        $pesanError = 'Foto harus berupa gambar jpg, png, atau webp.';
        return null;
    }
    if (!is_dir(FOTO_UPLOAD_DIR) && !@mkdir(FOTO_UPLOAD_DIR, 0775, true)) {
        $pesanError = 'Folder uploads/profil tidak bisa dibuat. Buat manual lalu coba lagi.';
        return null;
    }
    $nama = uniqid('profil_') . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], FOTO_UPLOAD_DIR . '/' . $nama)) {
        $pesanError = 'Foto gagal disimpan.';
        return null;
    }
    return $nama;
}

function hapusFotoProfil(?string $nama): void
{
    if ($nama && is_file(FOTO_UPLOAD_DIR . '/' . basename($nama))) {
        @unlink(FOTO_UPLOAD_DIR . '/' . basename($nama));
    }
}


// =====================================================================
// PERTEMANAN (ikuti / berhenti mengikuti) - dipakai user/dashboard.php
// =====================================================================
function ikutiTeman(int $idUser, string $kunci): array
{
    $kunci = trim($kunci);
    if ($kunci === '') {
        return [false, 'Tulis username atau email temanmu dulu ya.'];
    }
    $t = cariUser($kunci);
    if (!$t || $t['role'] !== 'Siswa' || $t['status'] !== 'Aktif') {
        return [false, 'Siswa dengan username/email itu tidak ditemukan.'];
    }
    if ((int)$t['id_user'] === $idUser) {
        return [false, 'Kamu tidak bisa mengikuti dirimu sendiri.'];
    }
    if (qVal('SELECT COUNT(*) FROM tb_pertemanan WHERE id_user = ? AND id_teman = ?', [$idUser, (int)$t['id_user']], 0) > 0) {
        return [false, 'Kamu sudah mengikuti ' . $t['nama'] . '.'];
    }
    qExec('INSERT INTO tb_pertemanan (id_user, id_teman) VALUES (?, ?)', [$idUser, (int)$t['id_user']]);
    return [true, 'Sekarang kamu mengikuti ' . $t['nama'] . '.'];
}

function berhentiIkuti(int $idUser, int $idTeman): bool
{
    return qExec('DELETE FROM tb_pertemanan WHERE id_user = ? AND id_teman = ?', [$idUser, $idTeman]) > 0;
}
