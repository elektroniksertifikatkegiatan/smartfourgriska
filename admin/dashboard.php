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
        header("Location: dashboard.php"); exit;
    }
}

try {
    $stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1");
    $app = $stmtApp->fetch();
    $nama_aplikasi = !empty($app['nama_aplikasi']) ? $app['nama_aplikasi'] : 'Smart 4G';
} catch (PDOException $e) { $nama_aplikasi = 'Smart 4G'; }

$stmtAllThn = $conn->query("SELECT * FROM tahun_pelajaran ORDER BY nama_tahun DESC, semester DESC");
$semua_tahun = $stmtAllThn->fetchAll(PDO::FETCH_ASSOC);

$hari_ini = date('Y-m-d');

$total_guru = $conn->query("SELECT COUNT(*) FROM guru")->fetchColumn();
$total_kelas = $conn->query("SELECT COUNT(*) FROM kelas")->fetchColumn();

$stmtSiswa = $conn->prepare("SELECT COUNT(*) FROM siswa WHERE status_siswa = 'Aktif' AND tahun_pelajaran_id = ?");
$stmtSiswa->execute([$thn_id]);
$total_siswa = $stmtSiswa->fetchColumn();

$stmtHadir = $conn->prepare("SELECT COUNT(*) FROM absensi WHERE tanggal = ? AND tahun_pelajaran_id = ?");
$stmtHadir->execute([$hari_ini, $thn_id]);
$hadir_today = $stmtHadir->fetchColumn();

$stmtJurnal = $conn->prepare("SELECT COUNT(*) FROM jurnal_mengajar WHERE tanggal = ? AND tahun_pelajaran_id = ?");
$stmtJurnal->execute([$hari_ini, $thn_id]);
$jurnal_today = $stmtJurnal->fetchColumn();

