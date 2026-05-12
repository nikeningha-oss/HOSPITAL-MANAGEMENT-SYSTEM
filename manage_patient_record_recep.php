<?php
session_start();

// Authentication - Only receptionists can access this page
if (!isset($_SESSION['receptionist_id'])) {
    header("Location: receptionist_login.php");
    exit();
}

// Include the database connection with PDO
require 'db.php';

// Initialize variables
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'name';
$order = $_GET['order'] ?? 'asc';

// Validate sort and order parameters
$allowed_sorts = ['id', 'name', 'created_at'];
$allowed_orders = ['asc', 'desc'];

if (!in_array($sort, $allowed_sorts)) {
    $sort = 'name';
}
if (!in_array($order, $allowed_orders)) {
    $order = 'asc';
}

// Base query for patients
$query = "SELECT id, name, email, telephone, created_at FROM users WHERE role = 'patient'";

// Add search condition if provided
$params = [];
if (!empty($search)) {
    $query .= " AND (name LIKE ? OR email LIKE ? OR telephone LIKE ?)";
    $search_term = "%$search%";
    $params = array_merge($params, [$search_term, $search_term, $search_term]);
}

// Add sorting
$query .= " ORDER BY $sort $order";

// Prepare and execute
try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Error fetching patients: " . $e->getMessage();
    header("Location: manage_patient_record_recep.php");
    exit();
}

