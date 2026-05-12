<?php
/**
 * =====================================================
 * TRACK PAGE - Shared by ALL users and PUBLIC
 * Complete shipment tracking with real-time updates
 * =====================================================
 */

require_once 'includes/config.php';

$page_title = 'Track Shipment - TrackMaster Logistics';
$tracking_number = $_GET['track'] ?? $_POST['tracking_number'] ?? '';
$shipment = null;
$tracking_events = [];
$error = '';

if ($tracking_number) {
    // Get shipment details
    $stmt = $pdo->prepare("
        SELECT s.*, 
               v.vehicle_number, v.type as vehicle_type,
               CONCAT(u.first_name, ' ', u.last_name) as driver_name,
               u.phone as driver_phone,
               w.name as warehouse_name
        FROM shipments s
        LEFT JOIN vehicles v ON s.assigned_vehicle_id = v.id
        LEFT JOIN users u ON s.assigned_driver_id = u.id
        LEFT JOIN warehouses w ON s.origin_warehouse_id = w.id
        WHERE s.tracking_number = ?
    ");
    $stmt->execute([$tracking_number]);
    $shipment = $stmt->fetch();
    
    if ($shipment) {
        // Get tracking history
        $stmt = $pdo->prepare("
            SELECT * FROM tracking_events 
            WHERE tracking_number = ? 
            ORDER BY event_time DESC
            LIMIT 20
        ");
        $stmt->execute([$tracking_number]);
        $tracking_events = $stmt->fetchAll();
    } else {
        $error = "Shipment not found. Please check your tracking number.";
    }
}

// Determine which header to use
if (isAdmin()) {
    include 'includes/header_admin.php';
} elseif (isDriver()) {
    include 'includes/header_driver.php';
} elseif (isCustomer()) {
    include 'includes/header_customer.php';
} else {
    // Public tracking - simple header
    include 'includes/header_main.php';
    echo '<div class="container mt-4">';
}
?>

<!-- Page Header with consistent styling -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <h1 class="display-6 fw-bold mb-1">
            <i class="fas fa-search me-2" style="color: var(--secondary);"></i>
            Track Shipment
        </h1>
        <p class="text-muted mb-0">
            <i class="fas fa-map-marker-alt me-1 text-danger"></i>
            Real-time shipment tracking
        </p>
    </div>
    <?php if ($shipment): ?>
    <div class="mt-2 mt-sm-0">
        <span class="badge bg-info text-white p-3 me-2">
            <i class="fas fa-clock me-1"></i>
            <?php echo date('H:i'); ?>
        </span>
        <span class="badge bg-primary text-white p-3">
            <i class="fas fa-calendar-alt me-1"></i>
            <?php echo date('M d, Y'); ?>
        </span>
    </div>
    <?php endif; ?>
</div>

<!-- Search Form - Enhanced with animation -->
<div class="row mb-5">
    <div class="col-lg-8 mx-auto">
        <div class="card shadow-sm border-0 search-card">
            <div class="card-body p-4">
                <form method="POST" action="" id="trackingForm">
                    <div class="row g-3">
                        <div class="col-md-9">
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-primary text-white border-0">
                                    <i class="fas fa-hashtag"></i>
                                </span>
                                <input type="text" 
                                       name="tracking_number" 
                                       class="form-control border-0 shadow-none" 
                                       placeholder="Enter tracking number (e.g., LGS2403001)"
                                       value="<?php echo htmlspecialchars($tracking_number); ?>"
                                       id="trackingInput"
                                       required
                                       autofocus>
                                <?php if ($tracking_number): ?>
                                <button class="btn btn-outline-secondary" type="button" onclick="clearSearch()" title="Clear search">
                                    <i class="fas fa-times"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                            <div class="d-flex justify-content-between mt-2">
                                <small class="text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Enter the tracking number provided by the sender
                                </small>
                                <?php if ($tracking_number && !$shipment): ?>
                                <small class="text-danger">
                                    <i class="fas fa-exclamation-circle me-1"></i>
                                    Not found? Try again
                                </small>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary btn-lg w-100 h-100 d-flex align-items-center justify-content-center" id="trackBtn">
                                <i class="fas fa-search me-2"></i>Track
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php if ($error): ?>
    <div class="row mb-4">
        <div class="col-lg-8 mx-auto">
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <i class="fas fa-exclamation-circle fa-2x"></i>
                    </div>
                    <div class="flex-grow-1">
                        <h6 class="alert-heading fw-bold mb-1">Tracking Error</h6>
                        <p class="mb-0"><?php echo $error; ?></p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            </div>
            
            <!-- Help Card -->
            <div class="card bg-light border-0 mt-3">
                <div class="card-body">
                    <h6 class="fw-bold mb-2"><i class="fas fa-question-circle me-2 text-primary"></i>Need Help?</h6>
                    <p class="small text-muted mb-2">If you're having trouble tracking your shipment:</p>
                    <ul class="small text-muted mb-0">
                        <li>Check that you've entered the correct tracking number</li>
                        <li>Tracking numbers typically start with LGS followed by 8 digits</li>
                        <li>New shipments may take up to 2 hours to appear in the system</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($shipment): ?>
    <!-- Shipment Status Banner with Progress -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-gradient-primary text-white border-0 shadow-lg">
                <div class="card-body p-4">
                    <div class="row align-items-center">
                        <div class="col-lg-8">
                            <div class="d-flex align-items-center mb-3">
                                <div class="status-icon me-3">
                                    <i class="fas fa-<?php 
                                        echo $shipment['status'] == 'delivered' ? 'check-circle fa-3x' : 
                                            ($shipment['status'] == 'in_transit' ? 'truck fa-3x' : 
                                            ($shipment['status'] == 'delayed' ? 'exclamation-triangle fa-3x' : 'clock fa-3x')); 
                                    ?>"></i>
                                </div>
                                <div>
                                    <h4 class="text-white mb-1"><?php echo htmlspecialchars($shipment['item_name']); ?></h4>
                                    <p class="text-white-50 mb-0">
                                        <i class="fas fa-barcode me-2"></i>
                                        <strong><?php echo htmlspecialchars($shipment['tracking_number']); ?></strong>
                                    </p>
                                </div>
                            </div>
                            
                            <!-- Progress Steps -->
                            <div class="progress-steps mt-4">
                                <div class="step <?php echo in_array($shipment['status'], ['pending', 'in_transit', 'delivered']) ? 'completed' : ''; ?>">
                                    <div class="step-icon">1</div>
                                    <div class="step-label">Order Placed</div>
                                </div>
                                <div class="step <?php echo in_array($shipment['status'], ['in_transit', 'delivered']) ? 'completed' : ''; ?>">
                                    <div class="step-icon">2</div>
                                    <div class="step-label">Picked Up</div>
                                </div>
                                <div class="step <?php echo $shipment['status'] == 'delivered' ? 'completed' : ''; ?>">
                                    <div class="step-icon">3</div>
                                    <div class="step-label">In Transit</div>
                                </div>
                                <div class="step <?php echo $shipment['status'] == 'delivered' ? 'completed' : ''; ?>">
                                    <div class="step-icon">4</div>
                                    <div class="step-label">Delivered</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-4 text-lg-end mt-4 mt-lg-0">
                            <div class="status-badge-large mb-3">
                                <?php
                                $badge_class = '';
                                $status_icon = '';
                                switch ($shipment['status']) {
                                    case 'pending': 
                                        $badge_class = 'bg-warning';
                                        $status_icon = 'clock';
                                        break;
                                    case 'in_transit': 
                                        $badge_class = 'bg-info';
                                        $status_icon = 'truck';
                                        break;
                                    case 'delivered': 
                                        $badge_class = 'bg-success';
                                        $status_icon = 'check-circle';
                                        break;
                                    case 'delayed': 
                                        $badge_class = 'bg-danger';
                                        $status_icon = 'exclamation-circle';
                                        break;
                                }
                                ?>
                                <span class="badge <?php echo $badge_class; ?> p-3 fs-5 d-inline-block">
                                    <i class="fas fa-<?php echo $status_icon; ?> me-2"></i>
                                    <?php echo ucwords(str_replace('_', ' ', $shipment['status'])); ?>
                                </span>
                            </div>
                            
                            <?php if ($shipment['estimated_delivery_time']): ?>
                            <div class="text-white-50">
                                <i class="far fa-calendar-alt me-1"></i>
                                Est. Delivery: 
                                <strong class="text-white">
                                    <?php echo date('M d, Y', strtotime($shipment['estimated_delivery_time'])); ?>
                                </strong>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left Column - Tracking Timeline -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center">
                    <div class="d-flex align-items-center">
                        <div class="icon-circle bg-primary bg-opacity-10 me-3">
                            <i class="fas fa-history text-primary"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0">Tracking Timeline</h5>
                            <small class="text-muted">Last <?php echo count($tracking_events); ?> events</small>
                        </div>
                    </div>
                    <div class="ms-auto">
                        <span class="badge bg-light text-dark p-2">
                            <i class="far fa-clock me-1"></i>
                            <?php echo !empty($tracking_events) ? date('M d, H:i', strtotime($tracking_events[0]['event_time'])) : 'No updates'; ?>
                        </span>
                    </div>
                </div>
                <div class="card-body p-4">
                    <?php if (empty($tracking_events)): ?>
                        <div class="text-center py-5">
                            <div class="empty-state-icon mb-4">
                                <i class="fas fa-clock fa-4x text-muted"></i>
                            </div>
                            <h5 class="text-muted mb-2">No tracking events yet</h5>
                            <p class="text-muted small mb-0">The shipment has been created but not yet picked up.</p>
                            <p class="text-muted small">Check back later for updates.</p>
                        </div>
                    <?php else: ?>
                        <div class="timeline">
                            <?php foreach ($tracking_events as $index => $event): ?>
                                <div class="timeline-item">
                                    <div class="timeline-marker 
                                        <?php echo $index === 0 ? 'current' : ''; ?>
                                        <?php echo $event['event_type'] === 'alert' ? 'alert' : ''; ?>">
                                    </div>
                                    <div class="timeline-content card border-0 bg-light">
                                        <div class="card-body p-3">
                                            <div class="d-flex flex-wrap justify-content-between align-items-start mb-2">
                                                <h6 class="fw-bold mb-1">
                                                    <i class="fas fa-map-pin me-2" style="color: var(--secondary);"></i>
                                                    <?php echo htmlspecialchars($event['location_name'] ?? 'Location Update'); ?>
                                                </h6>
                                                <span class="badge bg-<?php 
                                                    echo $index === 0 ? 'success' : 'secondary'; 
                                                ?> mb-2 mb-sm-0">
                                                    <?php echo $index === 0 ? 'Current' : 'Past'; ?>
                                                </span>
                                            </div>
                                            
                                            <?php if (!empty($event['description'])): ?>
                                            <p class="mb-2 text-muted small">
                                                <?php echo nl2br(htmlspecialchars($event['description'])); ?>
                                            </p>
                                            <?php endif; ?>
                                            
                                            <div class="d-flex flex-wrap align-items-center gap-3 text-muted small">
                                                <span>
                                                    <i class="far fa-calendar-alt me-1"></i>
                                                    <?php echo date('M d, Y', strtotime($event['event_time'])); ?>
                                                </span>
                                                <span>
                                                    <i class="far fa-clock me-1"></i>
                                                    <?php echo date('g:i A', strtotime($event['event_time'])); ?>
                                                </span>
                                                <?php if (!empty($event['latitude']) && !empty($event['longitude'])): ?>
                                                <span>
                                                    <i class="fas fa-map-marker-alt me-1 text-danger"></i>
                                                    GPS Available
                                                </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Right Column - Shipment Details & Quick Actions -->
        <div class="col-lg-5">
            <!-- Shipment Info Card -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-circle bg-primary bg-opacity-10 me-3">
                            <i class="fas fa-info-circle text-primary"></i>
                        </div>
                        <h5 class="fw-bold mb-0">Shipment Details</h5>
                    </div>
                </div>
                <div class="card-body p-4">
                    <!-- Summary Card -->
                    <div class="summary-card bg-light p-3 rounded-3 mb-4">
                        <div class="row g-3">
                            <div class="col-6">
                                <small class="text-muted d-block">Origin</small>
                                <strong><?php echo htmlspecialchars($shipment['origin_city'] ?? 'N/A'); ?></strong>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block">Destination</small>
                                <strong><?php echo htmlspecialchars($shipment['destination_city'] ?? 'N/A'); ?></strong>
                            </div>
                            <div class="col-12">
                                <div class="progress" style="height: 6px;">
                                    <?php
                                    $progress = 0;
                                    switch($shipment['status']) {
                                        case 'pending': $progress = 25; break;
                                        case 'in_transit': $progress = 60; break;
                                        case 'delivered': $progress = 100; break;
                                        case 'delayed': $progress = 75; break;
                                    }
                                    ?>
                                    <div class="progress-bar bg-primary" style="width: <?php echo $progress; ?>%"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Details Table -->
                    <table class="table table-sm">
                        <tr>
                            <th style="width: 40%;">Item Name:</th>
                            <td class="fw-semibold"><?php echo htmlspecialchars($shipment['item_name']); ?></td>
                        </tr>
                        <?php if (!empty($shipment['item_description'])): ?>
                        <tr>
                            <th>Description:</th>
                            <td><?php echo nl2br(htmlspecialchars($shipment['item_description'])); ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <th>Weight:</th>
                            <td><?php echo $shipment['item_weight'] ? $shipment['item_weight'] . ' kg' : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <th>Origin:</th>
                            <td>
                                <?php echo htmlspecialchars($shipment['origin_address']); ?>
                                <?php if (!empty($shipment['warehouse_name'])): ?>
                                <br><small class="text-muted">Warehouse: <?php echo $shipment['warehouse_name']; ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Destination:</th>
                            <td><?php echo htmlspecialchars($shipment['destination_address']); ?></td>
                        </tr>
                        <?php if ($shipment['vehicle_number']): ?>
                        <tr>
                            <th>Vehicle:</th>
                            <td>
                                <span class="badge bg-info"><?php echo $shipment['vehicle_number']; ?></span>
                                <?php if (!empty($shipment['vehicle_type'])): ?>
                                <small class="text-muted">(<?php echo ucfirst($shipment['vehicle_type']); ?>)</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                        <?php if ($shipment['driver_name']): ?>
                        <tr>
                            <th>Driver:</th>
                            <td>
                                <?php echo htmlspecialchars($shipment['driver_name']); ?>
                                <?php if (!empty($shipment['driver_phone'])): ?>
                                <br><small class="text-muted"><i class="fas fa-phone me-1"></i><?php echo $shipment['driver_phone']; ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <th>Created:</th>
                            <td>
                                <i class="far fa-calendar-alt me-1"></i><?php echo date('M d, Y', strtotime($shipment['created_at'])); ?>
                                <br><small class="text-muted"><?php echo date('g:i A', strtotime($shipment['created_at'])); ?></small>
                            </td>
                        </tr>
                    </table>
                    
                    <?php if (isCustomer() && $shipment['customer_id'] == $_SESSION['user_id']): ?>
                        <hr>
                        <a href="customer_view_shipment.php?id=<?php echo $shipment['id']; ?>" 
                           class="btn btn-primary w-100">
                            <i class="fas fa-eye me-2"></i>View Full Details
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Quick Actions Card -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <div class="d-flex align-items-center">
                        <div class="icon-circle bg-warning bg-opacity-10 me-3">
                            <i class="fas fa-bolt text-warning"></i>
                        </div>
                        <h5 class="fw-bold mb-0">Quick Actions</h5>
                    </div>
                </div>
                <div class="card-body p-4">
                    <div class="d-grid gap-2">
                        <button class="btn btn-outline-primary btn-lg action-btn" onclick="window.print()">
                            <i class="fas fa-print me-2"></i>Print Details
                        </button>
                        <button class="btn btn-outline-success btn-lg action-btn" onclick="shareTracking()">
                            <i class="fas fa-share-alt me-2"></i>Share Tracking
                        </button>
                        <button class="btn btn-outline-info btn-lg action-btn" onclick="refreshTracking()">
                            <i class="fas fa-sync-alt me-2"></i>Refresh Status
                        </button>
                        <button class="btn btn-outline-secondary btn-lg action-btn" onclick="copyTrackingNumber()">
                            <i class="fas fa-copy me-2"></i>Copy Tracking #
                        </button>
                        <?php if (isAdmin()): ?>
                            <a href="admin_edit_shipment.php?id=<?php echo $shipment['id']; ?>" 
                               class="btn btn-outline-warning btn-lg action-btn">
                                <i class="fas fa-edit me-2"></i>Edit Shipment
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Delivery Estimate Card -->
            <?php if ($shipment['estimated_delivery_time']): ?>
            <div class="card shadow-sm border-0 mt-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center">
                        <div class="icon-circle bg-success bg-opacity-10 me-3">
                            <i class="fas fa-clock text-success"></i>
                        </div>
                        <div class="flex-grow-1">
                            <small class="text-muted d-block">Estimated Delivery</small>
                            <strong class="fs-5">
                                <?php 
                                $days_left = ceil((strtotime($shipment['estimated_delivery_time']) - time()) / 86400);
                                if ($days_left > 0) {
                                    echo $days_left . ' day' . ($days_left > 1 ? 's' : '') . ' from now';
                                } elseif ($days_left == 0) {
                                    echo 'Today';
                                } else {
                                    echo 'Overdue by ' . abs($days_left) . ' days';
                                }
                                ?>
                            </strong>
                        </div>
                        <div class="text-end">
                            <small class="text-muted"><?php echo date('M d', strtotime($shipment['estimated_delivery_time'])); ?></small>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Map Card -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center">
                    <div class="d-flex align-items-center">
                        <div class="icon-circle bg-primary bg-opacity-10 me-3">
                            <i class="fas fa-map-marked-alt text-primary"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0">Live Tracking Map</h5>
                            <small class="text-muted">Real-time location tracking</small>
                        </div>
                    </div>
                    <div class="ms-auto mt-2 mt-sm-0">
                        <span class="badge bg-success me-1 p-2">● Active</span>
                        <span class="badge bg-warning me-1 p-2">● In Transit</span>
                        <span class="badge bg-danger p-2">● Delayed</span>
                    </div>
                </div>
                <div class="card-body p-2">
                    <div id="trackingMap" class="tracking-map" style="height: 450px; border-radius: 8px;"></div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($shipment): ?>
<!-- Leaflet CSS & JS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
// Initialize map
var map = L.map('trackingMap').setView([4.0511, 9.7679], 6);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap | TrackMaster Cameroon',
    maxZoom: 19
}).addTo(map);

