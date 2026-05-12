<?php
session_start();

// Authentication - Only pharmacists can access this page
if (!isset($_SESSION['pharmacist_id'])) {
    header('Location: pharmacist_login.php');
    exit();
}

// Include database connection
require 'db.php';

// Fetch recent counseling sessions
try {
    $stmt = $pdo->prepare("SELECT c.*, p.name as patient_name 
                          FROM counseling_sessions c
                          JOIN patients p ON c.patient_id = p.id
                          ORDER BY c.session_date DESC 
                          LIMIT 5");
    $stmt->execute();
    $recent_sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error fetching counseling sessions: " . $e->getMessage();
}

// Handle form submission for new counseling session
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_session'])) {
    $patient_id = $_POST['patient_id'];
    $notes = $_POST['notes'];
    $medications = $_POST['medications'];
    $follow_up = $_POST['follow_up'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO counseling_sessions 
                              (patient_id, pharmacist_id, notes, medications, follow_up_date, session_date)
                              VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$patient_id, $_SESSION['pharmacist_id'], $notes, $medications, $follow_up]);
        
        $_SESSION['success_message'] = "Counseling session added successfully!";
        header("Location: patient_counseling.php");
        exit();
    } catch (PDOException $e) {
        $error_message = "Error adding counseling session: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Counseling | MediCare</title>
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
            --accent-color: #e74c3c;
            --light-bg: #f8f9fa;
            --dark-bg: #343a40;
            --sidebar-width: 280px;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
            padding: 0;
        }
        
        .sidebar {
            background-color: var(--secondary-color);
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            padding: 20px 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
            transition: transform 0.3s;
        }
        
        .sidebar-brand {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
            text-align: center;
        }
        
        .sidebar-nav {
            list-style: none;
            padding: 0;
        }
        
        .sidebar-nav a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 12px 20px;
            transition: all 0.3s;
        }
        
        .sidebar-nav a:hover,
        .sidebar-nav a.active {
            color: white;
            background-color: rgba(255,255,255,0.1);
        }
        
        .sidebar-nav i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 30px;
            flex: 1;
            transition: margin-left 0.3s;
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            border-radius: 10px 10px 0 0 !important;
            padding: 15px 20px;
        }
        
        .session-card {
            border-left: 4px solid var(--primary-color);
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
            margin-right: 15px;
        }
        
        footer {
            background-color: var(--secondary-color);
            color: white;
            text-align: center;
            padding: 15px;
            margin-top: auto;
        }
        
        .footer-icons a {
            color: white;
            margin: 0 10px;
            font-size: 1.2rem;
            transition: color 0.3s;
        }
        
        .footer-icons a:hover {
            color: var(--primary-color);
        }
        
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <h4><i class="fas fa-hospital me-2"></i>MediCare</h4>
            <small class="text-muted">Pharmacy Panel</small>
        </div>
        
        <ul class="sidebar-nav">
            <li>
                <a href="pharmacist_dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="view_patients.php">
                    <i class="fas fa-user-injured"></i> View Patients
                </a>
            </li>
            <li>
                <a href="manage_inventory.php">
                    <i class="fas fa-pills"></i> Manage Inventory
                </a>
            </li>
            <li>
                <a href="process_prescription.php">
                    <i class="fas fa-prescription"></i> Process Prescriptions
                </a>
            </li>
            <li>
                <a href="patient_counseling.php" class="active">
                    <i class="fas fa-comment-medical"></i> Patient Counseling
                </a>
            </li>
            <li>
                <a href="medication_reconciliation.php">
                    <i class="fas fa-clipboard-check"></i> Medication Reconciliation
                </a>
            </li>
            <li>
                <a href="education_resources.php">
                    <i class="fas fa-book-medical"></i> Education Resources
                </a>
            </li>
            <li>
                <a href="report.php">
                    <i class="fas fa-chart-bar"></i> Reports
                </a>
            </li>
            <li>
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-comment-medical me-2"></i>Patient Counseling</h2>
                <button class="btn btn-primary d-lg-none" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
            
            <!-- Display messages -->
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= htmlspecialchars($_SESSION['success_message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= htmlspecialchars($error_message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Counseling Information Card -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>About Patient Counseling</h5>
                </div>
                <div class="card-body">
                    <p>Patient counseling is an essential part of medication management. It involves providing patients with comprehensive information about their medications and addressing any concerns they may have.</p>
                    
                    <h6 class="mt-4"><i class="fas fa-check-circle text-success me-2"></i>Key components of effective patient counseling:</h6>
                    <ul class="list-group list-group-flush mb-3">
                        <li class="list-group-item">
                            <strong>Understanding Medication:</strong> Explain the purpose, dosage, administration, and potential side effects of medications.
                        </li>
                        <li class="list-group-item">
                            <strong>Addressing Concerns:</strong> Encourage patients to ask questions and express any worries regarding their treatment.
                        </li>
                        <li class="list-group-item">
                            <strong>Providing Resources:</strong> Offer written materials or digital resources for further information.
                        </li>
                        <li class="list-group-item">
                            <strong>Encouraging Adherence:</strong> Discuss the importance of following the prescribed treatment plan.
                        </li>
                        <li class="list-group-item">
                            <strong>Documentation:</strong> Record counseling sessions for future reference and follow-up.
                        </li>
                    </ul>
                    
                    <div class="alert alert-info mt-3">
                        <i class="fas fa-lightbulb me-2"></i>Remember to use clear, non-technical language and verify patient understanding through teach-back methods.
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- Add New Counseling Session -->
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Add New Counseling Session</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="patient_id" class="form-label">Patient</label>
                                    <select class="form-select" id="patient_id" name="patient_id" required>
                                        <option value="">Select Patient</option>
                                        <?php
                                        try {
                                            $stmt = $pdo->query("SELECT id, name FROM patients ORDER BY name");
                                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                                echo "<option value='" . htmlspecialchars($row['id']) . "'>" . htmlspecialchars($row['name']) . "</option>";
                                            }
                                        } catch (PDOException $e) {
                                            echo "<option value=''>Error loading patients</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="medications" class="form-label">Medications Discussed</label>
                                    <textarea class="form-control" id="medications" name="medications" rows="2" required></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="notes" class="form-label">Counseling Notes</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="4" required></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="follow_up" class="form-label">Follow-up Date</label>
                                    <input type="date" class="form-control" id="follow_up" name="follow_up">
                                </div>
                                <button type="submit" name="add_session" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Save Session
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Counseling Sessions -->
                <div class="col-lg-6">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Counseling Sessions</h5>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recent_sessions)): ?>
                                <div class="list-group">
                                    <?php foreach ($recent_sessions as $session): ?>
                                        <div class="list-group-item session-card mb-2">
                                            <div class="d-flex align-items-center mb-2">
                                                <div class="patient-avatar">
                                                    <?= strtoupper(substr($session['patient_name'], 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0"><?= htmlspecialchars($session['patient_name']) ?></h6>
                                                    <small class="text-muted">
                                                        <?= date('M j, Y h:i A', strtotime($session['session_date'])) ?>
                                                    </small>
                                                </div>
                                            </div>
                                            <p class="mb-1"><strong>Medications:</strong> <?= htmlspecialchars($session['medications']) ?></p>
                                            <p class="mb-1"><strong>Notes:</strong> <?= htmlspecialchars(substr($session['notes'], 0, 100)) ?>...</p>
                                            <?php if (!empty($session['follow_up_date'])): ?>
                                                <small class="text-primary">
                                                    <i class="fas fa-calendar-check me-1"></i>
                                                    Follow-up: <?= date('M j, Y', strtotime($session['follow_up_date'])) ?>
                                                </small>
                                            <?php endif; ?>
                                            <div class="mt-2">
                                                <a href="view_counseling.php?id=<?= $session['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-eye me-1"></i>View Details
                                                </a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <a href="counseling_history.php" class="btn btn-outline-secondary mt-3">
                                    <i class="fas fa-list me-1"></i>View All Sessions
                                </a>
                            <?php else: ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-comment-slash fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No recent counseling sessions found</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <footer>
        <div class="footer-icons">
            <a href="https://facebook.com" target="_blank"><i class="fab fa-facebook"></i></a>
            <a href="https://twitter.com" target="_blank"><i class="fab fa-twitter"></i></a>
            <a href="https://instagram.com" target="_blank"><i class="fab fa-instagram"></i></a>
            <a href="mailto:info@medicare.com"><i class="fas fa-envelope"></i></a>
        </div>
        <p class="mb-0">&copy; <?= date('Y') ?> MediCare Hospital. All Rights Reserved.</p>
    </footer>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        // Toggle sidebar on mobile
        $(document).ready(function() {
            $('#sidebarToggle').click(function() {
                $('.sidebar').toggleClass('active');
            });
            
            // Set minimum date for follow-up to today
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('follow_up').min = today;
        });
    </script>
</body>
</html>