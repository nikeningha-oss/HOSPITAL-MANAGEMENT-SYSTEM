<?php
/**
 * =====================================================
 * ADMIN SHIPMENTS MANAGEMENT
 * =====================================================
 */

require_once 'includes/config.php';

// Check if user is admin
if (!isAdmin()) {
    redirect('/login.php');
}

$page_title = 'Manage Shipments';

// Handle actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    if ($_GET['action'] === 'delete') {
        try {
            $pdo->prepare("DELETE FROM shipments WHERE id = ?")->execute([$id]);
            $_SESSION['flash_success'] = "Shipment deleted successfully";
        } catch (PDOException $e) {
            $_SESSION['flash_error'] = "Error deleting shipment";
        }
        redirect('/admin_shipments.php');
    }
}

// Filters
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query
$sql = "SELECT s.*, 
               v.vehicle_number,
               CONCAT(u.first_name, ' ', u.last_name) as driver_name,
               c.first_name as customer_first,
               c.last_name as customer_last
        FROM shipments s
        LEFT JOIN vehicles v ON s.assigned_vehicle_id = v.id
        LEFT JOIN users u ON s.assigned_driver_id = u.id
        LEFT JOIN users c ON s.customer_id = c.id
        WHERE 1=1";
$params = [];

if ($status_filter) {
    $sql .= " AND s.status = ?";
    $params[] = $status_filter;
}

if ($search) {
    $sql .= " AND (s.tracking_number LIKE ? OR s.item_name LIKE ? OR c.email LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if ($date_from) {
    $sql .= " AND DATE(s.created_at) >= ?";
    $params[] = $date_from;
}

if ($date_to) {
    $sql .= " AND DATE(s.created_at) <= ?";
    $params[] = $date_to;
}

$sql .= " ORDER BY s.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$shipments = $stmt->fetchAll();

// Get counts for stats
$total = count($shipments);
$in_transit = count(array_filter($shipments, fn($s) => $s['status'] === 'in_transit'));
$delivered = count(array_filter($shipments, fn($s) => $s['status'] === 'delivered'));
$pending = count(array_filter($shipments, fn($s) => $s['status'] === 'pending'));
$delayed = count(array_filter($shipments, fn($s) => $s['status'] === 'delayed'));

include 'includes/header_main.php';
include 'includes/header_admin.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="fas fa-box me-2" style="color: var(--secondary);"></i>
            Manage Shipments
        </h2>
        <p class="text-muted mb-0">View, filter, and manage all shipments</p>
    </div>
    <div>
        <a href="admin_create_shipment.php" class="btn btn-primary">
            <i class="fas fa-plus-circle me-2"></i>Create Shipment
        </a>
        <a href="admin_reports.php?export=shipments" class="btn btn-outline-secondary ms-2">
            <i class="fas fa-download me-2"></i>Export
        </a>
    </div>
</div>

<!-- Stats Cards -->
<div class="stats-grid mb-4">
    <div class="stat-card">
        <div class="stat-title">Total Shipments</div>
        <div class="stat-value"><?php echo $total; ?></div>
    </div>
    <div class="stat-card" style="border-left-color: var(--warning);">
        <div class="stat-title">In Transit</div>
        <div class="stat-value"><?php echo $in_transit; ?></div>
    </div>
    <div class="stat-card" style="border-left-color: var(--success);">
        <div class="stat-title">Delivered</div>
        <div class="stat-value"><?php echo $delivered; ?></div>
    </div>
    <div class="stat-card" style="border-left-color: var(--danger);">
        <div class="stat-title">Delayed</div>
        <div class="stat-value"><?php echo $delayed; ?></div>
    </div>
</div>

