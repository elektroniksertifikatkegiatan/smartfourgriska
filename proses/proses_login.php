<?php
session_start();
require_once '../config/koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = trim($_POST['username']);
    $pass = trim($_POST['password']);

    // Prepared statement untuk mencari user
    $sql = "SELECT id, username, password, role FROM users WHERE username = :username LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':username', $user);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        $row = $stmt->fetch();
        
        // Verifikasi hash password
        if (password_verify($pass, $row['password'])) {
            // Set Session
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['role'] = $row['role'];

            // Cek role dan redirect
            if ($row['role'] == 'admin') {
                header("Location: ../admin/dashboard.php");
            } else if ($row['role'] == 'guru') {
                header("Location: ../guru/dashboard.php");
            }
            exit;
        } else {
            echo "<script>alert('Password salah!'); window.location='../login.php';</script>";
        }
    } else {
        echo "<script>alert('Username tidak ditemukan!'); window.location='../login.php';</script>";
    }
}
?>