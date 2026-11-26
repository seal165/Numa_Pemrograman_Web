-- =====================================================================
-- Numa  |  Database: db_numa  (MySQL / MariaDB, dipakai lewat phpMyAdmin)
-- Cara pakai: phpMyAdmin > Import > pilih file ini > Go.
-- Semua tabel diawali tb_ sesuai dokumen perancangan database.
-- Catatan: tb_aktivitas_belajar ditambah kolom `waktu` (tidak ada di dokumen
--          awal) supaya aktivitas harian/mingguan bisa dihitung.
-- Waktu data contoh dibuat relatif terhadap saat file ini di-import.
-- =====================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET time_zone = '+07:00';

CREATE DATABASE IF NOT EXISTS db_numa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_numa;

DROP TABLE IF EXISTS tb_laporan_konten;
DROP TABLE IF EXISTS tb_laporan;
DROP TABLE IF EXISTS tb_pengaturan_notifikasi;
DROP TABLE IF EXISTS tb_notifikasi;
DROP TABLE IF EXISTS tb_aktivitas_belajar;
DROP TABLE IF EXISTS tb_liga_peringkat;
DROP TABLE IF EXISTS tb_transaksi_hati;
DROP TABLE IF EXISTS tb_paket_hati;
DROP TABLE IF EXISTS tb_pencapaian_user;
DROP TABLE IF EXISTS tb_pencapaian;
DROP TABLE IF EXISTS tb_misi_user;
DROP TABLE IF EXISTS tb_misi;
DROP TABLE IF EXISTS tb_xp_log;
DROP TABLE IF EXISTS tb_kesalahan;
DROP TABLE IF EXISTS tb_jawaban_sesi;
DROP TABLE IF EXISTS tb_sesi_kuis;
DROP TABLE IF EXISTS tb_progres_flashcard;
DROP TABLE IF EXISTS tb_progres_materi;
DROP TABLE IF EXISTS tb_flashcard;
DROP TABLE IF EXISTS tb_opsi_jawaban;
DROP TABLE IF EXISTS tb_soal;
DROP TABLE IF EXISTS tb_kuis;
DROP TABLE IF EXISTS tb_materi;
DROP TABLE IF EXISTS tb_kursus;
DROP TABLE IF EXISTS tb_pertemanan;
DROP TABLE IF EXISTS tb_statistik_user;
DROP TABLE IF EXISTS tb_users;


