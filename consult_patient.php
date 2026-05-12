<?php
session_start();

// Check if the doctor is logged in
if (!isset($_SESSION['doctor_id'])) {
    header("Location: login.php");
    exit();
}

$doctor_id = $_SESSION['doctor_id'];
$patient_data = [];
$doctors = [];
$alert = ['type' => '', 'message' => ''];

// Database connection - using your db.php which provides $pdo
require 'db.php';

// Fetch all doctors for the referral dropdown (excluding current doctor)
try {
    $stmt = $pdo->prepare("SELECT id, name, specialization FROM doctors WHERE id != ?");
    $stmt->execute([$doctor_id]);
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $alert = ['type' => 'error', 'message' => 'Error fetching doctors: ' . $e->getMessage()];
}

// Handle form submission for patient code
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_patient_code'])) {
    $patient_code = trim($_POST['patient_code']);

    if (empty($patient_code)) {
        $alert = ['type' => 'error', 'message' => 'Patient code is required'];
    } else {
        try {
            // Fetch patient details with additional medical information
            $stmt = $pdo->prepare("SELECT p.*, 
                                 DATE_FORMAT(p.dob, '%Y-%m-%d') as dob_formatted,
                                 pm.blood_group, pm.allergies, pm.medical_history
                                 FROM patients p
                                 LEFT JOIN patient_medical_info pm ON p.id = pm.patient_id
                                 WHERE p.patient_code = ?");
            $stmt->execute([$patient_code]);
            $patient_data = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$patient_data) {
                $alert = ['type' => 'error', 'message' => 'Patient not found'];
            } else {
                // Calculate age
                if (!empty($patient_data['dob_formatted'])) {
                    $dob = new DateTime($patient_data['dob_formatted']);
                    $today = new DateTime();
                    $patient_data['age'] = $today->diff($dob)->y;
                }
                
                // Fetch previous consultations
                $stmt = $pdo->prepare("SELECT pr.*, d.name as doctor_name 
                                     FROM patient_records pr
                                     JOIN doctors d ON pr.doctor_id = d.id
                                     WHERE pr.patient_code = ?
                                     ORDER BY pr.consultation_date DESC
                                     LIMIT 3");
                $stmt->execute([$patient_code]);
                $patient_data['previous_consultations'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $alert = ['type' => 'success', 'message' => 'Patient record retrieved successfully'];
            }
        } catch (PDOException $e) {
            $alert = ['type' => 'error', 'message' => 'Database error: ' . $e->getMessage()];
        }
    }
}

// Handle form submission for consultation data
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_consultation'])) {
    $patient_code = trim($_POST['patient_code']);
    $vital_signs = json_encode([
        'temperature' => $_POST['temperature'] ?? null,
        'blood_pressure' => $_POST['blood_pressure'] ?? null,
        'pulse_rate' => $_POST['pulse_rate'] ?? null,
        'respiratory_rate' => $_POST['respiratory_rate'] ?? null,
        'oxygen_saturation' => $_POST['oxygen_saturation'] ?? null,
        'height' => $_POST['height'] ?? null,
        'weight' => $_POST['weight'] ?? null,
        'bmi' => $_POST['bmi'] ?? null
    ]);
    
    $symptoms = $_POST['symptoms'];
    $diagnosis = $_POST['diagnosis'];
    $treatment_plan = $_POST['treatment_plan'];
    $prescription = $_POST['prescription'];
    $referral_id = $_POST['referral'] == 'none' ? null : $_POST['referral'];
    $follow_up_date = !empty($_POST['follow_up_date']) ? $_POST['follow_up_date'] : null;
    $additional_notes = $_POST['additional_notes'];
    
    // Validate required fields
    if (empty($patient_code)) {
        $alert = ['type' => 'error', 'message' => 'Patient code is required'];
    } else {
        try {
            $pdo->beginTransaction();
            
            // Insert consultation record
            $stmt = $pdo->prepare("INSERT INTO consultations 
                                 (doctor_id, patient_code, vital_signs, symptoms, diagnosis, 
                                 treatment_plan, prescription, referral_id, follow_up_date, notes)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $doctor_id, $patient_code, $vital_signs, $symptoms, $diagnosis,
                $treatment_plan, $prescription, $referral_id, $follow_up_date, $additional_notes
            ]);
            $consultation_id = $pdo->lastInsertId();
            
            // If prescription exists, add to prescriptions table
            if (!empty($prescription)) {
                $stmt = $pdo->prepare("INSERT INTO prescriptions 
                                     (consultation_id, doctor_id, patient_code, prescription_text, status)
                                     VALUES (?, ?, ?, ?, 'pending')");
                $stmt->execute([$consultation_id, $doctor_id, $patient_code, $prescription]);
            }
            
            $pdo->commit();
            
            $alert = [
                'type' => 'success', 
                'message' => 'Consultation recorded successfully! ' . 
                            ($referral_id ? 'Patient referred to specialist.' : '')
            ];
            
            // Clear patient data after successful submission
            $patient_data = [];
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $alert = ['type' => 'error', 'message' => 'Error saving consultation: ' . $e->getMessage()];
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Consultation | MediCare</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --light-bg: #f8f9fa;
            --dark-text: #2c3e50;
            --light-text: #7f8c8d;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
            color: var(--dark-text);
        }
        
        .navbar-brand {
            font-weight: 700;
            color: var(--primary-color) !important;
        }
        
        .sidebar {
            background-color: var(--primary-color);
            color: white;
            height: 100vh;
            position: fixed;
            padding-top: 20px;
        }
        
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            border-radius: 5px;
            margin: 5px 10px;
            padding: 10px 15px;
            transition: all 0.3s;
        }
        
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .card-header {
            background-color: white;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            font-weight: 600;
        }
        
        .patient-profile {
            display: flex;
            align-items: center;
            padding: 15px;
            background-color: white;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }
        
        .patient-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 20px;
            border: 3px solid var(--secondary-color);
        }
        
        .patient-info h4 {
            margin-bottom: 5px;
            color: var(--primary-color);
        }
        
        .patient-meta {
            color: var(--light-text);
            font-size: 0.9rem;
        }
        
        .badge-medical {
            background-color: #e3f2fd;
            color: #1976d2;
        }
        
        .vital-signs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .vital-card {
            background-color: white;
            border-radius: 8px;
            padding: 15px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            text-align: center;
        }
        
        .vital-card .value {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--secondary-color);
        }
        
        .vital-card .label {
            font-size: 0.8rem;
            color: var(--light-text);
            margin-top: 5px;
        }
        
        .form-section {
            margin-bottom: 30px;
        }
        
        .section-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid var(--secondary-color);
        }
        
        .consultation-history {
            max-height: 300px;
            overflow-y: auto;
        }
        
        .history-item {
            border-left: 3px solid var(--secondary-color);
            padding: 10px 15px;
            margin-bottom: 10px;
            background-color: white;
            border-radius: 0 5px 5px 0;
        }
        
        .history-date {
            font-size: 0.8rem;
            color: var(--light-text);
        }
        
        .btn-primary {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .btn-outline-primary {
            color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .btn-outline-primary:hover {
            background-color: var(--secondary-color);
        }
        
        .required-field::after {
            content: " *";
            color: var(--accent-color);
        }
        
        @media (max-width: 992px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <i class="fas fa-hospital me-2"></i>MediCare
            </a>
            <div class="d-flex align-items-center">
                <span class="me-3 d-none d-md-block">Dr. <?= $_SESSION['doctor_name'] ?? 'Doctor' ?></span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>
    </nav>

    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-md-block">
        <div class="position-sticky pt-3">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link" href="doctor_dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="consult_patient.php">
                        <i class="fas fa-user-md"></i> Consult Patient
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="manage_appointment.php">
                        <i class="fas fa-calendar-check"></i> Appointments
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="prescription.php">
                        <i class="fas fa-prescription-bottle-alt"></i> Prescriptions
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="manage_patient_record.php">
                        <i class="fas fa-notes-medical"></i> Patient Records
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="doctor_profile.php">
                        <i class="fas fa-user-cog"></i> Profile Settings
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <h2 class="mb-4"><i class="fas fa-user-md me-2"></i>Patient Consultation</h2>
            
            <!-- Alert Messages -->
            <?php if ($alert['message']): ?>
                <div class="alert alert-<?= $alert['type'] == 'error' ? 'danger' : 'success' ?> alert-dismissible fade show" role="alert">
                    <?= $alert['message'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <!-- Patient Search Form -->
            <div class="card mb-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="fas fa-search me-2"></i>Find Patient</h5>
                </div>
                <div class="card-body">
                    <form method="POST" id="patientSearchForm">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label for="patient_code" class="form-label required-field">Patient Code/ID</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="patient_code" name="patient_code" 
                                           placeholder="Enter patient code or ID" required
                                           value="<?= $patient_data['patient_code'] ?? '' ?>">
                                    <button class="btn btn-primary" type="submit" name="submit_patient_code">
                                        <i class="fas fa-search me-1"></i> Search
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Quick Actions</label>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#scanQRModal">
                                        <i class="fas fa-qrcode"></i> Scan QR
                                    </button>
                                    <a href="patient_registration.php" class="btn btn-outline-secondary">
                                        <i class="fas fa-user-plus"></i> New Patient
                                    </a>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <?php if (!empty($patient_data)): ?>
                <!-- Patient Information Section -->
                <div class="patient-profile">
                    <img src="<?= !empty($patient_data['photo']) ? 'uploads/patients/'.$patient_data['photo'] : 'assets/default-patient.png' ?>" 
                         class="patient-avatar" alt="Patient Photo">
                    <div class="patient-info flex-grow-1">
                        <h4><?= htmlspecialchars($patient_data['full_name']) ?></h4>
                        <div class="patient-meta">
                            <span class="me-3"><i class="fas fa-id-card me-1"></i> <?= htmlspecialchars($patient_data['patient_code']) ?></span>
                            <?php if (!empty($patient_data['age'])): ?>
                                <span class="me-3"><i class="fas fa-birthday-cake me-1"></i> <?= $patient_data['age'] ?> years</span>
                            <?php endif; ?>
                            <span class="me-3"><i class="fas fa-venus-mars me-1"></i> <?= htmlspecialchars($patient_data['gender']) ?></span>
                            <?php if (!empty($patient_data['blood_group'])): ?>
                                <span class="badge badge-medical me-2">
                                    <i class="fas fa-tint me-1"></i> <?= htmlspecialchars($patient_data['blood_group']) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($patient_data['allergies'])): ?>
                            <div class="mt-2">
                                <span class="badge bg-warning text-dark">
                                    <i class="fas fa-allergies me-1"></i> Allergies: <?= htmlspecialchars($patient_data['allergies']) ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#patientDetailsModal">
                            <i class="fas fa-info-circle me-1"></i> Full Profile
                        </button>
                    </div>
                </div>
                
                <div class="row">
                    <!-- Previous Consultations -->
                    <div class="col-md-4">
                        <div class="card h-100">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="fas fa-history me-2"></i>Medical History</h5>
                            </div>
                            <div class="card-body consultation-history">
                                <?php if (!empty($patient_data['previous_consultations'])): ?>
                                    <?php foreach ($patient_data['previous_consultations'] as $consultation): ?>
                                        <div class="history-item">
                                            <div class="history-date">
                                                <i class="far fa-calendar me-1"></i> 
                                                <?= date('M d, Y', strtotime($consultation['consultation_date'])) ?>
                                                <span class="float-end">Dr. <?= htmlspecialchars($consultation['doctor_name']) ?></span>
                                            </div>
                                            <div class="mt-2">
                                                <strong>Diagnosis:</strong> 
                                                <span class="text-truncate d-inline-block" style="max-width: 100%;">
                                                    <?= htmlspecialchars($consultation['diagnosis']) ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center py-3 text-muted">
                                        <i class="fas fa-info-circle fa-2x mb-2"></i>
                                        <p>No previous consultations found</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Consultation Form -->
                    <div class="col-md-8">
                        <form method="POST" id="consultationForm">
                            <input type="hidden" name="patient_code" value="<?= htmlspecialchars($patient_data['patient_code']) ?>">
                            
                            <!-- Vital Signs Section -->
                            <div class="card mb-4">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0"><i class="fas fa-heartbeat me-2"></i>Vital Signs</h5>
                                </div>
                                <div class="card-body">
                                    <div class="vital-signs-grid">
                                        <div class="vital-card">
                                            <div class="value">
                                                <input type="number" class="form-control text-center" name="temperature" 
                                                       placeholder="--" step="0.1" min="30" max="45">
                                            </div>
                                            <div class="label">Temperature (°C)</div>
                                        </div>
                                        <div class="vital-card">
                                            <div class="value">
                                                <input type="text" class="form-control text-center" name="blood_pressure" 
                                                       placeholder="--/--">
                                            </div>
                                            <div class="label">Blood Pressure</div>
                                        </div>
                                        <div class="vital-card">
                                            <div class="value">
                                                <input type="number" class="form-control text-center" name="pulse_rate" 
                                                       placeholder="--" min="30" max="200">
                                            </div>
                                            <div class="label">Pulse Rate (bpm)</div>
                                        </div>
                                        <div class="vital-card">
                                            <div class="value">
                                                <input type="number" class="form-control text-center" name="respiratory_rate" 
                                                       placeholder="--" min="10" max="60">
                                            </div>
                                            <div class="label">Respiratory Rate</div>
                                        </div>
                                        <div class="vital-card">
                                            <div class="value">
                                                <input type="number" class="form-control text-center" name="oxygen_saturation" 
                                                       placeholder="--" min="70" max="100">
                                            </div>
                                            <div class="label">SpO<sub>2</sub> (%)</div>
                                        </div>
                                        <div class="vital-card">
                                            <div class="value">
                                                <input type="number" class="form-control text-center" name="height" 
                                                       placeholder="--" step="0.1" min="30" max="250">
                                            </div>
                                            <div class="label">Height (cm)</div>
                                        </div>
                                        <div class="vital-card">
                                            <div class="value">
                                                <input type="number" class="form-control text-center" name="weight" 
                                                       placeholder="--" step="0.1" min="1" max="300">
                                            </div>
                                            <div class="label">Weight (kg)</div>
                                        </div>
                                        <div class="vital-card">
                                            <div class="value">
                                                <input type="number" class="form-control text-center" name="bmi" 
                                                       placeholder="--" step="0.1" min="10" max="60" readonly>
                                            </div>
                                            <div class="label">BMI</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Symptoms and Diagnosis Section -->
                            <div class="card mb-4">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0"><i class="fas fa-notes-medical me-2"></i>Clinical Notes</h5>
                                </div>
                                <div class="card-body">
                                    <div class="form-section">
                                        <label for="symptoms" class="form-label required-field">Symptoms</label>
                                        <textarea class="form-control" id="symptoms" name="symptoms" rows="3" 
                                                  placeholder="Enter patient symptoms and complaints" required></textarea>
                                    </div>
                                    
                                    <div class="form-section">
                                        <label for="diagnosis" class="form-label required-field">Diagnosis</label>
                                        <textarea class="form-control" id="diagnosis" name="diagnosis" rows="3" 
                                                  placeholder="Enter your diagnosis" required></textarea>
                                    </div>
                                    
                                    <div class="form-section">
                                        <label for="treatment_plan" class="form-label">Treatment Plan</label>
                                        <textarea class="form-control" id="treatment_plan" name="treatment_plan" rows="3" 
                                                  placeholder="Describe the treatment plan"></textarea>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Prescription and Referral Section -->
                            <div class="card mb-4">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0"><i class="fas fa-prescription-bottle-alt me-2"></i>Prescription & Referral</h5>
                                </div>
                                <div class="card-body">
                                    <div class="form-section">
                                        <label for="prescription" class="form-label">Prescription</label>
                                        <textarea class="form-control" id="prescription" name="prescription" rows="3" 
                                                  placeholder="Enter prescribed medications"></textarea>
                                    </div>
                                    
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="referral" class="form-label">Referral to Specialist</label>
                                            <select class="form-select" id="referral" name="referral">
                                                <option value="none">No referral needed</option>
                                                <?php foreach ($doctors as $doctor): ?>
                                                    <option value="<?= $doctor['id'] ?>">
                                                        Dr. <?= htmlspecialchars($doctor['name']) ?> (<?= htmlspecialchars($doctor['specialization']) ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="follow_up_date" class="form-label">Follow-up Date</label>
                                            <input type="date" class="form-control" id="follow_up_date" name="follow_up_date"
                                                   min="<?= date('Y-m-d') ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="form-section mt-3">
                                        <label for="additional_notes" class="form-label">Additional Notes</label>
                                        <textarea class="form-control" id="additional_notes" name="additional_notes" rows="2" 
                                                  placeholder="Any additional notes or instructions"></textarea>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-end gap-3">
                                <button type="reset" class="btn btn-outline-secondary">
                                    <i class="fas fa-undo me-1"></i> Reset Form
                                </button>
                                <button type="submit" name="submit_consultation" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Save Consultation
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Patient Details Modal -->
    <div class="modal fade" id="patientDetailsModal" tabindex="-1" aria-labelledby="patientDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="patientDetailsModalLabel">Patient Full Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if (!empty($patient_data)): ?>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="text-center mb-4">
                                    <img src="<?= !empty($patient_data['photo']) ? 'uploads/patients/'.$patient_data['photo'] : 'assets/default-patient.png' ?>" 
                                         class="img-thumbnail" alt="Patient Photo" style="max-width: 200px;">
                                </div>
                                <div class="mb-3">
                                    <h5 class="mb-1"><?= htmlspecialchars($patient_data['full_name']) ?></h5>
                                    <p class="text-muted mb-1"><?= htmlspecialchars($patient_data['patient_code']) ?></p>
                                    <p class="text-muted">
                                        <i class="fas fa-venus-mars me-1"></i> <?= htmlspecialchars($patient_data['gender']) ?>
                                        <?php if (!empty($patient_data['age'])): ?>
                                            | <i class="fas fa-birthday-cake me-1"></i> <?= $patient_data['age'] ?> years
                                        <?php endif; ?>
                                    </p>
                                </div>
                                
                                <div class="card mb-3">
                                    <div class="card-header bg-white">
                                        <h6 class="mb-0"><i class="fas fa-info-circle me-1"></i> Basic Info</h6>
                                    </div>
                                    <div class="card-body">
                                        <p><strong>Phone:</strong> <?= htmlspecialchars($patient_data['phone'] ?? 'Not provided') ?></p>
                                        <p><strong>Email:</strong> <?= htmlspecialchars($patient_data['email'] ?? 'Not provided') ?></p>
                                        <p><strong>Address:</strong> <?= htmlspecialchars($patient_data['address'] ?? 'Not provided') ?></p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-8">
                                <div class="card mb-3">
                                    <div class="card-header bg-white">
                                        <h6 class="mb-0"><i class="fas fa-heartbeat me-1"></i> Medical Information</h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p><strong>Blood Group:</strong> 
                                                    <?= !empty($patient_data['blood_group']) ? htmlspecialchars($patient_data['blood_group']) : 'Not recorded' ?>
                                                </p>
                                                <p><strong>Allergies:</strong> 
                                                    <?= !empty($patient_data['allergies']) ? htmlspecialchars($patient_data['allergies']) : 'None recorded' ?>
                                                </p>
                                            </div>
                                            <div class="col-md-6">
                                                <p><strong>Chronic Conditions:</strong> 
                                                    <?= !empty($patient_data['medical_history']) ? htmlspecialchars($patient_data['medical_history']) : 'None recorded' ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="card">
                                    <div class="card-header bg-white">
                                        <h6 class="mb-0"><i class="fas fa-history me-1"></i> Recent Consultations</h6>
                                    </div>
                                    <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                                        <?php if (!empty($patient_data['previous_consultations'])): ?>
                                            <?php foreach ($patient_data['previous_consultations'] as $consultation): ?>
                                                <div class="mb-3 pb-2 border-bottom">
                                                    <div class="d-flex justify-content-between">
                                                        <strong><?= date('M d, Y', strtotime($consultation['consultation_date'])) ?></strong>
                                                        <span class="text-muted">Dr. <?= htmlspecialchars($consultation['doctor_name']) ?></span>
                                                    </div>
                                                    <div class="mt-1">
                                                        <strong>Diagnosis:</strong> <?= htmlspecialchars($consultation['diagnosis']) ?>
                                                    </div>
                                                    <?php if (!empty($consultation['prescription'])): ?>
                                                        <div class="mt-1">
                                                            <strong>Prescription:</strong> <?= htmlspecialchars($consultation['prescription']) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <div class="text-center py-3 text-muted">
                                                <i class="fas fa-info-circle fa-2x mb-2"></i>
                                                <p>No previous consultations found</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary">
                        <i class="fas fa-print me-1"></i> Print Profile
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- QR Scan Modal -->
    <div class="modal fade" id="scanQRModal" tabindex="-1" aria-labelledby="scanQRModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="scanQRModalLabel">Scan Patient QR Code</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center">
                    <div id="qr-scanner" style="width: 100%; height: 300px; background: #eee; margin-bottom: 15px;">
                        <p class="py-5">QR Scanner would appear here in a live implementation</p>
                    </div>
                    <p class="text-muted">Or enter QR code manually:</p>
                    <input type="text" class="form-control text-center" placeholder="Enter QR code content">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary">Submit</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Custom Script -->
    <script>
        // Calculate BMI when height or weight changes
        document.querySelectorAll('input[name="height"], input[name="weight"]').forEach(input => {
            input.addEventListener('change', calculateBMI);
        });
        
        function calculateBMI() {
            const height = parseFloat(document.querySelector('input[name="height"]').value) / 100; // convert to meters
            const weight = parseFloat(document.querySelector('input[name="weight"]').value);
            
            if (height && weight) {
                const bmi = (weight / (height * height)).toFixed(1);
                document.querySelector('input[name="bmi"]').value = bmi;
            }
        }
        
        // Form submission handling
        document.getElementById('consultationForm').addEventListener('submit', function(e) {
            // You can add additional validation here if needed
            const symptoms = document.getElementById('symptoms').value.trim();
            const diagnosis = document.getElementById('diagnosis').value.trim();
            
            if (!symptoms || !diagnosis) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Required Fields Missing',
                    text: 'Please fill in all required fields (Symptoms and Diagnosis)',
                    confirmButtonColor: '#3085d6',
                });
            } else {
                // Show loading indicator
                Swal.fire({
                    title: 'Saving Consultation',
                    html: 'Please wait while we save the consultation details...',
                    allowOutsideClick: false,
                    didOpen: () => {