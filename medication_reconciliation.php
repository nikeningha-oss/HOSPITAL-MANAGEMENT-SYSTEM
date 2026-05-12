<?php
session_start();

// Redirect if not logged in as pharmacist
if (!isset($_SESSION['pharmacist_id'])) {
    header('Location: pharmacist_login.php');
    exit();
}

require 'db.php'; // Database connection

// Fetch patients needing medication reconciliation
try {
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.date_of_birth, p.gender, COUNT(pr.id) as med_count
        FROM patients p
        JOIN prescriptions pr ON p.id = pr.patient_id
        WHERE pr.status = 'active'
        GROUP BY p.id
        HAVING med_count > 3
        ORDER BY p.name ASC
        LIMIT 10
    ");
    $stmt->execute();
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $patients = [];
    error_log("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Medication Reconciliation | MediCare</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2980b9;
            --accent-color: #e74c3c;
            --light-bg: #f8f9fa;
            --dark-bg: #343a40;
            --warning-color: #ffc107;
            --success-color: #28a745;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-image: linear-gradient(rgba(255,255,255,0.9), rgba(255,255,255,0.9)), url('background.avif');
            background-size: cover;
            background-attachment: fixed;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, var(--dark-bg), #1a237e);
            color: white;
            position: fixed;
            height: 100vh;
            padding-top: 20px;
            transition: all 0.3s;
            z-index: 1000;
        }
        
        .sidebar-brand {
            padding: 15px 20px;
            font-size: 1.5rem;
            font-weight: 600;
            color: white;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        
        .sidebar-link {
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            display: flex;
            align-items: center;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .sidebar-link:hover, .sidebar-link.active {
            background-color: rgba(255,255,255,0.1);
            color: white;
            border-left-color: var(--primary-color);
        }
        
        .sidebar-link i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            margin-left: 280px;
            padding: 30px;
            flex: 1;
            transition: all 0.3s;
        }
        
        .reconciliation-card {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .patient-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0,0,0,0.05);
            padding: 20px;
            margin-bottom: 15px;
            transition: transform 0.3s;
            border-left: 4px solid var(--primary-color);
        }
        
        .patient-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .patient-name {
            font-weight: 600;
            color: var(--dark-bg);
            margin-bottom: 5px;
        }
        
        .patient-info {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .med-count {
            display: inline-block;
            background-color: var(--warning-color);
            color: #212529;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .btn-reconcile {
            background-color: var(--primary-color);
            color: white;
        }
        
        .btn-reconcile:hover {
            background-color: var(--secondary-color);
            color: white;
        }
        
        .process-steps li {
            margin-bottom: 15px;
            padding-left: 15px;
            border-left: 3px solid var(--primary-color);
        }
        
        .step-icon {
            color: var(--primary-color);
            margin-right: 10px;
        }
        
        .footer {
            background-color: var(--dark-bg);
            color: white;
            padding: 20px;
            text-align: center;
            margin-top: auto;
        }
        
        .footer a {
            color: white;
            margin: 0 10px;
            font-size: 1.2rem;
            transition: color 0.3s;
        }
        
        .footer a:hover {
            color: var(--primary-color);
        }
        
        .discrepancy-item {
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 5px;
        }
        
        .discrepancy-high {
            background-color: rgba(220, 53, 69, 0.1);
            border-left: 4px solid var(--accent-color);
        }
        
        .discrepancy-medium {
            background-color: rgba(255, 193, 7, 0.1);
            border-left: 4px solid var(--warning-color);
        }
        
        .discrepancy-low {
            background-color: rgba(40, 167, 69, 0.1);
            border-left: 4px solid var(--success-color);
        }
        
        @media (max-width: 992px) {
            .sidebar {
                width: 250px;
                margin-left: -250px;
            }
            
            .sidebar.active {
                margin-left: 0;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .sidebar-toggle {
                display: block !important;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-hospital me-2"></i>MediCare
        </div>
        <a href="pharmacist_dashboard.php" class="sidebar-link">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <a href="view_patients.php" class="sidebar-link">
            <i class="fas fa-user-injured"></i> View Patients
        </a>
        <a href="manage_inventory.php" class="sidebar-link">
            <i class="fas fa-pills"></i> Manage Inventory
        </a>
        <a href="process_prescription.php" class="sidebar-link">
            <i class="fas fa-prescription"></i> Process Prescriptions
        </a>
        <a href="patient_counseling.php" class="sidebar-link">
            <i class="fas fa-comment-medical"></i> Patient Counseling
        </a>
        <a href="medication_reconciliation.php" class="sidebar-link active">
            <i class="fas fa-clipboard-check"></i> Medication Reconciliation
        </a>
        <a href="education_resources.php" class="sidebar-link">
            <i class="fas fa-book-medical"></i> Education Resources
        </a>
        <a href="report.php" class="sidebar-link">
            <i class="fas fa-chart-bar"></i> Reports
        </a>
        <a href="logout.php" class="sidebar-link">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-clipboard-check me-2"></i> Medication Reconciliation</h2>
            <button class="btn btn-primary d-none d-lg-block" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        
        <!-- Patients Needing Reconciliation -->
        <div class="reconciliation-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4><i class="fas fa-user-clock me-2"></i> Patients Requiring Reconciliation</h4>
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="patientSearch" class="form-control" placeholder="Search patients...">
                </div>
            </div>
            
            <?php if (!empty($patients)): ?>
                <div class="row" id="patientList">
                    <?php foreach ($patients as $patient): ?>
                        <div class="col-md-6 col-lg-4 mb-3 patient-item">
                            <div class="patient-card">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h5 class="patient-name"><?= htmlspecialchars($patient['name']) ?></h5>
                                        <div class="patient-info mb-2">
                                            <i class="fas fa-birthday-cake me-2"></i> 
                                            <?= date('M j, Y', strtotime($patient['date_of_birth'])) ?> 
                                            (<?= $patient['gender'] ?>)
                                        </div>
                                    </div>
                                    <span class="med-count" title="Active medications">
                                        <?= $patient['med_count'] ?> meds
                                    </span>
                                </div>
                                
                                <div class="d-flex justify-content-between mt-3">
                                    <a href="patient_detail.php?id=<?= $patient['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye me-1"></i> View
                                    </a>
                                    <a href="reconcile_meds.php?patient_id=<?= $patient['id'] ?>" class="btn btn-sm btn-reconcile">
                                        <i class="fas fa-clipboard-check me-1"></i> Reconcile
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i> No patients currently require medication reconciliation.
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Reconciliation Process -->
        <div class="reconciliation-card">
            <h4 class="mb-4"><i class="fas fa-list-check me-2"></i> Reconciliation Process</h4>
            
            <div class="row">
                <div class="col-lg-6">
                    <h5><i class="fas fa-circle-info text-primary me-2"></i> Key Steps</h5>
                    <ol class="process-steps">
                        <li>
                            <strong>Collect Medication History</strong>
                            <p>Obtain a complete list of all medications the patient is currently taking, including prescription, OTC, and herbal products.</p>
                        </li>
                        <li>
                            <strong>Compare with Current Orders</strong>
                            <p>Compare the collected list with the current medication orders to identify any discrepancies.</p>
                        </li>
                        <li>
                            <strong>Resolve Discrepancies</strong>
                            <p>Work with the healthcare team to resolve any identified discrepancies and document the decisions.</p>
                        </li>
                    </ol>
                </div>
                
                <div class="col-lg-6">
                    <h5><i class="fas fa-triangle-exclamation text-warning me-2"></i> Common Discrepancies</h5>
                    
                    <div class="discrepancy-item discrepancy-high">
                        <strong><i class="fas fa-circle-exclamation me-2"></i> Omission</strong>
                        <p>A medication the patient was taking at home is not ordered.</p>
                    </div>
                    
                    <div class="discrepancy-item discrepancy-medium">
                        <strong><i class="fas fa-prescription-bottle me-2"></i> Dose Change</strong>
                        <p>The ordered dose differs from what the patient was taking at home.</p>
                    </div>
                    
                    <div class="discrepancy-item discrepancy-low">
                        <strong><i class="fas fa-clock me-2"></i> Frequency Change</strong>
                        <p>The medication frequency differs from the patient's home regimen.</p>
                    </div>
                    
                    <div class="discrepancy-item discrepancy-high">
                        <strong><i class="fas fa-pills me-2"></i> Duplicate Therapy</strong>
                        <p>The patient is receiving the same medication from multiple orders.</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Reconciliation Form -->
        <div class="reconciliation-card">
            <h4 class="mb-4"><i class="fas fa-plus-circle me-2"></i> Quick Reconciliation</h4>
            
            <form id="reconciliationForm">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="patientSelect" class="form-label">Patient</label>
                        <select class="form-select" id="patientSelect" required>
                            <option value="">Select a patient</option>
                            <?php foreach ($patients as $patient): ?>
                                <option value="<?= $patient['id'] ?>"><?= htmlspecialchars($patient['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="reconciliationDate" class="form-label">Date</label>
                        <input type="date" class="form-control" id="reconciliationDate" required 
                               value="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="discrepanciesFound" class="form-label">Discrepancies Found</label>
                    <select multiple class="form-select" id="discrepanciesFound">
                        <option value="omission">Omission</option>
                        <option value="dose_change">Dose Change</option>
                        <option value="frequency_change">Frequency Change</option>
                        <option value="duplicate_therapy">Duplicate Therapy</option>
                        <option value="drug_interaction">Drug Interaction</option>
                        <option value="allergy_concern">Allergy Concern</option>
                    </select>
                    <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
                </div>
                
                <div class="mb-3">
                    <label for="reconciliationNotes" class="form-label">Resolution Notes</label>
                    <textarea class="form-control" id="reconciliationNotes" rows="4" 
                              placeholder="Document discrepancies and resolution actions taken"></textarea>
                </div>
                
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="verifiedCheck" required>
                    <label class="form-check-label" for="verifiedCheck">Verified with prescribing physician</label>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i> Save Reconciliation
                </button>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="mb-3">
                <a href="#"><i class="fab fa-facebook"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-linkedin"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
            </div>
            <p class="mb-0">&copy; <?= date('Y') ?> MediCare Hospital. All Rights Reserved.</p>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        $(document).ready(function() {
            // Toggle sidebar on mobile
            $('#sidebarToggle').click(function() {
                $('#sidebar').toggleClass('active');
            });
            
            // Patient search functionality
            $('#patientSearch').on('input', function() {
                const searchTerm = $(this).val().toLowerCase();
                $('.patient-item').each(function() {
                    const patientText = $(this).text().toLowerCase();
                    $(this).toggle(patientText.includes(searchTerm));
                });
            });
            
            // Handle reconciliation form submission
            $('#reconciliationForm').on('submit', function(e) {
                e.preventDefault();
                
                // Here you would typically send data to server via AJAX
                // For now, we'll just show a success message
                
                Swal.fire({
                    title: 'Reconciliation Saved',
                    text: 'The medication reconciliation has been documented successfully',
                    icon: 'success',
                    confirmButtonText: 'OK'
                }).then(() => {
                    // Reset form
                    this.reset();
                });
            });
            
            // Make sidebar links active on click
            $('.sidebar-link').click(function() {
                $('.sidebar-link').removeClass('active');
                $(this).addClass('active');
            });
        });
    </script>
</body>
</html>