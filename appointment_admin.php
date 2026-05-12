<?php
session_start();
require 'db.php';

// Authentication - Only admins can access this page
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Initialize variables
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$date_filter = $_GET['date'] ?? '';
$service_filter = $_GET['service'] ?? '';

// Base query with correct column names (removed PHP comments from SQL)
$query = "SELECT a.*, 
                 p.name as patient_name, 
                 p.telephone as patient_phone,
                 p.email as patient_email,
                 d.name as doctor_name,
                 s.service_name,
                 s.service_id
          FROM appointments a
          JOIN patients p ON a.patient_id = p.id
          JOIN doctors d ON a.doctor_id = d.id
          JOIN services s ON a.service_id = s.service_id";

// Add conditions if filters exist
$conditions = [];
$params = [];

if (!empty($search)) {
    $conditions[] = "(p.name LIKE ? OR p.email LIKE ? OR p.telephone LIKE ? OR d.name LIKE ? OR s.service_name LIKE ?)";
    $params = array_merge($params, 
        ["%$search%", "%$search%", "%$search%", "%$search%", "%$search%"]);
}

if (!empty($status_filter)) {
    $conditions[] = "a.status = ?";
    $params[] = $status_filter;
}

if (!empty($date_filter)) {
    $conditions[] = "DATE(a.appointment_date) = ?";
    $params[] = $date_filter;
}

if (!empty($service_filter)) {
    $conditions[] = "s.service_id = ?";
    $params[] = $service_filter;
}

// Combine conditions
if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

// Order and limit
$query .= " ORDER BY a.appointment_date DESC";

// Prepare and execute
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all services for filter dropdown
$services = $pdo->query("SELECT service_id as id, service_name FROM services ORDER BY service_name")->fetchAll(PDO::FETCH_ASSOC);

