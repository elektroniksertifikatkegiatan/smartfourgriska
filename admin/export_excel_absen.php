<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { die("Akses Ditolak"); }

$thn_id = $_SESSION['thn_id'] ?? 0;

$filter_mulai  = isset($_GET['mulai']) ? $_GET['mulai'] : date('Y-m-01');
$filter_sampai = isset($_GET['sampai']) ? $_GET['sampai'] : date('Y-m-t');
$filter_nama   = isset($_GET['nama']) ? trim($_GET['nama']) : '';
$sort          = isset($_GET['sort']) ? $_GET['sort'] : 'tanggal_desc';

$sql = "SELECT a.*, g.nama_lengkap, g.nip FROM absensi a JOIN guru g ON a.guru_id = g.id WHERE a.tahun_pelajaran_id = :thn_id ";
$params = [':thn_id' => $thn_id];

if (!empty($filter_mulai) && !empty($filter_sampai)) {
    $sql .= " AND a.tanggal BETWEEN :mulai AND :sampai";
    $params[':mulai'] = $filter_mulai;
    $params[':sampai'] = $filter_sampai;
}

if (!empty($filter_nama)) { $sql .= " AND g.nama_lengkap LIKE :nama"; $params[':nama'] = "%$filter_nama%"; }

if ($sort == 'tanggal_asc') { $sql .= " ORDER BY a.tanggal ASC, a.waktu_hadir ASC"; }
elseif ($sort == 'nama_asc') { $sql .= " ORDER BY g.nama_lengkap ASC, a.tanggal DESC"; }
elseif ($sort == 'nama_desc') { $sql .= " ORDER BY g.nama_lengkap DESC, a.tanggal DESC"; }
else { $sql .= " ORDER BY a.tanggal DESC, a.waktu_hadir DESC"; }

$data = [];
if ($thn_id > 0) {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll();
}

header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Absensi_" . date('d-M-Y', strtotime($filter_mulai)) . "_sd_" . date('d-M-Y', strtotime($filter_sampai)) . ".xls");
?>
<table border="1">
    <tr><th colspan="9">Laporan Absensi Guru SMK PGRI 4 Denpasar</th></tr>
    <tr><th colspan="9">Periode: <?= date('d-m-Y', strtotime($filter_mulai)) ?> s/d <?= date('d-m-Y', strtotime($filter_sampai)) ?></th></tr>
    <tr style="background-color: #f2f2f2;">
        <th>No</th>
        <th>Hari</th>
        <th>Tanggal</th>
        <th>NIP / ID Guru</th>
        <th>Nama Lengkap</th>
        <th>Waktu Hadir</th>
        <th>Waktu Pulang</th>
        <th>Status</th>
        <th>Keterangan</th>
    </tr>
    <?php 
    $no = 1;
    $hari_indo = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
    foreach ($data as $row): 
        $hari = $hari_indo[date('l', strtotime($row['tanggal']))];
        $status_absen = isset($row['status']) && $row['status'] != '' ? $row['status'] : 'Hadir';
        $keterangan = isset($row['keterangan']) && $row['keterangan'] != '' ? $row['keterangan'] : '-';
        
        $waktu_h = ($status_absen == 'Hadir' || $status_absen == 'Dinas Luar') ? ($row['waktu_hadir'] ?: '-') : '-';
        $waktu_p = ($status_absen == 'Hadir' || $status_absen == 'Dinas Luar') ? ($row['waktu_pulang'] ?: 'Belum Absen') : '-';
    ?>
    <tr>
        <td style="text-align: center;"><?= $no++ ?></td>
        <td><?= $hari ?></td>
        <td><?= date('d-m-Y', strtotime($row['tanggal'])) ?></td>
        <td>'<?= $row['nip'] ?></td>
        <td><?= $row['nama_lengkap'] ?></td>
        <td style="text-align: center;"><?= $waktu_h ?></td>
        <td style="text-align: center;"><?= $waktu_p ?></td>
        <td style="font-weight: bold;"><?= strtoupper($status_absen) ?></td>
        <td><?= htmlspecialchars($keterangan) ?></td>
    </tr>
    <?php endforeach; ?>
</table>