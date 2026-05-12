<?php
session_start();
require 'db.php';

if (!isset($_SESSION['pharmacist_id'])) {
    header('Location: pharmacist_login.php');
    exit();
}

$pharmacistName = $_SESSION['first_name'] ?? 'Pharmacist';

try {
    $stmt = $pdo->prepare("
        SELECT p.*, 
               pt.name AS patient_name, 
               d.name AS doctor_name,
               i.quantity_in_stock
        FROM prescriptions p
        JOIN patients pt ON p.patient_id = pt.id
        JOIN doctors d ON p.doctor_id = d.id
        LEFT JOIN inventory i ON p.medication = i.medication_name
        WHERE p.status = 'Pending'
        ORDER BY p.date_submitted ASC
    ");
    $stmt->execute();
    $prescriptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediCare | Process Prescriptions</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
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
        
        .stock-low {
            color: #dc3545;
            font-weight: bold;
        }
        
        .stock-ok {
            color: #28a745;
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
            <a class="nav-link" href="pharmacist_dashboard.php">
                <i class="fas fa-tachometer-alt me-3"></i>Dashboard
            </a>
            <a class="nav-link" href="view_patients.php">
                <i class="fas fa-user-injured me-3"></i>Patients
            </a>
            <a class="nav-link" href="manage_inventory.php">
                <i class="fas fa-pills me-3"></i>Inventory
            </a>
            <a class="nav-link active" href="process_prescription.php">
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
                <h2><i class="fas fa-prescription-bottle-alt me-2"></i>Process Prescriptions</h2>
                <p class="lead">Welcome, <strong><?= htmlspecialchars($pharmacistName) ?></strong>! Here are the pending prescriptions.</p>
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
                    <i class="fas fa-prescription me-2"></i>Pending Prescriptions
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
                                    <th>Submitted</th>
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
                                            <span class="stock-ok"><?= $prescription['quantity_in_stock'] ?> in stock</span>
                                        <?php else: ?>
                                            <span class="stock-low">Out of stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('M j, Y g:i a', strtotime($prescription['date_submitted'])) ?></td>
                                    <td>
                                        <div class="d-flex">
                                            <a href="view_prescription.php?id=<?= $prescription['id'] ?>" 
                                               class="btn btn-sm btn-info action-btn" 
                                               title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <form method="POST" action="process_prescription_action.php" class="d-inline">
                                                <input type="hidden" name="prescription_id" value="<?= $prescription['id'] ?>">
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" 
                                                        class="btn btn-sm btn-success action-btn" 
                                                        title="Approve"
                                                        <?= $prescription['quantity_in_stock'] <= 0 ? 'disabled' : '' ?>>
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </form>
                                            <form method="POST" action="process_prescription_action.php" class="d-inline">
                                                <input type="hidden" name="prescription_id" value="<?= $prescription['id'] ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <button type="submit" 
                                                        class="btn btn-sm btn-danger action-btn" 
                                                        title="Reject">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($prescriptions)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center">No pending prescriptions found</td>
                                    </tr>
                                <?php endif; ?>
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
            $('#prescriptionsTable').DataTable({
                responsive: true,
                order: [[5, 'asc']] // Sort by submission date ascending
            });
        });
        
        // Confirm before rejecting prescription
        function confirmReject(form) {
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
                    form.submit();
                }
            });
            return false;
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