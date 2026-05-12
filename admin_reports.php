<?php
/**
 * =====================================================
 * ADMIN REPORTS & ANALYTICS
 * =====================================================
 */

require_once 'includes/config.php';

// Check if user is admin
if (!isAdmin()) {
    redirect('/admin_login.php');
}

$page_title = 'Reports & Analytics';

// Get date range
$end_date = $_GET['end_date'] ?? date('Y-m-d');
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$report_type = $_GET['report_type'] ?? 'overview';

// Get daily shipments - FIXED SQL (removed 'delayed' as alias)
$daily_shipments = $pdo->prepare("
    SELECT DATE(created_at) as date, 
           COUNT(*) as total,
           SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_count,
           SUM(CASE WHEN status = 'in_transit' THEN 1 ELSE 0 END) as transit_count,
           SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
           SUM(CASE WHEN status = 'delayed' THEN 1 ELSE 0 END) as delayed_count
    FROM shipments
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY DATE(created_at)
    ORDER BY date
");
$daily_shipments->execute([$start_date, $end_date]);
$daily_data = $daily_shipments->fetchAll();

// Get status distribution
$status_dist = $pdo->query("
    SELECT status, COUNT(*) as count
    FROM shipments
    GROUP BY status
")->fetchAll();

// Get top destinations
$top_destinations = $pdo->query("
    SELECT destination_city, COUNT(*) as count
    FROM shipments
    WHERE destination_city IS NOT NULL
    GROUP BY destination_city
    ORDER BY count DESC
    LIMIT 10
")->fetchAll();

// Get driver performance - FIXED SQL (removed 'delayed' as alias)
$driver_performance = $pdo->query("
    SELECT 
        CONCAT(u.first_name, ' ', u.last_name) as driver_name,
        COUNT(s.id) as total_shipments,
        SUM(CASE WHEN s.status = 'delivered' THEN 1 ELSE 0 END) as completed_count,
        SUM(CASE WHEN s.status = 'delayed' THEN 1 ELSE 0 END) as delayed_count,
        AVG(CASE WHEN s.actual_delivery_time IS NOT NULL 
                 AND s.estimated_delivery_time IS NOT NULL
            THEN TIMESTAMPDIFF(HOUR, s.estimated_delivery_time, s.actual_delivery_time)
            ELSE NULL END) as avg_delay_hours
    FROM users u
    LEFT JOIN shipments s ON u.id = s.assigned_driver_id
    WHERE u.role = 'driver'
    GROUP BY u.id
    ORDER BY completed_count DESC
")->fetchAll();

// Get vehicle utilization
$vehicle_util = $pdo->query("
    SELECT 
        v.vehicle_number,
        v.type,
        v.status,
        COUNT(s.id) as total_shipments,
        SUM(CASE WHEN s.status = 'delivered' THEN 1 ELSE 0 END) as completed_count
    FROM vehicles v
    LEFT JOIN shipments s ON v.id = s.assigned_vehicle_id
    GROUP BY v.id
    ORDER BY total_shipments DESC
")->fetchAll();

// Get monthly revenue
$monthly_revenue = $pdo->query("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as shipment_count,
        COUNT(*) * 5000 as estimated_revenue
    FROM shipments
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
")->fetchAll();

include 'includes/header_main.php';
include 'includes/header_admin.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="fas fa-chart-bar me-2" style="color: var(--secondary);"></i>
            Reports & Analytics
        </h2>
        <p class="text-muted mb-0">Track your logistics performance</p>
    </div>
    <div class="btn-group">
        <button class="btn btn-outline-primary" onclick="exportReport()">
            <i class="fas fa-download me-2"></i>Export Report
        </button>
        <button class="btn btn-outline-success" onclick="printReport()">
            <i class="fas fa-print me-2"></i>Print
        </button>
    </div>
</div>

<!-- Report Type Tabs -->
<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link <?php echo $report_type === 'overview' ? 'active' : ''; ?>" 
           href="?report_type=overview&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>">
            <i class="fas fa-chart-pie me-2"></i>Overview
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $report_type === 'drivers' ? 'active' : ''; ?>" 
           href="?report_type=drivers&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>">
            <i class="fas fa-users me-2"></i>Drivers Performance
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $report_type === 'vehicles' ? 'active' : ''; ?>" 
           href="?report_type=vehicles&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>">
            <i class="fas fa-truck me-2"></i>Vehicle Utilization
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $report_type === 'financial' ? 'active' : ''; ?>" 
           href="?report_type=financial&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>">
            <i class="fas fa-money-bill me-2"></i>Financial
        </a>
    </li>
</ul>

<!-- Date Range Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <input type="hidden" name="report_type" value="<?php echo $report_type; ?>">
            <div class="col-md-4">
                <label class="form-label">Start Date</label>
                <input type="date" name="start_date" class="form-control" value="<?php echo $start_date; ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">End Date</label>
                <input type="date" name="end_date" class="form-control" value="<?php echo $end_date; ?>" required>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-filter me-2"></i>Apply Filter
                </button>
            </div>
        </form>
    </div>
</div>

<?php if ($report_type === 'overview'): ?>
    <!-- OVERVIEW REPORT -->
    
    <!-- Summary Cards -->
    <div class="stats-grid mb-4">
        <?php
        $total_shipments = array_sum(array_column($daily_data, 'total'));
        $total_delivered = array_sum(array_column($daily_data, 'delivered_count'));
        $avg_per_day = count($daily_data) > 0 ? round($total_shipments / count($daily_data), 1) : 0;
        $success_rate = $total_shipments > 0 ? round(($total_delivered / $total_shipments) * 100) : 0;
        ?>
        <div class="stat-card">
            <div class="stat-title">Total Shipments</div>
            <div class="stat-value"><?php echo $total_shipments; ?></div>
        </div>
        <div class="stat-card" style="border-left-color: var(--success);">
            <div class="stat-title">Delivered</div>
            <div class="stat-value"><?php echo $total_delivered; ?></div>
        </div>
        <div class="stat-card" style="border-left-color: var(--info);">
            <div class="stat-title">Avg Daily</div>
            <div class="stat-value"><?php echo $avg_per_day; ?></div>
        </div>
        <div class="stat-card" style="border-left-color: var(--success);">
            <div class="stat-title">Success Rate</div>
            <div class="stat-value"><?php echo $success_rate; ?>%</div>
        </div>
    </div>
    
    <div class="row">
        <!-- Daily Shipments Chart -->
        <div class="col-md-8 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <i class="fas fa-chart-line me-2"></i>
                    Daily Shipments
                </div>
                <div class="card-body">
                    <canvas id="dailyChart" height="300"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Status Distribution -->
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <i class="fas fa-chart-pie me-2"></i>
                    Status Distribution
                </div>
                <div class="card-body">
                    <canvas id="statusChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Top Destinations -->
    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-map-marker-alt me-2"></i>
                    Top Destinations
                </div>
                <div class="card-body">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>City</th>
                                <th>Shipments</th>
                                <th>%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_dest = array_sum(array_column($top_destinations, 'count')) ?: 1;
                            foreach ($top_destinations as $dest): 
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($dest['destination_city']); ?></td>
                                <td><?php echo $dest['count']; ?></td>
                                <td>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar bg-primary" 
                                             style="width: <?php echo ($dest['count'] / $total_dest) * 100; ?>%">
                                            <?php echo round(($dest['count'] / $total_dest) * 100, 1); ?>%
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <!-- Recent Activity -->
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-history me-2"></i>
                    Recent Activity
                </div>
                <div class="card-body">
                    <?php
                    $recent = $pdo->query("
                        SELECT te.*, s.tracking_number, s.item_name
                        FROM tracking_events te
                        JOIN shipments s ON te.shipment_id = s.id
                        ORDER BY te.created_at DESC
                        LIMIT 10
                    ")->fetchAll();
                    ?>
                    <div class="timeline">
                        <?php foreach ($recent as $event): ?>
                        <div class="timeline-item">
                            <div class="timeline-marker"></div>
                            <div class="timeline-content">
                                <strong><?php echo htmlspecialchars($event['tracking_number']); ?></strong>
                                <p class="mb-0 small"><?php echo htmlspecialchars($event['description'] ?? 'Status updated'); ?></p>
                                <small class="text-muted">
                                    <?php echo date('M d, H:i', strtotime($event['created_at'])); ?>
                                </small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($report_type === 'drivers'): ?>
    <!-- DRIVERS PERFORMANCE REPORT -->
    
    <div class="card">
        <div class="card-header">
            <i class="fas fa-trophy me-2"></i>
            Driver Performance Ranking
        </div>
        <div class="card-body">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Driver</th>
                        <th>Total Shipments</th>
                        <th>Completed</th>
                        <th>Delayed</th>
                        <th>Success Rate</th>
                        <th>Avg Delay (hrs)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($driver_performance as $index => $d): ?>
                    <tr>
                        <td>
                            <?php if ($index == 0): ?>
                                <span class="badge bg-warning text-dark p-2">🥇 #1</span>
                            <?php elseif ($index == 1): ?>
                                <span class="badge bg-secondary p-2">🥈 #2</span>
                            <?php elseif ($index == 2): ?>
                                <span class="badge bg-bronze p-2">🥉 #3</span>
                            <?php else: ?>
                                #<?php echo $index + 1; ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($d['driver_name'] ?? 'Unassigned'); ?></strong>
                        </td>
                        <td><?php echo $d['total_shipments'] ?? 0; ?></td>
                        <td><?php echo $d['completed_count'] ?? 0; ?></td>
                        <td><?php echo $d['delayed_count'] ?? 0; ?></td>
                        <td>
                            <?php 
                            $rate = $d['total_shipments'] > 0 
                                ? round(($d['completed_count'] / $d['total_shipments']) * 100, 1) 
                                : 0;
                            $rate_color = $rate > 80 ? 'success' : ($rate > 50 ? 'warning' : 'danger');
                            ?>
                            <span class="badge bg-<?php echo $rate_color; ?> p-2"><?php echo $rate; ?>%</span>
                        </td>
                        <td>
                            <?php echo $d['avg_delay_hours'] ? round($d['avg_delay_hours'], 1) . ' hrs' : 'N/A'; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($report_type === 'vehicles'): ?>
    <!-- VEHICLE UTILIZATION REPORT -->
    
    <div class="card">
        <div class="card-header">
            <i class="fas fa-truck me-2"></i>
            Vehicle Utilization
        </div>
        <div class="card-body">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Vehicle</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Total Shipments</th>
                        <th>Completed</th>
                        <th>Utilization</th>
                        <th>Performance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($vehicle_util as $v): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($v['vehicle_number']); ?></strong></td>
                        <td><?php echo ucfirst($v['type']); ?></td>
                        <td>
                            <span class="badge bg-<?php 
                                echo $v['status'] === 'available' ? 'success' : 
                                    ($v['status'] === 'in_transit' ? 'warning' : 
                                    ($v['status'] === 'maintenance' ? 'danger' : 'secondary')); 
                            ?>">
                                <?php echo ucfirst($v['status']); ?>
                            </span>
                        </td>
                        <td><?php echo $v['total_shipments'] ?? 0; ?></td>
                        <td><?php echo $v['completed_count'] ?? 0; ?></td>
                        <td>
                            <?php 
                            $util = $v['total_shipments'] > 0 ? min(100, round(($v['total_shipments'] / 30) * 100)) : 0;
                            ?>
                            <div class="progress" style="height: 10px;">
                                <div class="progress-bar bg-info" style="width: <?php echo $util; ?>%"></div>
                            </div>
                            <small><?php echo $util; ?>%</small>
                        </td>
                        <td>
                            <?php 
                            $perf = $v['total_shipments'] > 0 
                                ? round(($v['completed_count'] / $v['total_shipments']) * 100, 1) 
                                : 0;
                            ?>
                            <span class="badge bg-<?php echo $perf > 80 ? 'success' : ($perf > 50 ? 'warning' : 'danger'); ?>">
                                <?php echo $perf; ?>%
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($report_type === 'financial'): ?>
    <!-- FINANCIAL REPORT -->
    
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h6 class="text-white-50">Total Revenue</h6>
                    <h2 class="text-white"><?php echo number_format(array_sum(array_column($monthly_revenue, 'estimated_revenue'))); ?> XAF</h2>
                    <small class="text-white-50">Last 12 months</small>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h6 class="text-white-50">Average per Shipment</h6>
                    <h2 class="text-white">5,000 XAF</h2>
                    <small class="text-white-50">Standard rate</small>
                </div>
            </div>
        </div>
        
        <div class="col-md-4 mb-4">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <h6 class="text-white-50">Projected Next Month</h6>
                    <?php 
                    $last_month = $monthly_revenue[0]['shipment_count'] ?? 0;
                    $projected = ($last_month * 1.1) * 5000;
                    ?>
                    <h2 class="text-white"><?php echo number_format($projected); ?> XAF</h2>
                    <small class="text-white-50">+10% growth estimated</small>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <i class="fas fa-chart-bar me-2"></i>
            Monthly Revenue (Last 12 Months)
        </div>
        <div class="card-body">
            <canvas id="revenueChart" height="300"></canvas>
        </div>
    </div>
    
    <div class="card mt-4">
        <div class="card-header">
            <i class="fas fa-table me-2"></i>
            Monthly Breakdown
        </div>
        <div class="card-body">
            <table class="table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Shipments</th>
                        <th>Revenue (XAF)</th>
                        <th>Growth</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $prev = null;
                    foreach ($monthly_revenue as $month): 
                    ?>
                    <tr>
                        <td><strong><?php echo date('F Y', strtotime($month['month'] . '-01')); ?></strong></td>
                        <td><?php echo $month['shipment_count']; ?></td>
                        <td><?php echo number_format($month['estimated_revenue']); ?></td>
                        <td>
                            <?php if ($prev): 
                                $growth = round((($month['shipment_count'] - $prev) / $prev) * 100, 1);
                            ?>
                                <span class="badge bg-<?php echo $growth >= 0 ? 'success' : 'danger'; ?>">
                                    <i class="fas fa-arrow-<?php echo $growth >= 0 ? 'up' : 'down'; ?> me-1"></i>
                                    <?php echo $growth; ?>%
                                </span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php 
                        $prev = $month['shipment_count'];
                    endforeach; 
                    ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Chart Scripts -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
<?php if ($report_type === 'overview'): ?>
    // Daily Shipments Chart
    new Chart(document.getElementById('dailyChart'), {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_column($daily_data, 'date')); ?>,
            datasets: [
                {
                    label: 'Total',
                    data: <?php echo json_encode(array_column($daily_data, 'total')); ?>,
                    borderColor: '#0a2a44',
                    backgroundColor: 'rgba(10, 42, 68, 0.1)',
                    tension: 0.4,
                    fill: true
                },
                {
                    label: 'Delivered',
                    data: <?php echo json_encode(array_column($daily_data, 'delivered_count')); ?>,
                    borderColor: '#2e7d32',
                    backgroundColor: 'rgba(46, 125, 50, 0.1)',
                    tension: 0.4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    
    // Status Distribution Chart
    new Chart(document.getElementById('statusChart'), {
        type: 'doughnut',
        data: {
            labels: <?php echo json_encode(array_column($status_dist, 'status')); ?>,
            datasets: [{
                data: <?php echo json_encode(array_column($status_dist, 'count')); ?>,
                backgroundColor: [
                    '#0a2a44', // pending
                    '#c49b3f', // in_transit
                    '#2e7d32', // delivered
                    '#b71c1c'  // delayed
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
<?php endif; ?>

<?php if ($report_type === 'financial'): ?>
    // Revenue Chart
    new Chart(document.getElementById('revenueChart'), {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_column($monthly_revenue, 'month')); ?>,
            datasets: [{
                label: 'Revenue (XAF)',
                data: <?php echo json_encode(array_column($monthly_revenue, 'estimated_revenue')); ?>,
                backgroundColor: '#0a2a44',
                borderRadius: 5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    ticks: {
                        callback: function(value) {
                            return value.toLocaleString() + ' XAF';
                        }
                    }
                }
            }
        }
    });
<?php endif; ?>

function exportReport() {
    const reportType = '<?php echo $report_type; ?>';
    const startDate = '<?php echo $start_date; ?>';
    const endDate = '<?php echo $end_date; ?>';
    window.location.href = `admin_export_report.php?type=${reportType}&start=${startDate}&end=${endDate}`;
}

function printReport() {
    window.print();
}
</script>

<style>
.timeline {
    position: relative;
    padding-left: 20px;
}
.timeline::before {
    content: '';
    position: absolute;
    left: 5px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: var(--border-color);
}
.timeline-item {
    position: relative;
    margin-bottom: 15px;
}
.timeline-marker {
    position: absolute;
    left: -16px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: var(--secondary);
    border: 2px solid white;
    box-shadow: 0 0 0 2px var(--secondary);
}
.timeline-content {
    padding-left: 10px;
    padding-bottom: 10px;
}
.bg-bronze {
    background-color: #cd7f32;
    color: white;
}
</style>

<?php include 'includes/footer_main.php'; ?>