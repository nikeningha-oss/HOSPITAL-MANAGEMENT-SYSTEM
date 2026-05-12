<?php
/**
 * =====================================================
 * ADMIN VEHICLES MANAGEMENT
 * =====================================================
 */

require_once 'includes/config.php';

// Check if user is admin
if (!isAdmin()) {
    redirect('/login.php');
}

$page_title = 'Fleet Management';

// Handle actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    if ($_GET['action'] === 'delete') {
        try {
            $pdo->prepare("DELETE FROM vehicles WHERE id = ?")->execute([$id]);
            $_SESSION['flash_success'] = "Vehicle deleted successfully";
        } catch (PDOException $e) {
            $_SESSION['flash_error'] = "Error deleting vehicle";
        }
        redirect('/admin_vehicles.php');
    }
    
    if ($_GET['action'] === 'toggle_status' && isset($_GET['status'])) {
        $status = $_GET['status'];
        $allowed = ['available', 'in_transit', 'maintenance', 'offline'];
        if (in_array($status, $allowed)) {
            $pdo->prepare("UPDATE vehicles SET status = ? WHERE id = ?")->execute([$status, $id]);
            $_SESSION['flash_success'] = "Vehicle status updated";
        }
        redirect('/admin_vehicles.php');
    }
}

// Handle add vehicle form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_vehicle'])) {
    $vehicle_number = sanitize($_POST['vehicle_number']);
    $license_plate = sanitize($_POST['license_plate']);
    $type = sanitize($_POST['type']);
    $capacity_kg = !empty($_POST['capacity_kg']) ? (float)$_POST['capacity_kg'] : null;
    $capacity_m3 = !empty($_POST['capacity_m3']) ? (float)$_POST['capacity_m3'] : null;
    $device_id = sanitize($_POST['device_id']);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO vehicles (vehicle_number, license_plate, type, capacity_kg, capacity_m3, device_id, status)
            VALUES (?, ?, ?, ?, ?, ?, 'available')
        ");
        $stmt->execute([$vehicle_number, $license_plate, $type, $capacity_kg, $capacity_m3, $device_id]);
        $_SESSION['flash_success'] = "Vehicle added successfully";
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error adding vehicle: " . $e->getMessage();
    }
    redirect('/admin_vehicles.php');
}

