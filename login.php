<?php
session_start();
require_once 'config/koneksi.php';

// Ambil Nama Aplikasi & Pengaturan Pengumuman
try {
    $stmtApp = $conn->query("SELECT nama_aplikasi, pengumuman_status, pengumuman_file FROM pengaturan WHERE id = 1");
    $app = $stmtApp->fetch();
    $nama_aplikasi = !empty($app['nama_aplikasi']) ? $app['nama_aplikasi'] : 'Smart 4G';
    $flyer_status = isset($app['pengumuman_status']) ? $app['pengumuman_status'] : 'Nonaktif';
    $flyer_file = isset($app['pengumuman_file']) ? $app['pengumuman_file'] : '';
} catch (PDOException $e) {
    $nama_aplikasi = 'Smart 4G';
    $flyer_status = 'Nonaktif';
    $flyer_file = '';
}
$logo_path = 'logo.png';
$logo_version = file_exists($logo_path) ? filemtime($logo_path) : '1';

$is_locked = false;
$sisa_waktu = 0;
$error_msg = '';

// SISTEM KEAMANAN: LOGIN LOCKOUT
if (isset($_SESSION['lockout_time'])) {
    $waktu_berlalu = time() - $_SESSION['lockout_time'];
    $batas_waktu = 300; 
    if ($waktu_berlalu < $batas_waktu) {
        $is_locked = true;
        $sisa_waktu = ceil(($batas_waktu - $waktu_berlalu) / 60);
        $error_msg = "Sistem Mendeteksi Serangan.<br>Akun dibekukan. Coba lagi dalam <b>$sisa_waktu menit</b>.";
    } else {
        unset($_SESSION['lockout_time']);
        unset($_SESSION['login_attempts']);
        unset($_SESSION['error_msg']);
        $is_locked = false;
    }
}

if (!$is_locked && isset($_SESSION['error_msg'])) {
    $error_msg = $_SESSION['error_msg'];
    unset($_SESSION['error_msg']);
}

