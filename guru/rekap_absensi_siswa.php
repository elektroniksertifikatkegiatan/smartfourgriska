<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php"); exit;
}

// Cek Sesi Tahun Pelajaran
$thn_id = $_SESSION['thn_id'] ?? 0;
$thn_nama = $_SESSION['thn_nama'] ?? '';
$thn_semester = $_SESSION['thn_semester'] ?? '';

$pesan_error_db = '';
$data_siswa = [];
$data_tanggal = [];
$matrix_absen = [];
$matrix_waktu = []; 
$nama_kelas_terpilih = '';
$rentang_hari = 0;

try {
    $stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1 LIMIT 1");
    $app = $stmtApp->fetch();
    $nama_aplikasi = !empty($app['nama_aplikasi']) ? htmlspecialchars($app['nama_aplikasi']) : 'Smart Fourgriska';

    $logo_path = '../logo.png';
    $logo_version = file_exists($logo_path) ? filemtime($logo_path) : '1';

    $stmtGuru = $conn->prepare("SELECT g.id, g.kelas_diajar, g.nama_lengkap, u.username FROM guru g JOIN users u ON g.user_id = u.id WHERE g.user_id = ?");
    $stmtGuru->execute([$_SESSION['user_id']]);
    $guru = $stmtGuru->fetch();
    $guru_id = $guru['id'] ?? 0;
    $kelas_diajar_teks = $guru['kelas_diajar'] ?? '';

    // Data untuk dropdown Topbar
    $stmtAllThn = $conn->query("SELECT * FROM tahun_pelajaran ORDER BY nama_tahun DESC, semester DESC");
    $semua_tahun = $stmtAllThn->fetchAll(PDO::FETCH_ASSOC);

    $kelas_stmt = $conn->query("SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas ASC");
    $semua_kelas = $kelas_stmt->fetchAll(PDO::FETCH_ASSOC);

    $data_kelas = [];
    $kelas_array = array_map('trim', explode(',', strtolower($kelas_diajar_teks)));

    foreach ($semua_kelas as $k) {
        $nama_k = strtolower(trim($k['nama_kelas']));
        if (in_array($nama_k, $kelas_array)) {
            $data_kelas[] = $k;
        } else if (!empty(trim($kelas_diajar_teks)) && stripos($kelas_diajar_teks, trim($k['nama_kelas'])) !== false) {
            $data_kelas[] = $k;
        }
    }

    $kelas_terpilih = $_GET['kelas_id'] ?? 0;
    
    if ($kelas_terpilih > 0) {
        foreach ($data_kelas as $dk) {
            if ($dk['id'] == $kelas_terpilih) {
                $nama_kelas_terpilih = $dk['nama_kelas'];
                break;
            }
        }
    } else if (count($data_kelas) > 0) {
        $kelas_terpilih = $data_kelas[0]['id'];
        $nama_kelas_terpilih = $data_kelas[0]['nama_kelas'];
    }

    $tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-01');
    $tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-t');
    $rentang_hari = (strtotime($tgl_akhir) - strtotime($tgl_awal)) / 86400;

    $mode = $_GET['mode'] ?? 'mapel';
    if (!in_array($mode, ['mapel', 'wali'])) {
        $mode = 'mapel';
    }

    if ($kelas_terpilih > 0 && $thn_id > 0) {
        // Ambil data siswa SESUAI TAHUN PELAJARAN
        $stmtS = $conn->prepare("SELECT id, nama_siswa, nomor_absen, jenis_kelamin FROM siswa WHERE kelas_id = :kelas_id AND tahun_pelajaran_id = :thn_id ORDER BY nomor_absen ASC, nama_siswa ASC");
        $stmtS->execute([':kelas_id' => $kelas_terpilih, ':thn_id' => $thn_id]);
        $data_siswa = $stmtS->fetchAll(PDO::FETCH_ASSOC);

        if ($mode === 'mapel') {
            $stmtT = $conn->prepare("SELECT DISTINCT ab.tanggal FROM absensi_siswa ab 
                                     JOIN siswa s ON ab.siswa_id = s.id 
                                     WHERE s.kelas_id = :kelas_id AND ab.guru_id = :guru_id 
                                     AND ab.tanggal BETWEEN :tgl_awal AND :tgl_akhir 
                                     AND ab.tahun_pelajaran_id = :thn_id ORDER BY ab.tanggal ASC");
            $stmtT->execute([':kelas_id' => $kelas_terpilih, ':guru_id' => $guru_id, ':tgl_awal' => $tgl_awal, ':tgl_akhir' => $tgl_akhir, ':thn_id' => $thn_id]);
            $data_tanggal = $stmtT->fetchAll(PDO::FETCH_COLUMN);

            $stmtA = $conn->prepare("SELECT ab.siswa_id, ab.tanggal, ab.status, ab.keterangan_waktu 
                                     FROM absensi_siswa ab JOIN siswa s ON ab.siswa_id = s.id 
                                     WHERE s.kelas_id = :kelas_id AND ab.guru_id = :guru_id 
                                     AND ab.tanggal BETWEEN :tgl_awal AND :tgl_akhir 
                                     AND ab.tahun_pelajaran_id = :thn_id");
            $stmtA->execute([':kelas_id' => $kelas_terpilih, ':guru_id' => $guru_id, ':tgl_awal' => $tgl_awal, ':tgl_akhir' => $tgl_akhir, ':thn_id' => $thn_id]);
            
            while ($row = $stmtA->fetch(PDO::FETCH_ASSOC)) {
                $matrix_absen[$row['siswa_id']][$row['tanggal']] = $row['status'];
                $matrix_waktu[$row['siswa_id']][$row['tanggal']] = $row['keterangan_waktu'];
            }
        } else {
            $stmtT = $conn->prepare("SELECT DISTINCT ab.tanggal FROM absensi_siswa ab 
                                     JOIN siswa s ON ab.siswa_id = s.id 
                                     WHERE s.kelas_id = :kelas_id 
                                     AND ab.tanggal BETWEEN :tgl_awal AND :tgl_akhir 
                                     AND ab.tahun_pelajaran_id = :thn_id ORDER BY ab.tanggal ASC");
            $stmtT->execute([':kelas_id' => $kelas_terpilih, ':tgl_awal' => $tgl_awal, ':tgl_akhir' => $tgl_akhir, ':thn_id' => $thn_id]);
            $data_tanggal = $stmtT->fetchAll(PDO::FETCH_COLUMN);

            $stmtA = $conn->prepare("SELECT ab.siswa_id, ab.tanggal, ab.status, ab.keterangan_waktu 
                                     FROM absensi_siswa ab JOIN siswa s ON ab.siswa_id = s.id 
                                     WHERE s.kelas_id = :kelas_id 
                                     AND ab.tanggal BETWEEN :tgl_awal AND :tgl_akhir 
                                     AND ab.tahun_pelajaran_id = :thn_id");
            $stmtA->execute([':kelas_id' => $kelas_terpilih, ':tgl_awal' => $tgl_awal, ':tgl_akhir' => $tgl_akhir, ':thn_id' => $thn_id]);
            
            while ($row = $stmtA->fetch(PDO::FETCH_ASSOC)) {
                $matrix_absen[$row['siswa_id']][$row['tanggal']][] = [
                    'status' => $row['status'],
                    'waktu' => $row['keterangan_waktu']
                ];
            }
        }
    }
} catch (Throwable $e) {
    $pesan_error_db = "Kesalahan Sistem: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Absensi Siswa - <?= $nama_aplikasi; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Roboto, Arial, sans-serif; background-color: #f4f7f6; overflow-x: hidden; }
        #wrapper { display: flex; width: 100%; align-items: stretch; }
        #sidebar-wrapper { min-width: 260px; max-width: 260px; background: linear-gradient(180deg, #0A2647 0%, #144272 100%); color: #fff; min-height: 100vh; transition: all 0.3s; box-shadow: 4px 0 10px rgba(0,0,0,0.1); z-index: 1000; }
        .sidebar-heading { padding: 1.5rem 1.25rem; font-size: 1.3rem; font-weight: 700; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; }
        .list-group-item { background-color: transparent; color: rgba(255, 255, 255, 0.7); border: none; padding: 15px 25px; font-size: 1.05rem; font-weight: 500; transition: all 0.2s ease; display: block; text-decoration: none; }
        .list-group-item i { width: 25px; font-size: 1.1rem; margin-right: 10px; }
        .list-group-item:hover, .list-group-item.active { color: #fff; background-color: rgba(255, 255, 255, 0.15); border-left: 4px solid #60a5fa; padding-left: 21px; }
        
        #page-content-wrapper { flex: 1; width: 100%; min-width: 0; transition: all 0.3s; }
        .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; border-radius: 8px; }
        .table th, .table td { white-space: nowrap !important; }
        
        .topbar { background-color: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        .card-custom { border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.03); border-radius: 12px; }
        
        .table-rekap th, .table-rekap td { vertical-align: middle; }
        .col-date { width: 45px; text-align: center; font-size: 0.85rem; padding: 5px !important; }
        
        .status-h { color: #198754; font-weight: bold; }
        .status-s { color: #ffc107; font-weight: bold; }
        .status-i { color: #0dcaf0; font-weight: bold; }
        .status-a { color: #dc3545; font-weight: bold; }
        .status-p { color: #fd7e14; font-weight: bold; } 
        .status-d { color: #6f42c1; font-weight: bold; } 
        
        .badge-lambat { font-size: 0.6rem; padding: 2px 4px; display: block; margin-top: 2px; }
        .total-box { font-weight: 800; text-align: center; width: 35px; background-color: #f8f9fa; padding: 8px 5px !important;}
        
        .table-summary-print { display: none !important; }
        .summary-title-print { display: none !important; }

        @media (max-width: 768px) { #sidebar-wrapper { margin-left: -260px; position: absolute; height: 100%; } #wrapper.toggled #sidebar-wrapper { margin-left: 0; } }
        
        @media print {
            #sidebar-wrapper, .topbar, .filter-section, .btn-print, .btn-excel, .mode-switcher, .info-note { display: none !important; }
            #page-content-wrapper { width: 100%; margin: 0; padding: 0; min-width: auto; }
            .card-custom { box-shadow: none; border: none; }
            body { background-color: #fff; overflow: visible; font-size: 11pt; }
            .table-responsive { overflow-x: visible; }
            .d-print-flex { display: flex !important; }
            @page { size: landscape; margin: 1cm; }
            .table-bordered th, .table-bordered td { border-color: #000 !important; }
            .badge-lambat { border: 1px solid #000; color: #000 !important; background: transparent !important; }

            <?php if ($rentang_hari > 31): ?>
                .table-matrix-main { display: none !important; }
                .table-summary-print { display: table !important; width: 100% !important; }
                .matrix-title-print { display: none !important; }
                .summary-title-print { display: block !important; }
            <?php endif; ?>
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
                <a href="dashboard.php" class="list-group-item"><i class="fas fa-home"></i> Dashboard</a>
                <a href="absensi_siswa.php" class="list-group-item"><i class="fas fa-user-check"></i> Input Absensi</a>
                <a href="rekap_absensi_siswa.php" class="list-group-item active"><i class="fas fa-calendar-alt"></i> Rekap Absensi</a>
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
            <nav class="topbar d-flex justify-content-between align-items-center flex-wrap sticky-top">
                <div class="d-flex align-items-center mb-2 mb-md-0">
                    <button class="btn-toggle me-3" id="menu-toggle"><i class="fas fa-bars"></i></button>
                    <span class="fw-bold text-dark d-none d-sm-inline"><i class="fas fa-calendar-alt text-primary me-2"></i> Rekap Absensi</span>
                </div>
                
                <div class="d-flex align-items-center flex-wrap">
                    <form method="POST" action="" class="mb-0 m-0 me-3">
                        <input type="hidden" name="ganti_tahun_pelajaran" value="1">
                        <div class="input-group shadow-sm rounded-pill overflow-hidden border border-primary">
                            <span class="input-group-text bg-primary text-white border-0 py-1"><i class="fas fa-calendar-check"></i></span>
                            <select name="id_tahun_pelajaran" class="form-select border-0 fw-bold text-primary py-1" style="cursor: pointer; box-shadow: none; min-width: 140px;" onchange="this.form.submit()">
                                <?php foreach($semua_tahun as $thn): ?>
                                    <option value="<?= $thn['id'] ?>" <?= ($thn_id == $thn['id']) ? 'selected' : '' ?>>
                                        T.A <?= htmlspecialchars($thn['nama_tahun']) ?> - <?= htmlspecialchars($thn['semester']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>

                    <?php if ($kelas_terpilih > 0 && !empty($data_siswa) && empty($pesan_error_db)): ?>
                        <a href="export_rekap_absen.php?kelas_id=<?= $kelas_terpilih; ?>&tgl_awal=<?= $tgl_awal; ?>&tgl_akhir=<?= $tgl_akhir; ?>&mode=<?= $mode; ?>" class="btn btn-sm btn-success rounded-pill px-3 me-2 btn-excel shadow-sm"><i class="fas fa-file-excel me-1"></i> Excel</a>
                    <?php endif; ?>
                    <button onclick="window.print()" class="btn btn-sm btn-outline-dark btn-print rounded-pill px-3 shadow-sm"><i class="fas fa-print me-1"></i> Cetak PDF</button>
                </div>
            </nav>

            <div class="container-fluid px-4 py-4 mb-5">
                <?php if(!empty($pesan_error_db)): ?>
                    <div class="alert alert-danger rounded-4 shadow-sm mb-4">
                        <h5 class="fw-bold"><i class="fas fa-exclamation-triangle me-2"></i> Terjadi Kesalahan Database!</h5>
                        <p class="mb-0"><?= $pesan_error_db ?></p>
                    </div>
                <?php endif; ?>

                <?php if($thn_id == 0): ?>
                    <div class="alert alert-danger rounded-4 shadow-sm mb-4"><i class="fas fa-ban me-2"></i>Tahun Pelajaran belum diset. Hubungi Admin.</div>
                <?php else: ?>

                <div class="mb-3 mode-switcher filter-section">
                    <div class="btn-group shadow-sm rounded-pill p-1 bg-white">
                        <a href="?kelas_id=<?= $kelas_terpilih; ?>&tgl_awal=<?= $tgl_awal; ?>&tgl_akhir=<?= $tgl_akhir; ?>&mode=mapel" class="btn rounded-pill px-4 fw-bold <?= $mode === 'mapel' ? 'btn-primary' : 'btn-light text-muted' ?>">
                            <i class="fas fa-book me-1"></i> Rekap Mapel Saya
                        </a>
                        <a href="?kelas_id=<?= $kelas_terpilih; ?>&tgl_awal=<?= $tgl_awal; ?>&tgl_akhir=<?= $tgl_akhir; ?>&mode=wali" class="btn rounded-pill px-4 fw-bold <?= $mode === 'wali' ? 'btn-danger' : 'btn-light text-muted' ?>">
                            <i class="fas fa-user-shield me-1"></i> Rekap Wali Kelas
                        </a>
                    </div>
                </div>

                <div class="card card-custom p-4 mb-4 bg-white filter-section">
                    <form method="GET" class="row g-3 align-items-end">
                        <input type="hidden" name="mode" value="<?= htmlspecialchars($mode); ?>">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold text-muted">Pilih Kelas</label>
                            <select name="kelas_id" class="form-select" onchange="this.form.submit()">
                                <?php if(empty($data_kelas)): ?>
                                    <option value="0">-- Anda belum ditugaskan --</option>
                                <?php endif; ?>
                                <?php foreach($data_kelas as $k): ?>
                                    <option value="<?= $k['id']; ?>" <?= $k['id'] == $kelas_terpilih ? 'selected' : ''; ?>><?= htmlspecialchars($k['nama_kelas']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold text-muted">Dari Tanggal</label>
                            <input type="date" name="tgl_awal" class="form-control" value="<?= htmlspecialchars($tgl_awal); ?>" onchange="this.form.submit()">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold text-muted">Sampai Tanggal</label>
                            <input type="date" name="tgl_akhir" class="form-control" value="<?= htmlspecialchars($tgl_akhir); ?>" onchange="this.form.submit()">
                        </div>
                        <div class="col-md-3 d-grid">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-search me-1"></i> Tampilkan Rekap</button>
                        </div>
                    </form>
                </div>

                <?php if (!empty($data_siswa) && empty($pesan_error_db)): ?>
                <div class="card card-custom bg-white p-3">
                    
                    <div class="text-center mb-4 d-none d-print-block">
                        <img src="../kopfourgriska.png" alt="Kop Surat" style="width: 100%; max-width: 800px; margin-bottom: 10px; border-bottom: 4px solid #000; padding-bottom: 10px;" onerror="this.src='../kop_surat.png'">
                        
                        <h4 class="fw-bold mt-4 matrix-title-print">REKAPITULASI ABSENSI SISWA (MODE <?= strtoupper($mode == 'wali' ? 'Wali Kelas' : 'Mapel Guru') ?>)</h4>
                        <h4 class="fw-bold mt-4 summary-title-print">RINGKASAN AKUMULASI ABSENSI SISWA (MODE <?= strtoupper($mode == 'wali' ? 'Wali Kelas' : 'Mapel Guru') ?>)</h4>
                        
                        <h5>Tahun Pelajaran: <?= htmlspecialchars($thn_nama); ?> (Semester <?= htmlspecialchars($thn_semester); ?>)</h5>
                        <h5>Kelas: <?= htmlspecialchars($nama_kelas_terpilih); ?></h5>
                        <p>Periode: <?= date('d M Y', strtotime($tgl_awal)); ?> s/d <?= date('d M Y', strtotime($tgl_akhir)); ?></p>
                    </div>

                    <div class="table-responsive table-matrix-main">
                        <table class="table table-bordered table-hover table-rekap mb-0" style="border-color: #dee2e6;">
                            <thead class="table-dark text-center align-middle" style="-webkit-print-color-adjust: exact;">
                                <tr>
                                    <th rowspan="2">No</th>
                                    <th rowspan="2" class="text-start">Nama Lengkap</th>
                                    <th rowspan="2">L/P</th>
                                    <?php if(empty($data_tanggal)): ?>
                                        <th rowspan="2" class="text-muted bg-light">Belum ada absen di rentang ini</th>
                                    <?php else: ?>
                                        <th colspan="<?= count($data_tanggal); ?>">Tanggal Pertemuan</th>
                                    <?php endif; ?>
                                    <th colspan="<?= $mode === 'wali' ? '8' : '7' ?>" class="bg-primary text-white">Total Perekaman</th>
                                </tr>
                                <tr>
                                    <?php foreach($data_tanggal as $tgl): ?>
                                        <th class="col-date"><?= date('d/m', strtotime($tgl)); ?></th>
                                    <?php endforeach; ?>
                                    <th class="bg-success text-white">H</th>
                                    <th class="bg-warning text-dark">S</th>
                                    <th class="bg-info text-dark">I</th>
                                    <th class="bg-danger text-white">A</th>
                                    <th style="background-color: #fd7e14; color: white;">P</th>
                                    <th style="background-color: #6f42c1; color: white;">D</th>
                                    <th class="bg-dark text-white"><i class="fas fa-clock"></i></th>
                                    <?php if($mode === 'wali'): ?>
                                        <th style="background-color: #b91c1c; color: white;"><i class="fas fa-running"></i></th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($data_siswa as $siswa): 
                                    $tot_h = 0; $tot_s = 0; $tot_i = 0; $tot_a = 0; $tot_p = 0; $tot_d = 0; $tot_lambat = 0; $tot_bolos = 0;
                                ?>
                                <tr>
                                    <td class="text-center fw-bold text-secondary"><?= htmlspecialchars($siswa['nomor_absen'] ?? '-'); ?></td>
                                    <td class="fw-semibold text-dark"><?= htmlspecialchars($siswa['nama_siswa']); ?></td>
                                    <td class="text-center"><?= $siswa['jenis_kelamin']; ?></td>
                                    
                                    <?php if(empty($data_tanggal)): ?>
                                        <td class="text-center text-muted">-</td>
                                    <?php endif; ?>

                                    <?php foreach($data_tanggal as $tgl): 
                                        $status_tampil = '-'; $class_color = ''; $label_tambahan = '';

                                        if ($mode === 'mapel') {
                                            $status = $matrix_absen[$siswa['id']][$tgl] ?? '-';
                                            $waktu = $matrix_waktu[$siswa['id']][$tgl] ?? '';

                                            if($status == 'Hadir') { 
                                                $class_color = 'status-h'; $status_tampil = 'H'; $tot_h++; 
                                                if($waktu == 'Terlambat') { $label_tambahan = '<span class="badge bg-danger badge-lambat">Lbt</span>'; $tot_lambat++; }
                                            }
                                            elseif($status == 'Sakit') { $class_color = 'status-s'; $status_tampil = 'S'; $tot_s++; }
                                            elseif($status == 'Izin') { $class_color = 'status-i'; $status_tampil = 'I'; $tot_i++; }
                                            elseif($status == 'Alpa') { $class_color = 'status-a'; $status_tampil = 'A'; $tot_a++; }
                                            elseif($status == 'Permisi') { $class_color = 'status-p'; $status_tampil = 'P'; $tot_p++; }
                                            elseif($status == 'Dispensasi') { $class_color = 'status-d'; $status_tampil = 'D'; $tot_d++; }
                                        } else {
                                            $day_entries = $matrix_absen[$siswa['id']][$tgl] ?? [];
                                            if (!empty($day_entries) && is_array($day_entries)) {
                                                $statuses = array_column($day_entries, 'status'); $waktus = array_column($day_entries, 'waktu');
                                                $has_alpa = in_array('Alpa', $statuses); $has_hadir = in_array('Hadir', $statuses);
                                                $has_sakit = in_array('Sakit', $statuses); $has_izin = in_array('Izin', $statuses);
                                                $has_permisi = in_array('Permisi', $statuses); $has_dispensasi = in_array('Dispensasi', $statuses);
                                                $has_terlambat = in_array('Terlambat', $waktus);

                                                if ($has_alpa && ($has_hadir || $has_sakit || $has_izin || $has_permisi || $has_dispensasi)) {
                                                    $status_tampil = 'H'; $class_color = 'status-h'; $label_tambahan = '<span class="badge bg-danger badge-lambat">Bls</span>'; $tot_h++; $tot_bolos++;
                                                } 
                                                else if ($has_alpa) { $status_tampil = 'A'; $class_color = 'status-a'; $tot_a++; } 
                                                else if ($has_hadir) {
                                                    $status_tampil = 'H'; $class_color = 'status-h'; $tot_h++;
                                                    if ($has_terlambat) { $label_tambahan = '<span class="badge bg-warning text-dark badge-lambat">Lbt</span>'; $tot_lambat++; }
                                                } 
                                                elseif ($has_sakit) { $status_tampil = 'S'; $class_color = 'status-s'; $tot_s++; }
                                                elseif ($has_izin) { $status_tampil = 'I'; $class_color = 'status-i'; $tot_i++; }
                                                elseif ($has_permisi) { $status_tampil = 'P'; $class_color = 'status-p'; $tot_p++; }
                                                elseif ($has_dispensasi) { $status_tampil = 'D'; $class_color = 'status-d'; $tot_d++; }
                                            }
                                        }
                                    ?>
                                        <td class="text-center <?= $class_color; ?> fw-bold">
                                            <?= $status_tampil; ?>
                                            <?= $label_tambahan; ?>
                                        </td>
                                    <?php endforeach; ?>

                                    <td class="total-box text-success"><?= $tot_h; ?></td>
                                    <td class="total-box text-warning"><?= $tot_s; ?></td>
                                    <td class="total-box text-info"><?= $tot_i; ?></td>
                                    <td class="total-box text-danger"><?= $tot_a; ?></td>
                                    <td class="total-box" style="color: #fd7e14;"><?= $tot_p; ?></td>
                                    <td class="total-box" style="color: #6f42c1;"><?= $tot_d; ?></td>
                                    <td class="total-box text-dark"><?= $tot_lambat; ?></td>
                                    <?php if($mode === 'wali'): ?>
                                        <td class="total-box text-danger" style="background-color: #fef2f2;"><?= $tot_bolos; ?></td>
                                    <?php endif; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($rentang_hari > 31): ?>
                    <table class="table table-bordered table-summary-print">
                        <thead class="table-dark text-center align-middle">
                            <tr>
                                <th>No.Abs</th>
                                <th class="text-start">Nama Lengkap Siswa</th>
                                <th>L/P</th>
                                <th class="bg-success text-white">Hadir (H)</th>
                                <th class="bg-warning text-dark">Sakit (S)</th>
                                <th class="bg-info text-dark">Izin (I)</th>
                                <th class="bg-danger text-white">Alpa (A)</th>
                                <th style="background-color: #fd7e14; color: white;">Permisi (P)</th>
                                <th style="background-color: #6f42c1; color: white;">Dispensasi (D)</th>
                                <th class="bg-dark text-white">Total Terlambat</th>
                                <?php if($mode === 'wali'): ?>
                                    <th style="background-color: #b91c1c; color: white;">Total Bolos</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($data_siswa as $siswa): 
                                $tot_h = 0; $tot_s = 0; $tot_i = 0; $tot_a = 0; $tot_p = 0; $tot_d = 0; $tot_lambat = 0; $tot_bolos = 0;
                                foreach($data_tanggal as $tgl) {
                                    if ($mode === 'mapel') {
                                        $status = $matrix_absen[$siswa['id']][$tgl] ?? '-';
                                        $waktu = $matrix_waktu[$siswa['id']][$tgl] ?? '';
                                        if($status == 'Hadir') { $tot_h++; if($waktu == 'Terlambat') $tot_lambat++; }
                                        elseif($status == 'Sakit') $tot_s++;
                                        elseif($status == 'Izin') $tot_i++;
                                        elseif($status == 'Alpa') $tot_a++;
                                        elseif($status == 'Permisi') $tot_p++;
                                        elseif($status == 'Dispensasi') $tot_d++;
                                    } else {
                                        $day_entries = $matrix_absen[$siswa['id']][$tgl] ?? [];
                                        if (!empty($day_entries)) {
                                            $statuses = array_column($day_entries, 'status'); $waktus = array_column($day_entries, 'waktu');
                                            $has_alpa = in_array('Alpa', $statuses); $has_hadir = in_array('Hadir', $statuses);
                                            $has_sakit = in_array('Sakit', $statuses); $has_izin = in_array('Izin', $statuses);
                                            $has_permisi = in_array('Permisi', $statuses); $has_dispensasi = in_array('Dispensasi', $statuses);
                                            if ($has_alpa && ($has_hadir || $has_sakit || $has_izin || $has_permisi || $has_dispensasi)) { $tot_h++; $tot_bolos++; }
                                            else if ($has_alpa) $tot_a++;
                                            else if ($has_hadir) { $tot_h++; if (in_array('Terlambat', $waktus)) $tot_lambat++; }
                                            elseif ($has_sakit) $tot_s++;
                                            elseif ($has_izin) $tot_i++;
                                            elseif ($has_permisi) $tot_p++;
                                            elseif ($has_dispensasi) $tot_d++;
                                        }
                                    }
                                }
                            ?>
                            <tr>
                                <td class="text-center fw-bold"><?= htmlspecialchars($siswa['nomor_absen'] ?? '-'); ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($siswa['nama_siswa']); ?></td>
                                <td class="text-center"><?= $siswa['jenis_kelamin']; ?></td>
                                <td class="text-center text-success fw-bold"><?= $tot_h ?></td>
                                <td class="text-center text-warning fw-bold"><?= $tot_s ?></td>
                                <td class="text-center text-info fw-bold"><?= $tot_i ?></td>
                                <td class="text-center text-danger fw-bold"><?= $tot_a ?></td>
                                <td class="text-center fw-bold" style="color:#fd7e14;"><?= $tot_p ?></td>
                                <td class="text-center fw-bold" style="color:#6f42c1;"><?= $tot_d ?></td>
                                <td class="text-center fw-bold"><?= $tot_lambat ?></td>
                                <?php if($mode === 'wali'): ?>
                                    <td class="text-center fw-bold text-danger" style="background-color:#fef2f2;"><?= $tot_bolos ?></td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                    
                    <div class="mt-3 small text-muted info-note">
                        <strong>Keterangan Simbol:</strong> H (Hadir), S (Sakit), I (Izin), A (Alpa), P (Permisi), D (Dispensasi).<br>
                    </div>

                    <div class="row mt-5 pt-4 d-none d-print-flex">
                        <div class="col-6 text-center">
                            <p class="mb-5">Mengetahui,<br>Kepala Sekolah</p>
                            <br><br><br>
                            <p class="fw-bold text-decoration-underline mb-0">Drs. I Ketut Suarya, M.Pd.</p>
                        </div>
                        <div class="col-6 text-center">
                            <p class="mb-5">Denpasar, <?= date('d F Y'); ?><br>Guru Mata Pelajaran / Wali Kelas</p>
                            <br><br><br>
                            <p class="fw-bold text-decoration-underline mb-0"><?= htmlspecialchars($guru['nama_lengkap']); ?></p>
                        </div>
                    </div>

                </div>
                <?php elseif(empty($pesan_error_db)): ?>
                    <div class="alert alert-warning border-0 shadow-sm filter-section bg-white"><i class="fas fa-info-circle me-2"></i> Belum ada data siswa di kelas ini pada Tahun Ajaran yang dipilih.</div>
                <?php endif; ?>
                <?php endif; ?>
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