<?php
session_start();
require_once '../config/koneksi.php';

// Proteksi Akses Langsung
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Akses ditolak.");
}

// =========================================================================
// FUNGSI PEMBUAT NIP 18 DIGIT (Format PDO) UNTUK INPUT MANUAL
// =========================================================================
function generateIdGuru($conn, $tgl_lahir, $tmt, $jk) {
    // Jika tanggal kosong, set default agar tidak error
    if(empty($tgl_lahir)) $tgl_lahir = date('Y-m-d');
    if(empty($tmt)) $tmt = date('Y-m-d');
    if(empty($jk)) $jk = 'L';

    // Komponen 1: Tanggal Lahir (8 Digit: YYYYMMDD)
    $part1 = date('Ymd', strtotime($tgl_lahir));
    
    // Komponen 2: TMT (6 Digit: YYYYMM)
    $part2 = date('Ym', strtotime($tmt));
    
    // Komponen 3: Jenis Kelamin (1 Digit: L=1, P=2)
    $part3 = ($jk == 'L' || $jk == 'l') ? '1' : '2';
    
    // Gabungkan Komponen 1, 2, dan 3 sebagai Prefix (15 Digit)
    $prefix = $part1 . $part2 . $part3;
    
    // Komponen 4: Nomor Urut Pendaftaran Global (3 Digit)
    // Mengambil seluruh NIP di database tanpa mempedulikan prefix
    $stmt = $conn->prepare("SELECT nip FROM guru WHERE nip IS NOT NULL AND nip != ''");
    $stmt->execute();
    $semua_guru = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $max_urut = 0;
    
    // Melakukan looping ke semua data NIP untuk mencari 3 digit akhiran yang paling besar
    foreach ($semua_guru as $guru) {
        // Mengambil 3 karakter paling kanan dari string NIP
        $urut_sekarang = (int)substr($guru['nip'], -3);
        
        if ($urut_sekarang > $max_urut) {
            $max_urut = $urut_sekarang;
        }
    }
    
    // Tambahkan 1 dari nilai paling besar yang ditemukan di sistem
    $urutan = $max_urut + 1;
    
    // Format menjadi 3 digit (contoh: 1 menjadi 001, 12 menjadi 012)
    $part4 = sprintf("%03d", $urutan);
    
    // Kembalikan 18 Digit NIP Utuh
    return $prefix . $part4;
}

