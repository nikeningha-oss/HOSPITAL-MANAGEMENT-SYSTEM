<?php
/**
 * =====================================================
 * ADMIN DASHBOARD - CAMEROON LOGISTICS WITH WORLDWIDE SEARCH
 * =====================================================
 */

require_once 'includes/config.php';

// Check if user is admin
if (!isAdmin()) {
    redirect('/admin_login.php');
}

$page_title = 'Admin Dashboard - Cameroon Logistics';

// Handle approval/rejection actions
if (isset($_GET['action']) && isset($_GET['user_id'])) {
    $user_id = (int)$_GET['user_id'];
    $action = $_GET['action'];
    
    if ($action === 'approve') {
        try {
            // Check if columns exist
            $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
            
            if (in_array('approved_at', $columns) && in_array('approved_by', $columns)) {
                // Columns exist - use full update
                $pdo->prepare("UPDATE users SET is_active = 1, approval_status = 'approved', approved_at = NOW(), approved_by = ? WHERE id = ?")
                    ->execute([$_SESSION['user_id'], $user_id]);
            } else {
                // Columns don't exist - simple update
                $pdo->prepare("UPDATE users SET is_active = 1, approval_status = 'approved' WHERE id = ?")
                    ->execute([$user_id]);
            }
            
            // Try to log the approval (if table exists)
            try {
                $pdo->prepare("INSERT INTO approval_log (user_id, action_by, action) VALUES (?, ?, 'approved')")
                    ->execute([$user_id, $_SESSION['user_id']]);
            } catch (Exception $e) {
                // Log table might not exist - ignore
            }
            
            $_SESSION['flash_success'] = "User approved successfully!";
        } catch (Exception $e) {
            $_SESSION['flash_error'] = "Error approving user: " . $e->getMessage();
        }
    } elseif ($action === 'reject') {
        try {
            $reason = $_GET['reason'] ?? 'No reason provided';
            
            // Check if rejection_reason column exists
            $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
            
            if (in_array('rejection_reason', $columns)) {
                $pdo->prepare("UPDATE users SET is_active = 0, approval_status = 'rejected', rejection_reason = ? WHERE id = ?")
                    ->execute([$reason, $user_id]);
            } else {
                $pdo->prepare("UPDATE users SET is_active = 0, approval_status = 'rejected' WHERE id = ?")
                    ->execute([$user_id]);
            }
            
            $_SESSION['flash_success'] = "User rejected successfully!";
        } catch (Exception $e) {
            $_SESSION['flash_error'] = "Error rejecting user: " . $e->getMessage();
        }
    } elseif ($action === 'delete') {
        try {
            $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'")->execute([$user_id]);
            $_SESSION['flash_success'] = "User deleted successfully!";
        } catch (Exception $e) {
            $_SESSION['flash_error'] = "Error deleting user: " . $e->getMessage();
        }
    }
    
    redirect('/admin_dashboard.php');
}

