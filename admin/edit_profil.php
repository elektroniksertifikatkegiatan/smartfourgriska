<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php"); exit;
}

$user_id = $_SESSION['user_id'];
$pesan = '';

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
        header("Location: edit_profil.php"); exit;
    }
}

$stmtAllThn = $conn->query("SELECT * FROM tahun_pelajaran ORDER BY nama_tahun DESC, semester DESC");
$semua_tahun = $stmtAllThn->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_profil'])) {
    $new_username = trim($_POST['username']);
    $new_password = $_POST['password']; 
    $new_nama_aplikasi = trim($_POST['nama_aplikasi']);

    $stmtCheck = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
    $stmtCheck->execute([$new_username, $user_id]);
    
    if ($stmtCheck->rowCount() > 0) {
        $pesan = "<div class='alert alert-danger border-0 shadow-sm'><i class='fas fa-times-circle me-2'></i>Username sudah digunakan! Silakan pilih yang lain.</div>";
    } else {
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $sql = "UPDATE users SET username = ?, password = ? WHERE id = ?";
            $stmtUpdate = $conn->prepare($sql);
            $execAkun = $stmtUpdate->execute([$new_username, $hashed_password, $user_id]);
        } else {
            $sql = "UPDATE users SET username = ? WHERE id = ?";
            $stmtUpdate = $conn->prepare($sql);
            $execAkun = $stmtUpdate->execute([$new_username, $user_id]);
        }

        $stmtPengaturan = $conn->prepare("UPDATE pengaturan SET nama_aplikasi = ? WHERE id = 1");
        $execPengaturan = $stmtPengaturan->execute([$new_nama_aplikasi]);

        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'])) {
                move_uploaded_file($_FILES['logo']['tmp_name'], '../logo.png');
            }
        }

        if (isset($_FILES['kop_surat']) && $_FILES['kop_surat']['error'] === UPLOAD_ERR_OK) {
            $ext_kop = strtolower(pathinfo($_FILES['kop_surat']['name'], PATHINFO_EXTENSION));
            if (in_array($ext_kop, ['png', 'jpg', 'jpeg', 'webp'])) {
                move_uploaded_file($_FILES['kop_surat']['tmp_name'], '../kop_surat.png');
            }
        }

        if ($execAkun && $execPengaturan) {
            $pesan = "<div class='alert alert-success border-0 shadow-sm'><i class='fas fa-check-circle me-2'></i>Profil, Pengaturan, & Gambar berhasil diperbarui!</div>";
        } else {
            $pesan = "<div class='alert alert-danger border-0 shadow-sm'><i class='fas fa-times-circle me-2'></i>Gagal menyimpan perubahan ke database.</div>";
        }
    }
}

