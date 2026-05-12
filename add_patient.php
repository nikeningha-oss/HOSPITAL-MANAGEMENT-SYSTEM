<?php
session_start();
require 'db.php';

// Initialize variables
$search_term = '';
$patients = [];
$message = '';

// Handle CRUD operations
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Add new patient
    if (isset($_POST['add_patient'])) {
        $stmt = $pdo->prepare("INSERT INTO patients (name, dob, gender, phone, email, address, blood_type, medical_history) 
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $success = $stmt->execute([
            $_POST['name'],
            $_POST['dob'],
            $_POST['gender'],
            $_POST['phone'],
            $_POST['email'],
            $_POST['address'],
            $_POST['blood_type'],
            $_POST['medical_history']
        ]);
        
        $message = $success ? "Patient added successfully!" : "Failed to add patient.";
    }
    
    // Update patient
    if (isset($_POST['update_patient'])) {
        $stmt = $pdo->prepare("UPDATE patients SET 
                             name=?, dob=?, gender=?, phone=?, email=?, 
                             address=?, blood_type=?, medical_history=? 
                             WHERE id=?");
        $success = $stmt->execute([
            $_POST['name'],
            $_POST['dob'],
            $_POST['gender'],
            $_POST['phone'],
            $_POST['email'],
            $_POST['address'],
            $_POST['blood_type'],
            $_POST['medical_history'],
            $_POST['id']
        ]);
        
        $message = $success ? "Patient updated successfully!" : "Failed to update patient.";
    }
}

// Handle patient deletion
if (isset($_GET['delete_id'])) {
    $stmt = $pdo->prepare("DELETE FROM patients WHERE id = ?");
    $success = $stmt->execute([$_GET['delete_id']]);
    $message = $success ? "Patient deleted successfully!" : "Failed to delete patient.";
}

// Handle search
if (isset($_GET['search'])) {
    $search_term = trim($_GET['search']);
    $stmt = $pdo->prepare("SELECT * FROM patients WHERE name LIKE ? OR phone LIKE ? OR email LIKE ?");
    $stmt->execute(["%$search_term%", "%$search_term%", "%$search_term%"]);
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Fetch all patients if no search
    $patients = $pdo->query("SELECT * FROM patients ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
}

// Clear message after display
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Management System</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <style>
        :root {
            --hospital-blue: #1a8cff;
            --hospital-teal: #20c997;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .sidebar {
            background: linear-gradient(180deg, #1a237e, var(--hospital-blue));
            height: 100vh;
            width: 280px;
            position: fixed;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .content {
            margin-left: 280px;
            padding: 2rem;
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .btn-primary {
            background-color: var(--hospital-blue);
            border-color: var(--hospital-blue);
        }
        
        .btn-success {
            background-color: var(--hospital-teal);
            border-color: var(--hospital-teal);
        }
        
        .search-box {
            position: relative;
            margin-bottom: 1.5rem;
        }
        
        .search-box .form-control {
            padding-left: 2.5rem;
        }
        
        .search-box i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }
        
        .patient-photo {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid #ddd;
        }
        
        .action-buttons .btn {
            margin-right: 5px;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar text-white p-3">
        <div class="sidebar-brand text-center mb-4">
            <h2><i class="fas fa-hospital me-2"></i>MediCare</h2>
        </div>
        <nav class="nav flex-column">
            <a class="nav-link text-white" href="dashboard.php">
                <i class="fas fa-tachometer-alt me-3"></i>Dashboard
            </a>
            <a class="nav-link text-white bg-primary rounded" href="patients.php">
                <i class="fas fa-user-injured me-3"></i>Patients
            </a>
            <a class="nav-link text-white" href="appointments.php">
                <i class="fas fa-calendar-check me-3"></i>Appointments
            </a>
            <a class="nav-link text-white" href="billing.php">
                <i class="fas fa-file-invoice-dollar me-3"></i>Billing
            </a>
            <a class="nav-link text-white" href="reports.php">
                <i class="fas fa-chart-bar me-3"></i>Reports
            </a>
            <a class="nav-link text-white" href="logout.php">
                <i class="fas fa-sign-out-alt me-3"></i>Logout
            </a>
        </nav>
    </div>
    
    <!-- Main Content -->
    <div class="content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-user-injured me-2"></i>Patient Management</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPatientModal">
                    <i class="fas fa-plus me-2"></i>Add New Patient
                </button>
            </div>
            
            <!-- Display Messages -->
            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle me-2"></i>
                    <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Search Box -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" class="form-control" name="search" placeholder="Search patients by name, phone or email" 
                               value="<?= htmlspecialchars($search_term) ?>">
                    </form>
                    
                    <!-- Patient Count -->
                    <div class="d-flex justify-content-between align-items-center">
                        <p class="mb-0">Showing <?= count($patients) ?> patients</p>
                        <a href="patients.php" class="btn btn-sm btn-outline-secondary">Reset Search</a>
                    </div>
                </div>
            </div>
            
            <!-- Patients Table -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="patientsTable" class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Photo</th>
                                    <th>Name</th>
                                    <th>Contact</th>
                                    <th>Age</th>
                                    <th>Gender</th>
                                    <th>Blood Type</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($patients as $patient): ?>
                                <tr>
                                    <td>
                                        <img src="assets/patient_<?= $patient['id'] ?>.jpg" 
                                             onerror="this.src='assets/default-patient.jpg'" 
                                             class="patient-photo" alt="Patient Photo">
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($patient['name']) ?></strong>
                                        <div class="text-muted small">ID: <?= htmlspecialchars($patient['id']) ?></div>
                                    </td>
                                    <td>
                                        <div><?= htmlspecialchars($patient['phone']) ?></div>
                                        <div class="text-muted small"><?= htmlspecialchars($patient['email']) ?></div>
                                    </td>
                                    <td>
                                        <?php 
                                            $dob = new DateTime($patient['dob']);
                                            $now = new DateTime();
                                            echo $now->diff($dob)->y;
                                        ?> years
                                    </td>
                                    <td><?= htmlspecialchars($patient['gender']) ?></td>
                                    <td>
                                        <span class="badge bg-danger"><?= htmlspecialchars($patient['blood_type']) ?></span>
                                    </td>
                                    <td class="action-buttons">
                                        <button class="btn btn-sm btn-primary" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#viewPatientModal<?= $patient['id'] ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-warning" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editPatientModal<?= $patient['id'] ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="?delete_id=<?= $patient['id'] ?>" 
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Are you sure you want to delete this patient?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                
                                <!-- View Patient Modal -->
                                <div class="modal fade" id="viewPatientModal<?= $patient['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Patient Details</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="row">
                                                    <div class="col-md-4 text-center">
                                                        <img src="assets/patient_<?= $patient['id'] ?>.jpg" 
                                                             onerror="this.src='assets/default-patient.jpg'" 
                                                             class="patient-photo mb-3" alt="Patient Photo">
                                                        <h4><?= htmlspecialchars($patient['name']) ?></h4>
                                                        <p class="text-muted">ID: <?= htmlspecialchars($patient['id']) ?></p>
                                                    </div>
                                                    <div class="col-md-8">
                                                        <div class="row mb-3">
                                                            <div class="col-md-6">
                                                                <p><strong>Date of Birth:</strong> <?= date('M j, Y', strtotime($patient['dob'])) ?></p>
                                                                <p><strong>Age:</strong> <?= (new DateTime())->diff(new DateTime($patient['dob']))->y ?> years</p>
                                                                <p><strong>Gender:</strong> <?= htmlspecialchars($patient['gender']) ?></p>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <p><strong>Blood Type:</strong> <span class="badge bg-danger"><?= htmlspecialchars($patient['blood_type']) ?></span></p>
                                                                <p><strong>Phone:</strong> <?= htmlspecialchars($patient['phone']) ?></p>
                                                                <p><strong>Email:</strong> <?= htmlspecialchars($patient['email']) ?></p>
                                                            </div>
                                                        </div>
                                                        <div class="mb-3">
                                                            <p><strong>Address:</strong></p>
                                                            <p><?= htmlspecialchars($patient['address']) ?></p>
                                                        </div>
                                                        <div>
                                                            <p><strong>Medical History:</strong></p>
                                                            <p><?= htmlspecialchars($patient['medical_history']) ?></p>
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
                                
                                <!-- Edit Patient Modal -->
                                <div class="modal fade" id="editPatientModal<?= $patient['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Edit Patient</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body">
                                                    <input type="hidden" name="id" value="<?= htmlspecialchars($patient['id']) ?>">
                                                    <div class="row">
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label">Full Name</label>
                                                            <input type="text" class="form-control" name="name" 
                                                                   value="<?= htmlspecialchars($patient['name']) ?>" required>
                                                        </div>
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label">Date of Birth</label>
                                                            <input type="date" class="form-control" name="dob" 
                                                                   value="<?= htmlspecialchars($patient['dob']) ?>" required>
                                                        </div>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-md-4 mb-3">
                                                            <label class="form-label">Gender</label>
                                                            <select class="form-select" name="gender" required>
                                                                <option value="Male" <?= $patient['gender'] == 'Male' ? 'selected' : '' ?>>Male</option>
                                                                <option value="Female" <?= $patient['gender'] == 'Female' ? 'selected' : '' ?>>Female</option>
                                                                <option value="Other" <?= $patient['gender'] == 'Other' ? 'selected' : '' ?>>Other</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-4 mb-3">
                                                            <label class="form-label">Blood Type</label>
                                                            <select class="form-select" name="blood_type">
                                                                <option value="">Unknown</option>
                                                                <option value="A+" <?= $patient['blood_type'] == 'A+' ? 'selected' : '' ?>>A+</option>
                                                                <option value="A-" <?= $patient['blood_type'] == 'A-' ? 'selected' : '' ?>>A-</option>
                                                                <option value="B+" <?= $patient['blood_type'] == 'B+' ? 'selected' : '' ?>>B+</option>
                                                                <option value="B-" <?= $patient['blood_type'] == 'B-' ? 'selected' : '' ?>>B-</option>
                                                                <option value="AB+" <?= $patient['blood_type'] == 'AB+' ? 'selected' : '' ?>>AB+</option>
                                                                <option value="AB-" <?= $patient['blood_type'] == 'AB-' ? 'selected' : '' ?>>AB-</option>
                                                                <option value="O+" <?= $patient['blood_type'] == 'O+' ? 'selected' : '' ?>>O+</option>
                                                                <option value="O-" <?= $patient['blood_type'] == 'O-' ? 'selected' : '' ?>>O-</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-4 mb-3">
                                                            <label class="form-label">Phone</label>
                                                            <input type="tel" class="form-control" name="phone" 
                                                                   value="<?= htmlspecialchars($patient['phone']) ?>">
                                                        </div>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Email</label>
                                                        <input type="email" class="form-control" name="email" 
                                                               value="<?= htmlspecialchars($patient['email']) ?>">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Address</label>
                                                        <textarea class="form-control" name="address" rows="2"><?= htmlspecialchars($patient['address']) ?></textarea>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Medical History</label>
                                                        <textarea class="form-control" name="medical_history" rows="4"><?= htmlspecialchars($patient['medical_history']) ?></textarea>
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
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Add Patient Modal -->
    <div class="modal fade" id="addPatientModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Patient</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" name="name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Date of Birth</label>
                                <input type="date" class="form-control" name="dob" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Gender</label>
                                <select class="form-select" name="gender" required>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Blood Type</label>
                                <select class="form-select" name="blood_type">
                                    <option value="">Unknown</option>
                                    <option value="A+">A+</option>
                                    <option value="A-">A-</option>
                                    <option value="B+">B+</option>
                                    <option value="B-">B-</option>
                                    <option value="AB+">AB+</option>
                                    <option value="AB-">AB-</option>
                                    <option value="O+">O+</option>
                                    <option value="O-">O-</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Phone</label>
                                <input type="tel" class="form-control" name="phone">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea class="form-control" name="address" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Medical History</label>
                            <textarea class="form-control" name="medical_history" rows="4"></textarea>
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

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        $(document).ready(function() {
            // Initialize DataTable
            $('#patientsTable').DataTable({
                responsive: true,
                order: [[1, 'asc']],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search patients..."
                }
            });
            
            // Auto-focus search input
            $('input[name="search"]').focus();
        });
    </script>
</body>
</html>