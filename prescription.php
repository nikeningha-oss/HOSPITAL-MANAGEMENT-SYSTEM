<?php
session_start();

// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "medical_db";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle delete action before fetching data
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM prescriptions WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['message'] = "Prescription deleted successfully!";
        $_SESSION['message_type'] = "success";
    } else {
        $_SESSION['message'] = "Error deleting prescription: " . $stmt->error;
        $_SESSION['message_type'] = "danger";
    }
    header("Location: prescription.php");
    exit();
}

$prescription_id = isset($_GET['id']) ? $_GET['id'] : null;
$prescription = null;

// Fetch existing prescription data if editing
if ($prescription_id) {
    $stmt = $conn->prepare("SELECT patient_id, medication, dosage, date, instructions FROM prescriptions WHERE id = ?");
    $stmt->bind_param("i", $prescription_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $prescription = $result->fetch_assoc();
    } else {
        $_SESSION['message'] = "Prescription not found.";
        $_SESSION['message_type'] = "danger";
        header("Location: prescription.php");
        exit();
    }
}

// Fetch patients for the dropdown
$patients = [];
$stmt = $conn->prepare("SELECT id, name FROM patients ORDER BY name ASC");
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $patients[] = $row;
}

// Handle form submission for adding or updating a prescription
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_id = $_POST['patient_id'];
    $medication = trim($_POST['medication']);
    $dosage = trim($_POST['dosage']);
    $date = $_POST['date'];
    $instructions = trim($_POST['instructions']);

    // Enhanced validation
    $errors = [];
    if (empty($patient_id)) $errors[] = "Patient is required";
    if (empty($medication)) $errors[] = "Medication is required";
    if (empty($dosage)) $errors[] = "Dosage is required";
    if (empty($date)) $errors[] = "Date is required";
    if (!empty($date) && strtotime($date) > strtotime('+1 year')) $errors[] = "Date cannot be more than 1 year in the future";
    
    if (empty($errors)) {
        if ($prescription_id) {
            // Update prescription
            $stmt = $conn->prepare("UPDATE prescriptions SET patient_id = ?, medication = ?, dosage = ?, date = ?, instructions = ? WHERE id = ?");
            $stmt->bind_param("issssi", $patient_id, $medication, $dosage, $date, $instructions, $prescription_id);
        } else {
            // Insert new prescription
            $stmt = $conn->prepare("INSERT INTO prescriptions (patient_id, medication, dosage, date, instructions) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issss", $patient_id, $medication, $dosage, $date, $instructions);
        }

        if ($stmt->execute()) {
            $_SESSION['message'] = $prescription_id ? "Prescription updated successfully!" : "Prescription added successfully!";
            $_SESSION['message_type'] = "success";
            header("Location: prescription.php");
            exit();
        } else {
            $errors[] = "Database error: " . $conn->error;
        }
        $stmt->close();
    }
    
    if (!empty($errors)) {
        $_SESSION['message'] = implode("<br>", $errors);
        $_SESSION['message_type'] = "danger";
    }
}

// Fetch all prescriptions for display with pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Get total count for pagination
$total_stmt = $conn->prepare("SELECT COUNT(*) as total FROM prescriptions");
$total_stmt->execute();
$total_result = $total_stmt->get_result();
$total_rows = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $per_page);

