<?php
$host = "localhost";
$db_name = "smkx7733_smartfourgriska";    // Nama database Anda
$username = "smkx7733_smkpgri4dps";       // Username database cPanel
$password = "P6)!5H1OxBa~u5mz";           // Password database cPanel

try {
    $conn = new PDO("mysql:host={$host};dbname={$db_name}", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $exception) {
    echo "Koneksi database gagal: " . $exception->getMessage();
    exit;
}

// =========================================================================
// FUNGSI GLOBAL: Ambil Nama Aplikasi Dinamis dari Database
// =========================================================================
try {
    $stmtAppGlobal = $conn->query("SELECT nama_aplikasi FROM pengaturan WHERE id = 1");
    $appGlobal = $stmtAppGlobal->fetch();
    $NAMA_APLIKASI_GLOBAL = isset($appGlobal['nama_aplikasi']) && !empty($appGlobal['nama_aplikasi']) ? $appGlobal['nama_aplikasi'] : 'Smart 4G';
} catch (PDOException $e) {
    $NAMA_APLIKASI_GLOBAL = 'Smart 4G'; // Default jika terjadi error saat memuat database
}

// ===================================================================
// TAMBAHAN GLOBAL: PENANGANAN SESI TAHUN PELAJARAN (MESIN WAKTU)
// ===================================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Tangkap request jika Admin/Guru mengubah Tahun Ajaran dari Dropdown
if (isset($_POST['ganti_tahun_pelajaran'])) {
    $id_tahun_baru = $_POST['id_tahun_pelajaran'];
    $stmtThn = $conn->prepare("SELECT id, nama_tahun, semester FROM tahun_pelajaran WHERE id = ?");
    $stmtThn->execute([$id_tahun_baru]);
    $thn_terpilih = $stmtThn->fetch(PDO::FETCH_ASSOC);
    
    if ($thn_terpilih) {
        $_SESSION['thn_id'] = $thn_terpilih['id'];
        $_SESSION['thn_nama'] = $thn_terpilih['nama_tahun'];
        $_SESSION['thn_semester'] = $thn_terpilih['semester'];
    }
    // Refresh halaman secara otomatis agar tampilan berubah
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit;
}

// 2. Jika baru login / belum milih, set otomatis ke Tahun Ajaran yang sedang Aktif (Default)
if (!isset($_SESSION['thn_id'])) {
    $stmtDefault = $conn->query("SELECT id, nama_tahun, semester FROM tahun_pelajaran WHERE is_active = 1 LIMIT 1");
    $thn_default = $stmtDefault->fetch(PDO::FETCH_ASSOC);
    
    if ($thn_default) {
        $_SESSION['thn_id'] = $thn_default['id'];
        $_SESSION['thn_nama'] = $thn_default['nama_tahun'];
        $_SESSION['thn_semester'] = $thn_default['semester'];
    }
}
// ===================================================================
?>