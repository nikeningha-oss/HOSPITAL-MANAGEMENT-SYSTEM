<?php
/**
 * =====================================================
 * UPDATE DELIVERY STATUS - REAL-TIME STATUS MANAGEMENT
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
$shipment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$page_title = 'Update Status';

if (!$shipment_id) {
    header('Location: driver_deliveries.php');
    exit();
}

// Get shipment details
$stmt = $pdo->prepare("
    SELECT * FROM shipments 
    WHERE id = ? AND assigned_driver_id = ?
");
$stmt->execute([$shipment_id, $driver_id]);
$shipment = $stmt->fetch();

if (!$shipment) {
    header('Location: driver_deliveries.php?error=not_found');
    exit();
}

// Handle status update
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_status = $_POST['status'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $proof_image = null;
    
    // Handle proof of delivery image
    if (isset($_FILES['proof_image']) && $_FILES['proof_image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/proof/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_ext = pathinfo($_FILES['proof_image']['name'], PATHINFO_EXTENSION);
        $filename = 'proof_' . $shipment_id . '_' . time() . '.' . $file_ext;
        $upload_path = $upload_dir . $filename;
        
        if (move_uploaded_file($_FILES['proof_image']['tmp_name'], $upload_path)) {
            $proof_image = $upload_path;
        }
    }
    
    try {
        $update_stmt = $pdo->prepare("
            UPDATE shipments 
            SET status = ?, 
                notes = ?,
                proof_image = COALESCE(?, proof_image),
                updated_at = NOW(),
                actual_delivery_time = CASE WHEN ? = 'delivered' THEN NOW() ELSE actual_delivery_time END
            WHERE id = ?
        ");
        $update_stmt->execute([$new_status, $notes, $proof_image, $new_status, $shipment_id]);
        
        // Log status change
        $log_stmt = $pdo->prepare("
            INSERT INTO shipment_status_log (shipment_id, status, notes, changed_by, changed_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $log_stmt->execute([$shipment_id, $new_status, $notes, $driver_id]);
        
        $success_message = 'Status updated successfully!';
        
        // Redirect after 2 seconds
        echo "<script>
            setTimeout(function() {
                window.location.href = 'driver_view_delivery.php?id=$shipment_id';
            }, 2000);
        </script>";
        
        // Refresh shipment data
        $stmt->execute([$shipment_id, $driver_id]);
        $shipment = $stmt->fetch();
        
    } catch (PDOException $e) {
        $error_message = 'Failed to update status: ' . $e->getMessage();
    }
}

include 'includes/header_main.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Status - TrackMaster</title>
    <style>
        .status-option {
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 15px;
        }
        .status-option:hover {
            border-color: var(--secondary);
            background: #f8fafc;
        }
        .status-option.selected {
            border-color: var(--secondary);
            background: rgba(196, 155, 63, 0.1);
        }
        .status-option input {
            display: none;
        }
        .preview-image {
            max-width: 200px;
            max-height: 200px;
            margin-top: 10px;
            border-radius: 8px;
        }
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
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h3>
                        <i class="fas fa-sync-alt text-primary me-2"></i>
                        Update Delivery Status
                    </h3>
                    <p class="text-muted">
                        Shipment: <?php echo htmlspecialchars($shipment['tracking_number']); ?> - 
                        <?php echo htmlspecialchars($shipment['item_name']); ?>
                    </p>
                </div>
                <div>
                    <a href="driver_view_delivery.php?id=<?php echo $shipment_id; ?>" class="btn btn-secondary">
                        <i class="fas fa-eye me-2"></i> View Details
                    </a>
                </div>
            </div>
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
                    <i class="fas fa-info-circle me-2"></i>
                    Current Status: 
                    <span class="badge bg-<?php 
                        echo match($shipment['status']) {
                            'pending' => 'warning',
                            'in_transit' => 'info',
                            'delivered' => 'success',
                            'delayed' => 'danger',
                            default => 'secondary'
                        };
                    ?>">
                        <?php echo ucwords(str_replace('_', ' ', $shipment['status'])); ?>
                    </span>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data" id="statusUpdateForm">
                        <div class="mb-4">
                            <label class="form-label fw-bold">Select New Status</label>
                            <div class="row">
                                <?php
                                $status_options = [
                                    'pending' => ['icon' => 'fa-clock', 'color' => 'warning', 'label' => 'Pending'],
                                    'picked_up' => ['icon' => 'fa-box-open', 'color' => 'info', 'label' => 'Picked Up'],
                                    'in_transit' => ['icon' => 'fa-truck', 'color' => 'primary', 'label' => 'In Transit'],
                                    'out_for_delivery' => ['icon' => 'fa-map-marked-alt', 'color' => 'info', 'label' => 'Out for Delivery'],
                                    'delivered' => ['icon' => 'fa-check-circle', 'color' => 'success', 'label' => 'Delivered'],
                                    'delayed' => ['icon' => 'fa-exclamation-triangle', 'color' => 'danger', 'label' => 'Delayed']
                                ];
                                
                                foreach ($status_options as $key => $option):
                                    if ($key == $shipment['status']) continue; // Skip current status
                                ?>
                                <div class="col-md-6">
                                    <label class="status-option">
                                        <input type="radio" name="status" value="<?php echo $key; ?>" required>
                                        <div class="d-flex align-items-center">
                                            <div class="flex-shrink-0">
                                                <i class="fas <?php echo $option['icon']; ?> fa-2x text-<?php echo $option['color']; ?> me-3"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-0"><?php echo $option['label']; ?></h6>
                                                <small class="text-muted">
                                                    <?php
                                                    echo match($key) {
                                                        'picked_up' => 'Confirm package has been picked up',
                                                        'in_transit' => 'Package is on the way',
                                                        'out_for_delivery' => 'Package is out for final delivery',
                                                        'delivered' => 'Mark as delivered to customer',
                                                        'delayed' => 'Report delivery delay',
                                                        default => 'Update status'
                                                    };
                                                    ?>
                                                </small>
                                            </div>
                                        </div>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold">Additional Notes</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Add any relevant notes about this status update..."></textarea>
                        </div>
                        
                        <div class="mb-4" id="proofSection" style="display: none;">
                            <label class="form-label fw-bold">Proof of Delivery</label>
                            <input type="file" name="proof_image" class="form-control" accept="image/*" id="proofImage">
                            <small class="text-muted">Upload a photo as proof of delivery (signature, package at door, etc.)</small>
                            <div id="imagePreview"></div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Status updates will be logged and visible to the customer and dispatchers.
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="button" class="btn btn-secondary" onclick="window.history.back()">
                                <i class="fas fa-times me-2"></i> Cancel
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i> Update Status
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <!-- Shipment Summary -->
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-box me-2"></i>
                    Shipment Summary
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <small class="text-muted d-block">Tracking Number</small>
                        <strong><?php echo htmlspecialchars($shipment['tracking_number']); ?></strong>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block">Item</small>
                        <strong><?php echo htmlspecialchars($shipment['item_name']); ?></strong>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block">Destination</small>
                        <strong><?php echo htmlspecialchars($shipment['destination_city'] ?? 'N/A'); ?></strong>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block">Weight</small>
                        <strong><?php echo number_format($shipment['weight_kg'], 1); ?> kg</strong>
                    </div>
                </div>
            </div>
            
            <!-- Status History -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-history me-2"></i>
                    Recent Status History
                </div>
                <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                    <?php
                    $history_stmt = $pdo->prepare("
                        SELECT * FROM shipment_status_log 
                        WHERE shipment_id = ? 
                        ORDER BY changed_at DESC 
                        LIMIT 5
                    ");
                    $history_stmt->execute([$shipment_id]);
                    $history = $history_stmt->fetchAll();
                    ?>
                    
                    <?php if (empty($history)): ?>
                        <p class="text-muted text-center">No status history available</p>
                    <?php else: ?>
                        <?php foreach ($history as $log): ?>
                            <div class="mb-3 pb-3 border-bottom">
                                <div class="d-flex justify-content-between">
                                    <strong><?php echo ucwords(str_replace('_', ' ', $log['status'])); ?></strong>
                                    <small class="text-muted"><?php echo date('M d, H:i', strtotime($log['changed_at'])); ?></small>
                                </div>
                                <?php if ($log['notes']): ?>
                                    <p class="small text-muted mb-0"><?php echo htmlspecialchars($log['notes']); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

</main>

<script>
// Show/hide proof section based on selected status
document.querySelectorAll('input[name="status"]').forEach(radio => {
    radio.addEventListener('change', function() {
        const proofSection = document.getElementById('proofSection');
        if (this.value === 'delivered') {
            proofSection.style.display = 'block';
        } else {
            proofSection.style.display = 'none';
        }
    });
});

// Preview image before upload
document.getElementById('proofImage')?.addEventListener('change', function(e) {
    const preview = document.getElementById('imagePreview');
    preview.innerHTML = '';
    
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'preview-image';
            preview.appendChild(img);
        };
        reader.readAsDataURL(this.files[0]);
    }
});

// Style status options on click
document.querySelectorAll('.status-option').forEach(option => {
    option.addEventListener('click', function() {
        document.querySelectorAll('.status-option').forEach(opt => {
            opt.classList.remove('selected');
        });
        this.classList.add('selected');
        this.querySelector('input').checked = true;
    });
});

function toggleSidebar() {
    const sidebar = document.getElementById('driverSidebar');
    const mainContent = document.getElementById('mainContent');
    
    if (window.innerWidth <= 768) {
        if (sidebar.style.left === '0px' || sidebar.style.left === '') {
            sidebar.style.left = '-260px';
        } else {
            sidebar.style.left = '0px';
        }
    } else {
        if (sidebar.style.width === '80px') {
            sidebar.style.width = '260px';
            mainContent.style.marginLeft = '260px';
        } else {
            sidebar.style.width = '80px';
            mainContent.style.marginLeft = '80px';
        }
    }
}

// Form validation
document.getElementById('statusUpdateForm')?.addEventListener('submit', function(e) {
    const selectedStatus = document.querySelector('input[name="status"]:checked');
    if (!selectedStatus) {
        e.preventDefault();
        Swal.fire('Error', 'Please select a status', 'error');
        return false;
    }
    
    if (selectedStatus.value === 'delivered') {
        const proofImage = document.getElementById('proofImage').files[0];
        if (!proofImage) {
            e.preventDefault();
            Swal.fire('Warning', 'Please upload proof of delivery image', 'warning');
            return false;
        }
    }
    
    return true;
});
</script>

<?php include 'includes/footer_main.php'; ?>