$labelHari = []; $dataHadir = []; $dataTidakHadir = []; $dataJurnal = [];
for ($i = 6; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i days"));
    $labelHari[] = date('d/m', strtotime($tgl));
    
    $stmtH = $conn->prepare("SELECT COUNT(*) FROM absensi WHERE tanggal = ? AND tahun_pelajaran_id = ?");
    $stmtH->execute([$tgl, $thn_id]);
    $h = $stmtH->fetchColumn();
    $dataHadir[] = $h;
    
    $dataTidakHadir[] = max(0, $total_guru - $h);
    
    $stmtJ = $conn->prepare("SELECT COUNT(*) FROM jurnal_mengajar WHERE tanggal = ? AND tahun_pelajaran_id = ?");
    $stmtJ->execute([$tgl, $thn_id]);
    $dataJurnal[] = $stmtJ->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - <?= htmlspecialchars($nama_aplikasi); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Segoe UI', Roboto, Arial, sans-serif; background-color: #f4f7f6; overflow-x: hidden; }
        #wrapper { display: flex; width: 100%; align-items: stretch; }
        
        /* PERBAIKAN SIDEBAR UNTUK LAYAR HANDPHONE */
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
        
        #page-content-wrapper { width: 100%; transition: all 0.3s; }
        .topbar { background-color: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        
        .card-stat { border: none; border-radius: 15px; transition: transform 0.3s ease, box-shadow 0.3s ease; overflow: hidden; position: relative; }
        .card-stat:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .card-stat .icon-bg { position: absolute; right: -15px; bottom: -15px; font-size: 6rem; opacity: 0.1; transform: rotate(-15deg); }
        .stat-value { font-size: 2.5rem; font-weight: 800; margin-bottom: 0; line-height: 1.2; }
        .stat-label { font-size: 1rem; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; opacity: 0.8; }
        
        @media (max-width: 768px) { 
            #sidebar-wrapper { 
                margin-left: -260px; 
                position: fixed; 
                top: 0; 
                left: 0;
                bottom: 0; 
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
                <img src="../logo.png?v=<?= time() ?>" alt="Logo" width="35" height="35" class="me-2 rounded bg-white p-1" onerror="this.outerHTML='<i class=\'fas fa-school\'></i>'">
                <span style="font-size: 1.1rem; white-space: normal; word-break: break-word; line-height: 1.2; flex: 1;"><?= $nama_aplikasi; ?></span>
            </div>
            <div class="list-group list-group-flush mt-3">
                <small class="text-uppercase px-4 pb-2 text-white-50" style="font-size: 0.75rem;">Menu Utama</small>
                <a href="dashboard.php" class="list-group-item active"><i class="fas fa-home"></i> Dashboard</a>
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
                <a href="pengaturan.php" class="list-group-item"><i class="fas fa-map-marked-alt"></i> Pengaturan Sistem</a>
                <a href="edit_profil.php" class="list-group-item"><i class="fas fa-user-cog"></i> Edit Profil & Logo</a>
                <div class="mt-4 px-4 pb-4"><a href="../logout.php" class="btn btn-danger w-100" style="border-radius: 8px;"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></div>
            </div>
        </div>

        <div id="page-content-wrapper">
            <nav class="topbar d-flex justify-content-between align-items-center flex-wrap sticky-top">
                <div class="d-flex align-items-center mb-2 mb-md-0">
                    <button class="btn-toggle me-3" id="menu-toggle"><i class="fas fa-bars"></i></button>
                    <span class="fw-bold text-dark d-none d-sm-inline"><i class="fas fa-tachometer-alt text-primary me-2"></i> Dashboard Administrator</span>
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
                <?php if($thn_id == 0): ?>
                    <div class="alert alert-danger rounded-4 shadow-sm mb-4"><i class="fas fa-exclamation-triangle me-2"></i><strong>Perhatian!</strong> Sesi Tahun Pelajaran belum diaktifkan.</div>
                <?php else: ?>
                    <div class="alert alert-info rounded-4 border-0 mb-4 shadow-sm text-dark" style="background-color: #e0f2fe;">
                        <h5 class="fw-bold mb-1"><i class="fas fa-info-circle me-2"></i>Sesi Aktif: T.A <?= htmlspecialchars($thn_nama); ?> (<?= htmlspecialchars($thn_semester); ?>)</h5>
                        <small>Seluruh data statistik dan grafik di bawah ini telah dikalibrasi khusus untuk tahun pelajaran yang sedang aktif.</small>
                    </div>
                <?php endif; ?>

                <div class="row g-4 mb-4">
                    <div class="col-xl-3 col-md-6">
                        <div class="card card-stat bg-primary text-white h-100"><div class="card-body p-4"><p class="stat-label">Total Guru & Staf</p><p class="stat-value"><?= number_format($total_guru); ?></p><i class="fas fa-chalkboard-teacher icon-bg"></i></div></div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="card card-stat bg-success text-white h-100"><div class="card-body p-4"><p class="stat-label">Siswa Aktif T.A Ini</p><p class="stat-value"><?= number_format($total_siswa); ?></p><i class="fas fa-user-graduate icon-bg"></i></div></div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="card card-stat bg-warning text-dark h-100"><div class="card-body p-4"><p class="stat-label">Guru Hadir (Hari Ini)</p><p class="stat-value"><?= number_format($hadir_today); ?> <small class="fs-6">/ <?= $total_guru ?></small></p><i class="fas fa-clipboard-user icon-bg"></i></div></div>
                    </div>
                    <div class="col-xl-3 col-md-6">
                        <div class="card card-stat bg-danger text-white h-100"><div class="card-body p-4"><p class="stat-label">Jurnal Diisi (Hari Ini)</p><p class="stat-value"><?= number_format($jurnal_today); ?></p><i class="fas fa-book-open icon-bg"></i></div></div>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-xl-8 col-lg-7">
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <div class="card-header bg-white border-0 pt-4 pb-0 px-4"><h5 class="fw-bold text-dark"><i class="fas fa-chart-bar text-primary me-2"></i> Tren Aktivitas Guru (7 Hari)</h5></div>
                            <div class="card-body p-4"><canvas id="mainChart" height="100"></canvas></div>
                        </div>
                    </div>
                    <div class="col-xl-4 col-lg-5">
                        <div class="card border-0 shadow-sm rounded-4 h-100">
                            <div class="card-header bg-white border-0 pt-4 pb-0 px-4"><h5 class="fw-bold text-dark"><i class="fas fa-chart-pie text-success me-2"></i> Kehadiran Hari Ini</h5></div>
                            <div class="card-body p-4 d-flex justify-content-center align-items-center"><canvas id="donutChart" height="250"></canvas></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) { e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled"); });
        const labelHari = <?= json_encode($labelHari); ?>;
        const dataHadir = <?= json_encode($dataHadir); ?>;
        const dataTidakHadir = <?= json_encode($dataTidakHadir); ?>;
        const dataJurnal = <?= json_encode($dataJurnal); ?>;
        const ctxMain = document.getElementById('mainChart').getContext('2d');
        new Chart(ctxMain, {
            type: 'bar',
            data: {
                labels: labelHari,
                datasets: [
                    { label: 'Guru Hadir (Scan Wajah)', data: dataHadir, backgroundColor: 'rgba(25, 135, 84, 0.8)', borderRadius: 5 },
                    { label: 'Belum / Tidak Hadir', data: dataTidakHadir, backgroundColor: 'rgba(220, 53, 69, 0.6)', borderRadius: 5 },
                    { label: 'Jurnal KBM Terisi', data: dataJurnal, type: 'line', borderColor: '#0A2647', backgroundColor: '#0A2647', borderWidth: 3, tension: 0.3, fill: false }
                ]
            },
            options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }, plugins: { legend: { position: 'top' } } }
        });

        const ctxDonut = document.getElementById('donutChart').getContext('2d');
        const belumAbsen = <?= max(0, $total_guru - $hadir_today); ?>;
        new Chart(ctxDonut, {
            type: 'doughnut',
            data: {
                labels: ['Sudah Hadir', 'Belum Absen'],
                datasets: [{ data: [<?= $hadir_today; ?>, belumAbsen], backgroundColor: ['#198754', '#6c757d'], borderWidth: 0, hoverOffset: 4 }]
            },
            options: { responsive: true, cutout: '70%', plugins: { legend: { position: 'bottom' } } }
        });
    </script>
</body>
</html>