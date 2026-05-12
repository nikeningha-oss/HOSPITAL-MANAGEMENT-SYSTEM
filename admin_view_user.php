<?php
/**
 * =====================================================
 * ADMIN VIEW USER - View detailed user information
 * =====================================================
 */

require_once 'includes/config.php';

if (!isAdmin()) {
    redirect('/admin_login.php');
}

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$user_id) {
    $_SESSION['flash_error'] = "No user specified";
    redirect('/admin_users.php');
}

// Get user details
$stmt = $pdo->prepare("
    SELECT u.*, 
           d.license_number, d.experience_years, d.vehicle_type_preference, d.verified as driver_verified,
           a.company_name, a.company_registration, a.position, a.verified as admin_verified,
           (SELECT COUNT(*) FROM shipments WHERE customer_id = u.id) as total_shipments,
           (SELECT COUNT(*) FROM shipments WHERE assigned_driver_id = u.id) as assigned_shipments,
           (SELECT COUNT(*) FROM shipments WHERE customer_id = u.id AND status = 'delivered') as delivered_shipments
    FROM users u
    LEFT JOIN driver_details d ON u.id = d.user_id
    LEFT JOIN admin_details a ON u.id = a.user_id
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION['flash_error'] = "User not found";
    redirect('/admin_users.php');
}

