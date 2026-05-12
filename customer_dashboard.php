<?php
/**
 * =====================================================
 * CUSTOMER DASHBOARD - WITH FIXED SIDEBAR
 * =====================================================
 */

require_once 'includes/config.php';

// Check if user is customer
if (!isCustomer()) {
    // For testing - simulate customer login
    $_SESSION['user_id'] = 2;
    $_SESSION['user_name'] = 'John Customer';
    $_SESSION['user_role'] = 'customer';
    $_SESSION['user_email'] = 'john@example.com';
}

$user_id = $_SESSION['user_id'];
$page_title = 'Customer Dashboard';

// Get customer's shipments
$shipments = $pdo->prepare("
    SELECT * FROM shipments 
    WHERE customer_id = ? 
    ORDER BY created_at DESC
");
$shipments->execute([$user_id]);
$my_shipments = $shipments->fetchAll();

// Get statistics
$total = count($my_shipments);
$in_transit = count(array_filter($my_shipments, fn($s) => $s['status'] === 'in_transit'));
$delivered = count(array_filter($my_shipments, fn($s) => $s['status'] === 'delivered'));
$pending = count(array_filter($my_shipments, fn($s) => $s['status'] === 'pending'));

include 'includes/header_main.php';
?>

<!-- Fixed Top Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark fixed-top" style="background-color: var(--primary); z-index: 1030;">
    <div class="container-fluid">
        <button class="btn btn-outline-light d-lg-none me-2" type="button" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        <a class="navbar-brand" href="customer_dashboard.php">
            <i class="fas fa-box-open me-2"></i>Track<span style="color: var(--secondary);">Master</span>
        </a>
        <div class="ms-auto">
            <span class="text-white me-3">
                <i class="fas fa-user-circle me-1"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?>
            </span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-sign-out-alt me-1"></i> Logout
            </a>
        </div>
    </div>
</nav>

<!-- Fixed Sidebar -->
<div class="sidebar-fixed" id="customerSidebar" style="position: fixed; top: 60px; left: 0; width: 260px; height: calc(100vh - 60px); background-color: var(--primary); color: white; overflow-y: auto; z-index: 1020; transition: all 0.3s ease; box-shadow: 2px 0 10px rgba(0,0,0,0.1);">
    <div class="p-3">
        <div class="text-center text-white py-4">
            <i class="fas fa-user-circle fa-4x mb-2" style="color: var(--secondary);"></i>
            <h5 class="text-white"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h5>
            <p class="text-white-50 small">Customer</p>
            <hr style="border-color: rgba(255,255,255,0.1);">
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item mb-2">
                <a href="customer_dashboard.php" class="nav-link text-white active" style="padding: 12px 15px; border-radius: 8px; background-color: var(--secondary);">
                    <i class="fas fa-chart-pie me-3"></i> Dashboard
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="track.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-search me-3"></i> Track Shipment
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="customer_shipments.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-box me-3"></i> My Shipments
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="customer_history.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-history me-3"></i> History
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="customer_profile.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-id-card me-3"></i> Profile
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="customer_support.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-headset me-3"></i> Support
                </a>
            </li>
        </ul>
    </div>
    
    <div style="position: absolute; bottom: 20px; left: 0; width: 100%; padding: 0 20px;">
        <hr style="border-color: rgba(255,255,255,0.1);">
        <p class="text-white-50 small text-center mb-0">
            <i class="fas fa-clock me-1"></i> <?php echo date('Y-m-d H:i'); ?>
        </p>
    </div>
</div>

<!-- Main Content -->
<main style="margin-left: 260px; margin-top: 60px; padding: 20px; min-height: calc(100vh - 60px); background-color: var(--bg-light); transition: margin-left 0.3s ease;" id="mainContent">

<!-- Welcome Banner -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="text-white mb-2">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h4>
                        <p class="text-white-50 mb-0">
                            <i class="fas fa-box me-2"></i>You have <?php echo $total; ?> total shipments
                        </p>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark p-3">
                            <i class="fas fa-clock me-2"></i><?php echo date('l, F j, Y'); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-title">Total Shipments</div>
        <div class="stat-value"><?php echo $total; ?></div>
        <div class="stat-change">All time</div>
    </div>
    <div class="stat-card" style="border-left-color: var(--warning);">
        <div class="stat-title">In Transit</div>
        <div class="stat-value"><?php echo $in_transit; ?></div>
        <div class="stat-change">On the way</div>
    </div>
    <div class="stat-card" style="border-left-color: var(--success);">
        <div class="stat-title">Delivered</div>
        <div class="stat-value"><?php echo $delivered; ?></div>
        <div class="stat-change">Completed</div>
    </div>
    <div class="stat-card" style="border-left-color: var(--info);">
        <div class="stat-title">Pending</div>
        <div class="stat-value"><?php echo $pending; ?></div>
        <div class="stat-change">Awaiting pickup</div>
    </div>
</div>

<!-- Quick Track Card -->
<div class="card mb-4">
    <div class="card-body">
        <h5 class="card-title">
            <i class="fas fa-search me-2" style="color: var(--secondary);"></i>
            Track Your Shipment
        </h5>
        <form action="customer_track.php" method="GET" class="mt-3">
            <div class="input-group">
                <input type="text" 
                       name="track" 
                       class="form-control form-control-lg" 
                       placeholder="Enter tracking number (e.g., LGS2403001)"
                       required>
                <button class="btn btn-primary" type="submit">
                    <i class="fas fa-location-dot me-2"></i>Track Now
                </button>
            </div>
        </form>
    </div>
</div>

<!-- My Shipments -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <i class="fas fa-box"></i>
            My Recent Shipments
        </div>
        <a href="customer_shipments.php" class="btn btn-sm btn-outline-primary">
            View All <i class="fas fa-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="card-body">
        <?php if (empty($my_shipments)): ?>
            <div class="text-center py-5">
                <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">No shipments yet</h5>
                <p class="text-muted">You don't have any shipments to display.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Item</th>
                            <th>Origin → Destination</th>
                            <th>Status</th>
                            <th>Est. Delivery</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($my_shipments, 0, 5) as $s): ?>
                        <tr>
                            <td>
                                <strong class="text-primary">
                                    <?php echo htmlspecialchars($s['tracking_number']); ?>
                                </strong>
                            </td>
                            <td><?php echo htmlspecialchars($s['item_name']); ?></td>
                            <td>
                                <small>
                                    <i class="fas fa-map-marker-alt text-danger me-1"></i>
                                    <?php echo htmlspecialchars($s['origin_city'] ?? 'N/A'); ?>
                                    <i class="fas fa-arrow-right mx-1"></i>
                                    <i class="fas fa-flag-checkered text-success me-1"></i>
                                    <?php echo htmlspecialchars($s['destination_city'] ?? 'N/A'); ?>
                                </small>
                            </td>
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
                                    <?php echo ucwords(str_replace('_', ' ', $s['status'])); ?>
                                </span>
                            </td>
                            <td>
                                <?php echo $s['estimated_delivery_time'] 
                                    ? date('M d, Y', strtotime($s['estimated_delivery_time'])) 
                                    : 'Not set'; ?>
                            </td>
                            <td>
                                <a href="customer_track.php?track=<?php echo $s['tracking_number']; ?>" 
                                   class="btn btn-sm btn-outline-primary" title="Track">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Map -->