// Handle status change
if (isset($_POST['change_status'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    $new_status = $_POST['new_status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $appointment_id]);
        $_SESSION['success_message'] = "Appointment status updated successfully";
        header("Location: appointment_admin.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error updating appointment: " . $e->getMessage();
        header("Location: appointment_admin.php");
        exit();
    }
}

// Handle appointment deletion
if (isset($_GET['delete_id'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ?");
        $stmt->execute([$_GET['delete_id']]);
        $_SESSION['success_message'] = "Appointment deleted successfully";
        header("Location: appointment_admin.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error deleting appointment: " . $e->getMessage();
        header("Location: appointment_admin.php");
        exit();
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Management - MediCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a8cff;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        
        .sidebar {
            background: linear-gradient(180deg, #1a237e, var(--primary-color));
            height: 100vh;
            width: 280px;
            position: fixed;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            transition: all 0.3s;
        }
        
        .status-badge {
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 700;
            border-radius: 0.25rem;
            white-space: nowrap;
        }
        
        .status-pending {
            background-color: var(--warning-color);
            color: #212529;
        }
        
        .status-confirmed {
            background-color: var(--success-color);
            color: white;
        }
        
        .status-cancelled {
            background-color: var(--danger-color);
            color: white;
        }
        
        .status-completed {
            background-color: var(--primary-color);
            color: white;
        }
        
        .service-badge {
            background-color: var(--info-color);
            color: white;
            padding: 0.25em 0.5em;
            border-radius: 0.25rem;
            font-size: 0.75em;
            display: inline-block;
            margin-top: 0.25rem;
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
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .badge-service {
            background-color: #6f42c1;
        }
        
        @media (max-width: 992px) {
            .sidebar {
                width: 250px;
            }
            .main-content {
                margin-left: 250px;
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main-content {
                margin-left: 0;
            }
            .search-box {
                max-width: 100%;
            }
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
            <a class="nav-link text-white active" href="appointment_admin.php">
                <i class="fas fa-calendar-check me-3"></i>Appointments
            </a>
            <a class="nav-link text-white" href="patient_record.php">
                <i class="fas fa-file-medical me-3"></i>Patient Records
            <a class="nav-link text-white" href="#" onclick="confirmLogout()">
                <i class="fas fa-sign-out-alt me-3"></i>Logout
            </a>
        </nav>
    </div>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-calendar-check me-2"></i>Appointment Management</h2>
                <div>
                    <a href="add_appointment.php" class="btn btn-primary me-2">
                        <i class="fas fa-plus me-2"></i>Add Appointment
                    </a>
                    <a href="service_management.php" class="btn btn-info">
                        <i class="fas fa-procedures me-2"></i>Manage Services
                    </a>
                </div>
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
            
            <!-- Filter Card -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <div class="search-box">
                                <i class="fas fa-search"></i>
                                <input type="text" class="form-control" name="search" 
                                       placeholder="Search appointments..." 
                                       value="<?= htmlspecialchars($search) ?>">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="confirmed" <?= $status_filter === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                                <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="service" class="form-label">Service</label>
                            <select class="form-select" id="service" name="service">
        <option value="">All Services</option>
        <?php foreach ($services as $service): ?>
            <option value="<?= $service['id'] ?>" <?= $service_filter == $service['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($service['service_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
                        </div>
                        <div class="col-md-2">
                            <label for="date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="date" name="date" 
                                   value="<?= htmlspecialchars($date_filter) ?>">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-filter me-2"></i>Filter
                            </button>
                            <a href="appointment_admin.php" class="btn btn-outline-secondary">
                                <i class="fas fa-sync me-2"></i>Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Appointments Table -->
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="appointmentsTable" class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Patient</th>
                                    <th>Doctor</th>
                                    <th>Service</th>
                                    <th>Date & Time</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointments as $appointment): ?>
                                <tr>
                                    <td><?= htmlspecialchars($appointment['id']) ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($appointment['patient_name']) ?></strong>
                                        <div class="text-muted small">
                                            <i class="fas fa-phone me-1"></i><?= htmlspecialchars($appointment['patient_phone']) ?>
                                            <br>
                                            <i class="fas fa-envelope me-1"></i><?= htmlspecialchars($appointment['patient_email']) ?>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($appointment['doctor_name']) ?></td>
                                    <td>
                                        <span class="badge bg-primary"><?= htmlspecialchars($appointment['service_name']) ?></span>
                                    </td>
                                    <td>
                                        <?= date('M j, Y', strtotime($appointment['appointment_date'])) ?>
                                        <div class="text-muted small">
                                            <?= date('h:i A', strtotime($appointment['appointment_date'])) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= $appointment['status'] ?>">
                                            <?= ucfirst($appointment['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap">
                                            <!-- View Button -->
                                            <a href="view_appointment.php?id=<?= $appointment['id'] ?>" 
                                               class="btn btn-sm btn-info action-btn mb-1" 
                                               title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            
                                            <!-- Edit Button -->
                                            <a href="edit_appointment.php?id=<?= $appointment['id'] ?>" 
                                               class="btn btn-sm btn-primary action-btn mb-1" 
                                               title="Edit Appointment">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            
                                            <!-- Status Dropdown -->
                                            <div class="dropdown d-inline-block mb-1">
                                                <button class="btn btn-sm btn-warning action-btn dropdown-toggle" 
                                                        type="button" 
                                                        id="statusDropdown<?= $appointment['id'] ?>" 
                                                        data-bs-toggle="dropdown" 
                                                        aria-expanded="false"
                                                        title="Change Status">
                                                    <i class="fas fa-exchange-alt"></i>
                                                </button>
                                                <ul class="dropdown-menu" aria-labelledby="statusDropdown<?= $appointment['id'] ?>">
                                                    <li>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                                            <input type="hidden" name="new_status" value="pending">
                                                            <button type="submit" name="change_status" class="dropdown-item">
                                                                <i class="fas fa-clock text-warning me-2"></i>Set to Pending
                                                            </button>
                                                        </form>
                                                    </li>
                                                    <li>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                                            <input type="hidden" name="new_status" value="confirmed">
                                                            <button type="submit" name="change_status" class="dropdown-item">
                                                                <i class="fas fa-check-circle text-success me-2"></i>Confirm
                                                            </button>
                                                        </form>
                                                    </li>
                                                    <li>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                                            <input type="hidden" name="new_status" value="completed">
                                                            <button type="submit" name="change_status" class="dropdown-item">
                                                                <i class="fas fa-check-double text-primary me-2"></i>Mark as Completed
                                                            </button>
                                                        </form>
                                                    </li>
                                                    <li>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                                            <input type="hidden" name="new_status" value="cancelled">
                                                            <button type="submit" name="change_status" class="dropdown-item">
                                                                <i class="fas fa-times-circle text-danger me-2"></i>Cancel
                                                            </button>
                                                        </form>
                                                    </li>
                                                </ul>
                                            </div>
                                            
                                            <!-- Delete Button -->
                                            <a href="#" 
                                               onclick="confirmDelete(<?= $appointment['id'] ?>)" 
                                               class="btn btn-sm btn-danger action-btn mb-1" 
                                               title="Delete Appointment">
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
            $('#appointmentsTable').DataTable({
                responsive: true,
                order: [[4, 'desc']], // Default sort by appointment date
                columnDefs: [
                    { orderable: false, targets: [6] }, // Disable sorting for actions column
                    { responsivePriority: 1, targets: 0 }, // ID column
                    { responsivePriority: 2, targets: 1 }, // Patient column
                    { responsivePriority: 3, targets: 4 }, // Date column
                    { responsivePriority: 4, targets: 5 }, // Status column
                    { responsivePriority: 5, targets: 6 }, // Actions column
                    { responsivePriority: 6, targets: 2 }, // Doctor column
                    { responsivePriority: 7, targets: 3 }  // Service column
                ],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search appointments...",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ appointments",
                    infoEmpty: "No appointments found",
                    zeroRecords: "No matching appointments found"
                }
            });
        });
        
        // Confirm before deleting
        function confirmDelete(id) {
            Swal.fire({
                title: 'Delete Appointment?',
                text: "This will permanently delete the appointment record!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `appointment_admin.php?delete_id=${id}`;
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
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, Logout'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'logout.php';
                }
            });
        }
    </script>
</body>
</html>