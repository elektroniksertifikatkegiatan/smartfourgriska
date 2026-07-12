<?php
session_start();
require_once '../config/koneksi.php';
require_once '../admin/SimpleXLSX.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') { die("Akses ditolak."); }

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['import_nilai'])) {
    $kelas_id = $_POST['kelas_id'];
    $semester = $_POST['semester'];
    $tahun_pelajaran_id = $_POST['tahun_pelajaran_id'] ?? ($_SESSION['thn_id'] ?? 0);
    
    if ($tahun_pelajaran_id == 0) {
        $_SESSION['pesan_error'] = "Sesi Tahun Pelajaran tidak ditemukan.";
        header("Location: ../guru/penilaian_siswa.php?kelas_id=$kelas_id&semester=$semester");
        exit;
    }

    $stmtGuru = $conn->prepare("SELECT id FROM guru WHERE user_id = ?");
    $stmtGuru->execute([$_SESSION['user_id']]);
    $guru_id = $stmtGuru->fetchColumn();

    if (isset($_FILES['file_excel']) && $_FILES['file_excel']['error'] == 0) {
        $file_name = $_FILES['file_excel']['name'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $berhasil = 0; $gagal = 0;
        
        try {
            $stmtSiswa = $conn->prepare("SELECT id, nisn, LOWER(TRIM(nama_siswa)) as nama FROM siswa WHERE kelas_id = ? AND tahun_pelajaran_id = ?");
            $stmtSiswa->execute([$kelas_id, $tahun_pelajaran_id]);
            $map_siswa = [];
            while ($s = $stmtSiswa->fetch(PDO::FETCH_ASSOC)) {
                if (!empty($s['nisn'])) { $map_siswa['nisn_'.$s['nisn']] = $s['id']; }
                $map_siswa['nama_'.$s['nama']] = $s['id'];
            }

            $conn->beginTransaction();
            
            $stmtCek = $conn->prepare("SELECT id FROM penilaian WHERE siswa_id = ? AND guru_id = ? AND semester = ? AND tahun_pelajaran_id = ?");
            $stmtInsert = $conn->prepare("INSERT INTO penilaian (siswa_id, guru_id, semester, tahun_pelajaran_id, formatif1, formatif2, formatif3, formatif4, formatif5, formatif6, sumatif, project1, project2, project3, project4, project5, project6) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtUpdate = $conn->prepare("UPDATE penilaian SET formatif1=?, formatif2=?, formatif3=?, formatif4=?, formatif5=?, formatif6=?, sumatif=?, project1=?, project2=?, project3=?, project4=?, project5=?, project6=? WHERE id = ?");

            $processRow = function($row) use ($stmtCek, $stmtInsert, $stmtUpdate, $guru_id, $semester, $tahun_pelajaran_id, $map_siswa, &$berhasil, &$gagal) {
                $nisn = trim($row[1] ?? '');
                $nama = strtolower(trim($row[2] ?? ''));
                if (empty($nama) && empty($nisn)) return;

                $siswa_id = null;
                if (!empty($nisn) && isset($map_siswa['nisn_'.$nisn])) { $siswa_id = $map_siswa['nisn_'.$nisn]; } 
                else if (isset($map_siswa['nama_'.$nama])) { $siswa_id = $map_siswa['nama_'.$nama]; }

                if ($siswa_id) {
                    $stmtCek->execute([$siswa_id, $guru_id, $semester, $tahun_pelajaran_id]);
                    $ada = $stmtCek->fetchColumn();

                    $f1 = (int)($row[3] ?? 0); $f2 = (int)($row[4] ?? 0); $f3 = (int)($row[5] ?? 0);
                    $f4 = (int)($row[6] ?? 0); $f5 = (int)($row[7] ?? 0); $f6 = (int)($row[8] ?? 0);
                    $sum = (int)($row[9] ?? 0); 
                    $p1 = (int)($row[10] ?? 0); $p2 = (int)($row[11] ?? 0); $p3 = (int)($row[12] ?? 0);
                    $p4 = (int)($row[13] ?? 0); $p5 = (int)($row[14] ?? 0); $p6 = (int)($row[15] ?? 0);

                    if ($ada) { $stmtUpdate->execute([$f1, $f2, $f3, $f4, $f5, $f6, $sum, $p1, $p2, $p3, $p4, $p5, $p6, $ada]); } 
                    else { $stmtInsert->execute([$siswa_id, $guru_id, $semester, $tahun_pelajaran_id, $f1, $f2, $f3, $f4, $f5, $f6, $sum, $p1, $p2, $p3, $p4, $p5, $p6]); }
                    $berhasil++;
                } else { $gagal++; }
            };

            if ($ext == 'xlsx') {
                if ($xlsx = SimpleXLSX::parse($_FILES['file_excel']['tmp_name'])) {
                    foreach ($xlsx->rows() as $index => $row) {
                        if ($index === 0) continue; 
                        $processRow($row);
                    }
                } else { throw new Exception("Gagal membaca file XLSX."); }
            } elseif ($ext == 'csv') {
                $handle = fopen($_FILES['file_excel']['tmp_name'], "r");
                $first_line = fgets($handle);
                $delimiter = (strpos($first_line, ';') !== false) ? ';' : ',';
                rewind($handle);
                $index = 0;
                while (($row = fgetcsv($handle, 1000, $delimiter)) !== FALSE) {
                    if ($index === 0) { $index++; continue; }
                    $processRow($row);
                }
                fclose($handle);
            } else { throw new Exception("Format tidak didukung. Harap upload .csv atau .xlsx"); }

            $conn->commit();
            $msg_gagal = $gagal > 0 ? " <br><small class='text-danger'>*$gagal data diabaikan karena siswa tidak ditemukan.*</small>" : "";
            $_SESSION['pesan'] = "<strong>Import Selesai:</strong> $berhasil data nilai berhasil diperbarui.$msg_gagal";

        } catch (Exception $e) {
            $conn->rollBack();
            $_SESSION['pesan_error'] = "Kesalahan saat import: " . $e->getMessage();
        }
    } else {
        $_SESSION['pesan_error'] = "File gagal diunggah/tidak valid.";
    }
    
    header("Location: ../guru/penilaian_siswa.php?kelas_id=$kelas_id&semester=$semester");
    exit;
}
header("Location: ../index.php");
exit;
?>