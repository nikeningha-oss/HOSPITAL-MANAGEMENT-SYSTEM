<?php
/**
 * =====================================================
 * REPORT ISSUE - PROBLEM REPORTING SYSTEM
 * =====================================================
 */

require_once 'includes/config.php';

if (!isDriver()) {
    $_SESSION['user_id'] = 3;
    $_SESSION['user_name'] = 'Jean Kamga';
    $_SESSION['user_role'] = 'driver';
    $_SESSION['user_email'] = 'driver@example.com';
}

$driver_id = $_SESSION['user_id'];
$page_title = 'Report Issue';
$success_message = '';
$error_message = '';

// Get driver's active shipments for dropdown
$shipments_stmt = $pdo->prepare("
    SELECT id, tracking_number, item_name, destination_city
    FROM shipments
    WHERE assigned_driver_id = ? AND status != 'delivered'
    ORDER BY estimated_delivery_time ASC
");
$shipments_stmt->execute([$driver_id]);
$active_shipments = $shipments_stmt->fetchAll();

// Handle issue submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $shipment_id = $_POST['shipment_id'] ?? 0;
    $issue_type = $_POST['issue_type'] ?? '';
    $description = $_POST['description'] ?? '';
    $urgency = $_POST['urgency'] ?? 'medium';
    
    if ($shipment_id && $issue_type && $description) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO driver_issues (driver_id, shipment_id, issue_type, description, urgency, status, reported_at)
                VALUES (?, ?, ?, ?, ?, 'pending', NOW())
            ");
            $stmt->execute([$driver_id, $shipment_id, $issue_type, $description, $urgency]);
            
            $success_message = 'Issue reported successfully! Support team will contact you soon.';
            
            // Send notification to dispatchers
            sendNotificationToDispatcher($driver_id, $shipment_id, $issue_type, $urgency);
            
        } catch (PDOException $e) {
            $error_message = 'Failed to report issue: ' . $e->getMessage();
        }
    } else {
        $error_message = 'Please fill in all required fields';
    }
}

function sendNotificationToDispatcher($driver_id, $shipment_id, $issue_type, $urgency) {
    // This function would send email/SMS to dispatchers
    // Implementation depends on your notification system
    return true;
}

