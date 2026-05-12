<?php
/**
 * =====================================================
 * ADMIN ASSIGN DRIVER - Assign drivers to vehicles and shipments
 * =====================================================
 */

require_once 'includes/config.php';

if (!isAdmin()) {
    redirect('/admin_login.php');
}

$page_title = 'Assign Driver';
$message = '';
$error = '';

// Get all available drivers
$drivers = $pdo->query("
    SELECT u.id, u.first_name, u.last_name, u.email, u.phone,
           d.license_number, d.experience_years, d.verified,
           v.id as current_vehicle_id, v.vehicle_number as current_vehicle
    FROM users u
    LEFT JOIN driver_details d ON u.id = d.user_id
    LEFT JOIN vehicles v ON u.id = v.current_driver_id
    WHERE u.role = 'driver' AND u.is_active = 1
    ORDER BY u.first_name
")->fetchAll();

// Get all available vehicles
$vehicles = $pdo->query("
    SELECT v.*, 
           CONCAT(u.first_name, ' ', u.last_name) as current_driver_name
    FROM vehicles v
    LEFT JOIN users u ON v.current_driver_id = u.id
    WHERE v.status IN ('available', 'in_transit')
    ORDER BY v.vehicle_number
")->fetchAll();

// Get shipments needing driver assignment
$shipments = $pdo->query("
    SELECT s.*, 
           v.vehicle_number,
           CONCAT(u.first_name, ' ', u.last_name) as driver_name
    FROM shipments s
    LEFT JOIN vehicles v ON s.assigned_vehicle_id = v.id
    LEFT JOIN users u ON s.assigned_driver_id = u.id
    WHERE s.assigned_driver_id IS NULL 
       OR s.assigned_vehicle_id IS NULL
    ORDER BY s.created_at DESC
    LIMIT 20
")->fetchAll();

// Handle assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['assign_driver_to_vehicle'])) {
        $driver_id = (int)$_POST['driver_id'];
        $vehicle_id = (int)$_POST['vehicle_id'];
        
        try {
            $pdo->beginTransaction();
            
            // Remove current driver from vehicle if any
            $pdo->prepare("UPDATE vehicles SET current_driver_id = NULL WHERE current_driver_id = ?")
                ->execute([$driver_id]);
            
            // Assign new driver
            $pdo->prepare("UPDATE vehicles SET current_driver_id = ?, status = 'available' WHERE id = ?")
                ->execute([$driver_id, $vehicle_id]);
            
            // Log the assignment
            $pdo->prepare("
                INSERT INTO activity_log (user_id, action, description, created_at)
                VALUES (?, 'driver_assigned', ?, NOW())
            ")->execute([$_SESSION['user_id'], "Driver ID $driver_id assigned to vehicle ID $vehicle_id"]);
            
            $pdo->commit();
            $_SESSION['flash_success'] = "Driver assigned to vehicle successfully!";
            redirect('/admin_assign_driver.php');
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Assignment failed: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['assign_driver_to_shipment'])) {
        $driver_id = (int)$_POST['driver_id'];
        $shipment_id = (int)$_POST['shipment_id'];
        
        try {
            // Check if driver has a vehicle
            $vehicle_check = $pdo->prepare("SELECT id FROM vehicles WHERE current_driver_id = ?");
            $vehicle_check->execute([$driver_id]);
            $vehicle = $vehicle_check->fetch();
            
            if (!$vehicle) {
                $error = "Driver must be assigned to a vehicle first!";
            } else {
                $pdo->beginTransaction();
                
                // Assign driver and vehicle to shipment
                $pdo->prepare("
                    UPDATE shipments 
                    SET assigned_driver_id = ?, assigned_vehicle_id = ?, updated_at = NOW()
                    WHERE id = ?
                ")->execute([$driver_id, $vehicle['id'], $shipment_id]);
                
                // Update vehicle status
                $pdo->prepare("UPDATE vehicles SET status = 'in_transit' WHERE id = ?")
                    ->execute([$vehicle['id']]);
                
                // Log the assignment
                $pdo->prepare("
                    INSERT INTO activity_log (user_id, action, description, created_at)
                    VALUES (?, 'shipment_assigned', ?, NOW())
                ")->execute([$_SESSION['user_id'], "Driver ID $driver_id assigned to shipment ID $shipment_id"]);
                
                $pdo->commit();
                $_SESSION['flash_success'] = "Driver assigned to shipment successfully!";
                redirect('/admin_assign_driver.php');
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Assignment failed: " . $e->getMessage();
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
            <i class="fas fa-users-cog me-2" style="color: var(--secondary);"></i>
            Assign Drivers
        </h2>
        <p class="text-muted mb-0">Manage driver assignments to vehicles and shipments</p>
    </div>
    <div>
        <span class="badge bg-info text-white p-2">
            <i class="fas fa-clock me-1"></i>
            <?php echo date('H:i'); ?>
        </span>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i>
        <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Driver to Vehicle Assignment -->
    <div class="col-lg-6 mb-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">
                    <i class="fas fa-truck me-2" style="color: var(--primary);"></i>
                    Assign Driver to Vehicle
                </h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" class="needs-validation" novalidate>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Select Driver</label>
                        <select name="driver_id" class="form-select" required>
                            <option value="">-- Choose a driver --</option>
                            <?php foreach ($drivers as $d): ?>
                                <option value="<?php echo $d['id']; ?>" 
                                        data-current="<?php echo $d['current_vehicle'] ?? 'none'; ?>">
                                    <?php echo htmlspecialchars($d['first_name'] . ' ' . $d['last_name']); ?>
                                    <?php if ($d['current_vehicle']): ?>
                                        (Currently: <?php echo $d['current_vehicle']; ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Select Vehicle</label>
                        <select name="vehicle_id" class="form-select" required>
                            <option value="">-- Choose a vehicle --</option>
                            <?php foreach ($vehicles as $v): ?>
                                <option value="<?php echo $v['id']; ?>"
                                        data-status="<?php echo $v['status']; ?>">
                                    <?php echo htmlspecialchars($v['vehicle_number']); ?> 
                                    (<?php echo ucfirst($v['type']); ?>) - 
                                    <?php echo $v['current_driver_name'] ?? 'No driver'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" name="assign_driver_to_vehicle" class="btn btn-primary w-100 py-2">
                        <i class="fas fa-exchange-alt me-2"></i>Assign Driver to Vehicle
                    </button>
                </form>
                
                <hr class="my-4">
                
                <h6 class="fw-bold mb-3">Current Assignments</h6>
                <div class="assignment-list">
                    <?php foreach ($vehicles as $v): ?>
                        <?php if ($v['current_driver_name']): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded">
                                <div>
                                    <i class="fas fa-truck me-2 text-primary"></i>
                                    <strong><?php echo $v['vehicle_number']; ?></strong>
                                </div>
                                <div>
                                    <i class="fas fa-user me-2 text-success"></i>
                                    <?php echo $v['current_driver_name']; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Driver to Shipment Assignment -->
    <div class="col-lg-6 mb-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">
                    <i class="fas fa-box me-2" style="color: var(--success);"></i>
                    Assign Driver to Shipment
                </h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" class="needs-validation" novalidate>
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Select Driver with Vehicle</label>
                        <select name="driver_id" class="form-select" required>
                            <option value="">-- Choose a driver --</option>
                            <?php 
                            foreach ($drivers as $d):
                                $has_vehicle = false;
                                foreach ($vehicles as $v) {
                                    if ($v['current_driver_id'] == $d['id']) {
                                        $has_vehicle = true;
                                        break;
                                    }
                                }
                                if ($has_vehicle):
                            ?>
                                <option value="<?php echo $d['id']; ?>">
                                    <?php echo htmlspecialchars($d['first_name'] . ' ' . $d['last_name']); ?>
                                    (Has vehicle)
                                </option>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Select Shipment</label>
                        <select name="shipment_id" class="form-select" required>
                            <option value="">-- Choose a shipment --</option>
                            <?php foreach ($shipments as $s): ?>
                                <option value="<?php echo $s['id']; ?>">
                                    <?php echo $s['tracking_number']; ?> - 
                                    <?php echo $s['item_name']; ?> 
                                    (<?php echo ucfirst($s['status']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" name="assign_driver_to_shipment" class="btn btn-success w-100 py-2">
                        <i class="fas fa-box me-2"></i>Assign to Shipment
                    </button>
                </form>
                
                <hr class="my-4">
                
                <h6 class="fw-bold mb-3">Unassigned Shipments</h6>
                <div class="assignment-list" style="max-height: 200px; overflow-y: auto;">
                    <?php foreach ($shipments as $s): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded">
                            <div>
                                <small class="text-primary"><?php echo $s['tracking_number']; ?></small>
                                <br>
                                <small><?php echo $s['item_name']; ?></small>
                            </div>
                            <span class="badge bg-warning">No driver</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Driver Information Cards -->
<div class="row mt-2">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">
                    <i class="fas fa-info-circle me-2" style="color: var(--info);"></i>
                    Available Drivers
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($drivers as $d): ?>
                        <div class="col-md-4 mb-3">
                            <div class="card border-0 bg-light h-100">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <div class="avatar-circle bg-primary text-white me-3">
                                            <?php echo strtoupper(substr($d['first_name'], 0, 1) . substr($d['last_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold mb-0">
                                                <?php echo htmlspecialchars($d['first_name'] . ' ' . $d['last_name']); ?>
                                            </h6>
                                            <small class="text-muted">
                                                <i class="fas fa-star me-1"></i>
                                                <?php echo $d['experience_years'] ?? 0; ?> years exp.
                                            </small>
                                        </div>
                                    </div>
                                    <div class="small">
                                        <div><i class="fas fa-id-card me-2"></i> Lic: <?php echo $d['license_number'] ?? 'N/A'; ?></div>
                                        <div><i class="fas fa-phone me-2"></i> <?php echo $d['phone'] ?? 'N/A'; ?></div>
                                        <div><i class="fas fa-envelope me-2"></i> <?php echo $d['email']; ?></div>
                                        <?php if ($d['current_vehicle']): ?>
                                            <div class="mt-2">
                                                <span class="badge bg-success">
                                                    <i class="fas fa-truck me-1"></i>
                                                    <?php echo $d['current_vehicle']; ?>
                                                </span>
                                            </div>
                                        <?php else: ?>
                                            <div class="mt-2">
                                                <span class="badge bg-warning">No vehicle</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 18px;
}

.assignment-list {
    max-height: 250px;
    overflow-y: auto;
}

.assignment-list::-webkit-scrollbar {
    width: 5px;
}

.assignment-list::-webkit-scrollbar-track {
    background: #f1f1f1;
}

.assignment-list::-webkit-scrollbar-thumb {
    background: var(--primary);
    border-radius: 5px;
}
</style>

<script>
// Form validation
(function() {
    'use strict';
    var forms = document.querySelectorAll('.needs-validation');
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
})();

// Auto-dismiss alerts
setTimeout(function() {
    document.querySelectorAll('.alert').forEach(function(alert) {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);
</script>

<?php include 'includes/footer_main.php'; ?>