<?php
session_start();
require_once '../config/koneksi.php';

date_default_timezone_set('Asia/Makassar');

// =========================================================================
// ENGINE SELF-PROCESSING ABSENSI (BYPASS WAF CPANEL/LITESPEED)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['foto'])) {
    header('Content-Type: application/json');
    
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
        echo json_encode(['status' => 'error', 'message' => 'Akses tidak sah.']); exit;
    }

    $thn_id = $_SESSION['thn_id'] ?? 0;
    if ($thn_id == 0) {
        echo json_encode(['status' => 'error', 'message' => 'Tahun Pelajaran belum diset.']); exit;
    }

    $stmtGuru = $conn->prepare("SELECT id, nama_lengkap FROM guru WHERE user_id = :user_id");
    $stmtGuru->execute([':user_id' => $_SESSION['user_id']]);
    $guru_data = $stmtGuru->fetch();
    $guru_id_proses = $guru_data['id'];

    // Cek Lokasi jika Aktif
    $stmtSet = $conn->query("SELECT latitude, longitude, radius, status_lokasi_absen FROM pengaturan WHERE id = 1");
    $pengaturan_sys = $stmtSet->fetch();
    if (($pengaturan_sys['status_lokasi_absen'] ?? 'Nonaktif') == 'Aktif') {
        $earthRadius = 6371000;
        $lat1 = $pengaturan_sys['latitude']; $lon1 = $pengaturan_sys['longitude'];
        $lat2 = $_POST['latitude']; $lon2 = $_POST['longitude'];
        
        $dLat = deg2rad($lat2 - $lat1); $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
        $jarak = $earthRadius * (2 * atan2(sqrt($a), sqrt(1-$a)));
        
        if ($jarak > $pengaturan_sys['radius']) {
            echo json_encode(['status' => 'error', 'message' => 'Jarak Anda ' . round($jarak) . ' meter. Di luar area sekolah!']); exit;
        }
    }

    // Persiapan Folder Local
    $upload_dir = '../uploads/absensi/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

    // Fungsi Kompresi Base64 menjadi file JPG maksimal 50KB
    $foto_b64 = $_POST['foto'];
    list($type, $foto_b64) = explode(';', $foto_b64);
    list(, $foto_b64)      = explode(',', $foto_b64);
    $foto_data = base64_decode($foto_b64);
    
    function simpanDanKompres($data_gambar, $path_tujuan) {
        $im = imagecreatefromstring($data_gambar);
        if ($im !== false) {
            // Quality 40 untuk kamera 320x240 biasanya menghasilkan file < 30KB
            imagejpeg($im, $path_tujuan, 40); 
            imagedestroy($im);
            return true;
        }
        return false;
    }

    $tanggal_hari_ini = date('Y-m-d');
    $waktu_sekarang = date('H:i:s');
    $timestamp_file = time();

    $stmtCekAbsen = $conn->prepare("SELECT id, waktu_hadir, waktu_pulang FROM absensi WHERE guru_id = :guru_id AND tanggal = :tanggal AND tahun_pelajaran_id = :thn_id");
    $stmtCekAbsen->execute([':guru_id' => $guru_id_proses, ':tanggal' => $tanggal_hari_ini, ':thn_id' => $thn_id]);
    $absen_hari_ini_proses = $stmtCekAbsen->fetch();

    if (!$absen_hari_ini_proses) {
        $nama_file = 'hadir_' . $guru_id_proses . '_' . $timestamp_file . '.jpg';
        if (simpanDanKompres($foto_data, $upload_dir . $nama_file)) {
            $sqlInsert = "INSERT INTO absensi (guru_id, tahun_pelajaran_id, tanggal, waktu_hadir, lat_hadir, lng_hadir, foto_hadir) VALUES (?, ?, ?, ?, ?, ?, ?)";
            $conn->prepare($sqlInsert)->execute([$guru_id_proses, $thn_id, $tanggal_hari_ini, $waktu_sekarang, $_POST['latitude'], $_POST['longitude'], $nama_file]);
            echo json_encode(['status' => 'success', 'message' => 'Absen Kehadiran Berhasil tersimpan di server!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal memproses gambar.']);
        }
    } else {
        if (empty($absen_hari_ini_proses['waktu_pulang'])) {
            $nama_file = 'pulang_' . $guru_id_proses . '_' . $timestamp_file . '.jpg';
            if (simpanDanKompres($foto_data, $upload_dir . $nama_file)) {
                $sqlUpdate = "UPDATE absensi SET waktu_pulang = ?, lat_pulang = ?, lng_pulang = ?, foto_pulang = ? WHERE id = ?";
                $conn->prepare($sqlUpdate)->execute([$waktu_sekarang, $_POST['latitude'], $_POST['longitude'], $nama_file, $absen_hari_ini_proses['id']]);
                echo json_encode(['status' => 'success', 'message' => 'Absen Kepulangan Berhasil tersimpan di server!']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Gagal memproses gambar.']);
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Anda sudah menyelesaikan absen hari ini.']);
        }
    }
    exit; // STOP SCRIPT UNTUK AJAX
}
// =========================================================================
// END ENGINE SELF-PROCESSING
// =========================================================================

// =========================================================================
// PASSIVE GARBAGE COLLECTION (Hapus file foto > 6 bulan)
// =========================================================================
$upload_dir_check = '../uploads/absensi/';
if (is_dir($upload_dir_check)) {
    $files = glob($upload_dir_check . '*.jpg');
    $six_months_ago = time() - (6 * 30 * 24 * 60 * 60); // 6 Bulan
    foreach ($files as $file) {
        if (is_file($file) && filemtime($file) < $six_months_ago) {
            @unlink($file); // Hapus fisiknya saja, data DB tetap aman
        }
    }
}
// =========================================================================


// --- MULAI LOGIKA FRONTEND NORMAL ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php"); exit;
}