include 'includes/header_main.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Issue - TrackMaster</title>
    <style>
        .issue-card {
            transition: transform 0.2s;
            cursor: pointer;
        }
        .issue-card:hover {
            transform: translateY(-3px);
        }
        .issue-card.selected {
            border: 2px solid var(--secondary);
            background: rgba(196, 155, 63, 0.1);
        }
        .urgency-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .urgency-high { background: #fee2e2; color: #dc2626; }
        .urgency-medium { background: #fef3c7; color: #d97706; }
        .urgency-low { background: #d1fae5; color: #059669; }
    </style>
</head>
<body>

<!-- Navigation (same as dashboard) -->
<nav class="navbar navbar-expand-lg navbar-dark fixed-top" style="background-color: var(--primary); z-index: 1030;">
    <div class="container-fluid">
        <button class="btn btn-outline-light d-lg-none me-2" type="button" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        <a class="navbar-brand" href="driver_dashboard.php">
            <i class="fas fa-truck me-2"></i>Track<span style="color: var(--secondary);">Master</span>
            <small class="text-white-50 ms-2">Driver Portal</small>
        </a>
        <div class="ms-auto">
            <span class="text-white me-3">
                <i class="fas fa-user-circle me-1"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?>
            </span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-sign-out-alt me-1"></i> Logout
            </a>
        </div>
    </div>
</nav>

<!-- Sidebar -->
<div class="sidebar-fixed" id="driverSidebar" style="position: fixed; top: 60px; left: 0; width: 260px; height: calc(100vh - 60px); background-color: var(--primary); color: white; overflow-y: auto; z-index: 1020; transition: all 0.3s ease;">
    <div class="p-3">
        <div class="text-center text-white py-4">
            <i class="fas fa-user-circle fa-4x mb-2" style="color: var(--secondary);"></i>
            <h5 class="text-white"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h5>
            <hr style="border-color: rgba(255,255,255,0.1);">
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item mb-2">
                <a href="driver_dashboard.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-chart-pie me-3"></i> Dashboard
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="driver_deliveries.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-tasks me-3"></i> My Deliveries
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="driver_update_location.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-map-marker-alt me-3"></i> Update Location
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="driver_scan_qr.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-qrcode me-3"></i> Scan QR Code
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="driver_history.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-history me-3"></i> Delivery History
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="driver_profile.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-id-card me-3"></i> Profile
                </a>
            </li>
        </ul>
    </div>
</div>

<!-- Main Content -->
<main style="margin-left: 260px; margin-top: 60px; padding: 20px; min-height: calc(100vh - 60px); background-color: var(--bg-light);" id="mainContent">

<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h3>
                <i class="fas fa-exclamation-triangle text-warning me-2"></i>
                Report an Issue
            </h3>
            <p class="text-muted">Report any problems encountered during your deliveries</p>
        </div>
    </div>
    
    <!-- Alert Messages -->
    <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?php echo $success_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-edit me-2"></i>
                    Issue Report Form
                </div>
                <div class="card-body">
                    <form method="POST" id="issueForm">
                        <div class="mb-4">
                            <label class="form-label fw-bold">Select Shipment</label>
                            <select name="shipment_id" class="form-select" required>
                                <option value="">-- Select a shipment --</option>
                                <?php foreach ($active_shipments as $shipment): ?>
                                    <option value="<?php echo $shipment['id']; ?>">
                                        #<?php echo htmlspecialchars($shipment['tracking_number']); ?> - 
                                        <?php echo htmlspecialchars($shipment['item_name']); ?> 
                                        (<?php echo htmlspecialchars($shipment['destination_city']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold">Issue Type</label>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="issue-card card" data-issue="vehicle">
                                        <div class="card-body text-center">
                                            <i class="fas fa-car-side fa-3x text-primary mb-2"></i>
                                            <h6>Vehicle Problem</h6>
                                            <small class="text-muted">Mechanical issues, breakdown, etc.</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="issue-card card" data-issue="traffic">
                                        <div class="card-body text-center">
                                            <i class="fas fa-traffic-light fa-3x text-warning mb-2"></i>
                                            <h6>Traffic Delay</h6>
                                            <small class="text-muted">Heavy traffic, road closure, accident</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="issue-card card" data-issue="package">
                                        <div class="card-body text-center">
                                            <i class="fas fa-box-open fa-3x text-info mb-2"></i>
                                            <h6>Package Issue</h6>
                                            <small class="text-muted">Damaged package, wrong address</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="issue-card card" data-issue="customer">
                                        <div class="card-body text-center">
                                            <i class="fas fa-user-slash fa-3x text-danger mb-2"></i>
                                            <h6>Customer Issue</h6>
                                            <small class="text-muted">Not available, refused delivery</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="issue-card card" data-issue="weather">
                                        <div class="card-body text-center">
                                            <i class="fas fa-cloud-rain fa-3x text-secondary mb-2"></i>
                                            <h6>Weather Related</h6>
                                            <small class="text-muted">Bad weather conditions</small>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="issue-card card" data-issue="other">
                                        <div class="card-body text-center">
                                            <i class="fas fa-ellipsis-h fa-3x text-muted mb-2"></i>
                                            <h6>Other</h6>
                                            <small class="text-muted">Any other type of issue</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="issue_type" id="issue_type" required>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold">Urgency Level</label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="urgency" id="urgency_low" value="low" autocomplete="off">
                                <label class="btn btn-outline-success" for="urgency_low">
                                    <i class="fas fa-thermometer-low me-1"></i> Low
                                </label>
                                
                                <input type="radio" class="btn-check" name="urgency" id="urgency_medium" value="medium" checked autocomplete="off">
                                <label class="btn btn-outline-warning" for="urgency_medium">
                                    <i class="fas fa-thermometer-half me-1"></i> Medium
                                </label>
                                
                                <input type="radio" class="btn-check" name="urgency" id="urgency_high" value="high" autocomplete="off">
                                <label class="btn btn-outline-danger" for="urgency_high">
                                    <i class="fas fa-thermometer-full me-1"></i> High
                                </label>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold">Detailed Description</label>
                            <textarea name="description" class="form-control" rows="5" 
                                      placeholder="Please provide detailed information about the issue..."
                                      required></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>What happens next?</strong><br>
                            Our support team will review your report and contact you within 30 minutes. 
                            For urgent issues, please call dispatch directly at <strong>+237 123 456 789</strong>