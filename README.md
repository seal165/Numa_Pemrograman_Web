# Numa - Platform Belajar Matematika

Aplikasi web belajar matematika bergaya gamifikasi (XP, streak, misi, liga) dengan PHP + MySQL.
Semua data (pengguna, kursus, soal, progres, misi, dll.) sekarang disimpan di database **`db_numa`**, bukan file JSON lagi.

## Cara menjalankan (XAMPP + phpMyAdmin)

1. Pasang **XAMPP** (PHP 8.0 atau lebih baru), lalu nyalakan **Apache** dan **MySQL** di XAMPP Control Panel.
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

**Admin - semua bisa Create / Read / Update / Delete:**

| Data | Halaman | Proses |
|------|---------|--------|
| Kursus (+ upload thumbnail) | admin-kursus, admin-tambah/edit/hapus-kursus | kursus-proses.php |
| Pengguna | admin-pengguna, admin-tambah/edit/hapus-pengguna | pengguna-proses.php |
| Soal + pilihan jawaban + cara cepat | admin-kelola-soal (tambah, ubah, hapus soal lalu "Simpan Semua Soal") | soal-proses.php |
| Materi, Kuis, Flashcard, Misi, Pencapaian, Paket Hati, Notifikasi, Laporan Konten, Aktivitas Belajar | admin-data.php (tombol "Kelola Data" di halaman Kursus) | data-proses.php |
| Laporan (buat, pratinjau, unduh CSV/Excel/PDF-cetak, hapus) | admin-buat-laporan, admin-laporan | laporan-proses.php, laporan-unduh.php |
| Profil admin, kata sandi, foto, hapus akun, reset data | admin-pengaturan | pengaturan-proses.php |
| Pengaturan notifikasi (kanal, frekuensi, jam tenang) | admin-pengaturan-notifikasi | pengaturan-notifikasi-proses.php |
| Tandai notifikasi dibaca | admin-notifikasi | (di halaman itu sendiri) |

**Siswa:** edit profil, ikuti/berhenti mengikuti teman (dashboard), penilaian flashcard, klaim misi, beli hati, dan
semua riwayat belajar (sesi kuis, jawaban, XP, progres) tersimpan otomatis saat dipakai.

Semua form memakai token CSRF dan prepared statement. Menghapus data induk (kursus, kuis, soal, pengguna) ikut
menghapus data turunannya lewat ON DELETE CASCADE.

Catatan: halaman admin Aktivitas Belajar (tampilan grafik) dan Analitik masih data contoh statis; data aktivitas
aslinya bisa dikelola lewat Kelola Data -> Aktivitas Belajar. Saklar "Jenis Notifikasi" di Pengaturan Notifikasi
belum punya kolom di database sehingga belum tersimpan.

## Struktur singkat

```
database/db_numa.sql   skema + data contoh (import lewat phpMyAdmin)
includes/db.php        koneksi PDO + helper query (qAll, qRow, qVal, qExec)
includes/functions.php helper umum, session/login, flash, cookie
includes/model.php     logika: XP/streak, kuis, kesalahan, misi, hati, liga, pencapaian, laporan
includes/crud.php      mesin CRUD generik (definisi tabel + validasi) untuk admin-data.php
includes/data.php      menu navbar/sidebar
user/                  halaman siswa (quiz-kerjakan.php & quiz-hasil.php = alur kuis)
admin/                 halaman admin (kursus-proses.php = proses CRUD kursus)
uploads/kursus/        thumbnail kursus yang diupload admin
uploads/profil/        foto profil admin
```

## Catatan database

- Nama tabel mengikuti dokumen perancangan (`tb_users`, `tb_kursus`, ...).
- Penambahan kecil: kolom `waktu` pada `tb_aktivitas_belajar` (supaya aktivitas harian/mingguan bisa dihitung).
- Aturan progres misi & pencapaian dipasangkan lewat `id_misi` / `id_pencapaian` pada data contoh
  (lihat komentar di `includes/model.php`).
- Waktu data contoh dibuat relatif terhadap saat SQL di-import, jadi streak dan liga langsung terlihat hidup.
