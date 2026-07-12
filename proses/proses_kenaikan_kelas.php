<?php
session_start();
require_once '../config/koneksi.php';

// Validasi hak akses admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Akses ditolak.");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kelas_asal_id    = $_POST['kelas_asal_id'];
    $tahun_tujuan_id  = $_POST['tahun_tujuan_id'];
    $opsi_akademik    = $_POST['opsi_akademik'];
    $kelas_tujuan_id  = $_POST['kelas_tujuan_id'] ?? null;

    if (empty($kelas_asal_id) || empty($tahun_tujuan_id) || empty($opsi_akademik)) {
        $_SESSION['pesan_error'] = "Gagal memproses! Parameter tidak lengkap.";
        header("Location: ../admin/kelola_siswa.php"); exit;
    }

    try {
        $tahun_asal_id = $_SESSION['thn_id'] ?? 0;

        // Ambil semua daftar siswa aktif
        $stmtSiswa = $conn->prepare("SELECT * FROM siswa WHERE kelas_id = ? AND tahun_pelajaran_id = ? AND status_siswa = 'Aktif'");
        $stmtSiswa->execute([$kelas_asal_id, $tahun_asal_id]);
        $daftar_siswa = $stmtSiswa->fetchAll(PDO::FETCH_ASSOC);

        if (count($daftar_siswa) == 0) {
            $_SESSION['pesan_error'] = "Gagal memproses! Tidak ada data siswa aktif di kelas asal.";
            header("Location: ../admin/kelola_siswa.php"); exit;
        }

        $conn->beginTransaction();

        if ($opsi_akademik === 'naik') {
            // PERBAIKAN: Menghapus 'user_id' dari kueri INSERT karena kolom tidak ditemukan
            $sqlInsert = "INSERT INTO siswa (nama_siswa, nisn, jenis_kelamin, nomor_absen, kelas_id, tahun_pelajaran_id, status_siswa) 
                          VALUES (?, ?, ?, ?, ?, ?, 'Aktif')";
            $stmtInsert = $conn->prepare($sqlInsert);

            $stmtCekDuplikat = $conn->prepare("SELECT id FROM siswa WHERE nisn = ? AND tahun_pelajaran_id = ?");

            foreach ($daftar_siswa as $siswa) {
                if (!empty($siswa['nisn'])) {
                    $stmtCekDuplikat->execute([$siswa['nisn'], $tahun_tujuan_id]);
                    if ($stmtCekDuplikat->fetch()) continue; 
                }

                $stmtInsert->execute([
                    $siswa['nama_siswa'],
                    $siswa['nisn'],
                    $siswa['jenis_kelamin'],
                    $siswa['nomor_absen'],
                    $kelas_tujuan_id,
                    $tahun_tujuan_id
                ]);
            }
            $_SESSION['pesan'] = "Berhasil! Sebanyak " . count($daftar_siswa) . " siswa berhasil dinaikkan.";

        } elseif ($opsi_akademik === 'lulus') {
            $sqlUpdate = "UPDATE siswa SET status_siswa = 'Lulus' WHERE kelas_id = ? AND tahun_pelajaran_id = ?";
            $stmtUpdate = $conn->prepare($sqlUpdate);
            $stmtUpdate->execute([$kelas_asal_id, $tahun_asal_id]);
            $_SESSION['pesan'] = "Berhasil! Siswa ditandai sebagai LULUS.";
        }

        $conn->commit();
    } catch (PDOException $e) {
        if ($conn->inTransaction()) $conn->rollBack();
        $_SESSION['pesan_error'] = "Kesalahan database: " . $e->getMessage();
    }
}

header("Location: ../admin/kelola_siswa.php");
exit;
?>