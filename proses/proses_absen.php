<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config/koneksi.php';

date_default_timezone_set('Asia/Makassar');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    echo json_encode(['status' => 'error', 'message' => 'Akses tidak sah.']);
    exit;
}

$thn_id = $_SESSION['thn_id'] ?? 0;
if ($thn_id == 0) {
    echo json_encode(['status' => 'error', 'message' => 'Tahun Pelajaran belum diset. Hubungi Admin.']);
    exit;
}

$stmtGuru = $conn->prepare("SELECT id, nama_lengkap FROM guru WHERE user_id = :user_id");
$stmtGuru->execute([':user_id' => $_SESSION['user_id']]);
$guru = $stmtGuru->fetch();

if (!$guru) {
    echo json_encode(['status' => 'error', 'message' => 'Data guru tidak ditemukan.']);
    exit;
}
$guru_id = $guru['id'];
$nama_guru = $guru['nama_lengkap']; 

function hitungJarak($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371000;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    return $earthRadius * $c;
}

$stmtSet = $conn->query("SELECT latitude, longitude, radius, status_lokasi_absen FROM pengaturan WHERE id = 1");
$pengaturan = $stmtSet->fetch();

$sekolah_lat = $pengaturan['latitude'];
$sekolah_lng = $pengaturan['longitude'];
$batas_radius = $pengaturan['radius'];
$status_lokasi_absen = isset($pengaturan['status_lokasi_absen']) ? $pengaturan['status_lokasi_absen'] : 'Nonaktif';

$user_lat = $_POST['latitude'];
$user_lng = $_POST['longitude'];

if ($status_lokasi_absen == 'Aktif') {
    $jarak = hitungJarak($sekolah_lat, $sekolah_lng, $user_lat, $user_lng);
    if ($jarak > $batas_radius) {
        echo json_encode(['status' => 'error', 'message' => 'Jarak Anda ' . round($jarak) . ' meter. Di luar area sekolah!']);
        exit;
    }
}

$script_url = "https://script.google.com/macros/s/AKfycbx5fpxTebg6XwPos9BxnjSGLcFNgS_d99ZM5fYeAuOylaq_S4RQqUgo6DAhuPAtbG2K/exec";

$foto_b64 = $_POST['foto'];
$foto_b64 = str_replace('data:image/jpeg;base64,', '', $foto_b64);
$foto_b64 = str_replace(' ', '+', $foto_b64);

$tanggal_hari_ini = date('Y-m-d');
$waktu_sekarang = date('H:i:s');
$timestamp_file = time();

$stmtCek = $conn->prepare("SELECT id, waktu_hadir, waktu_pulang FROM absensi WHERE guru_id = :guru_id AND tanggal = :tanggal AND tahun_pelajaran_id = :thn_id");
$stmtCek->execute([':guru_id' => $guru_id, ':tanggal' => $tanggal_hari_ini, ':thn_id' => $thn_id]);
$absen_hari_ini = $stmtCek->fetch();

function uploadKeDrive($script_url, $nama_file, $foto_base64, $nama_folder) {
    $ch = curl_init($script_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'fileName' => $nama_file, 'mimeType' => 'image/jpeg', 'fileData' => $foto_base64, 'folderName' => $nama_folder 
    ]));
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
    $response = curl_exec($ch);
    if(curl_errno($ch)){ $err = curl_error($ch); curl_close($ch); return ['status' => 'error', 'message' => 'Error cPanel: ' . $err]; }
    curl_close($ch);
    $decoded = json_decode($response, true);
    if ($decoded === null) { return ['status' => 'error', 'message' => 'Ditolak Google.']; }
    return $decoded;
}

if (!$absen_hari_ini) {
    $nama_file_drive = 'hadir_' . $guru_id . '_' . $timestamp_file . '.jpg';
    $hasil_upload = uploadKeDrive($script_url, $nama_file_drive, $foto_b64, $nama_guru);
    
    if($hasil_upload && isset($hasil_upload['status']) && $hasil_upload['status'] == 'success') {
        $drive_file_id = $hasil_upload['fileId'];
        
        $sqlInsert = "INSERT INTO absensi (guru_id, tahun_pelajaran_id, tanggal, waktu_hadir, lat_hadir, lng_hadir, foto_hadir) 
                      VALUES (:guru_id, :thn_id, :tanggal, :waktu_hadir, :lat, :lng, :foto)";
        $stmtInsert = $conn->prepare($sqlInsert);
        $stmtInsert->execute([
            ':guru_id' => $guru_id, ':thn_id' => $thn_id, ':tanggal' => $tanggal_hari_ini, ':waktu_hadir' => $waktu_sekarang,
            ':lat' => $user_lat, ':lng' => $user_lng, ':foto' => $drive_file_id
        ]);
        echo json_encode(['status' => 'success', 'message' => 'Absen Kehadiran Berhasil! Foto aman di folder Anda.']);
    } else {
        $pesanError = isset($hasil_upload['message']) ? $hasil_upload['message'] : 'Gagal terhubung ke server Drive.';
        echo json_encode(['status' => 'error', 'message' => 'Upload gagal: ' . $pesanError]);
    }
} else {
    if (empty($absen_hari_ini['waktu_pulang'])) {
        $nama_file_drive = 'pulang_' . $guru_id . '_' . $timestamp_file . '.jpg';
        $hasil_upload = uploadKeDrive($script_url, $nama_file_drive, $foto_b64, $nama_guru);

        if($hasil_upload && isset($hasil_upload['status']) && $hasil_upload['status'] == 'success') {
            $drive_file_id = $hasil_upload['fileId'];
            
            $sqlUpdate = "UPDATE absensi SET waktu_pulang = :waktu_pulang, lat_pulang = :lat, lng_pulang = :lng, foto_pulang = :foto 
                          WHERE id = :id_absen";
            $stmtUpdate = $conn->prepare($sqlUpdate);
            $stmtUpdate->execute([
                ':waktu_pulang' => $waktu_sekarang, ':lat' => $user_lat, ':lng' => $user_lng,
                ':foto' => $drive_file_id, ':id_absen' => $absen_hari_ini['id']
            ]);
            echo json_encode(['status' => 'success', 'message' => 'Absen Kepulangan Berhasil! Foto aman di folder Anda.']);
        } else {
            $pesanError = isset($hasil_upload['message']) ? $hasil_upload['message'] : 'Gagal terhubung ke server Drive.';
            echo json_encode(['status' => 'error', 'message' => 'Upload gagal: ' . $pesanError]);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Anda sudah melakukan absen kehadiran dan kepulangan hari ini.']);
    }
}
?>