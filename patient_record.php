<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

require 'db.php';

// Handle search and filtering
$search_query = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$blood_filter = $_GET['blood_group'] ?? '';

// Base query
$sql = "SELECT p.*, 
               COUNT(a.id) AS appointment_count,
               MAX(a.appointment_date) AS last_visit
        FROM patients p
        LEFT JOIN appointments a ON p.id = a.patient_id";

// Add conditions if search or filter exists
$conditions = [];
$params = [];

if (!empty($search_query)) {
    $conditions[] = "(p.name LIKE ? OR p.email LIKE ? OR p.telephone LIKE ?)";
    $params = array_merge($params, ["%$search_query%", "%$search_query%", "%$search_query%"]);
}

if (!empty($status_filter)) {
    $conditions[] = "p.status = ?";
    $params[] = $status_filter;
}

if (!empty($blood_filter)) {
    $conditions[] = "p.blood_group = ?";
    $params[] = $blood_filter;
}

// Combine conditions
if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

// Group and order
$sql .= " GROUP BY p.id ORDER BY p.created_at DESC";

// Prepare and execute
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle patient deletion
if (isset($_GET['delete_id'])) {
    try {
        $pdo->beginTransaction();
        
        // First delete related records
        $stmt = $pdo->prepare("DELETE FROM appointments WHERE patient_id = ?");
        $stmt->execute([$_GET['delete_id']]);
        
        // Then delete patient
        $stmt = $pdo->prepare("DELETE FROM patients WHERE id = ?");
        $stmt->execute([$_GET['delete_id']]);
        
        $pdo->commit();
        $_SESSION['success_message'] = "Patient record deleted successfully";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = "Error deleting patient: " . $e->getMessage();
    }
    header("Location: patient_records.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Records - MediCare Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        :root {
            --primary-blue: #1a8cff;
            --primary-teal: #20c997;
            --dark-bg: #343a40;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        
        .sidebar {
            background: linear-gradient(180deg, #1a237e, var(--primary-blue));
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
        
        .badge-active {
            background-color: var(--primary-teal);
        }
        
        .badge-inactive {
            background-color: #6c757d;
        }
        
        .patient-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .action-btn {
            width: 30px;
            height: 30px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0 3px;
        }
        
        .filter-card {
            margin-bottom: 1.5rem;
        }
        
        .medical-badge {
            background-color: #6f42c1;
            color: white;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand text-white p-3 text-center">
            <h2><i class="fas fa-hospital me-2"></i>MediCare</h2>
        </div>
        <nav class="nav flex-column mt-4">
            <a class="nav-link text-white" href="admin_dashboard.php">
                <i class="fas fa-tachometer-alt me-3"></i>Dashboard
            </a>
            <a class="nav-link text-white" href="staff_management.php">
                <i class="fas fa-user-nurse me-3"></i>Staff Management
            </a>
            <a class="nav-link text-white" href="appointment_admin.php">
                <i class="fas fa-calendar-check me-3"></i>Appointments
            </a>
            <a class="nav-link text-white bg-primary rounded" href="patient_records.php">
                <i class="fas fa-file-medical me-3"></i>Patient Records
            </a>
            <a class="nav-link text-white" href="#" onclick="confirmLogout()">
                <i class="fas fa-sign-out-alt me-3"></i>Logout
            </a>
        </nav>
    </div>
    
    <!-- Main Content -->
    <div class="content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-file-medical me-2"></i>Patient Records</h2>
                <a href="add_patient.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Add Patient
                </a>
            </div>
            
            <!-- Display Messages -->
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= $_SESSION['success_message'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= $_SESSION['error_message'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error_message']); ?>
            <?php endif; ?>
            
            <!-- Filter Card -->
            <div class="card filter-card">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-5">
                            <label for="search" class="form-label">Search Patients</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="Search by name, email or telephone..." 
                                   value="<?= htmlspecialchars($search_query) ?>">
                        </div>
                        <div class="col-md-2">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="active" <?= $status_filter == 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= $status_filter == 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="blood_group" class="form-label">Blood Group</label>
                            <select class="form-select" id="blood_group" name="blood_group">
                                <option value="">All Groups</option>
                                <option value="A+" <?= $blood_filter == 'A+' ? 'selected' : '' ?>>A+</option>
                                <option value="A-" <?= $blood_filter == 'A-' ? 'selected' : '' ?>>A-</option>
                                <option value="B+" <?= $blood_filter == 'B+' ? 'selected' : '' ?>>B+</option>
                                <option value="B-" <?= $blood_filter == 'B-' ? 'selected' : '' ?>>B-</option>
                                <option value="AB+" <?= $blood_filter == 'AB+' ? 'selected' : '' ?>>AB+</option>
                                <option value="AB-" <?= $blood_filter == 'AB-' ? 'selected' : '' ?>>AB-</option>
                                <option value="O+" <?= $blood_filter == 'O+' ? 'selected' : '' ?>>O+</option>
                                <option value="O-" <?= $blood_filter == 'O-' ? 'selected' : '' ?>>O-</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-filter me-2"></i>Filter
                            </button>
                            <button type="button" onclick="resetFilters()" class="btn btn-secondary">
    <i class="fas fa-sync me-2"></i>Reset
</button>
                        </div>
                    </form>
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
                                    <th>Blood Group</th>
                                    <th>Medical Info</th>
                                    <th>Appointments</th>
                                    <th>Last Visit</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($patients as $patient): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($patient['photo'])): ?>
                                            <img src="uploads/patients/<?= htmlspecialchars($patient['photo']) ?>" 
                                                 class="patient-avatar" alt="Patient Photo">
                                        <?php else: ?>
                                            <div class="patient-avatar bg-secondary text-white d-flex align-items-center justify-content-center">
                                                <i class="fas fa-user"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($patient['name']) ?></strong><br>
                                        <small class="text-muted">ID: <?= htmlspecialchars($patient['id']) ?></small>
                                    </td>
                                    <td>
                                        <div><?= htmlspecialchars($patient['email']) ?></div>
                                        <small class="text-muted"><?= htmlspecialchars($patient['telephone']) ?></small>
                                    </td>
                                    <td>
                                        <?php if (!empty($patient['blood_group'])): ?>
                                            <span class="badge bg-danger"><?= htmlspecialchars($patient['blood_group']) ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Not set</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($patient['allergies']) || !empty($patient['medical_history'])): ?>
                                            <span class="badge medical-badge" 
                                                  onclick="showMedicalInfo(<?= htmlspecialchars(json_encode([
                                                      'allergies' => $patient['allergies'],
                                                      'medical_history' => $patient['medical_history']
                                                  ])) ?>)">
                                                <i class="fas fa-notes-medical me-1"></i>View
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">No info</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $patient['appointment_count'] ?></td>
                                    <td>
                                        <?= $patient['last_visit'] ? date('M j, Y', strtotime($patient['last_visit'])) : 'Never' ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= $patient['status'] === 'active' ? 'active' : 'inactive' ?>">
                                            <?= ucfirst($patient['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex">
                                            <a href="view_patient.php?id=<?= $patient['id'] ?>" 
                                               class="btn btn-sm btn-info action-btn" 
                                               title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="edit_patient.php?id=<?= $patient['id'] ?>" 
                                               class="btn btn-sm btn-primary action-btn" 
                                               title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="#" 
                                               onclick="confirmDelete(<?= $patient['id'] ?>)" 
                                               class="btn btn-sm btn-danger action-btn" 
                                               title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        // Initialize DataTable
        $(document).ready(function() {
            $('#patientsTable').DataTable({
                responsive: true,
                columnDefs: [
                    { orderable: false, targets: [0, 4, 8] } // Disable sorting for photo, medical info, and actions columns
                ],
                order: [[1, 'asc']] // Default sort by name
            });
        });
        
        // Show medical info in a modal
        function showMedicalInfo(data) {
            let html = '';
            
            if (data.allergies) {
                html += `<p><strong>Allergies:</strong><br>${data.allergies}</p>`;
            }
            
            if (data.medical_history) {
                html += `<p><strong>Medical History:</strong><br>${data.medical_history}</p>`;
            }
            
            Swal.fire({
                title: 'Medical Information',
                html: html || '<p>No medical information available</p>',
                icon: 'info',
                confirmButtonColor: '#1a8cff'
            });
        }
        
        // Confirm before deleting
        function confirmDelete(id) {
            Swal.fire({
                title: 'Are you sure?',
                text: "This will permanently delete the patient record and all related data!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'patient_records.php?delete_id=' + id;
                }
            });
        }
        
        // Confirm logout
        function confirmLogout() {
            Swal.fire({
                title: 'Confirm Logout',
                text: 'Are you sure you want to logout?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#1a8cff',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Logout'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'logout.php';
                }
            });
            
        }
        // Reset all filters
function resetFilters() {
    // Clear the search input
    document.getElementById('search').value = '';
    
    // Reset the select dropdowns
    document.getElementById('status').selectedIndex = 0;
    document.getElementById('blood_group').selectedIndex = 0;
    
    // Submit the form (which will now have no filter values)
    window.location.href = 'patient_records.php';
}
    </script>
</body>
</html>