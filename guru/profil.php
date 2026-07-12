<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php"); exit;
}

// Cek Sesi Tahun Pelajaran (Hanya untuk UI Topbar)
$thn_id = $_SESSION['thn_id'] ?? 0;

$stmtApp = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1 LIMIT 1");
$app = $stmtApp->fetch();
$nama_aplikasi = !empty($app['nama_aplikasi']) ? htmlspecialchars($app['nama_aplikasi']) : 'Smart Fourgriska';
$logo_version = file_exists('../logo.png') ? filemtime('../logo.png') : '1';

// Ambil data guru dan akun user
$stmt = $conn->prepare("SELECT g.*, u.username FROM guru g JOIN users u ON g.user_id = u.id WHERE g.user_id = :user_id");
$stmt->execute([':user_id' => $_SESSION['user_id']]);
$guru = $stmt->fetch();

$foto_profil = !empty($guru['foto_profil']) ? "../admin/proxy_foto.php?id=" . $guru['foto_profil'] : "https://ui-avatars.com/api/?name=" . urlencode($guru['nama_lengkap']) . "&background=0D8ABC&color=fff&size=128";

// Data untuk dropdown Topbar
$stmtAllThn = $conn->query("SELECT * FROM tahun_pelajaran ORDER BY nama_tahun DESC, semester DESC");
$semua_tahun = $stmtAllThn->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - <?= $nama_aplikasi; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', Roboto, Arial, sans-serif; background-color: #f4f7f6; overflow-x: hidden; }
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
        .topbar { background-color: #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 15px 30px; }
        .btn-toggle { background: transparent; border: none; font-size: 1.5rem; color: #0A2647; cursor: pointer; }
        
        .bg-gradient-premium { background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); padding: 40px 0 80px 0; border-radius: 0 0 30px 30px; }
        .avatar-profile { width: 150px; height: 150px; object-fit: cover; border-radius: 50%; border: 5px solid rgba(255,255,255,0.8); box-shadow: 0 8px 20px rgba(0,0,0,0.2); margin-top: -75px; background: #fff; }
        .premium-card { background: #ffffff; border-radius: 20px; border: none; box-shadow: 0 15px 35px rgba(0,0,0,0.08); padding: 30px; }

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
                <a href="absensi_siswa.php" class="list-group-item"><i class="fas fa-user-check"></i> Input Absensi</a>
                <a href="rekap_absensi_siswa.php" class="list-group-item"><i class="fas fa-calendar-alt"></i> Rekap Absensi</a>
                <a href="penilaian_siswa.php" class="list-group-item"><i class="fas fa-star"></i> Penilaian Siswa</a>
                
                <small class="text-uppercase px-4 pb-2 pt-4 text-white-50" style="font-size: 0.75rem;">Aktivitas Mandiri</small>
                <a href="absensi.php" class="list-group-item"><i class="fas fa-camera"></i> Absen Kehadiran</a>
                <a href="jurnal.php" class="list-group-item"><i class="fas fa-book-open"></i> Jurnal Mengajar</a>
                <a href="profil.php" class="list-group-item active"><i class="fas fa-user-edit"></i> Edit Profil</a>
                <div class="mt-4 px-4 pb-4">
                    <a href="../logout.php" class="btn btn-danger w-100" style="border-radius: 8px;"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
                </div>
            </div>
        </div>

        <div id="page-content-wrapper">
            <nav class="topbar d-flex justify-content-between align-items-center flex-wrap sticky-top">
                <div class="d-flex align-items-center mb-2 mb-md-0">
                    <button class="btn-toggle me-3" id="menu-toggle"><i class="fas fa-bars"></i></button>
                    <span class="fw-bold text-dark d-none d-sm-inline"><i class="fas fa-user-edit text-primary me-2"></i> Pengaturan Akun</span>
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

            <div class="bg-gradient-premium text-center text-white">
                <div class="container">
                    <h2 class="fw-bold mt-2">Profil Pengguna</h2>
                    <p class="text-light opacity-75">Perbarui informasi kredensial dan foto profil Anda</p>
                </div>
            </div>

            <div class="container-fluid px-4 mb-5" style="margin-top: -50px;">
                <div class="row justify-content-center">
                    <div class="col-md-10 col-lg-8">
                        <div class="premium-card text-center">
                            <img src="<?= $foto_profil; ?>" class="avatar-profile mb-3" alt="Foto Profil">
                            <h4 class="fw-bold text-dark mb-4"><?= htmlspecialchars($guru['nama_lengkap']); ?></h4>

                            <form action="../proses/proses_profil.php" method="POST" enctype="multipart/form-data" id="formProfil" class="text-start">
                                <input type="hidden" name="guru_id" value="<?= $guru['id']; ?>">
                                <input type="hidden" name="nama_guru" value="<?= htmlspecialchars($guru['nama_lengkap']); ?>">
                                
                                <h6 class="fw-bold text-primary border-bottom pb-2 mb-3"><i class="fas fa-camera"></i> Foto Profil Baru</h6>
                                <div class="mb-4">
                                    <input class="form-control" type="file" name="foto" id="foto" accept="image/jpeg, image/png, image/jpg">
                                    <small class="text-muted">Biarkan kosong jika tidak ingin mengubah foto. Format: JPG/PNG.</small>
                                </div>

                                <h6 class="fw-bold text-primary border-bottom pb-2 mb-3"><i class="fas fa-lock"></i> Kredensial Login</h6>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Username</label>
                                    <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($guru['username']); ?>" required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Password Baru</label>
                                    <input type="password" name="password" class="form-control" placeholder="Ketik password baru...">
                                    <small class="text-muted">Biarkan kosong jika tidak ingin mengubah password.</small>
                                </div>

                                <h6 class="fw-bold text-danger border-bottom pb-2 mb-3"><i class="fas fa-ban"></i> Informasi Akademik (Dikunci)</h6>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">ID Guru</label>
                                    <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($guru['nip']); ?>" readonly>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Mata Pelajaran Diampu</label>
                                    <textarea class="form-control bg-light" rows="2" readonly><?= htmlspecialchars($guru['mata_pelajaran'] ?? 'Belum diatur Admin'); ?></textarea>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Kelas Diajar</label>
                                    <textarea class="form-control bg-light" rows="2" readonly><?= htmlspecialchars($guru['kelas_diajar'] ?? 'Belum diatur Admin'); ?></textarea>
                                    <small class="text-danger">Hubungi Admin untuk mengubah data akademik.</small>
                                </div>

                                <button type="submit" class="btn btn-success w-100 rounded-pill py-2 fw-bold" id="btnSimpan">
                                    <i class="fas fa-save"></i> Simpan Perubahan
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.getElementById("menu-toggle").addEventListener("click", function(e) {
            e.preventDefault(); document.getElementById("wrapper").classList.toggle("toggled");
        });

        document.getElementById('formProfil').addEventListener('submit', function() {
            const btn = document.getElementById('btnSimpan');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sedang Menyimpan ke Sistem...';
            btn.classList.add('disabled');
        });

        <?php if(isset($_SESSION['pesan_profil'])): ?>
            Swal.fire({ icon: '<?= $_SESSION['pesan_profil']['status']; ?>', title: '<?= $_SESSION['pesan_profil']['status'] == "success" ? "Berhasil!" : "Gagal!"; ?>', text: '<?= $_SESSION['pesan_profil']['pesan']; ?>' });
            <?php unset($_SESSION['pesan_profil']); ?>
        <?php endif; ?>
    </script>
</body>
</html>