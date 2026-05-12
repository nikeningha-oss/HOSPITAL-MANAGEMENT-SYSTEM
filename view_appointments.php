<?php
session_start();
if (!isset($_SESSION['receptionist_id'])) {
    header("Location: receptionist_login.php");
    exit();
}

include 'db.php';

// Initialize variables
$appointments = []; // Initialize as empty array
$error_message = '';

// Fetch appointments with additional details
try {
    $stmt = $pdo->prepare("
        SELECT a.id, u.name AS patient_name, u.telephone, a.appointment_date, a.time, a.status, 
               d.name AS doctor_name, a.reason, a.created_at
        FROM appointments a 
        JOIN users u ON a.patient_id = u.id 
        LEFT JOIN doctors d ON a.doctor_id = d.id
        WHERE u.role = 'patient'
        ORDER BY a.appointment_date DESC, a.time DESC
    ");
    $stmt->execute();
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error fetching appointments: " . $e->getMessage();
    error_log($error_message); // Log the error for debugging
}

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    try {
        $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
        $stmt->execute([$_POST['new_status'], $_POST['appointment_id']]);
        $_SESSION['success_message'] = "Appointment status updated successfully";
        header("Location: view_appointments.php");
        exit();
    } catch (PDOException $e) {
        $error_message = "Error updating status: " . $e->getMessage();
        error_log($error_message); // Log the error for debugging
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointment Management | MediCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a8cff;
            --secondary-color: #20c997;
            --sidebar-width: 250px;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-image: url('background.avif');
            margin-left: var(--sidebar-width);
        }
        
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(180deg, #1a237e, var(--primary-color));
            color: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        
        .sidebar-brand {
            padding: 1.5rem;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-nav {
            padding: 1rem 0;
        }
        
        .sidebar-link {
            color: rgba(255,255,255,0.8);
            padding: 0.75rem 1.5rem;
            display: flex;
            align-items: center;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .sidebar-link:hover, .sidebar-link.active {
            color: white;
            background-color: rgba(255,255,255,0.1);
        }
        
        .sidebar-link i {
            margin-right: 0.75rem;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            padding: 2rem;
        }
        
        .status-badge {
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 700;
            border-radius: 0.25rem;
        }
        
        .bg-scheduled { background-color: #17a2b8; }
        .bg-confirmed { background-color: #28a745; }
        .bg-cancelled { background-color: #dc3545; }
        .bg-completed { background-color: #6c757d; }
        
        .appointment-card {
            transition: all 0.3s;
            border-left: 4px solid var(--primary-color);
        }
        
        .appointment-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .action-btn {
            width: 30px;
            height: 30px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0 2px;
        }
        
        .search-container {
            position: relative;
            margin-bottom: 1.5rem;
        }
        
        .search-container i {
            position: absolute;
            left: 15px;
            top: 12px;
            color: #6c757d;
        }
        
        .search-input {
            padding-left: 40px;
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <h3><i class="fas fa-hospital me-2"></i>MediCare</h3>
            <p class="small mb-0">Receptionist Portal</p>
        </div>
        <nav class="sidebar-nav">
            <a href="receptionist_dashboard.php" class="sidebar-link">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="view_appointments.php" class="sidebar-link active">
                <i class="fas fa-calendar-check"></i> Appointments
            </a>
            <a href="schedule_appointment.php" class="sidebar-link">
                <i class="fas fa-plus-circle"></i> Schedule Appointment
            </a>
            <a href="login.php" class="sidebar-link">
                <i class="fas fa-user-plus"></i> Register Patient
            </a>
            <a href="manage_patient_record_recep.php" class="sidebar-link">
                <i class="fas fa-notes-medical"></i> Patient Records
            </a>
            <a href="report_generation.php" class="sidebar-link">
                <i class="fas fa-chart-bar"></i> Reports
            </a>
            <a href="notifications.php" class="sidebar-link">
                <i class="fas fa-bell"></i> Notifications
            </a>
            <a href="logout.php" class="sidebar-link">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-calendar-check me-2"></i>Appointment Management</h2>
                <a href="schedule_appointment.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>New Appointment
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
            
            <!-- Appointment Summary Cards -->
            <div class="row mb-4">
                <div class="col-md-3 mb-3">
                    <div class="card bg-primary text-white h-100">
                        <div class="card-body">
                            <h6 class="text-uppercase">Total Appointments</h6>
                            <h2 class="mb-0"><?= count($appointments) ?></h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card bg-success text-white h-100">
                        <div class="card-body">
                            <h6 class="text-uppercase">Confirmed</h6>
                            <h2 class="mb-0">
                                <?= count(array_filter($appointments, fn($a) => $a['status'] === 'confirmed')) ?>
                            </h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card bg-warning text-dark h-100">
                        <div class="card-body">
                            <h6 class="text-uppercase">Scheduled</h6>
                            <h2 class="mb-0">
                                <?= count(array_filter($appointments, fn($a) => $a['status'] === 'scheduled')) ?>
                            </h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 mb-3">
                    <div class="card bg-danger text-white h-100">
                        <div class="card-body">
                            <h6 class="text-uppercase">Cancelled</h6>
                            <h2 class="mb-0">
                                <?= count(array_filter($appointments, fn($a) => $a['status'] === 'cancelled')) ?>
                            </h2>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Appointment Table -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">All Appointments</h5>
                    <div class="search-container" style="width: 300px;">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" class="form-control search-input" placeholder="Search appointments...">
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="appointmentsTable" class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Patient</th>
                                    <th>Contact</th>
                                    <th>Doctor</th>
                                    <th>Date & Time</th>
                                    <th>Reason</th>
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
                                            Created: <?= date('M j, Y', strtotime($appointment['created_at'])) ?>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($appointment['phone']) ?></td>
                                    <td><?= htmlspecialchars($appointment['doctor_name'] ?? 'Not assigned') ?></td>
                                    <td>
                                        <?= date('M j, Y', strtotime($appointment['appointment_date'])) ?>
                                        <div class="text-muted small">
                                            <?= date('h:i A', strtotime($appointment['time'])) ?>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($appointment['reason'] ?? 'N/A') ?></td>
                                    <td>
                                        <span class="status-badge bg-<?= $appointment['status'] ?>">
                                            <?= ucfirst($appointment['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex">
                                            <a href="view_appointment.php?id=<?= $appointment['id'] ?>" 
                                               class="btn btn-sm btn-info action-btn" 
                                               title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="edit_appointment.php?id=<?= $appointment['id'] ?>" 
                                               class="btn btn-sm btn-primary action-btn" 
                                               title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button class="btn btn-sm btn-warning action-btn dropdown-toggle" 
                                                    title="Change Status"
                                                    data-bs-toggle="dropdown">
                                                <i class="fas fa-exchange-alt"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li><h6 class="dropdown-header">Change Status</h6></li>
                                                <li>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                                        <button type="submit" name="update_status" value="scheduled" 
                                                                class="dropdown-item <?= $appointment['status'] === 'scheduled' ? 'active' : '' ?>">
                                                            Scheduled
                                                        </button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                                        <button type="submit" name="update_status" value="confirmed" 
                                                                class="dropdown-item <?= $appointment['status'] === 'confirmed' ? 'active' : '' ?>">
                                                            Confirmed
                                                        </button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                                        <button type="submit" name="update_status" value="cancelled" 
                                                                class="dropdown-item <?= $appointment['status'] === 'cancelled' ? 'active' : '' ?>">
                                                            Cancelled
                                                        </button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="appointment_id" value="<?= $appointment['id'] ?>">
                                                        <button type="submit" name="update_status" value="completed" 
                                                                class="dropdown-item <?= $appointment['status'] === 'completed' ? 'active' : '' ?>">
                                                            Completed
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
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
        $(document).ready(function() {
            // Initialize DataTable
            $('#appointmentsTable').DataTable({
                responsive: true,
                order: [[4, 'desc']], // Default sort by appointment date
                columnDefs: [
                    { orderable: false, targets: [7] }, // Disable sorting for actions column
                    { type: 'date', targets: 4 } // Proper sorting for date column
                ],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search appointments...",
                },
                initComplete: function() {
                    // Custom search input behavior
                    $('#searchInput').on('keyup', function() {
                        $('#appointmentsTable').DataTable().search(this.value).draw();
                    });
                }
            });
            
            // Confirm before cancelling appointment
            $(document).on('submit', 'form[data-confirm]', function(e) {
                e.preventDefault();
                const form = this;
                Swal.fire({
                    title: 'Are you sure?',
                    text: $(this).data('confirm'),
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes, proceed!'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });
    </script>
</body>
</html>