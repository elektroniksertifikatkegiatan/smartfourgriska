<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { die("Akses ditolak."); }

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_siswa = trim($_POST['nama_siswa']);
    $nisn = trim($_POST['nisn']) ?: null;
    $jenis_kelamin = $_POST['jenis_kelamin'];
    $agama = $_POST['agama']; // Tangkap input Agama
    $kelas_id = $_POST['kelas_id'];
    $nomor_absen = $_POST['nomor_absen'];
    $tahun_pelajaran_id = $_POST['tahun_pelajaran_id'];

    if (empty($tahun_pelajaran_id) || $tahun_pelajaran_id == 0) {
        $_SESSION['pesan_error'] = "Sesi Tahun Pelajaran belum aktif.";
        header("Location: ../admin/kelola_siswa.php"); exit;
    }

    try {
        if (!empty($nisn)) {
            $stmtCek = $conn->prepare("SELECT id FROM siswa WHERE nisn = ? AND tahun_pelajaran_id = ?");
            $stmtCek->execute([$nisn, $tahun_pelajaran_id]);
            if ($stmtCek->fetchColumn()) {
                $_SESSION['pesan_error'] = "Gagal! NISN <b>$nisn</b> sudah terdaftar.";
                header("Location: ../admin/kelola_siswa.php"); exit;
            }
        }

        // Kueri INSERT diperbarui untuk Agama
        $sql = "INSERT INTO siswa (nama_siswa, nisn, jenis_kelamin, agama, nomor_absen, kelas_id, tahun_pelajaran_id, status_siswa) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'Aktif')";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$nama_siswa, $nisn, $jenis_kelamin, $agama, $nomor_absen, $kelas_id, $tahun_pelajaran_id]);

        $_SESSION['pesan'] = "Siswa atas nama <b>" . htmlspecialchars($nama_siswa) . "</b> berhasil ditambahkan.";
    } catch (PDOException $e) {
        $_SESSION['pesan_error'] = "Error Database: " . $e->getMessage();
    }
}
header("Location: ../admin/kelola_siswa.php"); exit;
?>