// Get all vehicles with driver info
$vehicles = $pdo->query("
    SELECT v.*, 
           CONCAT(u.first_name, ' ', u.last_name) as driver_name,
           u.id as driver_id
    FROM vehicles v
    LEFT JOIN users u ON v.current_driver_id = u.id
    ORDER BY v.created_at DESC
")->fetchAll();

// Get available drivers for assignment
$available_drivers = $pdo->query("
    SELECT id, first_name, last_name FROM users 
    WHERE role = 'driver' AND is_active = 1
    ORDER BY first_name
")->fetchAll();

include 'includes/header_main.php';
include 'includes/header_admin.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="fas fa-truck me-2" style="color: var(--secondary);"></i>
            Fleet Management
        </h2>
        <p class="text-muted mb-0">Manage your vehicle fleet</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addVehicleModal">
        <i class="fas fa-plus-circle me-2"></i>Add New Vehicle
    </button>
</div>

<!-- Stats Cards -->
<?php
$total = count($vehicles);
$available = count(array_filter($vehicles, fn($v) => $v['status'] === 'available'));
$in_transit = count(array_filter($vehicles, fn($v) => $v['status'] === 'in_transit'));
$maintenance = count(array_filter($vehicles, fn($v) => $v['status'] === 'maintenance'));
$offline = count(array_filter($vehicles, fn($v) => $v['status'] === 'offline'));
?>

<div class="stats-grid mb-4">
    <div class="stat-card">
        <div class="stat-title">Total Vehicles</div>
        <div class="stat-value"><?php echo $total; ?></div>
    </div>
    <div class="stat-card" style="border-left-color: var(--success);">
        <div class="stat-title">Available</div>
        <div class="stat-value"><?php echo $available; ?></div>
    </div>
    <div class="stat-card" style="border-left-color: var(--warning);">
        <div class="stat-title">In Transit</div>
        <div class="stat-value"><?php echo $in_transit; ?></div>
    </div>
    <div class="stat-card" style="border-left-color: var(--danger);">
        <div class="stat-title">Maintenance</div>
        <div class="stat-value"><?php echo $maintenance; ?></div>
    </div>
</div>

<!-- Vehicles Grid -->
<div class="row g-4">
    <?php foreach ($vehicles as $v): ?>
    <div class="col-xl-4 col-md-6">
        <div class="card h-100 vehicle-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h5 class="fw-bold mb-1">
                            <i class="fas fa-truck me-2" style="color: var(--primary);"></i>
                            <?php echo htmlspecialchars($v['vehicle_number']); ?>
                        </h5>
                        <p class="text-muted small mb-0">
                            <i class="fas fa-id-card me-1"></i> <?php echo htmlspecialchars($v['license_plate']); ?>
                        </p>
                    </div>
                    <?php
                    $status_color = '';
                    $status_text = '';
                    switch ($v['status']) {
                        case 'available':
                            $status_color = 'success';
                            $status_text = 'Available';
                            break;
                        case 'in_transit':
                            $status_color = 'warning';
                            $status_text = 'In Transit';
                            break;
                        case 'maintenance':
                            $status_color = 'danger';
                            $status_text = 'Maintenance';
                            break;
                        case 'offline':
                            $status_color = 'secondary';
                            $status_text = 'Offline';
                            break;
                    }
                    ?>
                    <span class="badge bg-<?php echo $status_color; ?> p-2">
                        <i class="fas fa-circle me-1" style="font-size: 8px;"></i>
                        <?php echo $status_text; ?>
                    </span>
                </div>
                
                <div class="vehicle-details mb-3">
                    <div class="row g-2">
                        <div class="col-6">
                            <small class="text-muted d-block">Type</small>
                            <span class="fw-semibold"><?php echo ucfirst($v['type']); ?></span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">Capacity (kg)</small>
                            <span class="fw-semibold"><?php echo $v['capacity_kg'] ? number_format($v['capacity_kg']) : 'N/A'; ?></span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">Device ID</small>
                            <span class="fw-semibold"><?php echo $v['device_id'] ? substr($v['device_id'], 0, 8).'...' : 'Not assigned'; ?></span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">Last Ping</small>
                            <span class="fw-semibold"><?php echo $v['last_ping'] ? date('H:i', strtotime($v['last_ping'])) : 'Never'; ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="driver-info bg-light p-2 rounded mb-3">
                    <i class="fas fa-user me-2 text-primary"></i>
                    <strong>Driver:</strong> 
                    <?php if ($v['driver_name']): ?>
                        <?php echo htmlspecialchars($v['driver_name']); ?>
                    <?php else: ?>
                        <span class="text-muted">Not assigned</span>
                    <?php endif; ?>
                </div>
                
                <div class="btn-group w-100" role="group">
                    <button type="button" 
                            class="btn btn-sm btn-outline-primary" 
                            onclick="editVehicle(<?php echo $v['id']; ?>)"
                            title="Edit">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    
                    <button type="button" 
                            class="btn btn-sm btn-outline-success" 
                            data-bs-toggle="modal" 
                            data-bs-target="#assignDriverModal"
                            data-vehicle-id="<?php echo $v['id']; ?>"
                            data-vehicle-number="<?php echo $v['vehicle_number']; ?>"
                            title="Assign Driver">
                        <i class="fas fa-user-plus"></i> Assign
                    </button>
                    
                    <div class="btn-group dropup">
                        <button type="button" 
                                class="btn btn-sm btn-outline-warning dropdown-toggle" 
                                data-bs-toggle="dropdown">
                            <i class="fas fa-sync-alt"></i> Status
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="?action=toggle_status&id=<?php echo $v['id']; ?>&status=available">Available</a></li>
                            <li><a class="dropdown-item" href="?action=toggle_status&id=<?php echo $v['id']; ?>&status=in_transit">In Transit</a></li>
                            <li><a class="dropdown-item" href="?action=toggle_status&id=<?php echo $v['id']; ?>&status=maintenance">Maintenance</a></li>
                            <li><a class="dropdown-item" href="?action=toggle_status&id=<?php echo $v['id']; ?>&status=offline">Offline</a></li>
                        </ul>
                    </div>
                    
                    <a href="?action=delete&id=<?php echo $v['id']; ?>" 
                       class="btn btn-sm btn-outline-danger" 
                       onclick="return confirm('Delete this vehicle?')"
                       title="Delete">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Add Vehicle Modal -->
<div class="modal fade" id="addVehicleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-2"></i>Add New Vehicle</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Vehicle Number *</label>
                        <input type="text" name="vehicle_number" class="form-control" required 
                               placeholder="e.g., VH001">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">License Plate *</label>
                        <input type="text" name="license_plate" class="form-control" required 
                               placeholder="e.g., LT-123-AB">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Type</label>
                        <select name="type" class="form-select">
                            <option value="truck">Truck</option>
                            <option value="van">Van</option>
                            <option value="motorcycle">Motorcycle</option>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Capacity (kg)</label>
                            <input type="number" name="capacity_kg" class="form-control" step="0.01">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Capacity (m³)</label>
                            <input type="number" name="capacity_m3" class="form-control" step="0.01">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">GPS Device ID</label>
                        <input type="text" name="device_id" class="form-control" 
                               placeholder="Optional">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_vehicle" class="btn btn-primary">Add Vehicle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Assign Driver Modal -->
<div class="modal fade" id="assignDriverModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Assign Driver</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="admin_assign_driver.php">
                <div class="modal-body">
                    <input type="hidden" name="vehicle_id" id="assignVehicleId">
                    
                    <div class="mb-3">
                        <label class="form-label">Vehicle</label>
                        <input type="text" class="form-control" id="assignVehicleNumber" readonly>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Select Driver</label>
                        <select name="driver_id" class="form-select" required>
                            <option value="">-- Choose Driver --</option>
                            <?php foreach ($available_drivers as $d): ?>
                                <option value="<?php echo $d['id']; ?>">
                                    <?php echo htmlspecialchars($d['first_name'] . ' ' . $d['last_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Assignment Notes</label>
                        <textarea name="notes" class="form-control" rows="2" 
                                  placeholder="Optional notes about this assignment"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="assign_driver" class="btn btn-success">Assign Driver</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.vehicle-card {
    transition: all 0.3s ease;
    border-left: 4px solid transparent;
}
.vehicle-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(10, 42, 68, 0.15);
}
.vehicle-card[data-status="available"] { border-left-color: var(--success); }
.vehicle-card[data-status="in_transit"] { border-left-color: var(--warning); }
.vehicle-card[data-status="maintenance"] { border-left-color: var(--danger); }
.vehicle-card[data-status="offline"] { border-left-color: var(--secondary); }
</style>

<script>
// Assign driver modal data
document.getElementById('assignDriverModal').addEventListener('show.bs.modal', function(event) {
    const button = event.relatedTarget;
    const vehicleId = button.getAttribute('data-vehicle-id');
    const vehicleNumber = button.getAttribute('data-vehicle-number');
    
    document.getElementById('assignVehicleId').value = vehicleId;
    document.getElementById('assignVehicleNumber').value = vehicleNumber;
});

function editVehicle(id) {
    window.location.href = 'admin_edit_vehicle.php?id=' + id;
}
</script>

<?php include 'includes/footer_main.php'; ?>