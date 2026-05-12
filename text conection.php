<?php
$conn = new mysqli("localhost", "root", "", "medical_db");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "Connection successful!";
$conn->close();
?>