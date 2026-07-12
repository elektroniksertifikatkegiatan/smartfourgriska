<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { die("Akses ditolak."); }

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'];
    $nama_siswa = trim($_POST['nama_siswa']);
    $nisn = trim($_POST['nisn']) ?: null;
    $jenis_kelamin = $_POST['jenis_kelamin'];
    $agama = $_POST['agama']; // Tangkap input Agama
    $kelas_id = $_POST['kelas_id'];
    $nomor_absen = $_POST['nomor_absen'];
    $tahun_pelajaran_id = $_POST['tahun_pelajaran_id'];

    try {
        if (!empty($nisn)) {
            $stmtCek = $conn->prepare("SELECT id FROM siswa WHERE nisn = ? AND tahun_pelajaran_id = ? AND id != ?");
            $stmtCek->execute([$nisn, $tahun_pelajaran_id, $id]);
            if ($stmtCek->fetchColumn()) {
                $_SESSION['pesan_error'] = "Gagal Edit! NISN <b>$nisn</b> sudah dipakai.";
                header("Location: ../admin/kelola_siswa.php"); exit;
            }
        }

        // Kueri UPDATE diperbarui untuk menyertakan Agama
        $sql = "UPDATE siswa SET nama_siswa=?, nisn=?, jenis_kelamin=?, agama=?, nomor_absen=?, kelas_id=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$nama_siswa, $nisn, $jenis_kelamin, $agama, $nomor_absen, $kelas_id, $id]);

        $_SESSION['pesan'] = "Data siswa <b>" . htmlspecialchars($nama_siswa) . "</b> berhasil diperbarui.";
    } catch (PDOException $e) {
        $_SESSION['pesan_error'] = "Error Database: " . $e->getMessage();
    }
}
header("Location: ../admin/kelola_siswa.php"); exit;
?>