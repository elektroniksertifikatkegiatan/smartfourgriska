<?php
session_start();
require_once '../config/koneksi.php';

// Proteksi Akses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Akses ditolak.");
}

// 1. PROSES SIMPAN / UPDATE DATA KELAS
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_kelas'])) {
    $id_kelas   = $_POST['id_kelas']; 
    $nama_kelas = trim($_POST['nama_kelas']);

    try {
        if (empty($id_kelas)) {
            // MODE TAMBAH BARU
            $sql = "INSERT INTO kelas (nama_kelas) VALUES (:nama_kelas)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':nama_kelas' => $nama_kelas]);
            $_SESSION['pesan'] = "Kelas baru '$nama_kelas' berhasil ditambahkan.";
        } else {
            // MODE UPDATE
            $sql = "UPDATE kelas SET nama_kelas = :nama_kelas WHERE id = :id_kelas";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':nama_kelas' => $nama_kelas, ':id_kelas' => $id_kelas]);
            $_SESSION['pesan'] = "Data kelas berhasil diperbarui menjadi '$nama_kelas'.";
        }
    } catch (PDOException $e) {
        $_SESSION['pesan'] = "Error Database: " . $e->getMessage();
    }
    header("Location: ../admin/kelola_kelas.php");
    exit;
}

// 2. PROSES HAPUS DATA KELAS
if (isset($_GET['hapus'])) {
    $id_kelas = $_GET['hapus'];
    try {
        $sql = "DELETE FROM kelas WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':id' => $id_kelas]);
        $_SESSION['pesan'] = "Data kelas berhasil dihapus. (Siswa di dalamnya ikut terhapus)";
    } catch (PDOException $e) {
        $_SESSION['pesan'] = "Gagal menghapus kelas: " . $e->getMessage();
    }
    header("Location: ../admin/kelola_kelas.php");
    exit;
}
header("Location: ../index.php");
exit;
?>