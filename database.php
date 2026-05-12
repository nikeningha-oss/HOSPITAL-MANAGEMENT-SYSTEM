<?php
$host = 'localhost'; // Database host
$username = 'root'; // Database username (default for XAMPP)
$password = ''; // Database password (default is empty for XAMPP)
$database = 'medical_db'; // Your database name

// Create a connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>