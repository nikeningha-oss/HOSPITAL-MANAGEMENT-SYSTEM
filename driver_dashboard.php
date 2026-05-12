<?php
/**
 * =====================================================
 * PROFESSIONAL DRIVER DASHBOARD - MATCHES PLATFORM THEME
 * =====================================================
 */

require_once 'includes/config.php';

// Check if user is driver
if (!isDriver()) {
    // For testing - simulate driver login
    $_SESSION['user_id'] = 3;
    $_SESSION['user_name'] = 'Jean Kamga';
    $_SESSION['user_role'] = 'driver';
    $_SESSION['user_email'] = 'driver@example.com';
}

$driver_id = $_SESSION['user_id'];
$page_title = 'Driver Dashboard';

// Get driver's vehicle
$vehicle = $pdo->prepare("
    SELECT * FROM vehicles 
    WHERE current_driver_id = ?
");
$vehicle->execute([$driver_id]);
$my_vehicle = $vehicle->fetch();

// Get assigned shipments
$shipments = $pdo->prepare("
    SELECT * FROM shipments 
    WHERE assigned_driver_id = ? 
    ORDER BY 
        CASE status 
            WHEN 'in_transit' THEN 1
            WHEN 'pending' THEN 2
            WHEN 'delayed' THEN 3
            WHEN 'delivered' THEN 4
        END,
        estimated_delivery_time ASC
");
$shipments->execute([$driver_id]);
$my_shipments = $shipments->fetchAll();

// Count by status
$active = count(array_filter($my_shipments, fn($s) => $s['status'] === 'in_transit'));
$pending = count(array_filter($my_shipments, fn($s) => $s['status'] === 'pending'));
$delivered = count(array_filter($my_shipments, fn($s) => $s['status'] === 'delivered'));
$delayed = count(array_filter($my_shipments, fn($s) => $s['status'] === 'delayed'));

include 'includes/header_main.php';
?>

<!-- Fixed Top Navigation -->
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

<!-- Fixed Sidebar -->
<div class="sidebar-fixed" id="driverSidebar" style="position: fixed; top: 60px; left: 0; width: 260px; height: calc(100vh - 60px); background-color: var(--primary); color: white; overflow-y: auto; z-index: 1020; transition: all 0.3s ease; box-shadow: 2px 0 10px rgba(0,0,0,0.1);">
    <div class="p-3">
        <div class="text-center text-white py-4">
            <i class="fas fa-user-circle fa-4x mb-2" style="color: var(--secondary);"></i>
            <h5 class="text-white"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h5>
            <p class="text-white-50 small">
                <i class="fas fa-truck me-1"></i> 
                <?php echo $my_vehicle ? $my_vehicle['vehicle_number'] : 'No vehicle'; ?>
            </p>
            <hr style="border-color: rgba(255,255,255,0.1);">
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item mb-2">
                <a href="driver_dashboard.php" class="nav-link text-white active" style="padding: 12px 15px; border-radius: 8px; background-color: var(--secondary);">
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
    
    <div style="position: absolute; bottom: 20px; left: 0; width: 100%; padding: 0 20px;">
        <hr style="border-color: rgba(255,255,255,0.1);">
        <p class="text-white-50 small text-center mb-0">
            <i class="fas fa-clock me-1"></i> <?php echo date('Y-m-d H:i'); ?>
        </p>
    </div>
</div>

<!-- Main Content -->
<main style="margin-left: 260px; margin-top: 60px; padding: 20px; min-height: calc(100vh - 60px); background-color: var(--bg-light); transition: margin-left 0.3s ease;" id="mainContent">

<!-- Driver Status Header -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card" style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-light) 100%);">
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h4 class="text-white mb-2">
                            <i class="fas fa-truck me-2"></i>
                            Driver Status
                        </h4>
                        <div class="d-flex align-items-center gap-3">
                            <span class="badge bg-success p-2">
                                <i class="fas fa-circle me-1"></i> Online
                            </span>
                            <?php if ($my_vehicle): ?>
                                <span class="badge bg-info p-2">
                                    <i class="fas fa-tag me-1"></i> <?php echo $my_vehicle['vehicle_number']; ?>
                                </span>
                                <span class="badge bg-warning p-2">
                                    <i class="fas fa-weight-hanging me-1"></i> <?php echo $my_vehicle['capacity_kg']; ?>kg
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-6 text-md-end mt-3 mt-md-0">
                        <div class="text-white-50">
                            <i class="fas fa-calendar-alt me-1"></i> <?php echo date('l, F j, Y'); ?>
                        </div>
                        <div class="text-white small">
                            <i class="fas fa-clock me-1"></i> Last update: <?php echo date('H:i:s'); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Stats Cards - Professional Style -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="d-flex align-items-center">
            <div class="stat-icon" style="background: rgba(245, 158, 11, 0.1); color: var(--warning);">
                <i class="fas fa-truck"></i>
            </div>
            <div class="ms-3">
                <div class="stat-title">Active Deliveries</div>
                <div class="stat-value"><?php echo $active; ?></div>
            </div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="d-flex align-items-center">
            <div class="stat-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--success);">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="ms-3">
                <div class="stat-title">Completed</div>
                <div class="stat-value"><?php echo $delivered; ?></div>
            </div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="d-flex align-items-center">
            <div class="stat-icon" style="background: rgba(100, 116, 139, 0.1); color: var(--text-secondary);">
                <i class="fas fa-clock"></i>
            </div>
            <div class="ms-3">
                <div class="stat-title">Pending</div>
                <div class="stat-value"><?php echo $pending; ?></div>
            </div>
        </div>
    </div>
    
    <div class="stat-card">
        <div class="d-flex align-items-center">
            <div class="stat-icon" style="background: rgba(239, 68, 68, 0.1); color: var(--danger);">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <div class="ms-3">
                <div class="stat-title">Delayed</div>
                <div class="stat-value"><?php echo $delayed; ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Two Column Layout -->
<div class="row g-4">
    <!-- Left Column - Today's Deliveries -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-tasks"></i>
                    Today's Deliveries
                </div>
                <span class="badge bg-primary"><?php echo count($my_shipments); ?> Total</span>
            </div>
            <div class="card-body">
                <?php if (empty($my_shipments)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                        <h5 class="text-muted">All caught up!</h5>
                        <p class="text-muted">No deliveries scheduled at this time.</p>
                    </div>
                <?php else: ?>
                    <div class="list-group">
                        <?php foreach ($my_shipments as $index => $s): ?>
                        <div class="list-group-item list-group-item-action p-3 mb-2 border rounded">
                            <div class="row align-items-center">
                                <div class="col-md-1 text-center">
                                    <span class="badge bg-primary rounded-circle p-2"><?php echo $index + 1; ?></span>
                                </div>
                                <div class="col-md-3">
                                    <strong class="text-primary"><?php echo htmlspecialchars($s['tracking_number']); ?></strong>
                                    <br>
                                    <small class="text-muted"><?php echo htmlspecialchars($s['item_name']); ?></small>
                                </div>
                                <div class="col-md-4">
                                    <div class="small">
                                        <i class="fas fa-map-marker-alt text-danger me-1"></i>
                                        <?php echo htmlspecialchars($s['origin_city'] ?? 'N/A'); ?>
                                        <br>
                                        <i class="fas fa-flag-checkered text-success me-1"></i>
                                        <?php echo htmlspecialchars($s['destination_city'] ?? 'N/A'); ?>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <?php
                                    $badge = '';
                                    switch ($s['status']) {
                                        case 'pending': $badge = 'status-pending'; break;
                                        case 'in_transit': $badge = 'status-transit'; break;
                                        case 'delivered': $badge = 'status-delivered'; break;
                                        case 'delayed': $badge = 'status-delayed'; break;
                                    }
                                    ?>
                                    <span class="status-badge <?php echo $badge; ?>">
                                        <?php echo ucwords(str_replace('_', ' ', $s['status'])); ?>
                                    </span>
                                </div>
                                <div class="col-md-2 text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="driver_view_delivery.php?id=<?php echo $s['id']; ?>" 
                                           class="btn btn-outline-primary" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="driver_update_status.php?id=<?php echo $s['id']; ?>" 
                                           class="btn btn-outline-success" title="Update Status">
                                            <i class="fas fa-sync-alt"></i>
                                        </a>
                                        <button class="btn btn-outline-info" title="Navigate" 
                                                onclick="startNavigation(<?php echo $s['id']; ?>)">
                                            <i class="fas fa-route"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php if ($s['estimated_delivery_time']): ?>
                            <div class="mt-2 small text-muted">
                                <i class="far fa-clock me-1"></i>
                                ETA: <?php echo date('M d, Y H:i', strtotime($s['estimated_delivery_time'])); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Right Column - Quick Actions & Status -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">
                <i class="fas fa-bolt"></i>
                Quick Actions
            </div>
            <div class="card-body">
                <div class="d-grid gap-3">
                    <a href="driver_update_location.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-map-marker-alt me-2"></i>
                        Update My Location
                    </a>
                    
                    <a href="driver_scan_qr.php" class="btn btn-success btn-lg">
                        <i class="fas fa-qrcode me-2"></i>
                        Scan QR Code
                    </a>
                    
                    <a href="driver_deliveries.php" class="btn btn-info btn-lg text-white">
                        <i class="fas fa-list me-2"></i>
                        View All Deliveries
                    </a>
                    
                    <a href="driver_report_issue.php" class="btn btn-warning btn-lg text-white">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Report Issue
                    </a>
                </div>
                
                <!-- Vehicle Status Card -->
                <div class="card mt-4 bg-light">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3">
                            <i class="fas fa-truck me-2" style="color: var(--primary);"></i>
                            Vehicle Status
                        </h6>
                        <?php if ($my_vehicle): ?>
                        <div class="mb-2">
                            <small class="text-muted">Vehicle Number</small>
                            <p class="fw-bold"><?php echo $my_vehicle['vehicle_number']; ?></p>
                        </div>
                        <div class="mb-2">
                            <small class="text-muted">Type</small>
                            <p><?php echo ucfirst($my_vehicle['type']); ?></p>
                        </div>
                        <div class="mb-2">
                            <small class="text-muted">Capacity</small>
                            <p><?php echo $my_vehicle['capacity_kg']; ?> kg</p>
                        </div>
                        <div class="mb-2">
                            <small class="text-muted">Last Ping</small>
                            <p><?php echo $my_vehicle['last_ping'] ?? 'Just now'; ?></p>
                        </div>
                        <?php else: ?>
                        <p class="text-muted">No vehicle assigned</p>
                        <?php endif; ?>
                        
                        <hr>
                        
                        <!-- Availability Toggle -->
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="availabilitySwitch" checked>
                            <label class="form-check-label fw-bold" for="availabilitySwitch">
                                Available for deliveries
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Route Map Card -->
<div class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <i class="fas fa-route"></i>
            Today's Route
        </div>
        <div>
            <span class="badge bg-primary me-1">Pickup</span>
            <span class="badge bg-success">Dropoff</span>
        </div>
    </div>
    <div class="card-body p-2">
        <div id="driverRouteMap" style="height: 400px;"></div>
    </div>
</div>

</main>

<!-- Sidebar Toggle Script -->
<script>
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
            if (sidebar.style.width === '80px' || sidebar.style.width === '') {
                sidebar.style.width = '80px';
                mainContent.style.marginLeft = '80px';
                document.querySelectorAll('.sidebar-fixed .nav-link span, .sidebar-fixed h5, .sidebar-fixed p, .sidebar-fixed hr').forEach(el => {
                    if (el) el.style.display = 'none';
                });
            } else {
                sidebar.style.width = '260px';
                mainContent.style.marginLeft = '260px';
                document.querySelectorAll('.sidebar-fixed .nav-link span, .sidebar-fixed h5, .sidebar-fixed p, .sidebar-fixed hr').forEach(el => {
                    if (el) el.style.display = '';
                });
            }
        }
    }
    
    function startNavigation(shipmentId) {
        alert('Navigation started! Follow the route on your map.');
    }
</script>

<?php
// Professional route map
$page_js = '
<script>
    var map = L.map("driverRouteMap").setView([4.5, 11.0], 8);
    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: "© OpenStreetMap | TrackMaster"
    }).addTo(map);
    
    // Sample route points (Cameroon roads)
    var routePoints = [
        { lat: 4.0511, lng: 9.7679, name: "Douala Hub", type: "start" },
        { lat: 4.2, lng: 10.0, name: "Edea Checkpoint", type: "waypoint" },
        { lat: 4.5, lng: 10.5, name: "Bafia Junction", type: "waypoint" },
        { lat: 3.8480, lng: 11.5021, name: "Yaoundé Terminal", type: "end" }
    ];
    
    // Draw route line
    var latlngs = routePoints.map(p => [p.lat, p.lng]);
    L.polyline(latlngs, {
        color: "#c49b3f",
        weight: 4,
        opacity: 0.8,
        dashArray: "5, 8"
    }).addTo(map);
    
    // Add markers with custom icons
    routePoints.forEach(function(point) {
        var markerColor = point.type === "start" ? "#2e7d32" : 
                         (point.type === "end" ? "#b71c1c" : "#c49b3f");
        
        var marker = L.marker([point.lat, point.lng], {
            icon: L.divIcon({
                className: "route-marker",
                html: `<div style="background-color: ${markerColor}; width: 16px; height: 16px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 8px rgba(0,0,0,0.3);"></div>`,
                iconSize: [16, 16]
            })
        }).addTo(map);
        
        marker.bindPopup(`<b>${point.name}</b><br>${point.type}`);
    });
    
    // Fit map to route
    map.fitBounds(latlngs, { padding: [50, 50] });
    
    // Add distance scale
    L.control.scale({ imperial: false, metric: true }).addTo(map);
</script>

<style>
    .route-marker {
        background: transparent;
        border: none;
    }
    .list-group-item {
        transition: all 0.2s;
    }
    .list-group-item:hover {
        transform: translateX(5px);
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
</style>';

include 'includes/footer_main.php';
?>