<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Akses Ditolak.");
}

$guru_id = $_GET['guru_id'] ?? 'all';
$tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-t');
$semester = $_GET['semester'] ?? 'ganjil';

$where = ""; $params = [];
if ($guru_id !== 'all') {
    $where = "WHERE g.id = ?"; $params[] = $guru_id;
}
$stmtGuru = $conn->prepare("SELECT g.id, g.nama_lengkap, g.mata_pelajaran, u.username as nip FROM guru g JOIN users u ON g.user_id = u.id $where ORDER BY g.nama_lengkap ASC");
$stmtGuru->execute($params);
$data_guru = $stmtGuru->fetchAll();

if (empty($data_guru)) {
    die("Data guru tidak ditemukan.");
}

$nama_file = "Detail_Aktivitas_Guru_" . date('dMy') . ".xls";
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
        table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11pt; margin-bottom: 30px; }
        th { border: 1px solid #000; padding: 6px; text-align: center; font-weight: bold; }
        td { border: 1px solid #000; padding: 5px; vertical-align: middle; }
        .text-center { text-align: center; }
        .bg-head { background-color: #0A2647; color: #fff; font-size: 12pt; text-align: left; padding: 10px; }
        .bg-success { background-color: #28a745; color: #fff; }
        .bg-primary { background-color: #007bff; color: #fff; }
        .text-format { mso-number-format:"\@"; }
    </style>
</head>
<body>
    <div style="font-size: 14pt; font-weight: bold; text-align: center; margin-bottom: 10px;">DETAIL LOG AKTIVITAS GURU KBM</div>
    <div style="text-align: center; margin-bottom: 20px;">Periode: <?= date('d/m/Y', strtotime($tgl_awal)); ?> - <?= date('d/m/Y', strtotime($tgl_akhir)); ?> | Semester: <?= ucfirst($semester); ?></div>

    <?php foreach($data_guru as $guru): ?>
        <?php
            $g_id = $guru['id'];
            $stmtLogA = $conn->prepare("SELECT ab.tanggal, k.nama_kelas, SUM(CASE WHEN ab.status = 'H' THEN 1 ELSE 0 END) as h, SUM(CASE WHEN ab.status = 'S' THEN 1 ELSE 0 END) as s, SUM(CASE WHEN ab.status = 'I' THEN 1 ELSE 0 END) as i, SUM(CASE WHEN ab.status = 'A' THEN 1 ELSE 0 END) as a, COUNT(ab.id) as total_siswa FROM absensi_siswa ab JOIN siswa s ON ab.siswa_id = s.id JOIN kelas k ON s.kelas_id = k.id WHERE ab.guru_id = :guru_id AND ab.tanggal BETWEEN :tgl_awal AND :tgl_akhir GROUP BY ab.tanggal, k.id ORDER BY ab.tanggal DESC, k.nama_kelas ASC");
            $stmtLogA->execute([':guru_id' => $g_id, ':tgl_awal' => $tgl_awal, ':tgl_akhir' => $tgl_akhir]);
            $log_absen = $stmtLogA->fetchAll();

            $stmtLogN = $conn->prepare("SELECT k.nama_kelas, COUNT(p.id) as total_dinilai FROM penilaian p JOIN siswa s ON p.siswa_id = s.id JOIN kelas k ON s.kelas_id = k.id WHERE p.guru_id = :guru_id AND p.semester = :semester GROUP BY k.id ORDER BY k.nama_kelas ASC");
            $stmtLogN->execute([':guru_id' => $g_id, ':semester' => $semester]);
            $log_nilai = $stmtLogN->fetchAll();
        ?>

        <table>
            <tr>
                <th colspan="7" class="bg-head">
                    GURU: <?= htmlspecialchars($guru['nama_lengkap']); ?> (NIP: <?= htmlspecialchars($guru['nip']); ?>) | Mapel: <?= htmlspecialchars($guru['mata_pelajaran'] ?? '-'); ?>
                </th>
            </tr>
            <tr>
                <th colspan="5" class="bg-success">Log Absensi Siswa</th>
                <th colspan="2" class="bg-primary">Log Penilaian</th>
            </tr>
            <tr>
                <th style="background-color: #d4edda;">Tanggal</th>
                <th style="background-color: #d4edda;">Kelas Diabsen</th>
                <th style="background-color: #d4edda;">Kehadiran (H/S/I/A)</th>
                <th style="background-color: #d4edda;">Total Siswa</th>
                <th style="border-right: 2px solid #000;"></th> <th style="background-color: #cce5ff;">Kelas Dinilai</th>
                <th style="background-color: #cce5ff;">Total Siswa Dinilai</th>
            </tr>
            
            <?php 
            $max_rows = max(count($log_absen), count($log_nilai));
            if ($max_rows == 0): 
            ?>
                <tr><td colspan="7" class="text-center">Tidak ada aktivitas di periode ini.</td></tr>
            <?php 
            else:
                for ($i = 0; $i < $max_rows; $i++): 
                    $absen = $log_absen[$i] ?? null;
                    $nilai = $log_nilai[$i] ?? null;
            ?>
                <tr>
                    <td class="text-center text-format"><?= $absen ? date('d/m/Y', strtotime($absen['tanggal'])) : ''; ?></td>
                    <td class="text-center"><?= $absen ? htmlspecialchars($absen['nama_kelas']) : ''; ?></td>
                    <td class="text-center"><?= $absen ? "H:{$absen['h']}, S:{$absen['s']}, I:{$absen['i']}, A:{$absen['a']}" : ''; ?></td>
                    <td class="text-center font-weight-bold"><?= $absen ? $absen['total_siswa'] : ''; ?></td>
                    
                    <td style="border-right: 2px solid #000; background-color: #f8f9fa;"></td>
                    
                    <td class="text-center"><?= $nilai ? htmlspecialchars($nilai['nama_kelas']) : ''; ?></td>
                    <td class="text-center font-weight-bold"><?= $nilai ? $nilai['total_dinilai'] . ' Siswa' : ''; ?></td>
                </tr>
                <?php endfor; ?>
            <?php endif; ?>
        </table>
    <?php endforeach; ?>
</body>
</html>