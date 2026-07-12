<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Akses ditolak.");
}

// 1. PROSES SIMPAN / UPDATE DATA SISWA (MANUAL)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_siswa'])) {
    $id_siswa     = $_POST['id_siswa']; 
    $kelas_id     = $_POST['kelas_id'];
    $nomor_absen  = !empty($_POST['nomor_absen']) ? (int)$_POST['nomor_absen'] : null;
    $nisn         = trim($_POST['nisn']);
    $nama_siswa   = trim($_POST['nama_siswa']);
    $jenis_kelamin= trim($_POST['jenis_kelamin']);
    $agama        = trim($_POST['agama']);

    try {
        if (empty($id_siswa)) {
            $sql = "INSERT INTO siswa (kelas_id, nomor_absen, nisn, nama_siswa, jenis_kelamin, agama) 
                    VALUES (:kelas_id, :nomor_absen, :nisn, :nama_siswa, :jk, :agama)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':kelas_id' => $kelas_id, ':nomor_absen' => $nomor_absen, ':nisn' => $nisn, 
                ':nama_siswa' => $nama_siswa, ':jk' => $jenis_kelamin, ':agama' => $agama
            ]);
            $_SESSION['pesan'] = "Siswa '$nama_siswa' berhasil ditambahkan ke kelas.";
        } else {
            $sql = "UPDATE siswa SET kelas_id = :kelas_id, nomor_absen = :nomor_absen, nisn = :nisn, 
                    nama_siswa = :nama_siswa, jenis_kelamin = :jk, agama = :agama WHERE id = :id_siswa";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':kelas_id' => $kelas_id, ':nomor_absen' => $nomor_absen, ':nisn' => $nisn, 
                ':nama_siswa' => $nama_siswa, ':jk' => $jenis_kelamin, ':agama' => $agama, ':id_siswa' => $id_siswa
            ]);
            $_SESSION['pesan'] = "Data siswa '$nama_siswa' berhasil diperbarui.";
        }
    } catch (PDOException $e) {
        $_SESSION['pesan'] = "Error Database: " . $e->getMessage();
    }
    header("Location: ../admin/kelola_siswa.php?kelas_id=" . $kelas_id);
    exit;
}

// 2. PROSES HAPUS DATA SISWA
if (isset($_GET['hapus'])) {
    $id_siswa = $_GET['hapus'];
    $kelas_id = $_GET['kelas_id'];
    try {
        $sql = "DELETE FROM siswa WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':id' => $id_siswa]);
        $_SESSION['pesan'] = "Data siswa berhasil dihapus.";
    } catch (PDOException $e) {
        $_SESSION['pesan'] = "Gagal menghapus siswa: " . $e->getMessage();
    }
    header("Location: ../admin/kelola_siswa.php?kelas_id=" . $kelas_id);
    exit;
}
header("Location: ../index.php");
exit;
?>