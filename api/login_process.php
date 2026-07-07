<?php
session_start();
include '../db_connect.php';

$username = $_POST['username'];
$password = $_POST['password'];

// MENGGUNAKAN PREPARED STATEMENT (LEBIH AMAN DARI HACKER)
$stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
$stmt->bind_param("s", $username); // "s" artinya string
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    
    // Verifikasi Password
    if (password_verify($password, $row['password'])) {
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['username'] = $row['username'];
        
        header("Location: ../dashboard.php");
        exit(); // Penting: hentikan script setelah header redirect
    } else {
        echo "<script>alert('Password Salah!'); window.location.href='../login.php';</script>";
    }
} else {
    echo "<script>alert('Username tidak ditemukan!'); window.location.href='../login.php';</script>";
}

$stmt->close();
$conn->close();
?>