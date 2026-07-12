<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') { header("Location: ../login.php"); exit; }

$thn_id = $_SESSION['thn_id'] ?? 0;
$thn_nama = $_SESSION['thn_nama'] ?? '';
$thn_semester = $_SESSION['thn_semester'] ?? '';

$stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1 LIMIT 1");
$app = $stmtApp->fetch();
$nama_aplikasi = !empty($app['nama_aplikasi']) ? htmlspecialchars($app['nama_aplikasi']) : 'Smart Fourgriska';
$logo_version = file_exists('../logo.png') ? filemtime('../logo.png') : '1';

$stmtGuru = $conn->prepare("SELECT id, kelas_diajar, nama_lengkap FROM guru WHERE user_id = ?");
$stmtGuru->execute([$_SESSION['user_id']]);
$guru = $stmtGuru->fetch();
$guru_id = $guru['id'] ?? 0;
$kelas_diajar_teks = $guru['kelas_diajar'] ?? '';

$stmtAllThn = $conn->query("SELECT * FROM tahun_pelajaran ORDER BY nama_tahun DESC, semester DESC");
$semua_tahun = $stmtAllThn->fetchAll(PDO::FETCH_ASSOC);

$kelas_stmt = $conn->query("SELECT * FROM kelas ORDER BY nama_kelas ASC");
$semua_kelas = $kelas_stmt->fetchAll();

$data_kelas = [];
$kelas_array = array_map('trim', explode(',', strtolower($kelas_diajar_teks)));

foreach ($semua_kelas as $k) {
    $nama_k = strtolower(trim($k['nama_kelas']));
    if (in_array($nama_k, $kelas_array)) { $data_kelas[] = $k; } 
    else if (!empty(trim($kelas_diajar_teks)) && stripos($kelas_diajar_teks, trim($k['nama_kelas'])) !== false) { $data_kelas[] = $k; }
}

$kelas_terpilih = $_GET['kelas_id'] ?? ($data_kelas[0]['id'] ?? 0);
$is_valid = false;
foreach ($data_kelas as $dk) { if ($dk['id'] == $kelas_terpilih) $is_valid = true; }
if (!$is_valid) $kelas_terpilih = 0;

$semester_terpilih = $_GET['semester'] ?? 'ganjil';

