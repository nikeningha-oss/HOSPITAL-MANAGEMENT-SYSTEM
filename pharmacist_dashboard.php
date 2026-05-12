<?php
session_start();
require 'db.php'; // Include database connection

// Check if the pharmacist is logged in
if (!isset($_SESSION['pharmacist_id'])) {
    header('Location: pharmacist_login.php');
    exit();
}

// Get pharmacist details
$pharmacistName = $_SESSION['first_name'] ?? '';
$pharmacistId = $_SESSION['pharmacist_id'];

// Handle prescription processing
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_prescription'])) {
    $prescriptionId = $_POST['prescription_id'];
    $action = $_POST['action'];
    
    try {
        if ($action == 'process') {
            $stmt = $pdo->prepare("UPDATE prescriptions SET status = 'processed', pharmacist_id = ?, processed_at = NOW() WHERE id = ?");
            $stmt->execute([$pharmacistId, $prescriptionId]);
            $_SESSION['success_message'] = "Prescription processed successfully!";
        } elseif ($action == 'reject') {
            $stmt = $pdo->prepare("UPDATE prescriptions SET status = 'rejected', pharmacist_id = ?, processed_at = NOW() WHERE id = ?");
            $stmt->execute([$pharmacistId, $prescriptionId]);
            $_SESSION['success_message'] = "Prescription rejected successfully!";
        }
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Error processing prescription: " . $e->getMessage();
    }
    header("Location: pharmacist_dashboard.php");
    exit();
}

