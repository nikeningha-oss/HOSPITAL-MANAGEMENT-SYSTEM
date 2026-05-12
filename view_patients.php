<?php
session_start();
if (!isset($_SESSION['pharmacist_id'])) {
    header('Location: pharmacist_login.php');
    exit();
}

// Database connection
require_once 'db.php';

try {
    // Use the existing PDO connection
    // $pdo is assumed to be defined in db.php
    // No need to create a new PDO connection here

    // Get search term if it exists
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    
    // Pagination setup
    $results_per_page = 10;
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $offset = ($page - 1) * $results_per_page;

    // Base query
    $query = "SELECT p.id, p.name, p.patient_code, COUNT(r.id) as prescription_count 
              FROM patients p
              LEFT JOIN prescriptions r ON p.id = r.patient_id";

    // Add search condition if it exists
    if (!empty($search)) {
        $query .= " WHERE p.name LIKE :search OR p.patient_code LIKE :search";
    }

    $query .= " GROUP BY p.id ORDER BY p.name ASC LIMIT :limit OFFSET :offset";

    // Prepare and execute query
    $stmt = $pdo->prepare($query);
    
    if (!empty($search)) {
        $search_term = "%$search%";
        $stmt->bindParam(':search', $search_term, PDO::PARAM_STR);
    }
    
    $stmt->bindParam(':limit', $results_per_page, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get total count for pagination
    $count_query = "SELECT COUNT(*) as total FROM patients";
    if (!empty($search)) {
        $count_query .= " WHERE name LIKE :search OR patient_code LIKE :search";
    }
    
    $count_stmt = $pdo->prepare($count_query);
    if (!empty($search)) {
        $count_stmt->bindParam(':search', $search_term, PDO::PARAM_STR);
    }
    $count_stmt->execute();
    $total_patients = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_patients / $results_per_page);

} catch(PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $error_message = "Error retrieving patient data";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Management | MediCare</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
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
        
        .search-box {
            max-width: 400px;
        }
        
        .search-box .form-control {
            border-radius: 50px;
            padding-left: 2.5rem;
        }
        
        .search-box i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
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
            <a class="nav-link" href="pharmacist_dashboard.php">
                <i class="fas fa-tachometer-alt me-3"></i>Dashboard
            </a>
            <a class="nav-link active" href="view_patients.php">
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
            <a class="nav-link" href="logout.php">
                <i class="fas fa-sign-out-alt me-3"></i>Logout
            </a>
        </nav>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <div class="welcome-header">
                <h2><i class="fas fa-user-injured me-2"></i>Patient Management</h2>
                <p class="lead">Welcome back! Manage your patient records below.</p>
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
            
            <!-- Search and Add Patient -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <form method="GET" class="search-box position-relative">
                        <i class="fas fa-search"></i>
                        <input type="text" class="form-control" name="search" placeholder="Search patients by name or ID..." 
                               value="<?= htmlspecialchars($search) ?>">
                    </form>
                </div>
                <div class="col-md-4 text-end">
                    <a href="add_patient.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i> Add New Patient
                    </a>
                </div>
            </div>
            
            <!-- Patients Card -->
            <div class="dashboard-card">
                <div class="card-header">
                    <i class="fas fa-users me-2"></i>Patient Records
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="patientsTable" class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Patient ID</th>
                                    <th>Name</th>
                                    <th>Prescriptions</th>
                                    <th>Last Visit</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($patients)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4">No patients found</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($patients as $patient): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($patient['patient_code']) ?></td>
                                        <td><?= htmlspecialchars($patient['name']) ?></td>
                                        <td>
                                            <span class="badge bg-primary rounded-pill">
                                                <?= htmlspecialchars($patient['prescription_count']) ?>
                                            </span>
                                        </td>
                                        <td>2023-06-15</td> <!-- This should come from your database -->
                                        <td>
                                            <span class="badge bg-success">Active</span>
                                        </td>
                                        <td>
                                            <div class="d-flex">
                                                <a href="patient_details.php?id=<?= $patient['id'] ?>" 
                                                   class="btn btn-sm btn-outline-primary me-2" 
                                                   title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="patient_prescriptions.php?id=<?= $patient['id'] ?>" 
                                                   class="btn btn-sm btn-outline-info me-2" 
                                                   title="View Prescriptions">
                                                    <i class="fas fa-prescription-bottle-alt"></i>
                                                </a>
                                                <a href="edit_patient.php?id=<?= $patient['id'] ?>" 
                                                   class="btn btn-sm btn-outline-secondary" 
                                                   title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Page navigation" class="mt-4">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" 
                                       aria-label="Previous">
                                        <span aria-hidden="true">&laquo;</span>
                                    </a>
                                </li>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                
                                <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" 
                                       aria-label="Next">
                                        <span aria-hidden="true">&raquo;</span>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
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
                paging: false, // We're using our own pagination
                searching: false, // We're using our own search
                info: false
            });
        });
        
        // Confirm before deleting patient
        function confirmDelete(patientId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'delete_patient.php?id=' + patientId;
                }
            });
        }
    </script>
</body>
</html>