$stmtUser = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmtUser->execute([$user_id]);
$admin = $stmtUser->fetch();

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
    <title>Edit Profil Admin - <?= htmlspecialchars($nama_aplikasi); ?></title>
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
        .card-setting { border: none; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.04); overflow: hidden; background: #fff; }
        .form-control { border-radius: 8px; border: 1.5px solid #e2e8f0; padding: 12px 15px; }
        .form-control:focus { border-color: #144272; box-shadow: 0 0 0 0.25rem rgba(20, 66, 114, 0.1); }
        .img-preview { object-fit: contain; border-radius: 10px; border: 2px dashed #cbd5e1; padding: 5px; background: #f8fafc; }
        .logo-preview { width: 120px; height: 120px; }
        .kop-preview { width: 100%; height: auto; max-height: 150px; }
        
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
                <span style="font-size: 1.1rem; flex: 1;"><?= htmlspecialchars($nama_aplikasi); ?></span>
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
                <a href="pengaturan.php" class="list-group-item"><i class="fas fa-map-marked-alt"></i> Pengaturan Sistem</a>
                <a href="edit_profil.php" class="list-group-item active"><i class="fas fa-user-cog"></i> Edit Profil & Logo</a>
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
                <h3 class="fw-bold mb-4 text-dark"><i class="fas fa-user-edit text-primary me-2"></i> Pengaturan Profil & Identitas</h3>
                
                <?= $pesan; ?>

                <div class="row">
                    <div class="col-lg-8 mx-auto">
                        <div class="card card-setting p-4">
                            <form method="POST" action="" enctype="multipart/form-data">
                                
                                <h5 class="fw-bold text-dark mb-4 border-bottom pb-2">Kredensial Akun Login</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-4">
                                        <label class="form-label fw-bold text-muted">Username (ID Akun)</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light"><i class="fas fa-user text-secondary"></i></span>
                                            <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($admin['username']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-4">
                                        <label class="form-label fw-bold text-muted">Kata Sandi Baru</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light"><i class="fas fa-lock text-secondary"></i></span>
                                            <input type="password" name="password" id="password_input" class="form-control" placeholder="Ketik kata sandi baru...">
                                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword()"><i class="fas fa-eye" id="eye_icon"></i></button>
                                        </div>
                                        <small class="text-danger fw-bold"><i class="fas fa-info-circle"></i> Kosongkan jika tidak ganti sandi.</small>
                                    </div>
                                </div>

                                <h5 class="fw-bold text-dark mt-4 mb-4 border-bottom pb-2">Identitas Aplikasi</h5>
                                <div class="mb-4">
                                    <label class="form-label fw-bold text-muted">Nama Singkat Aplikasi</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="fas fa-font text-secondary"></i></span>
                                        <input type="text" name="nama_aplikasi" class="form-control" value="<?= htmlspecialchars($nama_aplikasi); ?>" required>
                                    </div>
                                </div>

                                <h5 class="fw-bold text-dark mt-4 mb-4 border-bottom pb-2">Gambar & Dokumen (Opsional)</h5>
                                
                                <div class="d-flex align-items-center mb-4">
                                    <div class="me-4">
                                        <img src="../logo.png?v=<?= time() ?>" alt="Logo Aplikasi" class="img-preview logo-preview" onerror="this.src='https://via.placeholder.com/120?text=No+Logo'">
                                    </div>
                                    <div class="flex-grow-1">
                                        <label class="form-label fw-bold text-muted">Ganti Logo Aplikasi</label>
                                        <input type="file" name="logo" class="form-control" accept="image/png, image/jpeg, image/jpg, image/webp">
                                        <small class="text-muted d-block mt-1">Biarkan kosong jika tidak ingin mengubah logo saat ini.</small>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-bold text-muted">Ganti Gambar Kop Surat Laporan</label>
                                    <input type="file" name="kop_surat" class="form-control mb-3" accept="image/png, image/jpeg, image/jpg, image/webp">
                                    
                                    <label class="form-label fw-bold text-muted small">Preview Kop Surat Saat Ini:</label><br>
                                    <img src="../kop_surat.png?v=<?= time() ?>" alt="Kop Surat" class="img-preview kop-preview" onerror="this.outerHTML='<div class=\'alert alert-secondary border-0 p-3 text-center\'><i class=\'fas fa-image fa-2x mb-2 text-muted\'></i><br><small>Belum ada gambar Kop Surat yang diunggah.</small></div>'">
                                    <small class="text-muted d-block mt-2">Biarkan kotak unggahan kosong jika tidak ingin mengubah gambar kop surat yang sudah ada.</small>
                                </div>

                                <div class="d-grid mt-5">
                                    <button type="submit" name="simpan_profil" class="btn btn-primary py-3 rounded-pill fw-bold shadow-sm" style="background: linear-gradient(135deg, #0A2647 0%, #144272 100%); border: none;">
                                        <i class="fas fa-save me-2"></i> Simpan Semua Perubahan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script> 
        document.getElementById("menu-toggle").addEventListener("click", function(e) { e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled"); }); 
        
        function togglePassword() {
            var passInput = document.getElementById("password_input");
            var eyeIcon = document.getElementById("eye_icon");
            if (passInput.type === "password") {
                passInput.type = "text";
                eyeIcon.classList.remove("fa-eye");
                eyeIcon.classList.add("fa-eye-slash");
            } else {
                passInput.type = "password";
                eyeIcon.classList.remove("fa-eye-slash");
                eyeIcon.classList.add("fa-eye");
            }
        }
    </script>
</body>
</html>