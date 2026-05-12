<?php
session_start();
require 'db.php';

// Check if user is logged in as either admin or doctor
if (!isset($_SESSION['admin_id']) || !isset($_SESSION['doctor_id'])) {
    header("Location: login.php");
    exit();
}

// Determine user role
$is_admin = isset($_SESSION['admin_id']);
$is_doctor = isset($_SESSION['doctor_id']);
$user_id = $is_admin ? $_SESSION['admin_id'] : $_SESSION['doctor_id'];

// Check if patient ID is provided
if (!isset($_GET['id'])) {
    header("Location: " . ($is_admin ? "admin_dashboard.php" : "doctor_dashboard.php"));
    exit();
}

$patient_id = $_GET['id'];

// Fetch patient data with role-specific fields and ensure status has a default value
$sql = "SELECT p.*, COALESCE(p.status, 'unknown') AS status FROM patients p WHERE p.id = ?";
$params = [$patient_id];

// For doctors, check if they have access to this patient
if ($is_doctor) {
    $sql = "SELECT p.*, COALESCE(p.status, 'unknown') AS status FROM patients p
            JOIN appointments a ON p.id = a.patient_id
            WHERE p.id = ? AND a.doctor_id = ?
            GROUP BY p.id";
    $params = [$patient_id, $user_id];
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$patient) {
    $_SESSION['error_message'] = "Patient not found or you don't have access";
    header("Location: " . ($is_admin ? "patient_records.php" : "view_patients.php"));
    exit();
}

// Fetch appointments with role-specific filtering and ensure status is always set
$appointments_sql = "SELECT 
    a.*, 
    COALESCE(a.status, 'scheduled') AS status,
    d.name AS doctor_name 
    FROM appointments a
    LEFT JOIN doctors d ON a.doctor_id = d.id
    WHERE a.patient_id = ?";

if ($is_doctor) {
    $appointments_sql .= " AND (a.doctor_id = ? OR a.doctor_id IS NULL)";
    $appointments_params = [$patient_id, $user_id];
} else {
    $appointments_params = [$patient_id];
}

$appointments_sql .= " ORDER BY a.appointment_date DESC LIMIT 5";

$stmt = $pdo->prepare($appointments_sql);
$stmt->execute($appointments_params);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch prescriptions with role-specific filtering and ensure status is always set
$prescriptions_sql = "SELECT 
    p.*, 
    COALESCE(p.status, 'active') AS status,
    d.name AS doctor_name
    FROM prescriptions p
    LEFT JOIN doctors d ON p.doctor_id = d.id
    WHERE p.patient_id = ?";

$prescriptions_params = [$patient_id];

if ($is_doctor) {
    $prescriptions_sql .= " AND p.doctor_id = ?";
    $prescriptions_params[] = $user_id;
}

$prescriptions_sql .= " ORDER BY p.date DESC LIMIT 3";

$stmt = $pdo->prepare($prescriptions_sql);
$stmt->execute($prescriptions_params);
$prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_admin ? "Admin" : "Doctor" ?> View Patient - MediCare</title>
        <!-- Bootstrap CSS -->
        <link href="bootstrap.min.css" rel="stylesheet">
    <link href="bootstrap.css" rel="stylesheet">
