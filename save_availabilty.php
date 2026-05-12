<?php
session_start();
require 'db_connection.php'; // Your database connection file

if (!isset($_SESSION['doctor_id'])) {
    die("Unauthorized.");
}

$data = json_decode(file_get_contents('php://input'), true);

$stmt = $conn->prepare("
    INSERT INTO doctor_availability (doctor_id, day, start_time, end_time, is_available) 
    VALUES (?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE start_time = VALUES(start_time), end_time = VALUES(end_time), is_available = VALUES(is_available)
");
$stmt->bind_param("isssi", 
    $_SESSION['doctor_id'],
    $data['day'],
    $data['start_time'],
    $data['end_time'],
    $data['is_available']
);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}