// Cameroon boundary
var cameroonBounds = L.rectangle([[2.0, 8.5], [13.0, 16.0]], {
    color: "#c49b3f",
    weight: 2,
    fill: false,
    dashArray: "5, 5",
    opacity: 0.7
}).addTo(map);
cameroonBounds.bindPopup("<b>Cameroon</b><br>Central African Logistics Hub");

// Array to hold markers for bounds
var markers = [];
var hasValidCoords = false;

// Add markers for tracking events
<?php 
$valid_events = 0;
foreach (array_slice($tracking_events, 0, 10) as $event): 
    if (!empty($event['latitude']) && !empty($event['longitude'])): 
        $valid_events++;
        $hasValidCoords = true;
?>
    var marker = L.marker([<?php echo $event['latitude']; ?>, <?php echo $event['longitude']; ?>])
        .addTo(map)
        .bindPopup(`
            <div style="font-family: Inter, sans-serif; min-width: 200px;">
                <strong style="color: #0a2a44;"><?php echo addslashes($event['location_name'] ?? 'Location Update'); ?></strong><br>
                <small style="color: #666;"><?php echo date('M d, Y H:i', strtotime($event['event_time'])); ?></small><br>
                <small><?php echo addslashes($event['description'] ?? ''); ?></small>
            </div>
        `);
    markers.push(marker);
