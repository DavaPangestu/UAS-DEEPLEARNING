<?php
// Panggil koneksi database
include '../db_connect.php';

// Ambil data dari form
$username = $_POST['username'];
$email    = $_POST['email'];
$password = $_POST['password'];

// Hash Password biar aman (Sesuai standar keamanan modern)
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Cek apakah username sudah ada?
$check = $conn->query("SELECT id FROM users WHERE username = '$username'");
if ($check->num_rows > 0) {
    echo "<script>alert('Username sudah dipakai! Ganti yang lain.'); window.location.href='../register.php';</script>";
    exit();
}

// Simpan ke Database
$sql = "INSERT INTO users (username, email, password) VALUES ('$username', '$email', '$hashed_password')";

if ($conn->query($sql) === TRUE) {
    // Kalau sukses, langsung arahkan ke halaman Login
    echo "<script>alert('Pendaftaran Berhasil! Silakan Login.'); window.location.href='../login.php';</script>";
} else {
    echo "Error: " . $sql . "<br>" . $conn->error;
}

$conn->close();
?>