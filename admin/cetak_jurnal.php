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

$periode = date('d-m-Y', strtotime($filter_mulai)) . " s/d " . date('d-m-Y', strtotime($filter_sampai));
$nama_bulan = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan Jurnal - SMK PGRI 4 Denpasar</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Times+New+Roman:wght@400;700&display=swap');
        body { font-family: 'Times New Roman', Times, serif; color: #000; background: #fff; margin: 0; padding: 20px; }
        .page-container { width: 100%; max-width: 1050px; margin: 0 auto; }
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
            <h3>Laporan Jurnal Mengajar Guru</h3>
            <p>Periode: <?= $periode; ?></p>
        </div>
        <table>
            <thead>
                <tr>
                    <th width="3%">No</th><th width="7%">Tanggal</th><th width="5%">Waktu</th>
                    <th width="14%">Nama Guru</th><th width="5%">Kelas</th><th width="9%">Mapel</th>
                    <th width="7%">Jenis</th><th width="5%">Jam</th><th width="4%">Tot</th>
                    <th width="24%">Materi Pokok / Kegiatan</th><th width="17%">Keterangan Pengganti</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($data) > 0): $no = 1; foreach ($data as $row): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= date('d-m-Y', strtotime($row['tanggal'])) ?></td>
                    <td><?= date('H:i', strtotime($row['created_at'])) ?></td>
                    <td class="text-left">
                        <b><?= htmlspecialchars($row['nama_lengkap']) ?></b><br>
                        <?php if($row['status_pengganti'] == 'Ya'): ?>
                            <span style="font-size:11px;"><b>Pengganti:</b> <?= htmlspecialchars($row['guru_digantikan']); ?></span><br>
                        <?php endif; ?>
                        <span style="font-size:11px;">NIP: <?= htmlspecialchars($row['nip']) ?></span>
                    </td>
                    <td><?= htmlspecialchars($row['kelas']) ?></td>
                    <td><?= htmlspecialchars($row['mata_pelajaran']) ?></td>
                    <td><?= htmlspecialchars($row['jenis_mengajar']) ?></td>
                    <td>Ke-<?= htmlspecialchars($row['jam_pelajaran']) ?></td>
                    <td><?= htmlspecialchars($row['jumlah_jam']) ?></td>
                    <td class="text-left">
                        <?php if($row['jenis_mengajar'] == 'Teori'): ?>
                            <b>Teori:</b> <?= htmlspecialchars($row['materi_teori']); ?>
                        <?php elseif($row['jenis_mengajar'] == 'Praktek'): ?>
                            <b>Praktek:</b> <?= htmlspecialchars($row['materi_praktek']); ?>
                        <?php else: ?>
                            <b>Teori:</b> <?= htmlspecialchars($row['materi_teori']); ?><br>
                            <b>Praktek:</b> <?= htmlspecialchars($row['materi_praktek']); ?>
                        <?php endif; ?>
                    </td>
                    <td class="text-left">
                        <?php 
                        if($row['status_pengganti'] == 'Ya') {
                            $opsi = isset($row['opsi_pengganti']) ? $row['opsi_pengganti'] : null;
                            if($opsi == 1) { echo "<b>Opsi 1:</b><br><span style='font-size:11px;'>Mengajar mapel guru yang digantikan.</span>"; }
                            elseif($opsi == 2) { echo "<b>Opsi 2:</b><br><span style='font-size:11px;'>Mengajar mapel sendiri.</span>"; }
                            elseif($opsi == 3) { echo "<b>Opsi 3:</b><br><span style='font-size:11px;'>Mendampingi siswa mengerjakan tugas.</span>"; }
                            else { echo "Opsi belum dipilih"; }
                        } else {
                            echo "<center>-</center>";
                        }
                        ?>
                    </td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="11" style="padding: 20px;">Tidak ada data jurnal untuk Tahun Ajaran ini.</td></tr>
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