// PROSES LOGIN (Post/Redirect/Get)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$is_locked) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    try {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            unset($_SESSION['login_attempts']);
            unset($_SESSION['lockout_time']);
            unset($_SESSION['error_msg']);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'admin') { header("Location: admin/dashboard.php"); exit; } 
            elseif ($user['role'] === 'guru') { header("Location: guru/dashboard.php"); exit; }
        } else {
            $_SESSION['login_attempts'] = isset($_SESSION['login_attempts']) ? $_SESSION['login_attempts'] + 1 : 1;

            if ($_SESSION['login_attempts'] >= 3) {
                $_SESSION['lockout_time'] = time(); 
                $_SESSION['error_msg'] = "Terlalu banyak percobaan gagal!<br>Sistem membekukan halaman ini. Tunggu <b>5 menit</b>.";
            } else {
                $sisa_coba = 3 - $_SESSION['login_attempts'];
                if ($sisa_coba == 1) { $_SESSION['error_msg'] = "Username atau Password salah!<br><b>(Peringatan: Sisa 1 percobaan lagi)</b>"; } 
                else { $_SESSION['error_msg'] = "Username atau Password salah!<br>(Sisa $sisa_coba percobaan lagi)"; }
            }
            header("Location: login.php"); exit;
        }
    } catch (PDOException $e) {
        $_SESSION['error_msg'] = "Terjadi kesalahan pada server.";
        header("Location: login.php"); exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Login - <?= htmlspecialchars($nama_aplikasi); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0; padding: 0;
            font-family: 'Montserrat', sans-serif;
            background: radial-gradient(circle at top right, #0a3d7a 0%, #031429 60%, #010a17 100%);
            width: 100vw; height: 100vh;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            position: relative; overflow: hidden; color: #fff;
        }

        .cyber-grid {
            position: absolute; bottom: -20%; left: -10%; width: 70%; height: 80%;
            background-image: linear-gradient(rgba(0, 168, 255, 0.15) 1px, transparent 1px), linear-gradient(90deg, rgba(0, 168, 255, 0.15) 1px, transparent 1px);
            background-size: 40px 40px; transform: perspective(600px) rotateX(60deg) rotateZ(-30deg);
            transform-origin: bottom left; mask-image: radial-gradient(ellipse at bottom left, rgba(0,0,0,1) 10%, rgba(0,0,0,0) 70%); -webkit-mask-image: radial-gradient(ellipse at bottom left, rgba(0,0,0,1) 10%, rgba(0,0,0,0) 70%);
            z-index: 0; pointer-events: none;
        }

        #stars-container { position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 0; pointer-events: none; }
        .star {
            position: absolute; background-color: #fff; border-radius: 50%;
            box-shadow: 0 0 10px 2px rgba(255, 255, 255, 0.8); animation: twinkle infinite ease-in-out;
        }
        @keyframes twinkle { 0%, 100% { opacity: 0.1; transform: scale(0.8); } 50% { opacity: 1; transform: scale(1.2); box-shadow: 0 0 15px 3px rgba(0, 168, 255, 0.9); } }

        .login-wrapper {
            display: flex; width: 900px; max-width: 95%;
            background: rgba(255, 255, 255, 0.05); border-radius: 25px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.5), 0 0 40px rgba(0, 168, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.1); overflow: hidden;
            z-index: 10; backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px); margin: 0 auto; 
        }

        .panel-kiri {
            flex: 1.1; padding: 50px 40px; display: flex; flex-direction: column;
            justify-content: center; align-items: center; text-align: center;
            border-right: 1px solid rgba(255, 255, 255, 0.1); position: relative;
        }
        
        .logo-box { margin-bottom: 25px; filter: drop-shadow(0 10px 15px rgba(0,0,0,0.5)); }
        .logo-box img { width: 110px; height: 110px; }

        .app-title { font-size: 1.6rem; font-weight: 800; line-height: 1.4; margin-bottom: 8px; text-shadow: 0 4px 10px rgba(0,0,0,0.5); letter-spacing: 0.5px; white-space: nowrap; }
        .app-highlight { color: #38bdf8; font-weight: 900; display: block; margin-top: 5px; font-size: 1.6rem; }

        .panel-kanan { flex: 1; background: #ffffff; padding: 50px 45px; display: flex; flex-direction: column; justify-content: center; color: #1e293b; }
        .form-container { display: flex; flex-direction: column; justify-content: center; flex: 1; }
        .form-label { font-weight: 700; color: #0f172a; font-size: 0.95rem; }
        .input-group-text { background: #f8fafc; border: 1.5px solid #e2e8f0; border-right: none; color: #64748b; }
        .form-control { background: #f8fafc; border: 1.5px solid #e2e8f0; border-left: none; padding: 14px 20px 14px 0; font-size: 1.05rem; font-weight: 500; color: #0f172a; transition: all 0.3s; }
        .form-control:focus { background: #ffffff; border-color: #0ea5e9; box-shadow: none; }
        .input-group:focus-within .input-group-text { background: #ffffff; border-color: #0ea5e9; color: #0ea5e9; }
        .input-group:focus-within .form-control { border-color: #0ea5e9; }

        .btn-login {
            background: #0A2647; border: none; border-radius: 12px; padding: 15px;
            font-size: 1.1rem; font-weight: 800; color: #fff; width: 100%; transition: all 0.3s;
            margin-top: 15px; box-shadow: 0 8px 15px rgba(10, 38, 71, 0.2); letter-spacing: 0.5px;
        }
        .btn-login:hover { background: #144272; transform: translateY(-2px); box-shadow: 0 12px 20px rgba(10,38,71,0.3); color: #fff; }
        .btn-login:disabled { background: #94a3b8; transform: none; box-shadow: none; cursor: not-allowed; }

        .toggle-password { cursor: pointer; border-left: none !important; border: 1.5px solid #e2e8f0; border-radius: 0 10px 10px 0; }
        .input-group:focus-within .toggle-password { border-color: #0ea5e9; background: #ffffff; }

        .alert-custom { border-radius: 12px; font-size: 0.95rem; font-weight: 600; border: none; text-align: center; }
        .alert-warning-custom { background-color: #fef3c7; color: #92400e; }
        .alert-danger-custom { background-color: #fee2e2; color: #991b1b; }

        .footer-desktop { color: rgba(255, 255, 255, 0.6); font-size: 0.85rem; font-weight: 500; margin-top: 20px; z-index: 10; text-align: center; line-height: 1.6; }
        .footer-desktop a { color: #38bdf8; text-decoration: none; font-weight: 700; transition: color 0.3s; }
        .footer-desktop a:hover { color: #7dd3fc; text-decoration: underline; }

        @media (max-width: 768px) {
            body { display: flex; height: 100dvh; width: 100vw; overflow: hidden; } 
            .login-wrapper { flex-direction: column; width: 100vw; height: 100dvh; max-width: 100vw; border-radius: 0; border: none; margin: 0; box-shadow: none; }
            .panel-kiri { padding: 40px 15px 25px 15px; border-right: none; flex: 0.45; justify-content: flex-end; }
            .logo-box { margin-bottom: 12px; }
            .logo-box img { width: 70px; height: 70px; }
            .app-title { font-size: 1.25rem; margin-bottom: 0; line-height: 1.3; white-space: normal; } 
            .app-highlight { font-size: 1.25rem; margin-top: 2px; }
            
            .panel-kanan { border-radius: 30px 30px 0 0; flex: 0.55; padding: 25px 25px 20px 25px; box-shadow: 0 -10px 25px rgba(0,0,0,0.15); justify-content: space-between; }
            .form-container { margin-top: auto; margin-bottom: auto; }
            .panel-kanan h4 { font-size: 1.2rem; margin-bottom: 2px; }
            .panel-kanan p { font-size: 0.8rem; margin-bottom: 10px; }
            .form-label { font-size: 0.85rem; margin-bottom: 2px; }
            .form-control { padding: 10px 15px 10px 0; font-size: 0.95rem; }
            .input-group-text { padding: 10px 15px; }
            .btn-login { padding: 12px; font-size: 1rem; margin-top: 0px; }
            .alert-custom { font-size: 0.8rem; padding: 10px; margin-bottom: 10px !important; }
            
            .footer-mobile { color: #64748b; font-size: 0.8rem; text-align: center; padding-bottom: 5px; }
            .footer-mobile a { color: #0ea5e9; text-decoration: none; font-weight: 700; }
            .cyber-grid { opacity: 0.4; }
        }

        /* =========================================================
           CSS KHUSUS UNTUK POP-UP PENGUMUMAN GOOGLE DRIVE
           ========================================================= */
        .flyer-overlay {
            position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
            background: rgba(0, 0, 0, 0.8); backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            display: flex; justify-content: center; align-items: center;
            z-index: 9999; animation: fadeIn 0.4s ease-out;
        }
        .flyer-box {
            position: relative; max-width: 90%; max-height: 85vh;
            background: transparent; border-radius: 15px;
            animation: scaleUp 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 25px 50px rgba(0,0,0,0.5);
        }
        .flyer-box img {
            max-width: 100%; max-height: 85vh; border-radius: 15px;
            object-fit: contain; display: block; border: 2px solid rgba(255,255,255,0.2);
            /* Menghapus background putih agar gambar berlatar transparan tetap elegan */
            background-color: transparent; 
        }
        .flyer-close-btn {
            position: absolute; top: -15px; right: -15px;
            width: 40px; height: 40px; background: #ef4444; color: #fff;
            border: 2px solid #fff; border-radius: 50%; font-size: 1.2rem;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; box-shadow: 0 5px 15px rgba(0,0,0,0.3);
            transition: all 0.3s; z-index: 10000;
        }
        .flyer-close-btn:hover { background: #dc2626; transform: scale(1.1); }
        
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes scaleUp { from { transform: scale(0.7); opacity: 0; } to { transform: scale(1); opacity: 1; } }
    </style>
</head>
<body>

    <div class="cyber-grid"></div>
    <div id="stars-container"></div>

    <?php if ($flyer_status === 'Aktif' && !empty($flyer_file)): ?>
    <div id="flyerModal" class="flyer-overlay" onclick="tutupFlyer(event)">
        <div class="flyer-box">
            <button class="flyer-close-btn" onclick="tutupFlyer(event, true)"><i class="fas fa-times"></i></button>
            <img src="<?= htmlspecialchars($flyer_file); ?>" alt="Pengumuman Penting" onerror="this.src='<?= $logo_path; ?>?v=<?= $logo_version; ?>';">
        </div>
    </div>
    <script>
        function tutupFlyer(event, forceClose = false) {
            if (forceClose || event.target.id === 'flyerModal') {
                document.getElementById('flyerModal').style.display = 'none';
            }
        }
    </script>
    <?php endif; ?>

    <div class="login-wrapper">
        <div class="panel-kiri">
            <div class="logo-box">
                <img src="<?= $logo_path; ?>?v=<?= $logo_version; ?>" alt="Logo" onerror="this.outerHTML='<i class=\'fas fa-school text-white\' style=\'font-size: 4rem;\'></i>'">
            </div>
            <div class="app-title">
                Sistem Manajemen<br>Administrasi Guru Terpadu
                <span class="app-highlight"><?= htmlspecialchars($nama_aplikasi); ?></span>
            </div>
        </div>

        <div class="panel-kanan">
            <div class="form-container">
                <div class="mb-4 text-center">
                    <h4 class="fw-bold" style="color: #0A2647;">Selamat Datang</h4>
                    <p class="text-muted small fw-semibold">Silakan masuk menggunakan akun Anda</p>
                </div>

                <?php if (!empty($error_msg)): ?>
                    <div class="alert alert-custom <?= $is_locked ? 'alert-danger-custom' : 'alert-warning-custom'; ?> shadow-sm mb-4">
                        <i class="fas <?= $is_locked ? 'fa-lock fa-lg mb-2' : 'fa-exclamation-circle'; ?>"></i><br>
                        <?= $error_msg; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label">Username / ID Akun</label>
                        <div class="input-group">
                            <span class="input-group-text" style="border-radius: 12px 0 0 12px;"><i class="fas fa-user"></i></span>
                            <input type="text" name="username" class="form-control" style="border-radius: 0 12px 12px 0;" placeholder="Ketik username" required <?= $is_locked ? 'disabled' : 'autofocus'; ?>>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text" style="border-radius: 12px 0 0 12px;"><i class="fas fa-key"></i></span>
                            <input type="password" name="password" id="password" class="form-control" style="border-right: none;" placeholder="Ketik password" required <?= $is_locked ? 'disabled' : ''; ?>>
                            <span class="input-group-text toggle-password" id="togglePassword" <?= $is_locked ? 'style="pointer-events: none;"' : ''; ?>><i class="far fa-eye-slash"></i></span>
                        </div>
                    </div>

                    <div class="d-grid">
                        <?php if($is_locked): ?>
                            <button type="button" class="btn btn-login" disabled>
                                <i class="fas fa-ban me-2"></i> Akses Dibekukan
                            </button>
                        <?php else: ?>
                            <button type="submit" class="btn btn-login">
                                <i class="fas fa-sign-in-alt me-2"></i> Masuk Sistem
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <div class="d-block d-md-none footer-mobile">
                &copy; <?= date('Y'); ?> <?= htmlspecialchars($nama_aplikasi); ?>. Hak Cipta Dilindungi.<br>
                Powered by <a href="https://shantinareswari.id" target="_blank">shantinareswari.id</a>
            </div>
        </div>
    </div>

    <div class="footer-desktop d-none d-md-block">
        &copy; <?= date('Y'); ?> <?= htmlspecialchars($nama_aplikasi); ?>. Hak Cipta Dilindungi.<br>
        Powered by <a href="https://shantinareswari.id" target="_blank">shantinareswari.id</a>
    </div>

    <script>
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');

        if(togglePassword) {
            togglePassword.addEventListener('click', function () {
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                const icon = this.querySelector('i');
                icon.classList.toggle('fa-eye');
                icon.classList.toggle('fa-eye-slash');
            });
        }

        document.addEventListener("DOMContentLoaded", function() {
            const starsContainer = document.getElementById('stars-container');
            const totalStars = 50;
            for (let i = 0; i < totalStars; i++) {
                let star = document.createElement('div');
                star.className = 'star';
                star.style.left = Math.random() * 100 + '%';
                star.style.top = Math.random() * 100 + '%';
                let size = Math.random() * 2 + 1;
                star.style.width = size + 'px';
                star.style.height = size + 'px';
                star.style.animationDuration = (Math.random() * 4 + 2) + 's';
                star.style.animationDelay = Math.random() * 5 + 's';
                starsContainer.appendChild(star);
            }
        });
    </script>
</body>
</html>