$thn_id = $_SESSION['thn_id'] ?? 0;
$thn_nama = $_SESSION['thn_nama'] ?? '';
$thn_semester = $_SESSION['thn_semester'] ?? '';

$stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1 LIMIT 1");
$app = $stmtApp->fetch();
$nama_aplikasi = !empty($app['nama_aplikasi']) ? htmlspecialchars($app['nama_aplikasi']) : 'Smart Fourgriska';
$logo_version = file_exists('../logo.png') ? filemtime('../logo.png') : '1';

$stmt = $conn->prepare("SELECT * FROM guru WHERE user_id = :user_id");
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$guru = $stmt->fetch();
$guru_id = $guru['id'];
$nama_guru = $guru['nama_lengkap'];

$stmtAllThn = $conn->query("SELECT * FROM tahun_pelajaran ORDER BY nama_tahun DESC, semester DESC");
$semua_tahun = $stmtAllThn->fetchAll(PDO::FETCH_ASSOC);

$stmtPengaturan = $conn->query("SELECT * FROM pengaturan WHERE id = 1");
$pengaturan = $stmtPengaturan->fetch();
$status_lokasi_absen = isset($pengaturan['status_lokasi_absen']) ? $pengaturan['status_lokasi_absen'] : 'Nonaktif';

$tanggal_hari_ini = date('Y-m-d');

$stmtCek = $conn->prepare("SELECT * FROM absensi WHERE guru_id = :guru_id AND tanggal = :tanggal AND tahun_pelajaran_id = :thn_id");
$stmtCek->execute([':guru_id' => $guru_id, ':tanggal' => $tanggal_hari_ini, ':thn_id' => $thn_id]);
$absen_hari_ini = $stmtCek->fetch();

$attr_hadir = ''; $attr_pulang = 'disabled'; 
if ($absen_hari_ini) {
    $attr_hadir = 'disabled'; 
    if (empty($absen_hari_ini['waktu_pulang'])) { $attr_pulang = ''; } 
    else { $attr_pulang = 'disabled'; }
}

