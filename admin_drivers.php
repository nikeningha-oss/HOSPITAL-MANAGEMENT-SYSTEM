<?php
/**
 * =====================================================
 * ADMIN DRIVERS MANAGEMENT
 * =====================================================
 */

require_once 'includes/config.php';

// Check if user is admin
if (!isAdmin()) {
    redirect('/login.php');
}

$page_title = 'Drivers Management';

// Handle actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    if ($_GET['action'] === 'toggle_active') {
        $stmt = $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['flash_success'] = "Driver status updated";
        redirect('/admin_drivers.php');
    }
    
    if ($_GET['action'] === 'delete') {
        try {
            $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'driver'")->execute([$id]);
            $_SESSION['flash_success'] = "Driver deleted successfully";
        } catch (PDOException $e) {
            $_SESSION['flash_error'] = "Error deleting driver";
        }
        redirect('/admin_drivers.php');
    }
}

// Handle add driver form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_driver'])) {
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $license_number = sanitize($_POST['license_number']);
    $address = sanitize($_POST['address']);
    $city = sanitize($_POST['city']);
    
    // Generate username from email
    $username = explode('@', $email)[0] . rand(100, 999);
    $password = password_hash('driver123', PASSWORD_DEFAULT); // Default password
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, password, first_name, last_name, phone, address, city, role, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'driver', 1)
        ");
        $stmt->execute([$username, $email, $password, $first_name, $last_name, $phone, $address, $city]);
        $_SESSION['flash_success'] = "Driver added successfully. Default password: driver123";
    } catch (PDOException $e) {
        $_SESSION['flash_error'] = "Error adding driver: " . $e->getMessage();
    }
    redirect('/admin_drivers.php');
}

