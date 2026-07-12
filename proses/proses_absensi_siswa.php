<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/koneksi.php';

// Validasi otentikasi
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php"); 
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $guru_id = $_POST['guru_id'] ?? null;
    $tanggal = $_POST['tanggal'] ?? null;
    $kelas = $_POST['kelas'] ?? '';
    $mata_pelajaran = $_POST['mata_pelajaran'] ?? '';
    
    // TANGKAP ID TAHUN PELAJARAN YANG DIKIRIMKAN DARI FORM (WAJIB)
    $tahun_pelajaran_id = $_POST['tahun_pelajaran_id'] ?? ($_SESSION['thn_id'] ?? 0);
    
    $status_array = $_POST['status'] ?? [];
    $waktu_array = $_POST['keterangan_waktu'] ?? [];

    if (empty($status_array) || empty($mata_pelajaran) || $tahun_pelajaran_id == 0) {
        echo "<script>alert('Gagal! Data atau Tahun Pelajaran tidak lengkap.'); window.location.href='../guru/absensi_siswa.php';</script>";
        exit;
    }

    try {
        $conn->beginTransaction();

        // Kueri yang menyertakan tahun_pelajaran_id
        $sqlInsert = "INSERT INTO absensi_siswa (siswa_id, guru_id, tahun_pelajaran_id, tanggal, mata_pelajaran, status, keterangan_waktu) 
                      VALUES (:siswa_id, :guru_id, :tahun_pelajaran_id, :tanggal, :mata_pelajaran, :status, :keterangan_waktu)
                      ON DUPLICATE KEY UPDATE 
                      status = VALUES(status), 
                      keterangan_waktu = VALUES(keterangan_waktu),
                      guru_id = VALUES(guru_id),
                      tahun_pelajaran_id = VALUES(tahun_pelajaran_id)";
                      
        $stmtInsert = $conn->prepare($sqlInsert);

        foreach ($status_array as $siswa_id => $status) {
            $ket_waktu = 'Tepat Waktu';
            if ($status === 'Hadir' && isset($waktu_array[$siswa_id])) {
                $ket_waktu = $waktu_array[$siswa_id];
            }

            $stmtInsert->execute([
                ':siswa_id' => $siswa_id,
                ':guru_id' => $guru_id,
                ':tahun_pelajaran_id' => $tahun_pelajaran_id,
                ':tanggal' => $tanggal,
                ':mata_pelajaran' => $mata_pelajaran,
                ':status' => $status,
                ':keterangan_waktu' => $ket_waktu
            ]);
        }

        $conn->commit();

        $pesan_sukses = json_encode('Absensi ' . htmlspecialchars($mata_pelajaran) . ' berhasil direkam.');
        $url_kembali_edit = json_encode('../guru/absensi_siswa.php?kelas=' . urlencode($kelas) . '&mata_pelajaran=' . urlencode($mata_pelajaran) . '&tanggal=' . urlencode($tanggal));

        echo "<!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Berhasil!</title>
            <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
            <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'>
        </head>
        <body style='background-color:#f4f7f6;'>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: 'success',
                        title: 'Absensi Disimpan!',
                        text: $pesan_sukses,
                        showCancelButton: true,
                        confirmButtonColor: '#198754',
                        cancelButtonColor: '#0A2647',
                        confirmButtonText: '<i class=\"fas fa-book-open\"></i> Lanjut Isi Jurnal',
                        cancelButtonText: '<i class=\"fas fa-edit\"></i> Cek Ulang Data',
                        allowOutsideClick: false
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href='../guru/jurnal.php';
                        } else {
                            window.location.href=$url_kembali_edit;
                        }
                    });
                });
            </script>
        </body>
        </html>";
        exit;

    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        
        $error_msg = json_encode($e->getMessage());
        echo "<!DOCTYPE html><html><head><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head><body style='background-color:#f4f7f6;'><script>document.addEventListener('DOMContentLoaded', function() { Swal.fire({ icon: 'error', title: 'Server Error!', html: 'Sistem menemukan kendala teknis:<br><br><div style=\"color:red; font-size:12px; background:#ffebee; padding:10px; border-radius:8px;\">' + $error_msg + '</div>', confirmButtonColor: '#d33', allowOutsideClick: false }).then(() => { window.history.back(); }); });</script></body></html>";
        exit;
    }
} else {
    header("Location: ../guru/absensi_siswa.php");
    exit;
}
?>