<?php
session_start();
include '../db_connect.php';

// Terima data JSON dari JavaScript
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Belum Login"]);
    exit();
}

$user_id = $_SESSION['user_id'];
$origin = $data['origin'];
$destination = $data['destination'];
$distance = $data['distance'];
$cost = $data['cost'];

// Simpan ke MySQL
$stmt = $conn->prepare("INSERT INTO trip_history (user_id, origin, destination, distance_km, total_cost) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("issdd", $user_id, $origin, $destination, $distance, $cost);

if ($stmt->execute()) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "message" => $conn->error]);
}

$stmt->close();
$conn->close();
?>