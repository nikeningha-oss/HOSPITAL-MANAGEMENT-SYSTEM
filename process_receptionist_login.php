<?php
session_start();
require 'db.php'; // Include database connection

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Prepare and execute the SQL query to find the user
    $stmt = $pdo->prepare("SELECT * FROM receptionists WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    // Check if user exists and verify the password
    if ($user && password_verify($password, $user['password'])) {
        // Set session variable to indicate the user is logged in
        $_SESSION['receptionist_id'] = $user['id']; // Use the actual user ID

        // Redirect to the doctor dashboard
        header("Location: receptionist_dashboard.php");
        exit();
    } else {
        // Redirect back to login page with an error message
        header("Location: receptionist_login.php?error=Invalid credentials");
        exit();
    }
} else {
    // Redirect back to the login form if accessed directly
    header("Location: receptionist_login.php");
    exit();
}
?>