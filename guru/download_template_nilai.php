<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') { die("Akses Ditolak."); }

$thn_id = $_SESSION['thn_id'] ?? 0;
$kelas_terpilih = $_GET['kelas_id'] ?? 0;
$semester = $_GET['semester'] ?? 'ganjil';

if ($thn_id == 0) { die("Tahun Pelajaran belum diset."); }

$stmtKelas = $conn->prepare("SELECT nama_kelas FROM kelas WHERE id = ?");
$stmtKelas->execute([$kelas_terpilih]);
$nama_kelas = $stmtKelas->fetchColumn() ?: 'Unknown';

$stmtGuru = $conn->prepare("SELECT id FROM guru WHERE user_id = ?");
$stmtGuru->execute([$_SESSION['user_id']]);
$guru_id = $stmtGuru->fetchColumn();

$sqlNilai = "SELECT s.id as siswa_id, s.nama_siswa, s.nisn, s.nomor_absen, 
                    IFNULL(p.formatif1,0) as f1, IFNULL(p.formatif2,0) as f2, 
                    IFNULL(p.formatif3,0) as f3, IFNULL(p.formatif4,0) as f4, 
                    IFNULL(p.formatif5,0) as f5, IFNULL(p.formatif6,0) as f6,
                    IFNULL(p.sumatif,0) as sumatif, 
                    IFNULL(p.project1,0) as p1, IFNULL(p.project2,0) as p2,
                    IFNULL(p.project3,0) as p3, IFNULL(p.project4,0) as p4,
                    IFNULL(p.project5,0) as p5, IFNULL(p.project6,0) as p6
             FROM siswa s 
             LEFT JOIN penilaian p ON s.id = p.siswa_id AND p.guru_id = :guru_id AND p.semester = :semester AND p.tahun_pelajaran_id = :thn_id
             WHERE s.kelas_id = :kelas_id AND s.tahun_pelajaran_id = :thn_id ORDER BY s.nomor_absen ASC, s.nama_siswa ASC";
$stmtNilai = $conn->prepare($sqlNilai);
$stmtNilai->execute([':guru_id' => $guru_id, ':semester' => $semester, ':kelas_id' => $kelas_terpilih, ':thn_id' => $thn_id]);
$data_siswa_nilai = $stmtNilai->fetchAll(PDO::FETCH_ASSOC);

$nama_file = "Template_Nilai_" . str_replace(' ', '_', $nama_kelas) . "_Sem_" . ucfirst($semester) . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header("Content-Disposition: attachment; filename=$nama_file");
echo "\xEF\xBB\xBF"; 

$output = fopen('php://output', 'w');
fputcsv($output, ['Nomor Absen', 'NISN', 'Nama Lengkap Siswa', 'Formatif 1', 'Formatif 2', 'Formatif 3', 'Formatif 4', 'Formatif 5', 'Formatif 6', 'Sumatif', 'Project 1', 'Project 2', 'Project 3', 'Project 4', 'Project 5', 'Project 6'], ';');

foreach ($data_siswa_nilai as $row) {
    fputcsv($output, [
        $row['nomor_absen'], $row['nisn'], $row['nama_siswa'],
        $row['f1'], $row['f2'], $row['f3'], $row['f4'], $row['f5'], $row['f6'],
        $row['sumatif'], $row['p1'], $row['p2'], $row['p3'], $row['p4'], $row['p5'], $row['p6']
    ], ';');
}
fclose($output);
exit;
?>