<!--font awesome-->
<link href="all.css" rel="stylesheet">
    <link href="all.min.css" rel="stylesheet">

    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        :root {
            --primary-blue: #1a8cff;
            --primary-teal: #20c997;
        }
        
        .admin-patient-view {
            background-color: #f8f9fa;
            min-height: 100vh;
        }
        
        .patient-header {
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-teal));
            color: white;
            border-radius: 10px;
        }
        
        .stat-card {
            border-left: 4px solid var(--primary-blue);
            transition: all 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .patient-avatar-lg {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
        }
        
        .nav-pills .nav-link.active {
            background-color: var(--primary-blue);
        }
        
        .nav-pills .nav-link {
            color: #495057;
        }
        
        .admin-only {
            display: <?= $is_admin ? 'block' : 'none' ?>;
        }
        
        .doctor-only {
            display: <?= $is_doctor ? 'block' : 'none' ?>;
        }
        
        .badge-scheduled {
            background-color: #6c757d;
        }
        
        .badge-completed {
            background-color: #28a745;
        }
        
        .badge-cancelled {
            background-color: #dc3545;
        }
    </style>
</head>
<body class="admin-patient-view">
    <?php include $is_admin ? 'admin_navbar.php' : 'doctor_navbar.php'; ?>

    <div class="container py-4">
        <!-- Patient Header -->
        <div class="patient-header p-4 mb-4">
            <div class="row align-items-center">
                <div class="col-md-2 text-center">
                    <?php if (!empty($patient['photo'])): ?>
                        <img src="../uploads/patients/<?= htmlspecialchars($patient['photo']) ?>" 
                             class="patient-avatar-lg" alt="Patient Photo">
                    <?php else: ?>
                        <div class="patient-avatar-lg bg-light d-flex align-items-center justify-content-center mx-auto">
                            <i class="fas fa-user fa-3x text-muted"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-7">
                    <h2 class="mb-1"><?= htmlspecialchars($patient['name']) ?></h2>
                    <p class="mb-1">ID: <?= htmlspecialchars($patient['id']) ?></p>
                    <p class="mb-1"><?= htmlspecialchars($patient['email']) ?></p>
                    <p class="mb-0"><?= htmlspecialchars($patient['telephone']) ?></p>
                </div>
                <div class="col-md-3 text-end">
                    <!-- Admin-specific buttons -->
                    <div class="admin-only">
                        <a href="edit_patient.php?id=<?= $patient_id ?>" class="btn btn-light me-2">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <button onclick="confirmDelete(<?= $patient_id ?>)" class="btn btn-danger">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                    
                    <!-- Doctor-specific buttons -->
                    <div class="doctor-only">
                        <a href="consult_patient.php?patient_id=<?= $patient_id ?>" class="btn btn-success me-2">
                            <i class="fas fa-comment-medical"></i> Consult
                        </a>
                        <a href="prescription.php?patient_id=<?= $patient_id ?>" class="btn btn-warning">
                            <i class="fas fa-prescription"></i> Prescribe
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="text-muted">Appointments</h6>
                                <h3><?= count($appointments) ?></h3>
                            </div>
                            <div class="bg-primary bg-opacity-10 p-3 rounded">
                                <i class="fas fa-calendar-check fa-2x text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="text-muted">Prescriptions</h6>
                                <h3><?= count($prescriptions) ?></h3>
                            </div>
                            <div class="bg-success bg-opacity-10 p-3 rounded">
                                <i class="fas fa-prescription fa-2x text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6 class="text-muted">Status</h6>
                                <h3>
                                    <span class="badge bg-<?= ($patient['status'] ?? 'unknown') === 'active' ? 'success' : 'secondary' ?>">
                                        <?= ucfirst($patient['status'] ?? 'Unknown') ?>
                                    </span>
                                </h3>
                            </div>
                            <div class="bg-info bg-opacity-10 p-3 rounded">
                                <i class="fas fa-user-shield fa-2x text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="row">
            <div class="col-md-3">
                <!-- Navigation Tabs -->
                <div class="card mb-4">
                    <div class="card-body p-0">
                        <ul class="nav nav-pills flex-column">
                            <li class="nav-item">
                                <a class="nav-link active" href="#profile" data-bs-toggle="pill">
                                    <i class="fas fa-user me-2"></i> Profile
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#appointments" data-bs-toggle="pill">
                                    <i class="fas fa-calendar me-2"></i> Appointments
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#prescriptions" data-bs-toggle="pill">
                                    <i class="fas fa-prescription me-2"></i> Prescriptions
                                </a>
                            </li>
                            <li class="nav-item admin-only">
                                <a class="nav-link" href="#medical" data-bs-toggle="pill">
                                    <i class="fas fa-file-medical me-2"></i> Full Records
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h6>
                    </div>
                    <div class="card-body">
                        <a href="new_appointment.php?patient_id=<?= $patient_id ?>" class="btn btn-outline-primary btn-sm w-100 mb-2">
                            <i class="fas fa-plus me-2"></i>New Appointment
                        </a>
                        
                        <div class="doctor-only">
                            <button class="btn btn-outline-success btn-sm w-100 mb-2" onclick="showQuickPrescriptionModal()">
                                <i class="fas fa-file-medical me-2"></i>Quick Prescription
                            </button>
                        </div>
                        
                        <div class="admin-only">
                            <button class="btn btn-outline-warning btn-sm w-100 mb-2" onclick="showStatusModal()">
                                <i class="fas fa-user-cog me-2"></i>Change Status
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-9">
                <div class="tab-content">
                    <!-- Profile Tab -->
                    <div class="tab-pane fade show active" id="profile">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="fas fa-user me-2"></i>Patient Profile</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Personal Information</h6>
                                        <table class="table table-sm">
                                            <tr>
                                                <td width="40%"><strong>Date of Birth:</strong></td>
                                                <td><?= !empty($patient['dob']) ? date('M j, Y', strtotime($patient['dob'])) : 'Not specified' ?></td>
                                            </tr>
                                            <tr>
                                                <td><strong>Gender:</strong></td>
                                                <td><?= !empty($patient['gender']) ? htmlspecialchars($patient['gender']) : 'Not specified' ?></td>
                                            </tr>
                                            <tr>
                                                <td><strong>Blood Group:</strong></td>
                                                <td>
                                                    <?php if (!empty($patient['blood_group'])): ?>
                                                        <span class="badge bg-danger"><?= htmlspecialchars($patient['blood_group']) ?></span>
                                                    <?php else: ?>
                                                        Not specified
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        </table>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Contact Information</h6>
                                        <table class="table table-sm">
                                            <tr>
                                                <td width="40%"><strong>Address:</strong></td>
                                                <td><?= !empty($patient['address']) ? htmlspecialchars($patient['address']) : 'Not specified' ?></td>
                                            </tr>
                                            <tr>
                                                <td><strong>City:</strong></td>
                                                <td><?= !empty($patient['city']) ? htmlspecialchars($patient['city']) : 'Not specified' ?></td>
                                            </tr>
                                            <tr>
                                                <td><strong>Emergency Contact:</strong></td>
                                                <td><?= !empty($patient['emergency_contact']) ? htmlspecialchars($patient['emergency_contact']) : 'Not specified' ?></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                                
                                <div class="mt-4">
                                    <h6>Medical Information</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><strong>Allergies:</strong></p>
                                            <p><?= !empty($patient['allergies']) ? nl2br(htmlspecialchars($patient['allergies'])) : 'No known allergies' ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <p><strong>Medical History:</strong></p>
                                            <p><?= !empty($patient['medical_history']) ? nl2br(htmlspecialchars($patient['medical_history'])) : 'No medical history recorded' ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Appointments Tab -->
                    <div class="tab-pane fade" id="appointments">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>Appointments</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($appointments)): ?>
                                    <div class="list-group">
                                        <?php foreach ($appointments as $appointment): ?>
                                            <div class="list-group-item mb-2">
                                                <div class="d-flex justify-content-between">
                                                    <div>
                                                        <h6 class="mb-1"><?= date('M j, Y', strtotime($appointment['appointment_date'])) ?> at <?= date('g:i A', strtotime($appointment['appointment_time'])) ?></h6>
                                                        <small class="text-muted">With: <?= htmlspecialchars($appointment['doctor_name'] ?? 'Not assigned') ?></small>
                                                    </div>
                                                    <span class="badge badge-<?= 
                                                        strtolower($appointment['status']) === 'completed' ? 'completed' : 
                                                        (strtolower($appointment['status']) === 'cancelled' ? 'cancelled' : 'scheduled')
                                                    ?>">
                                                        <?= ucfirst($appointment['status']) ?>
                                                    </span>
                                                </div>
                                                <?php if (!empty($appointment['notes'])): ?>
                                                    <p class="mt-2 mb-0"><small><?= htmlspecialchars($appointment['notes']) ?></small></p>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="mt-3 text-center">
                                        <a href="patient_appointments.php?id=<?= $patient_id ?>" class="btn btn-primary">
                                            <i class="fas fa-calendar-alt me-2"></i>View All Appointments
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No appointment history found</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Prescriptions Tab -->
                    <div class="tab-pane fade" id="prescriptions">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="fas fa-prescription me-2"></i>Prescriptions</h5>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($prescriptions)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Medication</th>
                                                    <th>Dosage</th>
                                                    <th>Doctor</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($prescriptions as $prescription): ?>
                                                    <tr>
                                                        <td><?= date('M j, Y', strtotime($prescription['date'])) ?></td>
                                                        <td><?= htmlspecialchars($prescription['medication_name']) ?></td>
                                                        <td><?= htmlspecialchars($prescription['dosage']) ?></td>
                                                        <td><?= htmlspecialchars($prescription['doctor_name'] ?? 'Unassigned') ?></td>
                                                        <td>
                                                            <span class="badge bg-<?= ($prescription['status'] ?? 'active') === 'active' ? 'success' : 'secondary' ?>">
                                                                <?= ucfirst($prescription['status'] ?? 'Active') ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="mt-3 text-center">
                                        <a href="patient_prescriptions.php?id=<?= $patient_id ?>" class="btn btn-primary">
                                            <i class="fas fa-file-prescription me-2"></i>View All Prescriptions
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted">No prescription history found</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Medical Records Tab (Admin only) -->
                    <div class="tab-pane fade" id="medical">
                        <div class="admin-only">
                            <div class="card">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0"><i class="fas fa-file-medical me-2"></i>Full Medical Records</h5>
                                </div>
                                <div class="card-body">
                                    <p>Full medical history, lab results, imaging reports, etc.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Prescription Modal (Doctor only) -->
    <div class="modal fade" id="quickPrescriptionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-prescription me-2"></i>Quick Prescription</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="quickPrescriptionForm">
                        <div class="mb-3">
                            <label for="medication" class="form-label">Medication</label>
                            <input type="text" class="form-control" id="medication" required>
                        </div>
                        <div class="mb-3">
                            <label for="dosage" class="form-label">Dosage</label>
                            <input type="text" class="form-control" id="dosage" required>
                        </div>
                        <div class="mb-3">
                            <label for="instructions" class="form-label">Instructions</label>
                            <textarea class="form-control" id="instructions" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitQuickPrescription()">Save Prescription</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Status Change Modal (Admin only) -->
    <div class="modal fade" id="statusModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-user-cog me-2"></i>Change Patient Status</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="statusForm">
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="status" id="statusActive" value="active" <?= ($patient['status'] ?? '') === 'active' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="statusActive">Active</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="status" id="statusInactive" value="inactive" <?= ($patient['status'] ?? '') === 'inactive' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="statusInactive">Inactive</label>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="statusNotes" class="form-label">Notes (Optional)</label>
                            <textarea class="form-control" id="statusNotes" rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitStatusChange()">Save Changes</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap 5 JS -->
    <script src="bootstrap.min.js"></script>
        <!--awesome 6 JS-->
        <script src="all.js"></script>
    <script src="all.min.js"></script>
    <!-- Scripts -->
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Show quick prescription modal (doctor only)
        function showQuickPrescriptionModal() {
            const modal = new bootstrap.Modal(document.getElementById('quickPrescriptionModal'));
            modal.show();
        }
        
        // Submit quick prescription (doctor only)
        function submitQuickPrescription() {
            const medication = document.getElementById('medication').value;
            const dosage = document.getElementById('dosage').value;
            
            if (!medication || !dosage) {
                Swal.fire({
                    title: 'Error',
                    text: 'Medication and dosage are required',
                    icon: 'error',
                    confirmButtonColor: '#1a8cff'
                });
                return;
            }
            
            // Here you would make an AJAX call to save the prescription
            // For now, we'll simulate success
            $('#quickPrescriptionModal').modal('hide');
            
            Swal.fire({
                title: 'Success',
                html: `Prescription for <strong>${medication}</strong> created!`,
                icon: 'success',
                confirmButtonColor: '#1a8cff'
            }).then(() => {
                // Reload prescriptions tab
                location.reload();
            });
        }
        
        // Show status change modal (admin only)
        function showStatusModal() {
            const modal = new bootstrap.Modal(document.getElementById('statusModal'));
            modal.show();
        }
        
        // Submit status change (admin only)
        function submitStatusChange() {
            const status = document.querySelector('input[name="status"]:checked').value;
            
            // Here you would make an AJAX call to update the status
            // For now, we'll simulate success
            $('#statusModal').modal('hide');
            
            Swal.fire({
                title: 'Success',
                html: `Patient status updated to <strong>${status}</strong>!`,
                icon: 'success',
                confirmButtonColor: '#1a8cff'
            }).then(() => {
                location.reload();
            });
        }
        
        // Confirm patient deletion (admin only)
        function confirmDelete(patientId) {
            Swal.fire({
                title: 'Confirm Deletion',
                html: `Are you sure you want to delete this patient record?<br><small class="text-danger">This action cannot be undone!</small>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `delete_patient.php?id=${patientId}`;
                }
            });
        }
    </script>
</body>
</html>