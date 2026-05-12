<?php
/**
 * =====================================================
 * CUSTOMER PROFILE - Manage account settings
 * =====================================================
 */

require_once 'includes/config.php';

if (!isCustomer()) {
    redirect('/login.php');
}

$user_id = $_SESSION['user_id'];
$page_title = 'My Profile';
$message = '';
$error = '';

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $first_name = sanitize($_POST['first_name']);
        $last_name = sanitize($_POST['last_name']);
        $phone = sanitize($_POST['phone']);
        $address = sanitize($_POST['address']);
        $city = sanitize($_POST['city']);
        
        $stmt = $pdo->prepare("
            UPDATE users SET 
                first_name = ?, last_name = ?, phone = ?, 
                address = ?, city = ? 
            WHERE id = ?
        ");
        
        if ($stmt->execute([$first_name, $last_name, $phone, $address, $city, $user_id])) {
            $_SESSION['user_name'] = $first_name . ' ' . $last_name;
            $message = "Profile updated successfully";
            // Refresh user data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
        } else {
            $error = "Update failed";
        }
    }
    
    if (isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        if (!password_verify($current, $user['password'])) {
            $error = "Current password is incorrect";
        } elseif (strlen($new) < 6) {
            $error = "New password must be at least 6 characters";
        } elseif ($new !== $confirm) {
            $error = "New passwords do not match";
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($stmt->execute([$hashed, $user_id])) {
                $message = "Password changed successfully";
            } else {
                $error = "Password change failed";
            }
        }
    }
}

include 'includes/header_main.php';
include 'includes/header_customer.php';
?>

<div class="container-fluid">
    <h2 class="mb-4">
        <i class="fas fa-id-card me-2" style="color: var(--secondary);"></i>
        My Profile
    </h2>
    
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
        <!-- Profile Information -->
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-user-circle me-2"></i>
                    Personal Information
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">First Name</label>
                                <input type="text" name="first_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Last Name</label>
                                <input type="text" name="last_name" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="fas fa-envelope text-muted"></i>
                                </span>
                                <input type="email" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" readonly disabled>
                            </div>
                            <small class="text-muted">Email cannot be changed</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light">
                                    <i class="fas fa-phone text-muted"></i>
                                </span>
                                <input type="tel" name="phone" class="form-control" 
                                       value="<?php echo htmlspecialchars($user['phone']); ?>"
                                       placeholder="6XXXXXXXX">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($user['address']); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['city']); ?>">
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Update Profile
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Notification Preferences -->
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-bell me-2"></i>
                    Notification Preferences
                </div>
                <div class="card-body">
                    <form>
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="emailNotifications" checked>
                                <label class="form-check-label" for="emailNotifications">
                                    <strong>Email Notifications</strong>
                                    <br>
                                    <small class="text-muted">Receive shipment updates via email</small>
                                </label>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="smsNotifications">
                                <label class="form-check-label" for="smsNotifications">
                                    <strong>SMS Notifications</strong>
                                    <br>
                                    <small class="text-muted">Get text messages for status changes</small>
                                </label>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="pushNotifications" checked>
                                <label class="form-check-label" for="pushNotifications">
                                    <strong>Push Notifications</strong>
                                    <br>
                                    <small class="text-muted">Browser notifications for real-time updates</small>
                                </label>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-outline-primary">
                            <i class="fas fa-save me-2"></i>Save Preferences
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Sidebar Cards -->
        <div class="col-md-4">
            <!-- Change Password -->
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-lock me-2"></i>
                    Change Password
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Current Password</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" required>
                            <small class="text-muted">Minimum 6 characters</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        
                        <button type="submit" name="change_password" class="btn btn-warning w-100">
                            <i class="fas fa-key me-2"></i>Change Password
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Account Statistics -->
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fas fa-chart-pie me-2"></i>
                    Account Statistics
                </div>
                <div class="card-body">
                    <?php
                    // Get customer stats
                    $stats = $pdo->prepare("
                        SELECT 
                            COUNT(*) as total,
                            SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered,
                            SUM(CASE WHEN status = 'in_transit' THEN 1 ELSE 0 END) as in_transit
                        FROM shipments
                        WHERE customer_id = ?
                    ");
                    $stats->execute([$user_id]);
                    $stats_data = $stats->fetch();
                    ?>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span>Member Since:</span>
                        <strong><?php echo date('M Y', strtotime($user['created_at'])); ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Total Shipments:</span>
                        <strong><?php echo $stats_data['total'] ?? 0; ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Delivered:</span>
                        <strong class="text-success"><?php echo $stats_data['delivered'] ?? 0; ?></strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>In Transit:</span>
                        <strong class="text-warning"><?php echo $stats_data['in_transit'] ?? 0; ?></strong>
                    </div>
                    
                    <hr>
                    
                    <div class="text-center">
                        <a href="customer_shipments.php" class="btn btn-sm btn-outline-primary">
                            View All Shipments
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Quick Links -->
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-link me-2"></i>
                    Quick Links
                </div>
                <div class="list-group list-group-flush">
                    <a href="customer_track.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-search me-2 text-primary"></i>
                        Track a Shipment
                    </a>
                    <a href="customer_history.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-history me-2 text-info"></i>
                        Shipment History
                    </a>
                    <a href="customer_support.php" class="list-group-item list-group-item-action">
                        <i class="fas fa-headset me-2 text-success"></i>
                        Contact Support
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer_main.php'; ?>