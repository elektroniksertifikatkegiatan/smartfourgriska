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

$sql = "SELECT g.*, u.username FROM guru g JOIN users u ON g.user_id = u.id ORDER BY g.nama_lengkap ASC";
$stmt = $conn->prepare($sql);
$stmt->execute();
$data_guru = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Guru - <?= htmlspecialchars($nama_aplikasi); ?></title>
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
        .locked-input { background-color: #e9ecef !important; cursor: not-allowed; }
        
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
                <a href="kelola_guru.php" class="list-group-item active"><i class="fas fa-users"></i> Data Guru</a>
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
                    <span class="fw-bold text-dark d-none d-sm-inline"><i class="fas fa-users text-primary me-2"></i> Manajemen Data Guru</span>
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
                    <h3 class="fw-bold mb-0 mt-2" style="color: #0A2647;">Daftar Pendidik & Staf</h3>
                    <button class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalGuru" onclick="resetFormGuru()"><i class="fas fa-user-plus me-1"></i> Tambah Guru</button>
                </div>

                <?php if (isset($_SESSION['pesan'])): ?>
                    <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 rounded-4 mb-4" role="alert">
                        <i class="fas fa-check-circle me-2"></i> <?= $_SESSION['pesan']; unset($_SESSION['pesan']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="card card-custom bg-white">
                    <div class="card-body p-4">
                        <div class="table-responsive">
                            <table id="tableGuru" class="table table-hover table-bordered w-100 align-middle text-center" style="font-size: 14px;">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Nama Lengkap</th>
                                        <th>NIP / ID Sistem</th>
                                        <th>Username</th>
                                        <th>Mata Pelajaran</th>
                                        <th>No. HP</th>
                                        <th width="15%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($data_guru as $row): ?>
                                    <tr>
                                        <td class="text-start fw-semibold text-dark"><?= htmlspecialchars($row['nama_lengkap']); ?></td>
                                        <td class="fw-bold text-secondary"><?= htmlspecialchars($row['nip']); ?></td>
                                        <td><span class="badge bg-light text-dark border px-2 py-1"><?= htmlspecialchars($row['username']); ?></span></td>
                                        <td class="text-start"><?= htmlspecialchars($row['mata_pelajaran']); ?></td>
                                        <td><?= htmlspecialchars($row['no_hp'] ?: '-'); ?></td>
                                        <td>
                                            <div class="d-flex justify-content-center gap-1">
                                                <button class="btn btn-sm btn-outline-primary rounded-pill btn-edit" 
                                                        data-id_guru="<?= $row['id']; ?>"
                                                        data-nip="<?= htmlspecialchars($row['nip']); ?>"
                                                        data-nama="<?= htmlspecialchars($row['nama_lengkap']); ?>"
                                                        data-tempat_lahir="<?= htmlspecialchars($row['tempat_lahir']); ?>"
                                                        data-tanggal_lahir="<?= $row['tanggal_lahir']; ?>"
                                                        data-tmt="<?= $row['tmt']; ?>"
                                                        data-jk="<?= $row['jenis_kelamin']; ?>"
                                                        data-mapel="<?= htmlspecialchars($row['mata_pelajaran']); ?>"
                                                        data-kelas_diajar="<?= htmlspecialchars($row['kelas_diajar']); ?>"
                                                        data-no_hp="<?= htmlspecialchars($row['no_hp']); ?>">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-sm btn-outline-danger rounded-pill btn-hapus" data-id="<?= $row['id']; ?>" data-nama="<?= htmlspecialchars($row['nama_lengkap']); ?>"><i class="fas fa-trash-alt"></i></button>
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

    <div class="modal fade" id="modalGuru" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 15px;">
                <form action="../proses/proses_guru.php" method="POST">
                    <input type="hidden" name="id_guru" id="id_guru">
                    <div class="modal-header bg-primary text-white" style="border-radius: 15px 15px 0 0;">
                        <h5 class="modal-title fw-bold" id="modalGuruTitle"><i class="fas fa-user-plus me-2"></i> Tambah Data Guru</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4 text-start" style="font-size: 14px;">
                        <div id="warning-edit" class="alert alert-warning py-2 small d-none"><i class="fas fa-exclamation-triangle me-1"></i> Kolom Tanggal Lahir, TMT, dan Jenis Kelamin dikunci demi keamanan keutuhan NIP otomatis.</div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small">Nama Lengkap Guru (Beserta Gelar) <span class="text-danger">*</span></label>
                            <input type="text" name="nama_lengkap" id="nama_lengkap" class="form-control" required placeholder="Ketik nama lengkap guru...">
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">NIP / ID Khusus (Kosongkan jika ingin auto-generate) </label>
                                <input type="text" name="nip" id="nip" class="form-control" placeholder="18 Digit NIP Resmi atau otomatis...">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Jenis Kelamin <span class="text-danger">*</span></label>
                                <select name="jenis_kelamin" id="jenis_kelamin" class="form-select" required>
                                    <option value="">-- Pilih L/P --</option>
                                    <option value="L">Laki-laki (L)</option>
                                    <option value="P">Perempuan (P)</option>
                                </select>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-bold text-muted small">Tempat Lahir</label>
                                <input type="text" name="tempat_lahir" id="tempat_lahir" class="form-control" placeholder="Kota lahir...">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold text-muted small">Tanggal Lahir <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal_lahir" id="tanggal_lahir" class="form-control" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold text-muted small">TMT Kerja (Awal Masuk) <span class="text-danger">*</span></label>
                                <input type="date" name="tmt" id="tmt" class="form-control" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">Mata Pelajaran Diampu <span class="text-danger">*</span></label>
                                <input type="text" name="mata_pelajaran" id="mata_pelajaran" class="form-control" required placeholder="Contoh: Informatika, Matematika">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-muted small">No. HP Aktif / WhatsApp</label>
                                <input type="text" name="no_hp" id="no_hp" class="form-control" placeholder="Contoh: 08123456789">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-muted small">Kelas yang Diajar (Pisahkan koma jika lebih dari satu)</label>
                            <input type="text" name="kelas_diajar" id="kelas_diajar" class="form-control" placeholder="Contoh: X KR1, X KR2, XI RPL 1">
                        </div>

                        <div class="p-3 bg-light rounded-3 border">
                            <h6 class="fw-bold text-dark mb-2"><i class="fas fa-lock text-primary me-1"></i> Pengaturan Kredensial Login Akun Guru</h6>
                            <div class="mb-2">
                                <label class="form-label fw-bold text-muted small">Kata Sandi (Password) <span class="text-danger">*</span></label>
                                <input type="password" name="password" id="password" class="form-control" placeholder="Ketik kata sandi akun login...">
                                <small id="helpPassword" class="text-muted style-italic" style="display:none;">*Biarkan kosong jika tidak ingin mengubah sandi lama.</small>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light" style="border-radius: 0 0 15px 15px;">
                        <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="simpan_guru" id="btnSubmitForm" class="btn btn-primary rounded-pill px-4 fw-bold"><i class="fas fa-save me-1"></i> Simpan Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) { e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled"); });
        
        function resetFormGuru() {
            $('#modalGuruTitle').html('<i class="fas fa-user-plus me-2"></i> Tambah Data Guru');
            $('#btnSubmitForm').text('Simpan Data'); $('#warning-edit').addClass('d-none');
            $('#id_guru').val(''); $('#nip').val('').prop('readonly', false).removeClass('locked-input');
            $('#tanggal_lahir, #tmt').prop('readonly', false).removeClass('locked-input');
            $('#jenis_kelamin').prop('disabled', false).removeClass('locked-input');
            $('#password').attr('required', true); $('#helpPassword').hide();
            $('#nama_lengkap, #tempat_lahir, #tanggal_lahir, #tmt, #jenis_kelamin, #mata_pelajaran, #kelas_diajar, #no_hp, #password').val('');
        }

        $(document).ready(function() {
            $('#tableGuru').DataTable({ "language": { "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json" }, "pageLength": 10 });

            $(document).on("click", ".btn-edit", function () {
                $('#modalGuruTitle').html('<i class="fas fa-user-edit me-2"></i> Edit Data Guru');
                $('#btnSubmitForm').text('Update Data'); $('#warning-edit').removeClass('d-none');
                $('#tanggal_lahir, #tmt').prop('readonly', true).addClass('locked-input');
                $('#jenis_kelamin').addClass('locked-input');
                $('#id_guru').val($(this).data('id_guru'));
                $('#nip').val($(this).data('nip')).prop('readonly', true).addClass('locked-input'); 
                $('#password').attr('required', false); $('#helpPassword').show();
                $('#nama_lengkap').val($(this).data('nama')); 
                $('#tempat_lahir').val($(this).data('tempat_lahir'));
                $('#tanggal_lahir').val($(this).data('tanggal_lahir')); 
                $('#tmt').val($(this).data('tmt'));
                $('#jenis_kelamin').val($(this).data('jk')); 
                $('#mata_pelajaran').val($(this).data('mapel'));
                $('#kelas_diajar').val($(this).data('kelas_diajar')); 
                $('#no_hp').val($(this).data('no_hp'));
                $('#modalGuru').modal('show');
            });

            $(document).on("click", ".btn-hapus", function () {
                let id = $(this).data('id'); let nama = $(this).data('nama');
                Swal.fire({
                    title: 'Hapus Data Guru?',
                    html: "Yakin ingin menghapus <b>" + nama + "</b>?<br><span class='text-danger small'>Menghapus guru otomatis menghapus hak akses loginnya!</span>",
                    icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', cancelButtonColor: '#6c757d', confirmButtonText: 'Ya, Hapus!', cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) { window.location.href = "../proses/proses_guru.php?hapus=" + id; }
                });
            });
        });
    </script>
</body>
</html>