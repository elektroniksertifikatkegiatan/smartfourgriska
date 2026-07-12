<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Akses ditolak.");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id'])) {
    $id = $_POST['id'];

    try {
        // Ambil nama siswa untuk notifikasi sukses
        $stmtSiswa = $conn->prepare("SELECT nama_siswa FROM siswa WHERE id = ?");
        $stmtSiswa->execute([$id]);
        $siswa = $stmtSiswa->fetch();
        $nama = $siswa ? $siswa['nama_siswa'] : 'Siswa';

        $sql = "DELETE FROM siswa WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$id]);

        $_SESSION['pesan'] = "Data siswa <b>" . htmlspecialchars($nama) . "</b> berhasil dihapus dari sistem.";
    } catch (PDOException $e) {
        $_SESSION['pesan_error'] = "Gagal menghapus! Data ini mungkin terhubung dengan tabel nilai atau absensi yang dikunci. Detail: " . $e->getMessage();
    }
}

header("Location: ../admin/kelola_siswa.php");
exit;
?>