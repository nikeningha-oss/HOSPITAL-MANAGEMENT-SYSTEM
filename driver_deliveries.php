<?php
/**
 * =====================================================
 * DRIVER DELIVERIES - COMPLETE DELIVERIES MANAGEMENT
 * =====================================================
 */

require_once 'includes/config.php';

if (!isDriver()) {
    $_SESSION['user_id'] = 3;
    $_SESSION['user_name'] = 'Jean Kamga';
    $_SESSION['user_role'] = 'driver';
    $_SESSION['user_email'] = 'driver@example.com';
}

$driver_id = $_SESSION['user_id'];
$page_title = 'My Deliveries';

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$search_term = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 15;
$offset = ($page - 1) * $per_page;

// Build query
$query = "SELECT * FROM shipments WHERE assigned_driver_id = ?";
$count_query = "SELECT COUNT(*) FROM shipments WHERE assigned_driver_id = ?";
$params = [$driver_id];

if ($status_filter !== 'all') {
    $query .= " AND status = ?";
    $count_query .= " AND status = ?";
    $params[] = $status_filter;
}

if ($search_term) {
    $query .= " AND (tracking_number LIKE ? OR item_name LIKE ? OR destination_city LIKE ?)";
    $count_query .= " AND (tracking_number LIKE ? OR item_name LIKE ? OR destination_city LIKE ?)";
    $search_param = "%$search_term%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
}

$query .= " ORDER BY 
    CASE status 
        WHEN 'in_transit' THEN 1
        WHEN 'pending' THEN 2
        WHEN 'delayed' THEN 3
        WHEN 'delivered' THEN 4
    END,
    estimated_delivery_time ASC
    LIMIT ? OFFSET ?";

// Get total count
$count_stmt = $pdo->prepare($count_query);
$count_stmt->execute($params);
$total_shipments = $count_stmt->fetchColumn();
$total_pages = ceil($total_shipments / $per_page);

// Add pagination parameters
$params[] = $per_page;
$params[] = $offset;

// Get shipments
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$shipments = $stmt->fetchAll();

include 'includes/header_main.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Deliveries - TrackMaster</title>
    <style>
        .filter-btn {
            transition: all 0.3s;
            margin-right: 8px;
            margin-bottom: 8px;
        }
        .filter-btn.active {
            background-color: var(--secondary);
            color: white;
            border-color: var(--secondary);
        }
        .delivery-card {
        transition: transform 0.2s, box-shadow 0.2s;
        border-left: 4px solid transparent;
    }
    .delivery-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }
    .delivery-card.status-pending { border-left-color: var(--warning); }
    .delivery-card.status-transit { border-left-color: var(--info); }
    .delivery-card.status-delivered { border-left-color: var(--success); }
    .delivery-card.status-delayed { border-left-color: var(--danger); }
    
    .timeline {
        position: relative;
        padding-left: 30px;
    }
    .timeline::before {
        content: '';
        position: absolute;
        left: 10px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: #e2e8f0;
    }
    .timeline-item {
        position: relative;
        margin-bottom: 20px;
    }
    .timeline-item::before {
        content: '';
        position: absolute;
        left: -26px;
        top: 5px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: var(--secondary);
        border: 2px solid white;
        box-shadow: 0 0 0 2px var(--secondary);
    }
    </style>
</head>
<body>

<!-- Fixed Top Navigation (same as dashboard) -->
<nav class="navbar navbar-expand-lg navbar-dark fixed-top" style="background-color: var(--primary); z-index: 1030;">
    <div class="container-fluid">
        <button class="btn btn-outline-light d-lg-none me-2" type="button" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i>
        </button>
        <a class="navbar-brand" href="driver_dashboard.php">
            <i class="fas fa-truck me-2"></i>Track<span style="color: var(--secondary);">Master</span>
            <small class="text-white-50 ms-2">Driver Portal</small>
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