<?php 
    endif; 
endforeach; 
?>

// If no valid coordinates, add Cameroon cities
<?php if (!$hasValidCoords): ?>
    var cities = [
        { name: "Douala", lat: 4.0511, lng: 9.7679, desc: "Economic Capital" },
        { name: "Yaoundé", lat: 3.8480, lng: 11.5021, desc: "Political Capital" },
        { name: "Garoua", lat: 9.3000, lng: 13.3833, desc: "Northern Hub" },
        { name: "Bamenda", lat: 5.9597, lng: 10.1458, desc: "Northwest Hub" },
        { name: "Maroua", lat: 10.5833, lng: 14.3167, desc: "Far North Hub" }
    ];
    
    cities.forEach(function(city) {
        var marker = L.marker([city.lat, city.lng]).addTo(map)
            .bindPopup(`<b>${city.name}</b><br>${city.desc}`);
        markers.push(marker);
    });
<?php endif; ?>

// If we have <?php echo $valid_events; ?> valid GPS coordinates, show them
<?php if ($valid_events > 0): ?>
    // Add route line between markers if multiple points
    <?php if ($valid_events > 1): ?>
        var routePoints = [
            <?php 
            $points = [];
            foreach (array_reverse(array_slice($tracking_events, 0, 10)) as $event):
                if (!empty($event['latitude']) && !empty($event['longitude'])):
                    $points[] = "[{$event['latitude']}, {$event['longitude']}]";
                endif;
            endforeach;
            echo implode(',', $points);
            ?>
        ];
        
        var routeLine = L.polyline(routePoints, {
            color: "#c49b3f",
            weight: 3,
            opacity: 0.7,
            dashArray: "5, 8"
        }).addTo(map);
        markers.push(routeLine);
    <?php endif; ?>
