<?php
/*
 * crud.php - mesin CRUD generik untuk tabel-tabel pengelolaan admin.
 * Setiap tabel cukup didefinisikan sekali di crudDefinisi() (kolom, tipe, aturan validasi),
 * lalu halaman admin-data.php (tampil + form) dan data-proses.php (simpan/ubah/hapus) memakainya.
 * Semua query memakai prepared statement, dan nilai divalidasi sebelum masuk database.
 */

// opsi untuk dropdown yang isinya diambil dari tabel lain
const SQL_KURSUS = "SELECT id_kursus AS v, nama AS l FROM tb_kursus ORDER BY nama";
const SQL_USERS  = "SELECT id_user AS v, CONCAT(nama, ' (@', username, ')') AS l FROM tb_users ORDER BY nama";
const SQL_MATERI = "SELECT m.id_materi AS v, CONCAT(k.nama, ' - ', m.judul) AS l FROM tb_materi m JOIN tb_kursus k ON k.id_kursus = m.id_kursus ORDER BY k.nama, m.urutan";
const SQL_SOAL   = "SELECT s.id_soal AS v, CONCAT('#', s.id_soal, ' ', LEFT(s.pertanyaan, 60)) AS l FROM tb_soal s ORDER BY s.id_soal";

function crudDefinisi(): array
{
    return [
        'materi' => [
            'judul' => 'Materi', 'ikon' => 'fa-layer-group', 'warna' => 'blue',
            'tabel' => 'tb_materi', 'pk' => 'id_materi', 'filter' => 'id_kursus', 'filter_label' => 'Kursus', 'filter_sql' => SQL_KURSUS,
            'select' => 'x.*, k.nama AS kursus_nama', 'join' => 'LEFT JOIN tb_kursus k ON k.id_kursus = x.id_kursus',
            'urut' => 'k.nama, x.urutan, x.id_materi',
            'kolom' => [
                ['n' => 'id_kursus', 'l' => 'Kursus', 't' => 'select_db', 'sql' => SQL_KURSUS, 'req' => true],
                ['n' => 'judul', 'l' => 'Judul Materi', 't' => 'text', 'max' => 150, 'req' => true],
                ['n' => 'urutan', 'l' => 'Urutan', 't' => 'int', 'min' => 1, 'req' => true, 'def' => 1],
                ['n' => 'tipe', 'l' => 'Tipe Materi', 't' => 'enum', 'opsi' => ['Teks', 'Video', 'Dokumen']],
                ['n' => 'xp_reward', 'l' => 'XP Reward', 't' => 'int', 'min' => 0, 'def' => 0],
            ],
            'tabel_kolom' => [['kursus_nama', 'Kursus'], ['urutan', 'Urutan'], ['judul', 'Judul'], ['tipe', 'Tipe'], ['xp_reward', 'XP']],
            'info_hapus' => 'Kuis yang terhubung ke materi ini tidak ikut terhapus (hanya dilepas dari materi), progres siswa pada materi ini ikut terhapus.',
        ],
        'kuis' => [
            'judul' => 'Kuis', 'ikon' => 'fa-clipboard-question', 'warna' => 'purple',
            'tabel' => 'tb_kuis', 'pk' => 'id_kuis', 'filter' => 'id_kursus', 'filter_label' => 'Kursus', 'filter_sql' => SQL_KURSUS,
            'select' => 'x.*, k.nama AS kursus_nama, m.judul AS materi_judul, (SELECT COUNT(*) FROM tb_soal s WHERE s.id_kuis = x.id_kuis) AS jml_soal',
            'join' => 'LEFT JOIN tb_kursus k ON k.id_kursus = x.id_kursus LEFT JOIN tb_materi m ON m.id_materi = x.id_materi',
            'urut' => 'k.nama, x.id_kuis',
            'kolom' => [
                ['n' => 'id_kursus', 'l' => 'Kursus', 't' => 'select_db', 'sql' => SQL_KURSUS, 'req' => true],
                ['n' => 'id_materi', 'l' => 'Materi (opsional)', 't' => 'select_db', 'sql' => SQL_MATERI, 'kosong' => '- Tidak terhubung ke materi -'],
                ['n' => 'judul', 'l' => 'Judul Kuis', 't' => 'text', 'max' => 150, 'req' => true],
                ['n' => 'durasi_menit', 'l' => 'Durasi (menit)', 't' => 'int', 'min' => 0, 'def' => 5],
                ['n' => 'nilai_lulus', 'l' => 'Nilai Lulus (%)', 't' => 'int', 'min' => 0, 'max' => 100, 'def' => 60],
                ['n' => 'status', 'l' => 'Status', 't' => 'enum', 'opsi' => ['Aktif', 'Nonaktif']],
            ],
            'tabel_kolom' => [['kursus_nama', 'Kursus'], ['materi_judul', 'Materi'], ['judul', 'Judul'], ['jml_soal', 'Soal'], ['nilai_lulus', 'Lulus %'], ['status', 'Status']],
            'cek' => function (array $v): ?string {
                if ($v['id_materi'] !== null && (int)qVal('SELECT COUNT(*) FROM tb_materi WHERE id_materi = ? AND id_kursus = ?', [$v['id_materi'], $v['id_kursus']], 0) === 0) {
                    return 'Materi yang dipilih bukan milik kursus tersebut.';
                }
                return null;
            },
            'info_hapus' => 'Semua soal, opsi jawaban, dan riwayat sesi kuis ini ikut terhapus.',
            'link_ekstra' => ['Kelola soal', 'admin-kelola-soal.php?id={id_kursus}&kuis={id}'],
        ],
        'flashcard' => [
            'judul' => 'Flashcard', 'ikon' => 'fa-clone', 'warna' => 'orange',
            'tabel' => 'tb_flashcard', 'pk' => 'id_kartu', 'filter' => 'id_kursus', 'filter_label' => 'Kursus', 'filter_sql' => SQL_KURSUS,
            'select' => 'x.*, k.nama AS kursus_nama', 'join' => 'LEFT JOIN tb_kursus k ON k.id_kursus = x.id_kursus',
            'urut' => 'k.nama, x.id_kartu',
            'kolom' => [
                ['n' => 'id_kursus', 'l' => 'Kursus', 't' => 'select_db', 'sql' => SQL_KURSUS, 'req' => true],
                ['n' => 'pertanyaan', 'l' => 'Pertanyaan', 't' => 'textarea', 'req' => true],
                ['n' => 'rumus', 'l' => 'Rumus yang Ditampilkan (opsional)', 't' => 'textarea', 'null' => true, 'rows' => 2],
                ['n' => 'jawaban', 'l' => 'Jawaban', 't' => 'textarea', 'req' => true, 'rows' => 3],
                ['n' => 'petunjuk', 'l' => 'Petunjuk (opsional)', 't' => 'textarea', 'null' => true, 'rows' => 2],
            ],
            'tabel_kolom' => [['kursus_nama', 'Kursus'], ['pertanyaan', 'Pertanyaan'], ['jawaban', 'Jawaban']],
            'info_hapus' => 'Penilaian paham/ragu/lupa siswa untuk kartu ini ikut terhapus.',
        ],
        'misi' => [
            'judul' => 'Misi', 'ikon' => 'fa-bullseye', 'warna' => 'green',
            'tabel' => 'tb_misi', 'pk' => 'id_misi',
            'select' => 'x.*', 'join' => '', 'urut' => 'x.jenis, x.id_misi',
            'kolom' => [
                ['n' => 'judul', 'l' => 'Judul Misi', 't' => 'text', 'max' => 150, 'req' => true],
                ['n' => 'deskripsi', 'l' => 'Deskripsi', 't' => 'textarea', 'req' => true, 'rows' => 2],
                ['n' => 'jenis', 'l' => 'Jenis', 't' => 'enum', 'opsi' => ['Harian', 'Mingguan', 'Spesial']],
                ['n' => 'target', 'l' => 'Target', 't' => 'int', 'min' => 1, 'req' => true, 'def' => 1],
                ['n' => 'reward_xp', 'l' => 'Hadiah XP', 't' => 'int', 'min' => 0, 'def' => 0],
                ['n' => 'reward_koin', 'l' => 'Hadiah Koin', 't' => 'int', 'min' => 0, 'def' => 0],
            ],
            'tabel_kolom' => [['judul', 'Judul'], ['jenis', 'Jenis'], ['target', 'Target'], ['reward_xp', 'XP'], ['reward_koin', 'Koin']],
            'catatan' => 'Progres misi dihitung otomatis hanya untuk misi bawaan (id 1-5). Misi baru bisa dibuat dan diklaim setelah aturan progresnya ditambahkan di includes/model.php (fungsi metrikMisi).',
            'info_hapus' => 'Riwayat klaim misi ini oleh siswa ikut terhapus.',
        ],
        'pencapaian' => [
            'judul' => 'Pencapaian', 'ikon' => 'fa-trophy', 'warna' => 'orange',
            'tabel' => 'tb_pencapaian', 'pk' => 'id_pencapaian',
            'select' => 'x.*', 'join' => '', 'urut' => 'x.id_pencapaian',
            'kolom' => [
                ['n' => 'judul', 'l' => 'Judul Pencapaian', 't' => 'text', 'max' => 150, 'req' => true],
                ['n' => 'ikon', 'l' => 'Ikon (emoji)', 't' => 'text', 'max' => 100, 'null' => true],
                ['n' => 'deskripsi', 'l' => 'Deskripsi', 't' => 'textarea', 'req' => true, 'rows' => 2],
                ['n' => 'target', 'l' => 'Target', 't' => 'int', 'min' => 1, 'req' => true, 'def' => 1],
            ],
            'tabel_kolom' => [['ikon', 'Ikon'], ['judul', 'Judul'], ['deskripsi', 'Deskripsi'], ['target', 'Target']],
            'catatan' => 'Persentase pencapaian dihitung otomatis hanya untuk pencapaian bawaan (id 1-5), lihat fungsi hitungPencapaian di includes/model.php.',
            'info_hapus' => 'Progres pencapaian ini pada semua siswa ikut terhapus.',
        ],
        'paket_hati' => [
            'judul' => 'Paket Hati', 'ikon' => 'fa-heart', 'warna' => 'red',
            'tabel' => 'tb_paket_hati', 'pk' => 'id_paket',
            'select' => 'x.*', 'join' => '', 'urut' => 'x.jumlah',
            'kolom' => [
                ['n' => 'jumlah', 't' => 'int', 'l' => 'Jumlah Hati', 'min' => 1, 'req' => true, 'def' => 1],
                ['n' => 'harga_koin', 't' => 'int', 'l' => 'Harga (koin)', 'min' => 0, 'req' => true, 'def' => 50],
            ],
            'tabel_kolom' => [['jumlah', 'Jumlah Hati'], ['harga_koin', 'Harga (koin)']],
            'info_hapus' => 'Riwayat pembelian paket ini ikut terhapus.',
        ],
        'notifikasi' => [
            'judul' => 'Notifikasi', 'ikon' => 'fa-bell', 'warna' => 'purple',
            'tabel' => 'tb_notifikasi', 'pk' => 'id_notifikasi', 'filter' => 'id_user', 'filter_label' => 'Penerima', 'filter_sql' => SQL_USERS,
            'select' => 'x.*, u.nama AS penerima', 'join' => 'LEFT JOIN tb_users u ON u.id_user = x.id_user',
            'urut' => 'x.waktu DESC, x.id_notifikasi DESC',
            'kolom' => [
                ['n' => 'id_user', 'l' => 'Penerima', 't' => 'select_db', 'sql' => SQL_USERS, 'req' => true],
                ['n' => 'judul', 'l' => 'Judul Notifikasi', 't' => 'text', 'max' => 150, 'req' => true],
                ['n' => 'jenis', 'l' => 'Jenis', 't' => 'enum', 'opsi' => ['Laporan', 'Pengguna', 'Kursus', 'Sistem']],
                ['n' => 'sudah_dibaca', 'l' => 'Status Baca', 't' => 'bool', 'ya' => 'Sudah dibaca', 'tidak' => 'Belum dibaca'],
            ],
            'tabel_kolom' => [['penerima', 'Penerima'], ['judul', 'Judul'], ['jenis', 'Jenis'], ['sudah_dibaca', 'Dibaca'], ['waktu', 'Waktu']],
            'info_hapus' => 'Notifikasi hilang permanen.',
        ],
        'laporan_konten' => [
            'judul' => 'Laporan Konten', 'ikon' => 'fa-flag', 'warna' => 'red',
            'tabel' => 'tb_laporan_konten', 'pk' => 'id_laporan_konten',
            'select' => "x.*, u.nama AS pelapor, CONCAT('#', s.id_soal, ' ', LEFT(s.pertanyaan, 50)) AS soal_teks",
            'join' => 'LEFT JOIN tb_users u ON u.id_user = x.id_pelapor LEFT JOIN tb_soal s ON s.id_soal = x.id_soal',
            'urut' => 'x.waktu DESC, x.id_laporan_konten DESC',
            'kolom' => [
                ['n' => 'id_pelapor', 'l' => 'Pelapor', 't' => 'select_db', 'sql' => SQL_USERS, 'kosong' => '- Tidak diketahui -'],
                ['n' => 'id_soal', 'l' => 'Soal yang Dilaporkan', 't' => 'select_db', 'sql' => SQL_SOAL, 'req' => true],
                ['n' => 'alasan', 'l' => 'Alasan', 't' => 'textarea', 'req' => true, 'rows' => 3],
                ['n' => 'status', 'l' => 'Status', 't' => 'enum', 'opsi' => ['Open', 'Diproses', 'Selesai']],
            ],
            'tabel_kolom' => [['pelapor', 'Pelapor'], ['soal_teks', 'Soal'], ['alasan', 'Alasan'], ['status', 'Status'], ['waktu', 'Waktu']],
            'info_hapus' => 'Laporan hilang permanen (soalnya tidak ikut terhapus).',
        ],
        'aktivitas' => [
            'judul' => 'Aktivitas Belajar', 'ikon' => 'fa-chart-line', 'warna' => 'blue',
            'tabel' => 'tb_aktivitas_belajar', 'pk' => 'id_aktivitas', 'filter' => 'id_user', 'filter_label' => 'Siswa', 'filter_sql' => SQL_USERS,
            'select' => 'x.*, u.nama AS siswa, k.nama AS kursus_nama',
            'join' => 'LEFT JOIN tb_users u ON u.id_user = x.id_user LEFT JOIN tb_kursus k ON k.id_kursus = x.id_kursus',
            'urut' => 'x.waktu DESC, x.id_aktivitas DESC',
            'kolom' => [
                ['n' => 'id_user', 'l' => 'Siswa', 't' => 'select_db', 'sql' => SQL_USERS, 'req' => true],
                ['n' => 'id_kursus', 'l' => 'Kursus', 't' => 'select_db', 'sql' => SQL_KURSUS, 'kosong' => '- Tanpa kursus -'],
                ['n' => 'jenis', 'l' => 'Jenis Aktivitas', 't' => 'enum', 'opsi' => ['Belajar', 'Kuis']],
                ['n' => 'durasi_menit', 'l' => 'Durasi (menit)', 't' => 'int', 'min' => 0, 'def' => 10],
                ['n' => 'waktu', 'l' => 'Waktu', 't' => 'datetime'],
            ],
            'tabel_kolom' => [['siswa', 'Siswa'], ['kursus_nama', 'Kursus'], ['jenis', 'Jenis'], ['durasi_menit', 'Menit'], ['waktu', 'Waktu']],
            'info_hapus' => 'Catatan aktivitas ini hilang (mempengaruhi misi "belajar 10 menit" hari itu).',
        ],
    ];
}