CREATE TABLE tb_users (
  id_user INT NOT NULL AUTO_INCREMENT,
  username VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  nama VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('Siswa','Admin') NOT NULL DEFAULT 'Siswa',
  status VARCHAR(50) NOT NULL DEFAULT 'Aktif',
  no_telepon VARCHAR(20) DEFAULT NULL,
  jabatan VARCHAR(100) DEFAULT NULL,
  bio TEXT,
  foto VARCHAR(255) DEFAULT NULL,
  dibuat_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_user),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE tb_statistik_user (
  id_user INT NOT NULL,
  hati INT NOT NULL DEFAULT 5,
  streak INT NOT NULL DEFAULT 0,
  xp INT NOT NULL DEFAULT 0,
  koin INT NOT NULL DEFAULT 0,
  akurasi DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (id_user),
  CONSTRAINT fk_statistik_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_pertemanan (
  id_user INT NOT NULL,
  id_teman INT NOT NULL,
  dibuat_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_user, id_teman),
  CONSTRAINT fk_pertemanan_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_pertemanan_teman FOREIGN KEY (id_teman) REFERENCES tb_users (id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_kursus (
  id_kursus INT NOT NULL AUTO_INCREMENT,
  nama VARCHAR(150) NOT NULL,
  kategori VARCHAR(100) NOT NULL,
  tingkat VARCHAR(50) NOT NULL,
  deskripsi TEXT,
  thumbnail VARCHAR(255) DEFAULT NULL,
  status ENUM('Draft','Publish') NOT NULL DEFAULT 'Draft',
  ikon VARCHAR(100) DEFAULT NULL,
  warna VARCHAR(7) DEFAULT NULL,
  dibuat_oleh INT DEFAULT NULL,
  PRIMARY KEY (id_kursus),
  CONSTRAINT fk_kursus_pembuat FOREIGN KEY (dibuat_oleh) REFERENCES tb_users (id_user) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_materi (
  id_materi INT NOT NULL AUTO_INCREMENT,
  id_kursus INT NOT NULL,
  judul VARCHAR(150) NOT NULL,
  urutan INT NOT NULL,
  tipe ENUM('Teks','Video','Dokumen') NOT NULL DEFAULT 'Teks',
  xp_reward INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id_materi),
  CONSTRAINT fk_materi_kursus FOREIGN KEY (id_kursus) REFERENCES tb_kursus (id_kursus) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_kuis (
  id_kuis INT NOT NULL AUTO_INCREMENT,
  id_kursus INT NOT NULL,
  id_materi INT DEFAULT NULL,
  judul VARCHAR(150) NOT NULL,
  durasi_menit INT NOT NULL DEFAULT 0,
  nilai_lulus INT NOT NULL DEFAULT 60,
  status VARCHAR(50) NOT NULL DEFAULT 'Aktif',
  PRIMARY KEY (id_kuis),
  CONSTRAINT fk_kuis_kursus FOREIGN KEY (id_kursus) REFERENCES tb_kursus (id_kursus) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_kuis_materi FOREIGN KEY (id_materi) REFERENCES tb_materi (id_materi) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_soal (
  id_soal INT NOT NULL AUTO_INCREMENT,
  id_kuis INT NOT NULL,
  pertanyaan TEXT NOT NULL,
  pembahasan TEXT,
  PRIMARY KEY (id_soal),
  CONSTRAINT fk_soal_kuis FOREIGN KEY (id_kuis) REFERENCES tb_kuis (id_kuis) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_opsi_jawaban (
  id_opsi INT NOT NULL AUTO_INCREMENT,
  id_soal INT NOT NULL,
  label CHAR(1) NOT NULL,
  teks TEXT NOT NULL,
  is_benar TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_opsi),
  CONSTRAINT fk_opsi_soal FOREIGN KEY (id_soal) REFERENCES tb_soal (id_soal) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_flashcard (
  id_kartu INT NOT NULL AUTO_INCREMENT,
  id_kursus INT NOT NULL,
  pertanyaan TEXT NOT NULL,
  jawaban TEXT NOT NULL,
  petunjuk TEXT,
  rumus TEXT,
  PRIMARY KEY (id_kartu),
  CONSTRAINT fk_flashcard_kursus FOREIGN KEY (id_kursus) REFERENCES tb_kursus (id_kursus) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_progres_materi (
  id_progres INT NOT NULL AUTO_INCREMENT,
  id_user INT NOT NULL,
  id_materi INT NOT NULL,
  bintang INT NOT NULL DEFAULT 0,
  status ENUM('Selesai','Belum') NOT NULL DEFAULT 'Belum',
  xp_didapat INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id_progres),
  UNIQUE KEY uq_progres_materi (id_user, id_materi),
  CONSTRAINT fk_pmateri_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_pmateri_materi FOREIGN KEY (id_materi) REFERENCES tb_materi (id_materi) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_progres_flashcard (
  id_progres INT NOT NULL AUTO_INCREMENT,
  id_user INT NOT NULL,
  id_kartu INT NOT NULL,
  tingkat_paham ENUM('Paham','Ragu','Lupa') NOT NULL,
  terakhir_review DATETIME DEFAULT NULL,
  PRIMARY KEY (id_progres),
  UNIQUE KEY uq_progres_flashcard (id_user, id_kartu),
  CONSTRAINT fk_pflash_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_pflash_kartu FOREIGN KEY (id_kartu) REFERENCES tb_flashcard (id_kartu) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_sesi_kuis (
  id_sesi INT NOT NULL AUTO_INCREMENT,
  id_user INT NOT NULL,
  id_kuis INT NOT NULL,
  mode ENUM('Normal','Remedial') NOT NULL DEFAULT 'Normal',
  skor DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  jumlah_benar INT NOT NULL DEFAULT 0,
  xp_didapat INT NOT NULL DEFAULT 0,
  waktu_mulai DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_sesi),
  CONSTRAINT fk_sesi_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_sesi_kuis FOREIGN KEY (id_kuis) REFERENCES tb_kuis (id_kuis) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_jawaban_sesi (
  id_jawaban INT NOT NULL AUTO_INCREMENT,
  id_sesi INT NOT NULL,
  id_soal INT NOT NULL,
  id_opsi INT NOT NULL,
  is_benar TINYINT(1) NOT NULL DEFAULT 0,
  waktu_jawab_detik INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id_jawaban),
  CONSTRAINT fk_jsesi_sesi FOREIGN KEY (id_sesi) REFERENCES tb_sesi_kuis (id_sesi) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_jsesi_soal FOREIGN KEY (id_soal) REFERENCES tb_soal (id_soal) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_jsesi_opsi FOREIGN KEY (id_opsi) REFERENCES tb_opsi_jawaban (id_opsi) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_kesalahan (
  id_kesalahan INT NOT NULL AUTO_INCREMENT,
  id_user INT NOT NULL,
  id_soal INT NOT NULL,
  jawaban_salah TEXT,
  jenis_kesalahan VARCHAR(100) DEFAULT NULL,
  catatan TEXT,
  status_remedial VARCHAR(50) NOT NULL DEFAULT 'Belum',
  xp_potensial INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id_kesalahan),
  CONSTRAINT fk_kesalahan_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_kesalahan_soal FOREIGN KEY (id_soal) REFERENCES tb_soal (id_soal) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_xp_log (
  id_log INT NOT NULL AUTO_INCREMENT,
  id_user INT NOT NULL,
  sumber VARCHAR(100) NOT NULL,
  xp INT NOT NULL,
  tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_log),
  CONSTRAINT fk_xplog_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_misi (
  id_misi INT NOT NULL AUTO_INCREMENT,
  judul VARCHAR(150) NOT NULL,
  deskripsi TEXT NOT NULL,
  jenis ENUM('Harian','Mingguan','Spesial') NOT NULL DEFAULT 'Harian',
  target INT NOT NULL,
  reward_xp INT NOT NULL DEFAULT 0,
  reward_koin INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id_misi)
) ENGINE=InnoDB;

CREATE TABLE tb_misi_user (
  id_misi_user INT NOT NULL AUTO_INCREMENT,
  id_user INT NOT NULL,
  id_misi INT NOT NULL,
  progres INT NOT NULL DEFAULT 0,
  status VARCHAR(50) NOT NULL DEFAULT 'Berjalan',
  diklaim_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id_misi_user),
  CONSTRAINT fk_misiuser_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_misiuser_misi FOREIGN KEY (id_misi) REFERENCES tb_misi (id_misi) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_pencapaian (
  id_pencapaian INT NOT NULL AUTO_INCREMENT,
  judul VARCHAR(150) NOT NULL,
  ikon VARCHAR(100) DEFAULT NULL,
  deskripsi TEXT NOT NULL,
  target INT NOT NULL,
  PRIMARY KEY (id_pencapaian)
) ENGINE=InnoDB;

CREATE TABLE tb_pencapaian_user (
  id_pencapaian_user INT NOT NULL AUTO_INCREMENT,
  id_user INT NOT NULL,
  id_pencapaian INT NOT NULL,
  persen INT NOT NULL DEFAULT 0,
  tanggal_raih DATETIME DEFAULT NULL,
  PRIMARY KEY (id_pencapaian_user),
  UNIQUE KEY uq_pencapaian_user (id_user, id_pencapaian),
  CONSTRAINT fk_pcuser_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_pcuser_pencapaian FOREIGN KEY (id_pencapaian) REFERENCES tb_pencapaian (id_pencapaian) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_paket_hati (
  id_paket INT NOT NULL AUTO_INCREMENT,
  jumlah INT NOT NULL,
  harga_koin INT NOT NULL,
  PRIMARY KEY (id_paket)
) ENGINE=InnoDB;

CREATE TABLE tb_transaksi_hati (
  id_transaksi INT NOT NULL AUTO_INCREMENT,
  id_user INT NOT NULL,
  id_paket INT NOT NULL,
  harga INT NOT NULL,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_transaksi),
  CONSTRAINT fk_transaksi_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_transaksi_paket FOREIGN KEY (id_paket) REFERENCES tb_paket_hati (id_paket) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_liga_peringkat (
  id_peringkat INT NOT NULL AUTO_INCREMENT,
  id_user INT NOT NULL,
  nama_liga VARCHAR(100) NOT NULL,
  minggu DATE NOT NULL,
  xp_mingguan INT NOT NULL DEFAULT 0,
  peringkat INT DEFAULT NULL,
  PRIMARY KEY (id_peringkat),
  UNIQUE KEY uq_liga_user_minggu (id_user, minggu),
  CONSTRAINT fk_liga_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_aktivitas_belajar (
  id_aktivitas INT NOT NULL AUTO_INCREMENT,
  id_user INT NOT NULL,
  id_kursus INT DEFAULT NULL,
  jenis ENUM('Belajar','Kuis') NOT NULL,
  durasi_menit INT NOT NULL DEFAULT 0,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_aktivitas),
  CONSTRAINT fk_aktivitas_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_aktivitas_kursus FOREIGN KEY (id_kursus) REFERENCES tb_kursus (id_kursus) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_notifikasi (
  id_notifikasi INT NOT NULL AUTO_INCREMENT,
  id_user INT NOT NULL,
  judul VARCHAR(150) NOT NULL,
  jenis VARCHAR(100) NOT NULL,
  sudah_dibaca TINYINT(1) NOT NULL DEFAULT 0,
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_notifikasi),
  CONSTRAINT fk_notif_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_pengaturan_notifikasi (
  id_user INT NOT NULL,
  kanal_email TINYINT(1) NOT NULL DEFAULT 1,
  kanal_push TINYINT(1) NOT NULL DEFAULT 1,
  kanal_wa TINYINT(1) NOT NULL DEFAULT 0,
  kanal_sms TINYINT(1) NOT NULL DEFAULT 0,
  frekuensi VARCHAR(50) NOT NULL DEFAULT 'Instan',
  jam_tenang_mulai TIME DEFAULT NULL,
  jam_tenang_akhir TIME DEFAULT NULL,
  PRIMARY KEY (id_user),
  CONSTRAINT fk_pnotif_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_laporan (
  id_laporan INT NOT NULL AUTO_INCREMENT,
  id_admin INT DEFAULT NULL,
  nama VARCHAR(150) NOT NULL,
  jenis VARCHAR(100) NOT NULL,
  periode_mulai DATE NOT NULL,
  periode_akhir DATE NOT NULL,
  format ENUM('PDF','CSV','XLSX') NOT NULL DEFAULT 'PDF',
  ukuran VARCHAR(50) DEFAULT NULL,
  status VARCHAR(50) NOT NULL DEFAULT 'Selesai',
  dibuat_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_laporan),
  CONSTRAINT fk_laporan_admin FOREIGN KEY (id_admin) REFERENCES tb_users (id_user) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_laporan_konten (
  id_laporan_konten INT NOT NULL AUTO_INCREMENT,
  id_pelapor INT DEFAULT NULL,
  id_soal INT NOT NULL,
  alasan TEXT NOT NULL,
  status VARCHAR(50) NOT NULL DEFAULT 'Open',
  waktu DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_laporan_konten),
  CONSTRAINT fk_lkonten_pelapor FOREIGN KEY (id_pelapor) REFERENCES tb_users (id_user) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_lkonten_soal FOREIGN KEY (id_soal) REFERENCES tb_soal (id_soal) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------- DATA CONTOH -------------------------
INSERT INTO tb_users (id_user, username, email, nama, password_hash, role, status, no_telepon, jabatan, bio, foto, dibuat_at) VALUES
  (1, 'jey_math', 'jey.pratama@sekolah.sch.id', 'Jey Raditya Pratama', '$2y$10$awo.jmtvF0s/1ytPS7Ckeexy898JFohYH73pkI3hM8qktc5X8PA7O', 'Siswa', 'Aktif', '081234567801', NULL, 'Suka aljabar dan teka-teki angka.', NULL, DATE_SUB(NOW(), INTERVAL 40 DAY)),
  (2, 'arka_juara', 'arka@sekolah.sch.id', 'Arka Juara', '$2y$10$krQ.O9YrS0fTdaLN8oUrbO7Y8Mm/c1hCbmQlHY.x1iTYLA55pK9oe', 'Siswa', 'Aktif', NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 38 DAY)),
  (3, 'admin', 'admin@numa.id', 'Alya Rahmani', '$2y$10$7mldyTsJMaN323Ezs1GpwOnY4ySzTmchhVU0kMHE11/fVH6OYQ7tm', 'Admin', 'Aktif', '081234567800', 'Super Admin', 'Administrator utama platform Numa.', NULL, DATE_SUB(NOW(), INTERVAL 60 DAY)),
  (4, 'radit123', 'radit123@gmail.com', 'Raditya', '$2y$10$HCjThqlbKCdtYQ3s8I2jXeAxLnRgulnA/OCxHGR34deihSiHh.6Se', 'Siswa', 'Aktif', NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 5 DAY)),
  (5, 'jono', 'jono@sekolah.sch.id', 'Jono', '$2y$10$krQ.O9YrS0fTdaLN8oUrbO7Y8Mm/c1hCbmQlHY.x1iTYLA55pK9oe', 'Siswa', 'Aktif', NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 30 DAY)),
  (6, 'haechan_lee', 'haechan@sekolah.sch.id', 'Haechan Lee', '$2y$10$krQ.O9YrS0fTdaLN8oUrbO7Y8Mm/c1hCbmQlHY.x1iTYLA55pK9oe', 'Siswa', 'Aktif', NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 30 DAY)),
  (7, 'manusia', 'manusia@sekolah.sch.id', 'manusia', '$2y$10$krQ.O9YrS0fTdaLN8oUrbO7Y8Mm/c1hCbmQlHY.x1iTYLA55pK9oe', 'Siswa', 'Aktif', NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 28 DAY)),
  (8, 'rian_s', 'rian.santoso@sekolah.sch.id', 'Rian Santoso', '$2y$10$krQ.O9YrS0fTdaLN8oUrbO7Y8Mm/c1hCbmQlHY.x1iTYLA55pK9oe', 'Siswa', 'Aktif', NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 25 DAY)),
  (9, 'nadia_p', 'nadia.putri@sekolah.sch.id', 'Nadia Putri', '$2y$10$krQ.O9YrS0fTdaLN8oUrbO7Y8Mm/c1hCbmQlHY.x1iTYLA55pK9oe', 'Siswa', 'Aktif', NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 25 DAY)),
  (10, 'adit_f', 'adit.f@pelajar.id', 'Adit Firmansyah', '$2y$10$krQ.O9YrS0fTdaLN8oUrbO7Y8Mm/c1hCbmQlHY.x1iTYLA55pK9oe', 'Siswa', 'Tidak Aktif', NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 50 DAY)),
  (11, 'salsa_n', 'salsa.n@sekolah.id', 'Salsa Nabila', '$2y$10$krQ.O9YrS0fTdaLN8oUrbO7Y8Mm/c1hCbmQlHY.x1iTYLA55pK9oe', 'Siswa', 'Aktif', NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 20 DAY)),
  (12, 'zahra_m', 'zahra.m@belajar.id', 'Zahra Mulyani', '$2y$10$krQ.O9YrS0fTdaLN8oUrbO7Y8Mm/c1hCbmQlHY.x1iTYLA55pK9oe', 'Siswa', 'Aktif', NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 15 DAY)),
  (13, 'rizky_h', 'rizky.h@sekolah.id', 'Rizky Hidayat', '$2y$10$krQ.O9YrS0fTdaLN8oUrbO7Y8Mm/c1hCbmQlHY.x1iTYLA55pK9oe', 'Siswa', 'Aktif', NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO tb_kursus (id_kursus, nama, kategori, tingkat, deskripsi, thumbnail, status, ikon, warna, dibuat_oleh) VALUES
  (1, 'Aljabar Linear Dasar', 'Matematika', 'Kelas 7–8', 'Variabel, substitusi nilai, dan penyederhanaan suku sejenis.', NULL, 'Publish', 'fa-xmark', '#7C3AED', 3),
  (2, 'Operasi Bilangan', 'Matematika', 'Kelas 4–6', 'Kuasai kelipatan, pembagian presisi, dan trik mental aritmatika dasar sebelum berpetualang ke dunia pecahan.', NULL, 'Publish', 'fa-leaf', '#059669', 3),
  (3, 'Geometri & Pythagoras', 'Matematika', 'Kelas 8–9', 'Segitiga siku-siku, tripel Pythagoras, dan bidang koordinat.', NULL, 'Publish', 'fa-shapes', '#F97316', 3),
  (4, 'Statistika Dasar', 'Matematika', 'Kelas 9', 'Mean, median, modus, dan penyajian data.', NULL, 'Draft', 'fa-chart-column', '#2563EB', 3),
  (5, 'Pengantar IPA Terpadu', 'Sains', 'Kelas 7', 'Besaran, satuan, dan pengukuran dalam IPA.', NULL, 'Draft', 'fa-flask', '#DC2626', 3);

INSERT INTO tb_materi (id_materi, id_kursus, judul, urutan, tipe, xp_reward) VALUES
  (1, 1, 'Variabel & Suku Sejenis', 1, 'Teks', 45),
  (2, 1, 'Persamaan Linear Satu Variabel', 2, 'Video', 60),
  (3, 1, 'Substitusi & Penyederhanaan', 3, 'Teks', 60),
  (4, 1, 'Evaluasi Unit: Ksatria Aljabar', 4, 'Teks', 150),
  (5, 2, 'Penjumlahan & Pengurangan Cepat', 1, 'Teks', 45),
  (6, 2, 'Tabel Perkalian Dasar', 2, 'Teks', 60),
  (7, 2, 'Pembagian & Bilangan Bulat', 3, 'Video', 60),
  (8, 2, 'Pecahan Sederhana', 4, 'Teks', 60),
  (9, 2, 'Evaluasi Unit 1: Ksatria Angka', 5, 'Dokumen', 150),
  (10, 3, 'Segitiga Siku-siku', 1, 'Teks', 45),
  (11, 3, 'Teorema Pythagoras', 2, 'Video', 60),
  (12, 3, 'Bidang Koordinat', 3, 'Teks', 60);

INSERT INTO tb_kuis (id_kuis, id_kursus, id_materi, judul, durasi_menit, nilai_lulus, status) VALUES
  (1, 1, 1, 'Kuis Variabel & Suku Sejenis', 5, 60, 'Aktif'),
  (2, 1, 2, 'Kuis Persamaan Linear', 8, 60, 'Aktif'),
  (3, 1, 3, 'Kuis Substitusi & Penyederhanaan', 8, 60, 'Aktif'),
  (4, 1, 4, 'Evaluasi Unit: Ksatria Aljabar', 10, 70, 'Aktif'),
  (5, 2, 5, 'Kuis Penjumlahan & Pengurangan', 5, 60, 'Aktif'),
  (6, 2, 6, 'Kuis Tabel Perkalian', 5, 60, 'Aktif'),
  (7, 2, 7, 'Kuis Pembagian & Bilangan Bulat', 5, 60, 'Aktif'),
  (8, 2, 8, 'Kuis Pecahan Sederhana', 5, 60, 'Aktif'),
  (9, 2, 9, 'Evaluasi Unit 1: Ksatria Angka', 8, 70, 'Aktif'),
  (10, 3, 10, 'Kuis Segitiga Siku-siku', 5, 60, 'Aktif'),
  (11, 3, 11, 'Kuis Teorema Pythagoras', 8, 60, 'Aktif'),
  (12, 3, 12, 'Kuis Bidang Koordinat', 8, 60, 'Aktif');

INSERT INTO tb_soal (id_soal, id_kuis, pertanyaan, pembahasan) VALUES
  (1, 1, 'Sederhanakan: 3x + 5x = ?', 'Suku sejenis dijumlahkan koefisiennya: 3x + 5x = 8x.'),
  (2, 1, 'Manakah pasangan suku sejenis?', 'Suku sejenis memiliki variabel dan pangkat yang sama, yaitu 3x dan 5x.'),
  (3, 1, 'Sederhanakan: 7a - 2a + a = ?', '7a - 2a + a = (7 - 2 + 1)a = 6a.'),
  (4, 2, 'Jika 3x + 7 = 22, berapakah nilai x ?', '3x = 22 - 7 = 15, sehingga x = 15 ÷ 3 = 5.'),
  (5, 2, 'Jika x - 5 = 8, berapakah nilai x ?', 'Tambahkan 5 pada kedua ruas: x = 8 + 5 = 13.'),
  (6, 2, 'Jika 2x + 3 = 4x - 5, berapakah nilai x ?', 'Pindahkan suku: 3 + 5 = 4x - 2x, sehingga 8 = 2x dan x = 4.'),
  (7, 3, 'Jika x = 4, berapakah nilai 3x - 2 ?', '3(4) - 2 = 12 - 2 = 10.'),
  (8, 3, 'Sederhanakan: (2x - 3)(x + 4)', 'Metode FOIL: 2x² + 8x - 3x - 12 = 2x² + 5x - 12. Jangan lupa menjumlahkan suku tengah (8x - 3x).'),
  (9, 3, 'Bentuk faktor dari a² - b² adalah ...', 'Selisih dua kuadrat: a² - b² = (a - b)(a + b).'),
  (10, 4, 'Jika 5x - 4 = 21, maka x = ...', '5x = 25, sehingga x = 5.'),
  (11, 4, 'Berapakah nilai 2(x + 3) jika x = 2 ?', '2(2 + 3) = 2 × 5 = 10.'),
  (12, 4, 'Jika 4x = 36, berapakah x ?', 'x = 36 ÷ 4 = 9.'),
  (13, 5, 'Hitung: 48 + 37 = ?', '48 + 37 = 85. Jumlahkan satuan dulu (8 + 7 = 15, tulis 5 simpan 1), lalu puluhan (4 + 3 + 1 = 8).'),
  (14, 5, 'Hitung: 120 - 45 = ?', '120 - 45 = 75. Kurangi 40 dulu (jadi 80), lalu kurangi 5 (jadi 75).'),
  (15, 5, 'Berapakah 256 + 144?', '256 + 144 = 400. Puluhan 56 + 44 = 100, ditambah 200 + 100 = 300 lalu totalnya 400.'),
  (16, 6, '7 × 8 = ?', '7 × 8 = 56. Ingat pola 5-6-7-8: 56 = 7 × 8.'),
  (17, 6, '9 × 6 = ?', '9 × 6 = 54. Trik jari: 9 × n, puluhannya n - 1 dan jumlah digitnya 9.'),
  (18, 6, '12 × 5 = ?', '12 × 5 = 60, sama dengan setengah dari 12 × 10 = 120.'),
  (19, 7, 'Hitung: 144 ÷ 12 = ?', '144 ÷ 12 = 12 karena 12 × 12 = 144.'),
  (20, 7, 'Hitung: -15 + 8 × (-3) = ?', 'Hierarki operasi (KABATAKU): perkalian dikerjakan lebih dulu. Langkah 1: 8 × (-3) = -24. Langkah 2: -15 + (-24) = -39.'),
  (21, 7, 'Hasil dari -12 ÷ 4 adalah ...', 'Bilangan negatif dibagi bilangan positif hasilnya negatif: -12 ÷ 4 = -3.'),
  (22, 8, 'Berapakah 1/2 + 1/4 ?', 'Samakan penyebut: 1/2 = 2/4, sehingga 2/4 + 1/4 = 3/4.'),
  (23, 8, 'Bentuk paling sederhana dari 6/8 adalah ...', 'Bagi pembilang dan penyebut dengan FPB 2: 6/8 = 3/4.'),
  (24, 8, 'Berapakah 2/3 dari 18 ?', '18 ÷ 3 = 6, lalu 6 × 2 = 12.'),
  (25, 9, 'Berapakah hasil dari 2² + 3² ?', '2² = 4 dan 3² = 9, sehingga 4 + 9 = 13.'),
  (26, 9, 'Berapakah 25% dari 80 ?', '25% = 1/4, sehingga 80 ÷ 4 = 20.'),
  (27, 9, 'Hitung: 3 × (4 + 5) - 6 = ?', 'Kerjakan kurung dulu: 3 × 9 = 27, lalu 27 - 6 = 21.'),
  (28, 9, 'Dalam hitung campuran, operasi yang dikerjakan paling awal adalah ...', 'Urutan KABATAKU: Kurung, Pangkat, Bagi/Kali, Tambah/Kurang.'),
  (29, 10, 'Sisi terpanjang pada segitiga siku-siku disebut ...', 'Sisi yang berhadapan dengan sudut siku-siku disebut sisi miring atau hipotenusa.'),
  (30, 10, 'Jumlah sudut dalam sebuah segitiga adalah ...', 'Jumlah ketiga sudut dalam segitiga selalu 180°.'),
  (31, 10, 'Besar sudut siku-siku adalah ...', 'Sudut siku-siku besarnya tepat 90°.'),
  (32, 11, 'Sisi miring segitiga siku-siku dengan alas 9 cm dan tinggi 12 cm adalah ...', 'c² = 9² + 12² = 81 + 144 = 225, sehingga c = 15 cm. Ingat: 225 adalah c², bukan c.'),
  (33, 11, 'Rumus Pythagoras untuk sisi miring c adalah ...', 'Kuadrat sisi miring sama dengan jumlah kuadrat kedua sisi siku-sikunya.'),
  (34, 11, 'Manakah yang merupakan tripel Pythagoras?', '3² + 4² = 9 + 16 = 25 = 5².'),
  (35, 12, 'Titik (3, 4) terletak pada kuadran ...', 'x positif dan y positif berada di kuadran I.'),
  (36, 12, 'Titik asal pada bidang koordinat adalah ...', 'Titik asal berada di perpotongan sumbu x dan sumbu y, yaitu (0, 0).'),
  (37, 12, 'Jarak titik (0, 0) ke titik (3, 4) adalah ...', 'd = √(3² + 4²) = √25 = 5.');

INSERT INTO tb_opsi_jawaban (id_opsi, id_soal, label, teks, is_benar) VALUES
  (1, 1, 'A', '8x', 1),
  (2, 1, 'B', '15x', 0),
  (3, 1, 'C', '8x²', 0),
  (4, 1, 'D', '35x', 0),
  (5, 2, 'A', '3x dan 5x', 1),
  (6, 2, 'B', '3x dan 5y', 0),
  (7, 2, 'C', '2x dan 2x²', 0),
  (8, 2, 'D', '4 dan 4x', 0),
  (9, 3, 'A', '6a', 1),
  (10, 3, 'B', '5a', 0),
  (11, 3, 'C', '4a', 0),
  (12, 3, 'D', '10a', 0),
  (13, 4, 'A', '3', 0),
  (14, 4, 'B', '5', 1),
  (15, 4, 'C', '7', 0),
  (16, 4, 'D', '9', 0),
  (17, 5, 'A', '3', 0),
  (18, 5, 'B', '11', 0),
  (19, 5, 'C', '13', 1),
  (20, 5, 'D', '40', 0),
  (21, 6, 'A', '2', 0),
  (22, 6, 'B', '3', 0),
  (23, 6, 'C', '4', 1),
  (24, 6, 'D', '8', 0),
  (25, 7, 'A', '10', 1),
  (26, 7, 'B', '12', 0),
  (27, 7, 'C', '14', 0),
  (28, 7, 'D', '8', 0),
  (29, 8, 'A', '2x² + 5x - 12', 1),
  (30, 8, 'B', '2x² + 11x - 12', 0),
  (31, 8, 'C', '2x² - 5x - 12', 0),
  (32, 8, 'D', '2x² + 5x + 12', 0),
  (33, 9, 'A', '(a - b)(a + b)', 1),
  (34, 9, 'B', '(a - b)²', 0),
  (35, 9, 'C', '(a + b)²', 0),
  (36, 9, 'D', 'a(a - b)', 0),
  (37, 10, 'A', '3', 0),
  (38, 10, 'B', '4', 0),
  (39, 10, 'C', '5', 1),
  (40, 10, 'D', '6', 0),
  (41, 11, 'A', '10', 1),
  (42, 11, 'B', '8', 0),
  (43, 11, 'C', '12', 0),
  (44, 11, 'D', '14', 0),
  (45, 12, 'A', '7', 0),
  (46, 12, 'B', '8', 0),
  (47, 12, 'C', '9', 1),
  (48, 12, 'D', '12', 0),
  (49, 13, 'A', '75', 0),
  (50, 13, 'B', '85', 1),
  (51, 13, 'C', '84', 0),
  (52, 13, 'D', '95', 0),
  (53, 14, 'A', '65', 0),
  (54, 14, 'B', '75', 1),
  (55, 14, 'C', '85', 0),
  (56, 14, 'D', '165', 0),
  (57, 15, 'A', '400', 1),
  (58, 15, 'B', '390', 0),
  (59, 15, 'C', '410', 0),
  (60, 15, 'D', '380', 0),
  (61, 16, 'A', '54', 0),
  (62, 16, 'B', '56', 1),
  (63, 16, 'C', '63', 0),
  (64, 16, 'D', '49', 0),
  (65, 17, 'A', '54', 1),
  (66, 17, 'B', '56', 0),
  (67, 17, 'C', '63', 0),
  (68, 17, 'D', '45', 0),
  (69, 18, 'A', '50', 0),
  (70, 18, 'B', '60', 1),
  (71, 18, 'C', '65', 0),
  (72, 18, 'D', '72', 0),
  (73, 19, 'A', '10', 0),
  (74, 19, 'B', '11', 0),
  (75, 19, 'C', '12', 1),
  (76, 19, 'D', '14', 0),
  (77, 20, 'A', '-21', 0),
  (78, 20, 'B', '-39', 1),
  (79, 20, 'C', '-9', 0),
  (80, 20, 'D', '39', 0),
  (81, 21, 'A', '3', 0),
  (82, 21, 'B', '-3', 1),
  (83, 21, 'C', '-8', 0),
  (84, 21, 'D', '-48', 0),
  (85, 22, 'A', '2/6', 0),
  (86, 22, 'B', '3/4', 1),
  (87, 22, 'C', '1/6', 0),
  (88, 22, 'D', '2/4', 0),
  (89, 23, 'A', '3/4', 1),
  (90, 23, 'B', '2/3', 0),
  (91, 23, 'C', '6/4', 0),
  (92, 23, 'D', '1/2', 0),
  (93, 24, 'A', '9', 0),
  (94, 24, 'B', '12', 1),
  (95, 24, 'C', '6', 0),
  (96, 24, 'D', '15', 0),
  (97, 25, 'A', '10', 0),
  (98, 25, 'B', '12', 0),
  (99, 25, 'C', '13', 1),
  (100, 25, 'D', '25', 0),
  (101, 26, 'A', '15', 0),
  (102, 26, 'B', '20', 1),
  (103, 26, 'C', '25', 0),
  (104, 26, 'D', '40', 0),
  (105, 27, 'A', '21', 1),
  (106, 27, 'B', '27', 0),
  (107, 27, 'C', '15', 0),
  (108, 27, 'D', '33', 0),
  (109, 28, 'A', 'Tanda kurung', 1),
  (110, 28, 'B', 'Penjumlahan', 0),
  (111, 28, 'C', 'Pengurangan', 0),
  (112, 28, 'D', 'Dari kiri ke kanan', 0),
  (113, 29, 'A', 'Sisi miring (hipotenusa)', 1),
  (114, 29, 'B', 'Alas', 0),
  (115, 29, 'C', 'Tinggi', 0),
  (116, 29, 'D', 'Diagonal', 0),
  (117, 30, 'A', '90°', 0),
  (118, 30, 'B', '180°', 1),
  (119, 30, 'C', '270°', 0),
  (120, 30, 'D', '360°', 0),
  (121, 31, 'A', '45°', 0),
  (122, 31, 'B', '60°', 0),
  (123, 31, 'C', '90°', 1),
  (124, 31, 'D', '180°', 0),
  (125, 32, 'A', '13 cm', 0),
  (126, 32, 'B', '15 cm', 1),
  (127, 32, 'C', '21 cm', 0),
  (128, 32, 'D', '225 cm', 0),
  (129, 33, 'A', 'c² = a² + b²', 1),
  (130, 33, 'B', 'c = a + b', 0),
  (131, 33, 'C', 'c² = a² - b²', 0),
  (132, 33, 'D', 'a² = b² - c²', 0),
  (133, 34, 'A', '3, 4, 5', 1),
  (134, 34, 'B', '2, 3, 4', 0),
  (135, 34, 'C', '4, 5, 7', 0),
  (136, 34, 'D', '5, 6, 8', 0),
  (137, 35, 'A', 'I', 1),
  (138, 35, 'B', 'II', 0),
  (139, 35, 'C', 'III', 0),
  (140, 35, 'D', 'IV', 0),
  (141, 36, 'A', '(0, 0)', 1),
  (142, 36, 'B', '(1, 1)', 0),
  (143, 36, 'C', '(0, 1)', 0),
  (144, 36, 'D', '(1, 0)', 0),
  (145, 37, 'A', '5', 1),
  (146, 37, 'B', '7', 0),
  (147, 37, 'C', '12', 0),
  (148, 37, 'D', '25', 0);

INSERT INTO tb_flashcard (id_kartu, id_kursus, pertanyaan, jawaban, petunjuk, rumus) VALUES
  (1, 1, 'Bagaimana rumus pemfaktoran selisih dua kuadrat dari bentuk aljabar berikut?', 'a² - b² = (a - b)(a + b)', 'Ingat perkalian sekawan yang saling menghilangkan suku tengah.', 'a² - b²'),
  (2, 1, 'Bagaimana bentuk umum persamaan garis lurus?', 'y = mx + c (m = gradien, c = titik potong sumbu-y)', 'm menunjukkan kemiringan garis, c adalah nilai y saat x = 0.', 'y = ... ?'),
  (3, 1, 'Jabarkan kuadrat dari jumlah dua suku berikut.', '(a + b)² = a² + 2ab + b²', 'Jangan lupa suku tengah 2ab.', '(a + b)²'),
  (4, 1, 'Bagaimana aturan eksponen untuk perkalian bilangan berbasis sama?', 'aᵐ × aⁿ = aᵐ⁺ⁿ', 'Basis sama berarti pangkatnya dijumlahkan.', 'aᵐ × aⁿ'),
  (5, 2, 'Berapa 25% dari suatu bilangan N?', '25% × N = N ÷ 4', '25% sama dengan seperempat.', '25% × N'),
  (6, 2, 'Bagaimana urutan mengerjakan hitung campuran berikut?', 'Kurung → Pangkat → Kali/Bagi → Tambah/Kurang. Hasilnya: -15 + (-24) = -39', 'KABATAKU: perkalian lebih dulu daripada penjumlahan.', '-15 + 8 × (-3)'),
  (7, 2, 'Bagaimana cara menjumlahkan pecahan berpenyebut berbeda?', 'Samakan penyebut: 2/4 + 1/4 = 3/4', 'Cari KPK dari kedua penyebut.', '1/2 + 1/4'),
  (8, 2, 'Berapa hasil perkalian dua bilangan negatif?', '(-3) × (-4) = +12 (negatif × negatif = positif)', 'Tanda yang sama menghasilkan positif.', '(-3) × (-4)'),
  (9, 3, 'Apa bunyi rumus teorema Pythagoras?', 'c² = a² + b² (c adalah sisi miring)', 'c selalu sisi terpanjang, berhadapan dengan sudut siku-siku.', 'c² = a² + b²'),
  (10, 3, 'Bagaimana rumus luas permukaan tabung?', 'L = 2πr(r + t)', 'Dua tutup lingkaran ditambah selimut tabung.', 'L = ... ?'),
  (11, 3, 'Bagaimana rumus jarak dua titik pada bidang koordinat?', 'd = √((x₂ - x₁)² + (y₂ - y₁)²)', 'Ini adalah Pythagoras pada bidang koordinat.', 'd(P, Q)'),
  (12, 3, 'Bagaimana rumus luas segitiga?', 'L = ½ × alas × tinggi', 'Tinggi tegak lurus terhadap alas.', 'L = ... ?');

INSERT INTO tb_misi (id_misi, judul, deskripsi, jenis, target, reward_xp, reward_koin) VALUES
  (1, 'Pemanasan Pagi', 'Selesaikan 5 latihan kuis matematika.', 'Harian', 5, 30, 30),
  (2, 'Penjaga Streak', 'Belajar minimal 10 menit tanpa jeda.', 'Harian', 10, 50, 0),
  (3, 'Akurasi Ksatria', 'Capai skor minimal 90% pada sesi kuis.', 'Harian', 1, 60, 0),
  (4, 'Maraton 100 Soal', 'Tuntaskan 100 soal matematika dalam 7 hari di mode kuis apa pun.', 'Mingguan', 100, 250, 0),
  (5, 'Juara Tanpa Salah', 'Perbaiki seluruh soal yang keliru di Lab Kesalahan pekan ini.', 'Mingguan', 3, 150, 0);

INSERT INTO tb_pencapaian (id_pencapaian, judul, ikon, deskripsi, target) VALUES
  (1, 'Api Membara', '🔥', 'Pertahankan latihan matematika 7 hari berturut-turut tanpa jeda.', 7),
  (2, 'Orang Bijak', '🧠', 'Kumpulkan lebih dari 10.000 XP dari soal matematika adaptif.', 10000),
  (3, 'Pakar Aljabar & Operasi', '➗', 'Selesaikan 50 kuis matematika dengan akurasi 100% tanpa salah langkah.', 50),
  (4, 'Juara Liga Pythagoras', '🏆', 'Mencapai finis di peringkat 3 besar mingguan dalam klasemen liga.', 3),
  (5, 'Penakluk Aljabar', '📐', 'Kuasai 15 bab konsep variabel dan persamaan dasar.', 15);

INSERT INTO tb_paket_hati (id_paket, jumlah, harga_koin) VALUES
  (1, 1, 50),
  (2, 3, 120),
  (3, 5, 220);

INSERT INTO tb_sesi_kuis (id_sesi, id_user, id_kuis, mode, skor, jumlah_benar, xp_didapat, waktu_mulai) VALUES
  (1, 1, 5, 'Normal', 100.0, 3, 30, DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (2, 1, 6, 'Normal', 66.67, 2, 20, DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (3, 1, 7, 'Normal', 33.33, 1, 10, DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO tb_jawaban_sesi (id_jawaban, id_sesi, id_soal, id_opsi, is_benar, waktu_jawab_detik) VALUES
  (1, 1, 13, 50, 1, 12),
  (2, 1, 14, 54, 1, 13),
  (3, 1, 15, 57, 1, 14),
  (4, 2, 16, 62, 1, 15),
  (5, 2, 17, 65, 1, 16),
  (6, 2, 18, 69, 0, 17),
  (7, 3, 19, 75, 1, 18),
  (8, 3, 20, 77, 0, 19),
  (9, 3, 21, 81, 0, 20);

INSERT INTO tb_kesalahan (id_user, id_soal, jawaban_salah, jenis_kesalahan, catatan, status_remedial, xp_potensial) VALUES
  (1, 18, '50', 'Salah Perhitungan Aritmatika', 'Kamu memilih 50, sedangkan jawaban yang benar adalah 60.', 'Belum', 20),
  (1, 20, '-21', 'Salah Perhitungan Aritmatika', 'Kamu memilih -21, sedangkan jawaban yang benar adalah -39. Kemungkinan kamu menjumlahkan (-15 + 8) lebih dulu sebelum dikalikan (-3).', 'Belum', 20),
  (1, 21, '3', 'Ketelitian Tanda (+/-)', 'Kamu memilih 3, sedangkan jawaban yang benar adalah -3. Perhatikan tanda negatif pada hasil.', 'Belum', 20);

INSERT INTO tb_progres_materi (id_user, id_materi, bintang, status, xp_didapat) VALUES
  (1, 5, 3, 'Selesai', 45),
  (1, 6, 1, 'Selesai', 60);

INSERT INTO tb_aktivitas_belajar (id_user, id_kursus, jenis, durasi_menit, waktu) VALUES
  (1, 2, 'Kuis', 5, DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (1, 2, 'Kuis', 6, DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (1, 2, 'Kuis', 7, DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (1, 2, 'Belajar', 10, DATE_SUB(DATE_SUB(NOW(), INTERVAL 3 DAY), INTERVAL 20 MINUTE)),
  (1, 2, 'Belajar', 8, DATE_SUB(DATE_SUB(NOW(), INTERVAL 2 DAY), INTERVAL 20 MINUTE)),
  (1, 2, 'Belajar', 6, DATE_SUB(DATE_SUB(NOW(), INTERVAL 1 DAY), INTERVAL 20 MINUTE));

INSERT INTO tb_progres_flashcard (id_user, id_kartu, tingkat_paham, terakhir_review) VALUES
  (1, 1, 'Paham', DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (1, 2, 'Ragu', DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (1, 3, 'Lupa', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO tb_xp_log (id_user, sumber, xp, tanggal) VALUES
  (1, 'Kuis: Kuis Penjumlahan & Pengurangan', 30, DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (1, 'Kuis: Kuis Tabel Perkalian', 20, DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (1, 'Kuis: Kuis Pembagian & Bilangan Bulat', 10, DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (1, 'Materi: Penjumlahan & Pengurangan Cepat', 45, DATE_SUB(DATE_SUB(NOW(), INTERVAL 3 DAY), INTERVAL 5 MINUTE)),
  (1, 'Materi: Tabel Perkalian Dasar', 60, DATE_SUB(DATE_SUB(NOW(), INTERVAL 2 DAY), INTERVAL 5 MINUTE)),
  (2, 'Kuis: Kuis Persamaan Linear', 90, NOW()),
  (2, 'Materi: Variabel & Suku Sejenis', 45, NOW()),
  (5, 'Kuis: Kuis Tabel Perkalian', 120, NOW()),
  (6, 'Kuis: Kuis Pecahan Sederhana', 156, NOW()),
  (6, 'Misi: Pemanasan Pagi', 100, NOW()),
  (7, 'Kuis: Kuis Segitiga Siku-siku', 50, NOW()),
  (8, 'Kuis: Evaluasi Unit 1: Ksatria Angka', 137, NOW()),
  (8, 'Misi: Penjaga Streak', 100, NOW()),
  (9, 'Kuis: Kuis Teorema Pythagoras', 150, NOW()),
  (11, 'Kuis: Kuis Bidang Koordinat', 70, NOW()),
  (12, 'Kuis: Kuis Substitusi & Penyederhanaan', 60, NOW());

INSERT INTO tb_statistik_user (id_user, hati, streak, xp, koin, akurasi) VALUES
  (1, 3, 3, 165, 120, 66.67),
  (2, 5, 10, 135, 40, 80.0),
  (3, 5, 0, 0, 0, 0.0),
  (4, 5, 0, 0, 0, 0.0),
  (5, 5, 7, 120, 40, 80.0),
  (6, 5, 10, 256, 40, 80.0),
  (7, 5, 1, 50, 40, 80.0),
  (8, 5, 12, 237, 40, 80.0),
  (9, 5, 6, 150, 40, 80.0),
  (10, 5, 0, 0, 0, 0.0),
  (11, 5, 4, 70, 40, 80.0),
  (12, 5, 2, 60, 40, 80.0),
  (13, 5, 0, 0, 0, 0.0);

INSERT INTO tb_pertemanan (id_user, id_teman, dibuat_at) VALUES
  (1, 5, DATE_SUB(NOW(), INTERVAL 20 DAY)),
  (1, 6, DATE_SUB(NOW(), INTERVAL 18 DAY)),
  (1, 7, DATE_SUB(NOW(), INTERVAL 10 DAY)),
  (1, 2, DATE_SUB(NOW(), INTERVAL 9 DAY)),
  (2, 1, DATE_SUB(NOW(), INTERVAL 9 DAY)),
  (9, 1, DATE_SUB(NOW(), INTERVAL 4 DAY));

INSERT INTO tb_notifikasi (id_user, judul, jenis, sudah_dibaca, waktu) VALUES
  (3, '3 Laporan Konten Baru', 'Laporan', 0, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
  (3, 'Siswa Tidak Aktif 14 Hari', 'Pengguna', 0, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
  (3, 'Verifikasi Wali Baru', 'Pengguna', 0, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
  (3, 'Kursus Menunggu Review', 'Kursus', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (3, 'Backup Selesai', 'Sistem', 1, DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO tb_pengaturan_notifikasi (id_user, kanal_email, kanal_push, kanal_wa, kanal_sms, frekuensi, jam_tenang_mulai, jam_tenang_akhir) VALUES
  (1, 1, 1, 0, 0, 'Instan', NULL, NULL),
  (2, 1, 1, 0, 0, 'Instan', NULL, NULL),
  (3, 1, 1, 0, 0, 'Instan', '22:00:00', '06:00:00'),
  (4, 1, 1, 0, 0, 'Instan', NULL, NULL),
  (5, 1, 1, 0, 0, 'Instan', NULL, NULL),
  (6, 1, 1, 0, 0, 'Instan', NULL, NULL),
  (7, 1, 1, 0, 0, 'Instan', NULL, NULL),
  (8, 1, 1, 0, 0, 'Instan', NULL, NULL),
  (9, 1, 1, 0, 0, 'Instan', NULL, NULL),
  (10, 1, 1, 0, 0, 'Instan', NULL, NULL),
  (11, 1, 1, 0, 0, 'Instan', NULL, NULL),
  (12, 1, 1, 0, 0, 'Instan', NULL, NULL),
  (13, 1, 1, 0, 0, 'Instan', NULL, NULL);

INSERT INTO tb_laporan (id_admin, nama, jenis, periode_mulai, periode_akhir, format, ukuran, status, dibuat_at) VALUES
  (3, 'Laporan Pengguna Bulanan', 'Pengguna', DATE_SUB(CURDATE(), INTERVAL 30 DAY), CURDATE(), 'PDF', '2,4 MB', 'Selesai', DATE_SUB(DATE_SUB(NOW(), INTERVAL 1 DAY), INTERVAL 1 HOUR)),
  (3, 'Performa Kursus Triwulan', 'Kursus', DATE_SUB(CURDATE(), INTERVAL 90 DAY), CURDATE(), 'XLSX', '3,8 MB', 'Selesai', DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (3, 'Aktivitas Belajar Bulanan', 'Aktivitas', DATE_SUB(CURDATE(), INTERVAL 30 DAY), CURDATE(), 'CSV', '1,9 MB', 'Selesai', DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (3, 'Laporan Konten Bermasalah', 'Konten', DATE_SUB(CURDATE(), INTERVAL 30 DAY), CURDATE(), 'PDF', '850 KB', 'Selesai', DATE_SUB(NOW(), INTERVAL 4 DAY)),
  (3, 'Log Sistem Mingguan', 'Sistem', DATE_SUB(CURDATE(), INTERVAL 7 DAY), CURDATE(), 'CSV', '1,2 MB', 'Diproses', DATE_SUB(NOW(), INTERVAL 5 DAY));

INSERT INTO tb_laporan_konten (id_pelapor, id_soal, alasan, status, waktu) VALUES
  (1, 32, 'Soal sulit terbaca karena satuan cm ikut pada pilihan jawaban.', 'Open', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
  (2, 8, 'Mohon cek ulang pembahasan metode FOIL.', 'Open', DATE_SUB(NOW(), INTERVAL 5 HOUR)),
  (11, 20, 'Typo pada tanda minus di pertanyaan.', 'Selesai', DATE_SUB(NOW(), INTERVAL 2 DAY));

SET FOREIGN_KEY_CHECKS = 1;