$data_siswa_nilai = [];
if ($kelas_terpilih > 0 && $thn_id > 0) {
    $sqlNilai = "SELECT s.id as siswa_id, s.nama_siswa, s.nisn, s.nomor_absen, s.jenis_kelamin, 
                        IFNULL(p.formatif1,0) as f1, IFNULL(p.formatif2,0) as f2, 
                        IFNULL(p.formatif3,0) as f3, IFNULL(p.formatif4,0) as f4, 
                        IFNULL(p.formatif5,0) as f5, IFNULL(p.formatif6,0) as f6,
                        IFNULL(p.sumatif,0) as sumatif, 
                        IFNULL(p.project1,0) as p1, IFNULL(p.project2,0) as p2,
                        IFNULL(p.project3,0) as p3, IFNULL(p.project4,0) as p4,
                        IFNULL(p.project5,0) as p5, IFNULL(p.project6,0) as p6
                 FROM siswa s 
                 LEFT JOIN penilaian p ON s.id = p.siswa_id AND p.guru_id = :guru_id AND p.semester = :semester AND p.tahun_pelajaran_id = :thn_id
                 WHERE s.kelas_id = :kelas_id AND s.tahun_pelajaran_id = :thn_id ORDER BY s.nomor_absen ASC, s.nama_siswa ASC";
    $stmtNilai = $conn->prepare($sqlNilai);
    $stmtNilai->execute([':guru_id' => $guru_id, ':semester' => $semester_terpilih, ':kelas_id' => $kelas_terpilih, ':thn_id' => $thn_id]);
    $data_siswa_nilai = $stmtNilai->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penilaian Siswa - <?= $nama_aplikasi; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Roboto, Arial, sans-serif; background-color: #f4f7f6; overflow-x: hidden; }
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
        .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; border-radius: 8px; }
        .table th, .table td { white-space: nowrap !important; vertical-align: middle; }
        
        .topbar { background-color: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        .card-custom { border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.03); border-radius: 12px; }
        .input-nilai { width: 60px; text-align: center; font-weight: bold; padding: 4px; font-size: 0.9rem; }
        .col-rata { background-color: #f8f9fa; font-weight: 800; font-size: 1.05rem; color: #0d6efd; width: 70px; text-align: center; }
        .col-rata-proj { background-color: #e6fcf5; font-weight: 800; font-size: 1.05rem; color: #12b886; width: 70px; text-align: center; }
        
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
        
        @media print {
            #sidebar-wrapper, .topbar, .filter-section, .btn-print, .btn-excel, .modal, .btn-success { display: none !important; }
            #page-content-wrapper { width: 100%; margin: 0; padding: 0; min-width: auto; }
            .card-custom { box-shadow: none; border: none; padding: 0 !important; }
            body { background-color: #fff; overflow: visible; font-size: 11pt; }
            .table-responsive { overflow-x: visible; }
            .d-print-flex { display: flex !important; }
            @page { size: landscape; margin: 1cm; }
            .table-bordered th, .table-bordered td { border-color: #000 !important; font-size: 9pt; padding: 2px !important; }
            
            input[type="number"] { border: none !important; background: transparent !important; padding: 0; margin: 0; text-align: center; outline: none; box-shadow: none; width: 100%; -moz-appearance: textfield; font-size: 9pt; font-weight: normal; }
            input[type="number"]::-webkit-outer-spin-button, input[type="number"]::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
            .col-rata, .col-rata-proj { background-color: transparent !important; color: #000 !important; font-size: 9pt; }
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
                <a href="rekap_absensi_siswa.php" class="list-group-item"><i class="fas fa-calendar-alt"></i> Rekap Absensi</a>
                <a href="penilaian_siswa.php" class="list-group-item active"><i class="fas fa-star"></i> Penilaian Siswa</a>
                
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
                    <span class="fw-bold text-dark d-none d-sm-inline"><i class="fas fa-star text-warning me-2"></i> Manajemen Evaluasi Nilai</span>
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

                    <?php if ($kelas_terpilih > 0 && !empty($data_siswa_nilai)): ?>
                        <button class="btn btn-sm btn-success rounded-pill px-3 shadow-sm me-1 filter-section" data-bs-toggle="modal" data-bs-target="#modalImportNilai"><i class="fas fa-upload me-1"></i> Import</button>
                        <a href="export_rekap_nilai.php?kelas_id=<?= $kelas_terpilih; ?>&semester=<?= $semester_terpilih; ?>" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm me-1 btn-excel"><i class="fas fa-file-excel me-1"></i> Excel</a>
                        <button onclick="window.print()" class="btn btn-sm btn-outline-dark rounded-pill px-3 shadow-sm btn-print"><i class="fas fa-print me-1"></i> PDF</button>
                    <?php endif; ?>
                </div>
            </nav>

            <div class="container-fluid px-4 py-4 mb-5">
                <?php if($thn_id == 0): ?>
                    <div class="alert alert-danger rounded-4 shadow-sm mb-4"><i class="fas fa-ban me-2"></i>Tahun Pelajaran belum diset. Hubungi Admin.</div>
                <?php else: ?>

                <?php if (isset($_SESSION['pesan'])): ?>
                    <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 filter-section" role="alert">
                        <?= $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if (isset($_SESSION['pesan_error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 filter-section" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i> <?= $_SESSION['pesan_error']; unset($_SESSION['pesan_error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card card-custom p-4 mb-4 bg-white filter-section">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-muted">Pilih Kelas Diampu</label>
                            <select name="kelas_id" class="form-select form-select-lg" onchange="this.form.submit()">
                                <?php if(empty($data_kelas)): ?>
                                    <option value="">-- Anda belum ditugaskan di kelas manapun --</option>
                                <?php endif; ?>
                                <?php foreach($data_kelas as $k): ?>
                                    <option value="<?= $k['id']; ?>" <?= $k['id'] == $kelas_terpilih ? 'selected' : ''; ?>><?= htmlspecialchars($k['nama_kelas']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold text-muted">Periode Semester</label>
                            <select name="semester" class="form-select form-select-lg" onchange="this.form.submit()">
                                <option value="ganjil" <?= $semester_terpilih === 'ganjil' ? 'selected' : ''; ?>>Semester Ganjil</option>
                                <option value="genap" <?= $semester_terpilih === 'genap' ? 'selected' : ''; ?>>Semester Genap</option>
                            </select>
                        </div>
                    </form>
                </div>

                <?php if (!empty($data_siswa_nilai)): ?>
                <div class="card card-custom bg-white">
                    <form action="../proses/proses_penilaian.php" method="POST">
                        <input type="hidden" name="guru_id" value="<?= $guru_id; ?>">
                        <input type="hidden" name="tahun_pelajaran_id" value="<?= htmlspecialchars($thn_id); ?>">
                        <input type="hidden" name="kelas_id" value="<?= htmlspecialchars($kelas_terpilih); ?>">
                        <input type="hidden" name="semester" value="<?= htmlspecialchars($semester_terpilih); ?>">

                        <div class="text-center mb-4 d-none d-print-block">
                            <img src="../kopfourgriska.png" alt="Kop Surat" style="width: 100%; max-width: 800px; margin-bottom: 10px; border-bottom: 4px solid #000; padding-bottom: 10px;" onerror="this.src='../kop_surat.png'">
                            <h4 class="fw-bold mt-4 text-uppercase">REKAPITULASI NILAI SISWA SEMESTER <?= htmlspecialchars($semester_terpilih); ?></h4>
                            <h5>T.A <?= htmlspecialchars($thn_nama); ?> | Kelas: <?= htmlspecialchars($data_kelas[array_search($kelas_terpilih, array_column($data_kelas, 'id'))]['nama_kelas'] ?? ''); ?></h5>
                        </div>

                        <div class="table-responsive p-3">
                            <table class="table table-bordered table-hover align-middle text-center" style="border-color: #dee2e6;">
                                <thead class="table-dark" style="-webkit-print-color-adjust: exact;">
                                    <tr>
                                        <th rowspan="2" class="align-middle">No</th>
                                        <th rowspan="2" class="align-middle text-start">Nama Siswa</th>
                                        <th colspan="6">Nilai Formatif</th>
                                        <th rowspan="2" class="align-middle">Sumatif</th>
                                        <th rowspan="2" class="align-middle bg-primary border-primary">Rata-rata<br>(F & S)</th>
                                        <th colspan="6">Nilai Project</th>
                                        <th rowspan="2" class="align-middle bg-success border-success text-white">Rata-rata<br>Project</th>
                                    </tr>
                                    <tr>
                                        <th>F1</th><th>F2</th><th>F3</th><th>F4</th><th>F5</th><th>F6</th>
                                        <th>P1</th><th>P2</th><th>P3</th><th>P4</th><th>P5</th><th>P6</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($data_siswa_nilai as $sn): 
                                        $f_sum = $sn['f1'] + $sn['f2'] + $sn['f3'] + $sn['f4'] + $sn['f5'] + $sn['f6'];
                                        $rata_formatif = $f_sum / 6;
                                        $rata_akhir = ($rata_formatif + $sn['sumatif']) / 2;
                                        $tampil_rata = number_format($rata_akhir, 1);
                                        
                                        $p_sum = $sn['p1'] + $sn['p2'] + $sn['p3'] + $sn['p4'] + $sn['p5'] + $sn['p6'];
                                        $rata_project = $p_sum / 6;
                                        $tampil_rata_proj = number_format($rata_project, 1);
                                    ?>
                                    <tr>
                                        <td class="fw-bold text-secondary"><?= htmlspecialchars($sn['nomor_absen'] ?? '-'); ?></td>
                                        <td class="text-start fw-semibold text-dark">
                                            <?= htmlspecialchars($sn['nama_siswa']); ?><br>
                                            <small class="text-muted d-print-none">NISN: <?= htmlspecialchars($sn['nisn'] ?? '-'); ?></small>
                                        </td>
                                        <td><input type="number" name="f1[<?= $sn['siswa_id']; ?>]" class="form-control input-nilai" min="0" max="100" value="<?= $sn['f1']; ?>"></td>
                                        <td><input type="number" name="f2[<?= $sn['siswa_id']; ?>]" class="form-control input-nilai" min="0" max="100" value="<?= $sn['f2']; ?>"></td>
                                        <td><input type="number" name="f3[<?= $sn['siswa_id']; ?>]" class="form-control input-nilai" min="0" max="100" value="<?= $sn['f3']; ?>"></td>
                                        <td><input type="number" name="f4[<?= $sn['siswa_id']; ?>]" class="form-control input-nilai" min="0" max="100" value="<?= $sn['f4']; ?>"></td>
                                        <td><input type="number" name="f5[<?= $sn['siswa_id']; ?>]" class="form-control input-nilai" min="0" max="100" value="<?= $sn['f5']; ?>"></td>
                                        <td><input type="number" name="f6[<?= $sn['siswa_id']; ?>]" class="form-control input-nilai" min="0" max="100" value="<?= $sn['f6']; ?>"></td>
                                        <td><input type="number" name="sumatif[<?= $sn['siswa_id']; ?>]" class="form-control input-nilai bg-light text-primary" min="0" max="100" value="<?= $sn['sumatif']; ?>"></td>
                                        
                                        <td class="col-rata border-primary"><?= $tampil_rata; ?></td>
                                        
                                        <td><input type="number" name="p1[<?= $sn['siswa_id']; ?>]" class="form-control input-nilai" min="0" max="100" value="<?= $sn['p1']; ?>"></td>
                                        <td><input type="number" name="p2[<?= $sn['siswa_id']; ?>]" class="form-control input-nilai" min="0" max="100" value="<?= $sn['p2']; ?>"></td>
                                        <td><input type="number" name="p3[<?= $sn['siswa_id']; ?>]" class="form-control input-nilai" min="0" max="100" value="<?= $sn['p3']; ?>"></td>
                                        <td><input type="number" name="p4[<?= $sn['siswa_id']; ?>]" class="form-control input-nilai" min="0" max="100" value="<?= $sn['p4']; ?>"></td>
                                        <td><input type="number" name="p5[<?= $sn['siswa_id']; ?>]" class="form-control input-nilai" min="0" max="100" value="<?= $sn['p5']; ?>"></td>
                                        <td><input type="number" name="p6[<?= $sn['siswa_id']; ?>]" class="form-control input-nilai" min="0" max="100" value="<?= $sn['p6']; ?>"></td>
                                        
                                        <td class="col-rata-proj border-success"><?= $tampil_rata_proj; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="row mt-5 pt-4 d-none d-print-flex">
                            <div class="col-6 text-center">
                                <p class="mb-5">Mengetahui,<br>Kepala Sekolah</p>
                                <br><br><br>
                                <p class="fw-bold text-decoration-underline mb-0">Drs. I Ketut Suarya, M.Pd.</p>
                            </div>
                            <div class="col-6 text-center">
                                <p class="mb-5">Denpasar, <?= date('d F Y'); ?><br>Guru Mata Pelajaran</p>
                                <br><br><br>
                                <p class="fw-bold text-decoration-underline mb-0"><?= htmlspecialchars($guru['nama_lengkap']); ?></p>
                            </div>
                        </div>

                        <div class="card-footer bg-light p-3 text-end filter-section" style="border-radius: 0 0 12px 12px;">
                            <button type="submit" name="simpan_nilai" class="btn btn-success rounded-pill px-5 shadow-sm"><i class="fas fa-check-circle me-2"></i>Simpan Perubahan Manual</button>
                        </div>
                    </form>
                </div>
                <?php else: ?>
                    <div class="alert alert-warning border-0 shadow-sm filter-section bg-white"><i class="fas fa-info-circle me-2"></i> Tidak menemukan data siswa untuk kelas ini pada Tahun Ajaran tersebut.</div>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalImportNilai" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
                <form action="../proses/proses_import_nilai.php" method="POST" enctype="multipart/form-data">
                    <div class="modal-header bg-success text-white" style="border-radius: 15px 15px 0 0;">
                        <h5 class="modal-title fw-bold"><i class="fas fa-file-excel me-2"></i> Import Nilai Siswa (Excel)</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4 text-center">
                        <input type="hidden" name="tahun_pelajaran_id" value="<?= htmlspecialchars($thn_id); ?>">
                        <input type="hidden" name="kelas_id" value="<?= htmlspecialchars($kelas_terpilih); ?>">
                        <input type="hidden" name="semester" value="<?= htmlspecialchars($semester_terpilih); ?>">
                        
                        <div class="mb-4">
                            <i class="fas fa-cloud-upload-alt text-success" style="font-size: 4rem;"></i>
                            <h6 class="mt-3 fw-bold text-dark">Upload Template Nilai .XLSX / .CSV</h6>
                            <p class="text-muted small">Fitur cerdas ini akan memasukkan seluruh nilai secara instan tanpa harus mengetik satu-satu.</p>
                        </div>
                        
                        <input type="file" name="file_excel" class="form-control form-control-lg mb-3" accept=".xlsx, .csv" required>
                        
                        <div class="d-grid">
                            <a href="download_template_nilai.php?kelas_id=<?= $kelas_terpilih; ?>&semester=<?= $semester_terpilih; ?>" class="btn btn-outline-secondary rounded-pill"><i class="fas fa-download me-2"></i> Unduh Template Khusus Kelas Ini</a>
                        </div>
                    </div>
                    <div class="modal-footer bg-light justify-content-between" style="border-radius: 0 0 15px 15px;">
                        <button type="button" class="btn btn-light rounded-pill px-4 border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="import_nilai" class="btn btn-success rounded-pill px-4"><i class="fas fa-check-circle me-1"></i> Proses Upload</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) {
            e.preventDefault();
            document.getElementById("wrapper").classList.toggle("toggled");
        });
    </script>
</body>
</html>