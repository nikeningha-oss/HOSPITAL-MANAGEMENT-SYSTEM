<?php
session_start();

// Debugging output to check session variables
echo '<pre>';
print_r($_SESSION); // Check the contents of the session
echo '</pre>';

// Authentication - Only doctors can access this page
if (!isset($_SESSION['doctor_id'])) {
    header("Location: doctor_login.php");
    exit();
}

// Include database connection
require 'db.php'; // Assuming this contains your PDO connection

// Initialize variables
$doctor_id = $_SESSION['doctor_id'];

// Continue to check if doctor_id is correctly set
if (empty($doctor_id)) {
    $_SESSION['error_message'] = "Doctor ID is not set in session.";
    header("Location: doctor_login.php");
    exit();
}

$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$date_filter = $_GET['date'] ?? '';

// Base query for doctor's appointments
$query = "SELECT a.id, a.date, a.time, a.status, 
                 p.name as patient_name, p.telephone as patient_phone,
                 s.name as service_name
          FROM appointments a
          JOIN patients p ON a.patient_id = p.id
          JOIN services s ON a.service_id = s.id
          WHERE a.doctor_id = :doctor_id";

// Add conditions if filters exist
$conditions = [];
$params = [':doctor_id' => $doctor_id];

if (!empty($search)) {
    $conditions[] = "(p.name LIKE :search OR p.telephone LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($status_filter)) {
    $conditions[] = "a.status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($date_filter)) {
    $conditions[] = "DATE(a.date) = :date";
    $params[':date'] = $date_filter;
}

// Combine conditions
if (!empty($conditions)) {
    $query .= " AND " . implode(" AND ", $conditions);
}

// Add sorting
$query .= " ORDER BY a.date DESC, a.time DESC";

// Prepare and execute
try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['error_message'] = "Error fetching appointments: " . $e->getMessage();
    header("Location: doctor_dashboard.php");
    exit();
}

// Handle status change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_status'])) {
    $appointment_id = $_POST['appointment_id'];
    $new_status = $_POST['new_status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE appointments SET status = ? 
                              WHERE id = ? AND doctor_id = ?");
        $stmt->execute([$new_status, $appointment_id, $doctor_id]);
        
        $_SESSION['success_message'] = "Appointment status updated successfully";
        header("Location: doctor_appointments.php");
        exit();
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error updating appointment: " . $e->getMessage();
        header("Location: doctor_appointments.php");
        exit();
    }
}                                           
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments | MediCare</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --sidebar-width: 280px;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        
        .navbar {
            background-color: var(--secondary-color) !important;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .navbar-brand, .nav-link {
            color: white !important;
        }
        
        .nav-link:hover {
            color: var(--warning-color) !important;
        }
        
        .container-main {
            margin-top: 80px;
            margin-bottom: 30px;
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            border-radius: 10px 10px 0 0 !important;
        }
        
        .status-badge {
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 700;
            border-radius: 0.25rem;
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
        
        .patient-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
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
        
        .action-btn {
            width: 30px;
            height: 30px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0 2px;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="doctor_dashboard.php">
                <i class="fas fa-hospital me-2"></i>MediCare
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user-md me-2"></i>
                    Dr. <?= htmlspecialchars($_SESSION['doctor_name'] ?? '') ?>
                </span>
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container container-main">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-calendar-check me-2"></i>My Appointments</h2>
            <a href="add_appointment.php" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>New Appointment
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
        
        <!-- Filter Card -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-5">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" class="form-control" name="search" 
                                   placeholder="Search patients..." 
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">All Statuses</option>
                            <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="confirmed" <?= $status_filter === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                            <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                            <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="date" class="form-label">Date</label>
                        <input type="date" class="form-control" id="date" name="date" 
                               value="<?= htmlspecialchars($date_filter) ?>">
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-filter"></i>
                        </button>
                        <a href="doctor_appointments.php" class="btn btn-outline-secondary">
                            <i class="fas fa-sync"></i>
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
                                <th>Patient</th>
                                <th>Service</th>
                                <th>Date & Time</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $appointment): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="patient-avatar me-3">
                                            <?= strtoupper(substr($appointment['patient_name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <strong><?= htmlspecialchars($appointment['patient_name']) ?></strong>
                                            <div class="text-muted small">
                                                <i class="fas fa-phone me-1"></i>
                                                <?= htmlspecialchars($appointment['patient_phone']) ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($appointment['service_name']) ?></td>
                                <td>
                                    <?= date('M j, Y', strtotime($appointment['date'])) ?>
                                    <div class="text-muted small">
                                        <?= date('h:i A', strtotime($appointment['time'])) ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge status-<?= $appointment['status'] ?>">
                                        <?= ucfirst($appointment['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex">
                                        <!-- View Button -->
                                        <a href="view_appointment.php?id=<?= $appointment['id'] ?>" 
                                           class="btn btn-sm btn-info action-btn" 
                                           title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        
                                        <!-- Status Dropdown -->
                                        <div class="dropdown d-inline-block ms-2">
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
                                                            <i class="fas fa-check-double text-primary me-2"></i>Complete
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
                                           class="btn btn-sm btn-danger action-btn ms-2" 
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
                order: [[2, 'desc']], // Default sort by date
                columnDefs: [
                    { orderable: false, targets: [4] } // Disable sorting for actions column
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
                    window.location.href = `delete_appointment.php?id=${id}`;
                }
            });
        }
    </script>
</body>
</html>