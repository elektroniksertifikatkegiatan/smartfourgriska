<?php
session_start();
require_once '../config/koneksi.php';

// Validasi akses
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'guru') {
    exit('Akses ditolak.');
}

// Cek Sesi Tahun Pelajaran
$thn_id = $_SESSION['thn_id'] ?? 0;
$thn_nama = $_SESSION['thn_nama'] ?? '';
$thn_semester = $_SESSION['thn_semester'] ?? '';

if ($thn_id == 0) {
    exit('Sesi Tahun Pelajaran belum diatur. Silakan kembali ke halaman sebelumnya.');
}

// Ambil parameter
$kelas_terpilih = $_GET['kelas_id'] ?? 0;
$tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-t');
$mode = $_GET['mode'] ?? 'mapel';

if ($kelas_terpilih == 0) {
    exit('Kelas tidak valid.');
}

$stmtGuru = $conn->prepare("SELECT id, nama_lengkap FROM guru WHERE user_id = ?");
$stmtGuru->execute([$_SESSION['user_id']]);
$guru = $stmtGuru->fetch();
$guru_id = $guru['id'] ?? 0;
$nama_guru = $guru['nama_lengkap'] ?? '';

$stmtK = $conn->prepare("SELECT nama_kelas FROM kelas WHERE id = ?");
$stmtK->execute([$kelas_terpilih]);
$nama_kelas = $stmtK->fetchColumn();

// Setup Header
$nama_file = ($mode === 'wali' ? "Rekap_Wali_Kelas_" : "Rekap_Mapel_") . str_replace(' ', '_', $nama_kelas) . "_" . date('Ymd_His');
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename={$nama_file}.xls");
header("Pragma: no-cache");
header("Expires: 0");

// PENGAMBILAN DATA (Dengan Filter Tahun Ajaran)
$stmtS = $conn->prepare("SELECT id, nama_siswa, jenis_kelamin, nomor_absen FROM siswa WHERE kelas_id = :kelas_id AND tahun_pelajaran_id = :thn_id ORDER BY nomor_absen ASC, nama_siswa ASC");
$stmtS->execute([':kelas_id' => $kelas_terpilih, ':thn_id' => $thn_id]);
$data_siswa = $stmtS->fetchAll();

$matrix_absen = [];
$matrix_waktu = [];

