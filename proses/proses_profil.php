<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $guru_id = $_POST['guru_id'];
    $nama_guru = $_POST['nama_guru'];
    $username_baru = $_POST['username'];
    $password_baru = $_POST['password'];
    
    // Cek apakah username sudah dipakai orang lain
    $stmtCek = $conn->prepare("SELECT id FROM users WHERE username = :username AND id != :user_id");
    $stmtCek->execute([':username' => $username_baru, ':user_id' => $user_id]);
    if ($stmtCek->fetch()) {
        $_SESSION['pesan_profil'] = ['status' => 'error', 'pesan' => 'Username tersebut sudah digunakan oleh guru lain!'];
        header("Location: ../guru/profil.php");
        exit;
    }

    // 1. UPDATE TABEL USERS (Username & Password)
    if (!empty($password_baru)) {
        $password_hash = password_hash($password_baru, PASSWORD_BCRYPT);
        $sqlUser = "UPDATE users SET username = :username, password = :password WHERE id = :id";
        $stmtUser = $conn->prepare($sqlUser);
        $stmtUser->execute([':username' => $username_baru, ':password' => $password_hash, ':id' => $user_id]);
    } else {
        $sqlUser = "UPDATE users SET username = :username WHERE id = :id";
        $stmtUser = $conn->prepare($sqlUser);
        $stmtUser->execute([':username' => $username_baru, ':id' => $user_id]);
    }

    // 2. CEK FOTO & LAKUKAN KOMPRESI 50% SEBELUM KE GOOGLE DRIVE
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['foto']['tmp_name'];
        $file_type = mime_content_type($file_tmp);
        
        // Validasi tipe file
        if (in_array($file_type, ['image/jpeg', 'image/jpg', 'image/png'])) {
            
            // --- MESIN KOMPRESI GAMBAR (GD LIBRARY PHP) ---
            if ($file_type == 'image/png') {
                $image = @imagecreatefrompng($file_tmp);
                // Ubah background transparan PNG menjadi putih (karena akan diubah ke JPG)
                $bg = imagecreatetruecolor(imagesx($image), imagesy($image));
                imagefill($bg, 0, 0, imagecolorallocate($bg, 255, 255, 255));
                imagealphablending($bg, TRUE);
                imagecopy($bg, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
                imagedestroy($image);
                $image = $bg;
            } else {
                $image = @imagecreatefromjpeg($file_tmp);
            }

            // Jika gambar berhasil dibaca oleh sistem
            if($image) {
                ob_start();
                // Angka 50 di bawah ini adalah Kualitas Kompresi (50%)
                imagejpeg($image, null, 50); 
                $image_data = ob_get_clean();
                imagedestroy($image);
                // Ubah hasil kompresi menjadi base64
                $base64 = base64_encode($image_data);
            } else {
                // Jika gagal kompresi (format tidak didukung server), gunakan gambar asli
                $file_data = file_get_contents($file_tmp);
                $base64 = base64_encode($file_data);
            }
            // ----------------------------------------------
            
            // Nama file di Google Drive
            $nama_file_drive = 'profil_' . $guru_id . '_' . time() . '.jpg';
            
            // URL Web App Google Script Anda
            $script_url = "https://script.google.com/macros/s/AKfycbx5fpxTebg6XwPos9BxnjSGLcFNgS_d99ZM5fYeAuOylaq_S4RQqUgo6DAhuPAtbG2K/exec";

            // Kirim ke Google Drive menggunakan cURL
            $ch = curl_init($script_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
                'fileName' => $nama_file_drive,
                'mimeType' => 'image/jpeg',
                'fileData' => $base64,
                'folderName' => $nama_guru // Simpan di folder atas nama guru tersebut
            ]));
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); 
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
            $response = curl_exec($ch);
            curl_close($ch);
            
            $hasil = json_decode($response, true);

            // Jika sukses diunggah ke Drive, simpan ID-nya ke database
            if ($hasil && isset($hasil['status']) && $hasil['status'] == 'success') {
                $drive_file_id = $hasil['fileId'];
                
                $sqlGuru = "UPDATE guru SET foto_profil = :foto WHERE id = :id";
                $stmtGuru = $conn->prepare($sqlGuru);
                $stmtGuru->execute([':foto' => $drive_file_id, ':id' => $guru_id]);
            } else {
                $_SESSION['pesan_profil'] = ['status' => 'error', 'pesan' => 'Kredensial disimpan, tetapi gagal mengunggah foto ke Drive.'];
                header("Location: ../guru/profil.php");
                exit;
            }
        } else {
            $_SESSION['pesan_profil'] = ['status' => 'error', 'pesan' => 'Format foto harus JPG atau PNG.'];
            header("Location: ../guru/profil.php");
            exit;
        }
    }

    $_SESSION['pesan_profil'] = ['status' => 'success', 'pesan' => 'Profil Anda berhasil diperbarui!'];
    header("Location: ../guru/profil.php");
    exit;

} else {
    header("Location: ../guru/profil.php");
    exit;
}
?>