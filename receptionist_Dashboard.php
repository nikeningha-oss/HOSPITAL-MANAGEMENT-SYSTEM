<?php
session_start();

// Check if receptionist is logged in (remove mock session in production)
if (!isset($_SESSION['receptionist_id'])) {
   header("Location: receptionist_login.php");
    exit();
}

// Include database connection
require 'db.php';

// Fetch stats for dashboard
try {
    // Get today's appointments count
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE DATE(appointment_date) = CURDATE()");
    $stmt->execute();
    $todayAppointments = $stmt->fetchColumn();

    // Get new patients this week
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
    $stmt->execute();
    $newPatients = $stmt->fetchColumn();

    // Get pending tasks
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = ? AND status = 'pending'");
    $stmt->execute([$_SESSION['receptionist_id']]);
    $pendingTasks = $stmt->fetchColumn();
} catch (PDOException $e) {
    // Handle error
    $error = "Error fetching dashboard data: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receptionist Dashboard - MediCare</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        :root {

            --primary-blue: #1a8cff;
            --primary-teal: #20c997;
            --dark-bg:rgb(34, 100, 145);
            --light-bg: #f8f9fa;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
            background-image: url('background.avif');
            background-size: cover;
            background-attachment: fixed;
            background-position: center;
            min-height: 100vh;
        }
        
        .sidebar {
            background: linear-gradient(180deg, #1a237e, var(--primary-blue));
            height: 100vh;
            width: 280px;
            position: fixed;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        
        .sidebar-brand {
            padding: 1.5rem;
            color: white;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.61);
        }
        
        .nav-link {
            color: rgb(255, 255, 255);
            padding: 1rem 2rem;
            margin: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .nav-link:hover, .nav-link.active {
            background: var(--primary-teal);
            color: white;
            text-decoration: none;
        }
        
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            transition: all 0.3s;
        }
        
        .dashboard-card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    transition: transform 0.3s;
    margin-bottom: 1.5rem;
    overflow: hidden;
    height: 100%;
    background-color: rgba(255, 255, 255, 0.95); /* Semi-opaque white */
    backdrop-filter: blur(5px); /* Adds a slight blur effect to content behind */
}

/* Card header background */
.card-header {
    background-color: rgba(255, 255, 255, 0.98); /* More opaque header */
    border-bottom: 1px solid rgba(0, 0, 0, 0.1);
    font-weight: 600;
    padding: 1rem 1.5rem;
    border-radius: 12px 12px 0 0 !important;
}

/* Add these color variations for different cards */
.card-primary {
    background-color: rgba(26, 140, 255, 0.1); /* Very light blue tint */
    border-left: 4px solid var(--primary-blue);
}

.card-success {
    background-color: rgba(32, 201, 151, 0.1); /* Very light teal tint */
    border-left: 4px solid var(--primary-teal);
}

.card-warning {
    background-color: rgba(255, 193, 7, 0.1); /* Very light yellow tint */
    border-left: 4px solid #ffc107;
}

