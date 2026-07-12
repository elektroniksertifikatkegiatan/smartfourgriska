<?php
// ==========================================
// 1. NYALAKAN FITUR TAMPILKAN ERROR
// ==========================================
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ==========================================
// 2. PANGGIL KONEKSI & LIBRARY EXCEL
// ==========================================
include '../config/koneksi.php';
include 'SimpleXLSX.php';

// TAMBAHAN WAJIB: Panggil Namespace dari SimpleXLSX
use Shuchkin\SimpleXLSX;

// =========================================================================
// FUNGSI PEMBUAT NIP 18 DIGIT (Format PDO)
// =========================================================================
function generateIdGuru($conn, $tgl_lahir, $tmt, $jk) {
    $part1 = date('Ymd', strtotime($tgl_lahir));
    $part2 = date('Ym', strtotime($tmt));
    $part3 = ($jk == 'L' || $jk == 'l') ? '1' : '2';
    
    $prefix = $part1 . $part2 . $part3;
    
    $stmt = $conn->prepare("SELECT MAX(RIGHT(nip, 3)) as max_urut FROM guru WHERE nip LIKE ?");
    $stmt->execute([$prefix . '%']);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $urutan = (int)$data['max_urut'];
    $urutan++; 
    
    $part4 = sprintf("%03d", $urutan);
    
    return $prefix . $part4;
}

// =========================================================================
// PROSES EKSEKUSI IMPORT EXCEL
// =========================================================================
if(isset($_POST['import'])) {
    
    if(isset($_FILES['file_excel']['name'])) {
        $tmp_file = $_FILES['file_excel']['tmp_name'];
        
        // Gunakan SimpleXLSX dengan Namespace
        if ( $xlsx = SimpleXLSX::parse($tmp_file) ) {
            $sheetData = $xlsx->rows();
            
            $berhasil = 0;
            $gagal = 0;

            // Loop data dari baris ke-2 (Index 1)
            for($i = 1; $i < count($sheetData); $i++) {
                
                // Tambahkan isset() agar tidak error jika kolom ujung Excel kosong
                $nama         = isset($sheetData[$i][1]) ? $sheetData[$i][1] : '';
                $tempat_lahir = isset($sheetData[$i][2]) ? $sheetData[$i][2] : '';
                $tgl_lahir    = isset($sheetData[$i][3]) ? $sheetData[$i][3] : '';
                $tmt          = isset($sheetData[$i][4]) ? $sheetData[$i][4] : '';
                $jk           = isset($sheetData[$i][5]) ? strtoupper($sheetData[$i][5]) : '';
                $mapel        = isset($sheetData[$i][6]) ? $sheetData[$i][6] : '';
                $kelas        = isset($sheetData[$i][7]) ? $sheetData[$i][7] : '';
                $password_raw = isset($sheetData[$i][8]) ? $sheetData[$i][8] : '';
                
                if(empty($nama) || empty($tgl_lahir)) continue;

                $nip_baru = generateIdGuru($conn, $tgl_lahir, $tmt, $jk);
                $password_hashed = password_hash($password_raw, PASSWORD_DEFAULT);

                $conn->beginTransaction();

                try {
                    $stmt_user = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'guru')");
                    $stmt_user->execute([$nip_baru, $password_hashed]);
                    
                    $user_id = $conn->lastInsertId();

                    $stmt_guru = $conn->prepare("INSERT INTO guru (user_id, nip, nama_lengkap, tempat_lahir, tanggal_lahir, tmt, jenis_kelamin, mata_pelajaran, kelas_diajar) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt_guru->execute([$user_id, $nip_baru, $nama, $tempat_lahir, $tgl_lahir, $tmt, $jk, $mapel, $kelas]);

                    $conn->commit();
                    $berhasil++;

                } catch (Exception $e) {
                    $conn->rollBack();
                    $gagal++;
                    // echo "Error Database: " . $e->getMessage(); // Buka ini jika data selalu masuk ke 'gagal'
                }
            }
            
            echo "<script>
                    alert('Proses Import Selesai!\\nBerhasil: $berhasil Data\\nGagal: $gagal Data'); 
                    window.location='kelola_guru.php'; 
                  </script>";
                  
        } else {
            $error_msg = SimpleXLSX::parseError();
            echo "<script>alert('Gagal membaca file Excel: $error_msg'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('Tidak ada file yang diunggah!'); window.history.back();</script>";
    }
}
?>