<?php
session_start();

if (!isset($_SESSION['doctor_id'])) {
    header("Location: doctor_login.php");
    exit();
}

require 'db.php'; // Include your database connection

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $patient_name = $_POST['patient_name'];
    $pharmacist_id = $_POST['pharmacist_id'];
    $medication = $_POST['medication'];
    $dosage = $_POST['dosage'];
    $instructions = $_POST['instructions'];
    $doctor_id = $_SESSION['doctor_id'];

    // Insert prescription into the database
    $stmt = $pdo->prepare("INSERT INTO prescriptions (patient_name, pharmacist_id, medication, dosage, instructions, doctor_id) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$patient_name, $pharmacist_id, $medication, $dosage, $instructions, $doctor_id]);

    header("Location: doctor_dashboard.php?success=Prescription submitted successfully.");
    exit();
}