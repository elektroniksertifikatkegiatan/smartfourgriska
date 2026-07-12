<?php
session_start();
require_once '../config/koneksi.php';

date_default_timezone_set('Asia/Makassar');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php"); exit;
}

// ===================================================================================
// FUNGSI BANTUAN UNTUK MENAMPILKAN POPUP SWEETALERT DARI BACKEND
// ===================================================================================
function sweetAlertRedirect($icon, $title, $text, $url) {
    $js_icon = json_encode($icon);
    $js_title = json_encode($title);
    $js_text = json_encode($text);
    $js_url = json_encode($url);

    echo "<!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Memproses...</title>
        <script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
        <link rel='stylesheet' href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css'>
        <style>body { background-color: #f4f7f6; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }</style>
    </head>
    <body>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    icon: $js_icon,
                    title: $js_title,
                    html: $js_text,
                    confirmButtonColor: '#0A2647',
                    confirmButtonText: '<i class=\"fas fa-check\"></i> OK, Mengerti',
                    allowOutsideClick: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = $js_url;
                    }
                });
            });
        </script>
    </body>
    </html>";
    exit;
}
// ===================================================================================

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $guru_id = $_POST['guru_id'];
    
    // TANGKAP ID TAHUN PELAJARAN (MESIN WAKTU)
    $tahun_pelajaran_id = $_POST['tahun_pelajaran_id'] ?? ($_SESSION['thn_id'] ?? 0);
    
    $jenis_mengajar = $_POST['jenis_mengajar'];
    $mata_pelajaran = $_POST['mata_pelajaran'];
    $kelas = $_POST['kelas'];
    $jumlah_jam = $_POST['jumlah_jam'];
    
    $materi_teori = isset($_POST['materi_teori']) ? $_POST['materi_teori'] : null;
    $materi_praktek = isset($_POST['materi_praktek']) ? $_POST['materi_praktek'] : null;
    
    $status_pengganti = isset($_POST['status_pengganti']) ? 'Ya' : 'Tidak';
    $guru_digantikan = ($status_pengganti == 'Ya') ? $_POST['guru_digantikan'] : null;
    $opsi_pengganti = ($status_pengganti == 'Ya' && isset($_POST['opsi_pengganti']) && $_POST['opsi_pengganti'] != '') ? $_POST['opsi_pengganti'] : null;
    
    $jam_array = isset($_POST['jam_pelajaran']) ? $_POST['jam_pelajaran'] : [];
    $jam_pelajaran = implode(', ', $jam_array);
    $tanggal = date('Y-m-d');

    if(empty($jam_array) || $jumlah_jam == 0){
        sweetAlertRedirect('warning', 'Peringatan!', 'Silakan pilih minimal 1 Jam Pelajaran.', '../guru/jurnal.php');
    }

    if($tahun_pelajaran_id == 0){
        sweetAlertRedirect('error', 'Error Sistem', 'Sesi Tahun Pelajaran tidak ditemukan. Silakan login kembali.', '../guru/jurnal.php');
    }

    try {
        // ===================================================================================
        // 1. VALIDASI WAJIB ABSEN SISWA (POKA-YOKE) DENGAN FILTER TAHUN PELAJARAN
        // ===================================================================================
        $stmtCekAbsen = $conn->prepare("
            SELECT COUNT(a.siswa_id) as total_absen 
            FROM absensi_siswa a
            JOIN siswa s ON a.siswa_id = s.id
            JOIN kelas k ON s.kelas_id = k.id
            WHERE a.tanggal = :tanggal 
            AND k.nama_kelas = :kelas 
            AND a.guru_id = :guru_id
            AND a.tahun_pelajaran_id = :thn_id
            AND s.tahun_pelajaran_id = :thn_id
        ");
        $stmtCekAbsen->execute([
            ':tanggal' => $tanggal,
            ':kelas' => $kelas,
            ':guru_id' => $guru_id,
            ':thn_id' => $tahun_pelajaran_id
        ]);
        $cek_absen = $stmtCekAbsen->fetch(PDO::FETCH_ASSOC);

        if ($cek_absen['total_absen'] == 0) {
            $pesan_wajib_absen = "Anda belum menginput Absensi Siswa untuk kelas <b>$kelas</b> pada hari ini di Tahun Ajaran yang sedang aktif.<br><br>Sistem mewajibkan pengisian absensi siswa terlebih dahulu sebelum menyimpan Jurnal Mengajar.";
            sweetAlertRedirect('warning', 'Wajib Absen Siswa!', $pesan_wajib_absen, '../guru/absensi_siswa.php');
        }
        // ===================================================================================

        // ===================================================================================
        // 2. CEK BENTROK JAM PELAJARAN DENGAN FILTER TAHUN PELAJARAN
        // ===================================================================================
        $stmtCekBentrok = $conn->prepare("
            SELECT j.jam_pelajaran, g.nama_lengkap 
            FROM jurnal_mengajar j 
            JOIN guru g ON j.guru_id = g.id 
            WHERE j.kelas = :kelas AND j.tanggal = :tanggal AND j.tahun_pelajaran_id = :thn_id
        ");
        $stmtCekBentrok->execute([':kelas' => $kelas, ':tanggal' => $tanggal, ':thn_id' => $tahun_pelajaran_id]);
        $jurnal_hari_ini = $stmtCekBentrok->fetchAll(PDO::FETCH_ASSOC);

        $jam_bentrok = [];
        $guru_bentrok = [];

        foreach ($jurnal_hari_ini as $jurnal) {
            $jam_tersimpan = array_map('trim', explode(',', $jurnal['jam_pelajaran']));
            $irisan = array_intersect($jam_array, $jam_tersimpan);
            
            if (!empty($irisan)) {
                foreach ($irisan as $jam) {
                    $jam_bentrok[] = $jam;
                    $guru_bentrok[] = $jurnal['nama_lengkap'];
                }
            }
        }

        if (!empty($jam_bentrok)) {
            $jam_bentrok_str = implode(', ', array_unique($jam_bentrok));
            $guru_bentrok_str = implode('<br>', array_unique($guru_bentrok)); 
            
            $pesan_html = "Kelas <b>$kelas</b> pada Jam ke- <b>$jam_bentrok_str</b> sudah diisi jurnalnya oleh:<br><br><div style='padding: 10px; background: #ffebee; color: #c62828; border-radius: 8px; font-weight: bold; font-size: 1.1em; text-align: center; border: 1px solid #ffcdd2;'>$guru_bentrok_str</div><br>Sistem mencegah input jurnal ganda untuk kelas dan jam yang sama.";
            
            sweetAlertRedirect('error', 'Bentrok Jadwal!', $pesan_html, '../guru/jurnal.php');
        }
        // ===================================================================================

        // 3. Lanjut ke proses INSERT (Menyertakan ID Tahun Pelajaran)
        $sql = "INSERT INTO jurnal_mengajar (guru_id, tahun_pelajaran_id, tanggal, jenis_mengajar, mata_pelajaran, kelas, jam_pelajaran, jumlah_jam, materi_teori, materi_praktek, status_pengganti, guru_digantikan, opsi_pengganti) 
                VALUES (:guru_id, :thn_id, :tanggal, :jenis, :mapel, :kelas, :jam, :jml_jam, :materi_teori, :materi_praktek, :status_pengganti, :guru_digantikan, :opsi_pengganti)";
        
        $stmt = $conn->prepare($sql);
        $berhasil = $stmt->execute([
            ':guru_id' => $guru_id,
            ':thn_id' => $tahun_pelajaran_id,
            ':tanggal' => $tanggal,
            ':jenis' => $jenis_mengajar,
            ':mapel' => $mata_pelajaran,
            ':kelas' => $kelas,
            ':jam' => $jam_pelajaran,
            ':jml_jam' => $jumlah_jam,
            ':materi_teori' => $materi_teori,
            ':materi_praktek' => $materi_praktek,
            ':status_pengganti' => $status_pengganti,
            ':guru_digantikan' => $guru_digantikan,
            ':opsi_pengganti' => $opsi_pengganti
        ]);

        if ($berhasil) {
            sweetAlertRedirect('success', 'Jurnal Tersimpan!', 'Data jurnal mengajar Anda berhasil terekam ke dalam sistem.', '../guru/jurnal.php');
        } else {
            sweetAlertRedirect('error', 'Terjadi Kesalahan!', 'Gagal menyimpan data jurnal ke database.', '../guru/jurnal.php');
        }
    } catch (PDOException $e) {
        $pesan_db = "<b>Error Database:</b> " . addslashes($e->getMessage());
        sweetAlertRedirect('error', 'Gagal Terhubung!', $pesan_db, '../guru/jurnal.php');
    }
} else {
    header("Location: ../guru/jurnal.php"); exit;
}
?>