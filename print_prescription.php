<?php
session_start();
require 'db.php';

if (!isset($_SESSION['doctor_id']) {
    header("Location: login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: prescriptions.php");
    exit();
}

$prescription_id = $_GET['id'];
$doctor_id = $_SESSION['doctor_id'];

// Fetch prescription data
$stmt = $pdo->prepare("SELECT p.*, doc.name as doctor_name, doc.license_number, 
                       pt.name as patient_name, pt.dob, pt.gender
                       FROM prescriptions p
                       JOIN doctors doc ON p.doctor_id = doc.id
                       JOIN patients pt ON p.patient_id = pt.id
                       WHERE p.id = ? AND p.doctor_id = ?");
$stmt->execute([$prescription_id, $doctor_id]);
$prescription = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$prescription) {
    die("Prescription not found or access denied");
}

// Fetch prescribed medicines
$stmt = $pdo->prepare("SELECT m.name, pm.dosage, pm.frequency, pm.duration
                      FROM prescription_medicines pm
                      JOIN medicines m ON pm.medicine_id = m.id
                      WHERE pm.prescription_id = ?");
$stmt->execute([$prescription_id]);
$medicines = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Prescription #<?= $prescription_id ?></title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; }
        .header { text-align: center; margin-bottom: 20px; }
        .clinic-name { font-size: 24px; font-weight: bold; }
        .prescription-title { font-size: 18px; margin: 10px 0; }
        .patient-info, .doctor-info { margin-bottom: 15px; }
        .medicine-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .medicine-table th, .medicine-table td { border: 1px solid #ddd; padding: 8px; }
        .medicine-table th { background-color: #f2f2f2; }
        .signature { margin-top: 50px; text-align: right; }
        .footer { margin-top: 30px; font-size: 12px; text-align: center; }
        @media print {
            .no-print { display: none; }
            body { padding: 20px; }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="clinic-name">MediCare Clinic</div>
        <div>123 Health Street, Medical City</div>
        <div>Phone: (123) 456-7890</div>
        <div class="prescription-title">PRESCRIPTION</div>
    </div>
    
    <div class="patient-info">
        <strong>Patient:</strong> <?= htmlspecialchars($prescription['patient_name']) ?><br>
        <strong>DOB:</strong> <?= date('m/d/Y', strtotime($prescription['dob'])) ?> | 
        <strong>Gender:</strong> <?= htmlspecialchars($prescription['gender']) ?><br>
        <strong>Date:</strong> <?= date('m/d/Y', strtotime($prescription['prescription_date'])) ?>
    </div>
    
    <div class="diagnosis">
        <strong>Diagnosis:</strong> <?= htmlspecialchars($prescription['diagnosis']) ?>
    </div>
    
    <table class="medicine-table">
        <thead>
            <tr>
                <th>Medicine</th>
                <th>Dosage</th>
                <th>Frequency</th>
                <th>Duration</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($medicines as $med): ?>
                <tr>
                    <td><?= htmlspecialchars($med['name']) ?></td>
                    <td><?= htmlspecialchars($med['dosage']) ?></td>
                    <td><?= htmlspecialchars($med['frequency']) ?></td>
                    <td><?= htmlspecialchars($med['duration']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <?php if (!empty($prescription['instructions'])): ?>
        <div class="instructions">
            <strong>Instructions:</strong> <?= htmlspecialchars($prescription['instructions']) ?>
        </div>
    <?php endif; ?>
    
    <div class="signature">
        <div style="margin-bottom: 40px;">_________________________</div>
        <div><strong>Dr. <?= htmlspecialchars($prescription['doctor_name']) ?></strong></div>
        <div>License #: <?= htmlspecialchars($prescription['license_number']) ?></div>
    </div>
    
    <div class="footer no-print">
        <button onclick="window.print()" class="no-print">Print Prescription</button>
        <button onclick="window.close()" class="no-print">Close</button>
    </div>
    
    <script>
        window.onload = function() {
            window.print();
        };
    </script>
</body>
</html>