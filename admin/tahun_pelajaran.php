<?php
session_start();
require_once '../config/koneksi.php';

// Pastikan hanya admin yang bisa masuk
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php"); exit;
}

// Cek Sesi Tahun Pelajaran
$thn_id = $_SESSION['thn_id'] ?? 0;
$thn_nama = $_SESSION['thn_nama'] ?? '';
$thn_semester = $_SESSION['thn_semester'] ?? '';

// Ambil Nama Aplikasi dari database
try {
    $stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1");
    $app = $stmtApp->fetch();
    $nama_aplikasi = !empty($app['nama_aplikasi']) ? htmlspecialchars($app['nama_aplikasi']) : 'Smart 4G';
} catch (PDOException $e) { $nama_aplikasi = 'Smart 4G'; }

// Ambil semua daftar Tahun Pelajaran untuk tabel dan dropdown
$stmtAllThn = $conn->query("SELECT * FROM tahun_pelajaran ORDER BY nama_tahun DESC, semester DESC");
$semua_tahun = $stmtAllThn->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Tahun Pelajaran - <?= $nama_aplikasi; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <style>
        body { font-family: 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background-color: #f4f7f6; overflow-x: hidden; }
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
                top: 0; 
                left: 0;
                bottom: 0; 
                height: 100vh; 
                z-index: 9999; 
            } 
            #wrapper.toggled #sidebar-wrapper { 
                margin-left: 0; 
            } 
        }
        /* ========================================= */
        
        .card-custom { border: none; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .table-responsive { overflow-x: auto; }
        .table th, .table td { vertical-align: middle; }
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
                <a href="tahun_pelajaran.php" class="list-group-item active"><i class="fas fa-calendar-check"></i> Tahun Pelajaran</a>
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
                    <span class="fw-bold text-dark d-none d-sm-inline"><i class="fas fa-user-shield text-primary me-2"></i> Administrator</span>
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
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
                    <h3 class="fw-bold mb-0 mt-2" style="color: #0A2647;"><i class="fas fa-calendar-check text-primary me-2"></i> Manajemen Tahun Pelajaran</h3>
                    <button class="btn btn-primary rounded-pill px-4 shadow-sm mt-2" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="fas fa-plus me-2"></i> Tambah Baru</button>
                </div>

                <?php if (isset($_SESSION['pesan'])): ?>
                    <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 rounded-4" role="alert">
                        <i class="fas fa-check-circle me-2"></i> <?= $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                <?php if (isset($_SESSION['pesan_error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 rounded-4" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i> <?= $_SESSION['pesan_error']; unset($_SESSION['pesan_error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card card-custom bg-white">
                    <div class="card-body p-4">
                        <div class="alert alert-info rounded-4 border-0 shadow-sm" style="background-color: #e0f2fe;">
                            <h6 class="fw-bold mb-1"><i class="fas fa-info-circle me-2"></i> Info Pengaturan Global</h6>
                            <p class="mb-0 small text-dark">Tahun Pelajaran yang berstatus <b>Aktif (Default)</b> akan secara otomatis diterapkan ke layar aplikasi seluruh Guru dan Admin saat mereka pertama kali Login.</p>
                        </div>

                        <div class="table-responsive">
                            <table id="tableTahun" class="table table-hover table-bordered text-center w-100">
                                <thead class="table-dark">
                                    <tr>
                                        <th width="5%">No</th>
                                        <th>Tahun Pelajaran</th>
                                        <th>Semester</th>
                                        <th>Status Global</th>
                                        <th width="25%">Aksi Master</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no=1; foreach($semua_tahun as $row): ?>
                                    <tr>
                                        <td class="fw-bold text-muted"><?= $no++; ?></td>
                                        <td class="fw-bold text-dark fs-5"><?= htmlspecialchars($row['nama_tahun']); ?></td>
                                        <td>
                                            <?php if($row['semester'] == 'Ganjil'): ?>
                                                <span class="badge bg-warning text-dark px-3 py-2 fs-6 rounded-pill">Ganjil</span>
                                            <?php else: ?>
                                                <span class="badge bg-info text-dark px-3 py-2 fs-6 rounded-pill">Genap</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if($row['is_active'] == 1): ?>
                                                <span class="badge bg-success px-3 py-2 rounded-pill"><i class="fas fa-check-circle me-1"></i> Aktif (Default)</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary px-3 py-2 rounded-pill">Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex justify-content-center gap-2">
                                                <?php if($row['is_active'] == 0): ?>
                                                    <form action="../proses/proses_tahun_pelajaran.php" method="POST" class="m-0">
                                                        <input type="hidden" name="action" value="set_aktif">
                                                        <input type="hidden" name="id" value="<?= $row['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-success rounded-pill fw-bold shadow-sm"><i class="fas fa-power-off me-1"></i> Set Aktif</button>
                                                    </form>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-sm btn-danger rounded-pill fw-bold shadow-sm btn-hapus" data-id="<?= $row['id']; ?>" data-nama="T.A <?= htmlspecialchars($row['nama_tahun']) ?> - <?= htmlspecialchars($row['semester']) ?>"><i class="fas fa-trash-alt"></i></button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalTambah" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
                <form action="../proses/proses_tahun_pelajaran.php" method="POST">
                    <input type="hidden" name="action" value="tambah">
                    <div class="modal-header bg-primary text-white" style="border-radius: 15px 15px 0 0;">
                        <h5 class="modal-title fw-bold"><i class="fas fa-plus-circle me-2"></i> Tambah Tahun Pelajaran</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted">Format Tahun (Contoh: 2026/2027)</label>
                            <input type="text" name="nama_tahun" class="form-control form-control-lg fw-bold" placeholder="202X/202Y" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-bold text-muted">Semester</label>
                            <select name="semester" class="form-select form-select-lg" required>
                                <option value="Ganjil">Semester Ganjil</option>
                                <option value="Genap">Semester Genap</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer bg-light" style="border-radius: 0 0 15px 15px;">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold"><i class="fas fa-save me-1"></i> Simpan Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <form id="formHapus" action="../proses/proses_tahun_pelajaran.php" method="POST" style="display: none;">
        <input type="hidden" name="action" value="hapus">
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
            $('#tableTahun').DataTable({
                "language": { "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json" },
                "ordering": false, "pageLength": 10
            });

            $('.btn-hapus').click(function() {
                let id = $(this).data('id');
                let nama = $(this).data('nama');
                Swal.fire({
                    title: 'Hapus Master Data?',
                    html: "Anda yakin ingin menghapus <b>" + nama + "</b>?<br><br><span class='text-danger fw-bold'>Peringatan:</span> Jika ada data absen atau nilai yang terhubung dengan tahun ini, penghapusan akan ditolak oleh sistem untuk mencegah kerusakan arsip.",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Hapus Saja!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $('#hapus_id').val(id);
                        $('#formHapus').submit();
                    }
                });
            });
        });
    </script>
</body>
</html>