.card-danger {
    background-color: rgba(220, 53, 69, 0.1); /* Very light red tint */
    border-left: 4px solid #dc3545;
}
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary-blue);
        }
        
        .dropdown-toggle {
            cursor: pointer;
        }
        
        .welcome-header {
            position: relative;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
        }
        
        .welcome-header::after {
            content: '';
            position: absolute;
            left: 0;
            bottom: 0;
            width: 100px;
            height: 3px;
            background: var(--primary-teal);
        }
        
        @media (max-width: 992px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>

<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <h3><i class="fas fa-hospital me-2"></i>MediCare</h3>
            <p class="mb-0">Receptionist Portal</p>
        </div>
        <nav class="nav flex-column mt-4">
            <a class="nav-link active" href="receptionist_dashboard.php">
                <i class="fas fa-tachometer-alt me-3"></i>Dashboard
            </a>
            <a class="nav-link" href="login.php">
                <i class="fas fa-search me-3"></i>Retrieve Patient Code
            </a>
            <a class="nav-link" href="schedule_appointment.php">
                <i class="fas fa-calendar-plus me-3"></i>Schedule Appointment
            </a>
            <a class="nav-link" href="manage_patient_record_recep.php">
                <i class="fas fa-notes-medical me-3"></i>Patient Records
            </a>
            <a class="nav-link" href="view_appointments.php">
                <i class="fas fa-list-alt me-3"></i>View Appointments
            </a>
            <a class="nav-link" href="register.php">
                <i class="fas fa-user-plus me-3"></i>Register Patient
            </a>
            <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            <div class="dropdown ms-3 mt-2">
                <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="fas fa-ellipsis-h me-3"></i>More Functions
                </a>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="report_generation.php"><i class="fas fa-file-alt me-2"></i>Reports</a></li>
                    <li><a class="dropdown-item" href="notifications.php"><i class="fas fa-bell me-2"></i>Notifications</a></li>
                    <li><a class="dropdown-item" href="feedback.php"><i class="fas fa-comment me-2"></i>Feedback</a></li>
                    <li><a class="dropdown-item" href="emergency_contacts.php"><i class="fas fa-phone-alt me-2"></i>Emergency</a></li>
                </ul>
            </div>
            <a class="nav-link" href="#" onclick="confirmLogout()">
                <i class="fas fa-sign-out-alt me-3"></i>Logout
            </a>
        </nav>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <div class="welcome-header">
                <h2><i class="fas fa-user-nurse me-2"></i>Receptionist Dashboard</h2>
                <p class="lead">Welcome back, <strong><?= htmlspecialchars($_SESSION['first_name'] ?? 'Receptionist') ?></strong>!</p>
            </div>
            
            <!-- Stats Row -->
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="dashboard-card">
                        <div class="card-body text-center py-4">
                            <i class="fas fa-calendar-day icon mb-3" style="color: var(--primary-blue); font-size: 2rem;"></i>
                            <div class="stat-number"><?= $todayAppointments ?? '0' ?></div>
                            <p class="text-muted mb-0">Today's Appointments</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="dashboard-card">
                        <div class="card-body text-center py-4">
                            <i class="fas fa-user-plus icon mb-3" style="color: var(--primary-teal); font-size: 2rem;"></i>
                            <div class="stat-number"><?= $newPatients ?? '0' ?></div>
                            <p class="text-muted mb-0">New Patients This Week</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="dashboard-card">
                        <div class="card-body text-center py-4">
                            <i class="fas fa-tasks icon mb-3" style="color: #ff6b6b; font-size: 2rem;"></i>
                            <div class="stat-number"><?= $pendingTasks ?? '0' ?></div>
                            <p class="text-muted mb-0">Pending Tasks</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <h4 class="mb-3"><i class="fas fa-bolt me-2"></i>Quick Actions</h4>
            <div class="row g-4">
                <div class="col-md-3 col-6">
                    <div class="dashboard-card">
                        <div class="card-body text-center py-4">
                            <i class="fas fa-search mb-3" style="font-size: 1.5rem; color: var(--primary-blue);"></i>
                            <h5>Retrieve Patient</h5>
                            <a href="login.php" class="btn btn-sm btn-primary mt-2">Go</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="dashboard-card">
                        <div class="card-body text-center py-4">
                            <i class="fas fa-calendar-plus mb-3" style="font-size: 1.5rem; color: var(--primary-teal);"></i>
                            <h5>Schedule Appointment</h5>
                            <a href="schedule_appointment.php" class="btn btn-sm btn-primary mt-2">Go</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="dashboard-card">
                        <div class="card-body text-center py-4">
                            <i class="fas fa-notes-medical mb-3" style="font-size: 1.5rem; color: #6f42c1;"></i>
                            <h5>Patient Records</h5>
                            <a href="manage_patient_record_recep.php" class="btn btn-sm btn-primary mt-2">Go</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="dashboard-card">
                        <div class="card-body text-center py-4">
                            <i class="fas fa-user-plus mb-3" style="font-size: 1.5rem; color: #fd7e14;"></i>
                            <h5>Register Patient</h5>
                            <a href="register.php" class="btn btn-sm btn-primary mt-2">Go</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Appointments -->
            <div class="dashboard-card mt-4">
                <div class="card-header">
                    <i class="fas fa-list-alt me-2"></i>Recent Appointments
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Doctor</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="5" class="text-center">Loading appointments...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-end">
                        <a href="view_appointments.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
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

        // Load recent appointments via AJAX
        $(document).ready(function() {
            $.ajax({
                url: 'get_recent_appointments.php',
                method: 'GET',
                success: function(response) {
                    $('table tbody').html(response);
                },
                error: function() {
                    Swal.fire({
                        title: 'Error',
                        text: 'Failed to load appointments',
                        icon: 'error'
                    });
                }
            });
        });
    </script>
</body>
</html>