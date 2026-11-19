<?php
require_once __DIR__ . '/../includes/config.php';
wajibAdmin('../');
$aktif = 'ringkasan';

// angka ringkasan dihitung langsung dari database
$totalUser = (int)qVal('SELECT COUNT(*) FROM tb_users', [], 0);
$userAktif = (int)qVal("SELECT COUNT(*) FROM tb_users WHERE status = 'Aktif'", [], 0);
$userBaru = (int)qVal('SELECT COUNT(*) FROM tb_users WHERE dibuat_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)', [], 0);
$kursusAktif = (int)qVal("SELECT COUNT(*) FROM tb_kursus WHERE status = 'Publish'", [], 0);
$kursusDraft = (int)qVal("SELECT COUNT(*) FROM tb_kursus WHERE status = 'Draft'", [], 0);
$totalSesi = (int)qVal('SELECT COUNT(*) FROM tb_sesi_kuis', [], 0);
$jmlSiswa = max(1, (int)qVal("SELECT COUNT(*) FROM tb_users WHERE role = 'Siswa'", [], 0));
$perluTinjau = (int)qVal("SELECT COUNT(*) FROM tb_laporan_konten WHERE status = 'Open'", [], 0);
$jamSapa = (int)date('G');
$sapaan = $jamSapa < 11 ? 'Selamat pagi' : ($jamSapa < 15 ? 'Selamat siang' : ($jamSapa < 18 ? 'Selamat sore' : 'Selamat malam'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Numa Admin Pusat — Dashboard</title>
  <link rel="stylesheet" href="../css/style-admin.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

  <!-- Sidebar Navigasi Admin -->
  <?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <!-- Main Content Wrapper -->
  <main class="admin-wrapper">

    <!-- Top Header -->
    <?php include __DIR__ . '/../includes/admin_topbar.php'; ?>

    <!-- Main Grid Content -->
    <div class="dashboard-body">

      <!-- Banner Selamat Datang -->
      <section class="welcome-banner">
        <div class="welcome-text">
          <h2><?= e($sapaan) ?>, <?= e(namaDepan(user()['nama'])) ?> 👋</h2>
          <p>Ada <?= $perluTinjau ?> laporan konten yang perlu ditinjau dan <?= $userBaru ?> pengguna baru dalam 30 hari terakhir.</p>
        </div>
        <div class="welcome-actions">
          <button class="btn btn-outline-white"><i class="fa-solid fa-download"></i> Unduh laporan</button>
          <button class="btn btn-white"><i class="fa-solid fa-plus"></i> Tambah kursus</button>
        </div>
      </section>

      <!-- Grid 4 Stats Overview -->
      <section class="stats-grid">
        <div class="stat-card">
          <div class="stat-header">
            <div class="stat-icon purple"><i class="fa-solid fa-users"></i></div>
            <span class="badge-growth purple">+<?= $userBaru ?> baru</span>
          </div>
          <div class="stat-number"><?= $totalUser ?></div>
          <div class="stat-desc"><strong>Total pengguna</strong></div>
          <div class="stat-sub"><?= $userBaru ?> pengguna baru (30 hari)</div>
        </div>

        <div class="stat-card">
          <div class="stat-header">
            <div class="stat-icon green"><i class="fa-solid fa-user-check"></i></div>
            <span class="badge-growth green">Aktif</span>
          </div>
          <div class="stat-number"><?= $userAktif ?></div>
          <div class="stat-desc"><strong>Pengguna aktif</strong></div>
          <div class="stat-sub"><?= $totalUser ? (int)round($userAktif / $totalUser * 100) : 0 ?>% dari total pengguna</div>
        </div>

        <div class="stat-card">
          <div class="stat-header">
            <div class="stat-icon blue"><i class="fa-solid fa-book-open"></i></div>
            <span class="badge-growth blue">Publish</span>
          </div>
          <div class="stat-number"><?= $kursusAktif ?></div>
          <div class="stat-desc"><strong>Kursus aktif</strong></div>
          <div class="stat-sub"><?= $kursusDraft ?> kursus masih Draft</div>
        </div>

        <div class="stat-card">
          <div class="stat-header">
            <div class="stat-icon orange"><i class="fa-solid fa-bolt"></i></div>
            <span class="badge-growth orange">Kuis</span>
          </div>
          <div class="stat-number"><?= $totalSesi ?></div>
          <div class="stat-desc"><strong>Sesi belajar</strong></div>
          <div class="stat-sub">Rata-rata <?= round($totalSesi / $jmlSiswa, 1) ?> sesi/siswa</div>
        </div>
      </section>

      <!-- Middle Row Grid (Chart & Popular Courses) -->
      <div class="grid-2-col">
        <!-- Perkembangan Aktivitas Chart -->
        <div class="card">
          <div class="card-header">
            <div>
              <h3>Perkembangan aktivitas</h3>
              <p class="subtitle">Jumlah sesi belajar aktif selama 7 hari terakhir</p>
            </div>
            <select class="dropdown-select">
              <option>7 hari terakhir</option>
            </select>
          </div>

          <div class="chart-summary">
            <span class="big-number">40.126</span>
            <span class="sub-label">total sesi</span>
            <span class="badge-growth green-light"><i class="fa-solid fa-arrow-up"></i> 15,7% dibanding pekan lalu</span>
          </div>

          <!-- Bar Chart Minimalis -->
          <div class="bar-chart-container">
            <div class="bar-item">
              <span class="bar-val">4,1k</span>
              <div class="bar" style="height: 55%;"></div>
              <span class="bar-day">Sen</span>
            </div>
            <div class="bar-item">
              <span class="bar-val">5,4k</span>
              <div class="bar" style="height: 70%;"></div>
              <span class="bar-day">Sel</span>
            </div>
            <div class="bar-item">
              <span class="bar-val">4,8k</span>
              <div class="bar" style="height: 62%;"></div>
              <span class="bar-day">Rab</span>
            </div>
            <div class="bar-item">
              <span class="bar-val">6,2k</span>
              <div class="bar" style="height: 80%;"></div>
              <span class="bar-day">Kam</span>
            </div>
            <div class="bar-item">
              <span class="bar-val">5,8k</span>
              <div class="bar" style="height: 75%;"></div>
              <span class="bar-day">Jum</span>
            </div>
            <div class="bar-item highlight">
              <span class="bar-val">7,1k</span>
              <div class="bar" style="height: 95%;"></div>
              <span class="bar-day">Sab</span>
            </div>
            <div class="bar-item">
              <span class="bar-val">6,7k</span>
              <div class="bar" style="height: 85%;"></div>
              <span class="bar-day">Min</span>
            </div>
          </div>
        </div>

        <!-- Kursus Populer -->
        <div class="card">
          <div class="card-header">
            <div>
              <h3>Kursus populer</h3>
              <p class="subtitle">Berdasarkan aktivitas 30 hari</p>
            </div>
            <a href="#" class="btn-link">Lihat semua</a>
          </div>

          <div class="course-list">
            <div class="course-item">
              <div class="course-icon bg-purple"><i class="fa-solid fa-xmark"></i></div>
              <div class="course-info">
                <div class="course-top">
                  <h4>Aljabar Linear Dasar</h4>
                  <span class="course-percent">86%</span>
                </div>
                <span class="course-meta">Kelas 7–8 • 12.840 siswa</span>
                <div class="progress-bar-sm"><div class="fill purple" style="width: 86%;"></div></div>
              </div>
            </div>

            <div class="course-item">
              <div class="course-icon bg-green"><i class="fa-solid fa-leaf"></i></div>
              <div class="course-info">
                <div class="course-top">
                  <h4>Operasi Bilangan</h4>
                  <span class="course-percent">79%</span>
                </div>
                <span class="course-meta">Kelas 4–6 • 10.462 siswa</span>
                <div class="progress-bar-sm"><div class="fill green" style="width: 79%;"></div></div>
              </div>
            </div>

            <div class="course-item">
              <div class="course-icon bg-orange"><i class="fa-solid fa-shapes"></i></div>
              <div class="course-info">
                <div class="course-top">
                  <h4>Geometri & Pythagoras</h4>
                  <span class="course-percent">68%</span>
                </div>
                <span class="course-meta">Kelas 8–9 • 8.920 siswa</span>
                <div class="progress-bar-sm"><div class="fill orange" style="width: 68%;"></div></div>
              </div>
            </div>

            <div class="course-item">
              <div class="course-icon bg-blue"><i class="fa-solid fa-chart-column"></i></div>
              <div class="course-info">
                <div class="course-top">
                  <h4>Statistika Dasar</h4>
                  <span class="course-percent">61%</span>
                </div>
                <span class="course-meta">Kelas 9 • 7.315 siswa</span>
                <div class="progress-bar-sm"><div class="fill blue" style="width: 61%;"></div></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Lower Row Grid (Aktivitas Terbaru & Kualitas Pembelajaran) -->
      <div class="grid-2-col">
        <!-- Aktivitas Terbaru -->
        <div class="card">
          <div class="card-header">
            <h3>Aktivitas terbaru</h3>
            <a href="#" class="btn-link">Buka log aktivitas</a>
          </div>

          <div class="activity-list">
            <div class="activity-item">
              <div class="user-avatar-tag bg-green-light">NA</div>
              <div class="activity-content">
                <strong>Nadia Azzahra</strong> menyelesaikan kursus
                <a href="#">Aljabar Linear Dasar</a>
              </div>
              <span class="time-tag green">4 menit lalu</span>
            </div>

            <div class="activity-item">
              <div class="user-avatar-tag bg-orange-light">RP</div>
              <div class="activity-content">
                <strong>Raka Pratama</strong> meraih lencana
                <a href="#">Pakar Operasi Bilangan</a>
              </div>
              <span class="time-tag orange">12 menit lalu</span>
            </div>

            <div class="activity-item">
              <div class="user-avatar-tag bg-purple-light">DS</div>
              <div class="activity-content">
                <strong>Dimas Saputra</strong> memulai sesi
                <a href="#">Quiz Kilat — Geometri</a>
              </div>
              <span class="time-tag purple">18 menit lalu</span>
            </div>

            <div class="activity-item">
              <div class="user-avatar-tag bg-red-light">AS</div>
              <div class="activity-content">
                <strong>Aulia Syifa</strong> mengirim laporan
                <a href="#">Soal tidak terbaca</a>
              </div>
              <span class="time-tag red">27 menit lalu</span>
            </div>

            <div class="activity-item">
              <div class="user-avatar-tag bg-blue-light">KM</div>
              <div class="activity-content">
                <strong>Keisha Maharani</strong> mencapai streak
                <a href="#">14 hari berturut-turut</a>
              </div>
              <span class="time-tag blue">39 menit lalu</span>
            </div>
          </div>
        </div>

        <!-- Kualitas Pembelajaran -->
        <div class="card">
          <div class="card-header">
            <div>
              <h3>Kualitas pembelajaran</h3>
              <p class="subtitle">Ringkasan performa konten bulan ini</p>
            </div>
          </div>

          <div class="score-banner">
            <div class="circle-score">86</div>
            <div class="score-text">
              <strong>Skor kualitas konten</strong>
              <p>Naik 4 poin dari bulan lalu. 18 materi perlu ditinjau.</p>
            </div>
          </div>

          <div class="metrics-list">
            <div class="metric-item">
              <div class="metric-label">
                <span>Tingkat penyelesaian</span>
                <strong>78%</strong>
              </div>
              <div class="progress-bar-sm"><div class="fill purple" style="width: 78%;"></div></div>
            </div>

            <div class="metric-item">
              <div class="metric-label">
                <span>Akurasi jawaban</span>
                <strong>84%</strong>
              </div>
              <div class="progress-bar-sm"><div class="fill green" style="width: 84%;"></div></div>
            </div>

            <div class="metric-item">
              <div class="metric-label">
                <span>Kepuasan pengguna</span>
                <strong>91%</strong>
              </div>
              <div class="progress-bar-sm"><div class="fill orange" style="width: 91%;"></div></div>
            </div>
          </div>

          <div class="alert-box orange-alert">
            <i class="fa-regular fa-lightbulb"></i>
            <span>Geometri kelas 8 memiliki rasio pengulangan tertinggi.</span>
          </div>
        </div>
      </div>

      <!-- Table Section: Pengguna yang memerlukan perhatian -->
      <section class="card table-card">
        <div class="card-header">
          <div>
            <h3>Pengguna yang memerlukan perhatian</h3>
            <p class="subtitle">Prioritas tindak lanjut berdasarkan pola aktivitas dan laporan</p>
          </div>
          <div class="header-actions">
            <button class="btn btn-outline"><i class="fa-solid fa-filter"></i> Semua prioritas</button>
            <button class="btn btn-primary">Kelola pengguna</button>
          </div>
        </div>

        <div class="table-responsive">
          <table class="admin-table">
            <thead>
              <tr>
                <th>PENGGUNA</th>
                <th>PERHATIAN</th>
                <th>TERAKHIR AKTIF</th>
                <th>INDIKATOR</th>
                <th class="text-right">TINDAKAN</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>
                  <div class="user-profile-cell">
                    <div class="avatar-circle red-bg">AF</div>
                    <div>
                      <div class="user-name">Adit Firmansyah</div>
                      <div class="user-email">adit.f@pelajar.id</div>
                    </div>
                  </div>
                </td>
                <td><span class="badge-status red">Tidak aktif 14 hari</span></td>
                <td>18 Sep 2026</td>
                <td>
                  <strong>12%</strong>
                  <div class="sub-text">Progres kursus</div>
                </td>
                <td class="text-right">
                  <a href="#" class="btn-table">Tinjau detail <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                </td>
              </tr>

              <tr>
                <td>
                  <div class="user-profile-cell">
                    <div class="avatar-circle orange-bg">SN</div>
                    <div>
                      <div class="user-name">Salsa Nabila</div>
                      <div class="user-email">salsa.n@sekolah.id</div>
                    </div>
                  </div>
                </td>
                <td><span class="badge-status orange">Akurasi rendah</span></td>
                <td>Hari ini, 08:42</td>
                <td>
                  <strong>43%</strong>
                  <div class="sub-text">Akurasi 7 hari</div>
                </td>
                <td class="text-right">
                  <a href="#" class="btn-table">Tinjau detail <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                </td>
              </tr>

              <tr>
                <td>
                  <div class="user-profile-cell">
                    <div class="avatar-circle purple-bg">FR</div>
                    <div>
                      <div class="user-name">Fajar Ramadhan</div>
                      <div class="user-email">fajar.r@gmail.com</div>
                    </div>
                  </div>
                </td>
                <td><span class="badge-status red">3 laporan konten</span></td>
                <td>Kemarin, 21:08</td>
                <td>
                  <strong>3</strong>
                  <div class="sub-text">Laporan terbuka</div>
                </td>
                <td class="text-right">
                  <a href="#" class="btn-table">Tinjau detail <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                </td>
              </tr>

              <tr>
                <td>
                  <div class="user-profile-cell">
                    <div class="avatar-circle blue-bg">ZM</div>
                    <div>
                      <div class="user-name">Zahra Mulyani</div>
                      <div class="user-email">zahra.m@belajar.id</div>
                    </div>
                  </div>
                </td>
                <td><span class="badge-status blue">Streak terputus</span></td>
                <td>30 Sep 2026</td>
                <td>
                  <strong>21 hari</strong>
                  <div class="sub-text">Streak terbaik</div>
                </td>
                <td class="text-right">
                  <a href="#" class="btn-table">Tinjau detail <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                </td>
              </tr>

              <tr>
                <td>
                  <div class="user-profile-cell">
                    <div class="avatar-circle green-bg">RH</div>
                    <div>
                      <div class="user-name">Rizky Hidayat</div>
                      <div class="user-email">rizky.h@sekolah.id</div>
                    </div>
                  </div>
                </td>
                <td><span class="badge-status purple">Verifikasi wali</span></td>
                <td>Hari ini, 07:15</td>
                <td>
                  <strong>Baru</strong>
                  <div class="sub-text">Akun siswa</div>
                </td>
                <td class="text-right">
                  <a href="#" class="btn-table">Tinjau detail <i class="fa-solid fa-arrow-up-right-from-square"></i></a>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="table-footer">
          <span class="table-info">Menampilkan 5 dari 12 pengguna prioritas</span>
          <div class="pagination">
            <button class="btn-page"><i class="fa-solid fa-chevron-left"></i></button>
            <button class="btn-page active">1</button>
            <button class="btn-page">2</button>
            <button class="btn-page"><i class="fa-solid fa-chevron-right"></i></button>
          </div>
        </div>
      </section>

    </div>
  </main>

</body>
</html>