<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { die("Akses Ditolak."); }

$nama_file = "Template_Import_Siswa_Global.csv";
header('Content-Type: text/csv; charset=utf-8');
header("Content-Disposition: attachment; filename=$nama_file");
echo "\xEF\xBB\xBF"; 

$output = fopen('php://output', 'w');

// Header Kolom Lengkap
fputcsv($output, ['Nomor Absen', 'NISN/NIS', 'Nama Lengkap', 'L/P', 'Agama (I/H/KP/KK/B)', 'Nama Kelas (Sesuai Sistem)'], ';');

// Data Contoh 
fputcsv($output, ['1', '0012345678', 'Budi Santoso', 'L', 'H', 'X KR 1'], ';');
fputcsv($output, ['2', '0012345679', 'Ayu Lestari', 'P', 'I', 'XI TKJ 2'], ';');

fclose($output);
exit;
?>