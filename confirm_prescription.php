<?php
session_start();
require 'db.php'; // Include database connection

// Check if the pharmacist is logged in
if (!isset($_SESSION['pharmacist_id'])) {
    header('Location: pharmacist_login.php'); // Redirect to login if not logged in
    exit();
}

// Check if the prescription ID is set
if (isset($_POST['prescription_id'])) {
    $prescription_id = $_POST['prescription_id'];

    try {
        // Update the prescription status to 'Processed'
        $stmt = $pdo->prepare("UPDATE prescriptions SET status = 'Processed' WHERE id = :id");
        $stmt->bindParam(':id', $prescription_id);
        $stmt->execute();

        // Optionally, fetch prescription details for confirmation
        $stmt = $pdo->prepare("SELECT pa.name AS patient_name, d.name AS doctor_name, p.medication, p.dosage 
                                FROM prescriptions p
                                JOIN patients pa ON p.patient_id = pa.id
                                JOIN doctors d ON p.doctor_id = d.id
                                WHERE p.id = :id");
        $stmt->bindParam(':id', $prescription_id);
        $stmt->execute();
        $prescription = $stmt->fetch(PDO::FETCH_ASSOC);

        // Set a success message
        $message = "Prescription for " . htmlspecialchars($prescription['patient_name']) . " has been processed.";
    } catch (PDOException $e) {
        $message = "Error processing prescription: " . $e->getMessage();
    }
} else {
    $message = "No prescription ID provided.";
}

// Redirect back to process_prescription.php with a message
$_SESSION['flash_message'] = $message; // Store the message in session
header('Location: process_prescription.php');
exit();
?>