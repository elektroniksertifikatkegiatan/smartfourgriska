<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') { die("Akses Ditolak."); }

$thn_id = $_SESSION['thn_id'] ?? 0;
$thn_nama = $_SESSION['thn_nama'] ?? '';
$kelas_terpilih = $_GET['kelas_id'] ?? 0;
$semester_terpilih = $_GET['semester'] ?? 'ganjil';

if ($thn_id == 0) { die("Tahun Pelajaran belum diset."); }

$stmtGuru = $conn->prepare("SELECT g.id, g.nama_lengkap FROM guru g JOIN users u ON g.user_id = u.id WHERE g.user_id = ?");
$stmtGuru->execute([$_SESSION['user_id']]);
$guru = $stmtGuru->fetch();
$guru_id = $guru['id'] ?? 0;

$stmtKelas = $conn->prepare("SELECT nama_kelas FROM kelas WHERE id = ?");
$stmtKelas->execute([$kelas_terpilih]);
$nama_kelas = $stmtKelas->fetchColumn() ?: 'Tidak Diketahui';

$sqlNilai = "SELECT s.id as siswa_id, s.nama_siswa, s.nisn, s.nomor_absen, s.jenis_kelamin, 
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
$stmtNilai->execute([':guru_id' => $guru_id, ':semester' => $semester_terpilih, ':kelas_id' => $kelas_terpilih, ':thn_id' => $thn_id]);
$data_siswa_nilai = $stmtNilai->fetchAll();

$nama_file = "Rekap_Nilai_" . str_replace(' ', '_', $nama_kelas) . "_Sem_" . ucfirst($semester_terpilih) . ".xls";
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=$nama_file");
header("Pragma: no-cache");
header("Expires: 0");
echo "\xEF\xBB\xBF";
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        .title-header { font-family: Arial, sans-serif; font-size: 14pt; font-weight: bold; text-align: center; }
        .meta-text { font-family: Arial, sans-serif; font-size: 11pt; }
        table { border-collapse: collapse; width: 100%; }
        th { border: 1px solid #000000; padding: 6px; font-size: 11pt; font-family: Arial, sans-serif; background-color: #144272; color: #ffffff; font-weight: bold; text-align: center; vertical-align: middle; }
        td { border: 1px solid #000000; padding: 5px; font-size: 11pt; font-family: Arial, sans-serif; vertical-align: middle; }
        .text-format { mso-number-format:"\@"; text-align: center; }
        .center-format { text-align: center; }
        .bold-text { font-weight: bold; }
        .bg-rata { background-color: #e2f0d9; font-weight: bold; text-align: center; color: #000000; }
        .bg-rata-proj { background-color: #d1f2eb; font-weight: bold; text-align: center; color: #000000; }
        .bg-umum { text-align: center; }
    </style>
</head>
<body>
    <div class="title-header">REKAPITULASI NILAI SISWA</div><br>
    <table style="border: none; margin-bottom: 15px;">
        <tr>
            <td style="border: none; font-weight: bold; width: 150px;" class="meta-text">Tahun Pelajaran</td>
            <td style="border: none;" class="meta-text">: <?= htmlspecialchars($thn_nama); ?></td>
        </tr>
        <tr>
            <td style="border: none; font-weight: bold; width: 150px;" class="meta-text">Kelas</td>
            <td style="border: none;" class="meta-text">: <?= htmlspecialchars($nama_kelas); ?></td>
        </tr>
        <tr>
            <td style="border: none; font-weight: bold;" class="meta-text">Semester</td>
            <td style="border: none;" class="meta-text">: <?= ucfirst(htmlspecialchars($semester_terpilih)); ?></td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th rowspan="2">No</th>
                <th rowspan="2">NISN</th>
                <th rowspan="2" style="text-align: left;">Nama Lengkap Siswa</th>
                <th rowspan="2">L/P</th>
                <th colspan="6">Nilai Formatif</th>
                <th rowspan="2">Sumatif</th>
                <th rowspan="2" style="background-color: #28a745;">Rata-rata<br>(F & S)</th>
                <th colspan="6">Nilai Project</th>
                <th rowspan="2" style="background-color: #20c997;">Rata-rata<br>Project</th>
            </tr>
            <tr>
                <th>F1</th><th>F2</th><th>F3</th><th>F4</th><th>F5</th><th>F6</th>
                <th>P1</th><th>P2</th><th>P3</th><th>P4</th><th>P5</th><th>P6</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            foreach ($data_siswa_nilai as $sn): 
                $f_sum = $sn['f1'] + $sn['f2'] + $sn['f3'] + $sn['f4'] + $sn['f5'] + $sn['f6'];
                $rata_formatif = $f_sum / 6;
                $rata_akhir = ($rata_formatif + $sn['sumatif']) / 2;
                $tampil_rata = number_format($rata_akhir, 1);
                
                $p_sum = $sn['p1'] + $sn['p2'] + $sn['p3'] + $sn['p4'] + $sn['p5'] + $sn['p6'];
                $rata_project = $p_sum / 6;
                $tampil_rata_proj = number_format($rata_project, 1);
            ?>
            <tr>
                <td class="text-format bold-text"><?= htmlspecialchars($sn['nomor_absen'] ?? '-'); ?></td>
                <td class="text-format"><?= htmlspecialchars($sn['nisn'] ?? '-'); ?></td>
                <td style="text-align: left;"><?= htmlspecialchars($sn['nama_siswa']); ?></td>
                <td class="center-format"><?= htmlspecialchars($sn['jenis_kelamin']); ?></td>
                
                <td class="bg-umum"><?= $sn['f1']; ?></td><td class="bg-umum"><?= $sn['f2']; ?></td>
                <td class="bg-umum"><?= $sn['f3']; ?></td><td class="bg-umum"><?= $sn['f4']; ?></td>
                <td class="bg-umum"><?= $sn['f5']; ?></td><td class="bg-umum"><?= $sn['f6']; ?></td>
                <td class="bg-umum"><?= $sn['sumatif']; ?></td>
                
                <td class="bg-rata"><?= $tampil_rata; ?></td>
                
                <td class="bg-umum"><?= $sn['p1']; ?></td><td class="bg-umum"><?= $sn['p2']; ?></td>
                <td class="bg-umum"><?= $sn['p3']; ?></td><td class="bg-umum"><?= $sn['p4']; ?></td>
                <td class="bg-umum"><?= $sn['p5']; ?></td><td class="bg-umum"><?= $sn['p6']; ?></td>
                
                <td class="bg-rata-proj"><?= $tampil_rata_proj; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <br><br>
    <table style="border: none;">
        <tr>
            <td style="border: none; text-align: center;" colspan="8">Mengetahui,<br>Kepala Sekolah<br><br><br><br><br><b><u>Drs. I Ketut Suarya, M.Pd.</u></b></td>
            <td style="border: none; text-align: center;" colspan="9">Denpasar, <?= date('d F Y'); ?><br>Guru Mata Pelajaran<br><br><br><br><br><b><u><?= htmlspecialchars($guru['nama_lengkap']); ?></u></b></td>
        </tr>
    </table>
</body>
</html>