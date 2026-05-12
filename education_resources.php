<?php
session_start();

// Authentication - Only pharmacists can access this page
if (!isset($_SESSION['pharmacist_id'])) {
    header('Location: pharmacist_login.php');
    exit();
}

// Include database connection
require 'db.php';

// Fetch education resources from database
try {
    $stmt = $pdo->query("SELECT * FROM education_resources ORDER BY category, title");
    $resources = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Organize by category
    $resources_by_category = [];
    foreach ($resources as $resource) {
        $resources_by_category[$resource['category']][] = $resource;
    }
} catch (PDOException $e) {
    $error_message = "Error loading resources: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Education Resources | MediCare</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --accent-color: #e74c3c;
            --sidebar-width: 280px;
            --light-bg: #f8f9fa;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
            background-image: url('background.avif');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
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
        
        .resource-category {
            margin-bottom: 30px;
        }
        
        .resource-item {
            border-left: 4px solid var(--primary-color);
            margin-bottom: 15px;
            padding: 15px;
            background-color: white;
            border-radius: 5px;
        }
        
        .resource-type {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: bold;
            margin-right: 10px;
        }
        
        .type-pdf { background-color: #ffebee; color: #c62828; }
        .type-video { background-color: #e3f2fd; color: #1565c0; }
        .type-link { background-color: #e8f5e9; color: #2e7d32; }
        
        .search-box {
            position: relative;
            max-width: 500px;
            margin-bottom: 30px;
        }
        
        .search-box .form-control {
            padding-left: 2.5rem;
            border-radius: 50px;
        }
        
        .search-box i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }
        
        footer {
            background-color: var(--secondary-color);
            color: white;
            text-align: center;
            padding: 15px;
            margin-left: var(--sidebar-width);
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
            
            .main-content, footer {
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
                <a href="patient_counseling.php">
                    <i class="fas fa-comment-medical"></i> Patient Counseling
                </a>
            </li>
            <li>
                <a href="medication_reconciliation.php">
                    <i class="fas fa-clipboard-check"></i> Medication Reconciliation
                </a>
            </li>
            <li>
                <a href="education_resources.php" class="active">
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-book-medical me-2"></i>Patient Education Resources</h2>
            <button class="btn btn-primary d-lg-none" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= htmlspecialchars($error_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" class="form-control" id="resourceSearch" placeholder="Search resources...">
        </div>
        
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>About These Resources</h5>
            </div>
            <div class="card-body">
                <p>These educational materials are designed to help you provide patients with clear, accurate information about their medications and health conditions. Resources are organized by category and type for easy reference.</p>
                <p>When discussing with patients:</p>
                <ul>
                    <li>Select materials appropriate for the patient's health literacy level</li>
                    <li>Highlight key points and instructions</li>
                    <li>Encourage questions and verify understanding</li>
                    <li>Document which resources were provided</li>
                </ul>
            </div>
        </div>
        
        <?php if (!empty($resources_by_category)): ?>
            <?php foreach ($resources_by_category as $category => $resources): ?>
                <div class="resource-category">
                    <h4 class="mb-4">
                        <i class="fas fa-folder-open me-2"></i><?= htmlspecialchars($category) ?>
                    </h4>
                    
                    <div class="row">
                        <?php foreach ($resources as $resource): ?>
                            <div class="col-md-6 col-lg-4 mb-4 resource-card">
                                <div class="resource-item">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5><?= htmlspecialchars($resource['title']) ?></h5>
                                        <span class="resource-type type-<?= $resource['type'] ?>">
                                            <?= strtoupper($resource['type']) ?>
                                        </span>
                                    </div>
                                    <p class="text-muted small"><?= htmlspecialchars($resource['description']) ?></p>
                                    
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <?= date('M j, Y', strtotime($resource['date_added'])) ?>
                                        </small>
                                        <a href="<?= htmlspecialchars($resource['url']) ?>" 
                                           target="_blank"
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-external-link-alt me-1"></i>View
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle me-2"></i>No education resources found.
            </div>
        <?php endif; ?>
    </div>
    
    <footer>
        <div class="footer-icons">
            <a href="https://facebook.com" target="_blank"><i class="fab fa-facebook"></i></a>
            <a href="https://twitter.com" target="_blank"><i class="fab fa-twitter"></i></a>
            <a href="https://instagram.com" target="_blank"><i class="fab fa-instagram"></i></a>
        </div>
        <p class="mb-0">&copy; <?= date('Y') ?> MediCare Hospital. All Rights Reserved.</p>
    </footer>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Toggle sidebar on mobile
            $('#sidebarToggle').click(function() {
                $('.sidebar').toggleClass('active');
            });
            
            // Resource search functionality
            $('#resourceSearch').on('keyup', function() {
                const searchText = $(this).val().toLowerCase();
                
                $('.resource-card').each(function() {
                    const cardText = $(this).text().toLowerCase();
                    $(this).toggle(cardText.includes(searchText));
                });
            });
            
            // Auto-focus search box
            $('#resourceSearch').focus();
        });
    </script>
</body>
</html>