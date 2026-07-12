<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { die("Akses Ditolak"); }

$thn_id = $_SESSION['thn_id'] ?? 0;

$filter_mulai  = isset($_GET['mulai']) ? $_GET['mulai'] : date('Y-m-01');
$filter_sampai = isset($_GET['sampai']) ? $_GET['sampai'] : date('Y-m-t');
$filter_nama   = isset($_GET['nama']) ? trim($_GET['nama']) : '';
$filter_jenis  = isset($_GET['jenis']) ? $_GET['jenis'] : '';
$sort          = isset($_GET['sort']) ? $_GET['sort'] : 'tanggal_desc';

$sql = "SELECT j.*, g.nama_lengkap, g.nip FROM jurnal_mengajar j JOIN guru g ON j.guru_id = g.id WHERE j.tahun_pelajaran_id = :thn_id ";
$params = [':thn_id' => $thn_id];

if (!empty($filter_mulai) && !empty($filter_sampai)) {
    $sql .= " AND j.tanggal BETWEEN :mulai AND :sampai";
    $params[':mulai'] = $filter_mulai;
    $params[':sampai'] = $filter_sampai;
}
if (!empty($filter_nama)) { 
    $sql .= " AND g.nama_lengkap LIKE :nama"; 
    $params[':nama'] = "%$filter_nama%"; 
}
if (!empty($filter_jenis)) {
    $sql .= " AND j.jenis_mengajar = :jenis";
    $params[':jenis'] = $filter_jenis;
}

if ($sort == 'tanggal_asc') { $sql .= " ORDER BY j.tanggal ASC, j.created_at ASC"; }
elseif ($sort == 'nama_asc') { $sql .= " ORDER BY g.nama_lengkap ASC, j.tanggal DESC"; }
elseif ($sort == 'jenis_asc') { $sql .= " ORDER BY j.jenis_mengajar ASC, j.tanggal DESC"; }
else { $sql .= " ORDER BY j.tanggal DESC, j.created_at DESC"; }

$data = [];
if ($thn_id > 0) {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $data = $stmt->fetchAll();
}

header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Jurnal_" . date('d-M-Y', strtotime($filter_mulai)) . "_sd_" . date('d-M-Y', strtotime($filter_sampai)) . ".xls");
?>
<table border="1">
    <tr><th colspan="12">Laporan Jurnal Mengajar Guru - SMK PGRI 4 Denpasar</th></tr>
    <tr><th colspan="12">Periode: <?= date('d-m-Y', strtotime($filter_mulai)) ?> s/d <?= date('d-m-Y', strtotime($filter_sampai)) ?></th></tr>
    <tr>
        <th>No</th><th>Tanggal</th><th>Waktu Mengisi</th><th>NIP / ID Guru</th>
        <th>Nama Guru</th><th>Kelas</th><th>Mata Pelajaran</th><th>Jenis Mengajar</th>
        <th>Jam Ke</th><th>Total Jam</th><th>Materi / Kegiatan</th><th>Keterangan Pengganti</th>
    </tr>
    <?php $no = 1; foreach ($data as $row): ?>
    <tr>
        <td><?= $no++ ?></td><td><?= date('d-m-Y', strtotime($row['tanggal'])) ?></td>
        <td><?= date('H:i', strtotime($row['created_at'])) ?> WITA</td><td>'<?= $row['nip'] ?></td> 
        <td><?= $row['nama_lengkap'] ?> <?= ($row['status_pengganti'] == 'Ya') ? "(Pengganti: " . $row['guru_digantikan'] . ")" : "" ?></td>
        <td><?= $row['kelas'] ?></td><td><?= $row['mata_pelajaran'] ?></td><td><?= $row['jenis_mengajar'] ?></td>
        <td><?= $row['jam_pelajaran'] ?></td><td><?= $row['jumlah_jam'] ?></td>
        <td>
            <?php 
                if($row['jenis_mengajar'] == 'Teori') { echo "Teori: " . $row['materi_teori']; }
                elseif($row['jenis_mengajar'] == 'Praktek') { echo "Praktek: " . $row['materi_praktek']; }
                else { echo "Teori: " . $row['materi_teori'] . " | Praktek: " . $row['materi_praktek']; }
            ?>
        </td>
        <td>
            <?php 
            if($row['status_pengganti'] == 'Ya') {
                $opsi = isset($row['opsi_pengganti']) ? $row['opsi_pengganti'] : null;
                if($opsi == 1) { echo "Opsi 1: Mengajar mapel guru yang digantikan."; }
                elseif($opsi == 2) { echo "Opsi 2: Mengajar mapel Guru Pengganti sendiri."; }
                elseif($opsi == 3) { echo "Opsi 3: Mendampingi siswa mengerjakan tugas."; }
                else { echo "Opsi belum dipilih"; }
            } else { echo "-"; }
            ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>