$riwayat_absen = [];
if ($thn_id > 0) {
    $stmtRiwayat = $conn->prepare("SELECT * FROM absensi WHERE guru_id = :guru_id AND tahun_pelajaran_id = :thn_id ORDER BY tanggal DESC");
    $stmtRiwayat->execute([':guru_id' => $guru_id, ':thn_id' => $thn_id]);
    $riwayat_absen = $stmtRiwayat->fetchAll();
}

$hari_indo = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Kamera - <?= $nama_aplikasi; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <style>
        body { font-family: 'Segoe UI', Roboto, Arial, sans-serif; background-color: #f4f7f6; overflow-x: hidden; }
        #wrapper { display: flex; width: 100%; align-items: stretch; }
        #sidebar-wrapper { min-width: 260px; max-width: 260px; background: linear-gradient(180deg, #0A2647 0%, #144272 100%); color: #fff; min-height: 100vh; transition: all 0.3s ease-in-out; box-shadow: 4px 0 10px rgba(0,0,0,0.1); z-index: 1000; overflow-y: auto; overflow-x: hidden;}
        #sidebar-wrapper::-webkit-scrollbar { width: 5px; }
        #sidebar-wrapper::-webkit-scrollbar-track { background: transparent; }
        #sidebar-wrapper::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 10px; }
        .sidebar-heading { padding: 1.5rem 1.25rem; font-size: 1.3rem; font-weight: 700; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; }
        .list-group-item { background-color: transparent; color: rgba(255, 255, 255, 0.7); border: none; padding: 15px 25px; font-size: 1.05rem; font-weight: 500; transition: all 0.2s ease; display: block; text-decoration: none; }
        .list-group-item i { width: 25px; font-size: 1.1rem; margin-right: 10px; }
        .list-group-item:hover, .list-group-item.active { color: #fff; background-color: rgba(255, 255, 255, 0.15); border-left: 4px solid #60a5fa; padding-left: 21px; }
        #page-content-wrapper { flex: 1; width: 100%; min-width: 0; transition: all 0.3s; }
        .topbar { background-color: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        #my_camera { width: 100% !important; max-width: 100% !important; height: auto !important; border-radius: 10px; overflow: hidden; margin: 0 auto; border: 4px solid #0d6efd; box-shadow: 0 10px 20px rgba(0,0,0,0.15); background: transparent; }
        #my_camera video { width: 100% !important; max-width: 100% !important; height: auto !important; object-fit: cover; border-radius: 10px; }
        .img-preview { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; border: 1px solid #ddd; }
        .table-responsive { overflow-x: auto; }
        @media (max-width: 768px) { #sidebar-wrapper { margin-left: -260px; position: fixed; top: 0; left: 0; bottom: 0; height: 100vh; z-index: 9999; } #wrapper.toggled #sidebar-wrapper { margin-left: 0; } }
        @media print { #sidebar-wrapper, .topbar, .camera-section, .btn-print, .btn-excel, .dataTables_filter, .dataTables_length, .dataTables_info, .dataTables_paginate { display: none !important; } #page-content-wrapper { width: 100%; margin: 0; padding: 0; min-width: auto; } .card { box-shadow: none !important; border: none !important; } body { background-color: #fff; overflow: visible; font-size: 11pt; } .d-print-flex { display: flex !important; } .d-print-block { display: block !important; } @page { size: portrait; margin: 1cm; } table { width: 100% !important; } .table-bordered th, .table-bordered td { border-color: #000 !important; } .badge { border: 1px solid #000; color: #000 !important; background: transparent !important; } .img-preview { display: none !important; } }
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
                <a href="penilaian_siswa.php" class="list-group-item"><i class="fas fa-star"></i> Penilaian Siswa</a>
                <small class="text-uppercase px-4 pb-2 pt-4 text-white-50" style="font-size: 0.75rem;">Aktivitas Mandiri</small>
                <a href="absensi.php" class="list-group-item active"><i class="fas fa-camera"></i> Absen Kehadiran</a>
                <a href="jurnal.php" class="list-group-item"><i class="fas fa-book-open"></i> Jurnal Mengajar</a>
                <a href="profil.php" class="list-group-item"><i class="fas fa-user-edit"></i> Edit Profil</a>
                <div class="mt-4 px-4 pb-4"><a href="../logout.php" class="btn btn-danger w-100" style="border-radius: 8px;"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></div>
            </div>
        </div>

        <div id="page-content-wrapper">
            <nav class="topbar d-flex justify-content-between align-items-center flex-wrap sticky-top">
                <div class="d-flex align-items-center mb-2 mb-md-0">
                    <button class="btn-toggle me-3" id="menu-toggle"><i class="fas fa-bars"></i></button>
                    <span class="fw-bold text-dark d-none d-sm-inline"><i class="fas fa-camera text-primary me-2"></i> Perekaman Kehadiran Guru</span>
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

                    <?php if (count($riwayat_absen) > 0 && $thn_id > 0): ?>
                        <a href="export_absensi_guru.php" class="btn btn-sm btn-success rounded-pill px-3 shadow-sm me-1 btn-excel"><i class="fas fa-file-excel me-1"></i> Excel</a>
                        <button onclick="cetakLaporanPDF()" class="btn btn-sm btn-outline-dark rounded-pill px-3 shadow-sm btn-print"><i class="fas fa-print me-1"></i> PDF</button>
                    <?php endif; ?>
                </div>
            </nav>

            <div class="container-fluid px-4 py-4 mb-5">
                <div class="row justify-content-center camera-section">
                    <div class="col-md-12 col-lg-8">
                        <div id="lokasi-status" class="alert alert-warning text-center fw-bold shadow-sm rounded-4 mb-4">
                            <i class="fas fa-spinner fa-spin me-2"></i> Sistem sedang mendeteksi lokasi GPS Anda...
                        </div>

                        <?php if($thn_id == 0): ?>
                            <div class="alert alert-danger rounded-4 shadow-sm mb-4"><i class="fas fa-ban me-2"></i>Tahun Pelajaran belum diset. Hubungi Admin.</div>
                        <?php else: ?>
                        
                        <div class="card shadow-sm border-0 mb-4 text-center p-4 bg-white" style="border-radius: 15px;">
                            <h4 class="fw-bold text-dark mb-3"><i class="fas fa-camera text-primary"></i> Absensi Wajah & Lokasi</h4>
                            <p class="text-muted small mb-4">Pastikan wajah Anda terlihat jelas di dalam bingkai.</p>
                            
                            <div id="my_camera" class="mb-3"></div>
                            <input type="hidden" id="latitude">
                            <input type="hidden" id="longitude">

                            <div class="d-grid gap-3 d-md-flex justify-content-md-center mt-3">
                                <button class="btn btn-success btn-lg px-4 rounded-pill shadow-sm fw-bold" id="btnHadir" onclick="prosesAbsen()" <?= $attr_hadir; ?> disabled>
                                    <i class="fas fa-sign-in-alt me-1"></i> Absen Hadir
                                </button>
                                <button class="btn btn-danger btn-lg px-4 rounded-pill shadow-sm fw-bold" id="btnPulang" onclick="prosesAbsen()" <?= $attr_pulang; ?> disabled>
                                    <i class="fas fa-sign-out-alt me-1"></i> Absen Pulang
                                </button>
                            </div>
                            
                            <?php if($attr_hadir == 'disabled' && $attr_pulang == 'disabled'): ?>
                                <div class="alert alert-success mt-4 mb-0 fw-bold rounded-pill border-0 shadow-sm" style="background-color: #d1e7dd;">
                                    <i class="fas fa-check-circle me-1"></i> Anda sudah menyelesaikan absen Hadir dan Pulang hari ini.
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if($thn_id != 0): ?>
                <h5 class="fw-bold text-dark mt-4 mb-3 camera-section"><i class="fas fa-history text-secondary me-2"></i> Riwayat Absensi Anda</h5>
                <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
                    <div class="card-body p-3 bg-white">
                        <div class="table-responsive">
                            <table id="tableRiwayat" class="table table-striped table-bordered align-middle w-100 text-center">
                                <thead class="table-dark">
                                    <tr><th>Hari, Tanggal</th><th>Waktu Kehadiran</th><th>Waktu Kepulangan</th></tr>
                                </thead>
                                <tbody>
                                    <?php if(count($riwayat_absen) > 0): ?>
                                        <?php foreach($riwayat_absen as $row): 
                                            $hari_row = $hari_indo[date('l', strtotime($row['tanggal']))];
                                            $tgl_row = date('d-m-Y', strtotime($row['tanggal']));
                                            $waktu_h = !empty($row['waktu_hadir']) ? $row['waktu_hadir'] . " WITA" : "-";
                                            $waktu_p = !empty($row['waktu_pulang']) ? $row['waktu_pulang'] . " WITA" : "Belum Pulang";
                                        ?>
                                        <tr>
                                            <td><b><?= $hari_row ?></b>, <?= $tgl_row ?></td>
                                            <td>
                                                <span class="badge bg-success mb-1"><i class="fas fa-sign-in-alt"></i> <?= $waktu_h ?></span><br>
                                                <?php if(!empty($row['foto_hadir']) && file_exists('../uploads/absensi/' . $row['foto_hadir'])): ?>
                                                    <img src="../uploads/absensi/<?= $row['foto_hadir'] ?>" class="img-preview mt-1 exclude-export" alt="Hadir">
                                                <?php elseif(!empty($row['foto_hadir'])): ?>
                                                    <img src="../admin/proxy_foto.php?id=<?= $row['foto_hadir'] ?>" class="img-preview mt-1 exclude-export" alt="Legacy Drive">
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if(!empty($row['waktu_pulang'])): ?>
                                                    <span class="badge bg-danger mb-1"><i class="fas fa-sign-out-alt"></i> <?= $waktu_p ?></span><br>
                                                    <?php if(!empty($row['foto_pulang']) && file_exists('../uploads/absensi/' . $row['foto_pulang'])): ?>
                                                        <img src="../uploads/absensi/<?= $row['foto_pulang'] ?>" class="img-preview mt-1 exclude-export" alt="Pulang">
                                                    <?php elseif(!empty($row['foto_pulang'])): ?>
                                                        <img src="../admin/proxy_foto.php?id=<?= $row['foto_pulang'] ?>" class="img-preview mt-1 exclude-export" alt="Legacy Drive">
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark"><i class="fas fa-clock"></i> Belum Pulang</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/webcamjs/1.0.26/webcam.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) {
            e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled");
        });

        function cetakLaporanPDF() {
            let table = $('#tableRiwayat').DataTable();
            let originalLength = table.page.len();
            table.page.len(-1).draw(); 
            window.print();
            table.page.len(originalLength).draw(); 
        }

        $(document).ready(function() {
            $('#tableRiwayat').DataTable({
                "language": { "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json" },
                "order": [], "pageLength": 10
            });
        });

        Webcam.set({ width: 320, height: 240, dest_width: 320, dest_height: 240, image_format: 'jpeg', jpeg_quality: 90 });
        Webcam.attach('#my_camera');

        const statusLokasiAbsen = '<?= $status_lokasi_absen; ?>';
        const schoolLat = <?= $pengaturan['latitude'] ?? 0; ?>;
        const schoolLng = <?= $pengaturan['longitude'] ?? 0; ?>;
        const radiusLimit = <?= $pengaturan['radius'] ?? 0; ?>;
        const btnHadir = document.getElementById('btnHadir');
        const btnPulang = document.getElementById('btnPulang');
        const lokasiStatus = document.getElementById('lokasi-status');
        
        function tanganiErrorGPS(error) {
            let pesanPeringatan = "Terjadi kesalahan sistem GPS.";
            if(lokasiStatus){
                lokasiStatus.className = 'alert alert-danger text-center shadow-sm rounded-4 mb-4';
                lokasiStatus.innerHTML = '<i class="fas fa-exclamation-triangle fa-2x mb-2 text-danger"></i><br><span class="fw-bold fs-6">' + pesanPeringatan + '</span>';
            }
        }

        function mintaLokasi(gunakanAkurasiTinggi) {
            const opsi = { enableHighAccuracy: gunakanAkurasiTinggi, timeout: gunakanAkurasiTinggi ? 15000 : 20000, maximumAge: 0 };
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    if(!lokasiStatus) return;
                    const userLat = position.coords.latitude; const userLng = position.coords.longitude;
                    document.getElementById('latitude').value = userLat; document.getElementById('longitude').value = userLng;
                    
                    if (statusLokasiAbsen === 'Aktif') {
                        const distance = getDistanceFromLatLonInM(schoolLat, schoolLng, userLat, userLng);
                        if (distance <= radiusLimit) {
                            lokasiStatus.className = 'alert alert-success text-center fw-bold shadow-sm rounded-4 mb-4';
                            lokasiStatus.innerHTML = '<i class="fas fa-check-circle fa-lg me-2"></i> Lokasi Terverifikasi! Anda di area sekolah.';
                            <?php if(empty($attr_hadir)): ?> if(btnHadir) btnHadir.disabled = false; <?php endif; ?>
                            <?php if(empty($attr_pulang)): ?> if(btnPulang) btnPulang.disabled = false; <?php endif; ?>
                        } else {
                            lokasiStatus.className = 'alert alert-danger text-center fw-bold shadow-sm rounded-4 mb-4';
                            lokasiStatus.innerHTML = '<i class="fas fa-times-circle fa-lg me-2"></i> Di luar radius sekolah (' + Math.round(distance) + ' m). Tidak bisa absen!';
                        }
                    } else {
                        lokasiStatus.className = 'alert alert-info text-center fw-bold shadow-sm rounded-4 mb-4';
                        lokasiStatus.innerHTML = '<i class="fas fa-info-circle fa-lg me-2"></i> Mode Bebas Lokasi aktif. GPS terekam.';
                        <?php if(empty($attr_hadir)): ?> if(btnHadir) btnHadir.disabled = false; <?php endif; ?>
                        <?php if(empty($attr_pulang)): ?> if(btnPulang) btnPulang.disabled = false; <?php endif; ?>
                    }
                },
                function(error) { tanganiErrorGPS(error); }, opsi
            );
        }

        if (navigator.geolocation) { mintaLokasi(true); } else { if(lokasiStatus) lokasiStatus.innerHTML = 'Browser tidak mendukung GPS.'; }

        function getDistanceFromLatLonInM(lat1, lon1, lat2, lon2) {
            var R = 6371; var dLat = deg2rad(lat2-lat1); var dLon = deg2rad(lon2-lon1); 
            var a = Math.sin(dLat/2) * Math.sin(dLat/2) + Math.cos(deg2rad(lat1)) * Math.cos(deg2rad(lat2)) * Math.sin(dLon/2) * Math.sin(dLon/2); 
            return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a))) * 1000; 
        }
        function deg2rad(deg) { return deg * (Math.PI/180) }

        function prosesAbsen() {
            let lat = document.getElementById('latitude').value;
            let lng = document.getElementById('longitude').value;
            if (!lat || !lng) { Swal.fire('GPS Belum Terkunci', 'Pastikan GPS hidup dan refresh halaman.', 'warning'); return; }

            Swal.fire({ title: 'Memproses Absensi...', html: 'Menyimpan foto ke server lokal. Mohon tunggu.', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

            Webcam.snap(function(data_uri) {
                $.ajax({
                    url: '', // POST KE FILE INI SENDIRI (Self-Processing)
                    type: 'POST',
                    data: { foto: data_uri, latitude: lat, longitude: lng },
                    success: function(response) {
                        try {
                            if (response.status === 'success') { 
                                Swal.fire({ icon: 'success', title: 'Berhasil!', text: response.message }).then(() => { window.location.reload(); }); 
                            } else { 
                                Swal.fire('Gagal!', response.message, 'error'); 
                            }
                        } catch (e) { Swal.fire('Error Sistem', 'Respon tidak valid.', 'error'); }
                    },
                    error: function() { Swal.fire('Error Jaringan', 'Gagal terhubung ke server.', 'error'); }
                });
            });
        }
    </script>
</body>
</html>