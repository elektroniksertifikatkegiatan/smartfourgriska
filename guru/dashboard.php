<?php
session_start();
require_once '../config/koneksi.php';

// Validasi akses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php"); 
    exit;
}

// Ambil pengaturan aplikasi
$stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1 LIMIT 1");
$app = $stmtApp->fetch();
$nama_aplikasi = !empty($app['nama_aplikasi']) ? htmlspecialchars($app['nama_aplikasi']) : 'Smart Fourgriska';

$logo_path = '../logo.png';
$logo_version = file_exists($logo_path) ? filemtime($logo_path) : '1';

// Ambil data guru
$stmtGuru = $conn->prepare("SELECT g.*, u.username FROM guru g JOIN users u ON g.user_id = u.id WHERE g.user_id = ?");
$stmtGuru->execute([$_SESSION['user_id']]);
$guru = $stmtGuru->fetch();

// Ambil semua daftar Tahun Pelajaran untuk isi Dropdown
$stmtAllThn = $conn->query("SELECT * FROM tahun_pelajaran ORDER BY nama_tahun DESC, semester DESC");
$semua_tahun = $stmtAllThn->fetchAll(PDO::FETCH_ASSOC);

// Waktu sapaan dinamis (Pagi/Siang/Sore/Malam)
date_default_timezone_set('Asia/Makassar');
$jam = date('H');
if ($jam < 11) $sapaan = 'Selamat Pagi';
elseif ($jam < 15) $sapaan = 'Selamat Siang';
elseif ($jam < 18) $sapaan = 'Selamat Sore';
else $sapaan = 'Selamat Malam';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Guru - <?= $nama_aplikasi; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { 
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; 
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            overflow-x: hidden; 
            min-height: 100vh;
        }
        
        #wrapper { display: flex; width: 100%; align-items: stretch; }
        
        /* ========================================= */
        /* PERBAIKAN SIDEBAR UNTUK LAYAR HANDPHONE   */
        /* ========================================= */
        #sidebar-wrapper { 
            min-width: 260px; 
            max-width: 260px; 
            background: #0A2647; 
            background: linear-gradient(180deg, #0A2647 0%, #144272 100%); 
            color: #fff; 
            min-height: 100vh; 
            transition: all 0.3s ease-in-out; 
            box-shadow: 4px 0 10px rgba(0,0,0,0.1); 
            z-index: 1000; 
            overflow-y: auto; 
            overflow-x: hidden;
        }
        #sidebar-wrapper::-webkit-scrollbar { width: 5px; }
        #sidebar-wrapper::-webkit-scrollbar-track { background: transparent; }
        #sidebar-wrapper::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 10px; }
        /* ========================================= */

        .sidebar-heading { padding: 1.5rem 1.25rem; font-size: 1.3rem; font-weight: 700; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; }
        .list-group-item { background-color: transparent; color: rgba(255, 255, 255, 0.7); border: none; padding: 15px 25px; font-size: 1.05rem; font-weight: 500; transition: all 0.2s ease; display: block; text-decoration: none; }
        .list-group-item i { width: 25px; font-size: 1.1rem; margin-right: 10px; }
        .list-group-item:hover, .list-group-item.active { color: #fff; background-color: rgba(255, 255, 255, 0.15); border-left: 4px solid #60a5fa; padding-left: 21px; }
        
        #page-content-wrapper { flex: 1; width: 100%; min-width: 0; transition: all 0.3s; }
        .topbar { background-color: rgba(255,255,255,0.95); backdrop-filter: blur(10px); box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; border-bottom: 1px solid rgba(0,0,0,0.05); }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        
        .welcome-banner {
            background: linear-gradient(120deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 20px;
            border-left: 6px solid #144272;
            box-shadow: 0 8px 20px rgba(0,0,0,0.04);
            position: relative;
            overflow: hidden;
        }
        .welcome-banner::after {
            content: "\f51c"; 
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            right: -20px;
            bottom: -30px;
            font-size: 12rem;
            color: rgba(20, 66, 114, 0.03);
            transform: rotate(-15deg);
        }

        .card-menu {
            background: #ffffff;
            border: none;
            border-radius: 18px;
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            box-shadow: 0 4px 15px rgba(0,0,0,0.04);
            position: relative;
            overflow: hidden;
            z-index: 1;
        }
        .card-menu:hover {
            transform: translateY(-7px);
            box-shadow: 0 12px 25px rgba(0,0,0,0.1);
        }
        .card-menu::before {
            content: ""; position: absolute; top: 0; left: 0; width: 100%; height: 4px; z-index: 2;
        }
        .border-top-1::before { background: #3b82f6; }
        .border-top-2::before { background: #10b981; }
        .border-top-3::before { background: #8b5cf6; }
        .border-top-4::before { background: #f59e0b; }
        .border-top-5::before { background: #64748b; }

        .icon-circle {
            width: 70px; height: 70px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 15px auto;
            font-size: 1.8rem;
            transition: all 0.3s ease;
        }
        .card-menu:hover .icon-circle { transform: scale(1.1); }
        
        .bg-soft-primary { background: #eff6ff; color: #3b82f6; }
        .bg-soft-success { background: #ecfdf5; color: #10b981; }
        .bg-soft-purple { background: #f5f3ff; color: #8b5cf6; }
        .bg-soft-warning { background: #fffbeb; color: #f59e0b; }
        .bg-soft-secondary { background: #f8fafc; color: #64748b; }

        .card-title-modern { font-weight: 700; color: #1e293b; font-size: 1.1rem; margin-bottom: 8px;}
        .card-text-modern { color: #64748b; font-size: 0.85rem; line-height: 1.4; }
        .step-badge {
            position: absolute; top: 15px; right: 15px;
            background: #f1f5f9; color: #94a3b8;
            font-weight: 800; font-size: 0.75rem;
            padding: 4px 10px; border-radius: 20px;
        }

        .footer-link { color: #144272; text-decoration: none; font-weight: 700; transition: color 0.2s ease-in-out; }
        .footer-link:hover { color: #3b82f6; text-decoration: underline; }

        @media (max-width: 768px) { 
            #sidebar-wrapper { 
                margin-left: -260px; 
                position: fixed; 
                top: 0; left: 0; bottom: 0; 
                height: 100vh; 
                z-index: 9999; 
            } 
            #wrapper.toggled #sidebar-wrapper { margin-left: 0; } 
        }
    </style>
</head>
<body>
    <div id="wrapper">
        <div id="sidebar-wrapper">
            <div class="sidebar-heading">
                <img src="../logo.png?v=<?= $logo_version ?>" alt="Logo" width="35" height="35" class="me-2 rounded bg-white p-1" onerror="this.outerHTML='<i class=\'fas fa-school\'></i>'">
                <span style="font-size: 1.1rem; white-space: normal; word-break: break-word; line-height: 1.2; flex: 1;"><?= $nama_aplikasi; ?></span>
            </div>
            <div class="list-group list-group-flush mt-3">
                <small class="text-uppercase px-4 pb-2 text-white-50" style="font-size: 0.75rem;">Menu Utama</small>
                <a href="dashboard.php" class="list-group-item active"><i class="fas fa-home"></i> Dashboard</a>
                <a href="absensi_siswa.php" class="list-group-item"><i class="fas fa-user-check"></i> Input Absensi</a>
                <a href="rekap_absensi_siswa.php" class="list-group-item"><i class="fas fa-calendar-alt"></i> Rekap Absensi</a>
                <a href="penilaian_siswa.php" class="list-group-item"><i class="fas fa-star"></i> Penilaian Siswa</a>
                
                <small class="text-uppercase px-4 pb-2 pt-4 text-white-50" style="font-size: 0.75rem;">Aktivitas Mandiri</small>
                <a href="absensi.php" class="list-group-item"><i class="fas fa-camera"></i> Absen Kehadiran</a>
                <a href="jurnal.php" class="list-group-item"><i class="fas fa-book-open"></i> Jurnal Mengajar</a>
                <a href="profil.php" class="list-group-item"><i class="fas fa-user-edit"></i> Edit Profil</a>

                <div class="mt-4 px-4 pb-4">
                    <a href="../logout.php" class="btn btn-danger w-100" style="border-radius: 8px;"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
                </div>
            </div>
        </div>

        <div id="page-content-wrapper">
            <nav class="topbar d-flex justify-content-between align-items-center sticky-top">
                <div class="d-flex align-items-center">
                    <button class="btn-toggle me-3" id="menu-toggle"><i class="fas fa-bars"></i></button>
                    <span class="fw-bold text-dark d-none d-sm-inline"><i class="fas fa-th-large text-primary me-2"></i> Ruang Kerja Guru</span>
                </div>
                
                <div class="d-flex align-items-center">
                    <div class="d-none d-md-block text-muted fw-semibold me-3">
                        <i class="far fa-clock me-1"></i> <?= date('d M Y') ?>
                    </div>
                    <form method="POST" action="" class="mb-0 m-0">
                        <input type="hidden" name="ganti_tahun_pelajaran" value="1">
                        <div class="input-group shadow-sm rounded-pill overflow-hidden border border-primary">
                            <span class="input-group-text bg-primary text-white border-0 py-1"><i class="fas fa-calendar-check"></i></span>
                            <select name="id_tahun_pelajaran" class="form-select border-0 fw-bold text-primary py-1" style="cursor: pointer; box-shadow: none; min-width: 140px;" onchange="this.form.submit()">
                                <?php foreach($semua_tahun as $thn): ?>
                                    <option value="<?= $thn['id'] ?>" <?= (isset($_SESSION['thn_id']) && $_SESSION['thn_id'] == $thn['id']) ? 'selected' : '' ?>>
                                        T.A <?= htmlspecialchars($thn['nama_tahun']) ?> - <?= htmlspecialchars($thn['semester']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                </div>
            </nav>

            <div class="container-fluid px-4 py-4">
                
                <div class="welcome-banner p-4 p-md-5 mb-5">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <span class="badge bg-primary rounded-pill px-3 py-2 mb-3 fs-6 shadow-sm">
                                <i class="fas fa-calendar-alt me-2"></i>Aktif: T.A <?= htmlspecialchars($_SESSION['thn_nama'] ?? ''); ?> (Semester <?= htmlspecialchars($_SESSION['thn_semester'] ?? ''); ?>)
                            </span>
                            <h2 class="fw-bold text-dark mb-2"><?= $sapaan; ?>, <span class="text-primary"><?= htmlspecialchars($guru['nama_lengkap']); ?></span>! 👋</h2>
                            <p class="text-muted fs-6 mb-3">Selamat datang di Panel Guru SMK PGRI 4 Denpasar. Sistem mengingatkan Anda untuk selalu menjaga alur kedisiplinan administrasi kelas.</p>
                            <div class="d-inline-flex align-items-center bg-white border rounded-pill px-3 py-2 shadow-sm">
                                <i class="fas fa-info-circle text-warning me-2"></i>
                                <small class="text-dark fw-semibold">SOP: Pastikan Anda melakukan Absen Siswa sebelum mengisi Jurnal Mengajar.</small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-xl-3 col-lg-4 col-sm-6">
                        <a href="absensi.php" class="text-decoration-none">
                            <div class="card card-menu border-top-1 h-100 p-3">
                                <span class="step-badge">Tahap 1</span>
                                <div class="card-body text-center">
                                    <div class="icon-circle bg-soft-primary">
                                        <i class="fas fa-fingerprint"></i>
                                    </div>
                                    <h5 class="card-title-modern">Absensi Mandiri</h5>
                                    <p class="card-text-modern">Rekam kehadiran Anda sebagai guru di sekolah hari ini.</p>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-3 col-lg-4 col-sm-6">
                        <a href="absensi_siswa.php" class="text-decoration-none">
                            <div class="card card-menu border-top-2 h-100 p-3">
                                <span class="step-badge">Tahap 2</span>
                                <div class="card-body text-center">
                                    <div class="icon-circle bg-soft-success">
                                        <i class="fas fa-user-check"></i>
                                    </div>
                                    <h5 class="card-title-modern">Absensi Siswa</h5>
                                    <p class="card-text-modern">Mendata kehadiran siswa di kelas yang Anda ampu hari ini.</p>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-3 col-lg-4 col-sm-6">
                        <a href="jurnal.php" class="text-decoration-none">
                            <div class="card card-menu border-top-3 h-100 p-3">
                                <span class="step-badge">Tahap 3</span>
                                <div class="card-body text-center">
                                    <div class="icon-circle bg-soft-purple">
                                        <i class="fas fa-book-open"></i>
                                    </div>
                                    <h5 class="card-title-modern">Jurnal Mengajar</h5>
                                    <p class="card-text-modern">Catat materi dan dokumentasi Kegiatan Belajar Mengajar (KBM).</p>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-3 col-lg-4 col-sm-6">
                        <a href="penilaian_siswa.php" class="text-decoration-none">
                            <div class="card card-menu border-top-4 h-100 p-3">
                                <span class="step-badge">Tahap 4</span>
                                <div class="card-body text-center">
                                    <div class="icon-circle bg-soft-warning">
                                        <i class="fas fa-star"></i>
                                    </div>
                                    <h5 class="card-title-modern">Penilaian Siswa</h5>
                                    <p class="card-text-modern">Berikan evaluasi dan rekam nilai akademik siswa.</p>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-xl-3 col-lg-4 col-sm-6">
                        <a href="profil.php" class="text-decoration-none">
                            <div class="card card-menu border-top-5 h-100 p-3">
                                <span class="step-badge"><i class="fas fa-cog"></i></span>
                                <div class="card-body text-center">
                                    <div class="icon-circle bg-soft-secondary">
                                        <i class="fas fa-user-edit"></i>
                                    </div>
                                    <h5 class="card-title-modern">Pengaturan Profil</h5>
                                    <p class="card-text-modern">Kelola kata sandi dan perbarui informasi pribadi Anda.</p>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="text-center mt-5">
                    <p class="text-muted small fw-semibold">
                        Sistem Informasi Akademik &copy; <?= date('Y'); ?> SMK PGRI 4 Denpasar.<br>
                        "Disiplin, Berbudaya, Berprestasi"<br>
                        <span class="text-secondary fw-normal">Powered by </span>
                        <a href="https://shantinareswari.id" target="_blank" class="footer-link">shantinareswari.id</a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) {
            e.preventDefault();
            document.getElementById("wrapper").classList.toggle("toggled");
        });
    </script>
</body>
</html>