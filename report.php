<?php
session_start();
if (!isset($_SESSION['pharmacist_id'])) {
    header('Location: pharmacist_login.php');
    exit();
}

require 'db.php'; // Use require instead of include for critical files

// Initialize all report arrays
$inventory_reports = [];
$prescription_reports = [];
$medication_reports = [];
$error_message = null;

try {
    // 1. Inventory Report - Grouped by Category
    $stmt = $pdo->prepare("
        SELECT 
            category,
            COUNT(*) AS total_items,
            SUM(CASE WHEN quantity < 10 THEN 1 ELSE 0 END) AS low_stock,
            SUM(quantity) AS total_quantity,
            ROUND(AVG(quantity), 2) AS avg_quantity
        FROM inventory
        GROUP BY category
        ORDER BY low_stock DESC, category
    ");
    $stmt->execute();
    $inventory_reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Prescription Report - Monthly Trends
    $stmt = $pdo->prepare("
        SELECT 
            DATE_FORMAT(prescription_date, '%Y-%m') AS month,
            COUNT(*) AS total_prescriptions,
            SUM(CASE WHEN status = 'filled' THEN 1 ELSE 0 END) AS filled,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) AS rejected,
            ROUND((SUM(CASE WHEN status = 'filled' THEN 1 ELSE 0 END) / COUNT(*) * 100, 2) AS fill_rate
        FROM prescriptions
        WHERE prescription_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY month
        ORDER BY month DESC
    ");
    $stmt->execute();
    $prescription_reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 3. Top Medications Report
    $stmt = $pdo->prepare("
        SELECT 
            m.medication_name,
            COUNT(DISTINCT p.patient_id) AS patient_count,
            AVG(pm.quantity) AS avg_quantity,
            m.category,
            i.quantity_in_stock
        FROM patient_medications pm
        JOIN medications m ON pm.medication_id = m.id
        JOIN patients p ON pm.patient_id = p.id
        LEFT JOIN inventory i ON m.medication_name = i.name
        GROUP BY m.medication_name, m.category
        ORDER BY patient_count DESC, avg_quantity DESC
        LIMIT 15
    ");
    $stmt->execute();
    $medication_reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Report Generation Error: " . $e->getMessage());
    $error_message = "An error occurred while generating reports. Please try again later.";
}

// Display reports in HTML
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Reports | MediCare</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a8cff;
            --secondary-color: #20c997;
            --sidebar-width: 250px;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            margin-left: var(--sidebar-width);
        }
        
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(180deg, #1a237e, var(--primary-color));
            color: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        
        .sidebar-brand {
            padding: 1.5rem;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-nav {
            padding: 1rem 0;
        }
        
        .sidebar-link {
            color: rgba(255,255,255,0.8);
            padding: 0.75rem 1.5rem;
            display: flex;
            align-items: center;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .sidebar-link:hover, .sidebar-link.active {
            color: white;
            background-color: rgba(255,255,255,0.1);
        }
        
        .sidebar-link i {
            margin-right: 0.75rem;
            width: 20px;
            text-align: center;
        }
        
        .main-content {
            padding: 2rem;
        }
        
        .report-card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: all 0.3s;
            margin-bottom: 1.5rem;
        }
        
        .report-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .report-card-header {
            border-radius: 10px 10px 0 0 !important;
            padding: 1rem;
            font-weight: 600;
        }
        
        .chart-container {
            position: relative;
            height: 300px;
            padding: 1rem;
        }
        
        .badge-low-stock {
            background-color: var(--warning-color);
            color: black;
        }
        
        .badge-critical {
            background-color: var(--danger-color);
            color: white;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .nav-pills .nav-link.active {
            background-color: var(--primary-color);
        }
        
        .nav-pills .nav-link {
            color: var(--primary-color);
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <h4><i class="fas fa-hospital me-2"></i>MediCare</h4>
            <p class="small mb-0">Pharmacy Portal</p>
        </div>
        <nav class="sidebar-nav">
            <a href="pharmacist_dashboard.php" class="sidebar-link">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="view_patients.php" class="sidebar-link">
                <i class="fas fa-users"></i> View Patients
            </a>
            <a href="manage_inventory.php" class="sidebar-link">
                <i class="fas fa-boxes"></i> Manage Inventory
            </a>
            <a href="process_prescriptions.php" class="sidebar-link">
                <i class="fas fa-prescription"></i> Process Prescriptions
            </a>
            <a href="patient_counseling.php" class="sidebar-link">
                <i class="fas fa-comment-medical"></i> Patient Counseling
            </a>
            <a href="report.php" class="sidebar-link active">
                <i class="fas fa-chart-bar"></i> View Reports
            </a>
            <a href="logout.php" class="sidebar-link">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-chart-bar me-2"></i>Pharmacy Reports</h2>
                <div class="btn-group">
                    <button type="button" class="btn btn-outline-primary dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="fas fa-download me-2"></i>Export
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="#"><i class="fas fa-file-pdf me-2"></i>PDF</a></li>
                        <li><a class="dropdown-item" href="#"><i class="fas fa-file-excel me-2"></i>Excel</a></li>
                        <li><a class="dropdown-item" href="#"><i class="fas fa-file-csv me-2"></i>CSV</a></li>
                    </ul>
                </div>
            </div>
            
            <?php if (isset($error_message)): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= $error_message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Report Navigation -->
            <ul class="nav nav-pills mb-4" id="reportTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="inventory-tab" data-bs-toggle="pill" data-bs-target="#inventory" type="button" role="tab">
                        <i class="fas fa-boxes me-2"></i>Inventory
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="prescriptions-tab" data-bs-toggle="pill" data-bs-target="#prescriptions" type="button" role="tab">
                        <i class="fas fa-prescription me-2"></i>Prescriptions
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="medications-tab" data-bs-toggle="pill" data-bs-target="#medications" type="button" role="tab">
                        <i class="fas fa-pills me-2"></i>Patient Medications
                    </button>
                </li>
            </ul>
            
            <!-- Report Content -->
            <div class="tab-content" id="reportTabsContent">
                <!-- Inventory Report -->
                <div class="tab-pane fade show active" id="inventory" role="tabpanel">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="card report-card">
                                <div class="card-header bg-primary text-white report-card-header">
                                    <i class="fas fa-chart-pie me-2"></i>Inventory by Category
                                </div>
                                <div class="chart-container">
                                    <canvas id="inventoryChart"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card report-card">
                                <div class="card-header bg-warning text-dark report-card-header">
                                    <i class="fas fa-exclamation-triangle me-2"></i>Low Stock Alerts
                                </div>
                                <div class="card-body">
                                    <?php foreach ($inventory_reports as $report): ?>
                                        <?php if ($report['low_stock'] > 0): ?>
                                            <div class="alert alert-warning mb-2 py-2">
                                                <strong><?= htmlspecialchars($report['category']) ?></strong>
                                                <span class="badge badge-low-stock ms-2">
                                                    <?= $report['low_stock'] ?> items low
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card report-card mt-4">
                        <div class="card-header bg-primary text-white report-card-header">
                            <i class="fas fa-table me-2"></i>Detailed Inventory Report
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover" id="inventoryTable">
                                    <thead>
                                        <tr>
                                            <th>Category</th>
                                            <th>Total Items</th>
                                            <th>Low Stock Items</th>
                                            <th>Total Quantity</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($inventory_reports as $report): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($report['category']) ?></td>
                                            <td><?= $report['total_items'] ?></td>
                                            <td><?= $report['low_stock'] ?></td>
                                            <td><?= $report['total_quantity'] ?></td>
                                            <td>
                                                <?php if ($report['low_stock'] > 0): ?>
                                                    <span class="badge badge-low-stock">Needs Attention</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success">Good</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Prescription Report -->
                <div class="tab-pane fade" id="prescriptions" role="tabpanel">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card report-card">
                                <div class="card-header bg-primary text-white report-card-header">
                                    <i class="fas fa-chart-line me-2"></i>Prescription Trends (Last 6 Months)
                                </div>
                                <div class="chart-container">
                                    <canvas id="prescriptionChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card report-card mt-4">
                        <div class="card-header bg-primary text-white report-card-header">
                            <i class="fas fa-table me-2"></i>Monthly Prescription Summary
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover" id="prescriptionTable">
                                    <thead>
                                        <tr>
                                            <th>Month</th>
                                            <th>Total Prescriptions</th>
                                            <th>Filled</th>
                                            <th>Pending</th>
                                            <th>Completion Rate</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($prescription_reports as $report): ?>
                                        <tr>
                                            <td><?= date('F Y', strtotime($report['month'] . '-01')) ?></td>
                                            <td><?= $report['total_prescriptions'] ?></td>
                                            <td><?= $report['filled'] ?></td>
                                            <td><?= $report['pending'] ?></td>
                                            <td>
                                                <?= round(($report['filled'] / $report['total_prescriptions']) * 100) ?>%
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Patient Medication Report -->
                <div class="tab-pane fade" id="medications" role="tabpanel">
                    <div class="row">
                        <div class="col-md-12">
                            <div class="card report-card">
                                <div class="card-header bg-primary text-white report-card-header">
                                    <i class="fas fa-chart-bar me-2"></i>Top 10 Medications by Patient Count
                                </div>
                                <div class="chart-container">
                                    <canvas id="medicationChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card report-card mt-4">
                        <div class="card-header bg-primary text-white report-card-header">
                            <i class="fas fa-table me-2"></i>Patient Medication Summary
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover" id="medicationTable">
                                    <thead>
                                        <tr>
                                            <th>Medication</th>
                                            <th>Patients Using</th>
                                            <th>Average Quantity</th>
                                            <th>Usage Level</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($medication_reports as $report): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($report['medication_name']) ?></td>
                                            <td><?= $report['patient_count'] ?></td>
                                            <td><?= round($report['avg_quantity'], 2) ?></td>
                                            <td>
                                                <?php if ($report['patient_count'] > 50): ?>
                                                    <span class="badge bg-success">High</span>
                                                <?php elseif ($report['patient_count'] > 20): ?>
                                                    <span class="badge bg-primary">Medium</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Low</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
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
    
    <script>
        $(document).ready(function()) {
            // Initialize DataTables
            $('#inventoryTable, #prescriptionTable, #medicationTable').DataTable({
                responsive: true
            });
            
            // Inventory Chart
            const inventoryCtx = document.getElementById('inventoryChart').getContext('2d');
            const inventoryChart = new Chart(inventoryCtx, {
                type: 'pie',
                data: {
                    labels: [<?php foreach ($inventory_reports as $report) { echo "'" . htmlspecialchars($report['category']) . "',"; } ?>],
                    datasets: [{
                        data: [<?php foreach ($inventory_reports as $report) { echo $report['total_quantity'] . ","; } ?>],
                        backgroundColor: [
                            '#1a8cff', '#20c997', '#6610f2', '#fd7e14', 
                            '#6f42c1', '#dc3545', '#ffc107', '#17a2b8'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.label + ': ' + context.raw + ' units';
                                }
                            }
                        }
                    }
                }
            });
            
            // Prescription Chart
            const prescriptionCtx = document.getElementById('prescriptionChart').getContext('2d');
            const prescriptionChart = new Chart(prescriptionCtx, {
                type: 'line',
                data: {
                    labels: [<?php foreach ($prescription_reports as $report) { echo "'" . date('M Y', strtotime($report['month'] . '-01')) . "',"; } ?>],
                    datasets: [
                        {
                            label: 'Filled Prescriptions',
                            data: [<?php foreach ($prescription_reports as $report) { echo $report['filled'] . ","; } ?>],
                            backgroundColor: 'rgba(40, 167, 69, 0.2)',
                            borderColor: 'rgba(40, 167, 69, 1)',
                            borderWidth: 2,
                            tension: 0.3
                        },
                        {
                            label: 'Pending Prescriptions',
                            data: [<?php foreach ($prescription_reports as $report) { echo $report['pending'] . ","; } ?>],
                            backgroundColor: 'rgba(255, 193, 7, 0.2)',
                            borderColor: 'rgba(255, 193, 7, 1)',
                            borderWidth: 2,
                            tension: 0.3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Prescriptions'
                            }
                        }
                    },
                    plugins: {
                        tooltip: {
                            mode: 'index',
                            intersect: false
                        }
                    }
                }
            });
            
            // Medication Chart
            const medicationCtx = document.getElementById('medicationChart').getContext('2d');
            const medicationChart = new Chart(medicationCtx, {
                type: 'bar',
                data: {
                    labels: [<?php foreach ($medication_reports as $report) { echo "'" . htmlspecialchars($report['medication_name']) . "',"; } ?>],
                    datasets: [{
                        label: 'Number of Patients',
                        data: [<?php foreach ($medication_reports as $report) { echo $report['patient_count'] . ","; } ?>],
                        backgroundColor: 'rgba(26, 140, 255, 0.7)',
                        borderColor: 'rgba(26, 140, 255, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Number of Patients'
                            }
                        }
                    }
                }
            });
            
            // Handle window resize to redraw charts
            window.addEventListener('resize', function() {
                inventoryChart.resize();
                prescriptionChart.resize();
                medicationChart.resize();
            });
        });
    </script>
</body>
</html>