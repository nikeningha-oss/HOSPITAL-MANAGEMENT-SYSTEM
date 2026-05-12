<?php
session_start();

// Check if the doctor is logged in
if (!isset($_SESSION['doctor_id'])) {
    header("Location: login.php");
    exit();
}

$doctor_id = $_SESSION['doctor_id'];

// Database connection with error handling
require_once 'db_config.php'; // Move DB credentials to separate file

try {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // Initialize search and pagination variables
    $search_query = isset($_POST['search']) ? trim($_POST['search']) : '';
    $page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
    $records_per_page = 10;
    $offset = ($page - 1) * $records_per_page;

    // Prepare base query and count query
    $base_query = "SELECT id, name, patient_code FROM patients WHERE (name LIKE ? OR patient_code LIKE ?)";
    $count_query = "SELECT COUNT(*) as total FROM patients WHERE (name LIKE ? OR patient_code LIKE ?)";
    
    // Add any additional filters if needed (e.g., only active patients)
    // $base_query .= " AND status = 'active'";
    // $count_query .= " AND status = 'active'";

    // Get total count for pagination
    $stmt_count = $conn->prepare($count_query);
    $search_param = '%' . $search_query . '%';
    $stmt_count->bind_param("ss", $search_param, $search_param);
    $stmt_count->execute();
    $total_result = $stmt_count->get_result();
    $total_rows = $total_result->fetch_assoc()['total'];
    $total_pages = ceil($total_rows / $records_per_page);
    $stmt_count->close();

    // Fetch patients with pagination
    $stmt = $conn->prepare("$base_query ORDER BY name LIMIT ? OFFSET ?");
    $stmt->bind_param("ssii", $search_param, $search_param, $records_per_page, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    $patients = $result->fetch_all(MYSQLI_ASSOC);

    $stmt->close();
    $conn->close();

} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    die("An error occurred. Please try again later.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patients List | Medical System</title>
        <!-- Bootstrap CSS -->
        <link href="bootstrap.min.css" rel="stylesheet">
    <link href="bootstrap.css" rel="stylesheet">
<!--font awesome-->
<link href="all.css" rel="stylesheet">
    <link href="all.min.css" rel="stylesheet">>

    <!-- Custom CSS -->
    <style>
        .patient-card {
            transition: transform 0.2s;
        }
        .patient-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .search-container {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .pagination .page-item.active .page-link {
            background-color: #0d6efd;
            border-color: #0d6efd;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav id="sidebar" class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active text-white" href="#">
                                <i class="fas fa-home me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="patients.php">
                                <i class="fas fa-users me-2"></i>Patients
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="appointments.php">
                                <i class="fas fa-calendar-check me-2"></i>Appointments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-white" href="prescriptions.php">
                                <i class="fas fa-prescription-bottle me-2"></i>Prescriptions
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link text-white" href="logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Patients List</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="add_patient.php" class="btn btn-success">
                            <i class="fas fa-plus me-1"></i> Add New Patient
                        </a>
                    </div>
                </div>

                <!-- Search Form -->
                <div class="search-container mb-4">
                    <form method="POST" class="row g-3">
                        <div class="col-md-8">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" class="form-control form-control-lg" name="search" 
                                       placeholder="Search by name or patient code" 
                                       value="<?php echo htmlspecialchars($search_query); ?>">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-lg w-100">
                                <i class="fas fa-search me-1"></i> Search
                            </button>
                        </div>
                        <div class="col-md-2">
                            <a href="patients.php" class="btn btn-outline-secondary btn-lg w-100">
                                <i class="fas fa-sync me-1"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Results Count -->
                <div class="alert alert-info">
                    Found <?php echo number_format($total_rows); ?> patient(s)
                </div>

                <!-- Patients List -->
                <?php if (!empty($patients)): ?>
                    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                        <?php foreach ($patients as $patient): ?>
                            <div class="col">
                                <div class="card patient-card h-100">
                                    <div class="card-header bg-primary text-white">
                                        <h5 class="card-title mb-0">
                                            <?php echo htmlspecialchars($patient['name']); ?>
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <p class="card-text">
                                            <strong>ID:</strong> <?php echo htmlspecialchars($patient['patient_code']); ?>
                                        </p>
                                        <!-- Add more patient info here if needed -->
                                    </div>
                                    <div class="card-footer bg-transparent">
                                        <div class="d-flex justify-content-between">
                                            <a href="view_patient_details.php?id=<?php echo $patient['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye me-1"></i> View
                                            </a>
                                            <a href="edit_patient.php?id=<?php echo $patient['id']; ?>" 
                                               class="btn btn-sm btn-outline-secondary">
                                                <i class="fas fa-edit me-1"></i> Edit
                                            </a>
                                            <a href="patient_records.php?id=<?php echo $patient['id']; ?>" 
                                               class="btn btn-sm btn-outline-info">
                                                <i class="fas fa-file-medical me-1"></i> Records
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Page navigation" class="mt-4">
                            <ul class="pagination justify-content-center">
                                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>" aria-label="Previous">
                                        <span aria-hidden="true">&laquo;</span>
                                    </a>
                                </li>
                                
                                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                                
                                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>" aria-label="Next">
                                        <span aria-hidden="true">&raquo;</span>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div class="alert alert-warning text-center py-4">
                        <i class="fas fa-user-slash fa-3x mb-3"></i>
                        <h4>No patients found</h4>
                        <p>Try adjusting your search or add a new patient</p>
                        <a href="add_patient.php" class="btn btn-primary mt-2">
                            <i class="fas fa-plus me-1"></i> Add Patient
                        </a>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
    <!-- Bootstrap 5 JS -->
    <script src="bootstrap.min.js"></script>
        <!--awesome 6 JS-->
        <script src="all.js"></script>
    <script src="all.min.js"></script>
    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Add any custom JavaScript here
        document.addEventListener('DOMContentLoaded', function() {
            // Example: Confirm before deleting a patient
            const deleteButtons = document.querySelectorAll('.btn-delete');
            deleteButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('Are you sure you want to delete this patient?')) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>