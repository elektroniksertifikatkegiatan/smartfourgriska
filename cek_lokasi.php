<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cek Koordinat Saya</title>
</head>
<body style="font-family: Arial; padding: 20px; text-align: center;">
    <h2>Koordinat Anda Saat Ini</h2>
    <div id="hasil" style="font-size: 20px; margin-top: 20px; color: blue;">Mencari lokasi (pastikan GPS nyala dan izinkan akses lokasi)...</div>

    <script>
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(position) {
                var lat = position.coords.latitude;
                var lng = position.coords.longitude;
                document.getElementById('hasil').innerHTML = 
                    "<b>Latitude (Garis Lintang):</b> " + lat + "<br><br>" +
                    "<b>Longitude (Garis Bujur):</b> " + lng + "<br><br>" +
                    "<small><i>Silakan copy angka di atas dan paste ke halaman Pengaturan Admin.</i></small>";
            }, function(error) {
                document.getElementById('hasil').innerHTML = "Gagal mendeteksi lokasi. Pastikan izin lokasi (GPS) di browser diaktifkan.";
            });
        } else {
            document.getElementById('hasil').innerHTML = "Browser Anda tidak mendukung deteksi lokasi.";
        }
    </script>
</body>
</html>