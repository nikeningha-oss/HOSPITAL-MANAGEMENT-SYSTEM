<?php
/**
 * =====================================================
 * ADMIN VIEW SHIPMENT - Detailed shipment information
 * =====================================================
 */

require_once 'includes/config.php';

if (!isAdmin()) {
    redirect('/admin_login.php');
}

$shipment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$shipment_id) {
    $_SESSION['flash_error'] = "No shipment specified";
    redirect('/admin_shipments.php');
}

// Get shipment details
$stmt = $pdo->prepare("
    SELECT s.*, 
           v.vehicle_number, v.type as vehicle_type,
           CONCAT(u.first_name, ' ', u.last_name) as driver_name,
           u.phone as driver_phone, u.email as driver_email,
           c.first_name as customer_first, c.last_name as customer_last,
           c.email as customer_email, c.phone as customer_phone
    FROM shipments s
    LEFT JOIN vehicles v ON s.assigned_vehicle_id = v.id
    LEFT JOIN users u ON s.assigned_driver_id = u.id
    LEFT JOIN users c ON s.customer_id = c.id
    WHERE s.id = ?
");
$stmt->execute([$shipment_id]);
$shipment = $stmt->fetch();

if (!$shipment) {
    $_SESSION['flash_error'] = "Shipment not found";
    redirect('/admin_shipments.php');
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
include 'includes/header_admin.php';
?>

<!-- Page Header -->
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
        <a href="admin_shipments.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back
        </a>
        <a href="admin_edit_shipment.php?id=<?php echo $shipment_id; ?>" class="btn btn-primary">
            <i class="fas fa-edit me-2"></i>Edit
        </a>
        <a href="track.php?track=<?php echo $shipment['tracking_number']; ?>" class="btn btn-success">
            <i class="fas fa-map-marker-alt me-2"></i>Track
        </a>
    </div>
</div>

<?php include 'includes/footer_main.php'; ?>