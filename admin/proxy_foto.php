<?php
// proxy_foto.php - Jembatan untuk menampilkan foto dari Google Drive dengan aman

// 1. Ambil File ID dari URL
$file_id = isset($_GET['id']) ? $_GET['id'] : '';

if (empty($file_id)) {
    die("Error: No File ID provided.");
}

// 2. Buat URL Direct Download asli dari Google Drive
$google_drive_url = "https://drive.google.com/uc?export=download&id=" . $file_id;

// 3. Set Zona Waktu dan Metadata Gambar yang akan dikirim kembali
header("Content-Type: image/jpeg"); // Beritahu browser bahwa ini adalah gambar JPEG
header("Cache-Control: public, max-age=86400"); // Cache gambar selama 24 jam agar tidak bolak-balik ambil

// 4. Ambil data mentah dari Google Drive
// Kita gunakan stream_context_create untuk mensimulasikan browser agar tidak diblokir Google
$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36'
        ]
    ]
]);

// 5. Baca data dan tampilkan langsung ke layar
// Metode ini jauh lebih ringan dari cURL untuk sekadar 'menyalurkan' data
$data = @file_get_contents($google_drive_url, false, $context);

if ($data === false) {
    // Jika gagal mengambil, kirimkan gambar kosong atau placeholder
    // header("Content-Type: image/png");
    // readfile("path/to/placeholder.png");
    echo "Error: Could not fetch image from Drive.";
} else {
    echo $data;
}

exit;
?>