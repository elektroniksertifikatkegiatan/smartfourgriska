<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { die("Akses Ditolak."); }

$thn_id = $_SESSION['thn_id'] ?? 0;
$thn_nama = $_SESSION['thn_nama'] ?? '';

$filter_mulai  = $_GET['mulai'] ?? date('Y-m-01');
$filter_sampai = $_GET['sampai'] ?? date('Y-m-t');
$filter_nama   = trim($_GET['nama'] ?? '');

$data_kbm = [];
if ($thn_id > 0) {
    $sql = "SELECT j.*, g.nama_lengkap, g.nip FROM jurnal_mengajar j JOIN guru g ON j.guru_id = g.id WHERE j.tahun_pelajaran_id = :thn_id AND j.tanggal BETWEEN :mulai AND :sampai";
    $params = [':thn_id' => $thn_id, ':mulai' => $filter_mulai, ':sampai' => $filter_sampai];

    if (!empty($filter_nama)) { $sql .= " AND g.nama_lengkap = :nama"; $params[':nama'] = $filter_nama; }
    $sql .= " ORDER BY j.tanggal DESC, g.nama_lengkap ASC";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $data_kbm = $stmt->fetchAll();
}

header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Aktivitas_KBM_" . date('d-M-Y', strtotime($filter_mulai)) . "_sd_" . date('d-M-Y', strtotime($filter_sampai)) . ".xls");
?>
<table border="1">
    <tr><th colspan="7">LAPORAN AKTIVITAS KBM GURU</th></tr>
    <tr><th colspan="7">T.A: <?= $thn_nama ?> | Periode: <?= date('d-m-Y', strtotime($filter_mulai)) ?> s/d <?= date('d-m-Y', strtotime($filter_sampai)) ?></th></tr>
    <tr><th>No</th><th>Tanggal</th><th>Nama Guru</th><th>NIP / ID</th><th>Kelas & Mapel</th><th>Materi Mengajar</th><th>Keterangan Pengganti</th></tr>
    <?php $no = 1; foreach ($data_kbm as $row): ?>
    <tr>
        <td><?= $no++; ?></td><td><?= date('d-m-Y', strtotime($row['tanggal'])) ?></td>
        <td><?= $row['nama_lengkap'] ?></td><td>'<?= $row['nip'] ?></td>
        <td><?= $row['kelas'] ?> - <?= $row['mata_pelajaran'] ?></td>
        <td><?= ($row['jenis_mengajar'] == 'Teori') ? "Teori: ".$row['materi_teori'] : (($row['jenis_mengajar'] == 'Praktek') ? "Praktek: ".$row['materi_praktek'] : "Teori: ".$row['materi_teori']." | Praktek: ".$row['materi_praktek']) ?></td>
        <td><?= ($row['status_pengganti'] == 'Ya') ? "Ganti: ".$row['guru_digantikan']." (Opsi ".$row['opsi_pengganti'].")" : "-" ?></td>
    </tr>
    <?php endforeach; ?>
</table>