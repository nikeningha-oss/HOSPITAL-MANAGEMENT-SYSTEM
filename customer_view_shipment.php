<?php
/**
 * =====================================================
 * CUSTOMER VIEW SHIPMENT - Detailed shipment view for customers
 * =====================================================
 */

require_once 'includes/config.php';

if (!isCustomer()) {
    redirect('/login.php');
}

$shipment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$shipment_id) {
    $_SESSION['flash_error'] = "No shipment specified";
    redirect('/customer_shipments.php');
}

// Get shipment details (ensure it belongs to this customer)
$stmt = $pdo->prepare("
    SELECT s.*, 
           v.vehicle_number, v.type as vehicle_type,
           CONCAT(u.first_name, ' ', u.last_name) as driver_name,
           u.phone as driver_phone
    FROM shipments s
    LEFT JOIN vehicles v ON s.assigned_vehicle_id = v.id
    LEFT JOIN users u ON s.assigned_driver_id = u.id
    WHERE s.id = ? AND s.customer_id = ?
");
$stmt->execute([$shipment_id, $_SESSION['user_id']]);
$shipment = $stmt->fetch();

if (!$shipment) {
    $_SESSION['flash_error'] = "Shipment not found";
    redirect('/customer_shipments.php');
}

// Get tracking events
$events = $pdo->prepare("
    SELECT * FROM tracking_events 
    WHERE shipment_id = ? 
    ORDER BY event_time DESC
");
$events->execute([$shipment_id]);
$tracking_events = $events->fetchAll();

include 'includes/header_main.php';
include 'includes/header_customer.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">
                <i class="fas fa-box me-2" style="color: var(--secondary);"></i>
                Shipment Details
            </h2>
            <p class="text-muted mb-0">
                Tracking #: <strong><?php echo htmlspecialchars($shipment['tracking_number']); ?></strong>
            </p>
        </div>
        <div class="btn-group">
            <a href="customer_track.php?track=<?php echo $shipment['tracking_number']; ?>" class="btn btn-success">
                <i class="fas fa-map-marker-alt me-2"></i>Track
            </a>
            <a href="customer_shipments.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back
            </a>
        </div>
    </div>
    
    <!-- Status Banner -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-<?php 
                echo $shipment['status'] === 'delivered' ? 'success' : 
                    ($shipment['status'] === 'in_transit' ? 'info' : 
                    ($shipment['status'] === 'delayed' ? 'danger' : 'warning')); 
            ?> text-white border-0 shadow-sm">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <h4 class="text-white mb-2">
                                <i class="fas fa-<?php 
                                    echo $shipment['status'] === 'delivered' ? 'check-circle' : 
                                        ($shipment['status'] === 'in_transit' ? 'truck' : 
                                        ($shipment['status'] === 'delayed' ? 'exclamation-circle' : 'clock')); 
                                ?> me-2"></i>
                                <?php echo ucwords(str_replace('_', ' ', $shipment['status'])); ?>
                            </h4>
                            <p class="text-white-50 mb-0">
                                Last updated: <?php echo !empty($tracking_events) ? date('M d, Y H:i', strtotime($tracking_events[0]['event_time'])) : 'No updates'; ?>
                            </p>
                        </div>
                        <span class="badge bg-light text-dark p-3 fs-6">
                            <i class="fas fa-barcode me-2"></i>
                            <?php echo $shipment['tracking_number']; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Left Column - Shipment Info -->
        <div class="col-lg-5">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">
                        <i class="fas fa-info-circle me-2" style="color: var(--primary);"></i>
                        Shipment Information
                    </h5>
                </div>
                <div class="card-body">
                    <table class="table">
                        <tr>
                            <th style="width: 40%;">Item Name:</th>
                            <td><?php echo htmlspecialchars($shipment['item_name']); ?></td>
                        </tr>
                        <?php if ($shipment['item_description']): ?>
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
                            <th>Value:</th>
                            <td><?php echo $shipment['item_value'] ? number_format($shipment['item_value']) . ' XAF' : 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <th>Fragile:</th>
                            <td><?php echo $shipment['is_fragile'] ? 'Yes' : 'No'; ?></td>
                        </tr>
                    </table>
                </div>
            </div>
            
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">
                        <i class="fas fa-route me-2" style="color: var(--success);"></i>
                        Route Information
                    </h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="text-muted small">ORIGIN</label>
                        <p class="fw-bold mb-0"><?php echo htmlspecialchars($shipment['origin_address']); ?></p>
                        <p class="text-muted"><?php echo htmlspecialchars($shipment['origin_city']); ?></p>
                    </div>
                    
                    <div class="text-center my-2">
                        <i class="fas fa-arrow-down fa-2x text-muted"></i>
                    </div>
                    
                    <div class="mb-3">
                        <label class="text-muted small">DESTINATION</label>
                        <p class="fw-bold mb-0"><?php echo htmlspecialchars($shipment['destination_address']); ?></p>
                        <p class="text-muted"><?php echo htmlspecialchars($shipment['destination_city']); ?></p>
                    </div>
                    
                    <?php if ($shipment['estimated_delivery_time']): ?>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Estimated Delivery:</span>
                        <strong><?php echo date('F j, Y', strtotime($shipment['estimated_delivery_time'])); ?></strong>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($shipment['actual_delivery_time']): ?>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Actual Delivery:</span>
                        <strong><?php echo date('F j, Y', strtotime($shipment['actual_delivery_time'])); ?></strong>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($shipment['vehicle_number'] || $shipment['driver_name']): ?>
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-bold mb-0">
                        <i class="fas fa-truck me-2" style="color: var(--info);"></i>
                        Assignment
                    </h5>
                </div>
                <div class="card-body">
                    <?php if ($shipment['vehicle_number']): ?>
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-light rounded-circle p-2 me-3">
                            <i class="fas fa-truck text-primary"></i>
                        </div>
                        <div>
                            <small class="text-muted">Vehicle</small>
                            <p class="fw-bold mb-0"><?php echo $shipment['vehicle_number']; ?></p>
                            <small class="text-muted"><?php echo ucfirst($shipment['vehicle_type'] ?? 'Truck'); ?></small>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($shipment['driver_name']): ?>
                    <div class="d-flex align-items-center">
                        <div class="bg-light rounded-circle p-2 me-3">
                            <i class="fas fa-user text-success"></i>
                        </div>
                        <div>
                            <small class="text-muted">Driver</small>
                            <p class="fw-bold mb-0"><?php echo $shipment['driver_name']; ?></p>
                            <small class="text-muted"><?php echo $shipment['driver_phone'] ?? 'No phone'; ?></small>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Right Column - Tracking Timeline -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">
                        <i class="fas fa-history me-2" style="color: var(--secondary);"></i>
                        Tracking History
                    </h5>
                    <span class="badge bg-light text-dark"><?php echo count($tracking_events); ?> events</span>
                </div>
                <div class="card-body">
                    <?php if (empty($tracking_events)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-clock fa-4x text-muted mb-3"></i>
                            <p class="text-muted">No tracking events yet</p>
                        </div>
                    <?php else: ?>
                        <div class="timeline">
                            <?php foreach ($tracking_events as $index => $event): ?>
                                <div class="timeline-item">
                                    <div class="timeline-marker <?php echo $index === 0 ? 'current' : ''; ?>"></div>
                                    <div class="timeline-content card border-0 bg-light">
                                        <div class="card-body p-3">
                                            <div class="d-flex justify-content-between">
                                                <h6 class="fw-bold mb-2">
                                                    <i class="fas fa-map-pin me-2" style="color: var(--secondary);"></i>
                                                    <?php echo htmlspecialchars($event['location_name'] ?? 'Location Update'); ?>
                                                </h6>
                                                <span class="badge bg-<?php echo $index === 0 ? 'success' : 'secondary'; ?>">
                                                    <?php echo $index === 0 ? 'Current' : 'Past'; ?>
                                                </span>
                                            </div>
                                            <p class="mb-2 small">
                                                <?php echo htmlspecialchars($event['description'] ?? 'Shipment status updated'); ?>
                                            </p>
                                            <div class="text-muted small">
                                                <i class="far fa-clock me-2"></i>
                                                <?php echo date('F j, Y \a\t g:i A', strtotime($event['event_time'])); ?>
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
    </div>
</div>

<style>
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
    margin-bottom: 20px;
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
}
.timeline-marker.current {
    background: var(--success);
    box-shadow: 0 0 0 2px var(--success);
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0% { box-shadow: 0 0 0 0 rgba(46,125,50,0.7); }
    70% { box-shadow: 0 0 0 10px rgba(46,125,50,0); }
    100% { box-shadow: 0 0 0 0 rgba(46,125,50,0); }
}
.timeline-content {
    transition: transform 0.2s;
}
.timeline-content:hover {
    transform: translateX(5px);
}
</style>

<?php include 'includes/footer_main.php'; ?>