<!-- Sidebar (same as dashboard) -->
<div class="sidebar-fixed" id="driverSidebar" style="position: fixed; top: 60px; left: 0; width: 260px; height: calc(100vh - 60px); background-color: var(--primary); color: white; overflow-y: auto; z-index: 1020; transition: all 0.3s ease;">
    <div class="p-3">
        <div class="text-center text-white py-4">
            <i class="fas fa-user-circle fa-4x mb-2" style="color: var(--secondary);"></i>
            <h5 class="text-white"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h5>
            <hr style="border-color: rgba(255,255,255,0.1);">
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item mb-2">
                <a href="driver_dashboard.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-chart-pie me-3"></i> Dashboard
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="driver_deliveries.php" class="nav-link text-white active" style="padding: 12px 15px; border-radius: 8px; background-color: var(--secondary);">
                    <i class="fas fa-tasks me-3"></i> My Deliveries
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="driver_update_location.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-map-marker-alt me-3"></i> Update Location
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="driver_scan_qr.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-qrcode me-3"></i> Scan QR Code
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="driver_history.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-history me-3"></i> Delivery History
                </a>
            </li>
            <li class="nav-item mb-2">
                <a href="driver_profile.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
                    <i class="fas fa-id-card me-3"></i> Profile
                </a>
            </li>
        </ul>
    </div>
</div>

<!-- Main Content -->
<main style="margin-left: 260px; margin-top: 60px; padding: 20px; min-height: calc(100vh - 60px); background-color: var(--bg-light);" id="mainContent">

