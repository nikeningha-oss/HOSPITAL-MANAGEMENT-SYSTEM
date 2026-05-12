<?php
session_start(); // Start the session

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $patient_code = $_POST['patient_code'];
    $full_name = $_POST['full_name'];
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];
    $address = $_POST['address'];
    $username = $_POST['username'];
    $password = $_POST['password']; // Auto-generated password
    $email = $_POST['email'];
    $telephone = $_POST['telephone'];
    $emergency_contact_name = $_POST['emergency_contact_name'];
    $emergency_contact_number = $_POST['emergency_contact_number'];

    // Database connection
    $conn = new mysqli("localhost", "username", "password", "hospital_db");

    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Insert patient details into the database
    $stmt = $conn->prepare("INSERT INTO patients (patient_code, full_name, dob, gender, address, username, password, email, telephone, emergency_contact_name, emergency_contact_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssssss", $patient_code, $full_name, $dob, $gender, $address, $username, password_hash($password, PASSWORD_DEFAULT), $email, $telephone, $emergency_contact_name, $emergency_contact_number);

    if ($stmt->execute()) {
        // Set success message in session
        $_SESSION['success_message'] = "Patient registered successfully!";
        
        // Redirect to receptionist dashboard after a short delay
        header("Location: receptionist_dashboard.php");
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();
}
?>