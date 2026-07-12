<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') { die("Akses Ditolak."); }

// Cek Sesi Tahun Pelajaran
$thn_id = $_SESSION['thn_id'] ?? 0;
$thn_nama = $_SESSION['thn_nama'] ?? '';
$thn_semester = $_SESSION['thn_semester'] ?? '';

if ($thn_id == 0) { die("Tahun Pelajaran belum diset. Silakan kembali ke halaman sebelumnya."); }

// Ambil Informasi Guru
$stmtGuru = $conn->prepare("SELECT id, nama_lengkap FROM guru WHERE user_id = ?");
$stmtGuru->execute([$_SESSION['user_id']]);
$guru = $stmtGuru->fetch();
$guru_id = $guru['id'] ?? 0;

// Ambil Riwayat Kehadiran (Filter berdasarkan Tahun Pelajaran)
$stmtRiwayat = $conn->prepare("SELECT * FROM absensi WHERE guru_id = :guru_id AND tahun_pelajaran_id = :thn_id ORDER BY tanggal ASC");
$stmtRiwayat->execute([':guru_id' => $guru_id, ':thn_id' => $thn_id]);
$riwayat_absen = $stmtRiwayat->fetchAll();

$hari_indo = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];

// Header Ekspor Excel
$nama_file = "Riwayat_Absensi_" . str_replace(' ', '_', $guru['nama_lengkap']) . "_Sem_" . ucfirst($thn_semester) . ".xls";
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=$nama_file");
header("Pragma: no-cache");
header("Expires: 0");
echo "\xEF\xBB\xBF"; // UTF-8 BOM
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        .title-header { font-family: Arial, sans-serif; font-size: 14pt; font-weight: bold; text-align: center; }
        .meta-text { font-family: Arial, sans-serif; font-size: 11pt; }
        table { border-collapse: collapse; width: 100%; }
        th { border: 1px solid #000000; padding: 8px; font-size: 11pt; font-family: Arial, sans-serif; background-color: #144272; color: #ffffff; font-weight: bold; text-align: center; vertical-align: middle; }
        td { border: 1px solid #000000; padding: 6px; font-size: 11pt; font-family: Arial, sans-serif; vertical-align: middle; text-align: center; }
    </style>
</head>
<body>
    <div class="title-header">REKAPITULASI KEHADIRAN GURU</div><br>
    <table style="border: none; margin-bottom: 15px;">
        <tr>
            <td style="border: none; font-weight: bold; text-align: left; width: 150px;" class="meta-text">Nama Guru</td>
            <td style="border: none; text-align: left;" class="meta-text">: <?= htmlspecialchars($guru['nama_lengkap']); ?></td>
        </tr>
        <tr>
            <td style="border: none; font-weight: bold; text-align: left;" class="meta-text">Tahun Pelajaran</td>
            <td style="border: none; text-align: left;" class="meta-text">: <?= htmlspecialchars($thn_nama); ?></td>
        </tr>
        <tr>
            <td style="border: none; font-weight: bold; text-align: left;" class="meta-text">Semester</td>
            <td style="border: none; text-align: left;" class="meta-text">: <?= ucfirst(htmlspecialchars($thn_semester)); ?></td>
        </tr>
    </table>

    <table>
        <thead>
            <tr>
                <th style="width: 50px;">No</th>
                <th style="width: 200px;">Hari, Tanggal</th>
                <th style="width: 150px;">Waktu Hadir</th>
                <th style="width: 150px;">Waktu Pulang</th>
                <th style="width: 150px;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($riwayat_absen) > 0): $no = 1; foreach($riwayat_absen as $row): 
                $hari_row = $hari_indo[date('l', strtotime($row['tanggal']))];
                $tgl_row = date('d-m-Y', strtotime($row['tanggal']));
                $waktu_h = !empty($row['waktu_hadir']) ? $row['waktu_hadir'] . " WITA" : "-";
                $waktu_p = !empty($row['waktu_pulang']) ? $row['waktu_pulang'] . " WITA" : "-";
                
                $ket = "Lengkap";
                if(empty($row['waktu_hadir'])) $ket = "Tidak Hadir";
                else if(empty($row['waktu_pulang'])) $ket = "Lupa Absen Pulang";
            ?>
            <tr>
                <td><?= $no++; ?></td>
                <td><?= $hari_row ?>, <?= $tgl_row ?></td>
                <td><?= $waktu_h ?></td>
                <td><?= $waktu_p ?></td>
                <td><?= $ket ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="5">Belum ada riwayat kehadiran pada semester ini.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    <br><br>
    <table style="border: none;">
        <tr>
            <td style="border: none;" colspan="3"></td>
            <td style="border: none; text-align: center;" colspan="2">
                Denpasar, <?= date('d F Y'); ?><br>Mengetahui,<br>Kepala Sekolah<br><br><br><br><br>
                <b><u>Drs. I Ketut Suarya, M.Pd.</u></b>
            </td>
        </tr>
    </table>
</body>
</html>