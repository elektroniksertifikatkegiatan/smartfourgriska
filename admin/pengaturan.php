<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php"); exit;
}

$thn_id = $_SESSION['thn_id'] ?? 0;
$thn_nama = $_SESSION['thn_nama'] ?? '';
$thn_semester = $_SESSION['thn_semester'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ganti_tahun_pelajaran'])) {
    $id_baru = $_POST['id_tahun_pelajaran'];
    $stmtCek = $conn->prepare("SELECT * FROM tahun_pelajaran WHERE id = ?");
    $stmtCek->execute([$id_baru]);
    $thn_baru = $stmtCek->fetch(PDO::FETCH_ASSOC);
    if ($thn_baru) {
        $_SESSION['thn_id'] = $thn_baru['id'];
        $_SESSION['thn_nama'] = $thn_baru['nama_tahun'];
        $_SESSION['thn_semester'] = $thn_baru['semester'];
        header("Location: pengaturan.php"); exit;
    }
}

$stmtAllThn = $conn->query("SELECT * FROM tahun_pelajaran ORDER BY nama_tahun DESC, semester DESC");
$semua_tahun = $stmtAllThn->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->query("SELECT * FROM pengaturan WHERE id = 1");
$pengaturan = $stmt->fetch();

$pesan = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_pengaturan'])) {
    $lat = $_POST['latitude']; 
    $lng = $_POST['longitude']; 
    $rad = $_POST['radius'];
    $status_jurnal = $_POST['status_lokasi_jurnal'];
    $status_absen = $_POST['status_lokasi_absen'];
    $pengumuman_status = $_POST['pengumuman_status'];
    
    $pengumuman_link = trim($_POST['pengumuman_link']);
    $pengumuman_file = $pengaturan['pengumuman_file']; 
    
    if (!empty($pengumuman_link)) {
        if (preg_match('/[-\w]{25,}/', $pengumuman_link, $matches)) {
            $gdrive_id = $matches[0];
            $pengumuman_file = "https://lh3.googleusercontent.com/d/" . $gdrive_id;
        } else {
            $pengumuman_file = $pengumuman_link;
        }
    }

    $sql = "UPDATE pengaturan SET latitude = :lat, longitude = :lng, radius = :rad, status_lokasi_jurnal = :status_jurnal, status_lokasi_absen = :status_absen, pengumuman_status = :p_status, pengumuman_file = :p_file WHERE id = 1";
    $stmtUpdate = $conn->prepare($sql);
    
    if ($stmtUpdate->execute([':lat' => $lat, ':lng' => $lng, ':rad' => $rad, ':status_jurnal' => $status_jurnal, ':status_absen' => $status_absen, ':p_status' => $pengumuman_status, ':p_file' => $pengumuman_file])) {
        $pesan = "<div class='alert alert-success border-0 shadow-sm rounded-3'><i class='fas fa-check-circle me-2'></i>Pengaturan & Link Flyer berhasil diperbarui!</div>";
        $stmt = $conn->query("SELECT * FROM pengaturan WHERE id = 1");
        $pengaturan = $stmt->fetch();
    } else {
        $pesan = "<div class='alert alert-danger border-0 shadow-sm rounded-3'><i class='fas fa-exclamation-circle me-2'></i>Gagal memperbarui pengaturan.</div>";
    }
}