// Get data from database
try {
    // Total shipments
    $total_shipments = $pdo->query("SELECT COUNT(*) FROM shipments")->fetchColumn();
    
    // Status counts
    $status_counts = $pdo->query("
        SELECT 
            COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
            COUNT(CASE WHEN status = 'in_transit' THEN 1 END) as transit_count,
            COUNT(CASE WHEN status = 'delivered' THEN 1 END) as delivered_count,
            COUNT(CASE WHEN status = 'delayed' THEN 1 END) as delayed_count
        FROM shipments
    ")->fetch();

    // Recent shipments
    $recent_shipments = $pdo->query("
        SELECT s.*, v.vehicle_number,
               CONCAT(u.first_name, ' ', u.last_name) as driver_name
        FROM shipments s
        LEFT JOIN vehicles v ON s.assigned_vehicle_id = v.id
        LEFT JOIN users u ON s.assigned_driver_id = u.id
        ORDER BY s.created_at DESC
        LIMIT 10
    ")->fetchAll();
    
    // Vehicle stats for map
    $vehicles = $pdo->query("
        SELECT v.*, 
               CONCAT(u.first_name, ' ', u.last_name) as driver_name,
               u.id as driver_id
        FROM vehicles v
        LEFT JOIN users u ON v.current_driver_id = u.id
        ORDER BY v.created_at DESC
    ")->fetchAll();
    
    // Pending users count
    $pending_count = $pdo->query("
        SELECT COUNT(*) FROM users 
        WHERE (is_active = 0 OR approval_status = 'pending') 
        AND role != 'admin'
    ")->fetchColumn();
    
    // Pending users for approval
    $pending_users = $pdo->query("
        SELECT id, username, email, first_name, last_name, phone, role, created_at
        FROM users 
        WHERE (is_active = 0 OR approval_status = 'pending' OR approval_status IS NULL) 
        AND role != 'admin'
        ORDER BY created_at DESC
        LIMIT 10
    ")->fetchAll();
    
    // Recent users
    $recent_users = $pdo->query("
        SELECT id, username, email, first_name, last_name, role, is_active, approval_status, created_at
        FROM users 
        WHERE role != 'admin'
        ORDER BY created_at DESC
        LIMIT 5
    ")->fetchAll();
    
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

// Include headers
include 'includes/header_main.php';
include 'includes/header_admin.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="fas fa-chart-pie me-2" style="color: var(--secondary);"></i>
            Dashboard Overview
        </h2>
        <p class="text-muted mb-0">
            <i class="fas fa-map-marker-alt me-1 text-danger"></i>
            Cameroon Logistics - <?php echo date('l, F j, Y'); ?>
        </p>
    </div>
    <div>
        <span class="badge bg-info text-white p-2 me-2">
            <i class="fas fa-clock me-1"></i>
            <?php echo date('H:i'); ?> WAT
        </span>
        <a href="admin_create_shipment.php" class="btn btn-primary">
            <i class="fas fa-plus-circle me-2"></i>New Shipment
        </a>
    </div>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (isset($_SESSION['flash_success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo $_SESSION['flash_success']; unset($_SESSION['flash_success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i>
        <?php echo $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Stats Cards Row -->
<div class="row g-4 mb-4">
    <!-- Total Shipments -->
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-primary bg-opacity-10">
                        <i class="fas fa-box text-primary fa-2x"></i>
                    </div>
                    <div class="ms-3">
                        <p class="text-secondary mb-1 small">Total Shipments</p>
                        <h3 class="mb-0 fw-bold"><?php echo number_format($total_shipments ?? 0); ?></h3>
                        <small class="text-success">
                            <i class="fas fa-arrow-up me-1"></i>+12%
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- In Transit -->
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-warning bg-opacity-10">
                        <i class="fas fa-truck text-warning fa-2x"></i>
                    </div>
                    <div class="ms-3">
                        <p class="text-secondary mb-1 small">In Transit</p>
                        <h3 class="mb-0 fw-bold"><?php echo number_format($status_counts['transit_count'] ?? 0); ?></h3>
                        <small class="text-success">
                            <i class="fas fa-arrow-up me-1"></i>+5%
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Delivered -->
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-success bg-opacity-10">
                        <i class="fas fa-check-circle text-success fa-2x"></i>
                    </div>
                    <div class="ms-3">
                        <p class="text-secondary mb-1 small">Delivered</p>
                        <h3 class="mb-0 fw-bold"><?php echo number_format($status_counts['delivered_count'] ?? 0); ?></h3>
                        <small class="text-danger">
                            <i class="fas fa-arrow-down me-1"></i>-2%
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Pending Users -->
    <div class="col-xl-3 col-md-6">
        <div class="card stat-card h-100 <?php echo $pending_count > 0 ? 'border-warning' : ''; ?>">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="stat-icon bg-warning bg-opacity-10">
                        <i class="fas fa-users text-warning fa-2x"></i>
                    </div>
                    <div class="ms-3">
                        <p class="text-secondary mb-1 small">Pending Approvals</p>
                        <h3 class="mb-0 fw-bold"><?php echo $pending_count; ?></h3>
                        <?php if ($pending_count > 0): ?>
                            <a href="admin_users.php?status=pending" class="small text-warning">
                                <i class="fas fa-exclamation-circle me-1"></i>Review now
                            </a>
                        <?php else: ?>
                            <small class="text-success">All clear</small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Status Distribution Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card text-center p-3">
            <h3 class="text-primary"><?php echo number_format($status_counts['pending_count'] ?? 0); ?></h3>
            <span class="status-badge status-pending">Pending</span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center p-3">
            <h3 class="text-info"><?php echo number_format($status_counts['transit_count'] ?? 0); ?></h3>
            <span class="status-badge status-transit">In Transit</span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center p-3">
            <h3 class="text-success"><?php echo number_format($status_counts['delivered_count'] ?? 0); ?></h3>
            <span class="status-badge status-delivered">Delivered</span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center p-3">
            <h3 class="text-danger"><?php echo number_format($status_counts['delayed_count'] ?? 0); ?></h3>
            <span class="status-badge status-delayed">Delayed</span>
        </div>
    </div>
</div>

<!-- PENDING APPROVALS SECTION -->
<?php if (!empty($pending_users)): ?>
<div class="card mb-4 border-warning">
    <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
        <div>
            <i class="fas fa-clock me-2"></i>
            Pending Approvals
            <span class="badge bg-dark text-white ms-2"><?php echo count($pending_users); ?> waiting</span>
        </div>
        <a href="admin_users.php?status=pending" class="btn btn-sm btn-dark">
            View All <i class="fas fa-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pending_users as $user): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                        </td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                        <td>
                            <span class="badge bg-<?php 
                                echo $user['role'] === 'driver' ? 'success' : 
                                    ($user['role'] === 'admin' ? 'danger' : 'primary'); 
                            ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td>
                            <small class="text-muted">
                                <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                            </small>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="?action=approve&user_id=<?php echo $user['id']; ?>" 
                                   class="btn btn-success" title="Approve"
                                   onclick="return confirm('Approve this user?')">
                                    <i class="fas fa-check-circle"></i> Approve
                                </a>
                                <button type="button" 
                                        class="btn btn-danger" 
                                        title="Reject"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#rejectModal"
                                        data-user-id="<?php echo $user['id']; ?>"
                                        data-user-name="<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>">
                                    <i class="fas fa-times-circle"></i> Reject
                                </button>
                                <a href="?action=delete&user_id=<?php echo $user['id']; ?>" 
                                   class="btn btn-outline-danger" title="Delete"
                                   onclick="return confirm('Delete this user permanently?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Recent Users Section -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-users me-2"></i>
                    Recent Users
                </div>
                <a href="admin_users.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Joined</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_users as $user): ?>
                            <tr>
                                <td>
                                    <a href="admin_view_user.php?id=<?php echo $user['id']; ?>" class="text-decoration-none">
                                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                    </a>
                                </td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo $user['role'] === 'driver' ? 'success' : 
                                            ($user['role'] === 'admin' ? 'danger' : 'primary'); 
                                    ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($user['is_active'] == 1): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php elseif (($user['approval_status'] ?? '') === 'pending'): ?>
                                        <span class="badge bg-warning text-dark">Pending</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                                    </small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Shipments -->
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-history me-2"></i>
                    Recent Shipments
                </div>
                <a href="admin_shipments.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Tracking #</th>
                                <th>Item</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_shipments as $shipment): ?>
                            <tr>
                                <td>
                                    <a href="admin_view_shipment.php?id=<?php echo $shipment['id']; ?>" class="text-primary">
                                        <?php echo $shipment['tracking_number']; ?>
                                    </a>
                                </td>
                                <td><?php echo $shipment['item_name']; ?></td>
                                <td>
                                    <?php
                                    $badge = '';
                                    switch ($shipment['status']) {
                                        case 'pending': $badge = 'status-pending'; break;
                                        case 'in_transit': $badge = 'status-transit'; break;
                                        case 'delivered': $badge = 'status-delivered'; break;
                                        case 'delayed': $badge = 'status-delayed'; break;
                                    }
                                    ?>
                                    <span class="status-badge <?php echo $badge; ?>">
                                        <?php echo ucfirst($shipment['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <a href="admin_create_shipment.php" class="btn btn-primary w-100 p-3">
            <i class="fas fa-plus-circle fa-2x mb-2"></i><br>
            Create Shipment
        </a>
    </div>
    <div class="col-md-3">
        <a href="admin_vehicles.php" class="btn btn-outline-primary w-100 p-3">
            <i class="fas fa-truck fa-2x mb-2"></i><br>
            Manage Fleet
        </a>
    </div>
    <div class="col-md-3">
        <a href="admin_drivers.php" class="btn btn-outline-primary w-100 p-3">
            <i class="fas fa-users fa-2x mb-2"></i><br>
            Manage Drivers
        </a>
    </div>
    <div class="col-md-3">
        <a href="admin_users.php" class="btn btn-outline-warning w-100 p-3">
            <i class="fas fa-user-cog fa-2x mb-2"></i><br>
            Manage Users
        </a>
    </div>
</div>

<!-- Location Search Bar -->
<div class="card mt-4">
    <div class="card-header">
        <i class="fas fa-globe-africa"></i>
        World Map Explorer - Search Any Location
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-7">
                <div class="input-group">
                    <span class="input-group-text bg-primary text-white">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" 
                           id="locationSearch" 
                           class="form-control form-control-lg" 
                           placeholder="Search any city, country, or address (e.g., Douala, Paris, New York, Tokyo...)" 
                           value="Cameroon">
                    <button class="btn btn-primary" type="button" id="searchBtn">
                        <i class="fas fa-location-dot me-1"></i> Go to Location
                    </button>
                </div>
                <div id="searchStatus" class="mt-2 small text-muted"></div>
            </div>
            <div class="col-md-5">
                <select id="quickLocations" class="form-select form-select-lg">
                    <option value="">🔽 Quick Select</option>
                    <optgroup label="🇨🇲 Cameroon">
                        <option value="Douala,Cameroon">Douala</option>
                        <option value="Yaoundé,Cameroon">Yaoundé</option>
                    </optgroup>
                    <optgroup label="🌍 Africa">
                        <option value="Lagos,Nigeria">Lagos</option>
                        <option value="Nairobi,Kenya">Nairobi</option>
                    </optgroup>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Map Container -->
<div class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <i class="fas fa-map-marked-alt"></i>
            Live Fleet Tracking
        </div>
        <div>
            <span class="badge bg-success me-1">● Active</span>
            <span class="badge bg-warning me-1">● Idle</span>
            <span class="badge bg-danger me-1">● Maintenance</span>
        </div>
    </div>
    <div class="card-body p-2">
        <div class="map-container" id="worldMap" style="height: 500px;"></div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-times-circle me-2"></i>Reject User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="GET" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="reject">
                    <input type="hidden" name="user_id" id="rejectUserId">
                    <p>Are you sure you want to reject <strong id="rejectUserName"></strong>?</p>
                    <div class="mb-3">
                        <label class="form-label">Reason for rejection</label>
                        <textarea name="reason" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Reject User</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// Convert vehicles to JSON for JavaScript
$vehicles_json = json_encode($vehicles ?? []);
?>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
// Reject modal handler
document.getElementById('rejectModal')?.addEventListener('show.bs.modal', function(event) {
    const button = event.relatedTarget;
    document.getElementById('rejectUserId').value = button.getAttribute('data-user-id');
    document.getElementById('rejectUserName').textContent = button.getAttribute('data-user-name');
});

// Map initialization
document.addEventListener("DOMContentLoaded", function() {
    const worldMap = L.map('worldMap').setView([5.5, 12.5], 7);
    
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap | TrackMaster Cameroon'
    }).addTo(worldMap);
    
    // Cameroon boundary
    L.rectangle([[2.0, 8.5], [13.0, 16.0]], {
        color: "#c49b3f",
        weight: 2,
        fill: false,
        dashArray: "5, 5"
    }).addTo(worldMap).bindPopup("<b>Cameroon</b>");
    
    // Vehicle markers
    const vehicles = <?php echo $vehicles_json; ?>;
    if (vehicles && vehicles.length) {
        vehicles.forEach(v => {
            const cities = {
                'Douala': [4.0511, 9.7679],
                'Yaoundé': [3.8480, 11.5021],
                'Garoua': [9.3000, 13.3833]
            };
            const coords = cities[v.city] || [4.0511, 9.7679];
            
            L.circleMarker(coords, {
                radius: 6,
                color: v.status === 'active' ? '#2e7d32' : '#b85e00',
                fillColor: v.status === 'active' ? '#2e7d32' : '#b85e00',
                fillOpacity: 0.7
            }).addTo(worldMap).bindPopup(`<b>${v.vehicle_number}</b><br>Status: ${v.status}`);
        });
    }
});

// Search function
async function searchLocation(query) {
    if (!query) return alert('Enter a location');
    document.getElementById('searchStatus').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Searching...';
    
    try {
        const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${query}&limit=1`);
        const data = await res.json();
        if (data[0]) {
            worldMap.setView([data[0].lat, data[0].lon], 10);
            document.getElementById('searchStatus').innerHTML = '<i class="fas fa-check-circle text-success"></i> Found';
        } else {
            document.getElementById('searchStatus').innerHTML = '<i class="fas fa-times-circle text-danger"></i> Not found';
        }
    } catch {
        document.getElementById('searchStatus').innerHTML = '<i class="fas fa-times-circle text-danger"></i> Error';
    }
}

// Event listeners
document.getElementById('searchBtn')?.addEventListener('click', () => {
    searchLocation(document.getElementById('locationSearch').value);
});

document.getElementById('locationSearch')?.addEventListener('keypress', (e) => {
    if (e.key === 'Enter') searchLocation(e.target.value);
});

document.getElementById('quickLocations')?.addEventListener('change', function() {
    if (this.value) searchLocation(this.value);
});
</script>

<style>
.stat-card {
    transition: transform 0.2s, box-shadow 0.2s;
    border: none;
    border-radius: 15px;
}
.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
}
.stat-icon {
    width: 60px;
    height: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.status-badge {
    padding: 8px 15px;
    border-radius: 30px;
    font-weight: 500;
}
.status-pending { background: #fef3c7; color: #92400e; }
.status-transit { background: #dbeafe; color: #1e40af; }
.status-delivered { background: #d1fae5; color: #065f46; }
.status-delayed { background: #fee2e2; color: #991b1b; }
.map-container { width: 100%; border-radius: 8px; overflow: hidden; }
</style>

<?php include 'includes/footer_main.php'; ?>