<?php endif; ?>

// Fit map to show all markers
if (markers.length > 0) {
    var group = L.featureGroup(markers);
    map.fitBounds(group.getBounds().pad(0.2));
} else {
    map.setView([4.0511, 9.7679], 6);
}

// Add scale bar
L.control.scale({ imperial: false, metric: true }).addTo(map);

// Add fullscreen button (optional)
// L.control.fullscreen().addTo(map);

// Share tracking function
function shareTracking() {
    const trackingNumber = '<?php echo $shipment['tracking_number']; ?>';
    const url = window.location.href;
    
    if (navigator.share) {
        navigator.share({
            title: 'TrackMaster Shipment',
            text: `Track shipment ${trackingNumber}`,
            url: url
        }).catch(console.error);
    } else {
        // Fallback - copy to clipboard
        copyToClipboard(url, 'Tracking link copied to clipboard!');
    }
}

// Copy tracking number
function copyTrackingNumber() {
    const trackingNumber = '<?php echo $shipment['tracking_number']; ?>';
    copyToClipboard(trackingNumber, 'Tracking number copied to clipboard!');
}

// Generic copy function
function copyToClipboard(text, successMessage) {
    navigator.clipboard.writeText(text).then(function() {
        showNotification('success', successMessage);
    }).catch(function() {
        alert('Copy failed. Please copy manually.');
    });
}

