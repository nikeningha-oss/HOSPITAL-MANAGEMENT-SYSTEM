<?php
/**
 * =====================================================
 * CUSTOMER HISTORY - Complete shipment history
 * =====================================================
 */

require_once 'includes/config.php';

if (!isCustomer()) {
    redirect('/login.php');
}

$user_id = $_SESSION['user_id'];
$page_title = 'Shipment History';

// Get all shipments with tracking events
$shipments = $pdo->prepare("
    SELECT s.*, 
           COUNT(te.id) as event_count,
           MAX(te.event_time) as last_event
    FROM shipments s
    LEFT JOIN tracking_events te ON s.id = te.shipment_id
    WHERE s.customer_id = ?
    GROUP BY s.id
    ORDER BY s.created_at DESC
");
$shipments->execute([$user_id]);
$all_shipments = $shipments->fetchAll();

include 'includes/header_main.php';
include 'includes/header_customer.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="fas fa-history me-2" style="color: var(--secondary);"></i>
            Shipment History
        </h2>
        <p class="text-muted mb-0">Complete timeline of all your shipments</p>
    </div>
</div>

<!-- Timeline View -->
<div class="row">
    <div class="col-md-4">
        <!-- Filters Card -->
        <div class="card sticky-top" style="top: 80px;">
            <div class="card-header">
                <i class="fas fa-filter me-2"></i>
                Filter History
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Date Range</label>
                    <select class="form-select" id="dateFilter">
                        <option value="all">All Time</option>
                        <option value="30">Last 30 Days</option>
                        <option value="90">Last 3 Months</option>
                        <option value="180">Last 6 Months</option>
                        <option value="365">Last Year</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <select class="form-select" id="statusFilter">
                        <option value="all">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="in_transit">In Transit</option>
                        <option value="delivered">Delivered</option>
                        <option value="delayed">Delayed</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Search</label>
                    <input type="text" class="form-control" id="searchFilter" 
                           placeholder="Tracking number or item...">
                </div>
                
                <button class="btn btn-primary w-100" onclick="applyFilters()">
                    <i class="fas fa-sync-alt me-2"></i>Apply Filters
                </button>
            </div>
            
            <!-- Summary Stats -->
            <div class="card-footer">
                <div class="d-flex justify-content-between">
                    <span>Total Shipments:</span>
                    <strong><?php echo count($all_shipments); ?></strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Delivered:</span>
                    <strong class="text-success">
                        <?php echo count(array_filter($all_shipments, fn($s) => $s['status'] === 'delivered')); ?>
                    </strong>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <!-- Timeline -->
        <div class="history-timeline">
            <?php if (empty($all_shipments)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
                    <h5 class="text-muted">No shipment history</h5>
                </div>
            <?php else: ?>
                <?php 
                $current_year = '';
                foreach ($all_shipments as $index => $s): 
                    $year = date('Y', strtotime($s['created_at']));
                    if ($year != $current_year):
                        $current_year = $year;
                ?>
                    <div class="year-divider">
                        <span class="year-badge"><?php echo $year; ?></span>
                    </div>
                <?php endif; ?>
                
                <div class="history-item" data-status="<?php echo $s['status']; ?>" 
                     data-date="<?php echo $s['created_at']; ?>"
                     data-search="<?php echo strtolower($s['tracking_number'] . ' ' . $s['item_name']); ?>">
                    <div class="history-icon">
                        <?php
                        $icon = 'fa-box';
                        $color = 'primary';
                        switch ($s['status']) {
                            case 'delivered':
                                $icon = 'fa-check-circle';
                                $color = 'success';
                                break;
                            case 'in_transit':
                                $icon = 'fa-truck';
                                $color = 'warning';
                                break;
                            case 'delayed':
                                $icon = 'fa-exclamation-circle';
                                $color = 'danger';
                                break;
                            case 'pending':
                                $icon = 'fa-clock';
                                $color = 'info';
                                break;
                        }
                        ?>
                        <div class="icon-circle bg-<?php echo $color; ?>">
                            <i class="fas <?php echo $icon; ?>"></i>
                        </div>
                    </div>
                    
                    <div class="history-content card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h5 class="mb-1">
                                        <a href="customer_track.php?track=<?php echo $s['tracking_number']; ?>" 
                                           class="text-primary">
                                            <?php echo htmlspecialchars($s['tracking_number']); ?>
                                        </a>
                                    </h5>
                                    <p class="mb-2">
                                        <strong><?php echo htmlspecialchars($s['item_name']); ?></strong>
                                    </p>
                                </div>
                                <span class="status-badge status-<?php 
                                    echo $s['status'] === 'in_transit' ? 'transit' : $s['status']; 
                                ?>">
                                    <?php echo ucwords(str_replace('_', ' ', $s['status'])); ?>
                                </span>
                            </div>
                            
                            <div class="row mt-3">
                                <div class="col-md-5">
                                    <small class="text-muted">FROM</small>
                                    <p class="mb-0">
                                        <i class="fas fa-map-marker-alt text-danger me-1"></i>
                                        <?php echo htmlspecialchars($s['origin_city'] ?? 'N/A'); ?>
                                    </p>
                                </div>
                                <div class="col-md-2 text-center">
                                    <i class="fas fa-arrow-right"></i>
                                </div>
                                <div class="col-md-5">
                                    <small class="text-muted">TO</small>
                                    <p class="mb-0">
                                        <i class="fas fa-flag-checkered text-success me-1"></i>
                                        <?php echo htmlspecialchars($s['destination_city'] ?? 'N/A'); ?>
                                    </p>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div>
                                    <small class="text-muted">
                                        <i class="far fa-calendar-alt me-1"></i>
                                        Created: <?php echo date('M d, Y', strtotime($s['created_at'])); ?>
                                    </small>
                                    <?php if ($s['last_event']): ?>
                                        <br>
                                        <small class="text-muted">
                                            <i class="far fa-clock me-1"></i>
                                            Last update: <?php echo date('M d, Y H:i', strtotime($s['last_event'])); ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                                
                                <div>
                                    <a href="customer_track.php?track=<?php echo $s['tracking_number']; ?>" 
                                       class="btn btn-sm btn-outline-primary">
                                        View Details <i class="fas fa-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                            
                            <?php if ($s['event_count'] > 0): ?>
                                <div class="mt-2">
                                    <span class="badge bg-info">
                                        <i class="fas fa-history me-1"></i>
                                        <?php echo $s['event_count']; ?> tracking events
                                    </span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.history-timeline {
    position: relative;
    padding-left: 30px;
}

.history-timeline::before {
    content: '';
    position: absolute;
    left: 15px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: var(--border-color);
    z-index: 1;
}

.year-divider {
    position: relative;
    margin: 30px 0 20px -30px;
}

.year-badge {
    background: var(--primary);
    color: white;
    padding: 5px 15px;
    border-radius: 30px;
    font-weight: 600;
    display: inline-block;
    z-index: 2;
    position: relative;
}

.history-item {
    position: relative;
    margin-bottom: 30px;
}

.history-icon {
    position: absolute;
    left: -45px;
    top: 20px;
    z-index: 2;
}

.icon-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    border: 3px solid white;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.history-content {
    margin-left: 20px;
}

.sticky-top {
    top: 80px;
    z-index: 100;
}

@media (max-width: 768px) {
    .history-timeline {
        padding-left: 20px;
    }
    .history-icon {
        left: -35px;
    }
    .icon-circle {
        width: 30px;
        height: 30px;
    }
}
</style>

<script>
function applyFilters() {
    const dateFilter = document.getElementById('dateFilter').value;
    const statusFilter = document.getElementById('statusFilter').value;
    const searchFilter = document.getElementById('searchFilter').value.toLowerCase();
    
    const items = document.querySelectorAll('.history-item');
    const now = new Date();
    
    items.forEach(item => {
        let show = true;
        
        // Status filter
        if (statusFilter !== 'all' && item.dataset.status !== statusFilter) {
            show = false;
        }
        
        // Date filter
        if (dateFilter !== 'all' && show) {
            const itemDate = new Date(item.dataset.date);
            const daysDiff = (now - itemDate) / (1000 * 60 * 60 * 24);
            if (daysDiff > parseInt(dateFilter)) {
                show = false;
            }
        }
        
        // Search filter
        if (searchFilter && show) {
            if (!item.dataset.search.includes(searchFilter)) {
                show = false;
            }
        }
        
        item.style.display = show ? 'block' : 'none';
    });
}

// Real-time search
document.getElementById('searchFilter').addEventListener('keyup', applyFilters);
document.getElementById('statusFilter').addEventListener('change', applyFilters);
document.getElementById('dateFilter').addEventListener('change', applyFilters);
</script>

<?php include 'includes/footer_main.php'; ?>