// Get user's recent activity - with error handling
$recent_activities = [];
try {
    // Check if activity_log table exists
    $table_check = $pdo->query("SHOW TABLES LIKE 'activity_log'");
    if ($table_check->rowCount() > 0) {
        $activities = $pdo->prepare("
            SELECT * FROM activity_log 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT 20
        ");
        $activities->execute([$user_id]);
        $recent_activities = $activities->fetchAll();
    }
} catch (Exception $e) {
    // Table doesn't exist - just ignore
    error_log("Activity log table not found: " . $e->getMessage());
}

// Get user's shipments if customer
$user_shipments = [];
if ($user['role'] === 'customer') {
    $shipments = $pdo->prepare("
        SELECT * FROM shipments 
        WHERE customer_id = ? 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $shipments->execute([$user_id]);
    $user_shipments = $shipments->fetchAll();
}

// Get user's assigned shipments if driver
$driver_shipments = [];
if ($user['role'] === 'driver') {
    $shipments = $pdo->prepare("
        SELECT s.*, v.vehicle_number 
        FROM shipments s
        LEFT JOIN vehicles v ON s.assigned_vehicle_id = v.id
        WHERE s.assigned_driver_id = ? 
        ORDER BY s.created_at DESC 
        LIMIT 10
    ");
    $shipments->execute([$user_id]);
    $driver_shipments = $shipments->fetchAll();
}

include 'includes/header_main.php';
include 'includes/header_admin.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="fas fa-user-circle me-2" style="color: var(--secondary);"></i>
            User Details
        </h2>
        <p class="text-muted mb-0">Viewing information for <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
    </div>
    <div class="btn-group">
        <a href="admin_users.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Users
        </a>
        <a href="admin_edit_user.php?id=<?php echo $user_id; ?>" class="btn btn-primary">
            <i class="fas fa-edit me-2"></i>Edit User
        </a>
    </div>
</div>

<!-- User Status Banner -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card bg-<?php 
            echo $user['is_active'] ? 'success' : 
                (($user['approval_status'] ?? '') === 'pending' ? 'warning' : 
                (($user['approval_status'] ?? '') === 'rejected' ? 'danger' : 'secondary')); 
        ?> text-white border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex flex-wrap align-items-center justify-content-between">
                    <div>
                        <h4 class="text-white mb-2">
                            <i class="fas fa-<?php 
                                echo $user['role'] === 'admin' ? 'crown' : 
                                    ($user['role'] === 'driver' ? 'truck' : 'user'); 
                            ?> me-2"></i>
                            <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                        </h4>
                        <p class="text-white-50 mb-0">
                            <i class="fas fa-envelope me-2"></i><?php echo $user['email']; ?>
                            <?php if ($user['phone']): ?>
                                | <i class="fas fa-phone ms-3 me-2"></i><?php echo $user['phone']; ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <div class="mt-2 mt-sm-0">
                        <span class="badge bg-light text-dark p-3 me-2">
                            <i class="fas fa-tag me-2"></i><?php echo ucfirst($user['role']); ?>
                        </span>
                        <span class="badge bg-white text-dark p-3">
                            <i class="fas fa-<?php 
                                echo $user['is_active'] ? 'check-circle text-success' : 
                                    (($user['approval_status'] ?? '') === 'pending' ? 'clock text-warning' : 
                                    (($user['approval_status'] ?? '') === 'rejected' ? 'times-circle text-danger' : 'minus-circle text-secondary')); 
                            ?> me-2"></i>
                            <?php 
                            if ($user['is_active']) echo 'Active';
                            elseif (($user['approval_status'] ?? '') === 'pending') echo 'Pending Approval';
                            elseif (($user['approval_status'] ?? '') === 'rejected') echo 'Rejected';
                            else echo 'Inactive';
                            ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column - User Information -->
    <div class="col-lg-4">
        <!-- Personal Info Card -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">
                    <i class="fas fa-id-card me-2" style="color: var(--primary);"></i>
                    Personal Information
                </h5>
            </div>
            <div class="card-body">
                <table class="table table-sm">
                    <tr>
                        <th style="width: 40%;">Username:</th>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                    </tr>
                    <tr>
                        <th>Full Name:</th>
                        <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                    </tr>
                    <tr>
                        <th>Email:</th>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                    </tr>
                    <tr>
                        <th>Phone:</th>
                        <td><?php echo htmlspecialchars($user['phone'] ?? 'Not provided'); ?></td>
                    </tr>
                    <tr>
                        <th>Address:</th>
                        <td><?php echo htmlspecialchars($user['address'] ?? 'Not provided'); ?></td>
                    </tr>
                    <tr>
                        <th>City:</th>
                        <td><?php echo htmlspecialchars($user['city'] ?? 'Not provided'); ?></td>
                    </tr>
                    <tr>
                        <th>Joined:</th>
                        <td><?php echo date('F j, Y', strtotime($user['created_at'])); ?></td>
                    </tr>
                    <tr>
                        <th>Last Login:</th>
                        <td><?php echo $user['last_login'] ? date('F j, Y H:i', strtotime($user['last_login'])) : 'Never'; ?></td>
                    </tr>
                </table>
            </div>
        </div>
        
        <!-- Role Specific Info -->
        <?php if ($user['role'] === 'driver'): ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">
                    <i class="fas fa-truck me-2" style="color: var(--success);"></i>
                    Driver Information
                </h5>
            </div>
            <div class="card-body">
                <table class="table table-sm">
                    <tr>
                        <th style="width: 40%;">License Number:</th>
                        <td><?php echo htmlspecialchars($user['license_number'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Experience:</th>
                        <td><?php echo $user['experience_years'] ?? 0; ?> years</td>
                    </tr>
                    <tr>
                        <th>Vehicle Preference:</th>
                        <td><?php echo ucfirst($user['vehicle_type_preference'] ?? 'Any'); ?></td>
                    </tr>
                    <tr>
                        <th>Verification Status:</th>
                        <td>
                            <?php if ($user['driver_verified']): ?>
                                <span class="badge bg-success">Verified</span>
                            <?php else: ?>
                                <span class="badge bg-warning">Pending</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if ($user['role'] === 'admin'): ?>
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">
                    <i class="fas fa-crown me-2" style="color: var(--warning);"></i>
                    Administrator Information
                </h5>
            </div>
            <div class="card-body">
                <table class="table table-sm">
                    <tr>
                        <th style="width: 40%;">Company:</th>
                        <td><?php echo htmlspecialchars($user['company_name'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Registration:</th>
                        <td><?php echo htmlspecialchars($user['company_registration'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Position:</th>
                        <td><?php echo htmlspecialchars($user['position'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th>Verification:</th>
                        <td>
                            <?php if ($user['admin_verified']): ?>
                                <span class="badge bg-success">Verified</span>
                            <?php else: ?>
                                <span class="badge bg-warning">Pending</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Statistics Card -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold mb-0">
                    <i class="fas fa-chart-pie me-2" style="color: var(--info);"></i>
                    Statistics
                </h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <?php if ($user['role'] === 'customer'): ?>
                        <div class="col-4">
                            <h3 class="fw-bold text-primary"><?php echo $user['total_shipments'] ?? 0; ?></h3>
                            <small class="text-muted">Total</small>
                        </div>
                        <div class="col-4">
                            <h3 class="fw-bold text-success"><?php echo $user['delivered_shipments'] ?? 0; ?></h3>
                            <small class="text-muted">Delivered</small>
                        </div>
                        <div class="col-4">
                            <h3 class="fw-bold text-warning"><?php echo ($user['total_shipments'] ?? 0) - ($user['delivered_shipments'] ?? 0); ?></h3>
                            <small class="text-muted">Pending</small>
                        </div>
                    <?php elseif ($user['role'] === 'driver'): ?>
                        <div class="col-6">
                            <h3 class="fw-bold text-primary"><?php echo $user['assigned_shipments'] ?? 0; ?></h3>
                            <small class="text-muted">Assigned</small>
                        </div>
                        <div class="col-6">
                            <h3 class="fw-bold text-success"><?php echo $user['delivered_shipments'] ?? 0; ?></h3>
                            <small class="text-muted">Completed</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Right Column - Activity & Shipments -->
    <div class="col-lg-8">
        <!-- Recent Activity -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0">
                    <i class="fas fa-history me-2" style="color: var(--secondary);"></i>
                    Recent Activity
                </h5>
                <span class="badge bg-light">Last <?php echo count($recent_activities); ?> actions</span>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php if (empty($recent_activities)): ?>
                        <div class="list-group-item text-center py-4">
                            <i class="fas fa-clock fa-2x text-muted mb-2"></i>
                            <p class="text-muted mb-0">No recent activity found</p>
                            <?php if (!($pdo->query("SHOW TABLES LIKE 'activity_log'")->rowCount() > 0)): ?>
                                <small class="text-muted">(Activity log table not set up)</small>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <?php foreach ($recent_activities as $activity): ?>
                            <div class="list-group-item">
                                <div class="d-flex align-items-center">
                                    <div class="activity-icon me-3">
                                        <i class="fas fa-<?php 
                                            echo strpos($activity['action'] ?? '', 'login') !== false ? 'sign-in-alt' : 
                                                (strpos($activity['action'] ?? '', 'shipment') !== false ? 'box' : 
                                                (strpos($activity['action'] ?? '', 'driver') !== false ? 'truck' : 'circle')); 
                                        ?> text-primary"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <p class="mb-1"><?php echo htmlspecialchars($activity['description'] ?? $activity['action'] ?? 'Activity recorded'); ?></p>
                                        <small class="text-muted">
                                            <i class="far fa-clock me-1"></i>
                                            <?php echo isset($activity['created_at']) ? date('M j, Y H:i', strtotime($activity['created_at'])) : 'Unknown date'; ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- User's Shipments (if customer) -->
        <?php if ($user['role'] === 'customer' && !empty($user_shipments)): ?>
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0">
                    <i class="fas fa-box me-2" style="color: var(--primary);"></i>
                    Recent Shipments
                </h5>
                <a href="admin_shipments.php?customer_id=<?php echo $user_id; ?>" class="btn btn-sm btn-outline-primary">
                    View All
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Tracking #</th>
                                <th>Item</th>
                                <th>Destination</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($user_shipments as $s): ?>
                                <tr>
                                    <td>
                                        <a href="admin_view_shipment.php?id=<?php echo $s['id']; ?>" class="text-primary">
                                            <?php echo $s['tracking_number']; ?>
                                        </a>
                                    </td>
                                    <td><?php echo $s['item_name']; ?></td>
                                    <td><?php echo $s['destination_city']; ?></td>
                                    <td>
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
                                            <?php echo ucfirst($s['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($s['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Driver's Assigned Shipments -->
        <?php if ($user['role'] === 'driver' && !empty($driver_shipments)): ?>
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0">
                    <i class="fas fa-tasks me-2" style="color: var(--success);"></i>
                    Assigned Shipments
                </h5>
                <a href="admin_shipments.php?driver_id=<?php echo $user_id; ?>" class="btn btn-sm btn-outline-success">
                    View All
                </a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Tracking #</th>
                                <th>Item</th>
                                <th>From</th>
                                <th>To</th>
                                <th>Vehicle</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($driver_shipments as $s): ?>
                                <tr>
                                    <td>
                                        <a href="admin_view_shipment.php?id=<?php echo $s['id']; ?>" class="text-primary">
                                            <?php echo $s['tracking_number']; ?>
                                        </a>
                                    </td>
                                    <td><?php echo $s['item_name']; ?></td>
                                    <td><?php echo $s['origin_city']; ?></td>
                                    <td><?php echo $s['destination_city']; ?></td>
                                    <td><?php echo $s['vehicle_number'] ?? 'N/A'; ?></td>
                                    <td>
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
                                            <?php echo ucfirst($s['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.activity-icon {
    width: 35px;
    height: 35px;
    background: var(--bg-light);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.status-badge {
    display: inline-block;
    padding: 0.35rem 0.75rem;
    border-radius: 2rem;
    font-size: 0.85rem;
    font-weight: 500;
}

.status-pending {
    background: #fff3cd;
    color: #856404;
}

.status-transit {
    background: #cce5ff;
    color: #004085;
}

.status-delivered {
    background: #d4edda;
    color: #155724;
}

.status-delayed {
    background: #f8d7da;
    color: #721c24;
}
</style>

<?php include 'includes/footer_main.php'; ?>