function crudCfg(string $kode): ?array
{
    $d = crudDefinisi();
    return $d[$kode] ?? null;
}

// opsi dropdown dari database: [['v'=>.., 'l'=>..], ...]
function crudOpsiDb(array $f): array
{
    return qAll($f['sql']);
}

// nilai awal untuk form "tambah"
function crudNilaiAwal(array $cfg): array
{
    $n = [];
    foreach ($cfg['kolom'] as $f) {
        $n[$f['n']] = match ($f['t']) {
            'enum' => $f['opsi'][0],
            'bool' => '0',
            'int' => (string)($f['def'] ?? ''),
            'datetime' => date('Y-m-d H:i:s'),
            default => '',
        };
    }
    return $n;
}

// validasi + rapikan input. return [nilai_siap_simpan, daftar_error]
function crudValidasi(array $cfg, array $post): array
{
    $v = [];
    $err = [];
    foreach ($cfg['kolom'] as $f) {
        $n = $f['n'];
        $raw = $post[$n] ?? '';
        $raw = is_string($raw) ? trim($raw) : '';
        $l = $f['l'];
        switch ($f['t']) {
            case 'text':
            case 'textarea':
                if ($raw === '') {
                    if (!empty($f['req'])) {
                        $err[] = "$l wajib diisi.";
                    }
                    $v[$n] = !empty($f['null']) ? null : '';
                } elseif (!empty($f['max']) && mb_strlen($raw) > $f['max']) {
                    $err[] = "$l maksimal {$f['max']} karakter.";
                    $v[$n] = $raw;
                } else {
                    $v[$n] = $raw;
                }
                break;
            case 'int':
                if ($raw === '') {
                    if (!empty($f['req'])) {
                        $err[] = "$l wajib diisi.";
                    }
                    $v[$n] = (int)($f['def'] ?? 0);
                } elseif (!preg_match('/^-?\d+$/', $raw)) {
                    $err[] = "$l harus berupa angka bulat.";
                    $v[$n] = 0;
                } else {
                    $v[$n] = (int)$raw;
                    if (isset($f['min']) && $v[$n] < $f['min']) {
                        $err[] = "$l minimal {$f['min']}.";
                    }
                    if (isset($f['max']) && $v[$n] > $f['max']) {
                        $err[] = "$l maksimal {$f['max']}.";
                    }
                }
                break;
            case 'enum':
                if (!in_array($raw, $f['opsi'], true)) {
                    $err[] = "$l tidak valid.";
                    $v[$n] = $f['opsi'][0];
                } else {
                    $v[$n] = $raw;
                }
                break;
            case 'bool':
                $v[$n] = $raw === '1' ? 1 : 0;
                break;
            case 'select_db':
                $ids = array_map(fn($o) => (string)$o['v'], crudOpsiDb($f));
                if ($raw === '') {
                    if (isset($f['kosong'])) {
                        $v[$n] = null;
                    } else {
                        $err[] = "$l wajib dipilih.";
                        $v[$n] = null;
                    }
                } elseif (!in_array($raw, $ids, true)) {
                    $err[] = "$l yang dipilih tidak ditemukan.";
                    $v[$n] = null;
                } else {
                    $v[$n] = (int)$raw;
                }
                break;
            case 'datetime':
                $t = $raw === '' ? time() : strtotime(str_replace('T', ' ', $raw));
                if ($t === false) {
                    $err[] = "$l tidak valid.";
                    $t = time();
                }
                $v[$n] = date('Y-m-d H:i:s', $t);
                break;
        }
    }
    if (!$err && isset($cfg['cek'])) {
        $pesan = ($cfg['cek'])($v);
        if ($pesan) {
            $err[] = $pesan;
        }
    }
    return [$v, $err];
}

