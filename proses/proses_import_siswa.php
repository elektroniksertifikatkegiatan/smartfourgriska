<?php
session_start();
require_once '../config/koneksi.php';
require_once '../admin/SimpleXLSX.php';

ini_set('auto_detect_line_endings', TRUE);

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    die("Akses ditolak."); 
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['file_excel'])) {
    
    $tahun_pelajaran_id = $_POST['tahun_pelajaran_id'] ?? 0;

    if ($tahun_pelajaran_id == 0) {
        $_SESSION['pesan_error'] = "Gagal! Sesi Tahun Pelajaran belum aktif.";
        header("Location: ../admin/kelola_siswa.php"); exit;
    }

    if ($_FILES['file_excel']['error'] == 0) {
        $file_name = $_FILES['file_excel']['name'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $berhasil = 0; $gagal = 0; $rincian_error = [];

        try {
            // Mapping referensi nama kelas bersih (contoh: "X KR 1" jadi "xkr1")
            $stmtKelas = $conn->query("SELECT id, LOWER(REPLACE(nama_kelas, ' ', '')) as nama_kelas_bersih FROM kelas");
            $map_kelas = [];
            while ($k = $stmtKelas->fetch(PDO::FETCH_ASSOC)) {
                $map_kelas[$k['nama_kelas_bersih']] = $k['id'];
            }

            // BACA FILE (XLSX ATAU CSV) KE DALAM ARRAY
            $rows = [];
            if ($ext == 'xlsx') {
                if ($xlsx = SimpleXLSX::parse($_FILES['file_excel']['tmp_name'])) {
                    $rows = $xlsx->rows();
                } else { throw new Exception("Gagal membaca file Excel (.xlsx)."); }
            } elseif ($ext == 'csv') {
                $handle = fopen($_FILES['file_excel']['tmp_name'], "r");
                $first_line = fgets($handle);
                $delimiter = (strpos($first_line, ';') !== false) ? ';' : ','; 
                rewind($handle);
                while (($data = fgetcsv($handle, 1000, $delimiter)) !== FALSE) {
                    $rows[] = $data;
                }
                fclose($handle);
            } else { 
                throw new Exception("Format file tidak didukung. Gunakan .csv atau .xlsx"); 
            }

            if (count($rows) < 2) {
                throw new Exception("File kosong atau hanya berisi judul kolom (Header) saja.");
            }

            // =========================================================================
            // FITUR AUTO-MAPPING: Mencari posisi kolom secara otomatis berdasarkan judul
            // =========================================================================
            $header = $rows[0];
            $idx_nama = -1; $idx_nisn = -1; $idx_jk = -1; $idx_agama = -1; $idx_kelas = -1; $idx_absen = -1;
            
            foreach($header as $i => $col) {
                $col_clean = strtolower(preg_replace('/[^a-z0-9]/i', '', $col)); // Buang spasi/simbol
                if (strpos($col_clean, 'nama') !== false && strpos($col_clean, 'kelas') === false) $idx_nama = $i;
                elseif (strpos($col_clean, 'nisn') !== false || strpos($col_clean, 'nis') !== false) $idx_nisn = $i;
                elseif (strpos($col_clean, 'lp') !== false || strpos($col_clean, 'kelamin') !== false) $idx_jk = $i;
                elseif (strpos($col_clean, 'agama') !== false) $idx_agama = $i;
                elseif (strpos($col_clean, 'kelas') !== false) $idx_kelas = $i;
                elseif (strpos($col_clean, 'absen') !== false) $idx_absen = $i;
            }

            if ($idx_nama === -1 || $idx_kelas === -1) {
                throw new Exception("Sistem tidak menemukan kolom 'Nama' atau 'Kelas' di file Anda. Pastikan baris pertama adalah judul kolom.");
            }

            $conn->beginTransaction();
            $stmtCekNisn = $conn->prepare("SELECT nama_siswa FROM siswa WHERE nisn = ? AND tahun_pelajaran_id = ?");
            $stmtCekNama = $conn->prepare("SELECT id FROM siswa WHERE LOWER(TRIM(nama_siswa)) = LOWER(TRIM(?)) AND kelas_id = ? AND tahun_pelajaran_id = ?");
            $stmtInsert = $conn->prepare("INSERT INTO siswa (nama_siswa, nisn, jenis_kelamin, agama, nomor_absen, kelas_id, tahun_pelajaran_id, status_siswa) VALUES (?, ?, ?, ?, ?, ?, ?, 'Aktif')");

            // PROSES BARIS DEMI BARIS
            for ($baris_ke = 1; $baris_ke < count($rows); $baris_ke++) {
                $row = $rows[$baris_ke];

                // Tarik data menggunakan Index otomatis
                $nama       = $idx_nama >= 0 && isset($row[$idx_nama]) ? trim(preg_replace('/[\x00-\x1F\x7F]/', '', $row[$idx_nama])) : '';
                $nisn       = $idx_nisn >= 0 && isset($row[$idx_nisn]) && trim($row[$idx_nisn]) !== '' ? trim(preg_replace('/[\x00-\x1F\x7F]/', '', $row[$idx_nisn])) : null;
                $jk_raw     = $idx_jk >= 0 && isset($row[$idx_jk]) ? strtoupper(trim(preg_replace('/[\x00-\x1F\x7F]/', '', $row[$idx_jk]))) : '';
                $agama_raw  = $idx_agama >= 0 && isset($row[$idx_agama]) ? strtoupper(trim(preg_replace('/[\x00-\x1F\x7F]/', '', $row[$idx_agama]))) : '';
                $nama_kelas = $idx_kelas >= 0 && isset($row[$idx_kelas]) ? trim(preg_replace('/[\x00-\x1F\x7F]/', '', $row[$idx_kelas])) : '';
                $no_absen   = $idx_absen >= 0 && isset($row[$idx_absen]) ? (int)$row[$idx_absen] : null;

                // Proteksi super ketat: Abaikan baris kosong (jika nama kurang dari 2 huruf)
                if (strlen($nama) < 2 || strtolower($nama) == 'nama' || strtolower($nama) == 'nama lengkap') continue;

                $jk = ($jk_raw == 'P' || strpos($jk_raw, 'PEREMPUAN') !== false) ? 'P' : 'L';

                // Pemetaan Inisial Agama
                $agama_map = ['I' => 'Islam', 'H' => 'Hindu', 'KP' => 'Kristen Protestan', 'KK' => 'Katolik', 'B' => 'Buddha', 'K' => 'Konghucu'];
                $agama = $agama_map[$agama_raw] ?? null;
                if (!$agama && !empty($agama_raw)) { $agama = ucfirst(strtolower($agama_raw)); }

                // Cek Validitas Kelas
                $kelas_bersih = strtolower(str_replace(' ', '', $nama_kelas));
                $kelas_id = $map_kelas[$kelas_bersih] ?? null;

                if ($kelas_id) {
                    $is_duplicate = false;
                    $alasan_penolakan = "";

                    // 1. CEK DUPLIKASI NISN
                    if (!empty($nisn)) {
                        $stmtCekNisn->execute([$nisn, $tahun_pelajaran_id]);
                        $pemilik_nisn = $stmtCekNisn->fetchColumn();
                        if ($pemilik_nisn) {
                            $is_duplicate = true;
                            $alasan_penolakan = "NISN <b>$nisn</b> sudah dipakai oleh <b>$pemilik_nisn</b>.";
                        }
                    }

                    // 2. CEK DUPLIKASI NAMA
                    if (!$is_duplicate) {
                        $stmtCekNama->execute([$nama, $kelas_id, $tahun_pelajaran_id]);
                        if ($stmtCekNama->fetchColumn()) {
                            $is_duplicate = true;
                            $alasan_penolakan = "Nama <b>$nama</b> sudah ada di kelas ini.";
                        }
                    }

                    if (!$is_duplicate) {
                        try {
                            $stmtInsert->execute([$nama, $nisn, $jk, $agama, $no_absen, $kelas_id, $tahun_pelajaran_id]);
                            $berhasil++;
                        } catch (PDOException $e) {
                            $gagal++;
                            $rincian_error[] = "Baris " . ($baris_ke + 1) . " ($nama): Error Database.";
                        }
                    } else {
                        $gagal++; 
                        $rincian_error[] = "Baris " . ($baris_ke + 1) . " ($nama): $alasan_penolakan";
                    }
                } else {
                    $gagal++; 
                    $rincian_error[] = "Baris " . ($baris_ke + 1) . " ($nama): Kelas '<b>$nama_kelas</b>' tidak valid/salah ketik.";
                }
            }

            $conn->commit();
            
            // Format Laporan Visual
            $msg_gagal = "";
            if ($gagal > 0) {
                $list_error = "<ul class='mb-0 ps-3' style='font-size: 13.5px;'><li>" . implode("</li><li>", array_slice($rincian_error, 0, 15)) . "</li></ul>";
                $sisa = count($rincian_error) > 15 ? "<div class='mt-2 fw-bold small'>...dan " . (count($rincian_error) - 15) . " data ditolak lainnya.</div>" : "";
                $msg_gagal = "<div class='alert alert-danger p-3 mt-3 mb-0 text-start border-0 shadow-sm'>
                                <b class='text-danger'><i class='fas fa-exclamation-triangle me-1'></i> $gagal Data Ditolak:</b>
                                <hr class='my-2 border-danger opacity-25'>
                                $list_error $sisa
                              </div>";
            }
            
            if ($berhasil > 0) {
                $_SESSION['pesan'] = "<strong>Selesai!</strong> $berhasil siswa berhasil diimport. $msg_gagal";
            } else {
                $_SESSION['pesan_error'] = "<strong>Proses Dibatalkan!</strong> Tidak ada data baru yang masuk. $msg_gagal";
            }

        } catch (Exception $e) {
            if ($conn->inTransaction()) $conn->rollBack();
            $_SESSION['pesan_error'] = "Kesalahan Sistem: " . $e->getMessage();
        }
    } else {
        $_SESSION['pesan_error'] = "File gagal diunggah atau rusak.";
    }
    header("Location: ../admin/kelola_siswa.php"); exit;
} else {
    header("Location: ../admin/kelola_siswa.php"); exit;
}
?>