// Get all drivers with their stats
$drivers = $pdo->query("
    SELECT u.*, 
           v.vehicle_number,
           v.id as vehicle_id,
           COUNT(DISTINCT s.id) as total_deliveries,
           SUM(CASE WHEN s.status = 'delivered' THEN 1 ELSE 0 END) as completed_deliveries,
           MAX(s.estimated_delivery_time) as next_delivery
    FROM users u
    LEFT JOIN vehicles v ON u.id = v.current_driver_id
    LEFT JOIN shipments s ON u.id = s.assigned_driver_id
    WHERE u.role = 'driver'
    GROUP BY u.id, v.vehicle_number, v.id
    ORDER BY u.created_at DESC
")->fetchAll();

include 'includes/header_main.php';
include 'includes/header_admin.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="fas fa-users me-2" style="color: var(--secondary);"></i>
            Drivers Management
        </h2>
        <p class="text-muted mb-0">Manage your delivery drivers</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDriverModal">
        <i class="fas fa-plus-circle me-2"></i>Add New Driver
    </button>
</div>

<!-- Stats Cards -->
<?php
$total = count($drivers);
$active = count(array_filter($drivers, fn($d) => $d['is_active'] == 1));
$inactive = $total - $active;
$assigned = count(array_filter($drivers, fn($d) => !empty($d['vehicle_number'])));
$unassigned = $total - $assigned;
?>

<div class="stats-grid mb-4">
    <div class="stat-card">
        <div class="stat-title">Total Drivers</div>
        <div class="stat-value"><?php echo $total; ?></div>
    </div>
    <div class="stat-card" style="border-left-color: var(--success);">
        <div class="stat-title">Active</div>
        <div class="stat-value"><?php echo $active; ?></div>
    </div>
    <div class="stat-card" style="border-left-color: var(--info);">
        <div class="stat-title">With Vehicle</div>
        <div class="stat-value"><?php echo $assigned; ?></div>
    </div>
    <div class="stat-card" style="border-left-color: var(--warning);">
        <div class="stat-title">Total Deliveries</div>
        <div class="stat-value"><?php echo array_sum(array_column($drivers, 'completed_deliveries')); ?></div>
    </div>
</div>

<!-- Drivers Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <i class="fas fa-list"></i>
            All Drivers
        </div>
        <div class="btn-group">
            <button class="btn btn-sm btn-outline-primary" onclick="exportTableToCSV()">
                <i class="fas fa-file-csv me-1"></i>Export
            </button>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="driversTable">
                <thead>
                    <tr>
                        <th>Driver</th>
                        <th>Contact</th>
                        <th>License</th>
                        <th>Vehicle</th>
                        <th>Performance</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($drivers)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5">
                                <i class="fas fa-users-slash fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No drivers found</h5>
                                <button class="btn btn-primary mt-2" data-bs-toggle="modal" data-bs-target="#addDriverModal">
                                    <i class="fas fa-plus me-2"></i>Add First Driver
                                </button>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($drivers as $d): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-circle bg-primary text-white me-3">
                                        <?php echo strtoupper(substr($d['first_name'], 0, 1) . substr($d['last_name'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <strong><?php echo htmlspecialchars($d['first_name'] . ' ' . $d['last_name']); ?></strong>
                                        <br>
                                        <small class="text-muted">@<?php echo htmlspecialchars($d['username']); ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <i class="fas fa-envelope me-1 text-muted"></i> <?php echo htmlspecialchars($d['email']); ?><br>
                                <i class="fas fa-phone me-1 text-muted"></i> <?php echo htmlspecialchars($d['phone'] ?? 'N/A'); ?>
                            </td>
                            <td>
                                <span class="badge bg-info"><?php echo htmlspecialchars($d['license_number'] ?? 'N/A'); ?></span>
                            </td>
                            <td>
                                <?php if ($d['vehicle_number']): ?>
                                    <span class="badge bg-success">
                                        <i class="fas fa-truck me-1"></i><?php echo $d['vehicle_number']; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">No vehicle</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="me-2">
                                        <strong><?php echo $d['completed_deliveries']; ?></strong>
                                        <small class="text-muted">/ <?php echo $d['total_deliveries']; ?></small>
                                    </div>
                                    <?php
                                    $rate = $d['total_deliveries'] > 0 
                                        ? round(($d['completed_deliveries'] / $d['total_deliveries']) * 100) 
                                        : 0;
                                    $rate_color = $rate > 80 ? 'success' : ($rate > 50 ? 'warning' : 'danger');
                                    ?>
                                    <div class="progress flex-grow-1" style="height: 5px;">
                                        <div class="progress-bar bg-<?php echo $rate_color; ?>" 
                                             style="width: <?php echo $rate; ?>%"></div>
                                    </div>
                                </div>
                                <?php if ($d['next_delivery']): ?>
                                    <small class="text-muted">
                                        Next: <?php echo date('M d', strtotime($d['next_delivery'])); ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $d['is_active'] ? 'success' : 'danger'; ?>">
                                    <?php echo $d['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td>
                                <small class="text-muted">
                                    <?php echo date('M d, Y', strtotime($d['created_at'])); ?>
                                </small>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="admin_view_driver.php?id=<?php echo $d['id']; ?>" 
                                       class="btn btn-outline-primary" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="admin_edit_driver.php?id=<?php echo $d['id']; ?>" 
                                       class="btn btn-outline-warning" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?action=toggle_active&id=<?php echo $d['id']; ?>" 
                                       class="btn btn-outline-<?php echo $d['is_active'] ? 'danger' : 'success'; ?>" 
                                       title="<?php echo $d['is_active'] ? 'Deactivate' : 'Activate'; ?>">
                                        <i class="fas fa-<?php echo $d['is_active'] ? 'ban' : 'check'; ?>"></i>
                                    </a>
                                    <?php if (!$d['vehicle_number']): ?>
                                        <button class="btn btn-outline-success" 
                                                onclick="assignVehicle(<?php echo $d['id']; ?>, '<?php echo $d['first_name'] . ' ' . $d['last_name']; ?>')"
                                                title="Assign Vehicle">
                                            <i class="fas fa-truck"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Driver Modal -->
<div class="modal fade" id="addDriverModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-user-plus me-2"></i>Add New Driver</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">First Name *</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Last Name *</label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">License Number</label>
                            <input type="text" name="license_number" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2"></textarea>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Default password will be: <strong>driver123</strong>. Driver can change it after first login.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_driver" class="btn btn-primary">Add Driver</button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 16px;
}
</style>

<script>
function exportTableToCSV() {
    const table = document.getElementById('driversTable');
    const rows = table.querySelectorAll('tr');
    let csv = [];
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const rowData = [];
        cols.forEach(col => {
            // Skip action buttons column for CSV
            if (!col.querySelector('.btn-group')) {
                rowData.push('"' + col.innerText.replace(/"/g, '""') + '"');
            }
        });
        if (rowData.length > 0) {
            csv.push(rowData.join(','));
        }
    });
    
    const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'drivers_<?php echo date('Y-m-d'); ?>.csv';
    a.click();
}

function assignVehicle(driverId, driverName) {
    // Redirect to vehicle assignment page with driver ID
    window.location.href = 'admin_assign_vehicle.php?driver_id=' + driverId;
}
</script>