function crudTambah(array $cfg, array $v): int
{
    $kol = array_keys($v);
    $sql = 'INSERT INTO ' . $cfg['tabel'] . ' (' . implode(', ', $kol) . ') VALUES (' . implode(', ', array_fill(0, count($kol), '?')) . ')';
    qExec($sql, array_values($v));
    return idTerakhir();
}

function crudUbah(array $cfg, int $id, array $v): void
{
    $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($v)));
    qExec('UPDATE ' . $cfg['tabel'] . " SET $set WHERE " . $cfg['pk'] . ' = ?', array_merge(array_values($v), [$id]));
}

function crudHapus(array $cfg, int $id): void
{
    qExec('DELETE FROM ' . $cfg['tabel'] . ' WHERE ' . $cfg['pk'] . ' = ?', [$id]);
}

// daftar baris untuk tabel tampilan (maks 500 baris)
function crudDaftar(array $cfg, ?int $filter): array
{
    $sql = 'SELECT ' . $cfg['select'] . ' FROM ' . $cfg['tabel'] . ' x ' . $cfg['join'];
    $param = [];
    if (!empty($cfg['filter']) && $filter) {
        $sql .= ' WHERE x.' . $cfg['filter'] . ' = ?';
        $param[] = $filter;
    }
    return qAll($sql . ' ORDER BY ' . $cfg['urut'] . ' LIMIT 500', $param);
}
