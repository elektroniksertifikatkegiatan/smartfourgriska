<?php
session_start();
require_once '../config/koneksi.php';

// Pastikan hanya admin yang bisa memproses ini
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Akses ditolak.");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    try {
        if ($action == 'tambah') {
            $nama_tahun = trim($_POST['nama_tahun']);
            $semester = $_POST['semester'];

            // Cek duplikasi
            $stmtCek = $conn->prepare("SELECT id FROM tahun_pelajaran WHERE nama_tahun = ? AND semester = ?");
            $stmtCek->execute([$nama_tahun, $semester]);
            if ($stmtCek->fetch()) {
                $_SESSION['pesan_error'] = "Tahun Pelajaran $nama_tahun Semester $semester sudah ada di database!";
            } else {
                $stmt = $conn->prepare("INSERT INTO tahun_pelajaran (nama_tahun, semester, is_active) VALUES (?, ?, 0)");
                $stmt->execute([$nama_tahun, $semester]);
                $_SESSION['pesan'] = "Tahun Pelajaran $nama_tahun ($semester) berhasil ditambahkan.";
            }

        } elseif ($action == 'set_aktif') {
            $id = $_POST['id'];

            // Ambil data tahun yang mau diaktifkan
            $stmtData = $conn->prepare("SELECT nama_tahun, semester FROM tahun_pelajaran WHERE id = ?");
            $stmtData->execute([$id]);
            $thn = $stmtData->fetch();

            if ($thn) {
                $conn->beginTransaction();
                // 1. Matikan semua tahun pelajaran
                $conn->query("UPDATE tahun_pelajaran SET is_active = 0");
                // 2. Aktifkan yang dipilih
                $stmtAktif = $conn->prepare("UPDATE tahun_pelajaran SET is_active = 1 WHERE id = ?");
                $stmtAktif->execute([$id]);
                $conn->commit();

                // 3. Paksa sesi Admin yang sedang login ikut berubah ke tahun aktif tersebut
                $_SESSION['thn_id'] = $id;
                $_SESSION['thn_nama'] = $thn['nama_tahun'];
                $_SESSION['thn_semester'] = $thn['semester'];

                $_SESSION['pesan'] = "Sistem Global berhasil dialihkan ke T.A " . $thn['nama_tahun'] . " (" . $thn['semester'] . ").";
            } else {
                $_SESSION['pesan_error'] = "Data tidak ditemukan.";
            }

        } elseif ($action == 'hapus') {
            $id = $_POST['id'];

            // CEK KEAMANAN: Jangan izinkan hapus jika ada rekam jejak
            $boleh_hapus = true;
            $pesan_tolak = "";

            // Cek di Tabel Siswa
            $cekSiswa = $conn->prepare("SELECT COUNT(*) FROM siswa WHERE tahun_pelajaran_id = ?"); $cekSiswa->execute([$id]);
            if ($cekSiswa->fetchColumn() > 0) { $boleh_hapus = false; $pesan_tolak = "terikat dengan Data Siswa"; }
            
            // Cek di Tabel Jurnal
            $cekJurnal = $conn->prepare("SELECT COUNT(*) FROM jurnal_mengajar WHERE tahun_pelajaran_id = ?"); $cekJurnal->execute([$id]);
            if ($cekJurnal->fetchColumn() > 0) { $boleh_hapus = false; $pesan_tolak = "terikat dengan Jurnal Guru"; }

            // Cek di Tabel Penilaian
            $cekNilai = $conn->prepare("SELECT COUNT(*) FROM penilaian WHERE tahun_pelajaran_id = ?"); $cekNilai->execute([$id]);
            if ($cekNilai->fetchColumn() > 0) { $boleh_hapus = false; $pesan_tolak = "terikat dengan Nilai Siswa"; }

            if ($boleh_hapus) {
                // Cek apakah yang dihapus adalah yang sedang aktif
                $stmtCekAktif = $conn->prepare("SELECT is_active FROM tahun_pelajaran WHERE id = ?");
                $stmtCekAktif->execute([$id]);
                if ($stmtCekAktif->fetchColumn() == 1) {
                    $_SESSION['pesan_error'] = "Gagal! Anda tidak bisa menghapus Tahun Pelajaran yang sedang berstatus Aktif/Default.";
                } else {
                    $stmtDel = $conn->prepare("DELETE FROM tahun_pelajaran WHERE id = ?");
                    $stmtDel->execute([$id]);
                    $_SESSION['pesan'] = "Tahun Pelajaran berhasil dihapus permanen.";
                }
            } else {
                $_SESSION['pesan_error'] = "Gagal Dihapus! Tahun Pelajaran ini sudah $pesan_tolak. Penghapusan akan merusak arsip.";
            }
        }
    } catch (PDOException $e) {
        if ($conn->inTransaction()) { $conn->rollBack(); }
        $_SESSION['pesan_error'] = "Terjadi Kesalahan Database: " . $e->getMessage();
    }
}

header("Location: ../admin/tahun_pelajaran.php");
exit;
?>