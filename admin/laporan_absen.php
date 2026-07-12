<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php"); exit;
}

$thn_id = $_SESSION['thn_id'] ?? 0;
$thn_nama = $_SESSION['thn_nama'] ?? '';
$thn_semester = $_SESSION['thn_semester'] ?? '';

try {
    $stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1");
    $app = $stmtApp->fetch();
    $nama_aplikasi = !empty($app['nama_aplikasi']) ? $app['nama_aplikasi'] : 'Smart 4G';
} catch (PDOException $e) { $nama_aplikasi = 'Smart 4G'; }

$stmtAllThn = $conn->query("SELECT * FROM tahun_pelajaran ORDER BY nama_tahun DESC, semester DESC");
$semua_tahun = $stmtAllThn->fetchAll(PDO::FETCH_ASSOC);

// =========================================================
// 1. PROSES HAPUS ABSENSI
// =========================================================
if (isset($_GET['hapus_absen'])) {
    $id_hapus = $_GET['hapus_absen'];
    
    $stmtCekFoto = $conn->prepare("SELECT foto_hadir, foto_pulang FROM absensi WHERE id = ?");
    $stmtCekFoto->execute([$id_hapus]);
    $foto_data = $stmtCekFoto->fetch();

    if ($foto_data) {
        $dir_upload = '../uploads/absensi/';
        if (!empty($foto_data['foto_hadir']) && file_exists($dir_upload . $foto_data['foto_hadir'])) { @unlink($dir_upload . $foto_data['foto_hadir']); }
        if (!empty($foto_data['foto_pulang']) && file_exists($dir_upload . $foto_data['foto_pulang'])) { @unlink($dir_upload . $foto_data['foto_pulang']); }
    }

    $stmt = $conn->prepare("DELETE FROM absensi WHERE id = ?");
    if($stmt->execute([$id_hapus])) {
        $_SESSION['pesan'] = "<div class='alert alert-success border-0 shadow-sm'><i class='fas fa-check-circle me-2'></i> Data absensi dan foto terkait berhasil dihapus permanen.</div>";
    }
    
    $params = $_GET; unset($params['hapus_absen']);
    header("Location: laporan_absen.php" . (!empty($params) ? "?" . http_build_query($params) : "")); exit;
}

// =========================================================
// 2. PROSES EDIT ABSENSI
// =========================================================
if (isset($_POST['simpan_edit_absen'])) {
    $id_edit = $_POST['id_absen'];
    $waktu_hadir = $_POST['waktu_hadir'];
    $waktu_pulang = !empty($_POST['waktu_pulang']) ? $_POST['waktu_pulang'] : null;

    $stmt = $conn->prepare("UPDATE absensi SET waktu_hadir = ?, waktu_pulang = ? WHERE id = ?");
    if($stmt->execute([$waktu_hadir, $waktu_pulang, $id_edit])) {
        $_SESSION['pesan'] = "<div class='alert alert-success border-0 shadow-sm'><i class='fas fa-check-circle me-2'></i> Data waktu absensi berhasil diperbarui.</div>";
    }
    
    header("Location: laporan_absen.php" . (!empty($_GET) ? "?" . http_build_query($_GET) : "")); exit;
}

