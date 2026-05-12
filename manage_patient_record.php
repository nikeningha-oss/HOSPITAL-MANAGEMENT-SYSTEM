<?php
session_start();

// Strict doctor-only access control
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=patients");
    exit();
}

if ($_SESSION['user_role'] !== 'doctor') {
    header("Location: unauthorized.php");
    exit();
}

// Include database connection
require 'db.php';

// Get current doctor ID
$doctor_id = $_SESSION['user_id'];

// Handle patient operations
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_patient'])) {
        // Add new patient
        $name = trim($_POST['name']);
        $dob = $_POST['dob'];
        $gender = $_POST['gender'];
        $contact = trim($_POST['contact_info']);
        $history = trim($_POST['medical_history']);
        
        // Validate inputs
        if (empty($name) || empty($dob)) {
            $error = "Name and Date of Birth are required";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO patients (name, dob, gender, contact_info, medical_history, doctor_id) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$name, $dob, $gender, $contact, $history, $doctor_id]);
                $success = "Patient added successfully!";
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    } 
    elseif (isset($_POST['update_patient'])) {
        // Update existing patient
        $id = $_POST['id'];
        $name = trim($_POST['name']);
        $dob = $_POST['dob'];
        $gender = $_POST['gender'];
        $contact = trim($_POST['contact_info']);
        $history = trim($_POST['medical_history']);
        
        try {
            // Verify patient belongs to this doctor before updating
            $stmt = $pdo->prepare("UPDATE patients SET name=?, dob=?, gender=?, contact_info=?, medical_history=? WHERE id=? AND doctor_id=?");
            $stmt->execute([$name, $dob, $gender, $contact, $history, $id, $doctor_id]);
            
            if ($stmt->rowCount() > 0) {
                $success = "Patient updated successfully!";
            } else {
                $error = "No changes made or patient not found";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Handle patient deletion
if (isset($_GET['delete_id'])) {
    $patient_id = $_GET['delete_id'];
    
    try {
        // Verify patient belongs to this doctor before deleting
        $stmt = $pdo->prepare("DELETE FROM patients WHERE id=? AND doctor_id=?");
        $stmt->execute([$patient_id, $doctor_id]);
        
        if ($stmt->rowCount() > 0) {
            $success = "Patient deleted successfully";
        } else {
            $error = "Patient not found or already deleted";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
    
    // Redirect to avoid resubmission
    header("Location: patients.php");
    exit();
}

// Fetch all patients for this doctor
try {
    $stmt = $pdo->prepare("SELECT * FROM patients WHERE doctor_id = ? ORDER BY name ASC");
    $stmt->execute([$doctor_id]);
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error loading patients: " . $e->getMessage();
}

// Calculate age from DOB
function calculateAge($dob) {
    $birthday = new DateTime($dob);
    $today = new DateTime();
    return $today->diff($birthday)->y;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Management | MediCare</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --accent: #e74c3c;
            --light: #f8f9fa;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
        }
        
        .navbar {
            background-color: var(--primary) !important;
        }
        
        .navbar-brand {
            font-weight: 700;
        }
        
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background-color: var(--primary);
            color: white;
            border-radius: 10px 10px 0 0 !important;
        }
        
        .btn-primary {
            background-color: var(--secondary);
            border-color: var(--secondary);
        }
        
        .btn-outline-primary {
            color: var(--secondary);
            border-color: var(--secondary);
        }
        
        .btn-outline-primary:hover {
            background-color: var(--secondary);
            color: white;
        }
        
        .badge-medical {
            background-color: #e3f2fd;
            color: #1976d2;
        }
        
        .patient-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--secondary);
        }
        
        @media (max-width: 768px) {
            .action-btns .btn {
                margin-bottom: 5px;
                display: block;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="doctor_dashboard.php">
                <i class="fas fa-hospital me-2"></i>MediCare
            </a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="doctor_dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="patients.php">
                            <i class="fas fa-user-injured me-1"></i> Patients
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="appointments.php">
                            <i class="fas fa-calendar-check me-1"></i> Appointments
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="nav-link">
                            <i class="fas fa-user-md me-1"></i> Dr. <?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mb-5">
        <!-- Alerts -->
        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row mb-4">
            <div class="col-md-6">
                <h2><i class="fas fa-user-injured me-2"></i> My Patients</h2>
            </div>
            <div class="col-md-6 text-md-end">
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPatientModal">
                    <i class="fas fa-plus me-1"></i> Add New Patient
                </button>
            </div>
        </div>

        <!-- Patient List -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Patient Records</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($patients)): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Patient</th>
                                    <th>Age</th>
                                    <th>Contact</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($patients as $patient): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($patient['id']) ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($patient['name']) ?></strong>
                                            <div class="text-muted small">
                                                <?= ucfirst(htmlspecialchars($patient['gender'])) ?>
                                                <?php if (!empty($patient['medical_history'])): ?>
                                                    <span class="badge badge-medical ms-2">
                                                        <i class="fas fa-file-medical"></i> History
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?= calculateAge($patient['dob']) ?> yrs
                                            <div class="text-muted small">
                                                <?= date('M j, Y', strtotime($patient['dob'])) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if (!empty($patient['contact_info'])): ?>
                                                <a href="tel:<?= preg_replace('/[^0-9+]/', '', $patient['contact_info']) ?>">
                                                    <i class="fas fa-phone me-1"></i> 
                                                    <?= htmlspecialchars($patient['contact_info']) ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">Not provided</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="action-btns">
                                            <button class="btn btn-sm btn-outline-primary view-patient" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#viewPatientModal"
                                                data-id="<?= $patient['id'] ?>"
                                                data-name="<?= htmlspecialchars($patient['name']) ?>"
                                                data-dob="<?= htmlspecialchars($patient['dob']) ?>"
                                                data-gender="<?= htmlspecialchars($patient['gender']) ?>"
                                                data-contact="<?= htmlspecialchars($patient['contact_info']) ?>"
                                                data-history="<?= htmlspecialchars($patient['medical_history']) ?>">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                            <button class="btn btn-sm btn-outline-warning edit-patient" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editPatientModal"
                                                data-id="<?= $patient['id'] ?>"
                                                data-name="<?= htmlspecialchars($patient['name']) ?>"
                                                data-dob="<?= htmlspecialchars($patient['dob']) ?>"
                                                data-gender="<?= htmlspecialchars($patient['gender']) ?>"
                                                data-contact="<?= htmlspecialchars($patient['contact_info']) ?>"
                                                data-history="<?= htmlspecialchars($patient['medical_history']) ?>">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <a href="?delete_id=<?= $patient['id'] ?>" 
                                               class="btn btn-sm btn-outline-danger"
                                               onclick="return confirm('Are you sure you want to delete this patient?');">
                                                <i class="fas fa-trash"></i> Delete
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-user-slash fa-4x text-muted mb-4"></i>
                        <h4>No Patients Found</h4>
                        <p class="text-muted">You haven't added any patients yet.</p>
                        <button class="btn btn-primary mt-3" data-bs-toggle="modal" data-bs-target="#addPatientModal">
                            <i class="fas fa-plus me-1"></i> Add Your First Patient
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Add Patient Modal -->
    <div class="modal fade" id="addPatientModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Add New Patient</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Date of Birth <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="dob" max="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Gender <span class="text-danger">*</span></label>
                                <select class="form-select" name="gender" required>
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contact Information</label>
                                <input type="text" class="form-control" name="contact_info" placeholder="Phone or email">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Medical History</label>
                                <textarea class="form-control" name="medical_history" rows="3" placeholder="Allergies, chronic conditions, etc."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_patient" class="btn btn-primary">Add Patient</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Patient Modal -->
    <div class="modal fade" id="editPatientModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title"><i class="fas fa-user-edit me-2"></i>Edit Patient</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <input type="hidden" name="id" id="editPatientId">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="name" id="editName" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Date of Birth <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="dob" id="editDob" max="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Gender <span class="text-danger">*</span></label>
                                <select class="form-select" name="gender" id="editGender" required>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Contact Information</label>
                                <input type="text" class="form-control" name="contact_info" id="editContact">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Medical History</label>
                                <textarea class="form-control" name="medical_history" id="editHistory" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_patient" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- View Patient Modal -->
    <div class="modal fade" id="viewPatientModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-user me-2"></i>Patient Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-4">
                        <div class="col-md-3 text-center">
                            <div class="patient-avatar bg-primary text-white d-flex align-items-center justify-content-center mx-auto">
                                <i class="fas fa-user fa-3x"></i>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <h3 id="viewPatientName"></h3>
                            <div class="row">
                                <div class="col-md-4">
                                    <p><strong>Age:</strong> <span id="viewPatientAge"></span></p>
                                </div>
                                <div class="col-md-4">
                                    <p><strong>Gender:</strong> <span id="viewPatientGender"></span></p>
                                </div>
                                <div class="col-md-4">
                                    <p><strong>DOB:</strong> <span id="viewPatientDob"></span></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0"><i class="fas fa-phone me-2"></i> Contact Information</h6>
                                </div>
                                <div class="card-body">
                                    <p id="viewPatientContact" class="mb-0"></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0"><i class="fas fa-file-medical me-2"></i> Medical History</h6>
                                </div>
                                <div class="card-body">
                                    <p id="viewPatientHistory" class="mb-0"></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Edit patient modal - populate data
            $('.edit-patient').click(function() {
                const patient = {
                    id: $(this).data('id'),
                    name: $(this).data('name'),
                    dob: $(this).data('dob'),
                    gender: $(this).data('gender'),
                    contact: $(this).data('contact'),
                    history: $(this).data('history')
                };
                
                $('#editPatientId').val(patient.id);
                $('#editName').val(patient.name);
                $('#editDob').val(patient.dob);
                $('#editGender').val(patient.gender);
                $('#editContact').val(patient.contact);
                $('#editHistory').val(patient.history);
            });
            
            // View patient modal - populate data
            $('.view-patient').click(function() {
                const patient = {
                    name: $(this).data('name'),
                    dob: $(this).data('dob'),
                    gender: $(this).data('gender'),
                    contact: $(this).data('contact'),
                    history: $(this).data('history')
                };
                
                // Calculate age
                const dob = new Date(patient.dob);
                const today = new Date();
                let age = today.getFullYear() - dob.getFullYear();
                const monthDiff = today.getMonth() - dob.getMonth();
                if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
                    age--;
                }
                
                $('#viewPatientName').text(patient.name);
                $('#viewPatientAge').text(age + ' years');
                $('#viewPatientGender').text(patient.gender);
                $('#viewPatientDob').text(dob.toLocaleDateString());
                $('#viewPatientContact').html(patient.contact ? patient.contact : 'Not provided');
                $('#viewPatientHistory').html(patient.history ? patient.history : 'No medical history recorded');
            });
        });
    </script>
</body>
</html>