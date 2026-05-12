<?php
/**
 * =====================================================
 * ADMIN CREATE SHIPMENT - With customer auto-fill
 * Admin can select any customer from the system
 * =====================================================
 */

require_once 'includes/config.php';

if (!isAdmin()) {
    redirect('/admin_login.php');
}

$page_title = 'Create Shipment';
$success = '';
$error = '';

// Generate unique tracking number
function generateTrackingNumber($pdo) {
    $prefix = 'LGS';
    $year = date('y');
    $month = date('m');
    
    do {
        $random = str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        $tracking = $prefix . $year . $month . $random;
        
        $stmt = $pdo->prepare("SELECT id FROM shipments WHERE tracking_number = ?");
        $stmt->execute([$tracking]);
    } while ($stmt->fetch());
    
    return $tracking;
}

// Get ALL customers from the system (approved customers only)
$customers = $pdo->query("
    SELECT id, first_name, last_name, email, phone 
    FROM users 
    WHERE role = 'customer' AND is_active = 1 AND (approval_status = 'approved' OR approval_status IS NULL)
    ORDER BY first_name, last_name
")->fetchAll();

// Get vehicles and drivers
$vehicles = $pdo->query("
    SELECT id, vehicle_number, type 
    FROM vehicles 
    WHERE status = 'available' 
    ORDER BY vehicle_number
")->fetchAll();

$drivers = $pdo->query("
    SELECT id, first_name, last_name 
    FROM users 
    WHERE role = 'driver' AND is_active = 1 AND (approval_status = 'approved' OR approval_status IS NULL)
    ORDER BY first_name
")->fetchAll();

$warehouses = $pdo->query("
    SELECT id, name, address, city 
    FROM warehouses 
    ORDER BY city, name
")->fetchAll();

// Group customers by first letter for better organization
$customers_by_letter = [];
foreach ($customers as $c) {
    $letter = strtoupper(substr($c['first_name'], 0, 1));
    $customers_by_letter[$letter][] = $c;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tracking_number = generateTrackingNumber($pdo);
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
    
    $estimated_delivery = !empty($_POST['estimated_delivery']) ? $_POST['estimated_delivery'] : null;
    $notes = sanitize($_POST['notes']);
    
    // Validate
    if (empty($item_name) || empty($origin_address) || empty($destination_address)) {
        $error = "Please fill in all required fields";
    } elseif (empty($customer_name)) {
        $error = "Customer name is required";
    } else {
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                INSERT INTO shipments (
                    tracking_number, customer_id, customer_name, customer_email, customer_phone,
                    item_name, item_description, item_weight, item_value, is_fragile,
                    origin_warehouse_id, origin_address, origin_city,
                    destination_address, destination_city,
                    assigned_vehicle_id, assigned_driver_id,
                    estimated_delivery_time, notes, status, created_by, created_at
                ) VALUES (
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?,
                    ?, ?,
                    ?, ?,
                    ?, ?, 'pending', ?, NOW()
                )
            ");
            
            $stmt->execute([
                $tracking_number, $customer_id, $customer_name, $customer_email, $customer_phone,
                $item_name, $item_description, $item_weight, $item_value, $is_fragile,
                $origin_warehouse_id, $origin_address, $origin_city,
                $destination_address, $destination_city,
                $assigned_vehicle_id, $assigned_driver_id,
                $estimated_delivery, $notes, $_SESSION['user_id']
            ]);
            
            $shipment_id = $pdo->lastInsertId();
            
            // If vehicle assigned, update its status
            if ($assigned_vehicle_id) {
                $pdo->prepare("UPDATE vehicles SET status = 'in_transit' WHERE id = ?")->execute([$assigned_vehicle_id]);
            }
            
            // Create initial tracking event
            $pdo->prepare("
                INSERT INTO tracking_events (
                    tracking_number, shipment_id, location_name, description, event_type, event_time
                ) VALUES (?, ?, ?, 'Shipment created', 'status_change', NOW())
            ")->execute([$tracking_number, $shipment_id, $origin_city]);
            
            $pdo->commit();
            
            $_SESSION['flash_success'] = "Shipment created successfully! Tracking Number: $tracking_number";
            redirect('/admin_view_shipment.php?id=' . $shipment_id);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error creating shipment: " . $e->getMessage();
        }
    }
}

include 'includes/header_main.php';
include 'includes/header_admin.php';
?>

<div class="container-fluid">
    <h2 class="mb-4">
        <i class="fas fa-plus-circle me-2" style="color: var(--secondary);"></i>
        Create New Shipment
    </h2>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <i class="fas fa-box me-2"></i>
            Shipment Information
        </div>
        <div class="card-body">
            <form method="POST" action="" id="shipmentForm">
                <!-- Customer Information - ENHANCED with auto-fill -->
                <h5 class="mb-3" style="color: var(--primary);">1. Customer Information</h5>
                <div class="row mb-4">
                    <div class="col-md-8 mb-3">
                        <label class="form-label">Select Existing Customer</label>
                        <div class="input-group">
                            <span class="input-group-text bg-primary text-white">
                                <i class="fas fa-users"></i>
                            </span>
                            <select name="customer_id" class="form-select" id="customerSelect">
                                <option value="">-- Select a customer (auto-fills details) --</option>
                                <?php if (!empty($customers)): ?>
                                    <?php foreach ($customers_by_letter as $letter => $letter_customers): ?>
                                        <optgroup label="<?php echo $letter; ?>">
                                            <?php foreach ($letter_customers as $c): ?>
                                                <option value="<?php echo $c['id']; ?>" 
                                                        data-name="<?php echo htmlspecialchars($c['first_name'] . ' ' . $c['last_name']); ?>"
                                                        data-email="<?php echo htmlspecialchars($c['email']); ?>"
                                                        data-phone="<?php echo htmlspecialchars($c['phone'] ?? ''); ?>">
                                                    <?php echo htmlspecialchars($c['first_name'] . ' ' . $c['last_name'] . ' - ' . $c['email']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="" disabled>No customers found in system</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <small class="text-muted">Select a customer to auto-fill their details below</small>
                    </div>
                    
                    <div class="col-md-4 mb-3 d-flex align-items-end">
                        <button type="button" class="btn btn-outline-primary w-100" onclick="clearCustomerForm()">
                            <i class="fas fa-undo me-2"></i>Clear Selection
                        </button>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Customer Name *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-primary text-white">
                                <i class="fas fa-user"></i>
                            </span>
                            <input type="text" name="customer_name" class="form-control" 
                                   id="customerName" value="<?php echo htmlspecialchars($_POST['customer_name'] ?? ''); ?>" 
                                   placeholder="Customer full name" required>
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Customer Email</label>
                        <div class="input-group">
                            <span class="input-group-text bg-primary text-white">
                                <i class="fas fa-envelope"></i>
                            </span>
                            <input type="email" name="customer_email" class="form-control" 
                                   id="customerEmail" value="<?php echo htmlspecialchars($_POST['customer_email'] ?? ''); ?>"
                                   placeholder="customer@example.com">
                        </div>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Customer Phone</label>
                        <div class="input-group">
                            <span class="input-group-text bg-primary text-white">
                                <i class="fas fa-phone"></i>
                            </span>
                            <input type="text" name="customer_phone" class="form-control" 
                                   id="customerPhone" value="<?php echo htmlspecialchars($_POST['customer_phone'] ?? ''); ?>"
                                   placeholder="6XXXXXXXX">
                        </div>
                    </div>
                </div>
                
                <!-- Customer Stats (if customer selected) -->
                <div id="customerStats" class="alert alert-info mb-4" style="display: none;">
                    <i class="fas fa-chart-pie me-2"></i>
                    <span id="customerStatsText"></span>
                </div>
                
                <!-- Item Information -->
                <h5 class="mb-3" style="color: var(--primary);">2. Item Information</h5>
                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Item Name *</label>
                        <input type="text" name="item_name" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['item_name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="item_description" class="form-control" rows="2"><?php echo htmlspecialchars($_POST['item_description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Weight (kg)</label>
                        <input type="number" name="item_weight" class="form-control" step="0.01" 
                               value="<?php echo htmlspecialchars($_POST['item_weight'] ?? ''); ?>">
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Value (XAF)</label>
                        <input type="number" name="item_value" class="form-control" step="1000" 
                               value="<?php echo htmlspecialchars($_POST['item_value'] ?? ''); ?>">
                    </div>
                    
                    <div class="col-md-3 mb-3">
                        <div class="form-check mt-4">
                            <input type="checkbox" name="is_fragile" class="form-check-input" id="isFragile" 
                                   <?php echo isset($_POST['is_fragile']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="isFragile">Fragile Item</label>
                        </div>
                    </div>
                </div>
                
                <!-- Route Information -->
                <h5 class="mb-3" style="color: var(--primary);">3. Route Information</h5>
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Origin Warehouse</label>
                        <select name="origin_warehouse_id" class="form-select" id="warehouseSelect">
                            <option value="">-- Manual Entry --</option>
                            <?php foreach ($warehouses as $w): ?>
                                <option value="<?php echo $w['id']; ?>" 
                                        data-address="<?php echo htmlspecialchars($w['address']); ?>"
                                        data-city="<?php echo htmlspecialchars($w['city']); ?>">
                                    <?php echo htmlspecialchars($w['name'] . ' - ' . $w['city']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Origin Address *</label>
                        <input type="text" name="origin_address" class="form-control" required 
                               id="originAddress" value="<?php echo htmlspecialchars($_POST['origin_address'] ?? ''); ?>">
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Origin City *</label>
                        <input type="text" name="origin_city" class="form-control" required 
                               id="originCity" value="<?php echo htmlspecialchars($_POST['origin_city'] ?? ''); ?>">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Destination Address *</label>
                        <input type="text" name="destination_address" class="form-control" required 
                               value="<?php echo htmlspecialchars($_POST['destination_address'] ?? ''); ?>">
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Destination City *</label>
                        <input type="text" name="destination_city" class="form-control" required 
                               value="<?php echo htmlspecialchars($_POST['destination_city'] ?? ''); ?>">
                    </div>
                </div>
                
                <!-- Assignment -->
                <h5 class="mb-3" style="color: var(--primary);">4. Assignment (Optional)</h5>
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Assign Vehicle</label>
                        <select name="assigned_vehicle_id" class="form-select">
                            <option value="">-- Not Assigned --</option>
                            <?php foreach ($vehicles as $v): ?>
                                <option value="<?php echo $v['id']; ?>" 
                                        <?php echo (isset($_POST['assigned_vehicle_id']) && $_POST['assigned_vehicle_id'] == $v['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($v['vehicle_number'] . ' (' . $v['type'] . ')'); ?>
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
                                        <?php echo (isset($_POST['assigned_driver_id']) && $_POST['assigned_driver_id'] == $d['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($d['first_name'] . ' ' . $d['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Estimated Delivery Date</label>
                        <input type="date" name="estimated_delivery" class="form-control" 
                               min="<?php echo date('Y-m-d'); ?>"
                               value="<?php echo htmlspecialchars($_POST['estimated_delivery'] ?? ''); ?>">
                    </div>
                </div>
                
                <!-- Notes -->
                <h5 class="mb-3" style="color: var(--primary);">5. Additional Notes</h5>
                <div class="row mb-4">
                    <div class="col-12">
                        <textarea name="notes" class="form-control" rows="3" 
                                  placeholder="Any special instructions or notes..."><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                    </div>
                </div>
                
                <hr>
                
                <div class="d-flex justify-content-end gap-2">
                    <a href="admin_shipments.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Create Shipment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Customer select auto-fill
document.getElementById('customerSelect').addEventListener('change', function() {
    const selected = this.options[this.selectedIndex];
    
    if (this.value) {
        document.getElementById('customerName').value = selected.dataset.name || '';
        document.getElementById('customerEmail').value = selected.dataset.email || '';
        document.getElementById('customerPhone').value = selected.dataset.phone || '';
        
        // Show customer stats
        const customerId = this.value;
        fetchCustomerStats(customerId);
    } else {
        clearCustomerForm();
    }
});

// Fetch customer statistics
function fetchCustomerStats(customerId) {
    fetch(`admin_get_customer_stats.php?customer_id=${customerId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const statsDiv = document.getElementById('customerStats');
                const statsText = document.getElementById('customerStatsText');
                statsText.innerHTML = `Customer has <strong>${data.total_shipments}</strong> total shipments, <strong>${data.in_transit}</strong> in transit, and <strong>${data.delivered}</strong> delivered.`;
                statsDiv.style.display = 'block';
            }
        })
        .catch(error => console.error('Error:', error));
}

// Clear customer form
function clearCustomerForm() {
    document.getElementById('customerSelect').value = '';
    document.getElementById('customerName').value = '';
    document.getElementById('customerEmail').value = '';
    document.getElementById('customerPhone').value = '';
    document.getElementById('customerStats').style.display = 'none';
}

// Warehouse select auto-fill
document.getElementById('warehouseSelect').addEventListener('change', function() {
    const selected = this.options[this.selectedIndex];
    if (this.value) {
        document.getElementById('originAddress').value = selected.dataset.address || '';
        document.getElementById('originCity').value = selected.dataset.city || '';
    } else {
        document.getElementById('originAddress').value = '';
        document.getElementById('originCity').value = '';
    }
});

// Form validation
document.getElementById('shipmentForm').addEventListener('submit', function(e) {
    const customerName = document.getElementById('customerName').value.trim();
    const itemName = document.querySelector('input[name="item_name"]').value.trim();
    const originAddress = document.getElementById('originAddress').value.trim();
    const destAddress = document.querySelector('input[name="destination_address"]').value.trim();
    
    if (!customerName || !itemName || !originAddress || !destAddress) {
        e.preventDefault();
        alert('Please fill in all required fields');
    }
});

// Auto-dismiss alerts after 5 seconds
setTimeout(function() {
    document.querySelectorAll('.alert').forEach(function(alert) {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);
</script>

<style>
/* Style for optgroup */
select optgroup {
    font-weight: 600;
    color: var(--primary);
    background-color: #f8f9fa;
}

select option {
    padding: 5px;
}

/* Customer stats animation */
#customerStats {
    transition: all 0.3s ease;
    border-left: 4px solid var(--primary);
}
</style>

<?php include 'includes/footer_main.php'; ?>