// Retrieve prescriptions
$stmt = $pdo->prepare("
    SELECT p.id, p.status, pa.name AS patient_name, d.name AS doctor_name, 
           p.medication, p.dosage, p.instructions, p.date_submitted,
           i.quantity_in_stock
    FROM prescriptions p
    JOIN patients pa ON p.patient_id = pa.id
    JOIN doctors d ON p.doctor_id = d.id
    LEFT JOIN inventory i ON p.medication = i.medication_name
    ORDER BY p.date_submitted DESC
");
$stmt->execute();
$prescriptions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediCare Pharmacist Dashboard</title>
    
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
            --light-bg: #f8f9fa;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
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
            background: var(--primary-teal);
            color: white;
            text-decoration: none;
        }
        
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            flex: 1;
            transition: all 0.3s;
        }
        
        .dashboard-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s;
            margin-bottom: 1.5rem;
            overflow: hidden;
        }
        
        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
        }
        
        .card-header {
            background-color: white;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            font-weight: 600;
            padding: 1rem 1.5rem;
            border-radius: 12px 12px 0 0 !important;
        }
        
        .badge-pending {
            background-color: #ffc107;
            color: #000;
        }
        
        .badge-processed {
            background-color: #28a745;
        }
        
        .badge-rejected {
            background-color: #dc3545;
        }
        
        .action-btn {
            width: 30px;
            height: 30px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin: 0 3px;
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
            <h3><i class="fas fa-hospital me-2"></i>MediCare Pharmacy</h3>
        </div>
        <nav class="nav flex-column mt-4">
            <a class="nav-link active" href="pharmacist_dashboard.php">
                <i class="fas fa-tachometer-alt me-3"></i>Dashboard
            </a>
            <a class="nav-link" href="view_patients.php">
                <i class="fas fa-user-injured me-3"></i>Patients
            </a>
            <a class="nav-link" href="manage_inventory.php">
                <i class="fas fa-pills me-3"></i>Inventory
            </a>
            <a class="nav-link" href="process_prescription.php">
                <i class="fas fa-prescription me-3"></i>Prescriptions
            </a>
            <a class="nav-link" href="patient_counseling.php">
                <i class="fas fa-comments me-3"></i>Counseling
            </a>
            <a class="nav-link" href="medication_reconciliation.php">
                <i class="fas fa-check-circle me-3"></i>Reconciliation
            </a>
            <a class="nav-link" href="education_resources.php">
                <i class="fas fa-book-open me-3"></i>Resources
            </a>
            <a class="nav-link" href="report.php">
                <i class="fas fa-chart-line me-3"></i>Reports
            </a>
            <a class="nav-link" href="#" onclick="confirmLogout()">
                <i class="fas fa-sign-out-alt me-3"></i>Logout
            </a>
        </nav>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <div class="welcome-header">
                <h2><i class="fas fa-prescription-bottle-alt me-2"></i>Pharmacist Dashboard</h2>
                <p class="lead">Welcome back, <strong><?= htmlspecialchars($pharmacistName) ?></strong>!</p>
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
            
            <!-- Prescriptions Card -->
            <div class="dashboard-card">
                <div class="card-header">
                    <i class="fas fa-prescription me-2"></i>Recent Prescriptions
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="prescriptionsTable" class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Doctor</th>
                                    <th>Medication</th>
                                    <th>Dosage</th>
                                    <th>Stock</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($prescriptions as $prescription): ?>
                                <tr>
                                    <td><?= htmlspecialchars($prescription['patient_name']) ?></td>
                                    <td>Dr. <?= htmlspecialchars($prescription['doctor_name']) ?></td>
                                    <td><?= htmlspecialchars($prescription['medication']) ?></td>
                                    <td><?= htmlspecialchars($prescription['dosage']) ?></td>
                                    <td>
                                        <?php if ($prescription['quantity_in_stock'] > 0): ?>
                                            <span class="badge bg-success"><?= $prescription['quantity_in_stock'] ?> in stock</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Out of stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?= $prescription['status'] ?>">
                                            <?= ucfirst($prescription['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= date('M j, Y', strtotime($prescription['date_submitted'])) ?></td>
                                    <td>
                                        <div class="d-flex">
                                            <a href="view_prescription.php?id=<?= $prescription['id'] ?>" 
                                               class="btn btn-sm btn-info action-btn" 
                                               title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <?php if ($prescription['status'] == 'pending'): ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="prescription_id" value="<?= $prescription['id'] ?>">
                                                    <input type="hidden" name="action" value="process">
                                                    <button type="submit" name="process_prescription" 
                                                            class="btn btn-sm btn-success action-btn" 
                                                            title="Process">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                </form>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="prescription_id" value="<?= $prescription['id'] ?>">
                                                    <input type="hidden" name="action" value="reject">
                                                    <button type="submit" name="process_prescription" 
                                                            class="btn btn-sm btn-danger action-btn" 
                                                            title="Reject">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <!-- Quick Stats Row -->
            <div class="row">
                <div class="col-md-4">
                    <div class="dashboard-card bg-primary text-white">
                        <div class="card-body">
                            <h5><i class="fas fa-prescription me-2"></i>Pending Prescriptions</h5>
                            <h3><?= count(array_filter($prescriptions, fn($p) => $p['status'] == 'pending')) ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="dashboard-card bg-success text-white">
                        <div class="card-body">
                            <h5><i class="fas fa-check-circle me-2"></i>Processed Today</h5>
                            <h3><?= count(array_filter($prescriptions, fn($p) => $p['status'] == 'processed' && date('Y-m-d', strtotime($p['date_submitted'])) == date('Y-m-d'))) ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="dashboard-card bg-warning text-dark">
                        <div class="card-body">
                            <h5><i class="fas fa-exclamation-triangle me-2"></i>Low Stock Items</h5>
                            <h3>5</h3> <!-- This would come from your inventory query -->
                        </div>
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
            $('#prescriptionsTable').DataTable({
                responsive: true,
                order: [[6, 'desc']] // Sort by date descending
            });
        });
        
        // Confirm before rejecting prescription
        function confirmReject(prescriptionId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You're about to reject this prescription.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, reject it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('rejectForm-' + prescriptionId).submit();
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
    </script>
</body>
</html>