<?php
/**
 * =====================================================
 * CUSTOMER NOTIFICATIONS - View all notifications
 * =====================================================
 */

require_once 'includes/config.php';

if (!isCustomer()) {
    redirect('/login.php');
}

$user_id = $_SESSION['user_id'];
$page_title = 'Notifications';

// Handle mark as read
if (isset($_GET['mark_read']) && isset($_GET['id'])) {
    $notification_id = (int)$_GET['id'];
    $pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ?")
        ->execute([$notification_id, $user_id]);
    redirect('/customer_notifications.php');
}

// Handle mark all as read
if (isset($_GET['mark_all_read'])) {
    $pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0")
        ->execute([$user_id]);
    $_SESSION['flash_success'] = "All notifications marked as read";
    redirect('/customer_notifications.php');
}

// Handle delete notification
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $notification_id = (int)$_GET['id'];
    $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?")
        ->execute([$notification_id, $user_id]);
    $_SESSION['flash_success'] = "Notification deleted";
    redirect('/customer_notifications.php');
}

// Handle delete all
if (isset($_GET['delete_all'])) {
    $pdo->prepare("DELETE FROM notifications WHERE user_id = ?")
        ->execute([$user_id]);
    $_SESSION['flash_success'] = "All notifications deleted";
    redirect('/customer_notifications.php');
}

// Get filter parameters
$filter = $_GET['filter'] ?? 'all'; // all, unread, read
$type = $_GET['type'] ?? '';

// Build query
$sql = "SELECT * FROM notifications WHERE user_id = ?";
$params = [$user_id];

if ($filter === 'unread') {
    $sql .= " AND is_read = 0";
} elseif ($filter === 'read') {
    $sql .= " AND is_read = 1";
}