// ==========================================
// 1. PROSES SIMPAN / UPDATE DATA
// ==========================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_guru'])) {
    
    // Ambil data dari form (Termasuk kolom-kolom baru)
    $id_guru        = $_POST['id_guru']; 
    $nip            = trim($_POST['nip']);
    $nama_lengkap   = trim($_POST['nama_lengkap']);
    $tempat_lahir   = trim($_POST['tempat_lahir']);
    $tanggal_lahir  = trim($_POST['tanggal_lahir']);
    $tmt            = trim($_POST['tmt']);
    $jenis_kelamin  = trim($_POST['jenis_kelamin']);
    $mata_pelajaran = trim($_POST['mata_pelajaran']);
    $kelas_diajar   = trim($_POST['kelas_diajar']);
    $no_hp          = trim($_POST['no_hp']);
    $password       = $_POST['password'];

    try {
        // Mulai Transaksi (agar jika salah satu query gagal, database tidak corrupt)
        $conn->beginTransaction();

        if (empty($id_guru)) {
            // ==========================================
            // MODE TAMBAH BARU
            // ==========================================
            
            // Jika NIP dikosongkan oleh admin, generate otomatis 18 digit
            if (empty($nip)) {
                $nip = generateIdGuru($conn, $tanggal_lahir, $tmt, $jenis_kelamin);
            }

            // Cek apakah NIP sudah ada di tabel guru
            $cekSql = "SELECT nip FROM guru WHERE nip = :nip LIMIT 1";
            $cekStmt = $conn->prepare($cekSql);
            $cekStmt->execute([':nip' => $nip]);
            if ($cekStmt->rowCount() > 0) {
                $_SESSION['pesan'] = "Gagal menambah guru. NIP/Username $nip sudah terdaftar.";
                $conn->rollBack();
                header("Location: ../admin/kelola_guru.php");
                exit;
            }

            // A. Insert ke tabel users (untuk akun login)
            if(empty($password)) {
                die("Password wajib diisi untuk guru baru.");
            }
            $password_hashed = password_hash($password, PASSWORD_DEFAULT);

            $sqlUser = "INSERT INTO users (username, password, role) VALUES (:username, :password, 'guru')";
            $stmtUser = $conn->prepare($sqlUser);
            $stmtUser->execute([
                ':username' => $nip, 
                ':password' => $password_hashed
            ]);

            // Dapatkan ID user yang baru saja dibuat
            $new_user_id = $conn->lastInsertId();

            // B. Insert ke tabel guru beserta SEMUA kolom barunya
            $sqlGuru = "INSERT INTO guru (user_id, nip, nama_lengkap, tempat_lahir, tanggal_lahir, tmt, jenis_kelamin, mata_pelajaran, kelas_diajar, no_hp) 
                        VALUES (:user_id, :nip, :nama_lengkap, :tempat_lahir, :tanggal_lahir, :tmt, :jenis_kelamin, :mata_pelajaran, :kelas_diajar, :no_hp)";
            $stmtGuru = $conn->prepare($sqlGuru);
            $stmtGuru->execute([
                ':user_id'        => $new_user_id,
                ':nip'            => $nip,
                ':nama_lengkap'   => $nama_lengkap,
                ':tempat_lahir'   => $tempat_lahir,
                ':tanggal_lahir'  => $tanggal_lahir,
                ':tmt'            => $tmt,
                ':jenis_kelamin'  => $jenis_kelamin,
                ':mata_pelajaran' => $mata_pelajaran,
                ':kelas_diajar'   => $kelas_diajar,
                ':no_hp'          => $no_hp
            ]);

            $_SESSION['pesan'] = "Guru baru berhasil ditambahkan! NIP/Username: " . $nip;

        } else {
            // ==========================================
            // MODE UPDATE / EDIT DATA
            // ==========================================
            
            // A. Update tabel guru (Semua kolom baru diikutsertakan)
            $sqlGuruUpdate = "UPDATE guru SET 
                              nama_lengkap = :nama_lengkap, 
                              tempat_lahir = :tempat_lahir,
                              tanggal_lahir = :tanggal_lahir,
                              tmt = :tmt,
                              jenis_kelamin = :jenis_kelamin,
                              mata_pelajaran = :mata_pelajaran,
                              kelas_diajar = :kelas_diajar,
                              no_hp = :no_hp 
                              WHERE id = :id_guru";
            $stmtGuruUpdate = $conn->prepare($sqlGuruUpdate);
            $stmtGuruUpdate->execute([
                ':nama_lengkap'   => $nama_lengkap,
                ':tempat_lahir'   => $tempat_lahir,
                ':tanggal_lahir'  => $tanggal_lahir,
                ':tmt'            => $tmt,
                ':jenis_kelamin'  => $jenis_kelamin,
                ':mata_pelajaran' => $mata_pelajaran,
                ':kelas_diajar'   => $kelas_diajar,
                ':no_hp'          => $no_hp,
                ':id_guru'        => $id_guru
            ]);

            // B. Cek apakah admin ingin mengubah password juga
            if (!empty($password)) {
                $sqlGetUserId = "SELECT user_id FROM guru WHERE id = :id_guru";
                $stmtGetUserId = $conn->prepare($sqlGetUserId);
                $stmtGetUserId->execute([':id_guru' => $id_guru]);
                $user = $stmtGetUserId->fetch();
                
                if ($user) {
                    $password_hashed = password_hash($password, PASSWORD_DEFAULT);
                    $sqlPassUpdate = "UPDATE users SET password = :password WHERE id = :user_id";
                    $stmtPassUpdate = $conn->prepare($sqlPassUpdate);
                    $stmtPassUpdate->execute([
                        ':password' => $password_hashed,
                        ':user_id' => $user['user_id']
                    ]);
                }
            }

            $_SESSION['pesan'] = "Data profil $nama_lengkap berhasil diperbarui.";
        }

        // Commit Transaksi jika semua lancar
        $conn->commit();

    } catch (PDOException $e) {
        // Rollback Transaksi jika ada error
        $conn->rollBack();
        $_SESSION['pesan'] = "Error Database: " . $e->getMessage();
    }

    // Redirect kembali ke halaman kelola guru
    header("Location: ../admin/kelola_guru.php");
    exit;
}

// ==========================================
// 2. PROSES HAPUS DATA (Via link GET)
// ==========================================
if (isset($_GET['hapus'])) {
    $id_guru_hapus = $_GET['hapus'];

    try {
        $conn->beginTransaction();

        $sqlGetData = "SELECT nama_lengkap, user_id FROM guru WHERE id = :id";
        $stmtGetData = $conn->prepare($sqlGetData);
        $stmtGetData->execute([':id' => $id_guru_hapus]);
        $guru_data = $stmtGetData->fetch();

        if ($guru_data) {
            $nama = $guru_data['nama_lengkap'];
            $user_id = $guru_data['user_id'];

            // Hapus di tabel `users` (Tabel `guru` akan ikut terhapus otomatis karena ON DELETE CASCADE)
            $sqlDeleteUser = "DELETE FROM users WHERE id = :user_id";
            $stmtDeleteUser = $conn->prepare($sqlDeleteUser);
            $stmtDeleteUser->execute([':user_id' => $user_id]);

            $_SESSION['pesan'] = "Data guru $nama dan akun loginnya berhasil dihapus.";
        } else {
            $_SESSION['pesan'] = "Gagal menghapus. Data tidak ditemukan.";
        }

        $conn->commit();

    } catch (PDOException $e) {
        $conn->rollBack();
        $_SESSION['pesan'] = "Gagal menghapus data: " . $e->getMessage();
    }

    header("Location: ../admin/kelola_guru.php");
    exit;
}

// Jika ada yang mencoba mengakses file ini secara acak
header("Location: ../index.php");
exit;
?>