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

$stmtGuru = $conn->query("SELECT id, nama_lengkap FROM guru ORDER BY nama_lengkap ASC");
$list_guru = $stmtGuru->fetchAll();

// Parameter Filter RENTANG TANGGAL
$filter_mulai  = isset($_GET['mulai']) ? $_GET['mulai'] : date('Y-m-01');
$filter_sampai = isset($_GET['sampai']) ? $_GET['sampai'] : date('Y-m-t');
$filter_nama   = isset($_GET['nama']) ? trim($_GET['nama']) : '';

$data_rekap = [];
if ($thn_id > 0) {
    // SQL Disesuaikan dengan struktur BETWEEN untuk rentang tanggal
    $sql = "SELECT g.id, g.nama_lengkap, g.nip,
            (SELECT COUNT(*) FROM absensi a WHERE a.guru_id = g.id AND a.tanggal BETWEEN ? AND ? AND a.tahun_pelajaran_id = ? AND (a.status = 'Hadir' OR a.status = '' OR a.status IS NULL)) AS hadir,
            (SELECT COUNT(*) FROM absensi a WHERE a.guru_id = g.id AND a.tanggal BETWEEN ? AND ? AND a.tahun_pelajaran_id = ? AND a.status = 'Dinas Luar') AS dinas_luar,
            (SELECT COUNT(*) FROM absensi a WHERE a.guru_id = g.id AND a.tanggal BETWEEN ? AND ? AND a.tahun_pelajaran_id = ? AND a.status = 'Sakit') AS sakit,
            (SELECT COUNT(*) FROM absensi a WHERE a.guru_id = g.id AND a.tanggal BETWEEN ? AND ? AND a.tahun_pelajaran_id = ? AND a.status = 'Izin') AS izin,
            (SELECT COUNT(*) FROM absensi a WHERE a.guru_id = g.id AND a.tanggal BETWEEN ? AND ? AND a.tahun_pelajaran_id = ? AND a.status = 'Alpa') AS alpa,
            (SELECT COUNT(*) FROM jurnal_mengajar j WHERE j.guru_id = g.id AND j.tanggal BETWEEN ? AND ? AND j.tahun_pelajaran_id = ?) AS total_jurnal
            FROM guru g ";
    
    $params = [
        $filter_mulai, $filter_sampai, $thn_id, // Hadir
        $filter_mulai, $filter_sampai, $thn_id, // Dinas Luar
        $filter_mulai, $filter_sampai, $thn_id, // Sakit
        $filter_mulai, $filter_sampai, $thn_id, // Izin
        $filter_mulai, $filter_sampai, $thn_id, // Alpa
        $filter_mulai, $filter_sampai, $thn_id  // Jurnal
    ];

    if (!empty($filter_nama)) { 
        $sql .= " WHERE g.nama_lengkap LIKE ? "; 
        $params[] = "%" . $filter_nama . "%"; 
    }
    
    $sql .= " ORDER BY g.nama_lengkap ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $data_rekap = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$query_string = http_build_query(['mulai' => $filter_mulai, 'sampai' => $filter_sampai, 'nama' => $filter_nama]);
$url_pdf = "cetak_rekap_kompleks.php?" . $query_string;
$url_excel = "export_rekap_kompleks.php?" . $query_string;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Kompleks - <?= htmlspecialchars($nama_aplikasi); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background-color: #f4f7f6; overflow-x: hidden; }
        #wrapper { display: flex; width: 100%; align-items: stretch; }
        #sidebar-wrapper { min-width: 260px; max-width: 260px; background: linear-gradient(180deg, #0A2647 0%, #144272 100%); color: #fff; min-height: 100vh; transition: all 0.3s ease-in-out; box-shadow: 4px 0 10px rgba(0,0,0,0.1); z-index: 1000; overflow-y: auto; overflow-x: hidden;}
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
                <a href="rekap_kompleks.php" class="list-group-item active"><i class="fas fa-chart-line"></i> Rekap Semester/Bulan</a>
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
                    <span class="fw-bold text-dark d-none d-sm-inline"><i class="fas fa-chart-line text-primary me-2"></i> Rekap Absensi & Jurnal</span>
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
                    <h3 class="fw-bold mb-0 mt-2" style="color: #0A2647;">Rekapitulasi Absensi</h3>
                    <div class="mt-2">
                        <a href="<?= $url_pdf ?>" target="_blank" class="btn btn-danger rounded-pill px-4 shadow-sm me-2"><i class="fas fa-file-pdf me-2"></i>Cetak PDF</a>
                        <a href="<?= $url_excel ?>" class="btn btn-success rounded-pill px-4 shadow-sm"><i class="fas fa-file-excel me-2"></i>Export Excel</a>
                    </div>
                </div>

                <?php if($thn_id == 0): ?>
                    <div class="alert alert-danger rounded-4 shadow-sm mb-4"><i class="fas fa-ban me-2"></i>Tahun Pelajaran belum diset.</div>
                <?php else: ?>
                
                <div class="card card-table mb-4 p-3 bg-white shadow-sm">
                    <form method="GET" action="" class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted small">Dari Tanggal</label>
                            <input type="date" name="mulai" class="form-control" value="<?= htmlspecialchars($filter_mulai); ?>" style="border-radius: 8px;" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted small">Sampai Tanggal</label>
                            <input type="date" name="sampai" class="form-control" value="<?= htmlspecialchars($filter_sampai); ?>" style="border-radius: 8px;" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted small">Cari Nama Guru</label>
                            <input type="text" name="nama" class="form-control" placeholder="Ketik nama..." value="<?= htmlspecialchars($filter_nama); ?>" style="border-radius: 8px;">
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-primary rounded-3 shadow-sm" style="background: linear-gradient(135deg, #0A2647, #144272); border: none;">
                                <i class="fas fa-filter me-1"></i> Terapkan Filter
                            </button>
                        </div>
                    </form>
                </div>

                <div class="card card-table">
                    <div class="card-body p-0">
                        <div class="table-responsive px-3 pb-3 pt-2">
                            <table class="table table-hover align-middle mb-0 text-nowrap">
                                <thead style="background-color: #f8f9fa; border-bottom: 2px solid #e2e8f0;">
                                    <tr class="text-center text-muted">
                                        <th class="py-3">No</th>
                                        <th class="py-3 text-start">Nama Guru</th>
                                        <th class="py-3">Hadir</th>
                                        <th class="py-3">Din.Luar</th>
                                        <th class="py-3">Sakit</th>
                                        <th class="py-3">Izin</th>
                                        <th class="py-3">Alpa</th>
                                        <th class="py-3" style="border-left: 2px dashed #ddd;">Total Jurnal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($data_rekap) > 0): ?>
                                        <?php $no = 1; foreach ($data_rekap as $row): ?>
                                        <tr>
                                            <td class="text-center fw-bold text-muted"><?= $no++; ?></td>
                                            <td class="text-start"><b style="color: #144272;"><?= htmlspecialchars($row['nama_lengkap']); ?></b><br><small class="text-muted">NIP. <?= htmlspecialchars($row['nip'] ?: '-'); ?></small></td>
                                            
                                            <td class="text-center"><span class="badge <?= ($row['hadir'] > 0) ? 'bg-success' : 'bg-secondary'; ?> px-3 py-2 rounded-pill"><?= $row['hadir']; ?> Hari</span></td>
                                            <td class="text-center"><span class="badge <?= ($row['dinas_luar'] > 0) ? 'bg-info text-dark' : 'bg-secondary'; ?> px-3 py-2 rounded-pill"><?= $row['dinas_luar']; ?> Hari</span></td>
                                            <td class="text-center"><span class="badge <?= ($row['sakit'] > 0) ? 'bg-warning text-dark' : 'bg-secondary'; ?> px-3 py-2 rounded-pill"><?= $row['sakit']; ?> Hari</span></td>
                                            <td class="text-center"><span class="badge <?= ($row['izin'] > 0) ? 'bg-primary' : 'bg-secondary'; ?> px-3 py-2 rounded-pill"><?= $row['izin']; ?> Hari</span></td>
                                            <td class="text-center"><span class="badge <?= ($row['alpa'] > 0) ? 'bg-danger' : 'bg-secondary'; ?> px-3 py-2 rounded-pill"><?= $row['alpa']; ?> Hari</span></td>
                                            
                                            <td class="text-center" style="border-left: 2px dashed #ddd;">
                                                <span class="badge <?= ($row['total_jurnal'] > 0) ? 'bg-dark' : 'bg-secondary'; ?> px-3 py-2 rounded-pill"><?= $row['total_jurnal']; ?> Kali</span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="8" class="text-center text-danger fw-bold py-5">Belum ada data absensi untuk direkap pada periode ini.</td></tr>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script> document.getElementById("menu-toggle").addEventListener("click", function(e) { e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled"); }); </script>
</body>
</html>