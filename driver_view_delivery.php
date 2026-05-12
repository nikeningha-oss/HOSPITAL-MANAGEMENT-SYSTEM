<?php
/**
 * =====================================================
 * VIEW DELIVERY DETAILS - COMPLETE SHIPMENT INFORMATION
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
$page_title = 'Delivery Details';

if (!$shipment_id) {
    header('Location: driver_deliveries.php');
    exit();
}

// Get shipment details
$stmt = $pdo->prepare("
    SELECT s.*, 
           c.name as customer_name, 
           c.phone as customer_phone, 
           c.email as customer_email,
           c.address as customer_address,
           v.vehicle_number,
           u.full_name as driver_name
    FROM shipments s
    LEFT JOIN customers c ON s.customer_id = c.id
    LEFT JOIN vehicles v ON v.id = s.assigned_vehicle_id
    LEFT JOIN users u ON u.id = s.assigned_driver_id
    WHERE s.id = ? AND s.assigned_driver_id = ?
");
$stmt->execute([$shipment_id, $driver_id]);
$shipment = $stmt->fetch();

if (!$shipment) {
    header('Location: driver_deliveries.php?error=not_found');
    exit();
}

include 'includes/header_main.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Details - TrackMaster</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        .detail-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .detail-label {
            font-size: 12px;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .detail-value {
            font-size: 16px;
            font-weight: 500;
            margin-top: 5px;
        }
        .status-badge-large {
            font-size: 16px;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
        }
        .copy-btn {
            cursor: pointer;
            transition: opacity 0.2s;
        }
        .copy-btn:hover {
            opacity: 0.7;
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
                        <i class="fas fa-box text-primary me-2"></i>
                        Delivery Details
                    </h3>
                    <p class="text-muted">Complete information for shipment #<?php echo htmlspecialchars($shipment['tracking_number']); ?></p>
                </div>
                <div>
                    <a href="driver_deliveries.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i> Back to List
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- Main Shipment Info -->
        <div class="col-lg-8">
            <div class="detail-card">
                <div class="d-flex justify-content-between align-items-start mb-4">
                    <div>
                        <h4 class="mb-1"><?php echo htmlspecialchars($shipment['item_name']); ?></h4>
                        <p class="text-muted">Tracking: <?php echo htmlspecialchars($shipment['tracking_number']); ?></p>
                    </div>
                    <?php
                    $badge_class = match($shipment['status']) {
                        'pending' => 'status-pending',
                        'in_transit' => 'status-transit',
                        'delivered' => 'status-delivered',
                        'delayed' => 'status-delayed',
                        default => ''
                    };
                    ?>
                    <span class="status-badge <?php echo $badge_class; ?> status-badge-large">
                        <?php echo ucwords(str_replace('_', ' ', $shipment['status'])); ?>
                    </span>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="detail-label">Origin</div>
                        <div class="detail-value">
                            <i class="fas fa-map-marker-alt text-danger me-1"></i>
                            <?php echo htmlspecialchars($shipment['origin_city'] ?? 'N/A'); ?>
                            <?php if ($shipment['origin_address']): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($shipment['origin_address']); ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="detail-label">Destination</div>
                        <div class="detail-value">
                            <i class="fas fa-flag-checkered text-success me-1"></i>
                            <?php echo htmlspecialchars($shipment['destination_city'] ?? 'N/A'); ?>
                            <?php if ($shipment['destination_address']): ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($shipment['destination_address']); ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="detail-label">Weight</div>
                        <div class="detail-value">
                            <?php echo number_format($shipment['weight_kg'], 1); ?> kg
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="detail-label">Dimensions</div>
                        <div class="detail-value">
                            <?php echo htmlspecialchars($shipment['dimensions'] ?? 'N/A'); ?>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="detail-label">Value</div>
                        <div class="detail-value">
                            <?php echo $shipment['declared_value'] ? '$' . number_format($shipment['declared_value'], 2) : 'N/A'; ?>
                        </div>
                    </div>
                </div>
                
                <?php if ($shipment['special_instructions']): ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Special Instructions:</strong><br>
                        <?php echo nl2br(htmlspecialchars($shipment['special_instructions'])); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Timeline -->
                <div class="mt-4">
                    <h6 class="mb-3">Delivery Timeline</h6>
                    <div class="timeline">
                        <?php
                        $statuses = [
                            'pending' => ['icon' => 'fa-clipboard-list', 'label' => 'Order Received'],
                            'picked_up' => ['icon' => 'fa-box-open', 'label' => 'Picked Up'],
                            'in_transit' => ['icon' => 'fa-truck', 'label' => 'In Transit'],
                            'out_for_delivery' => ['icon' => 'fa-map-marked-alt', 'label' => 'Out for Delivery'],
                            'delivered' => ['icon' => 'fa-check-circle', 'label' => 'Delivered']
                        ];
                        $current_status = $shipment['status'];
                        $found_current = false;
                        ?>
                        <div style="position: relative; padding-left: 30px;">
                            <div style="position: absolute; left: 10px; top: 0; bottom: 0; width: 2px; background: #e2e8f0;"></div>
                            <?php foreach ($statuses as $key => $status): 
                                $is_completed = !$found_current;
                                if ($key == $current_status) $found_current = true;
                            ?>
                                <div style="position: relative; margin-bottom: 25px;">
                                    <div style="position: absolute; left: -26px; top: 5px; width: 12px; height: 12px; border-radius: 50%; background: <?php echo $is_completed ? 'var(--success)' : '#cbd5e1'; ?>; border: 2px solid white; box-shadow: 0 0 0 2px <?php echo $is_completed ? 'var(--success)' : '#cbd5e1'; ?>;"></div>
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <i class="fas <?php echo $status['icon']; ?> me-2" style="color: <?php echo $is_completed ? 'var(--success)' : '#cbd5e1'; ?>"></i>
                                            <strong><?php echo $status['label']; ?></strong>
                                        </div>
                                        <?php if ($is_completed && $shipment['updated_at']): ?>
                                            <small class="text-muted"><?php echo date('M d, Y H:i', strtotime($shipment['updated_at'])); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Route Map -->
            <div class="detail-card">
                <h6 class="mb-3">
                    <i class="fas fa-route me-2"></i>
                    Delivery Route
                </h6>
                <div id="routeMap" style="height: 400px; border-radius: 8px;"></div>
                <div class="mt-3 text-center">
                    <button class="btn btn-primary" onclick="startNavigation()">
                        <i class="fas fa-directions me-2"></i> Start Navigation
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Sidebar Info -->
        <div class="col-lg-4">
            <!-- Customer Information -->
            <div class="detail-card">
                <h6 class="mb-3">
                    <i class="fas fa-user me-2"></i>
                    Customer Information
                </h6>
                <div class="mb-3">
                    <div class="detail-label">Name</div>
                    <div class="detail-value"><?php echo htmlspecialchars($shipment['customer_name'] ?? 'N/A'); ?></div>
                </div>
                <div class="mb-3">
                    <div class="detail-label">Phone</div>
                    <div class="detail-value">
                        <?php echo htmlspecialchars($shipment['customer_phone'] ?? 'N/A'); ?>
                        <?php if ($shipment['customer_phone']): ?>
                            <i class="fas fa-copy copy-btn ms-2 text-muted" onclick="copyToClipboard('<?php echo htmlspecialchars($shipment['customer_phone']); ?>')"></i>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="mb-3">
                    <div class="detail-label">Email</div>
                    <div class="detail-value"><?php echo htmlspecialchars($shipment['customer_email'] ?? 'N/A'); ?></div>
                </div>
                <div class="mb-3">
                    <div class="detail-label">Delivery Address</div>
                    <div class="detail-value"><?php echo htmlspecialchars($shipment['customer_address'] ?? $shipment['destination_address'] ?? 'N/A'); ?></div>
                </div>
                <div class="d-grid gap-2">
                    <a href="tel:<?php echo htmlspecialchars($shipment['customer_phone']); ?>" class="btn btn-success">
                        <i class="fas fa-phone me-2"></i> Call Customer
                    </a>
                    <a href="sms:<?php echo htmlspecialchars($shipment['customer_phone']); ?>" class="btn btn-info text-white">
                        <i class="fas fa-sms me-2"></i> Send SMS
                    </a>
                </div>
            </div>
            
            <!-- Delivery Schedule -->
            <div class="detail-card">
                <h6 class="mb-3">
                    <i class="fas fa-calendar-alt me-2"></i>
                    Schedule Information
                </h6>
                <div class="mb-3">
                    <div class="detail-label">Estimated Delivery</div>
                    <div class="detail-value">
                        <i class="far fa-clock me-1"></i>
                        <?php echo $shipment['estimated_delivery_time'] ? date('l, M d, Y \a\t H:i', strtotime($shipment['estimated_delivery_time'])) : 'Not set'; ?>
                    </div>
                </div>
                <div class="mb-3">
                    <div class="detail-label">Created Date</div>
                    <div class="detail-value"><?php echo date('M d, Y H:i', strtotime($shipment['created_at'])); ?></div>
                </div>
                <div class="mb-3">
                    <div class="detail-label">Last Updated</div>
                    <div class="detail-value"><?php echo date('M d, Y H:i', strtotime($shipment['updated_at'])); ?></div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="detail-card">
                <h6 class="mb-3">
                    <i class="fas fa-bolt me-2"></i>
                    Quick Actions
                </h6>
                <div class="d-grid gap-2">
                    <?php if ($shipment['status'] != 'delivered'): ?>
                        <a href="driver_update_status.php?id=<?php echo $shipment['id']; ?>" class="btn btn-primary">
                            <i class="fas fa-sync-alt me-2"></i> Update Status
                        </a>
                        <button class="btn btn-warning text-white" onclick="reportIssue(<?php echo $shipment['id']; ?>)">
                            <i class="fas fa-exclamation-triangle me-2"></i> Report Issue
                        </button>
                    <?php endif; ?>
                    <button class="btn btn-secondary" onclick="window.print()">
                        <i class="fas fa-print me-2"></i> Print Details
                    </button>
                    <button class="btn btn-info text-white" onclick="shareTracking()">
                        <i class="fas fa-share-alt me-2"></i> Share Tracking
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

</main>

<script>
let map;

function initMap() {
    // Parse coordinates if available
    const originLat = <?php echo json_encode($shipment['origin_lat'] ?? 4.0511); ?>;
    const originLng = <?php echo json_encode($shipment['origin_lng'] ?? 9.7679); ?>;
    const destLat = <?php echo json_encode($shipment['dest_lat'] ?? 3.8480); ?>;
    const destLng = <?php echo json_encode($shipment['dest_lng'] ?? 11.5021); ?>;
    
    map = L.map('routeMap').setView([originLat, originLng], 7);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);
    
    // Add markers for origin and destination
    const originIcon = L.divIcon({
        html: '<div style="background-color: #dc2626; width: 20px; height: 20px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.3);"></div>',
        iconSize: [20, 20]
    });
    
    const destIcon = L.divIcon({
        html: '<div style="background-color: #10b981; width: 20px; height: 20px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.3);"></div>',
        iconSize: [20, 20]
    });
    
    L.marker([originLat, originLng], { icon: originIcon })
        .addTo(map)
        .bindPopup('<b>Origin</b><br><?php echo htmlspecialchars($shipment['origin_city'] ?? 'Pickup Location'); ?>');
    
    L.marker([destLat, destLng], { icon: destIcon })
        .addTo(map)
        .bindPopup('<b>Destination</b><br><?php echo htmlspecialchars($shipment['destination_city'] ?? 'Dropoff Location'); ?>');
    
    // Draw route line
    L.polyline([[originLat, originLng], [destLat, destLng]], {
        color: 'var(--secondary)',
        weight: 4,
        opacity: 0.8,
        dashArray: '5, 10'
    }).addTo(map);
    
    // Fit bounds to show both markers
    map.fitBounds([[originLat, originLng], [destLat, destLng]], { padding: [50, 50] });
}

function startNavigation() {
    const destination = "<?php echo htmlspecialchars($shipment['destination_city'] ?? ''); ?>";
    if (destination) {
        window.open(`https://www.google.com/maps/search/${encodeURIComponent(destination)}`, '_blank');
    } else {
        Swal.fire('Error', 'Destination address not available', 'error');
    }
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        Swal.fire('Copied!', 'Phone number copied to clipboard', 'success');
    });
}

function reportIssue(shipmentId) {
    Swal.fire({
        title: 'Report Issue',
        text: 'Describe the issue with this delivery',
        input: 'textarea',
        inputPlaceholder: 'Type your issue here...',
        showCancelButton: true,
        confirmButtonText: 'Submit Report',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed && result.value) {
            // Submit report via AJAX
            fetch('api/report_delivery_issue.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    shipment_id: shipmentId,
                    issue: result.value
                })
            }).then(response => response.json())
              .then(data => {
                  if (data.success) {
                      Swal.fire('Reported', 'Issue reported successfully', 'success');
                  } else {
                      Swal.fire('Error', 'Failed to report issue', 'error');
                  }
              });
        }
    });
}

function shareTracking() {
    const trackingUrl = `<?php echo "https://" . $_SERVER['HTTP_HOST'] . "/tracking.php?tracking=" . $shipment['tracking_number']; ?>`;
    
    if (navigator.share) {
        navigator.share({
            title: 'Delivery Tracking',
            text: 'Track your delivery here:',
            url: trackingUrl
        });
    } else {
        copyToClipboard(trackingUrl);
        Swal.fire('Link Copied', 'Tracking link copied to clipboard', 'success');
    }
}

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

document.addEventListener('DOMContentLoaded', function() {
    initMap();
});
</script>

<?php include 'includes/footer_main.php'; ?>