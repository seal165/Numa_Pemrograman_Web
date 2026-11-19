<?php
/*
 * functions.php
 * Kumpulan fungsi bantu: helper umum, flash message, login (session), cookie.
 * Data pengguna sekarang diambil dari database (tabel tb_users), bukan file JSON lagi.
 */

// ---------- CADANGAN FUNGSI mb_* ----------
// Fungsi mb_* butuh ekstensi mbstring. Kalau di PHP-mu belum aktif, dipakai versi sederhana ini
if (!function_exists('mb_strlen')) {
    function mb_strlen($s, $enc = null) { return preg_match_all('/./us', (string)$s); }
}
if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $len = null, $enc = null) {
        preg_match_all('/./us', (string)$s, $m);
        return implode('', array_slice($m[0], $start, $len));
    }
}
if (!function_exists('mb_strtolower')) {
    function mb_strtolower($s, $enc = null) { return strtolower((string)$s); }
}
if (!function_exists('mb_strtoupper')) {
    function mb_strtoupper($s, $enc = null) { return strtoupper((string)$s); }
}

// ---------- HELPER UMUM ----------

// biar teks dari user aman ditampilin di HTML (cegah XSS)
function e($teks): string
{
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// ambil kata pertama dari nama, buat sapaan
function namaDepan(string $nama): string
{
    return explode(' ', trim($nama))[0] ?? $nama;
}

// huruf depan nama buat avatar, contoh "Jey Raditya" -> "JR"
function inisial(string $nama): string
{
    $kata = preg_split('/\s+/', trim($nama));
    $hasil = '';
    foreach (array_slice($kata, 0, 2) as $k) {
        $hasil .= mb_strtoupper(mb_substr($k, 0, 1));
    }
    return $hasil ?: '?';
}

// tanggal bahasa Indonesia. Terima timestamp (int) atau string tanggal dari database
function tanggalIndo($waktu = null): string
{
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    if ($waktu === null) {
        $waktu = time();
    } elseif (!is_int($waktu)) {
        $waktu = strtotime((string)$waktu) ?: time();
    }
    return date('j', $waktu) . ' ' . $bulan[(int)date('n', $waktu)] . ' ' . date('Y, H:i', $waktu);
}

// "2 jam lalu", "kemarin", dst. dari string tanggal database
function waktuRelatif($waktu): string
{
    $t = is_int($waktu) ? $waktu : (strtotime((string)$waktu) ?: time());
    $selisih = time() - $t;
    if ($selisih < 60)     return 'Baru saja';
    if ($selisih < 3600)   return intdiv($selisih, 60) . ' menit lalu';
    if ($selisih < 86400)  return intdiv($selisih, 3600) . ' jam lalu';
    if ($selisih < 172800) return 'Kemarin';
    return intdiv($selisih, 86400) . ' hari lalu';
}

// ---------- FLASH MESSAGE (pesan sekali tampil, disimpen di session) ----------
function setFlash(string $jenis, string $pesan): void
{
    $_SESSION['flash'] = ['jenis' => $jenis, 'pesan' => $pesan];
}

function ambilFlash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);          // diambil sekali, langsung dihapus
    return $f;
}

function tampilFlash(): void
{
    $f = ambilFlash();
    if ($f) {
        echo '<div class="flash flash-' . e($f['jenis']) . '">' . e($f['pesan']) . '</div>';
    }
}

// ---------- DATA PENGGUNA (database: tb_users) ----------

// cari user lewat username ATAU email
function cariUser(string $kunci): ?array
{
    $k = mb_strtolower(trim($kunci));
    return qRow('SELECT * FROM tb_users WHERE LOWER(username) = ? OR LOWER(email) = ? LIMIT 1', [$k, $k]);
}

// bikin akun siswa baru + baris statistik + pengaturan notifikasi bawaan. Return id_user
function buatUser(string $username, string $email, string $nama, string $hash): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        qExec('INSERT INTO tb_users (username, email, nama, password_hash, role, status) VALUES (?, ?, ?, ?, ?, ?)',
            [$username, $email, $nama, $hash, 'Siswa', 'Aktif']);
        $id = idTerakhir();
        qExec('INSERT INTO tb_statistik_user (id_user) VALUES (?)', [$id]);
        qExec('INSERT INTO tb_pengaturan_notifikasi (id_user) VALUES (?)', [$id]);
        $pdo->commit();
        return $id;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

// ---------- SESSION LOGIN ----------
function user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function sudahLogin(): bool
{
    return isset($_SESSION['user']['id']);
}

// samakan data di session dengan database (nama/role/status bisa berubah lewat phpMyAdmin).
// return false kalau akunnya sudah dihapus / dinonaktifkan
function segarkanSession(): bool
{
    $row = qRow('SELECT nama, email, role, status FROM tb_users WHERE id_user = ?', [user()['id']]);
    if (!$row || $row['status'] !== 'Aktif') {
        unset($_SESSION['user']);
        return false;
    }
    $_SESSION['user']['nama']  = $row['nama'];
    $_SESSION['user']['email'] = $row['email'];
    $_SESSION['user']['role']  = strtolower($row['role']);
    return true;
}