if ($type) {
    $sql .= " AND type = ?";
    $params[] = $type;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$notifications = $stmt->fetchAll();

// Get counts
$unread_count = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$unread_count->execute([$user_id]);
$unread = $unread_count->fetchColumn();

$total_count = count($notifications);

include 'includes/header_main.php';
include 'includes/header_customer.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="fas fa-bell me-2" style="color: var(--secondary);"></i>
            Notifications
        </h2>
        <p class="text-muted mb-0">Stay updated on your shipments</p>
    </div>
    <div class="btn-group">
        <?php if ($unread > 0): ?>
            <a href="?mark_all_read=1" class="btn btn-success" onclick="return confirm('Mark all as read?')">
                <i class="fas fa-check-double me-2"></i>Mark All Read
            </a>
        <?php endif; ?>
        <?php if ($total_count > 0): ?>
            <a href="?delete_all=1" class="btn btn-danger" onclick="return confirm('Delete all notifications?')">
                <i class="fas fa-trash me-2"></i>Clear All
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Filter Bar -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <select class="form-select" onchange="window.location.href='?filter='+this.value">
                    <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Notifications</option>
                    <option value="unread" <?php echo $filter === 'unread' ? 'selected' : ''; ?>>Unread Only</option>
                    <option value="read" <?php echo $filter === 'read' ? 'selected' : ''; ?>>Read Only</option>
                </select>
            </div>
            <div class="col-md-4">
                <select class="form-select" onchange="window.location.href='?type='+this.value">
                    <option value="">All Types</option>
                    <option value="shipment" <?php echo $type === 'shipment' ? 'selected' : ''; ?>>Shipment Updates</option>
                    <option value="status" <?php echo $type === 'status' ? 'selected' : ''; ?>>Status Changes</option>
                    <option value="delivery" <?php echo $type === 'delivery' ? 'selected' : ''; ?>>Delivery</option>
                    <option value="alert" <?php echo $type === 'alert' ? 'selected' : ''; ?>>Alerts</option>
                </select>
            </div>
            <div class="col-md-4 text-end">
                <span class="badge bg-primary p-2">
                    <i class="fas fa-envelope me-1"></i>
                    <?php echo $total_count; ?> Total
                </span>
                <?php if ($unread > 0): ?>
                    <span class="badge bg-warning text-dark p-2 ms-2">
                        <i class="fas fa-circle me-1"></i>
                        <?php echo $unread; ?> Unread
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Notifications List -->
<div class="card shadow-sm border-0">
    <div class="card-body p-0">
        <?php if (empty($notifications)): ?>
            <div class="text-center py-5">
                <i class="fas fa-bell-slash fa-4x text-muted mb-3"></i>
                <h5 class="text-muted">No notifications</h5>
                <p class="text-muted">You're all caught up!</p>
            </div>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($notifications as $notif): ?>
                    <div class="list-group-item p-4 <?php echo !$notif['is_read'] ? 'bg-light' : ''; ?>">
                        <div class="d-flex">
                            <!-- Icon -->
                            <div class="notification-icon me-3">
                                <div class="icon-circle bg-<?php 
                                    echo $notif['type'] === 'alert' ? 'danger' : 
                                        ($notif['type'] === 'delivery' ? 'success' : 
                                        ($notif['type'] === 'status' ? 'info' : 'primary')); 
                                ?>">
                                    <i class="fas fa-<?php 
                                        echo $notif['type'] === 'shipment' ? 'box' : 
                                            ($notif['type'] === 'alert' ? 'exclamation-triangle' : 
                                            ($notif['type'] === 'delivery' ? 'check-circle' : 'sync-alt')); 
                                    ?>"></i>
                                </div>
                            </div>
                            
                            <!-- Content -->
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="fw-bold mb-1">
                                            <?php echo htmlspecialchars($notif['title'] ?? 'Notification'); ?>
                                            <?php if (!$notif['is_read']): ?>
                                                <span class="badge bg-warning text-dark ms-2">New</span>
                                            <?php endif; ?>
                                        </h6>
                                        <p class="mb-2 text-muted">
                                            <?php echo nl2br(htmlspecialchars($notif['message'])); ?>
                                        </p>
                                        <?php if (!empty($notif['tracking_number'])): ?>
                                            <a href="customer_track.php?track=<?php echo $notif['tracking_number']; ?>" 
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-search me-1"></i>Track Shipment
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- Actions -->
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-v"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <?php if (!$notif['is_read']): ?>
                                                <li>
                                                    <a class="dropdown-item" href="?mark_read=1&id=<?php echo $notif['id']; ?>">
                                                        <i class="fas fa-check me-2 text-success"></i>Mark as Read
                                                    </a>
                                                </li>
                                            <?php endif; ?>
                                            <li>
                                                <a class="dropdown-item text-danger" href="?delete=1&id=<?php echo $notif['id']; ?>"
                                                   onclick="return confirm('Delete this notification?')">
                                                    <i class="fas fa-trash me-2"></i>Delete
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                                
                                <!-- Time -->
                                <div class="d-flex align-items-center mt-2 small text-muted">
                                    <i class="far fa-clock me-1"></i>
                                    <?php echo timeAgo($notif['created_at']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.icon-circle {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.2rem;
}

.notification-icon {
    position: relative;
}

.bg-light .icon-circle {
    opacity: 0.9;
}

.list-group-item {
    transition: background-color 0.2s;
    border-left: 3px solid transparent;
}

.list-group-item.bg-light {
    border-left-color: var(--primary);
}

.list-group-item:hover {
    background-color: #f8f9fa;
}

/* Time ago styling */
.small.text-muted {
    font-size: 0.8rem;
}
</style>

<?php
// Helper function for time ago
function timeAgo($timestamp) {
    $time_ago = strtotime($timestamp);
    $current_time = time();
    $time_difference = $current_time - $time_ago;
    $seconds = $time_difference;
    
    $minutes = round($seconds / 60);
    $hours = round($seconds / 3600);
    $days = round($seconds / 86400);
    $weeks = round($seconds / 604800);
    $months = round($seconds / 2629440);
    $years = round($seconds / 31553280);
    
    if ($seconds <= 60) {
        return "Just now";
    } else if ($minutes <= 60) {
        return ($minutes == 1) ? "1 minute ago" : "$minutes minutes ago";
    } else if ($hours <= 24) {
        return ($hours == 1) ? "1 hour ago" : "$hours hours ago";
    } else if ($days <= 7) {
        return ($days == 1) ? "yesterday" : "$days days ago";
    } else if ($weeks <= 4.3) {
        return ($weeks == 1) ? "1 week ago" : "$weeks weeks ago";
    } else if ($months <= 12) {
        return ($months == 1) ? "1 month ago" : "$months months ago";
    } else {
        return ($years == 1) ? "1 year ago" : "$years years ago";
    }
}

include 'includes/footer_main.php'; 
?>