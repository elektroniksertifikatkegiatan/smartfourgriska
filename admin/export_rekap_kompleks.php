<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { die("Akses Ditolak."); }

$thn_id = $_SESSION['thn_id'] ?? 0;
$thn_nama = $_SESSION['thn_nama'] ?? '';

$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');
$filter_nama = trim($_GET['nama'] ?? '');
$nama_bulan = array('', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');

$data_rekap = [];
if ($thn_id > 0) {
    $sql = "SELECT g.id, g.nama_lengkap, g.nip,
            (SELECT COUNT(*) FROM absensi a WHERE a.guru_id = g.id AND MONTH(a.tanggal) = ? AND YEAR(a.tanggal) = ? AND a.tahun_pelajaran_id = ? AND (a.status = 'Hadir' OR a.status = '' OR a.status IS NULL)) AS hadir,
            (SELECT COUNT(*) FROM absensi a WHERE a.guru_id = g.id AND MONTH(a.tanggal) = ? AND YEAR(a.tanggal) = ? AND a.tahun_pelajaran_id = ? AND a.status = 'Dinas Luar') AS dinas_luar,
            (SELECT COUNT(*) FROM absensi a WHERE a.guru_id = g.id AND MONTH(a.tanggal) = ? AND YEAR(a.tanggal) = ? AND a.tahun_pelajaran_id = ? AND a.status = 'Sakit') AS sakit,
            (SELECT COUNT(*) FROM absensi a WHERE a.guru_id = g.id AND MONTH(a.tanggal) = ? AND YEAR(a.tanggal) = ? AND a.tahun_pelajaran_id = ? AND a.status = 'Izin') AS izin,
            (SELECT COUNT(*) FROM absensi a WHERE a.guru_id = g.id AND MONTH(a.tanggal) = ? AND YEAR(a.tanggal) = ? AND a.tahun_pelajaran_id = ? AND a.status = 'Alpa') AS alpa,
            (SELECT COUNT(*) FROM jurnal_mengajar j WHERE j.guru_id = g.id AND MONTH(j.tanggal) = ? AND YEAR(j.tanggal) = ? AND j.tahun_pelajaran_id = ?) AS total_jurnal
            FROM guru g ";
    
    $params = [$bulan, $tahun, $thn_id, $bulan, $tahun, $thn_id, $bulan, $tahun, $thn_id, $bulan, $tahun, $thn_id, $bulan, $tahun, $thn_id, $bulan, $tahun, $thn_id];

    if (!empty($filter_nama)) { 
        $sql .= " WHERE g.nama_lengkap LIKE ? "; 
        $params[] = "%" . $filter_nama . "%"; 
    }
    
    $sql .= " ORDER BY g.nama_lengkap ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $data_rekap = $stmt->fetchAll();
}

header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Rekap_Aktivitas_" . $nama_bulan[(int)$bulan] . "_$tahun.xls");
?>
<table border="1">
    <tr><th colspan="9">LAPORAN REKAPITULASI AKTIVITAS BULANAN GURU</th></tr>
    <tr><th colspan="9">T.A: <?= $thn_nama ?> | Bulan: <?= $nama_bulan[(int)$bulan] ?> Tahun <?= $tahun ?></th></tr>
    <tr></tr>
    <tr style="background-color: #d9edf7;">
        <th>No</th>
        <th>NIP / ID Guru</th>
        <th>Nama Guru</th>
        <th>Hadir (Hari)</th>
        <th>Dinas Luar (Hari)</th>
        <th>Sakit (Hari)</th>
        <th>Izin (Hari)</th>
        <th>Alpa (Hari)</th>
        <th>Total Jurnal Terisi (Kali)</th>
    </tr>
    <?php if (count($data_rekap) > 0): $no = 1; foreach ($data_rekap as $row): ?>
    <tr>
        <td style="text-align: center;"><?= $no++ ?></td>
        <td>'<?= $row['nip'] ?></td>
        <td><?= $row['nama_lengkap'] ?></td>
        <td style="text-align: center;"><?= $row['hadir'] ?></td>
        <td style="text-align: center;"><?= $row['dinas_luar'] ?></td>
        <td style="text-align: center;"><?= $row['sakit'] ?></td>
        <td style="text-align: center;"><?= $row['izin'] ?></td>
        <td style="text-align: center;"><?= $row['alpa'] ?></td>
        <td style="text-align: center;"><?= $row['total_jurnal'] ?></td>
    </tr>
    <?php endforeach; else: ?>
    <tr><td colspan="9">Tidak ada data rekap pada periode ini.</td></tr>
    <?php endif; ?>
</table>