<?php
session_start();
require_once '../config/koneksi.php';

// Pastikan hanya guru yang bisa mengakses API ini
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak']); 
    exit;
}

if (isset($_POST['nama_guru'])) {
    $nama_guru = trim($_POST['nama_guru']);
    
    // Cari data guru berdasarkan namanya
    $stmt = $conn->prepare("SELECT mata_pelajaran, kelas_diajar FROM guru WHERE nama_lengkap = ? LIMIT 1");
    $stmt->execute([$nama_guru]);
    $data = $stmt->fetch();

    if ($data) {
        // Pecah string koma menjadi array (Daftar)
        $mapel_arr = !empty($data['mata_pelajaran']) ? array_map('trim', explode(',', $data['mata_pelajaran'])) : [];
        $kelas_arr = !empty($data['kelas_diajar']) ? array_map('trim', explode(',', $data['kelas_diajar'])) : [];
        
        echo json_encode([
            'status' => 'success', 
            'mapel' => $mapel_arr, 
            'kelas' => $kelas_arr
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Data guru tidak ditemukan']);
    }
}
?>