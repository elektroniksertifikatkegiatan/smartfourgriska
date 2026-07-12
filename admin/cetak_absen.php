<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { die("Akses Ditolak"); }

// Kunci dengan sesi Tahun Pelajaran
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

$periode = date('d-m-Y', strtotime($filter_mulai)) . " s/d " . date('d-m-Y', strtotime($filter_sampai));
$nama_bulan = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Absensi - SMK PGRI 4 Denpasar</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Times+New+Roman:wght@400;700&display=swap');
        body { font-family: 'Times New Roman', Times, serif; color: #000; background: #fff; margin: 0; padding: 20px; }
        .page-container { width: 100%; max-width: 800px; margin: 0 auto; }
        .kop-surat { width: 100%; margin-bottom: 20px; border-bottom: 3px solid #000; padding-bottom: 5px; }
        .kop-surat img { width: 100%; height: auto; display: block; }
        .judul-laporan { text-align: center; margin-bottom: 20px; }
        .judul-laporan h3 { margin: 0 0 5px 0; font-size: 16px; text-transform: uppercase; text-decoration: underline; }
        .judul-laporan p { margin: 0; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 12px; }
        th, td { border: 1px solid #000; padding: 8px 5px; text-align: center; vertical-align: middle; }
        th { background-color: #f2f2f2; }
        .text-left { text-align: left; padding-left: 10px; }
        .signature-area { width: 100%; margin-top: 40px; display: flex; justify-content: flex-end; }
        .signature-box { width: 300px; text-align: center; font-size: 14px; }
        .signature-space { height: 80px; }
        .signature-name { font-weight: bold; text-decoration: underline; }
        .badge { display: inline-block; padding: 2px 5px; border-radius: 3px; font-weight: bold; font-size: 11px;}
        @media print { @page { margin: 1cm; size: landscape; } body { padding: 0; } .page-container { max-width: 100%; } }
    </style>
</head>
<body onload="window.print()">
    <div class="page-container">
        <div class="kop-surat">
            <?php $url_kop = file_exists('../kop_surat.png') ? '../kop_surat.png?v='.time() : 'https://smart.smkpgri4dps.sch.id/kopfourgriska.png'; ?>
            <img src="<?= $url_kop; ?>" alt="Kop Surat">
        </div>
        <div class="judul-laporan">
            <h3>Laporan Kehadiran Guru</h3>
            <p>Periode: <?= $periode; ?></p>
        </div>
        <table>
            <thead>
                <tr>
                    <th width="4%">No</th>
                    <th width="12%">Hari, Tanggal</th>
                    <th width="12%">NIP</th>
                    <th width="20%">Nama Guru</th>
                    <th width="10%">Hadir</th>
                    <th width="10%">Pulang</th>
                    <th width="10%">Status</th>
                    <th width="22%">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if (count($data) > 0):
                    $no = 1;
                    $hari_indo = ['Sunday'=>'Minggu','Monday'=>'Senin','Tuesday'=>'Selasa','Wednesday'=>'Rabu','Thursday'=>'Kamis','Friday'=>'Jumat','Saturday'=>'Sabtu'];
                    foreach ($data as $row): 
                        $hari = $hari_indo[date('l', strtotime($row['tanggal']))];
                        $status_absen = isset($row['status']) && $row['status'] != '' ? $row['status'] : 'Hadir';
                        $keterangan = isset($row['keterangan']) && $row['keterangan'] != '' ? htmlspecialchars($row['keterangan']) : "-";
                        
                        $waktu_h = ($status_absen == 'Hadir' || $status_absen == 'Dinas Luar') ? ($row['waktu_hadir'] ?: '-') : '-';
                        $waktu_p = ($status_absen == 'Hadir' || $status_absen == 'Dinas Luar') ? ($row['waktu_pulang'] ?: '-') : '-';
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= $hari ?>,<br><?= date('d-m-Y', strtotime($row['tanggal'])) ?></td>
                    <td><?= $row['nip'] ?></td>
                    <td class="text-left"><b><?= $row['nama_lengkap'] ?></b></td>
                    <td><?= $waktu_h ?></td>
                    <td><?= $waktu_p ?></td>
                    <td><b><?= strtoupper($status_absen) ?></b></td>
                    <td class="text-left" style="font-style: italic;"><?= $keterangan ?></td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="8" style="padding: 20px;">Tidak ada data absensi untuk periode ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
        <div class="signature-area">
            <div class="signature-box">
                <p>Denpasar, <?= date('d') . ' ' . $nama_bulan[date('m')] . ' ' . date('Y'); ?><br>Kepala SMK PGRI 4 Denpasar</p>
                <div class="signature-space"></div>
                <p class="signature-name">Drs. I Ketut Suarya, M.Pd.</p>
                <p style="margin:0;">NIP. -</p>
            </div>
        </div>
    </div>
</body>
</html>