<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php"); exit;
}

$thn_id = $_SESSION['thn_id'] ?? 0;
$thn_nama = $_SESSION['thn_nama'] ?? '';
$thn_semester = $_SESSION['thn_semester'] ?? '';

$kelas_filter = $_GET['kelas_filter'] ?? '';

try {
    $stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1");
    $app = $stmtApp->fetch();
    $nama_aplikasi = !empty($app['nama_aplikasi']) ? $app['nama_aplikasi'] : 'Smart 4G';
} catch (PDOException $e) { $nama_aplikasi = 'Smart 4G'; }

$stmtAllThn = $conn->query("SELECT * FROM tahun_pelajaran ORDER BY nama_tahun DESC, semester DESC");
$semua_tahun = $stmtAllThn->fetchAll(PDO::FETCH_ASSOC);

$kelas_stmt = $conn->query("SELECT * FROM kelas ORDER BY nama_kelas ASC");
$daftar_kelas = $kelas_stmt->fetchAll(PDO::FETCH_ASSOC);

$data_siswa = [];
if ($thn_id > 0) {
    $sqlSiswa = "SELECT s.*, k.nama_kelas FROM siswa s 
                 LEFT JOIN kelas k ON s.kelas_id = k.id 
                 WHERE s.tahun_pelajaran_id = :thn_id AND s.status_siswa = 'Aktif'";
    $params = [':thn_id' => $thn_id];
    
    if (!empty($kelas_filter)) {
        $sqlSiswa .= " AND s.kelas_id = :kelas_filter";
        $params[':kelas_filter'] = $kelas_filter;
    }
    $sqlSiswa .= " ORDER BY k.nama_kelas ASC, s.nomor_absen ASC, s.nama_siswa ASC";
    $stmtSiswa = $conn->prepare($sqlSiswa);
    $stmtSiswa->execute($params);
    $data_siswa = $stmtSiswa->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Data Siswa - <?= $nama_aplikasi; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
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
        
        #page-content-wrapper { width: 100%; transition: all 0.3s; }
        .topbar { background-color: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        .card-custom { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .table-responsive { overflow-x: auto; }
        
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
                <img src="../logo.png?v=<?= time() ?>" alt="Logo" width="35" height="35" class="me-2 rounded bg-white p-1" onerror="this.outerHTML='<i class=\'fas fa-school\'></i>'">
                <span style="font-size: 1.1rem; white-space: normal; word-break: break-word; line-height: 1.2; flex: 1;"><?= $nama_aplikasi; ?></span>
            </div>
            <div class="list-group list-group-flush mt-3">
                <small class="text-uppercase px-4 pb-2 text-white-50" style="font-size: 0.75rem;">Menu Utama</small>
                <a href="dashboard.php" class="list-group-item"><i class="fas fa-home"></i> Dashboard</a>
                <a href="tahun_pelajaran.php" class="list-group-item"><i class="fas fa-calendar-check"></i> Tahun Pelajaran</a>
                <a href="kelola_guru.php" class="list-group-item"><i class="fas fa-users"></i> Data Guru</a>
                <a href="kelola_kelas.php" class="list-group-item"><i class="fas fa-layer-group"></i> Data Kelas</a>
                <a href="kelola_siswa.php" class="list-group-item active"><i class="fas fa-user-graduate"></i> Data Siswa</a>
                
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
                    <span class="fw-bold text-dark d-none d-sm-inline"><i class="fas fa-user-graduate text-primary me-2"></i> Manajemen Data Siswa</span>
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
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <h3 class="fw-bold mb-0 mt-2" style="color: #0A2647;">Daftar Siswa Aktif</h3>
                    <div class="mt-2">
                        <button class="btn btn-warning rounded-pill px-3 shadow-sm fw-bold me-2 text-dark" data-bs-toggle="modal" data-bs-target="#modalKenaikan"><i class="fas fa-level-up-alt me-1"></i> Proses Kenaikan</button>
                        <button class="btn btn-success rounded-pill px-3 shadow-sm fw-bold me-2" data-bs-toggle="modal" data-bs-target="#modalImportSiswa"><i class="fas fa-file-excel me-1"></i> Import Massal</button>
                        <button class="btn btn-primary rounded-pill px-3 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalTambahSiswa"><i class="fas fa-plus me-1"></i> Tambah Siswa</button>
                    </div>
                </div>

                <?php if (isset($_SESSION['pesan'])): ?>
                    <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 rounded-4 mb-4" role="alert">
                        <?= $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if (isset($_SESSION['pesan_error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 rounded-4 mb-4" role="alert">
                        <?= $_SESSION['pesan_error']; unset($_SESSION['pesan_error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if($thn_id == 0): ?>
                    <div class="alert alert-danger rounded-4 shadow-sm mb-4"><i class="fas fa-ban me-2"></i>Tahun Pelajaran belum diset. Hubungi Admin.</div>
                <?php else: ?>

                <div class="card card-custom p-4 mb-4 bg-white">
                    <form method="GET" action="" class="row g-3 align-items-center">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted small"><i class="fas fa-filter text-primary me-1"></i> SARING BERDASARKAN KELAS</label>
                            <select name="kelas_filter" class="form-select border-primary" onchange="this.form.submit()" style="border-radius: 8px;">
                                <option value="">-- Tampilkan Semua Kelas --</option>
                                <?php foreach($daftar_kelas as $k): ?>
                                    <option value="<?= $k['id']; ?>" <?= $kelas_filter == $k['id'] ? 'selected' : ''; ?>><?= htmlspecialchars($k['nama_kelas']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                </div>

                <div class="card card-custom bg-white">
                    <div class="card-body p-4">
                        <div class="table-responsive">
                            <table id="tableSiswa" class="table table-hover table-bordered w-100 align-middle text-center">
                                <thead class="table-dark">
                                    <tr>
                                        <th width="5%">Absen</th>
                                        <th>Nama Lengkap</th>
                                        <th>NISN</th>
                                        <th>L/P</th>
                                        <th>Agama</th>
                                        <th>Kelas</th>
                                        <th width="15%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($data_siswa as $row): ?>
                                    <tr>
                                        <td class="fw-bold text-secondary"><?= htmlspecialchars($row['nomor_absen'] ?? '-'); ?></td>
                                        <td class="text-start fw-semibold text-dark"><?= htmlspecialchars($row['nama_siswa']); ?></td>
                                        <td><?= htmlspecialchars($row['nisn'] ?? '-'); ?></td>
                                        <td><?= $row['jenis_kelamin']; ?></td>
                                        <td><?= htmlspecialchars($row['agama'] ?? '-'); ?></td>
                                        <td><span class="badge bg-secondary px-3 py-2 rounded-pill"><?= htmlspecialchars($row['nama_kelas'] ?? 'Belum Set'); ?></span></td>
                                        <td>
                                            <div class="d-flex justify-content-center gap-1">
                                                <button class="btn btn-sm btn-outline-primary rounded-pill btn-edit" 
                                                        data-id="<?= $row['id']; ?>"
                                                        data-nama="<?= htmlspecialchars($row['nama_siswa']); ?>"
                                                        data-nisn="<?= htmlspecialchars($row['nisn']); ?>"
                                                        data-jk="<?= $row['jenis_kelamin']; ?>"
                                                        data-agama="<?= htmlspecialchars($row['agama'] ?? ''); ?>"
                                                        data-kelas="<?= $row['kelas_id']; ?>"
                                                        data-absen="<?= htmlspecialchars($row['nomor_absen']); ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger rounded-pill btn-hapus" 
                                                        data-id="<?= $row['id']; ?>" 
                                                        data-nama="<?= htmlspecialchars($row['nama_siswa']); ?>">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalImportSiswa" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
                <form action="../proses/proses_import_siswa.php" method="POST" enctype="multipart/form-data" id="formUploadSiswa">
                    <input type="hidden" name="tahun_pelajaran_id" value="<?= htmlspecialchars($thn_id); ?>">
                    <div class="modal-header bg-success text-white" style="border-radius: 15px 15px 0 0;">
                        <h5 class="modal-title fw-bold"><i class="fas fa-file-excel me-2"></i> Import Data Siswa Global</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4 text-center">
                        <i class="fas fa-cloud-upload-alt text-success mb-3" style="font-size: 4rem;"></i>
                        <p class="text-muted small mb-4">Unggah file template untuk memasukkan seluruh siswa dari berbagai kelas sekaligus pada T.A <?= htmlspecialchars($thn_nama); ?>.</p>
                        <input type="file" name="file_excel" class="form-control form-control-lg border-success mb-4" accept=".xlsx, .csv" required>
                        <div class="d-grid">
                            <a href="download_template_siswa.php" class="btn btn-outline-secondary rounded-pill"><i class="fas fa-download me-2"></i> Unduh Template Format Sekolah</a>
                        </div>
                    </div>
                    <div class="modal-footer bg-light justify-content-between" style="border-radius: 0 0 15px 15px;">
                        <button type="button" class="btn btn-light rounded-pill px-4 border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success rounded-pill px-4" id="btnProsesImport"><i class="fas fa-check-circle me-1"></i> Mulai Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTambahSiswa" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
                <form action="../proses/proses_tambah_siswa.php" method="POST">
                    <input type="hidden" name="tahun_pelajaran_id" value="<?= htmlspecialchars($thn_id); ?>">
                    <div class="modal-header bg-primary text-white" style="border-radius: 15px 15px 0 0;">
                        <h5 class="modal-title fw-bold"><i class="fas fa-user-plus me-2"></i> Tambah Data Siswa</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4 text-start">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small">Nama Lengkap Siswa <span class="text-danger">*</span></label>
                            <input type="text" name="nama_siswa" class="form-control" placeholder="Ketik nama lengkap..." required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">NISN</label>
                                <input type="text" name="nisn" class="form-control" placeholder="Ketik angka NISN...">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Jenis Kelamin <span class="text-danger">*</span></label>
                                <select name="jenis_kelamin" class="form-select" required>
                                    <option value="">-- Pilih L/P --</option>
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Pilih Kelas <span class="text-danger">*</span></label>
                                <select name="kelas_id" class="form-select" required>
                                    <option value="">-- Tentukan Kelas --</option>
                                    <?php foreach($daftar_kelas as $k): ?>
                                        <option value="<?= $k['id']; ?>"><?= htmlspecialchars($k['nama_kelas']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Nomor Absen <span class="text-danger">*</span></label>
                                <input type="number" name="nomor_absen" class="form-control" min="1" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small">Agama</label>
                            <select name="agama" class="form-select">
                                <option value="">-- Pilih Agama --</option>
                                <option value="Islam">Islam</option>
                                <option value="Hindu">Hindu</option>
                                <option value="Kristen Protestan">Kristen Protestan</option>
                                <option value="Katolik">Katolik</option>
                                <option value="Buddha">Buddha</option>
                                <option value="Konghucu">Konghucu</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer bg-light" style="border-radius: 0 0 15px 15px;">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold"><i class="fas fa-save me-1"></i> Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEditSiswa" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
                <form action="../proses/proses_edit_siswa.php" method="POST">
                    <input type="hidden" name="id" id="edit_id">
                    <input type="hidden" name="tahun_pelajaran_id" value="<?= htmlspecialchars($thn_id); ?>">
                    <div class="modal-header bg-primary text-white" style="border-radius: 15px 15px 0 0;">
                        <h5 class="modal-title fw-bold"><i class="fas fa-user-edit me-2"></i> Edit Data Siswa</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4 text-start">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small">Nama Lengkap Siswa <span class="text-danger">*</span></label>
                            <input type="text" name="nama_siswa" id="edit_nama_siswa" class="form-control" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">NISN</label>
                                <input type="text" name="nisn" id="edit_nisn" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Jenis Kelamin <span class="text-danger">*</span></label>
                                <select name="jenis_kelamin" id="edit_jenis_kelamin" class="form-select" required>
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Pilih Kelas <span class="text-danger">*</span></label>
                                <select name="kelas_id" id="edit_kelas_id" class="form-select" required>
                                    <?php foreach($daftar_kelas as $k): ?>
                                        <option value="<?= $k['id']; ?>"><?= htmlspecialchars($k['nama_kelas']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Nomor Absen <span class="text-danger">*</span></label>
                                <input type="number" name="nomor_absen" id="edit_nomor_absen" class="form-control" min="1" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small">Agama</label>
                            <select name="agama" id="edit_agama" class="form-select">
                                <option value="">-- Pilih Agama --</option>
                                <option value="Islam">Islam</option>
                                <option value="Hindu">Hindu</option>
                                <option value="Kristen Protestan">Kristen Protestan</option>
                                <option value="Katolik">Katolik</option>
                                <option value="Buddha">Buddha</option>
                                <option value="Konghucu">Konghucu</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer bg-light" style="border-radius: 0 0 15px 15px;">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold"><i class="fas fa-save me-1"></i> Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalKenaikan" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
                <form action="../proses/proses_kenaikan_kelas.php" method="POST" id="formKenaikan">
                    <div class="modal-header bg-warning text-dark" style="border-radius: 15px 15px 0 0;">
                        <h5 class="modal-title fw-bold"><i class="fas fa-level-up-alt me-2"></i> Form Kenaikan Kelas / Kelulusan Massal</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4 text-start">
                        <div class="alert alert-danger rounded-4 border-0 mb-4 shadow-sm" style="font-size: 13px;">
                            <i class="fas fa-exclamation-triangle me-1"></i> <b>PERINGATAN SISTEM ARSIP AMAN:</b><br>
                            Siswa lama akan tetap tersimpan di T.A lama. Sistem akan menyalin identitas mereka ke T.A baru yang Anda pilih.
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">1. PILIH KELAS ASAL</label>
                                <select name="kelas_asal_id" class="form-select form-select-lg border-warning" required>
                                    <option value="">-- Pilih Kelas Asal --</option>
                                    <?php foreach($daftar_kelas as $k): ?>
                                        <option value="<?= $k['id']; ?>"><?= htmlspecialchars($k['nama_kelas']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">2. PILIH TAHUN PELAJARAN TUJUAN</label>
                                <select name="tahun_tujuan_id" class="form-select form-select-lg border-warning" required>
                                    <option value="">-- Pilih T.A Baru --</option>
                                    <?php foreach($semua_tahun as $thn): ?>
                                        <?php if($thn['id'] != $thn_id): ?>
                                            <option value="<?= $thn['id']; ?>">T.A <?= htmlspecialchars($thn['nama_tahun']); ?> - <?= htmlspecialchars($thn['semester']); ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mt-4 p-3 bg-light rounded-3 border">
                            <label class="form-label fw-bold text-dark mb-2">3. TENTUKAN STATUS AKADEMIK</label>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="opsi_akademik" id="opsiNaik" value="naik" checked>
                                <label class="form-check-label fw-bold text-primary" for="opsiNaik">Siswa Naik Kelas</label>
                                <div class="ms-4 mt-1">
                                    <select name="kelas_tujuan_id" id="kelas_tujuan" class="form-select form-select-sm" style="max-width: 250px;">
                                        <option value="">-- Pilih Kelas Baru --</option>
                                        <?php foreach($daftar_kelas as $k): ?>
                                            <option value="<?= $k['id']; ?>"><?= htmlspecialchars($k['nama_kelas']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <hr>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="opsi_akademik" id="opsiLulus" value="lulus">
                                <label class="form-check-label fw-bold text-success" for="opsiLulus">Siswa Lulus Studi</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light" style="border-radius: 0 0 15px 15px;">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning rounded-pill px-4 fw-bold text-dark"><i class="fas fa-check-circle me-1"></i> Eksekusi Massal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <form id="formHapusSiswa" action="../proses/proses_hapus_siswa.php" method="POST" style="display: none;">
        <input type="hidden" name="id" id="hapus_id">
    </form>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) { e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled"); });
        
        $(document).ready(function() {
            $('#tableSiswa').DataTable({ "language": { "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json" }, "pageLength": 10 });

            $('#formUploadSiswa').submit(function() {
                let btn = $('#btnProsesImport');
                btn.html('<i class="fas fa-spinner fa-spin me-2"></i> Mengunggah...');
                btn.prop('disabled', true);
            });

            $('input[name="opsi_akademik"]').change(function() {
                if($(this).val() === 'naik') { $('#kelas_tujuan').prop('required', true).prop('disabled', false); } 
                else { $('#kelas_tujuan').prop('required', false).prop('disabled', true).val(''); }
            });
            $('#kelas_tujuan').prop('required', true); 

            $('#formKenaikan').submit(function(e) {
                e.preventDefault();
                Swal.fire({ title: 'Konfirmasi Massal!', text: "Anda yakin ingin mengeksekusi ini?", icon: 'warning', showCancelButton: true, confirmButtonColor: '#ffc107', cancelButtonColor: '#6c757d', confirmButtonText: 'Ya, Eksekusi', confirmButtonTextColor: '#000' }).then((result) => {
                    if (result.isConfirmed) { Swal.fire({ title: 'Memproses...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } }); this.submit(); }
                });
            });

            $('.btn-edit').click(function() {
                $('#edit_id').val($(this).data('id'));
                $('#edit_nama_siswa').val($(this).data('nama'));
                $('#edit_nisn').val($(this).data('nisn'));
                $('#edit_jenis_kelamin').val($(this).data('jk'));
                $('#edit_agama').val($(this).data('agama'));
                $('#edit_kelas_id').val($(this).data('kelas'));
                $('#edit_nomor_absen').val($(this).data('absen'));
                $('#modalEditSiswa').modal('show');
            });

            $('.btn-hapus').click(function() {
                let id = $(this).data('id');
                let nama = $(this).data('nama');
                Swal.fire({ title: 'Hapus Data?', html: "Yakin hapus permanen data <b>" + nama + "</b>?", icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', cancelButtonColor: '#6c757d', confirmButtonText: 'Hapus Saja!' }).then((result) => {
                    if (result.isConfirmed) { $('#hapus_id').val(id); $('#formHapusSiswa').submit(); }
                });
            });
        });
    </script>
</body>
</html>