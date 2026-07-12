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

if (isset($_GET['hapus_jurnal'])) {
    $id_hapus = $_GET['hapus_jurnal'];
    $stmt = $conn->prepare("DELETE FROM jurnal_mengajar WHERE id = ?");
    if($stmt->execute([$id_hapus])) {
        $_SESSION['pesan'] = "<div class='alert alert-success border-0 shadow-sm'><i class='fas fa-check-circle me-2'></i> Data jurnal berhasil dihapus.</div>";
    }
    header("Location: laporan_jurnal.php"); exit;
}

if (isset($_POST['simpan_edit_jurnal'])) {
    $id_edit = $_POST['id_jurnal'];
    $kelas = $_POST['kelas'];
    $mapel = $_POST['mata_pelajaran'];
    $jenis = $_POST['jenis_mengajar'];
    $jam = $_POST['jam_pelajaran'];
    $jml_jam = $_POST['jumlah_jam'];
    $materi_teori = !empty($_POST['materi_teori']) ? $_POST['materi_teori'] : null;
    $materi_praktek = !empty($_POST['materi_praktek']) ? $_POST['materi_praktek'] : null;

    $sql_update = "UPDATE jurnal_mengajar SET kelas = ?, mata_pelajaran = ?, jenis_mengajar = ?, jam_pelajaran = ?, jumlah_jam = ?, materi_teori = ?, materi_praktek = ? WHERE id = ?";
    $stmt = $conn->prepare($sql_update);
    if($stmt->execute([$kelas, $mapel, $jenis, $jam, $jml_jam, $materi_teori, $materi_praktek, $id_edit])) {
        $_SESSION['pesan'] = "<div class='alert alert-success border-0 shadow-sm'><i class='fas fa-check-circle me-2'></i> Data jurnal berhasil diperbarui.</div>";
    }
    header("Location: laporan_jurnal.php"); exit;
}

$filter_mulai  = isset($_GET['mulai']) ? $_GET['mulai'] : date('Y-m-01');
$filter_sampai = isset($_GET['sampai']) ? $_GET['sampai'] : date('Y-m-t');
$filter_nama   = isset($_GET['nama']) ? trim($_GET['nama']) : '';
$filter_jenis  = isset($_GET['jenis']) ? $_GET['jenis'] : '';
$sort          = isset($_GET['sort']) ? $_GET['sort'] : 'tanggal_desc';

$sql = "SELECT j.*, g.nama_lengkap, g.nip FROM jurnal_mengajar j JOIN guru g ON j.guru_id = g.id WHERE j.tahun_pelajaran_id = :thn_id ";
$params = [':thn_id' => $thn_id];

if (!empty($filter_mulai) && !empty($filter_sampai)) {
    $sql .= " AND j.tanggal BETWEEN :mulai AND :sampai";
    $params[':mulai'] = $filter_mulai;
    $params[':sampai'] = $filter_sampai;
}
if (!empty($filter_nama)) {
    $sql .= " AND g.nama_lengkap LIKE :nama";
    $params[':nama'] = "%$filter_nama%";
}
if (!empty($filter_jenis)) {
    $sql .= " AND j.jenis_mengajar = :jenis";
    $params[':jenis'] = $filter_jenis;
}

if ($sort == 'tanggal_asc') { $sql .= " ORDER BY j.tanggal ASC, j.created_at ASC"; }
elseif ($sort == 'nama_asc') { $sql .= " ORDER BY g.nama_lengkap ASC, j.tanggal DESC"; }
elseif ($sort == 'jenis_asc') { $sql .= " ORDER BY j.jenis_mengajar ASC, j.tanggal DESC"; }
else { $sql .= " ORDER BY j.tanggal DESC, j.created_at DESC"; }

$data_jurnal = [];
if ($thn_id > 0) {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $data_jurnal = $stmt->fetchAll();
}

