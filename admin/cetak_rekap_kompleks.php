<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    die("Akses Ditolak."); 
}

$thn_id = $_SESSION['thn_id'] ?? 0;
$thn_nama = $_SESSION['thn_nama'] ?? '';

$nama_kepsek = "Drs. I Ketut Suarya, M.Pd.";

$filter_mulai  = isset($_GET['mulai']) ? $_GET['mulai'] : date('Y-m-01');
$filter_sampai = isset($_GET['sampai']) ? $_GET['sampai'] : date('Y-m-t');
$filter_nama = trim($_GET['nama'] ?? '');

$nama_bulan = array('', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember');

$data_rekap = [];
if ($thn_id > 0) {
    $sql = "SELECT g.id, g.nama_lengkap, g.nip,
            (SELECT COUNT(*) FROM absensi a WHERE a.guru_id = g.id AND a.tanggal BETWEEN ? AND ? AND a.tahun_pelajaran_id = ? AND (a.status = 'Hadir' OR a.status = '' OR a.status IS NULL)) AS hadir,
            (SELECT COUNT(*) FROM absensi a WHERE a.guru_id = g.id AND a.tanggal BETWEEN ? AND ? AND a.tahun_pelajaran_id = ? AND a.status = 'Dinas Luar') AS dinas_luar,
            (SELECT COUNT(*) FROM absensi a WHERE a.guru_id = g.id AND a.tanggal BETWEEN ? AND ? AND a.tahun_pelajaran_id = ? AND a.status = 'Sakit') AS sakit,
            (SELECT COUNT(*) FROM absensi a WHERE a.guru_id = g.id AND a.tanggal BETWEEN ? AND ? AND a.tahun_pelajaran_id = ? AND a.status = 'Izin') AS izin,
            (SELECT COUNT(*) FROM absensi a WHERE a.guru_id = g.id AND a.tanggal BETWEEN ? AND ? AND a.tahun_pelajaran_id = ? AND a.status = 'Alpa') AS alpa,
            (SELECT COUNT(*) FROM jurnal_mengajar j WHERE j.guru_id = g.id AND j.tanggal BETWEEN ? AND ? AND j.tahun_pelajaran_id = ?) AS total_jurnal
            FROM guru g ";
    
    $params = [
        $filter_mulai, $filter_sampai, $thn_id,
        $filter_mulai, $filter_sampai, $thn_id,
        $filter_mulai, $filter_sampai, $thn_id,
        $filter_mulai, $filter_sampai, $thn_id,
        $filter_mulai, $filter_sampai, $thn_id,
        $filter_mulai, $filter_sampai, $thn_id
    ];

    if (!empty($filter_nama)) { 
        $sql .= " WHERE g.nama_lengkap LIKE ? "; 
        $params[] = "%" . $filter_nama . "%"; 
    }
    
    $sql .= " ORDER BY g.nama_lengkap ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $data_rekap = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Rekap Kompleks - SMK PGRI 4 Denpasar</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Times+New+Roman:wght@400;700&display=swap');
        body { font-family: 'Times New Roman', Times, serif; color: #000; background: #fff; margin: 0; padding: 20px; }
        .page-container { width: 100%; max-width: 1000px; margin: 0 auto; }
        .kop-surat { width: 100%; margin-bottom: 20px; border-bottom: 3px solid #000; padding-bottom: 5px; }
        .kop-surat img { width: 100%; height: auto; display: block; }
        .judul-laporan { text-align: center; margin-bottom: 20px; }
        .judul-laporan h3 { margin: 0 0 5px 0; font-size: 16px; text-transform: uppercase; text-decoration: underline; }
        .judul-laporan p { margin: 0; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 13px; }
        th, td { border: 1px solid #000; padding: 6px; text-align: center; vertical-align: middle; }
        th { background-color: #f2f2f2; }
        .text-left { text-align: left; padding-left: 10px; }
        .signature-area { width: 100%; margin-top: 40px; display: flex; justify-content: flex-end; }
        .signature-box { width: 300px; text-align: center; font-size: 14px; }
        .signature-space { height: 80px; }
        .signature-name { font-weight: bold; text-decoration: underline; }
        @media print { @page { margin: 1cm; size: A4 landscape; } body { padding: 0; } }
    </style>
</head>
<body onload="window.print()">
    <div class="page-container">
        <div class="kop-surat">
            <?php $url_kop = file_exists('../kop_surat.png') ? '../kop_surat.png?v='.time() : 'https://smart.smkpgri4dps.sch.id/kopfourgriska.png'; ?>
            <img src="<?= $url_kop; ?>" alt="Kop Surat">
        </div>
        <div class="judul-laporan">
            <h3>Laporan Rekapitulasi Aktivitas Guru</h3>
            <p><strong>Periode: <?= date('d-m-Y', strtotime($filter_mulai)) ?> s/d <?= date('d-m-Y', strtotime($filter_sampai)) ?> | T.A: <?= $thn_nama ?></strong></p>
        </div>
        <table>
            <thead>
                <tr>
                    <th width="5%" rowspan="2">No</th>
                    <th width="15%" rowspan="2">NIP / ID</th>
                    <th class="text-left" rowspan="2">Nama Guru</th>
                    <th colspan="5">TOTAL KEHADIRAN</th>
                    <th width="15%" rowspan="2">Jurnal Mengajar<br>(Kali)</th>
                </tr>
                <tr>
                    <th width="8%">Hadir</th>
                    <th width="8%">Din.Luar</th>
                    <th width="8%">Sakit</th>
                    <th width="8%">Izin</th>
                    <th width="8%">Alpa</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($data_rekap) > 0): $no = 1; foreach ($data_rekap as $row): ?>
                <tr>
                    <td><?= $no++; ?></td>
                    <td><?= htmlspecialchars($row['nip'] ?? '-'); ?></td>
                    <td class="text-left"><?= htmlspecialchars($row['nama_lengkap']); ?></td>
                    <td><strong><?= $row['hadir']; ?></strong></td>
                    <td><strong><?= $row['dinas_luar']; ?></strong></td>
                    <td><strong><?= $row['sakit']; ?></strong></td>
                    <td><strong><?= $row['izin']; ?></strong></td>
                    <td><strong><?= $row['alpa']; ?></strong></td>
                    <td><strong><?= $row['total_jurnal']; ?></strong></td>
                </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="9" style="padding:20px;">Tidak ada data rekap untuk periode ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="signature-area">
            <div class="signature-box">
                <p>Denpasar, <?= date('d') . ' ' . $nama_bulan[(int)date('m')] . ' ' . date('Y'); ?><br>Kepala SMK PGRI 4 Denpasar</p>
                <div class="signature-space"></div>
                <p class="signature-name"><?= $nama_kepsek ?></p>
                <p style="margin:0;">NIP. -</p>
            </div>
        </div>
    </div>
</body>
</html>