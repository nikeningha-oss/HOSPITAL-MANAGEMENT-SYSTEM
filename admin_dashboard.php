<?php
session_start();
include 'db.php'; // Include your database connection file



// Ensure the user is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_register.php");
    exit();
}

// Initialize variables
$total_users = 0;
$total_appointments = 0;
$pending_appointments = 0;

try {
    // Fetch total number of users
    $stmt = $pdo->query("SELECT COUNT(*) FROM admins");
    $total_users = $stmt->fetchColumn();

    // Fetch total number of appointments
    $stmt = $pdo->query("SELECT COUNT(*) FROM appointments");
    $total_appointments = $stmt->fetchColumn();

    // Fetch number of pending appointments
    $stmt = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending'");
    $pending_appointments = $stmt->fetchColumn();
} catch (Exception $e) {
    $error_message = "Error fetching data: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - MediCare Hospital</title>
    <!-- Bootstrap CSS -->
    <link href="bootstrap.min.css" rel="stylesheet">
    <link href="bootstrap.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="all.css" rel="stylesheet">
    <link href="all.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- SweetAlert2 -->
    <script src="sweetalert2@11"></script>

    <style>
        :root {
            --primary-color: #0d6efd;
            --hospital-blue: #1a8cff;
            --hospital-teal: #20c997;
            --hospital-green: #198754;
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
            transition: all 0.3s;
        }

        .sidebar-brand {
            padding: 1.5rem;
            color: white;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 1rem 2rem;
            margin: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .nav-link:hover, .nav-link.active {
            background: var(--hospital-teal);
            color: white;
            text-decoration: none;
        }

        .content {
            margin-left: 280px;
            padding: 2rem;
            transition: all 0.3s;
        }
        
        .hospital-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 1.5rem;
            transition: transform 0.3s;
        }
        
        .hospital-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--hospital-blue);
        }
        
        .card-header {
            background-color: white;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            font-weight: 600;
            padding: 1rem 1.5rem;
            border-radius: 10px 10px 0 0 !important;
        }
        
        .bg-warning {
            background-color: #fff3cd !important;
        }
    </style>
</head>

<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <h2><i class="fas fa-hospital me-2"></i>MediCare</h2>
        </div>
        <nav class="nav flex-column mt-4">
            <a class="nav-link active" href="admin_dashboard.php">
                <i class="fas fa-tachometer-alt me-3"></i>Dashboard
            </a>
            <a class="nav-link" href="staff_management.php">
                <i class="fas fa-user-nurse me-3"></i>Staff Management
            </a>
            <a class="nav-link" href="appointment_admin.php">
                <i class="fas fa-calendar-check me-3"></i>Appointments
            </a>
            <a class="nav-link" href="patient_record.php">
                <i class="fas fa-file-medical me-3"></i>Patient Records
            </a>
            <a class="nav-link" href="#" onclick="confirmLogout()">
                <i class="fas fa-sign-out-alt me-3"></i>Logout
            </a>
        </nav>
    </div>
    
    <!-- Main Content -->
    <div class="content">
        <div class="container-fluid">
            <?php if (isset($login_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($login_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <!-- Stats Row -->
            <div class="row g-4">
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="hospital-card bg-white">
                        <div class="card-header">
                            <i class="fas fa-users me-2"></i>Total Staff
                        </div>
                        <div class="card-body text-center py-4">
                            <div class="stat-number"><?php echo htmlspecialchars($total_users); ?></div>
                            <p class="text-muted mb-0">Registered Medical Professionals</p>
                        </div>
                    </div>
                </div>
    
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="hospital-card bg-white">
                        <div class="card-header">
                            <i class="fas fa-calendar-alt me-2"></i>Appointments
                        </div>
                        <div class="card-body text-center py-4">
                            <div class="stat-number"><?php echo htmlspecialchars($total_appointments); ?></div>
                            <p class="text-muted mb-0">Scheduled Consultations</p>
                        </div>
                    </div>
                </div>
    
                <div class="col-12 col-md-6 col-xl-4">
                    <div class="hospital-card bg-white">
                        <div class="card-header bg-warning">
                            <i class="fas fa-exclamation-circle me-2"></i>Pending
                        </div>
                        <div class="card-body text-center py-4">
                            <div class="stat-number text-warning"><?php echo htmlspecialchars($pending_appointments); ?></div>
                            <p class="text-muted mb-0">Pending Approvals</p>
                        </div>
                    </div>
                </div>
            </div>
    
            <!-- Charts Section -->
            <div class="row mt-5">
                <div class="col-12">
                    <div class="hospital-card bg-white">
                        <div class="card-header">
                            <i class="fas fa-chart-line me-2"></i>Monthly Statistics
                        </div>
                        <div class="card-body">
                            <canvas id="appointmentChart" height="100"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src=min.js"></script>
    <script src="chart.js"></script>
        
    <!-- Bootstrap 5 JS -->
    <script src="bootstrap.min.js"></script>
    <script src="all.js"></script>
    
    <script>
        // Show login success message if exists
        <?php if (isset($login_message)): ?>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: 'Login Successful',
                text: '<?php echo addslashes($login_message); ?>',
                icon: 'success',
                confirmButtonColor: '#1a8cff',
                timer: 3000
            });
        });
        <?php endif; ?>
    
        // Logout Confirmation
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
    
        // Chart Initialization
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('appointmentChart').getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                    datasets: [{
                        label: 'Appointments',
                        data: [12, 19, 3, 5, 2, 3],
                        borderColor: '#1a8cff',
                        backgroundColor: 'rgba(26, 140, 255, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        title: {
                            display: true,
                            text: 'Monthly Appointment Trends'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>