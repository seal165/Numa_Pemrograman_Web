<?php
/*
 * db.php - koneksi ke database db_numa memakai PDO (MySQL / MariaDB).
 * Default XAMPP: user "root", password kosong. Kalau settingmu beda, ubah 5 konstanta ini saja.
 */
const DB_HOST = 'localhost';
const DB_PORT = 3306;
const DB_NAME = 'db_numa';
const DB_USER = 'root';
const DB_PASS = '';

// halaman error yang ramah kalau database belum siap (biar gak muncul tulisan error PHP mentah)
function tampilkanErrorDatabase(string $detail): void
{
    http_response_code(500);
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Numa - Database belum siap</title>
  <style>
    body { font-family: system-ui, sans-serif; background: #f8fafc; color: #0f172a; margin: 0; padding: 48px 16px; }
    .box { max-width: 640px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 28px; }
    h1 { margin: 0 0 8px; font-size: 22px; }
    code { background: #f1f5f9; padding: 2px 6px; border-radius: 6px; }
    pre { background: #0f172a; color: #e2e8f0; padding: 12px; border-radius: 10px; overflow: auto; font-size: 13px; }
    ol { line-height: 1.8; }
  </style>
</head>
<body>
  <div class="box">
    <h1>Database belum siap</h1>
    <p>Numa belum bisa terhubung ke database <code><?= htmlspecialchars(DB_NAME) ?></code>. Cek langkah berikut:</p>
    <ol>
      <li>Nyalakan <b>Apache</b> dan <b>MySQL</b> di XAMPP Control Panel.</li>
      <li>Buka <code>http://localhost/phpmyadmin</code> &rarr; tab <b>Import</b> &rarr; pilih file <code>database/db_numa.sql</code> &rarr; klik <b>Import</b>.</li>
      <li>Kalau user/password MySQL-mu bukan <code>root</code> tanpa password, ubah di <code>includes/db.php</code>.</li>
    </ol>
    <p>Detail teknis:</p>
    <pre><?= htmlspecialchars($detail) ?></pre>
  </div>
</body>
</html>
    <?php
    exit;
}

// satu koneksi dipakai bersama di semua file (dibuat saat pertama kali dibutuhkan)
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // samakan zona waktu MySQL dengan PHP (Asia/Jakarta) supaya NOW()/CURDATE() sama dengan date()
            $pdo->exec("SET time_zone = '+07:00'");
        } catch (Throwable $ex) {
            tampilkanErrorDatabase($ex->getMessage());
        }
    }
    return $pdo;
}

// ---------- helper query (selalu pakai prepared statement, jadi aman dari SQL injection) ----------

// ambil banyak baris
function qAll(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

// ambil satu baris (null kalau kosong)
function qRow(string $sql, array $params = []): ?array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $r = $st->fetch();
    return $r === false ? null : $r;
}

// ambil satu nilai (kolom pertama baris pertama)
function qVal(string $sql, array $params = [], $default = null)
{
    $st = db()->prepare($sql);
    $st->execute($params);
    $v = $st->fetchColumn();
    return ($v === false || $v === null) ? $default : $v;
}

// INSERT / UPDATE / DELETE, return jumlah baris yang kena
function qExec(string $sql, array $params = []): int
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->rowCount();
}

function idTerakhir(): int
{
    return (int)db()->lastInsertId();
}