<div class="card mt-4">
    <div class="card-header">
        <i class="fas fa-map-marked-alt"></i>
        Shipment Tracking Map
    </div>
    <div class="card-body p-2">
        <div id="customerMap" style="height: 350px;"></div>
    </div>
</div>

</main>

<!-- Sidebar Toggle Script -->
<script>
    function toggleSidebar() {
        const sidebar = document.getElementById('customerSidebar');
        const mainContent = document.getElementById('mainContent');
        
        if (window.innerWidth <= 768) {
            if (sidebar.style.left === '0px' || sidebar.style.left === '') {
                sidebar.style.left = '-260px';
            } else {
                sidebar.style.left = '0px';
            }
        } else {
            if (sidebar.style.width === '80px' || sidebar.style.width === '') {
                sidebar.style.width = '80px';
                mainContent.style.marginLeft = '80px';
                document.querySelectorAll('.sidebar-fixed .nav-link span, .sidebar-fixed h5, .sidebar-fixed p, .sidebar-fixed hr').forEach(el => {
                    if (el) el.style.display = 'none';
                });
            } else {
                sidebar.style.width = '260px';
                mainContent.style.marginLeft = '260px';
                document.querySelectorAll('.sidebar-fixed .nav-link span, .sidebar-fixed h5, .sidebar-fixed p, .sidebar-fixed hr').forEach(el => {
                    if (el) el.style.display = '';
                });
            }
        }
    }
</script>

<?php
// Map for customer
$page_js = '
<script>
    var map = L.map("customerMap").setView([4.0511, 9.7679], 7);
    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        attribution: "© OpenStreetMap"
    }).addTo(map);
    
    // Sample shipment locations in Cameroon
    var markers = [
        { lat: 4.0511, lng: 9.7679, name: "Douala - Your package" },
        { lat: 3.8480, lng: 11.5021, name: "Yaoundé - Destination" }
    ];
    
    markers.forEach(function(m) {
        L.marker([m.lat, m.lng]).addTo(map).bindPopup(m.name);
    });
    
    // Draw route line
    L.polyline([[4.0511, 9.7679], [3.8480, 11.5021]], {
        color: "#c49b3f",
        weight: 3,
        dashArray: "5, 5"
    }).addTo(map);
</script>';

include 'includes/footer_main.php';
?>