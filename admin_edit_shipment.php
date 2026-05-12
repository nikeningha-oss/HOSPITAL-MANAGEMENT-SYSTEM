<?php
/**
 * =====================================================
 * ADMIN EDIT SHIPMENT - Modify shipment details
 * =====================================================
 */

require_once 'includes/config.php';

if (!isAdmin()) {
    redirect('/admin_login.php');
}

$page_title = 'Edit Shipment';
$message = '';
$error = '';

// Get shipment ID from URL
$shipment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$shipment_id) {
    $_SESSION['flash_error'] = "No shipment specified";
    redirect('/admin_shipments.php');
}

// Get shipment details
$stmt = $pdo->prepare("SELECT * FROM shipments WHERE id = ?");
$stmt->execute([$shipment_id]);
$shipment = $stmt->fetch();

if (!$shipment) {
    $_SESSION['flash_error'] = "Shipment not found";
    redirect('/admin_shipments.php');
}

// Get customers, vehicles, drivers for dropdowns
$customers = $pdo->query("
    SELECT id, first_name, last_name, email 
    FROM users 
    WHERE role = 'customer' AND is_active = 1 
    ORDER BY first_name
")->fetchAll();

$vehicles = $pdo->query("
    SELECT id, vehicle_number, type, status 
    FROM vehicles 
    ORDER BY vehicle_number
")->fetchAll();

$drivers = $pdo->query("
    SELECT id, first_name, last_name 
    FROM users 
    WHERE role = 'driver' AND is_active = 1 
    ORDER BY first_name
")->fetchAll();

$warehouses = $pdo->query("
    SELECT id, name, address, city 
    FROM warehouses 
    ORDER BY city, name
")->fetchAll();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
    $customer_name = sanitize($_POST['customer_name']);
    $customer_email = sanitize($_POST['customer_email']);
    $customer_phone = sanitize($_POST['customer_phone']);
    
    $item_name = sanitize($_POST['item_name']);
    $item_description = sanitize($_POST['item_description']);
    $item_weight = !empty($_POST['item_weight']) ? (float)$_POST['item_weight'] : null;
    $item_value = !empty($_POST['item_value']) ? (float)$_POST['item_value'] : null;
    $is_fragile = isset($_POST['is_fragile']) ? 1 : 0;
    
    $origin_warehouse_id = !empty($_POST['origin_warehouse_id']) ? (int)$_POST['origin_warehouse_id'] : null;
    $origin_address = sanitize($_POST['origin_address']);
    $origin_city = sanitize($_POST['origin_city']);
    
    $destination_address = sanitize($_POST['destination_address']);
    $destination_city = sanitize($_POST['destination_city']);
    
    $assigned_vehicle_id = !empty($_POST['assigned_vehicle_id']) ? (int)$_POST['assigned_vehicle_id'] : null;
    $assigned_driver_id = !empty($_POST['assigned_driver_id']) ? (int)$_POST['assigned_driver_id'] : null;
    
    $status = sanitize($_POST['status']);
    $estimated_delivery = !empty($_POST['estimated_delivery']) ? $_POST['estimated_delivery'] : null;
    $actual_delivery = !empty($_POST['actual_delivery']) ? $_POST['actual_delivery'] : null;
    $notes = sanitize($_POST['notes']);
    
    // Validate
    if (empty($item_name) || empty($origin_address) || empty($destination_address)) {
        $error = "Please fill in all required fields";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Update shipment
            $stmt = $pdo->prepare("
                UPDATE shipments SET
                    customer_id = ?, customer_name = ?, customer_email = ?, customer_phone = ?,
                    item_name = ?, item_description = ?, item_weight = ?, item_value = ?, is_fragile = ?,
                    origin_warehouse_id = ?, origin_address = ?, origin_city = ?,
                    destination_address = ?, destination_city = ?,
                    assigned_vehicle_id = ?, assigned_driver_id = ?,
                    status = ?, estimated_delivery_time = ?, actual_delivery_time = ?, notes = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            
            $stmt->execute([
                $customer_id, $customer_name, $customer_email, $customer_phone,
                $item_name, $item_description, $item_weight, $item_value, $is_fragile,
                $origin_warehouse_id, $origin_address, $origin_city,
                $destination_address, $destination_city,
                $assigned_vehicle_id, $assigned_driver_id,
                $status, $estimated_delivery, $actual_delivery, $notes,
                $shipment_id
            ]);
            
            // If status changed to delivered, update actual delivery time
            if ($status === 'delivered' && empty($actual_delivery)) {
                $pdo->prepare("UPDATE shipments SET actual_delivery_time = NOW() WHERE id = ?")
                    ->execute([$shipment_id]);
            }
            
            // Log the update
            $pdo->prepare("
                INSERT INTO activity_log (user_id, action, description, created_at)
                VALUES (?, 'shipment_updated', ?, NOW())
            ")->execute([$_SESSION['user_id'], "Shipment ID $shipment_id updated"]);
            
            $pdo->commit();
            
            $_SESSION['flash_success'] = "Shipment updated successfully!";
            redirect('/admin_view_shipment.php?id=' . $shipment_id);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Update failed: " . $e->getMessage();
        }
    }
}

include 'includes/header_main.php';
include 'includes/header_admin.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="fas fa-edit me-2" style="color: var(--secondary);"></i>
            Edit Shipment
        </h2>
        <p class="text-muted mb-0">
            Tracking #: <strong><?php echo htmlspecialchars($shipment['tracking_number']); ?></strong>
        </p>
    </div>
    <div class="btn-group">
        <a href="admin_view_shipment.php?id=<?php echo $shipment_id; ?>" class="btn btn-outline-primary">
            <i class="fas fa-eye me-2"></i>View
        </a>
        <a href="track.php?track=<?php echo $shipment['tracking_number']; ?>" class="btn btn-outline-success">
            <i class="fas fa-map-marker-alt me-2"></i>Track
        </a>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h5 class="fw-bold mb-0">
            <i class="fas fa-box me-2" style="color: var(--primary);"></i>
            Shipment Information
        </h5>
    </div>
    <div class="card-body p-4">
        <form method="POST" id="editShipmentForm">
            <!-- Customer Information -->
            <h6 class="fw-bold mb-3" style="color: var(--primary);">1. Customer Information</h6>
            <div class="row mb-4">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Select Customer</label>
                    <select name="customer_id" class="form-select" id="customerSelect">
                        <option value="">-- Select Customer --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?php echo $c['id']; ?>" 
                                    data-name="<?php echo htmlspecialchars($c['first_name'] . ' ' . $c['last_name']); ?>"
                                    data-email="<?php echo htmlspecialchars($c['email']); ?>"
                                    <?php echo $c['id'] == $shipment['customer_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['first_name'] . ' ' . $c['last_name'] . ' - ' . $c['email']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-4 mb-3">
                    <label class="form-label">Customer Name *</label>
                    <input type="text" name="customer_name" class="form-control" 
                           id="customerName" value="<?php echo htmlspecialchars($shipment['customer_name']); ?>" required>
                </div>
                
                <div class="col-md-4 mb-3">
                    <label class="form-label">Customer Email</label>
                    <input type="email" name="customer_email" class="form-control" 
                           id="customerEmail" value="<?php echo htmlspecialchars($shipment['customer_email']); ?>">
                </div>
                
                <div class="col-md-4 mb-3">
                    <label class="form-label">Customer Phone</label>
                    <input type="text" name="customer_phone" class="form-control" 
                           value="<?php echo htmlspecialchars($shipment['customer_phone']); ?>">
                </div>
            </div>
            
            <!-- Item Information -->
            <h6 class="fw-bold mb-3" style="color: var(--primary);">2. Item Information</h6>
            <div class="row mb-4">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Item Name *</label>
                    <input type="text" name="item_name" class="form-control" 
                           value="<?php echo htmlspecialchars($shipment['item_name']); ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="item_description" class="form-control" rows="2"><?php echo htmlspecialchars($shipment['item_description']); ?></textarea>
                </div>
                
                <div class="col-md-3 mb-3">
                    <label class="form-label">Weight (kg)</label>
                    <input type="number" name="item_weight" class="form-control" step="0.01" 
                           value="<?php echo $shipment['item_weight']; ?>">
                </div>
                
                <div class="col-md-3 mb-3">
                    <label class="form-label">Value (XAF)</label>
                    <input type="number" name="item_value" class="form-control" step="1000" 
                           value="<?php echo $shipment['item_value']; ?>">
                </div>
                
                <div class="col-md-3 mb-3">
                    <div class="form-check mt-4">
                        <input type="checkbox" name="is_fragile" class="form-check-input" id="isFragile"
                               <?php echo $shipment['is_fragile'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="isFragile">Fragile Item</label>
                    </div>
                </div>
            </div>
            
            <!-- Route Information -->
            <h6 class="fw-bold mb-3" style="color: var(--primary);">3. Route Information</h6>
            <div class="row mb-4">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Origin Warehouse</label>
                    <select name="origin_warehouse_id" class="form-select" id="warehouseSelect">
                        <option value="">-- Manual Entry --</option>
                        <?php foreach ($warehouses as $w): ?>
                            <option value="<?php echo $w['id']; ?>" 
                                    data-address="<?php echo htmlspecialchars($w['address']); ?>"
                                    data-city="<?php echo htmlspecialchars($w['city']); ?>"
                                    <?php echo $w['id'] == $shipment['origin_warehouse_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($w['name'] . ' - ' . $w['city']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-4 mb-3">
                    <label class="form-label">Origin Address *</label>
                    <input type="text" name="origin_address" class="form-control" 
                           id="originAddress" value="<?php echo htmlspecialchars($shipment['origin_address']); ?>" required>
                </div>
                
                <div class="col-md-4 mb-3">
                    <label class="form-label">Origin City *</label>
                    <input type="text" name="origin_city" class="form-control" 
                           id="originCity" value="<?php echo htmlspecialchars($shipment['origin_city']); ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">Destination Address *</label>
                    <input type="text" name="destination_address" class="form-control" 
                           value="<?php echo htmlspecialchars($shipment['destination_address']); ?>" required>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">Destination City *</label>
                    <input type="text" name="destination_city" class="form-control" 
                           value="<?php echo htmlspecialchars($shipment['destination_city']); ?>" required>
                </div>
            </div>
            
            <!-- Assignment & Status -->
            <h6 class="fw-bold mb-3" style="color: var(--primary);">4. Assignment & Status</h6>
            <div class="row mb-4">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Assign Vehicle</label>
                    <select name="assigned_vehicle_id" class="form-select">
                        <option value="">-- Not Assigned --</option>
                        <?php foreach ($vehicles as $v): ?>
                            <option value="<?php echo $v['id']; ?>"
                                    <?php echo $v['id'] == $shipment['assigned_vehicle_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($v['vehicle_number'] . ' (' . $v['type'] . ') - ' . $v['status']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-4 mb-3">
                    <label class="form-label">Assign Driver</label>
                    <select name="assigned_driver_id" class="form-select">
                        <option value="">-- Not Assigned --</option>
                        <?php foreach ($drivers as $d): ?>
                            <option value="<?php echo $d['id']; ?>"
                                    <?php echo $d['id'] == $shipment['assigned_driver_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($d['first_name'] . ' ' . $d['last_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-4 mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select" id="statusSelect">
                        <option value="pending" <?php echo $shipment['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="in_transit" <?php echo $shipment['status'] == 'in_transit' ? 'selected' : ''; ?>>In Transit</option>
                        <option value="delivered" <?php echo $shipment['status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                        <option value="delayed" <?php echo $shipment['status'] == 'delayed' ? 'selected' : ''; ?>>Delayed</option>
                        <option value="cancelled" <?php echo $shipment['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
            </div>
            
            <!-- Dates -->
            <div class="row mb-4">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Estimated Delivery Date</label>
                    <input type="date" name="estimated_delivery" class="form-control" 
                           value="<?php echo $shipment['estimated_delivery_time'] ? date('Y-m-d', strtotime($shipment['estimated_delivery_time'])) : ''; ?>">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">Actual Delivery Date</label>
                    <input type="date" name="actual_delivery" class="form-control" 
                           value="<?php echo $shipment['actual_delivery_time'] ? date('Y-m-d', strtotime($shipment['actual_delivery_time'])) : ''; ?>"
                           id="actualDeliveryDate"
                           <?php echo $shipment['status'] != 'delivered' ? 'disabled' : ''; ?>>
                </div>
            </div>
            
            <!-- Notes -->
            <h6 class="fw-bold mb-3" style="color: var(--primary);">5. Additional Notes</h6>
            <div class="row mb-4">
                <div class="col-12">
                    <textarea name="notes" class="form-control" rows="3"><?php echo htmlspecialchars($shipment['notes']); ?></textarea>
                </div>
            </div>
            
            <hr>
            
            <div class="d-flex justify-content-end gap-2">
                <a href="admin_view_shipment.php?id=<?php echo $shipment_id; ?>" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save me-2"></i>Update Shipment
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Customer select auto-fill
document.getElementById('customerSelect').addEventListener('change', function() {
    const selected = this.options[this.selectedIndex];
    if (this.value) {
        document.getElementById('customerName').value = selected.dataset.name || '';
        document.getElementById('customerEmail').value = selected.dataset.email || '';
    }
});

// Warehouse select auto-fill
document.getElementById('warehouseSelect').addEventListener('change', function() {
    const selected = this.options[this.selectedIndex];
    if (this.value) {
        document.getElementById('originAddress').value = selected.dataset.address || '';
        document.getElementById('originCity').value = selected.dataset.city || '';
    }
});

// Status change handler
document.getElementById('statusSelect').addEventListener('change', function() {
    const actualDate = document.getElementById('actualDelivery