<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h3 class="mb-1">
                        <i class="fas fa-tasks text-primary me-2"></i>
                        My Deliveries
                    </h3>
                    <p class="text-muted">Manage and track all your assigned deliveries</p>
                </div>
                <div>
                    <button class="btn btn-success" onclick="window.print()">
                        <i class="fas fa-print me-2"></i> Print Report
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <div class="d-flex flex-wrap">
                                <a href="?status=all" class="btn filter-btn <?php echo $status_filter == 'all' ? 'active' : 'btn-outline-secondary'; ?>">
                                    <i class="fas fa-list me-1"></i> All
                                </a>
                                <a href="?status=pending" class="btn filter-btn <?php echo $status_filter == 'pending' ? 'active' : 'btn-outline-warning'; ?>">
                                    <i class="fas fa-clock me-1"></i> Pending
                                </a>
                                <a href="?status=in_transit" class="btn filter-btn <?php echo $status_filter == 'in_transit' ? 'active' : 'btn-outline-info'; ?>">
                                    <i class="fas fa-truck me-1"></i> In Transit
                                </a>
                                <a href="?status=delayed" class="btn filter-btn <?php echo $status_filter == 'delayed' ? 'active' : 'btn-outline-danger'; ?>">
                                    <i class="fas fa-exclamation-triangle me-1"></i> Delayed
                                </a>
                                <a href="?status=delivered" class="btn filter-btn <?php echo $status_filter == 'delivered' ? 'active' : 'btn-outline-success'; ?>">
                                    <i class="fas fa-check-circle me-1"></i> Delivered
                                </a>
                            </div>
                        </div>
                        <div class="col-md-4 mt-3 mt-md-0">
                            <form method="GET" class="d-flex">
                                <?php if ($status_filter != 'all'): ?>
                                    <input type="hidden" name="status" value="<?php echo $status_filter; ?>">
                                <?php endif; ?>
                                <input type="text" name="search" class="form-control" placeholder="Search tracking #, item, destination..." value="<?php echo htmlspecialchars($search_term); ?>">
                                <button type="submit" class="btn btn-primary ms-2">
                                    <i class="fas fa-search"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Deliveries Grid -->
    <div class="row">
        <div class="col-12">
            <?php if (empty($shipments)): ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
                        <h4 class="text-muted">No deliveries found</h4>
                        <p class="text-muted">Try adjusting your filters or check back later.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($shipments as $shipment): ?>
                    <div class="card delivery-card mb-3 status-<?php echo $shipment['status']; ?>">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-7">
                                    <div class="d-flex align-items-start mb-3">
                                        <div class="flex-shrink-0">
                                            <?php
                                            $icon = match($shipment['status']) {
                                                'pending' => 'fa-clock',
                                                'in_transit' => 'fa-truck',
                                                'delivered' => 'fa-check-circle',
                                                'delayed' => 'fa-exclamation-triangle',
                                                default => 'fa-box'
                                            };
                                            $color = match($shipment['status']) {
                                                'pending' => 'warning',
                                                'in_transit' => 'info',
                                                'delivered' => 'success',
                                                'delayed' => 'danger',
                                                default => 'secondary'
                                            };
                                            ?>
                                            <i class="fas <?php echo $icon; ?> fa-2x text-<?php echo $color; ?> me-3"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h5 class="mb-1">
                                                <?php echo htmlspecialchars($shipment['tracking_number']); ?>
                                                <span class="badge bg-<?php echo $color; ?> ms-2">
                                                    <?php echo ucwords(str_replace('_', ' ', $shipment['status'])); ?>
                                                </span>
                                            </h5>
                                            <p class="mb-2">
                                                <strong><?php echo htmlspecialchars($shipment['item_name']); ?></strong>
                                                <?php if ($shipment['weight_kg']): ?>
                                                    <span class="text-muted">(<?php echo $shipment['weight_kg']; ?> kg)</span>
                                                <?php endif; ?>
                                            </p>
                                            <div class="row small">
                                                <div class="col-md-6">
                                                    <i class="fas fa-map-marker-alt text-danger me-1"></i>
                                                    From: <?php echo htmlspecialchars($shipment['origin_city'] ?? 'N/A'); ?>
                                                </div>
                                                <div class="col-md-6">
                                                    <i class="fas fa-flag-checkered text-success me-1"></i>
                                                    To: <?php echo htmlspecialchars($shipment['destination_city'] ?? 'N/A'); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="timeline">
                                        <?php
                                        $statuses = [
                                            'pending' => 'Order Received',
                                            'picked_up' => 'Picked Up',
                                            'in_transit' => 'In Transit',
                                            'out_for_delivery' => 'Out for Delivery',
                                            'delivered' => 'Delivered'
                                        ];
                                        $current_status = $shipment['status'];
                                        $found_current = false;
                                        foreach ($statuses as $key => $label):
                                            $is_completed = !$found_current && ($key == $current_status || $found_current);
                                            if ($key == $current_status) $found_current = true;
                                        ?>
                                            <div class="timeline-item">
                                                <div class="d-flex justify-content-between">
                                                    <span class="<?php echo $is_completed ? 'text-dark' : 'text-muted'; ?>">
                                                        <i class="fas <?php echo $is_completed ? 'fa-check-circle' : 'fa-circle'; ?> me-2"></i>
                                                        <?php echo $label; ?>
                                                    </span>
                                                    <?php if ($is_completed && $shipment['updated_at']): ?>
                                                        <small class="text-muted"><?php echo date('H:i', strtotime($shipment['updated_at'])); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <div class="col-md-5">
                                    <div class="border-start ps-3">
                                        <div class="mb-3">
                                            <small class="text-muted d-block">Estimated Delivery</small>
                                            <strong>
                                                <i class="far fa-calendar-alt me-1"></i>
                                                <?php echo $shipment['estimated_delivery_time'] ? date('M d, Y H:i', strtotime($shipment['estimated_delivery_time'])) : 'Not set'; ?>
                                            </strong>
                                        </div>
                                        
                                        <?php if ($shipment['special_instructions']): ?>
                                            <div class="mb-3">
                                                <small class="text-muted d-block">Special Instructions</small>
                                                <p class="small mb-0"><?php echo htmlspecialchars($shipment['special_instructions']); ?></p>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="d-grid gap-2">
                                            <a href="driver_view_delivery.php?id=<?php echo $shipment['id']; ?>" class="btn btn-outline-primary">
                                                <i class="fas fa-eye me-2"></i> View Details
                                            </a>
                                            <?php if ($shipment['status'] != 'delivered'): ?>
                                                <a href="driver_update_status.php?id=<?php echo $shipment['id']; ?>" class="btn btn-success">
                                                    <i class="fas fa-sync-alt me-2"></i> Update Status
                                                </a>
                                                <button onclick="startNavigation(<?php echo $shipment['id']; ?>)" class="btn btn-info text-white">
                                                    <i class="fas fa-directions me-2"></i> Navigate
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav>
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search_term); ?>">Previous</a>
                            </li>
                            <?php for ($i = 1; $i <= min(5, $total_pages); $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search_term); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>&status=<?php echo $status_filter; ?>&search=<?php echo urlencode($search_term); ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

</main>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('driverSidebar');
    const mainContent = document.getElementById('mainContent');
    
    if (window.innerWidth <= 768) {
        if (sidebar.style.left === '0px' || sidebar.style.left === '') {
            sidebar.style.left = '-260px';
        } else {
            sidebar.style.left = '0px';
        }
    } else {
        if (sidebar.style.width === '80px') {
            sidebar.style.width = '260px';
            mainContent.style.marginLeft = '260px';
        } else {
            sidebar.style.width = '80px';
            mainContent.style.marginLeft = '80px';
        }
    }
}

function startNavigation(shipmentId) {
    Swal.fire({
        title: 'Start Navigation?',
        text: 'Open maps for directions?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Yes, navigate',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            window.open('https://www.google.com/maps', '_blank');
        }
    });
}
</script>

<?php include 'includes/footer_main.php'; ?>