// =========================================================
// 3. PROSES TAMBAH ABSEN MANUAL (DINAS LUAR, SAKIT, IZIN, ALPA)
// =========================================================
if (isset($_POST['tambah_absen_manual'])) {
    $guru_id = $_POST['guru_id'];
    $tanggal = $_POST['tanggal'];
    $status = $_POST['status'];
    $keterangan = $_POST['keterangan'];
    
    // Set waktu jika Hadir / Dinas Luar
    $waktu_hadir = ($status == 'Hadir' || $status == 'Dinas Luar') ? (!empty($_POST['waktu_hadir']) ? $_POST['waktu_hadir'] : date('H:i:s')) : null;
    $waktu_pulang = ($status == 'Hadir' || $status == 'Dinas Luar') ? (!empty($_POST['waktu_pulang']) ? $_POST['waktu_pulang'] : null) : null;

    // Cek duplikasi
    $stmtCek = $conn->prepare("SELECT id FROM absensi WHERE guru_id = ? AND tanggal = ? AND tahun_pelajaran_id = ?");
    $stmtCek->execute([$guru_id, $tanggal, $thn_id]);
    
    if ($stmtCek->rowCount() > 0) {
        $_SESSION['pesan'] = "<div class='alert alert-danger border-0 shadow-sm'><i class='fas fa-times-circle me-2'></i> Gagal! Data absensi untuk guru tersebut pada tanggal " . date('d-m-Y', strtotime($tanggal)) . " sudah ada!</div>";
    } else {
        // Cek kompatibilitas kolom status di DB dengan try-catch agar tidak error fatal jika kolom belum dibuat
        try {
            $stmtInsert = $conn->prepare("INSERT INTO absensi (guru_id, tahun_pelajaran_id, tanggal, waktu_hadir, waktu_pulang, status, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmtInsert->execute([$guru_id, $thn_id, $tanggal, $waktu_hadir, $waktu_pulang, $status, $keterangan]);
            $_SESSION['pesan'] = "<div class='alert alert-success border-0 shadow-sm'><i class='fas fa-check-circle me-2'></i> Data Absensi ($status) berhasil ditambahkan.</div>";
        } catch (PDOException $e) {
            $_SESSION['pesan'] = "<div class='alert alert-danger border-0 shadow-sm'><i class='fas fa-exclamation-triangle me-2'></i> Gagal: Anda belum menambahkan kolom status di database (Tahap 1)!</div>";
        }
    }
    header("Location: laporan_absen.php" . (!empty($_GET) ? "?" . http_build_query($_GET) : "")); exit;
}

// =========================================================
// FILTER, SORTING & PAGINATION
// =========================================================
$filter_mulai  = isset($_GET['mulai']) ? $_GET['mulai'] : date('Y-m-01');
$filter_sampai = isset($_GET['sampai']) ? $_GET['sampai'] : date('Y-m-t');
$filter_nama   = isset($_GET['nama']) ? trim($_GET['nama']) : '';
$sort          = isset($_GET['sort']) ? $_GET['sort'] : 'tanggal_desc';

// Konfigurasi Pagination
$limit = 15; // Menampilkan 15 data per halaman
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Menyiapkan Query Base
$sql_select = "SELECT a.*, g.nama_lengkap, g.nip FROM absensi a JOIN guru g ON a.guru_id = g.id WHERE a.tahun_pelajaran_id = :thn_id ";
$sql_count = "SELECT COUNT(*) FROM absensi a JOIN guru g ON a.guru_id = g.id WHERE a.tahun_pelajaran_id = :thn_id ";
$params = [':thn_id' => $thn_id];

if (!empty($filter_mulai) && !empty($filter_sampai)) {
    $condition = " AND a.tanggal BETWEEN :mulai AND :sampai";
    $sql_select .= $condition; $sql_count .= $condition;
    $params[':mulai'] = $filter_mulai; $params[':sampai'] = $filter_sampai;
}
if (!empty($filter_nama)) {
    $condition = " AND g.nama_lengkap LIKE :nama";
    $sql_select .= $condition; $sql_count .= $condition;
    $params[':nama'] = "%$filter_nama%";
}

// 1. Eksekusi Total Data untuk Pagination
$total_data = 0; $total_pages = 1;
if ($thn_id > 0) {
    $stmtCount = $conn->prepare($sql_count);
    $stmtCount->execute($params);
    $total_data = $stmtCount->fetchColumn();
    $total_pages = ceil($total_data / $limit);
}

// 2. Terapkan Sorting
if ($sort == 'tanggal_asc') { $sql_select .= " ORDER BY a.tanggal ASC, a.waktu_hadir ASC"; }
elseif ($sort == 'nama_asc') { $sql_select .= " ORDER BY g.nama_lengkap ASC, a.tanggal DESC"; }
elseif ($sort == 'nama_desc') { $sql_select .= " ORDER BY g.nama_lengkap DESC, a.tanggal DESC"; }
else { $sql_select .= " ORDER BY a.tanggal DESC, a.waktu_hadir DESC"; }

// 3. Eksekusi Data Terbatas (LIMIT)
$sql_select .= " LIMIT $offset, $limit";
$data_absen = [];
if ($thn_id > 0) {
    $stmt = $conn->prepare($sql_select);
    $stmt->execute($params);
    $data_absen = $stmt->fetchAll();
}

// Daftar Guru untuk Dropdown Modal Tambah Absen
$stmtDaftarGuru = $conn->query("SELECT id, nama_lengkap FROM guru ORDER BY nama_lengkap ASC");
$daftar_guru = $stmtDaftarGuru->fetchAll(PDO::FETCH_ASSOC);

// Buang parameter 'page' untuk URL Export, agar Excel mengambil semua data
$params_export = $_GET; unset($params_export['page']);
$query_string = http_build_query($params_export);
$url_pdf = "cetak_absen.php?" . $query_string;
$url_excel = "export_excel_absen.php?" . $query_string;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Absensi - <?= htmlspecialchars($nama_aplikasi); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background-color: #f4f7f6; overflow-x: hidden; }
        #wrapper { display: flex; width: 100%; align-items: stretch; }
        
        #sidebar-wrapper { 
            min-width: 260px; max-width: 260px; background: #0A2647; 
            background: linear-gradient(180deg, #0A2647 0%, #144272 100%); 
            color: #fff; min-height: 100vh; transition: all 0.3s ease-in-out; 
            box-shadow: 4px 0 10px rgba(0,0,0,0.1); z-index: 1000; overflow-y: auto; overflow-x: hidden;
        }
        #sidebar-wrapper::-webkit-scrollbar { width: 5px; }
        #sidebar-wrapper::-webkit-scrollbar-track { background: transparent; }
        #sidebar-wrapper::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.2); border-radius: 10px; }
        
        .sidebar-heading { padding: 1.5rem 1.25rem; font-size: 1.5rem; font-weight: 700; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; }
        .list-group-item { background-color: transparent; color: rgba(255, 255, 255, 0.7); border: none; padding: 15px 25px; font-size: 1.05rem; font-weight: 500; transition: all 0.2s ease; display: block; text-decoration: none; }
        .list-group-item i { width: 25px; font-size: 1.1rem; margin-right: 10px; }
        .list-group-item:hover, .list-group-item.active { color: #fff; background-color: rgba(255, 255, 255, 0.15); border-left: 4px solid #60a5fa; padding-left: 21px; }
        
        #page-content-wrapper { width: 100%; transition: all 0.3s ease-in-out; overflow: hidden; }
        .topbar { background-color: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        
        @media (max-width: 768px) { #sidebar-wrapper { margin-left: -260px; position: fixed; top: 0; left: 0; bottom: 0; height: 100vh; z-index: 9999; } #wrapper.toggled #sidebar-wrapper { margin-left: 0; } }
        
        .card-table { border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.03); border-radius: 15px; overflow: hidden; }
        .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; padding-bottom: 10px; }
        .table th, .table td { white-space: nowrap !important; font-size: 0.95rem; vertical-align: middle; }
        .img-preview { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; border: 2px solid #e2e8f0; cursor: pointer; transition: 0.3s ease; margin-top: 5px; }
        .status-badge { font-size: 0.85rem; padding: 0.4em 0.8em; }
    </style>
</head>
<body>
    <div id="wrapper">
        <div id="sidebar-wrapper">
            <div class="sidebar-heading">
                <img src="../logo.png?v=<?= time() ?>" alt="Logo" width="35" height="35" class="me-2 rounded bg-white p-1" onerror="this.outerHTML='<i class=\'fas fa-school\'></i>'">
                <span style="font-size: 1.1rem; white-space: normal; word-break: break-word; line-height: 1.2; flex: 1;"><?= htmlspecialchars($nama_aplikasi); ?></span>
            </div>
            <div class="list-group list-group-flush mt-3">
                <small class="text-uppercase px-4 pb-2 text-white-50" style="font-size: 0.75rem;">Menu Utama</small>
                <a href="dashboard.php" class="list-group-item"><i class="fas fa-home"></i> Dashboard</a>
                <a href="tahun_pelajaran.php" class="list-group-item"><i class="fas fa-calendar-check"></i> Tahun Pelajaran</a>
                <a href="kelola_guru.php" class="list-group-item"><i class="fas fa-users"></i> Data Guru</a>
                <a href="kelola_kelas.php" class="list-group-item"><i class="fas fa-layer-group"></i> Data Kelas</a>
                <a href="kelola_siswa.php" class="list-group-item"><i class="fas fa-user-graduate"></i> Data Siswa</a>
                
                <small class="text-uppercase px-4 pb-2 pt-4 text-white-50" style="font-size: 0.75rem;">Manajemen Laporan</small>
                <a href="laporan_absen.php" class="list-group-item active"><i class="fas fa-clipboard-check"></i> Laporan Absensi</a>
                <a href="laporan_jurnal.php" class="list-group-item"><i class="fas fa-book-open"></i> Laporan Jurnal</a>
                <a href="rekap_kompleks.php" class="list-group-item"><i class="fas fa-chart-line"></i> Rekap Semester/Bulan</a>
                <a href="rekap_aktivitas_guru.php" class="list-group-item"><i class="fas fa-tasks"></i> Aktivitas KBM Guru</a>

                <small class="text-uppercase px-4 pb-2 pt-4 text-white-50" style="font-size: 0.75rem;">Pengaturan Akun</small>
                <a href="pengaturan.php" class="list-group-item"><i class="fas fa-map-marked-alt"></i> Pengaturan Sistem</a>
                <a href="edit_profil.php" class="list-group-item"><i class="fas fa-user-cog"></i> Edit Profil & Logo</a>
                <div class="mt-4 px-4 pb-4"><a href="../logout.php" class="btn btn-danger w-100" style="border-radius: 8px;"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></div>
            </div>
        </div>

        <div id="page-content-wrapper">
            <nav class="topbar d-flex justify-content-between align-items-center flex-wrap sticky-top">
                <div class="d-flex align-items-center mb-2 mb-md-0">
                    <button class="btn-toggle me-3" id="menu-toggle"><i class="fas fa-bars"></i></button>
                    <span class="fw-bold text-dark d-none d-sm-inline"><i class="fas fa-clipboard-check text-primary me-2"></i> Laporan Absensi Guru</span>
                </div>
                <div class="d-flex align-items-center flex-wrap">
                    <form method="POST" action="" class="mb-0 m-0">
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
                </div>
            </nav>

            <div class="container-fluid px-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <h3 class="fw-bold mb-0 mt-2" style="color: #0A2647;">Daftar Rekam Kehadiran</h3>
                    <div class="mt-2">
                        <button class="btn btn-primary rounded-pill px-4 shadow-sm me-2" data-bs-toggle="modal" data-bs-target="#modalTambahAbsen">
                            <i class="fas fa-plus-circle me-2"></i>Tambah Absen
                        </button>
                        <a href="<?= $url_pdf ?>" target="_blank" class="btn btn-danger rounded-pill px-4 shadow-sm me-2"><i class="fas fa-file-pdf me-2"></i>Cetak PDF Resmi</a>
                        <a href="<?= $url_excel ?>" class="btn btn-success rounded-pill px-4 shadow-sm"><i class="fas fa-file-excel me-2"></i>Export Excel</a>
                    </div>
                </div>

                <?php if (isset($_SESSION['pesan'])): ?>
                    <?= $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
                <?php endif; ?>

                <?php if($thn_id == 0): ?>
                    <div class="alert alert-danger rounded-4 shadow-sm mb-4"><i class="fas fa-ban me-2"></i>Tahun Pelajaran belum diset.</div>
                <?php else: ?>
                
                <div class="card card-table mb-4 p-3 bg-white shadow-sm">
                    <form method="GET" action="" class="row g-3 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-muted small">Dari Tanggal</label>
                            <input type="date" name="mulai" class="form-control" value="<?= htmlspecialchars($filter_mulai); ?>" style="border-radius: 8px;" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-muted small">Sampai Tanggal</label>
                            <input type="date" name="sampai" class="form-control" value="<?= htmlspecialchars($filter_sampai); ?>" style="border-radius: 8px;" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted small">Cari Nama Guru</label>
                            <input type="text" name="nama" class="form-control" placeholder="Ketik nama..." value="<?= htmlspecialchars($filter_nama); ?>" style="border-radius: 8px;">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted small">Urutkan Berdasarkan</label>
                            <select name="sort" class="form-select" style="border-radius: 8px;">
                                <option value="tanggal_desc" <?= $sort == 'tanggal_desc' ? 'selected' : '' ?>>Tanggal Terbaru (Z-A)</option>
                                <option value="tanggal_asc" <?= $sort == 'tanggal_asc' ? 'selected' : '' ?>>Tanggal Terlama (A-Z)</option>
                                <option value="nama_asc" <?= $sort == 'nama_asc' ? 'selected' : '' ?>>Nama Guru (A-Z)</option>
                                <option value="nama_desc" <?= $sort == 'nama_desc' ? 'selected' : '' ?>>Nama Guru (Z-A)</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-primary rounded-3 shadow-sm" style="background: linear-gradient(135deg, #0A2647, #144272); border: none;"><i class="fas fa-filter me-1"></i> Filter</button>
                        </div>
                    </form>
                </div>

                <div class="card card-table">
                    <div class="card-body p-0">
                        <div class="table-responsive px-3 pb-3 pt-2">
                            <table class="table table-hover align-middle mb-0 text-nowrap">
                                <thead style="background-color: #f8f9fa; border-bottom: 2px solid #e2e8f0;">
                                    <tr class="text-center text-muted">
                                        <th class="py-3">No</th><th class="py-3">Hari, Tanggal</th><th class="py-3 text-start">Nama Guru</th>
                                        <th class="py-3">Status & Waktu Hadir</th><th class="py-3">Waktu Pulang</th><th class="py-3">Maps</th>
                                        <th class="py-3">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($data_absen) > 0): ?>
                                        <?php 
                                        $no = $offset + 1; 
                                        $hari_indo = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
                                        foreach ($data_absen as $absen): 
                                            $hari = $hari_indo[date('l', strtotime($absen['tanggal']))];
                                            $status_absen = isset($absen['status']) && $absen['status'] != '' ? $absen['status'] : 'Hadir';
                                            $keterangan = isset($absen['keterangan']) ? $absen['keterangan'] : '';
                                        ?>
                                        <tr>
                                            <td class="text-center fw-bold text-muted"><?= $no++; ?></td>
                                            <td class="text-center fw-semibold text-dark"><?= $hari ?>, <?= date('d-m-Y', strtotime($absen['tanggal'])); ?></td>
                                            <td><b style="color: #144272;"><?= htmlspecialchars($absen['nama_lengkap']); ?></b><br><small class="text-muted"><i class="fas fa-id-badge me-1"></i> <?= htmlspecialchars($absen['nip']); ?></small></td>
                                            
                                            <td class="text-center">
                                                <?php if($status_absen == 'Hadir' || $status_absen == 'Dinas Luar'): ?>
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success px-3 py-2 rounded-pill mb-1"><i class="fas fa-sign-in-alt me-1"></i> <?= $absen['waktu_hadir'] ?: 'Tanpa Waktu'; ?></span><br>
                                                    
                                                    <?php if($status_absen == 'Dinas Luar'): ?>
                                                        <span class="badge bg-info text-dark mt-1 status-badge"><i class="fas fa-briefcase me-1"></i> Dinas Luar</span>
                                                        <?php if($keterangan): ?><div class="small text-muted mt-1 fst-italic">"<?= htmlspecialchars($keterangan) ?>"</div><?php endif; ?>
                                                    <?php else: ?>
                                                        <?php if(!empty($absen['foto_hadir']) && file_exists('../uploads/absensi/' . $absen['foto_hadir'])): ?>
                                                            <img src="../uploads/absensi/<?= $absen['foto_hadir']; ?>" class="img-preview shadow-sm" data-bs-toggle="modal" data-bs-target="#fotoModal" onclick="tampilkanFoto('../uploads/absensi/<?= $absen['foto_hadir']; ?>', 'Hadir: <?= htmlspecialchars($absen['nama_lengkap'], ENT_QUOTES); ?>')">
                                                        <?php elseif(!empty($absen['foto_hadir'])): ?>
                                                            <img src="proxy_foto.php?id=<?= $absen['foto_hadir']; ?>" class="img-preview shadow-sm" data-bs-toggle="modal" data-bs-target="#fotoModal" onclick="tampilkanFoto('proxy_foto.php?id=<?= $absen['foto_hadir']; ?>', 'Hadir: <?= htmlspecialchars($absen['nama_lengkap'], ENT_QUOTES); ?>')">
                                                        <?php else: ?>
                                                            <small class="text-muted d-block mt-2">Tanpa foto</small>
                                                        <?php endif; ?>
                                                    <?php endif; ?>

                                                <?php else: ?>
                                                    <?php 
                                                        $badge_color = ($status_absen == 'Sakit') ? 'bg-warning text-dark' : (($status_absen == 'Izin') ? 'bg-primary' : 'bg-danger');
                                                    ?>
                                                    <span class="badge <?= $badge_color ?> rounded-pill fs-6 px-3 py-2 mb-1"><?= strtoupper($status_absen) ?></span>
                                                    <?php if($keterangan): ?><div class="small text-muted mt-1 fst-italic">"<?= htmlspecialchars($keterangan) ?>"</div><?php endif; ?>
                                                <?php endif; ?>
                                            </td>

                                            <td class="text-center">
                                                <?php if($status_absen == 'Hadir' || $status_absen == 'Dinas Luar'): ?>
                                                    <?php if ($absen['waktu_pulang']): ?>
                                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger px-3 py-2 rounded-pill mb-1"><i class="fas fa-sign-out-alt me-1"></i> <?= $absen['waktu_pulang']; ?></span><br>
                                                        <?php if($status_absen == 'Dinas Luar'): ?>
                                                            <small class="text-muted d-block mt-2">Dinas Luar</small>
                                                        <?php else: ?>
                                                            <?php if(!empty($absen['foto_pulang']) && file_exists('../uploads/absensi/' . $absen['foto_pulang'])): ?>
                                                                <img src="../uploads/absensi/<?= $absen['foto_pulang']; ?>" class="img-preview shadow-sm" data-bs-toggle="modal" data-bs-target="#fotoModal" onclick="tampilkanFoto('../uploads/absensi/<?= $absen['foto_pulang']; ?>', 'Pulang: <?= htmlspecialchars($absen['nama_lengkap'], ENT_QUOTES); ?>')">
                                                            <?php elseif(!empty($absen['foto_pulang'])): ?>
                                                                <img src="proxy_foto.php?id=<?= $absen['foto_pulang']; ?>" class="img-preview shadow-sm" data-bs-toggle="modal" data-bs-target="#fotoModal" onclick="tampilkanFoto('proxy_foto.php?id=<?= $absen['foto_pulang']; ?>', 'Pulang: <?= htmlspecialchars($absen['nama_lengkap'], ENT_QUOTES); ?>')">
                                                            <?php else: ?>
                                                                <small class="text-muted d-block mt-2">Tanpa foto</small>
                                                            <?php endif; ?>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning text-dark px-3 py-2 rounded-pill"><i class="fas fa-clock me-1"></i> Belum Pulang</span>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            
                                            <td class="text-center">
                                                <?php if($status_absen == 'Hadir' && !empty($absen['lat_hadir']) && !empty($absen['lng_hadir'])): ?>
                                                    <a href="https://www.google.com/maps?q=<?= $absen['lat_hadir']; ?>,<?= $absen['lng_hadir']; ?>" target="_blank" class="btn btn-sm btn-outline-info rounded-pill px-3 shadow-sm">
                                                        <i class="fas fa-map-marker-alt"></i> Lokasi
                                                    </a>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary rounded-pill px-3 py-2"><i class="fas fa-info-circle"></i> Tanpa Lokasi</span>
                                                <?php endif; ?>
                                            </td>
                                            
                                            <td class="text-center">
                                                <?php if($status_absen == 'Hadir' || $status_absen == 'Dinas Luar'): ?>
                                                    <button class="btn btn-sm btn-warning rounded-pill px-3 btn-edit-absen shadow-sm" data-bs-toggle="modal" data-bs-target="#modalEditAbsen" data-id="<?= $absen['id']; ?>" data-nama="<?= htmlspecialchars($absen['nama_lengkap'], ENT_QUOTES); ?>" data-tanggal="<?= date('d-m-Y', strtotime($absen['tanggal'])); ?>" data-hadir="<?= $absen['waktu_hadir']; ?>" data-pulang="<?= $absen['waktu_pulang']; ?>">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </button><br>
                                                <?php endif; ?>
                                                <a href="?hapus_absen=<?= $absen['id']; ?>&<?= http_build_query($_GET); ?>" class="btn btn-sm btn-danger rounded-pill px-3 mt-1 shadow-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus data absensi <?= htmlspecialchars($absen['nama_lengkap'], ENT_QUOTES); ?> tanggal <?= date('d-m-Y', strtotime($absen['tanggal'])); ?>?')">
                                                    <i class="fas fa-trash"></i> Hapus
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="7" class="text-center text-danger fw-bold py-5">Tidak ada data absensi untuk filter ini.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($total_pages > 0): ?>
                        <div class="d-flex justify-content-between align-items-center px-4 py-3 bg-light border-top">
                            <div class="text-muted small">
                                Menampilkan <?= ($total_data > 0) ? $offset + 1 : 0 ?> - <?= min($offset + $limit, $total_data) ?> dari <b><?= $total_data ?></b> data.
                            </div>
                            <nav>
                                <ul class="pagination pagination-sm mb-0 shadow-sm">
                                    <?php
                                    $params_pag = $_GET;
                                    // Tombol Prev
                                    if ($page > 1) {
                                        $params_pag['page'] = $page - 1;
                                        echo '<li class="page-item"><a class="page-link text-primary" href="?'.http_build_query($params_pag).'"><i class="fas fa-chevron-left"></i></a></li>';
                                    } else {
                                        echo '<li class="page-item disabled"><span class="page-link"><i class="fas fa-chevron-left"></i></span></li>';
                                    }

                                    // Nomor Halaman
                                    $start_page = max(1, $page - 2);
                                    $end_page = min($total_pages, $page + 2);
                                    for ($i = $start_page; $i <= $end_page; $i++) {
                                        $params_pag['page'] = $i;
                                        $active = ($i == $page) ? 'active bg-primary border-primary' : '';
                                        $text_color = ($i == $page) ? 'text-white' : 'text-primary';
                                        echo '<li class="page-item '.$active.'"><a class="page-link '.$text_color.'" href="?'.http_build_query($params_pag).'">'.$i.'</a></li>';
                                    }

                                    // Tombol Next
                                    if ($page < $total_pages) {
                                        $params_pag['page'] = $page + 1;
                                        echo '<li class="page-item"><a class="page-link text-primary" href="?'.http_build_query($params_pag).'"><i class="fas fa-chevron-right"></i></a></li>';
                                    } else {
                                        echo '<li class="page-item disabled"><span class="page-link"><i class="fas fa-chevron-right"></i></span></li>';
                                    }
                                    ?>
                                </ul>
                            </nav>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="modal fade" id="fotoModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content border-0 shadow-lg" style="border-radius: 15px;"><div class="modal-header text-white" style="background: linear-gradient(135deg, #0A2647 0%, #144272 100%); border-radius: 15px 15px 0 0;"><h5 class="modal-title fw-bold" id="fotoModalLabel"><i class="fas fa-camera me-2"></i> Preview Foto</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body text-center p-4 bg-light"><img id="gambarModal" src="" alt="Loading..." class="shadow-sm" style="width: 100%; height: auto; border-radius: 8px;"></div></div></div></div>

    <div class="modal fade" id="modalEditAbsen" tabindex="-1"><div class="modal-dialog"><div class="modal-content border-0 shadow-lg" style="border-radius: 15px;"><form method="POST" action=""><div class="modal-header text-white" style="background: linear-gradient(135deg, #ffc107 0%, #d39e00 100%); border-radius: 15px 15px 0 0;"><h5 class="modal-title fw-bold text-dark"><i class="fas fa-edit me-2"></i> Edit Waktu Absensi</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body p-4 bg-light"><input type="hidden" name="id_absen" id="edit_id_absen"><div class="mb-3"><label class="form-label fw-bold text-muted">Nama Guru & Tanggal</label><input type="text" id="edit_info_guru" class="form-control bg-white" readonly disabled></div><div class="mb-3"><label class="form-label fw-bold text-success"><i class="fas fa-sign-in-alt me-1"></i> Waktu Hadir (H:i:s)</label><input type="time" step="1" name="waktu_hadir" id="edit_waktu_hadir" class="form-control" required></div><div class="mb-3"><label class="form-label fw-bold text-danger"><i class="fas fa-sign-out-alt me-1"></i> Waktu Pulang (H:i:s)</label><input type="time" step="1" name="waktu_pulang" id="edit_waktu_pulang" class="form-control"><small class="text-muted">Kosongkan jika guru belum absen pulang.</small></div></div><div class="modal-footer bg-white" style="border-radius: 0 0 15px 15px;"><button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button><button type="submit" name="simpan_edit_absen" class="btn btn-warning rounded-pill px-4 fw-bold shadow-sm"><i class="fas fa-save me-2"></i> Simpan Perubahan</button></div></form></div></div></div>

    <div class="modal fade" id="modalTambahAbsen" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
                <form method="POST" action="">
                    <div class="modal-header text-white" style="background: linear-gradient(135deg, #0A2647 0%, #144272 100%); border-radius: 15px 15px 0 0;">
                        <h5 class="modal-title fw-bold"><i class="fas fa-user-check me-2"></i> Tambah Absen / Keterangan</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4 bg-light">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark">Nama Guru</label>
                            <select name="guru_id" class="form-select" required>
                                <option value="">-- Pilih Guru --</option>
                                <?php foreach($daftar_guru as $g): ?>
                                    <option value="<?= $g['id'] ?>"><?= htmlspecialchars($g['nama_lengkap']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark">Tanggal</label>
                            <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark">Status / Keterangan</label>
                            <select name="status" id="pilih_status" class="form-select" required>
                                <option value="Hadir">Hadir Biasa (Manual)</option>
                                <option value="Dinas Luar">Dinas Luar / Tugas Luar</option>
                                <option value="Sakit">Sakit</option>
                                <option value="Izin">Izin</option>
                                <option value="Alpa">Alpa / Tanpa Keterangan</option>
                            </select>
                        </div>
                        
                        <div id="div_waktu_manual">
                            <div class="mb-3">
                                <label class="form-label fw-bold text-success"><i class="fas fa-sign-in-alt me-1"></i> Waktu Hadir</label>
                                <input type="time" step="1" name="waktu_hadir" class="form-control" value="<?= date('H:i:s') ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold text-danger"><i class="fas fa-sign-out-alt me-1"></i> Waktu Pulang</label>
                                <input type="time" step="1" name="waktu_pulang" class="form-control">
                                <small class="text-muted">Opsional. Kosongkan jika belum pulang.</small>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark">Catatan / Detail Surat (Opsional)</label>
                            <textarea name="keterangan" class="form-control" rows="2" placeholder="Misal: Nomor surat tugas, sakit demam, dll"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-white" style="border-radius: 0 0 15px 15px;">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah_absen_manual" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm"><i class="fas fa-save me-2"></i> Simpan Absen</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) { e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled"); });
        function tampilkanFoto(urlFoto, judulFoto) { document.getElementById('gambarModal').src = urlFoto; document.getElementById('fotoModalLabel').innerText = judulFoto; }
        
        // Passing data ke modal edit
        $(document).on("click", ".btn-edit-absen", function () {
            $('#edit_id_absen').val($(this).data('id')); $('#edit_info_guru').val($(this).data('nama') + " (" + $(this).data('tanggal') + ")");
            $('#edit_waktu_hadir').val($(this).data('hadir')); $('#edit_waktu_pulang').val($(this).data('pulang'));
        });

        // Toggle Input Waktu di Modal Tambah Absen berdasarkan Status
        document.getElementById('pilih_status').addEventListener('change', function() {
            var status = this.value;
            var divWaktu = document.getElementById('div_waktu_manual');
            if(status === 'Hadir' || status === 'Dinas Luar') {
                divWaktu.style.display = 'block';
            } else {
                divWaktu.style.display = 'none';
            }
        });
    </script>
</body>
</html>