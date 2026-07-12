<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/koneksi.php';
date_default_timezone_set('Asia/Makassar');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') { header("Location: ../login.php"); exit; }

$pesan_error_db = '';

try {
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

    $is_pjok = false; $is_agama_islam = false; $is_agama_kristen = false;
    if (!empty($guru['mata_pelajaran'])) {
        $mp_lower = strtolower($guru['mata_pelajaran']);
        if (strpos($mp_lower, 'pjok') !== false || strpos($mp_lower, 'jasmani') !== false || strpos($mp_lower, 'olahraga') !== false) { $is_pjok = true; }
        if (strpos($mp_lower, 'islam') !== false) { $is_agama_islam = true; }
        if (strpos($mp_lower, 'kristen') !== false) { $is_agama_kristen = true; }
    }
    if ($is_pjok) { $list_jam = [9, 10, 11]; } elseif ($is_agama_islam || $is_agama_kristen) { $list_jam = [12, 13, 14]; } else { $list_jam = [1, 2, 3, 4, 5, 6, 7, 8]; }

    $stmtAllGuru = $conn->query("SELECT nama_lengkap FROM guru ORDER BY nama_lengkap ASC");
    $all_guru = $stmtAllGuru->fetchAll();

    $stmtPengaturan = $conn->query("SELECT * FROM pengaturan WHERE id = 1");
    $pengaturan = $stmtPengaturan->fetch();
    $status_lokasi_jurnal = isset($pengaturan['status_lokasi_jurnal']) ? $pengaturan['status_lokasi_jurnal'] : 'Nonaktif';

    $daftar_mapel = !empty($guru['mata_pelajaran']) ? explode(',', $guru['mata_pelajaran']) : [];
    $daftar_kelas = !empty($guru['kelas_diajar']) ? explode(',', $guru['kelas_diajar']) : [];

    $hari_indo = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
    $hari_ini = $hari_indo[date('l')];
    $tanggal_lengkap = $hari_ini . ', ' . date('d-m-Y');

    $data_jurnal = [];
    if ($thn_id > 0) {
        $stmtJurnal = $conn->prepare("SELECT * FROM jurnal_mengajar WHERE guru_id = :guru_id AND tahun_pelajaran_id = :thn_id ORDER BY tanggal DESC, created_at DESC");
        $stmtJurnal->execute([':guru_id' => $guru_id, ':thn_id' => $thn_id]);
        $data_jurnal = $stmtJurnal->fetchAll();
    }
} catch (Throwable $e) {
    $pesan_error_db = "Terdapat masalah pada Database: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jurnal Mengajar - <?= $nama_aplikasi ?? 'Smart 4G'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />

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
        
        .table-responsive { overflow-x: auto; } 
        div.dataTables_wrapper div.dataTables_length select { width: 70px; display: inline-block; } 
        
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
            <img src="../logo.png?v=<?= $logo_version ?? '1'; ?>" alt="Logo" width="35" height="35" class="me-2 rounded bg-white p-1" onerror="this.outerHTML='<i class=\'fas fa-school\'></i>'">
            <span style="font-size: 1.1rem; white-space: normal; word-break: break-word; line-height: 1.2; flex: 1;"><?= $nama_aplikasi ?? 'Smart 4G'; ?></span>
        </div>
        <div class="list-group list-group-flush mt-3">
            <small class="text-uppercase px-4 pb-2 text-white-50" style="font-size: 0.75rem;">Menu Utama</small>
            <a href="dashboard.php" class="list-group-item"><i class="fas fa-home"></i> Dashboard</a>
            <a href="absensi_siswa.php" class="list-group-item"><i class="fas fa-user-check"></i> Input Absensi</a>
            <a href="rekap_absensi_siswa.php" class="list-group-item"><i class="fas fa-calendar-alt"></i> Rekap Absensi</a>
            <a href="penilaian_siswa.php" class="list-group-item"><i class="fas fa-star"></i> Penilaian Siswa</a>
            
            <small class="text-uppercase px-4 pb-2 pt-4 text-white-50" style="font-size: 0.75rem;">Aktivitas Mandiri</small>
            <a href="absensi.php" class="list-group-item"><i class="fas fa-camera"></i> Absen Kehadiran</a>
            <a href="jurnal.php" class="list-group-item active"><i class="fas fa-book-open"></i> Jurnal Mengajar</a>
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
                <span class="fw-bold text-dark d-none d-sm-inline"><i class="fas fa-book-open text-primary me-2"></i> Jurnal Mengajar</span>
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
                            <?php if(!empty($semua_tahun)): ?>
                                <?php foreach($semua_tahun as $thn): ?>
                                    <option value="<?= $thn['id'] ?>" <?= (isset($thn_id) && $thn_id == $thn['id']) ? 'selected' : '' ?>>
                                        T.A <?= htmlspecialchars($thn['nama_tahun']) ?> - <?= htmlspecialchars($thn['semester']) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </form>
            </div>
        </nav>

        <div class="container-fluid px-4 py-4 mb-5">
            <?php if(!empty($pesan_error_db)): ?>
                <div class="alert alert-danger rounded-4 shadow-sm mb-4">
                    <h5 class="fw-bold"><i class="fas fa-exclamation-triangle me-2"></i> Terjadi Kesalahan!</h5>
                    <p class="mb-0"><?= $pesan_error_db ?></p>
                </div>
            <?php endif; ?>

            <div id="lokasi-status" class="alert alert-warning text-center fw-bold shadow-sm rounded-4">
                <i class="fas fa-spinner fa-spin me-2"></i> Sistem sedang mendeteksi lokasi GPS Anda...
            </div>

            <?php if(isset($thn_id) && $thn_id == 0): ?>
                <div class="alert alert-danger rounded-4 shadow-sm mb-4"><i class="fas fa-ban me-2"></i>Tahun Pelajaran belum diset. Hubungi Admin.</div>
            <?php elseif(empty($pesan_error_db)): ?>

            <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px; overflow: hidden;">
                <div class="card-header bg-success text-white d-flex justify-content-between align-items-center p-3">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-book-open me-2"></i> Isi Jurnal Mengajar Harian</h5>
                    <span class="badge bg-light text-success fs-6"><i class="fas fa-calendar-alt"></i> <?= $tanggal_lengkap; ?></span>
                </div>
                <div class="card-body p-4 bg-white">
                    <form id="formJurnal" method="POST" action="../proses/proses_jurnal.php">
                        <input type="hidden" name="guru_id" value="<?= $guru_id; ?>">
                        <input type="hidden" name="tahun_pelajaran_id" value="<?= htmlspecialchars($thn_id); ?>">
                        
                        <div class="mb-4 p-3 bg-light border border-warning rounded-3 shadow-sm">
                            <div class="form-check form-switch fs-5">
                                <input class="form-check-input" type="checkbox" id="switchPengganti" name="status_pengganti" value="Ya">
                                <label class="form-check-label fw-bold text-warning" for="switchPengganti">
                                    <i class="fas fa-exchange-alt me-1"></i> Saya adalah Guru Pengganti hari ini
                                </label>
                            </div>
                            
                            <div id="wrap_guru_digantikan" class="mt-3" style="display: none;">
                                <label class="form-label fw-bold text-dark">Ketik & Pilih Guru yang Anda Gantikan:</label>
                                <select name="guru_digantikan" id="guru_digantikan" class="form-select border-warning">
                                    <option value="">-- Ketik Nama Guru --</option>
                                    <?php foreach($all_guru as $ag): ?>
                                        <?php if($ag['nama_lengkap'] != $guru['nama_lengkap']): ?>
                                            <option value="<?= htmlspecialchars($ag['nama_lengkap']); ?>"><?= htmlspecialchars($ag['nama_lengkap']); ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div id="wrap_opsi_pengganti" class="mt-3" style="display: none;">
                                <label class="form-label fw-bold text-dark">Pilih Opsi Pengganti <span class="text-danger">*</span></label>
                                <select name="opsi_pengganti" id="opsi_pengganti" class="form-select border-primary">
                                    <option value="">-- Pilih Opsi --</option>
                                    <option value="1">1. Mengajar Mata Pelajaran guru yang digantikan</option>
                                    <option value="2">2. Mengajar Mata Pelajaran saya sendiri (Guru Pengganti)</option>
                                    <option value="3">3. Mendampingi siswa mengerjakan tugas dari guru yang digantikan</option>
                                </select>
                                <div id="infoPengganti" class="alert alert-info mt-2" style="display:none; font-size: 14px;"></div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Pilih Mata Pelajaran</label>
                                <select name="mata_pelajaran" id="mata_pelajaran" class="form-select" required>
                                    <option value="">-- Pilih Mapel --</option>
                                    <?php foreach($daftar_mapel as $mpl): ?>
                                        <option value="<?= trim($mpl); ?>"><?= trim($mpl); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mt-3 mt-md-0">
                                <label class="form-label fw-bold">Pilih Kelas</label>
                                <select name="kelas" id="kelas" class="form-select" required>
                                    <option value="">-- Pilih Kelas --</option>
                                    <?php foreach($daftar_kelas as $kls): ?>
                                        <option value="<?= trim($kls); ?>"><?= trim($kls); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mt-3 mt-md-0">
                                <label class="form-label fw-bold">Jenis Mengajar</label>
                                <select name="jenis_mengajar" id="jenis_mengajar" class="form-select" required>
                                    <option value="">-- Pilih Jenis --</option>
                                    <option value="Teori">Teori Saja</option>
                                    <option value="Praktek">Praktek Saja</option>
                                    <option value="Teori & Praktek">Teori & Praktek</option>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6" id="wrap_teori" style="display: none;">
                                <label class="form-label fw-bold text-primary"><i class="fas fa-book"></i> Materi Teori</label>
                                <textarea name="materi_teori" id="input_teori" class="form-control" rows="3" placeholder="Tuliskan materi..."></textarea>
                            </div>
                            <div class="col-md-6 mt-3 mt-md-0" id="wrap_praktek" style="display: none;">
                                <label class="form-label fw-bold text-danger"><i class="fas fa-tools"></i> Materi Praktek</label>
                                <textarea name="materi_praktek" id="input_praktek" class="form-control" rows="3" placeholder="Tuliskan materi..."></textarea>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold d-block">Pilih Jam Pelajaran</label>
                            <div class="d-flex flex-wrap gap-3">
                                <?php foreach($list_jam as $i): ?>
                                <div class="form-check">
                                    <input class="form-check-input jam-checkbox" type="checkbox" name="jam_pelajaran[]" value="<?= $i; ?>" id="jam<?= $i; ?>">
                                    <label class="form-check-label" for="jam<?= $i; ?>">Jam <?= $i; ?></label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="alert alert-info">
                            <strong>Total Mengajar: <span id="total_jam_teks" class="fs-5 text-danger">0</span> Jam Pelajaran</strong>
                            <input type="hidden" name="jumlah_jam" id="jumlah_jam_input" value="0">
                        </div>

                        <button type="submit" class="btn btn-success w-100 py-2 fs-5 shadow-sm rounded-pill" id="btnSimpan" disabled><i class="fas fa-paper-plane me-2"></i> Simpan Jurnal</button>
                    </form>
                </div>
            </div>

            <h5 class="mb-3 mt-5 text-dark fw-bold"><i class="fas fa-history text-primary"></i> Rekap Riwayat Jurnal Anda</h5>
            <div class="card shadow-sm border-0" style="border-radius: 12px; overflow: hidden;">
                <div class="card-body p-3 bg-white">
                    <div class="table-responsive">
                        <table id="tableRiwayat" class="table table-striped table-bordered align-middle w-100">
                            <thead class="table-dark">
                                <tr>
                                    <th>Waktu Mengajar</th>
                                    <th>Kelas</th>
                                    <th>Mata Pelajaran</th>
                                    <th>Jenis</th>
                                    <th>Jam & Total</th>
                                    <th>Materi Diajarkan</th>
                                    <th>Keterangan Pengganti</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(!empty($data_jurnal)): ?>
                                    <?php foreach($data_jurnal as $row): 
                                        $hari_row = $hari_indo[date('l', strtotime($row['tanggal']))];
                                        $tgl_row = date('d-m-Y', strtotime($row['tanggal']));
                                        $jam_input = date('H:i', strtotime($row['created_at']));
                                    ?>
                                    <tr>
                                        <td>
                                            <b><?= $hari_row ?>, <?= $tgl_row ?></b><br>
                                            <small class="text-muted"><i class="fas fa-clock"></i> <?= $jam_input ?> WITA</small>
                                        </td>
                                        <td><span class="badge bg-secondary"><?= htmlspecialchars($row['kelas']); ?></span></td>
                                        <td>
                                            <b><?= htmlspecialchars($row['mata_pelajaran']); ?></b>
                                            <?php if($row['status_pengganti'] == 'Ya'): ?>
                                                <br><span class="badge bg-warning text-dark mt-1" style="font-size: 0.7rem;"><i class="fas fa-exchange-alt"></i> Pengganti: <?= htmlspecialchars($row['guru_digantikan']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-primary"><?= htmlspecialchars($row['jenis_mengajar']); ?></span></td>
                                        <td>Jam <?= htmlspecialchars($row['jam_pelajaran']); ?><br><b>(<?= $row['jumlah_jam']; ?> Jam)</b></td>
                                        <td>
                                            <?php if($row['jenis_mengajar'] == 'Teori'): ?>
                                                <small><b>Teori:</b> <?= htmlspecialchars($row['materi_teori']); ?></small>
                                            <?php elseif($row['jenis_mengajar'] == 'Praktek'): ?>
                                                <small><b>Praktek:</b> <?= htmlspecialchars($row['materi_praktek']); ?></small>
                                            <?php else: ?>
                                                <small class="d-block text-primary"><b>Teori:</b> <?= htmlspecialchars($row['materi_teori']); ?></small>
                                                <small class="d-block text-danger"><b>Praktek:</b> <?= htmlspecialchars($row['materi_praktek']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            if($row['status_pengganti'] == 'Ya') {
                                                $opsi = isset($row['opsi_pengganti']) ? $row['opsi_pengganti'] : null;
                                                if($opsi == 1) {
                                                    echo '<span class="badge bg-info text-dark d-block mb-1 text-wrap text-start"><i class="fas fa-info-circle"></i> Opsi 1</span>';
                                                    echo '<small class="text-muted" style="font-size: 11px;">Mengajar mapel guru yang digantikan.</small>';
                                                } elseif($opsi == 2) {
                                                    echo '<span class="badge bg-primary d-block mb-1 text-wrap text-start"><i class="fas fa-info-circle"></i> Opsi 2</span>';
                                                    echo '<small class="text-muted" style="font-size: 11px;">Mengajar mapel Guru Pengganti sendiri.</small>';
                                                } elseif($opsi == 3) {
                                                    echo '<span class="badge bg-success d-block mb-1 text-wrap text-start"><i class="fas fa-info-circle"></i> Opsi 3</span>';
                                                    echo '<small class="text-muted" style="font-size: 11px;">Mendampingi siswa mengerjakan tugas.</small>';
                                                } else { echo '<span class="badge bg-warning text-dark">Opsi belum dipilih</span>'; }
                                            } else { echo '<span class="text-muted text-center d-block">-</span>'; }
                                            ?>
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
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    document.getElementById("menu-toggle").addEventListener("click", function(e) {
        e.preventDefault();
        document.getElementById("wrapper").classList.toggle("toggled");
    });

    $(document).ready(function() { 
        $('#tableRiwayat').DataTable({ "language": { "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json" }, "order": [], "pageLength": 10 }); 
        
        $('#guru_digantikan').select2({
            theme: 'bootstrap-5',
            placeholder: '-- Ketik & Pilih Nama Guru --',
            width: '100%'
        });
    });

    const originalMapel = <?= json_encode($daftar_mapel ?? []); ?>;
    const originalKelas = <?= json_encode($daftar_kelas ?? []); ?>;

    let digantikanMapel = [];
    let digantikanKelas = [];

    const switchPengganti = document.getElementById('switchPengganti');
    const wrapGuruDigantikan = document.getElementById('wrap_guru_digantikan');
    const inputGuruDigantikan = document.getElementById('guru_digantikan');

    if (switchPengganti) {
        switchPengganti.addEventListener('change', function() {
            if(this.checked) {
                wrapGuruDigantikan.style.display = 'block';
                inputGuruDigantikan.required = true;
            } else {
                wrapGuruDigantikan.style.display = 'none';
                inputGuruDigantikan.required = false;
                
                $('#wrap_opsi_pengganti').slideUp();
                $('#opsi_pengganti').prop('required', false).val('');
                $('#infoPengganti').hide();

                $('#guru_digantikan').val('').trigger('change.select2');
                perbaruiDropdownMapelKelas(originalMapel, originalKelas);
            }
        });
    }

    $('#guru_digantikan').on('change', function() {
        let namaGuruTerpilih = $(this).val();
        if(namaGuruTerpilih) {
            Swal.fire({ title: 'Memuat Data...', html: 'Mengambil data dari '+namaGuruTerpilih, allowOutsideClick: false, didOpen: () => { Swal.showLoading(); }});
            $.ajax({
                url: '../proses/get_guru_data.php',
                type: 'POST',
                data: { nama_guru: namaGuruTerpilih },
                dataType: 'json',
                success: function(response) {
                    Swal.close();
                    if(response.status === 'success') {
                        digantikanMapel = response.mapel;
                        digantikanKelas = response.kelas;
                        
                        $('#wrap_opsi_pengganti').slideDown();
                        $('#opsi_pengganti').prop('required', true).val('');
                        $('#infoPengganti').hide();
                        
                        $('#mata_pelajaran').html('<option value="">-- Menunggu Opsi Dipilih --</option>');
                        $('#kelas').html('<option value="">-- Menunggu Opsi Dipilih --</option>');
                    } else {
                        Swal.fire('Ups!', 'Gagal mengambil data guru tersebut.', 'error');
                    }
                },
                error: function() {
                    Swal.fire('Error', 'Terjadi kesalahan koneksi ke server.', 'error');
                }
            });
        }
    });

    $('#opsi_pengganti').on('change', function() {
        let opsi = $(this).val();
        let namaGuru = $('#guru_digantikan').val();
        let infoBox = $('#infoPengganti');

        if(opsi == '1') {
            perbaruiDropdownMapelKelas(digantikanMapel, digantikanKelas);
            infoBox.html('<strong>Info:</strong> Anda akan mengajar Mata Pelajaran milik <b>' + namaGuru + '</b> di kelasnya.').slideDown();
        } else if(opsi == '2') {
            perbaruiDropdownMapelKelas(originalMapel, digantikanKelas);
            infoBox.html('<strong>Info:</strong> Anda menggunakan Mata Pelajaran <b>Anda sendiri</b>, tetapi mengajar di kelas milik <b>' + namaGuru + '</b>.').slideDown();
        } else if(opsi == '3') {
            perbaruiDropdownMapelKelas(digantikanMapel, digantikanKelas);
            infoBox.html('<strong>Info:</strong> Mendampingi siswa mengerjakan tugas dari <b>' + namaGuru + '</b>.').slideDown();
            
            $('#jenis_mengajar').val('Teori').trigger('change');
            $('#input_teori').val('Mendampingi siswa mengerjakan tugas yang diberikan oleh Bpk/Ibu ' + namaGuru);
        } else {
            infoBox.slideUp();
            $('#mata_pelajaran').html('<option value="">-- Menunggu Opsi Dipilih --</option>');
            $('#kelas').html('<option value="">-- Menunggu Opsi Dipilih --</option>');
        }
    });

    function perbaruiDropdownMapelKelas(mapelArray, kelasArray) {
        let opsiMapel = '<option value="">-- Pilih Mapel --</option>';
        if(mapelArray) { mapelArray.forEach(function(m) { opsiMapel += '<option value="' + m + '">' + m + '</option>'; }); }
        $('#mata_pelajaran').html(opsiMapel);

        let opsiKelas = '<option value="">-- Pilih Kelas --</option>';
        if(kelasArray) { kelasArray.forEach(function(k) { opsiKelas += '<option value="' + k + '">' + k + '</option>'; }); }
        $('#kelas').html(opsiKelas);
    }

    const statusLokasiJurnal = '<?= $status_lokasi_jurnal ?? "Nonaktif"; ?>';
    const schoolLat = <?= $pengaturan['latitude'] ?? 0; ?>;
    const schoolLng = <?= $pengaturan['longitude'] ?? 0; ?>;
    const radiusLimit = <?= $pengaturan['radius'] ?? 0; ?>;
    const btnSimpan = document.getElementById('btnSimpan');
    const lokasiStatus = document.getElementById('lokasi-status');
    
    function tanganiErrorGPS(error) {
        let pesanPeringatan = '';
        switch(error.code) {
            case error.PERMISSION_DENIED: pesanPeringatan = "Anda memblokir akses lokasi! Izinkan di browser lalu Refresh."; break;
            case error.POSITION_UNAVAILABLE: pesanPeringatan = "<b>GPS HP ANDA MATI!</b><br>Nyalakan GPS HP lalu Refresh."; break;
            case error.TIMEOUT: pesanPeringatan = "Waktu pencarian lokasi habis. Cari area terbuka lalu Refresh."; break;
            default: pesanPeringatan = "Terjadi kesalahan sistem GPS."; break;
        }
        if(lokasiStatus) {
            lokasiStatus.className = 'alert alert-danger text-center shadow-sm rounded-4';
            lokasiStatus.innerHTML = '<i class="fas fa-exclamation-triangle fa-2x mb-2 text-danger"></i><br><span class="fw-bold fs-6">' + pesanPeringatan + '</span>';
        }
        Swal.fire({ icon: 'error', title: 'GPS Mati!', html: pesanPeringatan, confirmButtonText: '<i class="fas fa-sync"></i> Saya Sudah Menyalakan GPS', allowOutsideClick: false }).then((result) => { if (result.isConfirmed) { window.location.reload(); } });
    }

    function mintaLokasiJurnal(akurasiTinggi) {
        const opsi = { enableHighAccuracy: akurasiTinggi, timeout: akurasiTinggi ? 15000 : 20000, maximumAge: 0 };
        navigator.geolocation.getCurrentPosition(
            function(position) {
                if(!lokasiStatus) return;
                const userLat = position.coords.latitude; 
                const userLng = position.coords.longitude;
                if (statusLokasiJurnal === 'Aktif') {
                    const distance = getDistanceFromLatLonInM(schoolLat, schoolLng, userLat, userLng);
                    if (distance <= radiusLimit) {
                        lokasiStatus.className = 'alert alert-success text-center fw-bold shadow-sm rounded-4';
                        lokasiStatus.innerHTML = '<i class="fas fa-check-circle fa-lg me-2"></i> Lokasi Terverifikasi!';
                        if(btnSimpan) btnSimpan.disabled = false;
                    } else {
                        lokasiStatus.className = 'alert alert-danger text-center fw-bold shadow-sm rounded-4';
                        lokasiStatus.innerHTML = '<i class="fas fa-times-circle fa-lg me-2"></i> Di luar radius sekolah (' + Math.round(distance) + ' meter). Tidak bisa mengisi jurnal!';
                    }
                } else {
                    lokasiStatus.className = 'alert alert-info text-center fw-bold shadow-sm rounded-4';
                    lokasiStatus.innerHTML = '<i class="fas fa-info-circle fa-lg me-2"></i> Mode Bebas Lokasi aktif.';
                    if(btnSimpan) btnSimpan.disabled = false;
                }
            }, 
            function(error) {
                if (akurasiTinggi && (error.code === error.TIMEOUT || error.code === error.POSITION_UNAVAILABLE)) {
                    if(lokasiStatus) lokasiStatus.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Sinyal satelit lemah, mencoba lewat jaringan seluler...';
                    mintaLokasiJurnal(false);
                } else {
                    tanganiErrorGPS(error);
                }
            }, 
            opsi
        );
    }

    if (navigator.geolocation) { mintaLokasiJurnal(true); } else { if(lokasiStatus) lokasiStatus.innerHTML = 'Browser tidak mendukung GPS.'; }

    function getDistanceFromLatLonInM(lat1, lon1, lat2, lon2) {
        var R = 6371; var dLat = deg2rad(lat2-lat1); var dLon = deg2rad(lon2-lon1); 
        var a = Math.sin(dLat/2) * Math.sin(dLat/2) + Math.cos(deg2rad(lat1)) * Math.cos(deg2rad(lat2)) * Math.sin(dLon/2) * Math.sin(dLon/2); 
        return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a))) * 1000; 
    }
    function deg2rad(deg) { return deg * (Math.PI/180) }

    const checkboxes = document.querySelectorAll('.jam-checkbox');
    const totalTeks = document.getElementById('total_jam_teks');
    const totalInput = document.getElementById('jumlah_jam_input');
    checkboxes.forEach(box => { 
        box.addEventListener('change', function() { 
            let count = 0; 
            checkboxes.forEach(b => { if(b.checked) count++; }); 
            if(totalTeks) totalTeks.innerText = count; 
            if(totalInput) totalInput.value = count; 
        }); 
    });

    const selectJenis = document.getElementById('jenis_mengajar');
    const wrapTeori = document.getElementById('wrap_teori');
    const wrapPraktek = document.getElementById('wrap_praktek');
    const inputTeori = document.getElementById('input_teori');
    const inputPraktek = document.getElementById('input_praktek');

    if(selectJenis) {
        selectJenis.addEventListener('change', function() {
            const val = this.value;
            if(val === 'Teori') { wrapTeori.style.display = 'block'; wrapPraktek.style.display = 'none'; inputTeori.required = true; inputPraktek.required = false; } 
            else if(val === 'Praktek') { wrapTeori.style.display = 'none'; wrapPraktek.style.display = 'block'; inputTeori.required = false; inputPraktek.required = true; } 
            else if(val === 'Teori & Praktek') { wrapTeori.style.display = 'block'; wrapPraktek.style.display = 'block'; inputTeori.required = true; inputPraktek.required = true; } 
            else { wrapTeori.style.display = 'none'; wrapPraktek.style.display = 'none'; inputTeori.required = false; inputPraktek.required = false; }
        });
    }

    const formJurnal = document.getElementById('formJurnal');
    if(formJurnal) {
        formJurnal.addEventListener('submit', function(e) {
            if(totalInput.value == 0) { e.preventDefault(); Swal.fire('Peringatan!', 'Silakan pilih minimal 1 Jam Pelajaran.', 'warning'); }
        });
    }
</script>
</body>
</html>