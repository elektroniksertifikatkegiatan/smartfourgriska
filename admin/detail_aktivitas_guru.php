<?php
session_start();
require_once '../config/koneksi.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { die("Akses Ditolak."); }

$thn_id = $_SESSION['thn_id'] ?? 0;
$thn_nama = $_SESSION['thn_nama'] ?? '';
$nama_kepsek = "Drs. I Ketut Suarya, M.Pd.";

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
$nama_bulan = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Aktivitas KBM Guru</title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 11px; color: #000; }
        .kop-surat { border-bottom: 3px solid #000; margin-bottom: 15px; padding-bottom: 5px; text-align: center; }
        .kop-surat img { max-width: 100%; height: auto; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table, th, td { border: 1px solid black; }
        th, td { padding: 5px; text-align: center; vertical-align: middle; }
        th { background-color: #f2f2f2; }
        .text-start { text-align: left; }
        @media print { @page { margin: 1cm; size: A4 landscape; } }
    </style>
</head>
<body onload="window.print()">
    <div class="kop-surat">
        <?php $url_kop = file_exists('../kop_surat.png') ? '../kop_surat.png?v='.time() : 'https://smart.smkpgri4dps.sch.id/kopfourgriska.png'; ?>
        <img src="<?= $url_kop ?>" alt="Kop Surat">
    </div>
    
    <h3 style="text-align: center;">LAPORAN AKTIVITAS KBM GURU</h3>
    <p style="text-align: center; margin-top: -10px;"><strong>T.A: <?= htmlspecialchars($thn_nama); ?> | Periode: <?= date('d-m-Y', strtotime($filter_mulai)); ?> s/d <?= date('d-m-Y', strtotime($filter_sampai)); ?></strong></p>
    
    <table>
        <thead>
            <tr>
                <th width="3%">No</th><th width="7%">Tanggal</th><th width="15%" class="text-start">Nama Guru & NIP</th>
                <th width="10%">Kelas & Mapel</th><th width="20%" class="text-start">Materi Mengajar</th>
                <th width="10%">Jenis</th><th width="15%" class="text-start">Keterangan Pengganti</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($data_kbm) > 0): $no = 1; foreach ($data_kbm as $row): ?>
            <tr>
                <td><?= $no++; ?></td>
                <td><?= date('d-m-Y', strtotime($row['tanggal'])); ?></td>
                <td class="text-start"><b><?= htmlspecialchars($row['nama_lengkap']); ?></b><br>NIP: <?= htmlspecialchars($row['nip']); ?></td>
                <td><?= htmlspecialchars($row['kelas']); ?><br><?= htmlspecialchars($row['mata_pelajaran']); ?></td>
                <td class="text-start">
                    <?php if($row['jenis_mengajar'] == 'Teori'): ?><b>Teori:</b> <?= htmlspecialchars($row['materi_teori']); ?>
                    <?php elseif($row['jenis_mengajar'] == 'Praktek'): ?><b>Praktek:</b> <?= htmlspecialchars($row['materi_praktek']); ?>
                    <?php else: ?><b>Teori:</b> <?= htmlspecialchars($row['materi_teori']); ?><br><b>Praktek:</b> <?= htmlspecialchars($row['materi_praktek']); ?><?php endif; ?>
                </td>
                <td><?= htmlspecialchars($row['jenis_mengajar']); ?></td>
                <td class="text-start">
                    <?php if($row['status_pengganti'] == 'Ya'): ?>
                        <b>Menggantikan: <?= htmlspecialchars($row['guru_digantikan']); ?></b><br>
                        <?php if($row['opsi_pengganti'] == 1) echo "Opsi 1: Mengajar mapel diganti"; elseif($row['opsi_pengganti'] == 2) echo "Opsi 2: Mengajar mapel sendiri"; elseif($row['opsi_pengganti'] == 3) echo "Opsi 3: Mendampingi tugas"; ?>
                    <?php else: ?><center>-</center><?php endif; ?>
                </td>
            </tr>
            <?php endforeach; else: ?>
                <tr><td colspan="7" style="padding:20px;">Tidak ada data aktivitas KBM.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div style="float: right; width: 300px; text-align: center; margin-top: 30px;">
        <p>Denpasar, <?= date('d') . ' ' . $nama_bulan[(int)date('m')] . ' ' . date('Y'); ?><br>Kepala SMK PGRI 4 Denpasar</p>
        <div style="height: 60px;"></div>
        <p style="font-weight: bold; text-decoration: underline; margin:0;"><?= $nama_kepsek; ?></p>
        <p style="margin:0;">NIP. -</p>
    </div>
</body>
</html>