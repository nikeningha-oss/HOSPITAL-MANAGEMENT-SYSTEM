<?php
session_start();
require 'db.php'; // Include database connection

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Hash the password for security
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Prepare an SQL statement to insert the new receptionist
    $stmt = $pdo->prepare("INSERT INTO receptionists (name, email, password) VALUES (:name, :email, :password)");

    // Execute the statement
    if ($stmt->execute(['name' => $name, 'email' => $email, 'password' => $hashed_password])) {
        // Assuming registration is successful, set the session variable
        $_SESSION['receptionist_id'] = $pdo->lastInsertId(); // Get the ID of the newly registered user

        // Redirect to the receptionist dashboard
        header("Location: receptionist_Dashboard.php");
        exit();
    } else {
        // Handle registration error (optional)
        header("Location: receptionist_register.php?error=Registration failed");
        exit();
    }
} else {
    // Redirect back to the registration form if accessed directly
    header("Location: receptionist_register.php");
    exit();
}
?>