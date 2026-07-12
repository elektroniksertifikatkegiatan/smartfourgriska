<?php
session_start();
require_once '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simpan_nilai'])) {
    $guru_id  = $_POST['guru_id'];
    $tahun_pelajaran_id = $_POST['tahun_pelajaran_id'] ?? ($_SESSION['thn_id'] ?? 0);
    $kelas_id = $_POST['kelas_id'];
    $semester = $_POST['semester'];

    $f1 = $_POST['f1'] ?? [];
    $f2 = $_POST['f2'] ?? [];
    $f3 = $_POST['f3'] ?? [];
    $f4 = $_POST['f4'] ?? [];
    $f5 = $_POST['f5'] ?? [];
    $f6 = $_POST['f6'] ?? [];
    $sumatif = $_POST['sumatif'] ?? [];
    $p1 = $_POST['p1'] ?? [];
    $p2 = $_POST['p2'] ?? [];
    $p3 = $_POST['p3'] ?? [];
    $p4 = $_POST['p4'] ?? [];
    $p5 = $_POST['p5'] ?? [];
    $p6 = $_POST['p6'] ?? [];

    if ($tahun_pelajaran_id == 0) {
        $_SESSION['pesan_error'] = "Sesi Tahun Pelajaran tidak ditemukan.";
        header("Location: ../guru/penilaian_siswa.php?kelas_id=$kelas_id&semester=$semester");
        exit;
    }

    try {
        $conn->beginTransaction();

        $stmtCek = $conn->prepare("SELECT id FROM penilaian WHERE siswa_id = ? AND guru_id = ? AND semester = ? AND tahun_pelajaran_id = ?");
        
        $stmtInsert = $conn->prepare("INSERT INTO penilaian (siswa_id, guru_id, semester, tahun_pelajaran_id, formatif1, formatif2, formatif3, formatif4, formatif5, formatif6, sumatif, project1, project2, project3, project4, project5, project6) 
                                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                                      
        $stmtUpdate = $conn->prepare("UPDATE penilaian SET formatif1=?, formatif2=?, formatif3=?, formatif4=?, formatif5=?, formatif6=?, sumatif=?, project1=?, project2=?, project3=?, project4=?, project5=?, project6=? 
                                      WHERE id = ?");

        foreach ($f1 as $siswa_id => $val) {
            $stmtCek->execute([$siswa_id, $guru_id, $semester, $tahun_pelajaran_id]);
            $ada = $stmtCek->fetchColumn();

            if ($ada) {
                $stmtUpdate->execute([
                    (int)$f1[$siswa_id], (int)$f2[$siswa_id], (int)$f3[$siswa_id], (int)$f4[$siswa_id], (int)$f5[$siswa_id], (int)$f6[$siswa_id], 
                    (int)$sumatif[$siswa_id], (int)$p1[$siswa_id], (int)$p2[$siswa_id], (int)$p3[$siswa_id], (int)$p4[$siswa_id], (int)$p5[$siswa_id], (int)$p6[$siswa_id], $ada
                ]);
            } else {
                $stmtInsert->execute([
                    $siswa_id, $guru_id, $semester, $tahun_pelajaran_id,
                    (int)$f1[$siswa_id], (int)$f2[$siswa_id], (int)$f3[$siswa_id], (int)$f4[$siswa_id], (int)$f5[$siswa_id], (int)$f6[$siswa_id], 
                    (int)$sumatif[$siswa_id], (int)$p1[$siswa_id], (int)$p2[$siswa_id], (int)$p3[$siswa_id], (int)$p4[$siswa_id], (int)$p5[$siswa_id], (int)$p6[$siswa_id]
                ]);
            }
        }

        $conn->commit();
        $_SESSION['pesan'] = "Seluruh matriks nilai siswa berhasil diperbarui ke server.";
    } catch (PDOException $e) {
        $conn->rollBack();
        $_SESSION['pesan_error'] = "Gagal memproses pengisian nilai: " . $e->getMessage();
    }

    header("Location: ../guru/penilaian_siswa.php?kelas_id=$kelas_id&semester=$semester");
    exit;
}
header("Location: ../index.php");
exit;
?>