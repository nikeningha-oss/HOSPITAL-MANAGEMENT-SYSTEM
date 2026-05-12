<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

include 'db.php'; // Database connection

// Fetch all staff members with their details
try {
    $stmt = $pdo->prepare("
        SELECT s.*, m.name as manager_name 
        FROM staff s
        LEFT JOIN staff m ON s.reporting_to = m.id
        ORDER BY s.role, s.name ASC
    ");
    $stmt->execute();
    $staff = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error fetching staff: " . $e->getMessage();
}

// Handle staff deletion
if (isset($_GET['delete_id'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM staff WHERE id = ?");
        $stmt->execute([$_GET['delete_id']]);
        $_SESSION['success_message'] = "Staff member deleted successfully";
        header("Location: staff_management.php");
        exit();
    } catch (PDOException $e) {
        $error_message = "Error deleting staff: " . $e->getMessage();
    }
}

// Count staff by role for statistics
$role_counts = [];
try {
    $stmt = $pdo->prepare("SELECT role, COUNT(*) as count FROM staff GROUP BY role");
    $stmt->execute();
    $role_counts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Silently fail, as this is just for statistics
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Management - MediCare Hospital</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 (CDN only - remove local files) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <style>
        :root {
            --hospital-blue: #1a8cff;
            --hospital-teal: #20c997;
            --doctor-color: #6610f2;
            --nurse-color: #fd7e14;
            --receptionist-color: #20c997;
            --pharmacist-color: #6f42c1;
            --admin-color: #dc3545;
            --technician-color: #ffc107;
            --therapist-color: #17a2b8;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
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
        
        .btn-add {
            background-color: var(--hospital-teal);
            border: none;
        }
        
        .btn-add:hover {
            background-color: #1aa37a;
        }
        
        .role-badge {
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 700;
            border-radius: 0.25rem;
            text-transform: capitalize;
        }
        
        .badge-doctor { background-color: var(--doctor-color); color: white; }
        .badge-nurse { background-color: var(--nurse-color); color: white; }
        .badge-receptionist { background-color: var(--receptionist-color); color: white; }
        .badge-pharmacist { background-color: var(--pharmacist-color); color: white; }
        .badge-admin { background-color: var(--admin-color); color: white; }
        .badge-technician { background-color: var(--technician-color); color: black; }
        .badge-therapist { background-color: var(--therapist-color); color: white; }
        
        .staff-photo {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 10px;
        }
        
        .status-badge {
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 700;
            border-radius: 0.25rem;
        }
        
        .bg-active { background-color: #28a745; }
        .bg-on_leave { background-color: #ffc107; color: black; }
        .bg-suspended { background-color: #dc3545; }
        .bg-terminated { background-color: #6c757d; }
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
            <a class="nav-link text-white active" href="appointment_admin.php">
                <i class="fas fa-calendar-check me-3"></i>Appointments
            </a>
            <a class="nav-link text-white" href="patient_record.php">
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
                <h2><i class="fas fa-user-nurse me-2"></i>Staff Management</h2>
                <a href="add_staff.php" class="btn btn-add text-white">
                    <i class="fas fa-plus me-2"></i>Add New Staff
                </a>
            </div>
            
            <!-- Display messages -->
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= $_SESSION['success_message'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= $error_message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Staff Statistics Cards -->
            <div class="row mb-4">
                <?php foreach ($role_counts as $count): ?>
                    <div class="col-md-3 mb-3">
                        <div class="card stats-card h-100 border-left-<?= $count['role'] == 'doctor' ? 'primary' : 
                                                                        ($count['role'] == 'nurse' ? 'warning' : 
                                                                        ($count['role'] == 'receptionist' ? 'success' : 
                                                                        ($count['role'] == 'pharmacist' ? 'info' : 
                                                                        'danger'))) ?>">
                            <div class="card-body">
                                <h6 class="text-uppercase text-muted"><?= ucfirst($count['role']) ?>s</h6>
                                <h2 class="mb-0"><?= $count['count'] ?></h2>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Staff Table -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="staffTable" class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Photo</th>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Role</th>
                                    <th>Department</th>
                                    <th>Specialization</th>
                                    <th>Manager</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($staff as $member): ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($member['photo_path'])): ?>
                                            <img src="<?= htmlspecialchars($member['photo_path']) ?>" class="staff-photo" alt="<?= htmlspecialchars($member['name']) ?>">
                                        <?php else: ?>
                                            <div class="staff-photo bg-secondary d-flex align-items-center justify-content-center">
                                                <i class="fas fa-user text-white"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($member['employee_id'] ?? $member['id']) ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($member['name']) ?></strong>
                                        <div class="text-muted small"><?= htmlspecialchars($member['email']) ?></div>
                                        <div class="text-muted small"><?= htmlspecialchars($member['phone']) ?></div>
                                    </td>
                                    <td>
                                        <span class="role-badge badge-<?= $member['role'] ?>">
                                            <?= ucfirst($member['role']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($member['department'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($member['specialization'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($member['manager_name'] ?? 'N/A') ?></td>
                                    <td>
                                        <span class="status-badge bg-<?= $member['status'] ?>">
                                            <?= ucfirst(str_replace('_', ' ', $member['status'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="view_staff.php?id=<?= $member['id'] ?>" 
                                           class="btn btn-sm btn-info action-btn" 
                                           title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="view_staff.php?id=<?= $member['id'] ?>" 
                                           class="btn btn-sm btn-primary action-btn" 
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="#" 
                                           onclick="confirmDelete(<?= $member['id'] ?>)" 
                                           class="btn btn-sm btn-danger action-btn" 
                                           title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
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
        $(document).ready(function() {
            $('#staffTable').DataTable({
                responsive: true,
                order: [[2, 'asc']], // Default sort by name
                columnDefs: [
                    { orderable: false, targets: [0, 8] }, // Disable sorting for photo and actions
                    { type: 'string', targets: 3 } // Proper sorting for role
                ],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search staff...",
                }
            });
        });
        
        function confirmDelete(id) {
            Swal.fire({
                title: 'Delete Staff Member?',
                text: "This will permanently remove this staff member from the system!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'staff_management.php?delete_id=' + id;
                }
            });
        }
    </script>
</body>
</html>