try {
    $stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1");
    $app = $stmtApp->fetch();
    $nama_aplikasi = !empty($app['nama_aplikasi']) ? $app['nama_aplikasi'] : 'Smart 4G';
} catch (PDOException $e) { $nama_aplikasi = 'Smart 4G'; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Sistem - <?= htmlspecialchars($nama_aplikasi); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Roboto, Arial, sans-serif; background-color: #f4f7f6; overflow-x: hidden; }
        #wrapper { display: flex; width: 100%; align-items: stretch; }
        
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
        
        .sidebar-heading { padding: 1.5rem 1.25rem; font-size: 1.5rem; font-weight: 700; border-bottom: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center; }
        .list-group-item { background-color: transparent; color: rgba(255, 255, 255, 0.7); border: none; padding: 15px 25px; font-size: 1.05rem; font-weight: 500; transition: all 0.2s ease; display: block; text-decoration: none; }
        .list-group-item i { width: 25px; font-size: 1.1rem; margin-right: 10px; }
        .list-group-item:hover, .list-group-item.active { color: #fff; background-color: rgba(255, 255, 255, 0.15); border-left: 4px solid #60a5fa; padding-left: 21px; }
        
        #page-content-wrapper { width: 100%; transition: all 0.3s ease-in-out; }
        .topbar { background-color: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        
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
        
        .card-setting { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.04); overflow: hidden; }
        .form-control, .form-select { border-radius: 8px; border: 1.5px solid #e2e8f0; padding: 12px 15px; }
        .form-control:focus, .form-select:focus { border-color: #144272; box-shadow: 0 0 0 0.25rem rgba(20, 66, 114, 0.1); }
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
                <a href="laporan_absen.php" class="list-group-item"><i class="fas fa-clipboard-check"></i> Laporan Absensi</a>
                <a href="laporan_jurnal.php" class="list-group-item"><i class="fas fa-book-open"></i> Laporan Jurnal</a>
                <a href="rekap_kompleks.php" class="list-group-item"><i class="fas fa-chart-line"></i> Rekap Semester/Bulan</a>
                <a href="rekap_aktivitas_guru.php" class="list-group-item"><i class="fas fa-tasks"></i> Aktivitas KBM Guru</a>

                <small class="text-uppercase px-4 pb-2 pt-4 text-white-50" style="font-size: 0.75rem;">Pengaturan Akun</small>
                <a href="pengaturan.php" class="list-group-item active"><i class="fas fa-map-marked-alt"></i> Pengaturan Sistem</a>
                <a href="edit_profil.php" class="list-group-item"><i class="fas fa-user-cog"></i> Edit Profil & Logo</a>
                <div class="mt-4 px-4 pb-4"><a href="../logout.php" class="btn btn-danger w-100" style="border-radius: 8px;"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></div>
            </div>
        </div>

        <div id="page-content-wrapper">
            <nav class="topbar d-flex justify-content-between align-items-center flex-wrap sticky-top">
                <div class="d-flex align-items-center mb-2 mb-md-0">
                    <button class="btn-toggle me-3" id="menu-toggle"><i class="fas fa-bars"></i></button>
                    <span class="fw-bold text-dark d-none d-sm-inline"><i class="fas fa-cog text-primary me-2"></i> Konfigurasi Sistem</span>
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

            <div class="container-fluid px-4 py-4 mb-5">
                <h3 class="fw-bold mb-4" style="color: #0A2647;"><i class="fas fa-sliders-h text-secondary me-2"></i> Konfigurasi Sistem Utama</h3>
                <?= $pesan; ?>
                
                <form method="POST" action="" class="mt-2">
                    <div class="row">
                        <div class="col-lg-6 mb-4">
                            <div class="card card-setting h-100">
                                <div class="card-header text-white" style="background: linear-gradient(135deg, #0A2647 0%, #144272 100%); padding: 20px;">
                                    <h5 class="mb-0 fw-bold"><i class="fas fa-map-marker-alt me-2"></i> Pengaturan Keamanan GPS</h5>
                                </div>
                                <div class="card-body p-4 bg-white">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold text-muted">Latitude</label>
                                            <input type="text" name="latitude" class="form-control" value="<?= htmlspecialchars($pengaturan['latitude']); ?>" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold text-muted">Longitude</label>
                                            <input type="text" name="longitude" class="form-control" value="<?= htmlspecialchars($pengaturan['longitude']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="mb-4">
                                        <label class="form-label fw-bold text-muted">Batas Radius Mengunci (Meter)</label>
                                        <input type="number" name="radius" class="form-control" value="<?= htmlspecialchars($pengaturan['radius']); ?>" required>
                                    </div>
                                    <div class="mb-3 p-3 bg-light rounded-3 border">
                                        <label class="form-label fw-bold text-success"><i class="fas fa-clipboard-check me-2"></i>Lokasi ABSENSI</label>
                                        <select name="status_lokasi_absen" class="form-select fw-bold mt-1">
                                            <option value="Aktif" <?= ($pengaturan['status_lokasi_absen'] == 'Aktif') ? 'selected' : '' ?>>AKTIF (Wajib di sekolah)</option>
                                            <option value="Nonaktif" <?= ($pengaturan['status_lokasi_absen'] == 'Nonaktif') ? 'selected' : '' ?>>NONAKTIF (Bebas di mana saja)</option>
                                        </select>
                                    </div>
                                    <div class="p-3 bg-light rounded-3 border">
                                        <label class="form-label fw-bold text-primary"><i class="fas fa-book-open me-2"></i>Lokasi JURNAL</label>
                                        <select name="status_lokasi_jurnal" class="form-select fw-bold mt-1">
                                            <option value="Aktif" <?= ($pengaturan['status_lokasi_jurnal'] == 'Aktif') ? 'selected' : '' ?>>AKTIF (Wajib di sekolah)</option>
                                            <option value="Nonaktif" <?= ($pengaturan['status_lokasi_jurnal'] == 'Nonaktif') ? 'selected' : '' ?>>NONAKTIF (Bebas di mana saja)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6 mb-4">
                            <div class="card card-setting h-100">
                                <div class="card-header text-white" style="background: linear-gradient(135deg, #d97706 0%, #b45309 100%); padding: 20px;">
                                    <h5 class="mb-0 fw-bold"><i class="fab fa-google-drive me-2"></i> Cloud Flyer Pengumuman</h5>
                                </div>
                                <div class="card-body p-4 bg-white text-center">
                                    <div class="alert alert-info text-dark text-start" style="font-size: 0.9rem;">
                                        <b>HEMAT HOSTING!</b> Cukup paste link foto dari Google Drive. Pastikan hak akses foto di Google Drive sudah diatur menjadi <b>"Siapa saja yang memiliki link" (Anyone with the link)</b>.
                                    </div>
                                    
                                    <div class="mb-4 text-start">
                                        <label class="form-label fw-bold text-dark">Status Tayang Pengumuman</label>
                                        <select name="pengumuman_status" class="form-select fw-bold border-warning">
                                            <option value="Aktif" <?= (isset($pengaturan['pengumuman_status']) && $pengaturan['pengumuman_status'] == 'Aktif') ? 'selected' : '' ?>>AKTIF (Tampilkan di Halaman Login)</option>
                                            <option value="Nonaktif" <?= (!isset($pengaturan['pengumuman_status']) || $pengaturan['pengumuman_status'] == 'Nonaktif') ? 'selected' : '' ?>>NONAKTIF (Sembunyikan)</option>
                                        </select>
                                    </div>

                                    <div class="mb-3 text-start">
                                        <label class="form-label fw-bold text-dark"><i class="fas fa-link text-primary me-1"></i> Paste Link Google Drive di Sini:</label>
                                        <input type="url" name="pengumuman_link" class="form-control mb-2" placeholder="Contoh: https://drive.google.com/file/d/1A2b3C.../view?usp=sharing">
                                        <small class="text-muted d-block mb-3">Kosongkan jika tidak ingin mengubah foto yang sedang tayang saat ini.</small>

                                        <label class="form-label fw-bold text-dark mt-2">Preview Foto Saat Ini:</label><br>
                                        <?php if (!empty($pengaturan['pengumuman_file'])): ?>
                                            <img src="<?= htmlspecialchars($pengaturan['pengumuman_file']) ?>" class="img-fluid rounded mb-2 shadow-sm border" style="max-height: 220px; object-fit: contain;">
                                        <?php else: ?>
                                            <div class="p-4 bg-light border border-dashed rounded text-muted mb-3"><i class="fas fa-image fa-3x mb-2"></i><br>Belum ada link tersimpan</div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <button type="submit" name="simpan_pengaturan" class="btn btn-primary w-100 py-3 rounded-pill shadow-sm fw-bold fs-5" style="background: linear-gradient(to right, #0A2647, #144272); border: none;">
                                <i class="fas fa-save me-2"></i> Simpan Pengaturan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script> document.getElementById("menu-toggle").addEventListener("click", function(e) { e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled"); }); </script>
</body>
</html>