<!-- Filter Bar -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <div class="input-group">
                    <span class="input-group-text bg-primary text-white">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" 
                           name="search" 
                           class="form-control" 
                           placeholder="Search tracking, item, email..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="in_transit" <?php echo $status_filter === 'in_transit' ? 'selected' : ''; ?>>In Transit</option>
                    <option value="delivered" <?php echo $status_filter === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                    <option value="delayed" <?php echo $status_filter === 'delayed' ? 'selected' : ''; ?>>Delayed</option>
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>" placeholder="From">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>" placeholder="To">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter me-2"></i>Apply Filters
                </button>
                <a href="admin_shipments.php" class="btn btn-outline-secondary">
                    <i class="fas fa-redo me-2"></i>Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Shipments Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <i class="fas fa-list"></i>
            All Shipments (<?php echo count($shipments); ?>)
        </div>
        <div class="btn-group">
            <button class="btn btn-sm btn-outline-primary" onclick="exportTableToCSV()">
                <i class="fas fa-file-csv me-1"></i>CSV
            </button>
            <button class="btn btn-sm btn-outline-success" onclick="printTable()">
                <i class="fas fa-print me-1"></i>Print
            </button>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="shipmentsTable">
                <thead>
                    <tr>
                        <th>Tracking #</th>
                        <th>Customer</th>
                        <th>Item</th>
                        <th>Origin</th>
                        <th>Destination</th>
                        <th>Vehicle</th>
                        <th>Driver</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($shipments)): ?>
                        <tr>
                            <td colspan="10" class="text-center py-5">
                                <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No shipments found</h5>
                                <a href="admin_create_shipment.php" class="btn btn-primary mt-2">
                                    <i class="fas fa-plus me-2"></i>Create First Shipment
                                </a>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($shipments as $s): ?>
                        <tr>
                            <td>
                                <strong class="text-primary">
                                    <?php echo htmlspecialchars($s['tracking_number']); ?>
                                </strong>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($s['customer_first'] . ' ' . $s['customer_last']); ?>
                                <br>
                                <small class="text-muted"><?php echo htmlspecialchars($s['customer_email'] ?? ''); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($s['item_name']); ?></td>
                            <td><?php echo htmlspecialchars($s['origin_city'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($s['destination_city'] ?? 'N/A'); ?></td>
                            <td>
                                <?php if ($s['vehicle_number']): ?>
                                    <span class="badge bg-info"><?php echo $s['vehicle_number']; ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Not assigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($s['driver_name']): ?>
                                    <span class="badge bg-success"><?php echo $s['driver_name']; ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Not assigned</span>
                                <?php endif; ?>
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
                                <small class="text-muted">
                                    <?php echo date('M d, Y', strtotime($s['created_at'])); ?>
                                </small>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <a href="admin_view_shipment.php?id=<?php echo $s['id']; ?>" 
                                       class="btn btn-sm btn-outline-primary" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="admin_edit_shipment.php?id=<?php echo $s['id']; ?>" 
                                       class="btn btn-sm btn-outline-warning" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="admin_assign_driver.php?shipment=<?php echo $s['id']; ?>" 
                                       class="btn btn-sm btn-outline-success" title="Assign">
                                        <i class="fas fa-user-plus"></i>
                                    </a>
                                    <a href="track.php?track=<?php echo $s['tracking_number']; ?>" 
                                       class="btn btn-sm btn-outline-info" title="Track">
                                        <i class="fas fa-map-marker-alt"></i>
                                    </a>
                                    <a href="?action=delete&id=<?php echo $s['id']; ?>" 
                                       class="btn btn-sm btn-outline-danger" 
                                       onclick="return confirm('Delete this shipment?')"
                                       title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </a>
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

<script>
function exportTableToCSV() {
    const table = document.getElementById('shipmentsTable');
    const rows = table.querySelectorAll('tr');
    let csv = [];
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const rowData = [];
        cols.forEach(col => rowData.push('"' + col.innerText.replace(/"/g, '""') + '"'));
        csv.push(rowData.join(','));
    });
    
    const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'shipments_<?php echo date('Y-m-d'); ?>.csv';
    a.click();
}

function printTable() {
    const table = document.getElementById('shipmentsTable').outerHTML;
    const win = window.open('');
    win.document.write('<html><head><title>Shipments List</title>');
    win.document.write('<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">');
    win.document.write('</head><body>');
    win.document.write('<h2 class="text-center mb-4">Shipments List - <?php echo date('Y-m-d'); ?></h2>');
    win.document.write(table);
    win.document.write('</body></html>');
    win.print();
}
</script>

<?php include 'includes/footer_main.php'; ?>