$query_string = http_build_query($_GET);
$url_pdf = "cetak_jurnal.php?" . $query_string;
$url_excel = "export_excel_jurnal.php?" . $query_string;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Jurnal - <?= htmlspecialchars($nama_aplikasi); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background-color: #f4f7f6; overflow-x: hidden; }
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
        
        #page-content-wrapper { width: 100%; transition: all 0.3s ease-in-out; overflow: hidden; }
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
        
        .card-table { border: none; box-shadow: 0 5px 15px rgba(0,0,0,0.03); border-radius: 15px; overflow: hidden; }
        .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; padding-bottom: 10px; }
        .table th, .table td { white-space: nowrap !important; font-size: 0.95rem; vertical-align: middle; }
        .table-responsive::-webkit-scrollbar { height: 10px; }
        .table-responsive::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 10px; }
        .table-responsive::-webkit-scrollbar-thumb { background-color: #144272; border-radius: 10px; border: 2px solid #f1f5f9; }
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
                <a href="laporan_jurnal.php" class="list-group-item active"><i class="fas fa-book-open"></i> Laporan Jurnal</a>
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
                    <span class="fw-bold text-dark d-none d-sm-inline"><i class="fas fa-book-open text-primary me-2"></i> Rekapitulasi Jurnal Mengajar</span>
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
                    <h3 class="fw-bold mb-0 mt-2" style="color: #0A2647;">Daftar Riwayat Jurnal</h3>
                    <div class="mt-2">
                        <a href="<?= $url_pdf ?>" target="_blank" class="btn btn-danger rounded-pill px-4 shadow-sm me-2"><i class="fas fa-file-pdf me-2"></i>Cetak PDF</a>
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
                    <form method="GET" action="" class="row g-2 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-muted small">Dari Tanggal</label>
                            <input type="date" name="mulai" class="form-control" value="<?= htmlspecialchars($filter_mulai); ?>" style="border-radius: 8px;" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-muted small">Sampai Tanggal</label>
                            <input type="date" name="sampai" class="form-control" value="<?= htmlspecialchars($filter_sampai); ?>" style="border-radius: 8px;" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-muted small">Jenis Mengajar</label>
                            <select name="jenis" class="form-select" style="border-radius: 8px;">
                                <option value="">Semua Jenis</option>
                                <option value="Teori" <?= $filter_jenis == 'Teori' ? 'selected' : '' ?>>Teori Saja</option>
                                <option value="Praktek" <?= $filter_jenis == 'Praktek' ? 'selected' : '' ?>>Praktek Saja</option>
                                <option value="Teori & Praktek" <?= $filter_jenis == 'Teori & Praktek' ? 'selected' : '' ?>>Teori & Praktek</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-muted small">Cari Nama Guru</label>
                            <input type="text" name="nama" class="form-control" placeholder="Ketik nama..." value="<?= htmlspecialchars($filter_nama); ?>" style="border-radius: 8px;">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-bold text-muted small">Urutkan</label>
                            <select name="sort" class="form-select" style="border-radius: 8px;">
                                <option value="tanggal_desc" <?= $sort == 'tanggal_desc' ? 'selected' : '' ?>>Terbaru</option>
                                <option value="tanggal_asc" <?= $sort == 'tanggal_asc' ? 'selected' : '' ?>>Terlama</option>
                                <option value="nama_asc" <?= $sort == 'nama_asc' ? 'selected' : '' ?>>Nama (A-Z)</option>
                                <option value="jenis_asc" <?= $sort == 'jenis_asc' ? 'selected' : '' ?>>Jenis Mengajar</option>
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
                                        <th class="py-3">No</th>
                                        <th class="py-3">Tanggal & Waktu</th>
                                        <th class="py-3 text-start">Nama Guru</th>
                                        <th class="py-3">Kelas</th>
                                        <th class="py-3">Mata Pelajaran</th>
                                        <th class="py-3">Jenis</th>
                                        <th class="py-3">Jam Ke</th>
                                        <th class="py-3">Total Jam</th>
                                        <th class="py-3 text-start">Materi Pokok / Kegiatan</th>
                                        <th class="py-3 text-start">Keterangan Pengganti</th> <th class="py-3">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($data_jurnal) > 0): ?>
                                        <?php $no = 1; foreach ($data_jurnal as $jurnal): ?>
                                        <tr>
                                            <td class="text-center fw-bold text-muted"><?= $no++; ?></td>
                                            <td class="text-center">
                                                <b class="text-dark"><?= date('d-m-Y', strtotime($jurnal['tanggal'])); ?></b><br>
                                                <small class="text-muted"><i class="fas fa-clock"></i> <?= date('H:i', strtotime($jurnal['created_at'])); ?></small>
                                            </td>
                                            <td>
                                                <b style="color: #144272;"><?= htmlspecialchars($jurnal['nama_lengkap']); ?></b><br>
                                                <?php if($jurnal['status_pengganti'] == 'Ya'): ?>
                                                    <span class="badge bg-warning text-dark mt-1 mb-1" style="font-size: 0.75rem;"><i class="fas fa-exchange-alt"></i> Pengganti: <?= htmlspecialchars($jurnal['guru_digantikan']); ?></span><br>
                                                <?php endif; ?>
                                                <small class="text-muted"><?= htmlspecialchars($jurnal['nip']); ?></small>
                                            </td>
                                            <td class="text-center"><span class="badge bg-secondary rounded-pill px-3"><?= htmlspecialchars($jurnal['kelas']); ?></span></td>
                                            <td class="text-center"><b class="text-dark"><?= htmlspecialchars($jurnal['mata_pelajaran']); ?></b></td>
                                            <td class="text-center"><span class="badge bg-primary"><?= htmlspecialchars($jurnal['jenis_mengajar']); ?></span></td>
                                            <td class="text-center"><span class="badge bg-info text-dark">Jam <?= htmlspecialchars($jurnal['jam_pelajaran']); ?></span></td>
                                            <td class="text-center"><b class="text-danger"><?= htmlspecialchars($jurnal['jumlah_jam']); ?> Jam</b></td>
                                            <td class="text-start" style="white-space: normal; min-width: 250px;">
                                                <?php if($jurnal['jenis_mengajar'] == 'Teori'): ?>
                                                    <small><b>Teori:</b> <?= htmlspecialchars($jurnal['materi_teori']); ?></small>
                                                <?php elseif($jurnal['jenis_mengajar'] == 'Praktek'): ?>
                                                    <small><b>Praktek:</b> <?= htmlspecialchars($jurnal['materi_praktek']); ?></small>
                                                <?php else: ?>
                                                    <small class="d-block text-primary"><b>Teori:</b> <?= htmlspecialchars($jurnal['materi_teori']); ?></small>
                                                    <small class="d-block text-danger"><b>Praktek:</b> <?= htmlspecialchars($jurnal['materi_praktek']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            
                                            <td class="text-start" style="white-space: normal; min-width: 200px;">
                                                <?php 
                                                if($jurnal['status_pengganti'] == 'Ya') {
                                                    $opsi = isset($jurnal['opsi_pengganti']) ? $jurnal['opsi_pengganti'] : null;
                                                    
                                                    if($opsi == 1) {
                                                        echo '<span class="badge bg-info text-dark d-block mb-1 text-wrap text-start"><i class="fas fa-info-circle"></i> Opsi 1</span>';
                                                        echo '<small class="text-muted" style="font-size: 11px;">Mengajar mapel guru yang digantikan.</small>';
                                                    } elseif($opsi == 2) {
                                                        echo '<span class="badge bg-primary d-block mb-1 text-wrap text-start"><i class="fas fa-info-circle"></i> Opsi 2</span>';
                                                        echo '<small class="text-muted" style="font-size: 11px;">Mengajar mapel Guru Pengganti sendiri.</small>';
                                                    } elseif($opsi == 3) {
                                                        echo '<span class="badge bg-success d-block mb-1 text-wrap text-start"><i class="fas fa-info-circle"></i> Opsi 3</span>';
                                                        echo '<small class="text-muted" style="font-size: 11px;">Mendampingi siswa mengerjakan tugas.</small>';
                                                    } else {
                                                        echo '<span class="badge bg-warning text-dark">Opsi belum dipilih</span>';
                                                    }
                                                } else {
                                                    echo '<span class="text-muted text-center d-block">-</span>';
                                                }
                                                ?>
                                            </td>

                                            <td class="text-center">
                                                <button class="btn btn-sm btn-warning rounded-pill px-3 btn-edit-jurnal shadow-sm" 
                                                    data-bs-toggle="modal" data-bs-target="#modalEditJurnal" 
                                                    data-id="<?= $jurnal['id']; ?>" 
                                                    data-nama="<?= htmlspecialchars($jurnal['nama_lengkap'], ENT_QUOTES); ?>" 
                                                    data-tanggal="<?= date('d-m-Y', strtotime($jurnal['tanggal'])); ?>" 
                                                    data-kelas="<?= htmlspecialchars($jurnal['kelas'], ENT_QUOTES); ?>"
                                                    data-mapel="<?= htmlspecialchars($jurnal['mata_pelajaran'], ENT_QUOTES); ?>"
                                                    data-jenis="<?= htmlspecialchars($jurnal['jenis_mengajar'], ENT_QUOTES); ?>"
                                                    data-jam="<?= htmlspecialchars($jurnal['jam_pelajaran'], ENT_QUOTES); ?>"
                                                    data-jumlah="<?= htmlspecialchars($jurnal['jumlah_jam'], ENT_QUOTES); ?>"
                                                    data-teori="<?= htmlspecialchars($jurnal['materi_teori'] ?? '', ENT_QUOTES); ?>"
                                                    data-praktek="<?= htmlspecialchars($jurnal['materi_praktek'] ?? '', ENT_QUOTES); ?>">
                                                    <i class="fas fa-edit"></i> Edit
                                                </button><br>
                                                <a href="?hapus_jurnal=<?= $jurnal['id']; ?>" class="btn btn-sm btn-danger rounded-pill px-3 mt-1 shadow-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus jurnal <?= htmlspecialchars($jurnal['nama_lengkap'], ENT_QUOTES); ?> tanggal <?= date('d-m-Y', strtotime($jurnal['tanggal'])); ?>?')">
                                                    <i class="fas fa-trash"></i> Hapus
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="11" class="text-center text-danger fw-bold py-5">Tidak ada data jurnal untuk filter dan Tahun Ajaran ini.</td></tr>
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

    <div class="modal fade" id="modalEditJurnal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content border-0 shadow-lg" style="border-radius: 15px;"><form method="POST" action=""><div class="modal-header text-white" style="background: linear-gradient(135deg, #ffc107 0%, #d39e00 100%); border-radius: 15px 15px 0 0;"><h5 class="modal-title fw-bold text-dark"><i class="fas fa-edit me-2"></i> Edit Data Jurnal Mengajar</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body p-4 bg-light"><input type="hidden" name="id_jurnal" id="edit_id_jurnal"><div class="mb-3"><label class="form-label fw-bold text-muted">Nama Guru & Tanggal</label><input type="text" id="edit_info_guru_jurnal" class="form-control bg-white" readonly disabled></div><div class="row"><div class="col-md-6 mb-3"><label class="form-label fw-bold">Kelas</label><input type="text" name="kelas" id="edit_kelas" class="form-control" required></div><div class="col-md-6 mb-3"><label class="form-label fw-bold">Mata Pelajaran</label><input type="text" name="mata_pelajaran" id="edit_mapel" class="form-control" required></div></div><div class="row"><div class="col-md-4 mb-3"><label class="form-label fw-bold">Jenis Mengajar</label><select name="jenis_mengajar" id="edit_jenis" class="form-select" required><option value="Teori">Teori Saja</option><option value="Praktek">Praktek Saja</option><option value="Teori & Praktek">Teori & Praktek</option></select></div><div class="col-md-4 mb-3"><label class="form-label fw-bold">Jam Pelajaran Ke</label><input type="text" name="jam_pelajaran" id="edit_jam" class="form-control" required></div><div class="col-md-4 mb-3"><label class="form-label fw-bold">Total Jam</label><input type="number" name="jumlah_jam" id="edit_jumlah" class="form-control" required></div></div><div class="mb-3" id="wrap_edit_teori"><label class="form-label fw-bold text-primary">Materi Teori</label><textarea name="materi_teori" id="edit_teori" class="form-control" rows="3"></textarea></div><div class="mb-3" id="wrap_edit_praktek"><label class="form-label fw-bold text-danger">Materi Praktek</label><textarea name="materi_praktek" id="edit_praktek" class="form-control" rows="3"></textarea></div></div><div class="modal-footer bg-white" style="border-radius: 0 0 15px 15px;"><button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button><button type="submit" name="simpan_edit_jurnal" class="btn btn-warning rounded-pill px-4 fw-bold shadow-sm"><i class="fas fa-save me-2"></i> Simpan Perubahan</button></div></form></div></div></div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) { e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled"); });
        
        $(document).on("click", ".btn-edit-jurnal", function () {
            $('#edit_id_jurnal').val($(this).data('id')); $('#edit_info_guru_jurnal').val($(this).data('nama') + " (" + $(this).data('tanggal') + ")");
            $('#edit_kelas').val($(this).data('kelas')); $('#edit_mapel').val($(this).data('mapel'));
            $('#edit_jenis').val($(this).data('jenis')); $('#edit_jam').val($(this).data('jam'));
            $('#edit_jumlah').val($(this).data('jumlah')); $('#edit_teori').val($(this).data('teori')); $('#edit_praktek').val($(this).data('praktek'));
            triggerJenisMengajar($(this).data('jenis'));
        });
        $('#edit_jenis').change(function() { triggerJenisMengajar($(this).val()); });
        function triggerJenisMengajar(val) {
            if(val === 'Teori') { $('#wrap_edit_teori').show(); $('#wrap_edit_praktek').hide(); $('#edit_teori').prop('required', true); $('#edit_praktek').prop('required', false); }
            else if(val === 'Praktek') { $('#wrap_edit_teori').hide(); $('#wrap_edit_praktek').show(); $('#edit_teori').prop('required', false); $('#edit_praktek').prop('required', true); }
            else { $('#wrap_edit_teori').show(); $('#wrap_edit_praktek').show(); $('#edit_teori').prop('required', true); $('#edit_praktek').prop('required', true); }
        }
    </script>
</body>
</html>