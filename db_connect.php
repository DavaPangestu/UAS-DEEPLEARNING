<?php
$host = "127.0.0.1"; // JANGAN PAKE localhost, PAKE ANGKA INI
$user = "root";
$pass = ""; 
$db   = "bintrax_db"; // Pastikan nama ini sudah lu buat di phpMyAdmin nanti

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi Gagal: " . $conn->connect_error);
}
?>