// Show notification
function showNotification(type, message) {
    // Create notification container if it doesn't exist
    let container = document.getElementById('notification-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'notification-container';
        container.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        `;
        document.body.appendChild(container);
    }
    
    // Create notification
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show`;
    notification.role = 'alert';
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'info-circle'} me-2"></i>
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    // Add to container
    container.appendChild(notification);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// Refresh tracking
function refreshTracking() {
    const btn = document.querySelector('.btn-outline-info');
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Refreshing...';
    btn.disabled = true;
    
    location.reload();
}

// Clear search
function clearSearch() {
    window.location.href = 'track.php';
}

// Loading state for track button
document.getElementById('trackingForm')?.addEventListener('submit', function(e) {
    const btn = document.getElementById('trackBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Searching...';
    btn.disabled = true;
});

// Auto-focus on input if empty
document.addEventListener('DOMContentLoaded', function() {
    const input = document.getElementById('trackingInput');
    if (input && !input.value) {
        input.focus();
    }
});
</script>
<?php endif; ?>

<style>
/* Custom styling for track page */
:root {
    --primary: #0a2a44;
    --secondary: #c49b3f;
    --success: #2e7d32;
    --info: #0288d1;
    --warning: #ed6c02;
    --danger: #d32f2f;
    --light: #f8f9fa;
    --dark: #1e1e2d;
}

/* Search card animation */
.search-card {
    transition: all 0.3s ease;
}

.search-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(10, 42, 68, 0.15) !important;
}

/* Gradient background for status banner */
.bg-gradient-primary {
    background: linear-gradient(135deg, var(--primary) 0%, #1e3a5f 100%);
}

/* Status icon */
.status-icon {
    width: 60px;
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 50%;
}

/* Progress steps */
.progress-steps {
    display: flex;
    justify-content: space-between;
    margin: 20px 0;
    position: relative;
}

.progress-steps::before {
    content: '';
    position: absolute;
    top: 15px;
    left: 0;
    right: 0;
    height: 2px;
    background: rgba(255, 255, 255, 0.3);
    z-index: 1;
}

.step {
    position: relative;
    z-index: 2;
    text-align: center;
    flex: 1;
}

.step-icon {
    width: 35px;
    height: 35px;
    background: rgba(255, 255, 255, 0.3);
    border: 2px solid rgba(255, 255, 255, 0.5);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 8px;
    font-weight: 600;
    color: white;
}

.step.completed .step-icon {
    background: var(--success);
    border-color: var(--success);
}

.step-label {
    font-size: 0.75rem;
    color: rgba(255, 255, 255, 0.8);
}

/* Icon circle */
.icon-circle {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
}

/* Timeline styling */
.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 15px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: var(--border-color);
}

.timeline-item {
    position: relative;
    margin-bottom: 25px;
}

.timeline-marker {
    position: absolute;
    left: -31px;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: var(--primary);
    border: 3px solid white;
    box-shadow: 0 0 0 2px var(--primary);
    z-index: 2;
    transition: all 0.3s ease;
}

.timeline-marker.current {
    background: var(--success);
    box-shadow: 0 0 0 2px var(--success);
    animation: pulse 2s infinite;
}

.timeline-marker.alert {
    background: var(--danger);
    box-shadow: 0 0 0 2px var(--danger);
}

@keyframes pulse {
    0% {
        box-shadow: 0 0 0 0 rgba(46, 125, 50, 0.7);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(46, 125, 50, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(46, 125, 50, 0);
    }
}

.timeline-content {
    padding-bottom: 5px;
}

.timeline-content .card {
    transition: all 0.3s ease;
    border-left: 3px solid transparent;
}

.timeline-content .card:hover {
    transform: translateX(5px);
    border-left-color: var(--primary);
    box-shadow: 0 5px 20px rgba(0,0,0,0.1) !important;
}

/* Detail items */
.detail-item {
    padding: 10px;
    background: var(--light);
    border-radius: 8px;
    transition: all 0.3s ease;
}

.detail-item:hover {
    background: #f0f2f5;
}

/* Summary card */
.summary-card {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}

/* Action buttons */
.action-btn {
    transition: all 0.3s ease;
    border-width: 2px;
}

.action-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}

/* Empty state */
.empty-state-icon {
    width: 80px;
    height: 80px;
    background: var(--light);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
}

/* Map container */
.tracking-map {
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid var(--border-color);
}

/* Print styles */
@media print {
    .btn, .card-header, footer, nav, .quick-actions, .progress-steps, .action-btn {
        display: none !important;
    }
    .card {
        border: 1px solid #ddd !important;
        box-shadow: none !important;
    }
    .timeline-marker {
        print-color-adjust: exact;
        -webkit-print-color-adjust: exact;
    }
}

/* Responsive */
@media (max-width: 768px) {
    .timeline {
        padding-left: 20px;
    }
    .timeline-marker {
        left: -26px;
        width: 12px;
        height: 12px;
    }
    .status-icon {
        width: 45px;
        height: 45px;
    }
    .status-icon i {
        font-size: 1.5rem;
    }
    .progress-steps {
        flex-wrap: wrap;
    }
    .step {
        margin-bottom: 10px;
    }
}

/* Loading spinner */
.fa-spinner {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Notification styling */
#notification-container {
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
}

#notification-container .alert {
    min-width: 300px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    border: none;
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}
</style>

<?php
// Close public tracking container if needed
if (!isLoggedIn()) {
    echo '</div>';
}
include 'includes/footer_main.php';
?>