// Fetch prescriptions with patient names
$prescriptions = [];
$stmt = $conn->prepare("SELECT p.id, p.medication, p.dosage, p.date, p.instructions, pa.name 
                       FROM prescriptions p 
                       JOIN patients pa ON p.patient_id = pa.id
                       ORDER BY p.date DESC, pa.name ASC
                       LIMIT ? OFFSET ?");
$stmt->bind_param("ii", $per_page, $offset);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $prescriptions[] = $row;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $prescription_id ? 'Edit Prescription' : 'Add Prescription'; ?> | MediCare</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2980b9;
            --accent-color: #e74c3c;
            --light-bg: #f8f9fa;
            --dark-bg: #343a40;
        }
        
        body {
            background-color: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .navbar-dark .navbar-brand {
            color: white;
            font-weight: 700;
        }
        
        .navbar-dark .navbar-nav .nav-link {
            color: rgba(255,255,255,0.9);
        }

        .navbar-dark .navbar-nav .nav-link:hover {
            color: rgba(255,255,255,1);
        }
        
        .container-main {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-top: 30px;
            margin-bottom: 30px;
        }
        
        .form-section {
            background-color: var(--light-bg);
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .table th {
            background-color: var(--primary-color);
            color: white;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .btn-danger {
            background-color: var(--accent-color);
            border-color: var(--accent-color);
        }
        
        .action-btns .btn {
            margin-right: 5px;
        }
        
        .search-box {
            margin-bottom: 20px;
        }
        
        .pagination .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .pagination .page-link {
            color: var(--primary-color);
        }
        
        @media (max-width: 768px) {
            .container-main {
                padding: 15px;
            }
        }
        
        .dropdown-menu {
            background-color: #3498db;
        }
        
        .dropdown-item {
            color: #fff;
        }
        
        .dropdown-item:hover {
            background-color: #2980b9;
            color: #fff;
        }
        
        .navbar .nav-item.active .nav-link {
            background-color: rgba(255,255,255,0.1);
            border-radius: 4px;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="#">
            <i class="fas fa-hospital me-2"></i>MediCare
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="doctor_dashboard.php"><i class="fas fa-tachometer-alt me-1"></i> Dashboard</a></li>
                <li class="nav-item"><a class="nav-link active" href="prescription.php"><i class="fas fa-prescription me-1"></i> Prescriptions</a></li>
                <li class="nav-item"><a class="nav-link" href="patients.php"><i class="fas fa-users me-1"></i> Patients</a></li>
            </ul>
            <ul class="navbar-nav ms-auto">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i> Doctor
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-1"></i> Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-1"></i> Logout</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container container-main">
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['message']; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['message']); unset($_SESSION['message_type']); ?>
    <?php endif; ?>

    <div class="form-section">
        <h2 class="text-center mb-4">
            <i class="fas fa-prescription-bottle me-2"></i>
            <?php echo $prescription_id ? 'Edit Prescription' : 'Add New Prescription'; ?>
        </h2>
        
        <form action="" method="POST" id="prescriptionForm">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="patient_id" class="form-label">Patient <span class="text-danger">*</span></label>
                    <select class="form-select" id="patient_id" name="patient_id" required>
                        <option value="">Select Patient</option>
                        <?php foreach ($patients as $patient): ?>
                            <option value="<?php echo htmlspecialchars($patient['id']); ?>" 
                                <?php echo ($prescription && $prescription['patient_id'] == $patient['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($patient['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-6">
                    <label for="date" class="form-label">Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="date" name="date" 
                           value="<?php echo $prescription ? htmlspecialchars($prescription['date']) : date('Y-m-d'); ?>" required>
                </div>
                
                <div class="col-md-6">
                    <label for="medication" class="form-label">Medication <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="medication" name="medication" 
                           value="<?php echo $prescription ? htmlspecialchars($prescription['medication']) : ''; ?>" required>
                </div>
                
                <div class="col-md-6">
                    <label for="dosage" class="form-label">Dosage <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="dosage" name="dosage" 
                           value="<?php echo $prescription ? htmlspecialchars($prescription['dosage']) : ''; ?>" required>
                </div>
                
                <div class="col-12">
                    <label for="instructions" class="form-label">Instructions</label>
                    <textarea class="form-control" id="instructions" name="instructions" rows="3"><?php 
                        echo $prescription ? htmlspecialchars($prescription['instructions']) : ''; 
                    ?></textarea>
                </div>
                
                <div class="col-12 text-center mt-3">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fas fa-save me-1"></i>
                        <?php echo $prescription_id ? 'Update Prescription' : 'Add Prescription'; ?>
                    </button>
                    <a href="prescription.php" class="btn btn-outline-secondary px-4">
                        <i class="fas fa-times me-1"></i> Cancel
                    </a>
                </div>
            </div>
        </form>
    </div>

    <div class="prescription-list">
        <h3 class="mb-4">
            <i class="fas fa-list me-2"></i> Prescription Records
        </h3>
        
        <div class="row mb-3">
            <div class="col-md-6">
                <form class="search-box">
                    <div class="input-group">
                        <input type="text" class="form-control" placeholder="Search prescriptions..." id="searchInput">
                        <button class="btn btn-outline-secondary" type="button" id="searchButton">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </form>
            </div>
            <div class="col-md-6 text-md-end">
                <a href="prescription_print.php" class="btn btn-outline-primary" target="_blank">
                    <i class="fas fa-print me-1"></i> Print List
                </a>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table table-striped table-hover table-bordered" id="prescriptionsTable">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Medication</th>
                        <th>Dosage</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($prescriptions) > 0): ?>
                        <?php foreach ($prescriptions as $index => $pres): ?>
                            <tr>
                                <td><?php echo $index + 1 + $offset; ?></td>
                                <td><?php echo htmlspecialchars($pres['name']); ?></td>
                                <td><?php echo htmlspecialchars($pres['medication']); ?></td>
                                <td><?php echo htmlspecialchars($pres['dosage']); ?></td>
                                <td><?php echo date('M j, Y', strtotime($pres['date'])); ?></td>
                                <td class="action-btns">
                                    <a href="prescription.php?id=<?php echo $pres['id']; ?>" class="btn btn-sm btn-warning" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="prescription.php?delete_id=<?php echo $pres['id']; ?>" 
                                       class="btn btn-sm btn-danger" 
                                       title="Delete"
                                       onclick="return confirm('Are you sure you want to delete this prescription?');">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                    <a href="prescription_view.php?id=<?php echo $pres['id']; ?>" class="btn btn-sm btn-info" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-4">No prescriptions found. Add your first prescription above.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <?php if ($total_pages > 1): ?>
        <nav aria-label="Prescription pagination">
            <ul class="pagination justify-content-center">
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="prescription.php?page=<?php echo $page - 1; ?>" aria-label="Previous">
                        <span aria-hidden="true">&laquo;</span>
                    </a>
                </li>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                        <a class="page-link" href="prescription.php?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    </li>
                <?php endfor; ?>
                
                <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="prescription.php?page=<?php echo $page + 1; ?>" aria-label="Next">
                        <span aria-hidden="true">&raquo;</span>
                    </a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<!-- Footer -->
<footer class="bg-dark text-white py-4 mt-5">
    <div class="container">
        <div class="row">
            <div class="col-md-6">
                <h5><i class="fas fa-hospital me-2"></i> MediCare</h5>
                <p class="mb-0">Comprehensive healthcare management system for doctors and patients.</p>
            </div>
            <div class="col-md-3">
                <h5>Quick Links</h5>
                <ul class="list-unstyled">
                    <li><a href="doctor_dashboard.php" class="text-white">Dashboard</a></li>
                    <li><a href="prescription.php" class="text-white">Prescriptions</a></li>
                    <li><a href="patients.php" class="text-white">Patients</a></li>
                </ul>
            </div>
            <div class="col-md-3">
                <h5>Contact</h5>
                <ul class="list-unstyled">
                    <li><i class="fas fa-envelope me-2"></i> support@medicare.com</li>
                    <li><i class="fas fa-phone me-2"></i> (123) 456-7890</li>
                </ul>
            </div>
        </div>
        <hr>
        <div class="text-center">
            <p class="mb-0">&copy; <?php echo date('Y'); ?> MediCare. All rights reserved.</p>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 JS Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<!-- Custom JS -->
<script>
    $(document).ready(function() {
        // Initialize DataTable
        $('#prescriptionsTable').DataTable({
            paging: false,
            searching: true,
            info: false,
            responsive: true
        });
        
        // Search functionality
        $('#searchButton').click(function() {
            const searchTerm = $('#searchInput').val().toLowerCase();
            $('#prescriptionsTable tbody tr').each(function() {
                const rowText = $(this).text().toLowerCase();
                $(this).toggle(rowText.includes(searchTerm));
            });
        });
        
        // Date validation
        $('#date').change(function() {
            const selectedDate = new Date($(this).val());
            const today = new Date();
            const oneYearLater = new Date();
            oneYearLater.setFullYear(today.getFullYear() + 1);
            
            if (selectedDate > oneYearLater) {
                alert('Date cannot be more than 1 year in the future');
                $(this).val('');
            }
        });
        
        // Auto-focus on first input
        $('form:first *:input[type!=hidden]:first').focus();
    });
</script>
</body>
</html>