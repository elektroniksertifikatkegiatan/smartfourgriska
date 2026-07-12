<?php
session_start();
require_once '../config/koneksi.php';

date_default_timezone_set('Asia/Makassar');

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

$stmtAllThn = $conn->query("SELECT * FROM tahun_pelajaran ORDER BY nama_tahun DESC, semester DESC");
$semua_tahun = $stmtAllThn->fetchAll(PDO::FETCH_ASSOC);

$kelas_terpilih = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$mapel_terpilih = isset($_GET['mata_pelajaran']) ? $_GET['mata_pelajaran'] : '';
$tanggal_terpilih = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

if ($tanggal_terpilih > date('Y-m-d')) {
    $tanggal_terpilih = date('Y-m-d');
}

$daftar_mapel = !empty($guru['mata_pelajaran']) ? explode(',', $guru['mata_pelajaran']) : [];
$daftar_kelas = !empty($guru['kelas_diajar']) ? explode(',', $guru['kelas_diajar']) : [];

$data_siswa = [];
$sudah_absen = false;
$pesan_error_db = '';

if (!empty($kelas_terpilih) && !empty($mapel_terpilih) && !empty($tanggal_terpilih) && $thn_id > 0) {
    try {
        $stmtCek = $conn->prepare("
            SELECT COUNT(a.siswa_id) as jml 
            FROM absensi_siswa a 
            JOIN siswa s ON a.siswa_id = s.id 
            JOIN kelas k ON s.kelas_id = k.id 
            WHERE k.nama_kelas = :kelas 
            AND a.tanggal = :tanggal 
            AND a.mata_pelajaran = :mapel
            AND a.tahun_pelajaran_id = :thn_id
        ");
        $stmtCek->execute([
            ':kelas' => $kelas_terpilih, 
            ':tanggal' => $tanggal_terpilih,
            ':mapel' => $mapel_terpilih,
            ':thn_id' => $thn_id
        ]);
        $cek = $stmtCek->fetch();

        $stmtSiswa = $conn->prepare("
            SELECT s.id, s.nama_siswa, s.nisn, s.jenis_kelamin, s.nomor_absen,
                   a.status, a.keterangan_waktu
            FROM siswa s 
            JOIN kelas k ON s.kelas_id = k.id 
            LEFT JOIN absensi_siswa a ON s.id = a.siswa_id 
                  AND a.tanggal = :tanggal 
                  AND a.mata_pelajaran = :mapel
                  AND a.tahun_pelajaran_id = :thn_id
            WHERE k.nama_kelas = :kelas 
            AND s.tahun_pelajaran_id = :thn_id
            ORDER BY s.nomor_absen ASC, s.nama_siswa ASC
        ");
        $stmtSiswa->execute([
            ':kelas' => $kelas_terpilih, 
            ':tanggal' => $tanggal_terpilih, 
            ':mapel' => $mapel_terpilih,
            ':thn_id' => $thn_id
        ]);
        $data_siswa = $stmtSiswa->fetchAll(PDO::FETCH_ASSOC);

        if ($cek['jml'] > 0) { $sudah_absen = true; }

    } catch (PDOException $e) { $pesan_error_db = $e->getMessage(); }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Absensi - <?= $nama_aplikasi; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background: #f4f7f6; overflow-x: hidden; min-height: 100vh; }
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
        .topbar { background-color: rgba(255,255,255,0.95); backdrop-filter: blur(10px); box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; border-bottom: 1px solid rgba(0,0,0,0.05); }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        
        .card-custom { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .table-absen td { vertical-align: middle; }
        .btn-check-custom + .btn { border-radius: 20px; padding: 4px 12px; font-size: 13px; font-weight: 600; margin-right: 3px; border: 1px solid #dee2e6; color: #6c757d; }
        .btn-check-custom:checked + .btn-hadir { background-color: #198754; color: white; border-color: #198754; }
        .btn-check-custom:checked + .btn-sakit { background-color: #0dcaf0; color: white; border-color: #0dcaf0; }
        .btn-check-custom:checked + .btn-izin { background-color: #ffc107; color: #000; border-color: #ffc107; }
        .btn-check-custom:checked + .btn-alpa { background-color: #dc3545; color: white; border-color: #dc3545; }
        .btn-check-custom:checked + .btn-permisi { background-color: #fd7e14; color: white; border-color: #fd7e14; }
        .btn-check-custom:checked + .btn-dispensasi { background-color: #6f42c1; color: white; border-color: #6f42c1; }
        
        .toggle-waktu-wrap { display: inline-flex; background: #e9ecef; border-radius: 20px; overflow: hidden; padding: 2px; }
        .waktu-radio:checked + .waktu-label-tepat { background: #198754; color: white; border-radius: 18px; }
        .waktu-radio:checked + .waktu-label-lambat { background: #dc3545; color: white; border-radius: 18px; }
        .waktu-label { cursor: pointer; padding: 4px 12px; font-size: 12px; font-weight: 700; color: #495057; margin: 0; transition: all 0.2s; }
        .waktu-radio { display: none; }
        .disabled-waktu { opacity: 0.4; pointer-events: none; }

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
            <img src="../logo.png?v=<?= $logo_version ?>" alt="Logo" width="35" height="35" class="me-2 rounded bg-white p-1" onerror="this.outerHTML='<i class=\'fas fa-school\'></i>'">
            <span style="font-size: 1.1rem; white-space: normal; word-break: break-word; line-height: 1.2; flex: 1;"><?= $nama_aplikasi; ?></span>
        </div>
        <div class="list-group list-group-flush mt-3">
            <small class="text-uppercase px-4 pb-2 text-white-50" style="font-size: 0.75rem;">Menu Utama</small>
            <a href="dashboard.php" class="list-group-item"><i class="fas fa-home"></i> Dashboard</a>
            <a href="absensi_siswa.php" class="list-group-item active"><i class="fas fa-user-check"></i> Input Absensi</a>
            <a href="rekap_absensi_siswa.php" class="list-group-item"><i class="fas fa-calendar-alt"></i> Rekap Absensi</a>
            <a href="penilaian_siswa.php" class="list-group-item"><i class="fas fa-star"></i> Penilaian Siswa</a>
            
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
        <nav class="topbar d-flex justify-content-between align-items-center sticky-top">
            <div class="d-flex align-items-center">
                <button class="btn-toggle me-3" id="menu-toggle"><i class="fas fa-bars"></i></button>
                <span class="fw-bold text-dark d-none d-sm-inline"><i class="fas fa-user-check text-primary me-2"></i> Absensi Siswa</span>
            </div>
            
            <div class="d-flex align-items-center">
                <div class="d-none d-md-block text-muted fw-semibold me-3">
                    <i class="far fa-clock me-1"></i> <?= date('d M Y') ?>
                </div>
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
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="fw-bold mb-0" style="color: #0A2647;">Perekaman Kehadiran</h3>
                <a href="rekap_absensi_siswa.php" class="btn btn-primary rounded-pill shadow-sm"><i class="fas fa-list me-2"></i>Lihat Rekap</a>
            </div>

            <?php if(!empty($pesan_error_db)): ?>
                <div class="alert alert-danger rounded-4 shadow-sm mb-4">
                    <i class="fas fa-exclamation-triangle me-2"></i> <b>Database Error:</b> <?= htmlspecialchars($pesan_error_db); ?>
                </div>
            <?php endif; ?>

            <?php if($thn_id == 0): ?>
                <div class="alert alert-danger rounded-4 shadow-sm mb-4"><i class="fas fa-ban me-2"></i>Tahun Pelajaran belum diset. Hubungi Admin.</div>
            <?php else: ?>

            <div class="card card-custom mb-4 border-top border-primary border-4 bg-white">
                <div class="card-body p-4">
                    <form method="GET" action="" class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted small">Pilih Kelas</label>
                            <select name="kelas" class="form-select form-select-lg shadow-sm" required>
                                <option value="">-- Silakan Pilih --</option>
                                <?php foreach($daftar_kelas as $kls): $kls = trim($kls); ?>
                                    <option value="<?= $kls; ?>" <?= ($kelas_terpilih == $kls) ? 'selected' : ''; ?>><?= $kls; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted small">Mata Pelajaran</label>
                            <select name="mata_pelajaran" class="form-select form-select-lg shadow-sm" required>
                                <option value="">-- Silakan Pilih --</option>
                                <?php foreach($daftar_mapel as $mpl): $mpl = trim($mpl); ?>
                                    <option value="<?= $mpl; ?>" <?= ($mapel_terpilih == $mpl) ? 'selected' : ''; ?>><?= $mpl; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold text-muted small">Tanggal Absensi</label>
                            <input type="date" name="tanggal" class="form-control form-control-lg shadow-sm" value="<?= htmlspecialchars($tanggal_terpilih); ?>" max="<?= date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-2 d-grid">
                            <button type="submit" class="btn btn-primary btn-lg shadow-sm fw-bold"><i class="fas fa-search me-1"></i> Buka Kelas</button>
                        </div>
                    </form>
                </div>
            </div>

            <?php if (!empty($kelas_terpilih) && !empty($mapel_terpilih) && !empty($tanggal_terpilih) && empty($pesan_error_db)): ?>
                <?php if (count($data_siswa) > 0): ?>
                    
                    <?php if ($sudah_absen): ?>
                    <div class="alert alert-info shadow-sm rounded-4 mb-4 border-0" style="background-color: #e0f2fe;">
                        <h5 class="fw-bold text-primary mb-1"><i class="fas fa-edit me-2"></i> Mode Edit Absensi</h5>
                        <p class="mb-0 text-dark">Anda sedang melihat data absen pada tanggal <b><?= date('d M Y', strtotime($tanggal_terpilih)) ?></b> untuk mapel <b><?= htmlspecialchars($mapel_terpilih) ?></b> (T.A <?= htmlspecialchars($thn_nama) ?>).</p>
                    </div>
                    <?php endif; ?>

                    <form action="../proses/proses_absensi_siswa.php" method="POST" id="formAbsen">
                        <input type="hidden" name="tahun_pelajaran_id" value="<?= htmlspecialchars($thn_id) ?>">
                        
                        <input type="hidden" name="guru_id" value="<?= $guru_id ?>">
                        <input type="hidden" name="kelas" value="<?= htmlspecialchars($kelas_terpilih) ?>">
                        <input type="hidden" name="mata_pelajaran" value="<?= htmlspecialchars($mapel_terpilih) ?>">
                        <input type="hidden" name="tanggal" value="<?= htmlspecialchars($tanggal_terpilih) ?>">

                        <div class="card card-custom bg-white">
                            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="badge bg-primary fs-6 me-2"><?= htmlspecialchars($kelas_terpilih) ?></span>
                                    <span class="text-muted fw-bold"><?= htmlspecialchars($mapel_terpilih) ?></span>
                                </div>
                                <div class="fw-bold text-dark"><i class="far fa-calendar-alt text-primary me-2"></i> <?= date('d M Y', strtotime($tanggal_terpilih)) ?></div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover table-absen mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="ps-4 py-3" width="5%">No.Abs</th>
                                                <th class="py-3" width="25%">Nama Siswa</th>
                                                <th class="py-3 text-center" width="45%">Status Kehadiran</th>
                                                <th class="py-3 text-center" width="25%">Waktu Kedatangan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($data_siswa as $siswa): 
                                                $status_db = $siswa['status'] ?? 'Hadir';
                                                $waktu_db = $siswa['keterangan_waktu'] ?? 'Tepat Waktu';
                                            ?>
                                            <tr>
                                                <td class="ps-4 fw-bold text-muted text-center"><?= htmlspecialchars($siswa['nomor_absen'] ?? '-'); ?></td>
                                                <td>
                                                    <b class="text-dark" style="font-size: 15px;"><?= htmlspecialchars($siswa['nama_siswa']) ?></b><br>
                                                    <small class="text-muted">NISN: <?= htmlspecialchars($siswa['nisn'] ?? '-') ?></small>
                                                </td>
                                                <td class="text-center">
                                                    <div class="d-inline-flex flex-wrap justify-content-center gap-1" role="group">
                                                        <input type="radio" class="btn-check btn-check-custom status-radio" name="status[<?= $siswa['id'] ?>]" id="hadir_<?= $siswa['id'] ?>" value="Hadir" data-id="<?= $siswa['id'] ?>" <?= $status_db == 'Hadir' ? 'checked' : '' ?>>
                                                        <label class="btn btn-outline-secondary btn-hadir" for="hadir_<?= $siswa['id'] ?>"><i class="fas fa-check"></i> Hadir</label>
                                                        
                                                        <input type="radio" class="btn-check btn-check-custom status-radio" name="status[<?= $siswa['id'] ?>]" id="sakit_<?= $siswa['id'] ?>" value="Sakit" data-id="<?= $siswa['id'] ?>" <?= $status_db == 'Sakit' ? 'checked' : '' ?>>
                                                        <label class="btn btn-outline-secondary btn-sakit" for="sakit_<?= $siswa['id'] ?>">S</label>
                                                        
                                                        <input type="radio" class="btn-check btn-check-custom status-radio" name="status[<?= $siswa['id'] ?>]" id="izin_<?= $siswa['id'] ?>" value="Izin" data-id="<?= $siswa['id'] ?>" <?= $status_db == 'Izin' ? 'checked' : '' ?>>
                                                        <label class="btn btn-outline-secondary btn-izin" for="izin_<?= $siswa['id'] ?>">I</label>
                                                        
                                                        <input type="radio" class="btn-check btn-check-custom status-radio" name="status[<?= $siswa['id'] ?>]" id="alpa_<?= $siswa['id'] ?>" value="Alpa" data-id="<?= $siswa['id'] ?>" <?= $status_db == 'Alpa' ? 'checked' : '' ?>>
                                                        <label class="btn btn-outline-secondary btn-alpa" for="alpa_<?= $siswa['id'] ?>">A</label>

                                                        <input type="radio" class="btn-check btn-check-custom status-radio" name="status[<?= $siswa['id'] ?>]" id="permisi_<?= $siswa['id'] ?>" value="Permisi" data-id="<?= $siswa['id'] ?>" <?= $status_db == 'Permisi' ? 'checked' : '' ?>>
                                                        <label class="btn btn-outline-secondary btn-permisi" for="permisi_<?= $siswa['id'] ?>">P</label>

                                                        <input type="radio" class="btn-check btn-check-custom status-radio" name="status[<?= $siswa['id'] ?>]" id="dispensasi_<?= $siswa['id'] ?>" value="Dispensasi" data-id="<?= $siswa['id'] ?>" <?= $status_db == 'Dispensasi' ? 'checked' : '' ?>>
                                                        <label class="btn btn-outline-secondary btn-dispensasi" for="dispensasi_<?= $siswa['id'] ?>">D</label>
                                                    </div>
                                                </td>
                                                <td class="text-center" id="col_waktu_<?= $siswa['id'] ?>">
                                                    <div class="toggle-waktu-wrap shadow-sm">
                                                        <input type="radio" name="keterangan_waktu[<?= $siswa['id'] ?>]" id="tepat_<?= $siswa['id'] ?>" class="waktu-radio" value="Tepat Waktu" <?= $waktu_db == 'Tepat Waktu' ? 'checked' : '' ?>>
                                                        <label for="tepat_<?= $siswa['id'] ?>" class="waktu-label waktu-label-tepat"><i class="fas fa-clock"></i> Tepat</label>

                                                        <input type="radio" name="keterangan_waktu[<?= $siswa['id'] ?>]" id="lambat_<?= $siswa['id'] ?>" class="waktu-radio" value="Terlambat" <?= $waktu_db == 'Terlambat' ? 'checked' : '' ?>>
                                                        <label for="lambat_<?= $siswa['id'] ?>" class="waktu-label waktu-label-lambat"><i class="fas fa-exclamation-circle"></i> Lambat</label>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="card-footer bg-white p-4">
                                <button type="submit" class="btn <?= $sudah_absen ? 'btn-primary' : 'btn-success' ?> btn-lg w-100 fw-bold rounded-pill shadow-sm">
                                    <i class="fas <?= $sudah_absen ? 'fa-sync-alt' : 'fa-save' ?> me-2"></i> 
                                    <?= $sudah_absen ? 'Update Data Absensi' : 'Simpan Data Absensi' ?>
                                </button>
                            </div>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-warning text-center rounded-4 shadow-sm p-4 bg-white">
                        <i class="fas fa-exclamation-triangle fa-3x mb-3 text-warning"></i>
                        <h5 class="fw-bold">Siswa Kosong di Tahun Ajaran Ini!</h5>
                        <p class="mb-0">Tidak ditemukan data siswa untuk kelas <b><?= htmlspecialchars($kelas_terpilih) ?></b> pada T.A <?= htmlspecialchars($thn_nama) ?>. Harap hubungi Admin.</p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            <?php endif; ?> </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    document.getElementById("menu-toggle").addEventListener("click", function(e) {
        e.preventDefault();
        document.getElementById("wrapper").classList.toggle("toggled");
    });

    $(document).ready(function() {
        function updateToggleWaktu(element) {
            let idSiswa = $(element).data('id');
            let valStatus = $(element).val();
            let wrapWaktu = $('#col_waktu_' + idSiswa + ' .toggle-waktu-wrap');

            if (valStatus === 'Hadir') {
                wrapWaktu.removeClass('disabled-waktu').fadeIn(200);
            } else {
                wrapWaktu.addClass('disabled-waktu').fadeOut(200);
                $('#tepat_' + idSiswa).prop('checked', true);
            }
        }

        $('.status-radio:checked').each(function() { updateToggleWaktu(this); });
        $('.status-radio').change(function() { updateToggleWaktu(this); });

        $('#formAbsen').submit(function(e) {
            e.preventDefault();
            Swal.fire({
                title: 'Konfirmasi Penyimpanan',
                text: "Pastikan data kehadiran siswa sudah benar sebelum disimpan.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#198754',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Simpan',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({ title: 'Menyimpan Data...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });
                    this.submit();
                }
            });
        });
    });
</script>
</body>
</html>