// dipanggil di awal halaman user: kalau belum login, lempar ke halaman login
function wajibLogin(string $base = '../'): void
{
    if (!sudahLogin() || !segarkanSession()) {
        setFlash('error', 'Kamu harus masuk dulu buat buka halaman itu.');
        redirect($base . 'login.php');
    }
    catatKunjungan();
}

// khusus halaman admin, siswa biasa gak boleh masuk
function wajibAdmin(string $base = '../'): void
{
    if (!sudahLogin() || !segarkanSession()) {
        setFlash('error', 'Silakan masuk dulu sebagai admin.');
        redirect($base . 'login.php');
    }
    if (user()['role'] !== 'admin') {
        setFlash('error', 'Halaman admin cuma bisa dibuka akun admin.');
        redirect($base . 'user/dashboard.php');
    }
}

// simpen data user (baris tb_users) ke session setelah login berhasil
function masukkanKeSession(array $u): void
{
    session_regenerate_id(true);        // ganti id session, cegah session fixation
    $_SESSION['user'] = [
        'id'       => (int)$u['id_user'],
        'username' => $u['username'],
        'email'    => $u['email'],
        'nama'     => $u['nama'],
        'role'     => strtolower($u['role']),     // 'siswa' / 'admin'
        'login_at' => time(),
    ];
}

// logout: hapus isi session, hapus cookie session, lalu destroy
function keluarkanUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'] ?? '', $p['secure'] ?? false, $p['httponly'] ?? true);
    }
    session_destroy();
}

// statistik user yang lagi login (hati, streak, xp, koin, akurasi) dari tb_statistik_user.
// $segar = true kalau barusan ada perubahan dan datanya mau dibaca ulang
function statUser(bool $segar = false): array
{
    static $cache = null;
    $default = ['hati' => 5, 'streak' => 0, 'xp' => 0, 'koin' => 0, 'akurasi' => 0];
    if (!sudahLogin()) {
        return $default;
    }
    if ($segar || $cache === null) {
        $id = (int)user()['id'];
        $cache = qRow('SELECT hati, streak, xp, koin, akurasi FROM tb_statistik_user WHERE id_user = ?', [$id]);
        if (!$cache) {                  // akun lama yang belum punya baris statistik
            qExec('INSERT IGNORE INTO tb_statistik_user (id_user) VALUES (?)', [$id]);
            $cache = $default;
        }
    }
    return $cache;
}

// level dihitung dari XP: tiap 500 XP naik 1 level
function levelInfo(int $xp): array
{
    $sisa = $xp % 500;
    return ['level' => intdiv($xp, 500) + 1, 'xp_level' => $sisa, 'persen' => (int)round($sisa / 500 * 100)];
}

// ---------- TOKEN FORM (CSRF) ----------
// Tiap form POST membawa token rahasia dari session, supaya form tidak bisa dikirim dari situs lain
function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrfField(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrfToken()) . '">';
}

// dipanggil di file proses: kalau token salah, batalkan dan balik ke daftar
function cekCsrf(string $balikKe): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['_token'] ?? ''))) {
        setFlash('error', 'Sesi formulir sudah kedaluwarsa, silakan coba lagi.');
        redirect($balikKe);
    }
}

// ---------- COOKIE ----------
// cookie "ingat saya": nyimpen username 30 hari
function setCookieIngat(string $username): void
{
    setcookie('numa_ingat', $username, [
        'expires'  => time() + 60 * 60 * 24 * 30,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function hapusCookieIngat(): void
{
    setcookie('numa_ingat', '', time() - 3600, '/');
    unset($_COOKIE['numa_ingat']);
}

// cookie "terakhir dibuka": nyatet halaman terakhir yang dikunjungi + waktunya
function catatKunjungan(): void
{
    if (headers_sent()) {
        return;
    }
    $halaman = ucwords(str_replace(['-', '.php'], [' ', ''], basename($_SERVER['SCRIPT_NAME'])));
    $nilai = $halaman . '|' . time();      // setcookie() otomatis meng-encode nilainya
    setcookie('numa_terakhir', $nilai, ['expires' => time() + 60 * 60 * 24 * 30, 'path' => '/', 'samesite' => 'Lax']);
}

// baca cookie tadi, hasilnya contoh: ['halaman' => 'Misi', 'waktu' => 1730000000]
function kunjunganTerakhir(): ?array
{
    if (empty($_COOKIE['numa_terakhir'])) {
        return null;
    }
    $bagian = explode('|', $_COOKIE['numa_terakhir']);
    if (count($bagian) !== 2) {
        return null;
    }
    return ['halaman' => $bagian[0], 'waktu' => (int)$bagian[1]];
}
