<?php
session_start();
if (!isset($_SESSION['doctor_id'])) {
    header("Location: login.php");
    exit();
}

$doctor_id = $_SESSION['doctor_id'];
$appointment_id = $_GET['id'];

// Database connection
$servername = "localhost";
$username = "your_username";  // Replace with your database username
$password = "your_password";  // Replace with your database password
$dbname = "medical_db";  // Replace with your database name

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Delete the appointment
$stmt = $conn->prepare("DELETE FROM appointments WHERE id = ? AND doctor_id = ?");
$stmt->bind_param("ii", $appointment_id, $doctor_id);
$stmt->execute();

$stmt->close();
$conn->close();

header("Location: manage_appointments.php"); // Redirect to manage appointments page
exit();
?>