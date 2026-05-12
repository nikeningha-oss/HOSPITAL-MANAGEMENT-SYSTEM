<?php
session_start();

// Redirect if not logged in as doctor
if (!isset($_SESSION['doctor_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'db_connection.php'; // Use a centralized database connection file

// Validate and sanitize appointment ID
$appointment_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$appointment_id) {
    $_SESSION['error_message'] = "Invalid appointment ID";
    header("Location: doctor_dashboard.php");
    exit();
}

try {
    // Fetch patient details with appointment information
    $stmt = $conn->prepare("
        SELECT 
            p.id as patient_id,
            p.name, 
            p.email, 
            p.phone, 
            p.date_of_birth,
            p.gender,
            p.blood_type,
            p.medical_history,
            p.allergies,
            a.appointment_date,
            a.reason,
            a.status
        FROM patients p 
        JOIN appointments a ON p.id = a.patient_id 
        WHERE a.id = ? AND a.doctor_id = ?
    ");
    $stmt->bind_param("ii", $appointment_id, $_SESSION['doctor_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $patient = $result->fetch_assoc();

    if (!$patient) {
        $_SESSION['error_message'] = "Patient record not found or you don't have permission to view it";
        header("Location: doctor_dashboard.php");
        exit();
    }

    // Calculate patient age
    $dob = new DateTime($patient['date_of_birth']);
    $now = new DateTime();
    $age = $now->diff($dob)->y;

} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error_message'] = "An error occurred while fetching patient data";
    header("Location: doctor_dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Details | MediCare</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2980b9;
            --accent-color: #e74c3c;
            --light-bg: #f8f9fa;
            --dark-bg: #343a40;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
        }
        
        .patient-card {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-top: 30px;
        }
        
        .patient-header {
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 15px;
            margin-bottom: 25px;
        }
        
        .patient-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-color);
            margin-bottom: 15px;
        }
        
        .detail-group {
            margin-bottom: 20px;
        }
        
        .detail-label {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .detail-value {
            padding: 8px;
            background-color: var(--light-bg);
            border-radius: 5px;
        }
        
        .medical-history {
            white-space: pre-wrap;
            background-color: var(--light-bg);
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid var(--accent-color);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-outline-primary:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        @media (max-width: 768px) {
            .patient-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="doctor_dashboard.php">
                <i class="fas fa-hospital me-2"></i>MediCare
            </a>
            <div class="d-flex">
                <a href="doctor_dashboard.php" class="btn btn-outline-light me-2">
                    <i class="fas fa-arrow-left me-1"></i> Back
                </a>
                <a href="logout.php" class="btn btn-outline-light">
                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <!-- Patient Summary Card -->
        <div class="patient-card">
            <div class="patient-header text-center">
                <div class="d-flex justify-content-center">
                    <img src="patient_photos/<?php echo $patient['patient_id']; ?>.jpg" 
                         onerror="this.src='default_patient.jpg'" 
                         class="patient-photo" 
                         alt="Patient Photo">
                </div>
                <h2><?php echo htmlspecialchars($patient['name']); ?></h2>
                <div class="text-muted">
                    Patient ID: <?php echo htmlspecialchars($patient['patient_id']); ?>
                </div>
            </div>
            
            <div class="row">
                <!-- Personal Information -->
                <div class="col-md-6">
                    <div class="detail-group">
                        <h4 class="detail-label"><i class="fas fa-user me-2"></i>Personal Information</h4>
                        <div class="row">
                            <div class="col-6">
                                <div class="detail-label">Age</div>
                                <div class="detail-value"><?php echo $age; ?> years</div>
                            </div>
                            <div class="col-6">
                                <div class="detail-label">Gender</div>
                                <div class="detail-value"><?php echo htmlspecialchars($patient['gender']); ?></div>
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-6">
                                <div class="detail-label">Blood Type</div>
                                <div class="detail-value"><?php echo htmlspecialchars($patient['blood_type']); ?></div>
                            </div>
                            <div class="col-6">
                                <div class="detail-label">Date of Birth</div>
                                <div class="detail-value"><?php echo date('M j, Y', strtotime($patient['date_of_birth'])); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="detail-group">
                        <h4 class="detail-label"><i class="fas fa-address-book me-2"></i>Contact Information</h4>
                        <div class="detail-label">Email</div>
                        <div class="detail-value">
                            <a href="mailto:<?php echo htmlspecialchars($patient['email']); ?>">
                                <?php echo htmlspecialchars($patient['email']); ?>
                            </a>
                        </div>
                        <div class="detail-label mt-2">Phone</div>
                        <div class="detail-value">
                            <a href="tel:<?php echo htmlspecialchars($patient['phone']); ?>">
                                <?php echo htmlspecialchars($patient['phone']); ?>
                            </a>
                        </div>
                    </div>
                    
                    <div class="detail-group">
                        <h4 class="detail-label"><i class="fas fa-heartbeat me-2"></i>Allergies</h4>
                        <div class="detail-value">
                            <?php echo !empty($patient['allergies']) ? htmlspecialchars($patient['allergies']) : 'None recorded'; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Medical Information -->
                <div class="col-md-6">
                    <div class="detail-group">
                        <h4 class="detail-label"><i class="fas fa-calendar-check me-2"></i>Appointment Details</h4>
                        <div class="row">
                            <div class="col-6">
                                <div class="detail-label">Date</div>
                                <div class="detail-value"><?php echo date('M j, Y', strtotime($patient['appointment_date'])); ?></div>
                            </div>
                            <div class="col-6">
                                <div class="detail-label">Status</div>
                                <div class="detail-value">
                                    <span class="badge bg-<?php 
                                        echo $patient['status'] == 'completed' ? 'success' : 
                                             ($patient['status'] == 'cancelled' ? 'danger' : 'warning'); 
                                    ?>">
                                        <?php echo ucfirst($patient['status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="detail-label mt-2">Reason</div>
                        <div class="detail-value"><?php echo htmlspecialchars($patient['reason']); ?></div>
                    </div>
                    
                    <div class="detail-group">
                        <h4 class="detail-label"><i class="fas fa-file-medical me-2"></i>Medical History</h4>
                        <div class="medical-history">
                            <?php echo !empty($patient['medical_history']) ? htmlspecialchars($patient['medical_history']) : 'No medical history recorded'; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <a href="edit_patient.php?id=<?php echo $patient['patient_id']; ?>" class="btn btn-outline-primary">
                    <i class="fas fa-edit me-1"></i> Edit Patient
                </a>
                <div>
                    <a href="prescribe.php?patient_id=<?php echo $patient['patient_id']; ?>" class="btn btn-primary me-2">
                        <i class="fas fa-prescription me-1"></i> Prescribe Medication
                    </a>
                    <a href="add_note.php?patient_id=<?php echo $patient['patient_id']; ?>" class="btn btn-primary">
                        <i class="fas fa-notes-medical me-1"></i> Add Note
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Initialize tooltips
            $('[data-bs-toggle="tooltip"]').tooltip();
            
            // Print patient details
            $('#printPatient').click(function() {
                window.print();
            });
        });
    </script>
</body>
</html>