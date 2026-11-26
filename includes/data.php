<?php
/*
 * data.php
 * Cuma menyimpan MENU navbar & sidebar (struktur tampilan, bukan data pengguna).
 * Semua data lain (kursus, soal, misi, XP, dst.) sekarang ada di database db_numa.
 */

// menu navbar user: kode => [file, label]
$MENU_USER = [
    'belajar'   => ['file' => 'path-learning.php',  'label' => 'Belajar'],
    'quiz'      => ['file' => 'quiz.php',           'label' => 'Quiz Kilat'],
    'lab'       => ['file' => 'lab-kesalahan.php',  'label' => 'Lab Kesalahan'],
    'flashcard' => ['file' => 'flashcard.php',      'label' => 'Flashcard'],
    'misi'      => ['file' => 'misi.php',           'label' => 'Misi'],
];

// menu sidebar admin, dikelompokin per bagian
$MENU_ADMIN = [
    'WORKSPACE' => [
        'ringkasan' => ['file' => 'admin-dashboard.php',        'label' => 'Ringkasan',         'ikon' => 'fa-solid fa-border-all'],
        'pengguna'  => ['file' => 'admin-pengguna.php',         'label' => 'Pengguna',          'ikon' => 'fa-solid fa-users'],
        'kursus'    => ['file' => 'admin-kursus.php',           'label' => 'Kursus & Materi',   'ikon' => 'fa-solid fa-book-open'],
        'aktivitas' => ['file' => 'admin-aktivitas-belajar.php', 'label' => 'Aktivitas Belajar', 'ikon' => 'fa-solid fa-chart-line'],
        'analitik'  => ['file' => 'admin-analitik.php',         'label' => 'Analitik',          'ikon' => 'fa-solid fa-chart-pie'],
    ],
    'OPERASIONAL' => [
        'notifikasi' => ['file' => 'admin-notifikasi.php', 'label' => 'Notifikasi', 'ikon' => 'fa-regular fa-bell'],
        'laporan'    => ['file' => 'admin-laporan.php',    'label' => 'Laporan',    'ikon' => 'fa-regular fa-file-lines'],
        'pengaturan' => ['file' => 'admin-pengaturan.php', 'label' => 'Pengaturan', 'ikon' => 'fa-solid fa-gear'],
    ],
];