if ($mode === 'mapel') {
    $stmtT = $conn->prepare("SELECT DISTINCT ab.tanggal FROM absensi_siswa ab 
                             JOIN siswa s ON ab.siswa_id = s.id 
                             WHERE s.kelas_id = :kelas_id AND ab.guru_id = :guru_id 
                             AND ab.tanggal BETWEEN :tgl_awal AND :tgl_akhir 
                             AND ab.tahun_pelajaran_id = :thn_id ORDER BY ab.tanggal ASC");
    $stmtT->execute([':kelas_id' => $kelas_terpilih, ':guru_id' => $guru_id, ':tgl_awal' => $tgl_awal, ':tgl_akhir' => $tgl_akhir, ':thn_id' => $thn_id]);
    $data_tanggal = $stmtT->fetchAll(PDO::FETCH_COLUMN);

    $stmtA = $conn->prepare("SELECT ab.siswa_id, ab.tanggal, ab.status, ab.keterangan_waktu 
                             FROM absensi_siswa ab JOIN siswa s ON ab.siswa_id = s.id 
                             WHERE s.kelas_id = :kelas_id AND ab.guru_id = :guru_id 
                             AND ab.tanggal BETWEEN :tgl_awal AND :tgl_akhir 
                             AND ab.tahun_pelajaran_id = :thn_id");
    $stmtA->execute([':kelas_id' => $kelas_terpilih, ':guru_id' => $guru_id, ':tgl_awal' => $tgl_awal, ':tgl_akhir' => $tgl_akhir, ':thn_id' => $thn_id]);
    
    while ($row = $stmtA->fetch(PDO::FETCH_ASSOC)) {
        $matrix_absen[$row['siswa_id']][$row['tanggal']] = $row['status'];
        $matrix_waktu[$row['siswa_id']][$row['tanggal']] = $row['keterangan_waktu'];
    }
} else {
    $stmtT = $conn->prepare("SELECT DISTINCT ab.tanggal FROM absensi_siswa ab 
                             JOIN siswa s ON ab.siswa_id = s.id 
                             WHERE s.kelas_id = :kelas_id 
                             AND ab.tanggal BETWEEN :tgl_awal AND :tgl_akhir 
                             AND ab.tahun_pelajaran_id = :thn_id ORDER BY ab.tanggal ASC");
    $stmtT->execute([':kelas_id' => $kelas_terpilih, ':tgl_awal' => $tgl_awal, ':tgl_akhir' => $tgl_akhir, ':thn_id' => $thn_id]);
    $data_tanggal = $stmtT->fetchAll(PDO::FETCH_COLUMN);

    $stmtA = $conn->prepare("SELECT ab.siswa_id, ab.tanggal, ab.status, ab.keterangan_waktu 
                             FROM absensi_siswa ab JOIN siswa s ON ab.siswa_id = s.id 
                             WHERE s.kelas_id = :kelas_id 
                             AND ab.tanggal BETWEEN :tgl_awal AND :tgl_akhir 
                             AND ab.tahun_pelajaran_id = :thn_id");
    $stmtA->execute([':kelas_id' => $kelas_terpilih, ':tgl_awal' => $tgl_awal, ':tgl_akhir' => $tgl_akhir, ':thn_id' => $thn_id]);
    
    while ($row = $stmtA->fetch(PDO::FETCH_ASSOC)) {
        $matrix_absen[$row['siswa_id']][$row['tanggal']][] = [
            'status' => $row['status'],
            'waktu' => $row['keterangan_waktu']
        ];
    }
}

$jml_kolom_total = $mode === 'wali' ? 8 : 7;
?>
<!DOCTYPE html>
<html>
<head>
    <style>
        table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; }
        th, td { border: 1px solid #000; padding: 5px; font-size: 11pt; vertical-align: middle; }
        th { text-align: center; font-weight: bold; }
        .bg-head { background-color: #d9d9d9; }
        .text-center { text-align: center; }
        .lbt { color: red; font-size: 8pt; font-weight: bold; }
        .bls { color: #b91c1c; font-size: 8pt; font-weight: bold; }
    </style>
</head>
<body>
    <table border="0" style="border: none;">
        <tr>
            <td colspan="<?= 3 + count($data_tanggal) + $jml_kolom_total; ?>" style="text-align: center; font-size: 14pt; font-weight: bold; border: none;">
                SMK PGRI 4 DENPASAR
            </td>
        </tr>
        <tr>
            <td colspan="<?= 3 + count($data_tanggal) + $jml_kolom_total; ?>" style="text-align: center; font-size: 11pt; font-style: italic; border: none;">
                "Disiplin, Berbudaya, Berprestasi"
            </td>
        </tr>
        <tr>
            <td colspan="<?= 3 + count($data_tanggal) + $jml_kolom_total; ?>" style="text-align: center; font-size: 12pt; font-weight: bold; border: none; padding-top: 10px;">
                REKAPITULASI ABSENSI SISWA (MODE <?= strtoupper($mode === 'wali' ? 'WALI KELAS' : 'MAPEL GURU') ?>)
            </td>
        </tr>
        <tr>
            <td colspan="3" style="border: none; font-weight: bold;">Tahun Pelajaran</td>
            <td colspan="<?= count($data_tanggal) + $jml_kolom_total; ?>" style="border: none;">: <?= htmlspecialchars($thn_nama); ?> (Semester <?= htmlspecialchars($thn_semester); ?>)</td>
        </tr>
        <tr>
            <td colspan="3" style="border: none; font-weight: bold;">Kelas</td>
            <td colspan="<?= count($data_tanggal) + $jml_kolom_total; ?>" style="border: none;">: <?= htmlspecialchars($nama_kelas); ?></td>
        </tr>
        <tr>
            <td colspan="3" style="border: none; font-weight: bold;">Periode</td>
            <td colspan="<?= count($data_tanggal) + $jml_kolom_total; ?>" style="border: none;">: <?= date('d M Y', strtotime($tgl_awal)); ?> s/d <?= date('d M Y', strtotime($tgl_akhir)); ?></td>
        </tr>
        <tr><td colspan="<?= 3 + count($data_tanggal) + $jml_kolom_total; ?>" style="border: none;"></td></tr>
    </table>

    <table border="1">
        <thead>
            <tr class="bg-head">
                <th rowspan="2">No</th>
                <th rowspan="2" style="width: 250px;">Nama Lengkap</th>
                <th rowspan="2">L/P</th>
                <?php if(empty($data_tanggal)): ?>
                    <th rowspan="2">Belum ada absen di rentang ini</th>
                <?php else: ?>
                    <th colspan="<?= count($data_tanggal); ?>">Tanggal Pertemuan</th>
                <?php endif; ?>
                <th colspan="<?= $jml_kolom_total; ?>">Total Perekaman</th>
            </tr>
            <tr class="bg-head">
                <?php foreach($data_tanggal as $tgl): ?>
                    <th><?= date('d/m', strtotime($tgl)); ?></th>
                <?php endforeach; ?>
                <th>H</th>
                <th>S</th>
                <th>I</th>
                <th>A</th>
                <th>P</th>
                <th>D</th>
                <th>Lambat</th>
                <?php if($mode === 'wali'): ?>
                    <th style="background-color: #fef2f2; color: #b91c1c;">Bolos</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php 
            if(empty($data_siswa)): 
            ?>
                <tr><td colspan="<?= 3 + count($data_tanggal) + $jml_kolom_total; ?>" class="text-center">Tidak ada data siswa pada Tahun Ajaran ini.</td></tr>
            <?php 
            else:
                foreach ($data_siswa as $siswa): 
                    $tot_h = 0; $tot_s = 0; $tot_i = 0; $tot_a = 0; $tot_p = 0; $tot_d = 0; $tot_lambat = 0; $tot_bolos = 0;
            ?>
            <tr>
                <td class="text-center"><?= htmlspecialchars($siswa['nomor_absen'] ?? '-'); ?></td>
                <td><?= htmlspecialchars($siswa['nama_siswa']); ?></td>
                <td class="text-center"><?= $siswa['jenis_kelamin']; ?></td>
                
                <?php if(empty($data_tanggal)): ?>
                    <td class="text-center">-</td>
                <?php endif; ?>

                <?php foreach($data_tanggal as $tgl): 
                    $tampil_status = '-';

                    if ($mode === 'mapel') {
                        $status = $matrix_absen[$siswa['id']][$tgl] ?? '-';
                        $waktu = $matrix_waktu[$siswa['id']][$tgl] ?? '';

                        if($status == 'Hadir') { 
                            $tot_h++; 
                            if($waktu == 'Terlambat') {
                                $tampil_status = 'H <span class="lbt">(Lbt)</span>';
                                $tot_lambat++;
                            } else {
                                $tampil_status = 'H';
                            }
                        }
                        elseif($status == 'Sakit') { $tampil_status = 'S'; $tot_s++; }
                        elseif($status == 'Izin') { $tampil_status = 'I'; $tot_i++; }
                        elseif($status == 'Alpa') { $tampil_status = 'A'; $tot_a++; }
                        elseif($status == 'Permisi') { $tampil_status = 'P'; $tot_p++; }
                        elseif($status == 'Dispensasi') { $tampil_status = 'D'; $tot_d++; }
                    } else {
                        $day_entries = $matrix_absen[$siswa['id']][$tgl] ?? [];
                        
                        if (!empty($day_entries) && is_array($day_entries)) {
                            $statuses = array_column($day_entries, 'status');
                            $waktus = array_column($day_entries, 'waktu');
                            
                            $has_alpa = in_array('Alpa', $statuses);
                            $has_hadir = in_array('Hadir', $statuses);
                            $has_sakit = in_array('Sakit', $statuses);
                            $has_izin = in_array('Izin', $statuses);
                            $has_permisi = in_array('Permisi', $statuses);
                            $has_dispensasi = in_array('Dispensasi', $statuses);
                            $has_terlambat = in_array('Terlambat', $waktus);

                            if ($has_alpa && ($has_hadir || $has_sakit || $has_izin || $has_permisi || $has_dispensasi)) {
                                $tampil_status = 'H <span class="bls">(Bls)</span>';
                                $tot_h++;
                                $tot_bolos++;
                            } 
                            else if ($has_alpa) { $tampil_status = 'A'; $tot_a++; } 
                            else if ($has_hadir) {
                                $tot_h++;
                                if ($has_terlambat) {
                                    $tampil_status = 'H <span class="lbt">(Lbt)</span>';
                                    $tot_lambat++;
                                } else {
                                    $tampil_status = 'H';
                                }
                            } 
                            elseif ($has_sakit) { $tampil_status = 'S'; $tot_s++; }
                            elseif ($has_izin) { $tampil_status = 'I'; $tot_i++; }
                            elseif ($has_permisi) { $tampil_status = 'P'; $tot_p++; }
                            elseif ($has_dispensasi) { $tampil_status = 'D'; $tot_d++; }
                        }
                    }
                ?>
                    <td class="text-center"><?= $tampil_status; ?></td>
                <?php endforeach; ?>

                <td class="text-center" style="font-weight:bold;"><?= $tot_h; ?></td>
                <td class="text-center" style="font-weight:bold;"><?= $tot_s; ?></td>
                <td class="text-center" style="font-weight:bold;"><?= $tot_i; ?></td>
                <td class="text-center" style="font-weight:bold;"><?= $tot_a; ?></td>
                <td class="text-center" style="font-weight:bold;"><?= $tot_p; ?></td>
                <td class="text-center" style="font-weight:bold;"><?= $tot_d; ?></td>
                <td class="text-center" style="font-weight:bold; color:red;"><?= $tot_lambat; ?></td>
                <?php if($mode === 'wali'): ?>
                    <td class="text-center" style="font-weight:bold; color:#b91c1c; background-color:#fef2f2;"><?= $tot_bolos; ?></td>
                <?php endif; ?>
            </tr>
            <?php 
                endforeach; 
            endif;
            ?>
        </tbody>
    </table>

    <table border="0" style="border: none; margin-top: 30px;">
        <tr><td colspan="<?= 3 + count($data_tanggal) + $jml_kolom_total; ?>" style="border: none;"></td></tr>
        <tr>
            <td colspan="<?= max(3, floor((3 + count($data_tanggal) + $jml_kolom_total) / 2)); ?>" style="text-align: center; border: none;">
                Mengetahui,<br>Kepala Sekolah<br><br><br><br>
                <b><u>Drs. I Ketut Suarya, M.Pd.</u></b>
            </td>
            <td colspan="<?= ceil((3 + count($data_tanggal) + $jml_kolom_total) / 2); ?>" style="text-align: center; border: none;">
                Denpasar, <?= date('d F Y'); ?><br>Guru Mata Pelajaran / Wali Kelas<br><br><br><br>
                <b><u><?= htmlspecialchars($nama_guru); ?></u></b>
            </td>
        </tr>
    </table>
</body>
</html>