# Numa - Platform Belajar Matematika

Aplikasi web belajar matematika bergaya gamifikasi (XP, streak, misi, liga) dengan PHP + MySQL.
Semua data (pengguna, kursus, soal, progres, misi, dll.) sekarang disimpan di database **`db_numa`**, bukan file JSON lagi.

## Cara menjalankan (XAMPP + phpMyAdmin)

1. Pasang **XAMPP** (PHP 7.4 atau lebih baru), lalu nyalakan **Apache** dan **MySQL** di XAMPP Control Panel.
2. Salin folder `Numa` ke `C:\xampp\htdocs\Numa`.
3. Buka `http://localhost/phpmyadmin` -> tab **Import** -> **Choose File** -> pilih `database/db_numa.sql` -> klik **Import**.
   File itu otomatis membuat database `db_numa`, 27 tabel (`tb_...`), dan data contoh.
4. Buka `http://localhost/Numa/` di browser.

Kalau user/password MySQL-mu bukan `root` tanpa password, ubah di `includes/db.php`.
Kalau database belum siap, aplikasi menampilkan halaman petunjuk (bukan error PHP mentah).

## Akun contoh

| Peran | Username / email | Password |
|-------|------------------|----------|
| Siswa | `jey_math` | `jey12345` |
| Siswa | `arka_juara` (dan siswa contoh lain) | `numa12345` |
| Admin | `admin` | `admin12345` |

Akun baru bisa dibuat lewat halaman **Daftar** (otomatis berperan Siswa).

## Fitur yang sudah terhubung ke database

**Siswa:** daftar/masuk/keluar, dashboard (XP per bulan, liga, pencapaian, teman), jalur belajar per kursus,
Quiz Kilat, Lab Kesalahan (diagnosa otomatis + remedial), Flashcard, Misi harian/mingguan + klaim hadiah,
Shop Hati, peti harian, edit profil.

**Kuis:** setiap soal yang dijawab langsung menampilkan benar/salah, jawaban yang benar, dan
**Cara Penyelesaian Cepat** (kolom `pembahasan` di `tb_soal`), baik jawabannya benar, salah, maupun waktu habis.
Ada **Kertas Coretan** (kanvas) untuk mencoret-coret hitungan. Penilaian tetap di server; jawaban pertama dikunci
sehingga tidak bisa diganti setelah kunci terlihat.

**Admin:** ringkasan, daftar pengguna, notifikasi, laporan, daftar soal (lihat saja), dan
**CRUD Kursus lengkap** mengikuti pola Modul CRUD I:

| Modul CRUD I (categories)  | Numa (kursus)                                   |
|----------------------------|-------------------------------------------------|
| koneksi.php                | includes/db.php                                 |
| categories.php (Read)      | admin/admin-kursus.php                          |
| categories-entry.php       | admin/admin-tambah-kursus.php                   |
| categories-edit.php        | admin/admin-edit-kursus.php                     |
| categories-hapus.php       | admin/admin-hapus-kursus.php (konfirmasi Ya/Tidak) |
| categories-proses.php      | admin/kursus-proses.php (tombol simpan/edit/hapus) |
| folder img_categories      | folder uploads/kursus (thumbnail kursus)        |

Perbedaan dari contoh modul: query memakai prepared statement (aman dari SQL injection), setiap form membawa
token CSRF, upload gambar divalidasi (jpg/png/webp, maks 2 MB), dan menghapus kursus ikut menghapus materi,
kuis, soal, dan flashcard miliknya (ON DELETE CASCADE).

## Belum dibuat (menyusul)

CRUD untuk pengguna, materi, kuis/soal, dan pembuatan laporan. Halaman admin Aktivitas Belajar, Analitik, dan
Pengaturan masih tampilan statis (prototipe).

## Struktur singkat

```
database/db_numa.sql   skema + data contoh (import lewat phpMyAdmin)
includes/db.php        koneksi PDO + helper query (qAll, qRow, qVal, qExec)
includes/functions.php helper umum, session/login, flash, cookie
includes/model.php     logika: XP/streak, kuis, kesalahan, misi, hati, liga, pencapaian
includes/data.php      menu navbar/sidebar
user/                  halaman siswa (quiz-kerjakan.php & quiz-hasil.php = alur kuis)
admin/                 halaman admin (kursus-proses.php = proses CRUD kursus)
uploads/kursus/        thumbnail kursus yang diupload admin
```

## Catatan database

- Nama tabel mengikuti dokumen perancangan (`tb_users`, `tb_kursus`, ...).
- Penambahan kecil: kolom `waktu` pada `tb_aktivitas_belajar` (supaya aktivitas harian/mingguan bisa dihitung).
- Aturan progres misi & pencapaian dipasangkan lewat `id_misi` / `id_pencapaian` pada data contoh
  (lihat komentar di `includes/model.php`).
- Waktu data contoh dibuat relatif terhadap saat SQL di-import, jadi streak dan liga langsung terlihat hidup.