// Handle patient deletion
if (isset($_GET['delete_id'])) {
    $patient_id = (int)$_GET['delete_id'];
    
    try {
        // Check if patient has appointments before deleting
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ?");
        $stmt->execute([$patient_id]);
        $appointment_count = $stmt->fetchColumn();
        
        if ($appointment_count > 0) {
            $_SESSION['error_message'] = "Cannot delete patient with existing appointments";
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'patient'");
            $stmt->execute([$patient_id]);
            
            if ($stmt->rowCount() > 0) {
                $_SESSION['success_message'] = "Patient deleted successfully";
            } else {
                $_SESSION['error_message'] = "Patient not found or already deleted";
            }
        }
        
        header("Location: manage_patient_record_recep.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error deleting patient: " . $e->getMessage();
        header("Location: manage_patient_record_recep.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Management | MediCare Reception</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #3498db;
            --accent-color: #e74c3c;
            --sidebar-width: 250px;
            --sidebar-bg: #343a40;
            --sidebar-active: #495057;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            margin-left: var(--sidebar-width);
            transition: margin-left 0.3s;
        }
        
        .sidebar {
            background-color: var(--sidebar-bg);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            padding: 20px 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
            overflow-y: auto;
        }
        
        .sidebar-brand {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        
        .sidebar-nav {
            list-style: none;
            padding: 0;
        }
        
        .sidebar-nav a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 12px 20px;
            transition: all 0.3s;
        }
        
        .sidebar-nav a:hover,
        .sidebar-nav a.active {
            color: white;
            background-color: var(--sidebar-active);
        }
        
        .sidebar-nav i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            padding: 20px;
        }
        
        .navbar {
            position: fixed;
            top: 0;
            right: 0;
            left: var(--sidebar-width);
            z-index: 1030;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .status-badge {
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 700;
            border-radius: 0.25rem;
        }
        
        .action-btn {
            width: 30px;
            height: 30px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0 2px;
        }
        
        .search-box {
            position: relative;
            max-width: 400px;
        }
        
        .search-box .form-control {
            padding-left: 2.5rem;
            border-radius: 50px;
        }
        
        .search-box i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }
        
        .patient-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--secondary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        @media (max-width: 992px) {
            body {
                margin-left: 0;
            }
            
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .navbar {
                left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <h4><i class="fas fa-hospital me-2"></i>MediCare</h4>
            <small class="text-muted">Reception Panel</small>
        </div>
        
        <ul class="sidebar-nav">
            <li>
                <a href="receptionist_dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="manage_patient_record_recep.php" class="active">
                    <i class="fas fa-user-injured"></i> Manage Patients
                </a>
            </li>
            <li>
                <a href="schedule_appointment.php">
                    <i class="fas fa-calendar-plus"></i> Schedule Appointment
                </a>
            </li>
            <li>
                <a href="view_appointments.php">
                    <i class="fas fa-calendar-check"></i> View Appointments
                </a>
            </li>
            <li>
                <a href="login.php">
                    <i class="fas fa-user-plus"></i> Register Patient
                </a>
            </li>
            <li>
                <a href="report_generation.php">
                    <i class="fas fa-file-alt"></i> Reports
                </a>
            </li>
            <li>
                <a href="notifications.php">
                    <i class="fas fa-bell"></i> Notifications
                </a>
            </li>
            <li>
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </div>
    
    <!-- Main Content -->
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <div class="container-fluid">
            <button class="btn btn-link d-lg-none" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    Welcome, <?= htmlspecialchars($_SESSION['receptionist_name'] ?? 'Receptionist') ?>
                </span>
            </div>
        </div>
    </nav>
    
    <main class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-user-injured me-2"></i>Patient Management</h2>
                <a href="register_patient.php" class="btn btn-primary">
                    <i class="fas fa-user-plus me-2"></i>Register New Patient
                </a>
            </div>
            
            <!-- Display messages -->
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= htmlspecialchars($_SESSION['error_message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error_message']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= htmlspecialchars($_SESSION['success_message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>
            
            <!-- Filter and Search Card -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-6">
                            <div class="search-box">
                                <i class="fas fa-search"></i>
                                <input type="text" class="form-control" name="search" 
                                       placeholder="Search patients by name, email or phone..." 
                                       value="<?= htmlspecialchars($search) ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <label for="sort" class="form-label">Sort By</label>
                            <select class="form-select" id="sort" name="sort">
                                <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name</option>
                                <option value="id" <?= $sort === 'id' ? 'selected' : '' ?>>ID</option>
                                <option value="created_at" <?= $sort === 'created_at' ? 'selected' : '' ?>>Registration Date</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="order" class="form-label">Order</label>
                            <select class="form-select" id="order" name="order">
                                <option value="asc" <?= $order === 'asc' ? 'selected' : '' ?>>Ascending</option>
                                <option value="desc" <?= $order === 'desc' ? 'selected' : '' ?>>Descending</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-filter me-2"></i>Apply Filters
                            </button>
                            <a href="manage_patient_record_recep.php" class="btn btn-outline-secondary">
                                <i class="fas fa-sync me-2"></i>Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Patients Table -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="patientsTable" class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Patient</th>
                                    <th>Contact Information</th>
                                    <th>Registered</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($patients as $patient): ?>
                                <tr>
                                    <td><?= htmlspecialchars($patient['id']) ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="patient-avatar me-3">
                                                <?= strtoupper(substr($patient['name'], 0, 1)) ?>
                                            </div>
                                            <div>
                                                <strong><?= htmlspecialchars($patient['name']) ?></strong>
                                                <div class="text-muted small"><?= htmlspecialchars($patient['email']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if (!empty($patient['telephone'])): ?>
                                            <a href="tel:<?= htmlspecialchars($patient['telephone']) ?>" class="text-decoration-none">
                                                <i class="fas fa-phone me-2"></i><?= htmlspecialchars($patient['telephone']) ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">Not provided</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= date('M j, Y', strtotime($patient['created_at'])) ?>
                                        <div class="text-muted small">
                                            <?= date('h:i A', strtotime($patient['created_at'])) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex">
                                            <!-- View Button -->
                                            <a href="view_patient.php?id=<?= $patient['id'] ?>" 
                                               class="btn btn-sm btn-info action-btn" 
                                               title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            
                                            <!-- Edit Button -->
                                            <a href="edit_patient.php?id=<?= $patient['id'] ?>" 
                                               class="btn btn-sm btn-primary action-btn" 
                                               title="Edit Patient">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            
                                            <!-- Schedule Appointment Button -->
                                            <a href="schedule_appointment.php?patient_id=<?= $patient['id'] ?>" 
                                               class="btn btn-sm btn-success action-btn" 
                                               title="Schedule Appointment">
                                                <i class="fas fa-calendar-plus"></i>
                                            </a>
                                            
                                            <!-- Delete Button -->
                                            <a href="#" 
                                               onclick="confirmDelete(<?= $patient['id'] ?>)" 
                                               class="btn btn-sm btn-danger action-btn" 
                                               title="Delete Patient">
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
    </main>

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
                order: [], // Disable initial sorting (let server handle it)
                columnDefs: [
                    { orderable: false, targets: [4] } // Disable sorting for actions column
                ],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search patients...",
                    lengthMenu: "Show _MENU_ patients per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ patients",
                    infoEmpty: "No patients found",
                    zeroRecords: "No matching patients found"
                }
            });
            
            // Toggle sidebar on mobile
            $('#sidebarToggle').click(function() {
                $('.sidebar').toggleClass('active');
            });
        });
        
        // Confirm before deleting
        function confirmDelete(id) {
            Swal.fire({
                title: 'Delete Patient?',
                text: "This will permanently delete the patient record!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `manage_patient_record_recep.php?delete_id=${id}`;
                }
            });
        }
    </script>
</body>
</html>