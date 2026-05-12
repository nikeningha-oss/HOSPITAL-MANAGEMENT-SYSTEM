<?php
session_start();

// Redirect if not logged in as pharmacist
if (!isset($_SESSION['pharmacist_id'])) {
    header('Location: pharmacist_login.php');
    exit();
}

// Include database connection
require 'db.php';

// Fetch recent patients who might need counseling
try {
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.phone, MAX(a.appointment_date) as last_visit
        FROM patients p
        JOIN prescriptions pr ON p.id = pr.patient_id
        LEFT JOIN appointments a ON p.id = a.patient_id
        WHERE pr.status = 'active'
        GROUP BY p.id
        ORDER BY last_visit DESC
        LIMIT 5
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
    <title>Patient Counseling | MediCare</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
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
        
        .counseling-card {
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
        
        .btn-counsel {
            background-color: var(--primary-color);
            color: white;
        }
        
        .btn-counsel:hover {
            background-color: var(--secondary-color);
            color: white;
        }
        
        .counseling-points li {
            margin-bottom: 10px;
            padding-left: 10px;
            border-left: 3px solid var(--primary-color);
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
        <a href="patient_counseling.php" class="sidebar-link active">
            <i class="fas fa-comment-medical"></i> Patient Counseling
        </a>
        <a href="medication_reconciliation.php" class="sidebar-link">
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
            <h2><i class="fas fa-comment-medical me-2"></i> Patient Counseling</h2>
            <button class="btn btn-primary d-none d-lg-block" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        
        <!-- Patients Needing Counseling -->
        <div class="counseling-card">
            <h4 class="mb-4"><i class="fas fa-user-clock me-2"></i> Patients Requiring Counseling</h4>
            
            <?php if (!empty($patients)): ?>
                <div class="row">
                    <?php foreach ($patients as $patient): ?>
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="patient-card">
                                <h5 class="patient-name"><?= htmlspecialchars($patient['name']) ?></h5>
                                <div class="patient-info mb-2">
                                    <i class="fas fa-phone me-2"></i> <?= htmlspecialchars($patient['phone']) ?>
                                </div>
                                <div class="patient-info mb-3">
                                    <i class="fas fa-calendar-day me-2"></i> 
                                    Last Visit: <?= $patient['last_visit'] ? date('M j, Y', strtotime($patient['last_visit'])) : 'Never' ?>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <a href="patient_detail.php?id=<?= $patient['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye me-1"></i> View
                                    </a>
                                    <a href="start_counseling.php?patient_id=<?= $patient['id'] ?>" class="btn btn-sm btn-counsel">
                                        <i class="fas fa-comments me-1"></i> Counsel
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i> No patients currently require counseling.
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Counseling Guidelines -->
        <div class="counseling-card">
            <h4 class="mb-4"><i class="fas fa-graduation-cap me-2"></i> Counseling Guidelines</h4>
            
            <div class="row">
                <div class="col-lg-6">
                    <h5><i class="fas fa-check-circle text-success me-2"></i> Key Components</h5>
                    <ul class="counseling-points">
                        <li><strong>Medication Purpose:</strong> Clearly explain why each medication is prescribed.</li>
                        <li><strong>Dosage Instructions:</strong> Provide specific times, frequencies, and any special instructions.</li>
                        <li><strong>Potential Side Effects:</strong> Discuss common side effects and when to seek help.</li>
                        <li><strong>Storage Requirements:</strong> Explain proper storage conditions for medications.</li>
                        <li><strong>Food Interactions:</strong> Highlight any food or beverage interactions.</li>
                    </ul>
                </div>
                
                <div class="col-lg-6">
                    <h5><i class="fas fa-exclamation-triangle text-warning me-2"></i> Special Considerations</h5>
                    <ul class="counseling-points">
                        <li><strong>Elderly Patients:</strong> Simplify instructions and confirm understanding.</li>
                        <li><strong>Pediatric Patients:</strong> Provide detailed guidance to parents/caregivers.</li>
                        <li><strong>Chronic Conditions:</strong> Emphasize adherence and long-term management.</li>
                        <li><strong>Language Barriers:</strong> Use visual aids or interpreter services when needed.</li>
                        <li><strong>Cultural Sensitivity:</strong> Be aware of cultural beliefs about medication.</li>
                    </ul>
                </div>
            </div>
            
            <div class="mt-4">
                <h5><i class="fas fa-file-alt me-2"></i> Documentation</h5>
                <p>Always document counseling sessions including:</p>
                <ul>
                    <li>Topics covered</li>
                    <li>Patient questions and concerns</li>
                    <li>Patient understanding level (use teach-back method)</li>
                    <li>Any follow-up needed</li>
                </ul>
                
                <div class="alert alert-warning mt-3">
                    <i class="fas fa-exclamation-triangle me-2"></i> 
                    <strong>Remember:</strong> Effective counseling reduces medication errors and improves adherence.
                </div>
            </div>
        </div>
        
        <!-- Quick Counseling Form -->
        <div class="counseling-card">
            <h4 class="mb-4"><i class="fas fa-plus-circle me-2"></i> Quick Counseling Session</h4>
            
            <form id="counselingForm">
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
                        <label for="counselingDate" class="form-label">Date</label>
                        <input type="date" class="form-control" id="counselingDate" required 
                               value="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="counselingTopics" class="form-label">Topics Covered</label>
                    <select multiple class="form-select" id="counselingTopics" required>
                        <option value="purpose">Medication Purpose</option>
                        <option value="dosage">Dosage Instructions</option>
                        <option value="side_effects">Side Effects</option>
                        <option value="storage">Storage Requirements</option>
                        <option value="interactions">Food/Drug Interactions</option>
                        <option value="adherence">Adherence Strategies</option>
                    </select>
                    <small class="text-muted">Hold Ctrl/Cmd to select multiple</small>
                </div>
                
                <div class="mb-3">
                    <label for="counselingNotes" class="form-label">Notes</label>
                    <textarea class="form-control" id="counselingNotes" rows="4" 
                              placeholder="Document key points discussed, patient questions, and any follow-up needed"></textarea>
                </div>
                
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="understoodCheck" required>
                    <label class="form-check-label" for="understoodCheck">Patient demonstrated understanding (teach-back method used)</label>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i> Save Counseling Session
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
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-linkedin"></i></a>
            </div>
            <p class="mb-0">&copy; <?= date('Y') ?> MediCare Hospital. All Rights Reserved.</p>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        $(document).ready(function() {
            // Toggle sidebar on mobile
            $('#sidebarToggle').click(function() {
                $('#sidebar').toggleClass('active');
            });
            
            // Handle counseling form submission
            $('#counselingForm').on('submit', function(e) {
                e.preventDefault();
                
                // Here you would typically send data to server via AJAX
                // For now, we'll just show a success message
                
                Swal.fire({
                    title: 'Counseling Session Saved',
                    text: 'The counseling session has been documented successfully',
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