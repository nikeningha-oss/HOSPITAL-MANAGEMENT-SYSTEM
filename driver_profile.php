<?php
/**
 * =====================================================
 * DRIVER PROFILE - PERSONAL INFORMATION MANAGEMENT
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
$page_title = 'Driver Profile';
$success_message = '';
$error_message = '';

// Get driver information
$stmt = $pdo->prepare("
    SELECT u.*, 
           v.vehicle_number, v.type as vehicle_type, v.capacity_kg,
           (SELECT COUNT(*) FROM shipments WHERE assigned_driver_id = u.id AND status = 'delivered') as total_deliveries,
           (SELECT AVG(rating) FROM driver_ratings WHERE driver_id = u.id) as avg_rating
    FROM users u
    LEFT JOIN vehicles v ON v.current_driver_id = u.id
    WHERE u.id = ?
");
$stmt->execute([$driver_id]);
$driver = $stmt->fetch();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    $license_number = $_POST['license_number'] ?? '';
    $emergency_contact = $_POST['emergency_contact'] ?? '';
    
    try {
        $update_stmt = $pdo->prepare("
            UPDATE users 
            SET phone = ?, address = ?, license_number = ?, emergency_contact = ?, updated_at = NOW()
            WHERE id = ?
        ");
        $update_stmt->execute([$phone, $address, $license_number, $emergency_contact, $driver_id]);
        $success_message = 'Profile updated successfully!';
        
        // Refresh driver data
        $stmt->execute([$driver_id]);
        $driver = $stmt->fetch();
    } catch (PDOException $e) {
        $error_message = 'Failed to update profile: ' . $e->getMessage();
    }
}

include 'includes/header_main.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Profile - TrackMaster</title>
    <style>
        .profile-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        .profile-avatar i {
            font-size: 60px;
            color: white;
        }
        .info-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .info-label {
            font-size: 12px;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .info-value {
            font-size: 18px;
            font-weight: 500;
            margin-top: 5px;
        }
        .rating-stars {
            color: #ffc107;
            font-size: 20px;
        }
        .progress-bar-custom {
            height: 8px;
            border-radius: 4px;
            background: #e2e8f0;
        }
        .progress-fill {
            height: 100%;
            border-radius: 4px;
            background: var(--success);
            transition: width 0.3s;
        }
    </style>
</head>
<body>

<!-- Navigation (same as dashboard) -->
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

<!-- Sidebar -->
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
                <a href="driver_deliveries.php" class="nav-link text-white" style="padding: 12px 15px; border-radius: 8px;">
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
                <a href="driver_profile.php" class="nav-link text-white active" style="padding: 12px 15px; border-radius: 8px; background-color: var(--secondary);">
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
            <h3>
                <i class="fas fa-id-card text-primary me-2"></i>
                Driver Profile
            </h3>
            <p class="text-muted">Manage your personal information and preferences</p>
        </div>
    </div>
    
    <!-- Alert Messages -->
    <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i> <?php echo $success_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error_message): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error_message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <!-- Profile Information -->
        <div class="col-lg-4">
            <div class="info-card text-center">
                <div class="profile-avatar">
                    <i class="fas fa-user-circle"></i>
                </div>
                <h4><?php echo htmlspecialchars($driver['full_name'] ?? $_SESSION['user_name']); ?></h4>
                <p class="text-muted">
                    <i class="fas fa-truck me-1"></i>
                    <?php echo $driver['vehicle_number'] ?? 'No vehicle assigned'; ?>
                </p>
                
                <!-- Rating -->
                <div class="mt-3">
                    <div class="rating-stars">
                        <?php 
                        $rating = round($driver['avg_rating'] ?? 0);
                        for ($i = 1; $i <= 5; $i++): 
                        ?>
                            <i class="fas fa-star <?php echo $i <= $rating ? 'text-warning' : 'text-muted'; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <small class="text-muted"><?php echo number_format($driver['avg_rating'] ?? 0, 1); ?> / 5.0 (Customer Rating)</small>
                </div>
                
                <hr class="my-4">
                
                <div class="text-start">
                    <div class="mb-3">
                        <div class="info-label">Total Deliveries</div>
                        <div class="info-value"><?php echo number_format($driver['total_deliveries'] ?? 0); ?></div>
                    </div>
                    <div class="mb-3">
                        <div class="info-label">Member Since</div>
                        <div class="info-value"><?php echo date('M d, Y', strtotime($driver['created_at'] ?? 'now')); ?></div>
                    </div>
                    <div class="mb-3">
                        <div class="info-label">Status</div>
                        <div class="info-value">
                            <span class="badge bg-success">
                                <i class="fas fa-circle me-1"></i> Active
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Vehicle Information -->
            <?php if ($driver['vehicle_number']): ?>
                <div class="info-card">
                    <h6 class="mb-3">
                        <i class="fas fa-truck me-2" style="color: var(--primary);"></i>
                        Vehicle Information
                    </h6>
                    <div class="mb-2">
                        <small class="text-muted">Vehicle Number</small>
                        <p class="mb-0 fw-bold"><?php echo htmlspecialchars($driver['vehicle_number']); ?></p>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted">Type</small>
                        <p class="mb-0"><?php echo ucfirst(htmlspecialchars($driver['vehicle_type'] ?? 'N/A')); ?></p>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted">Capacity</small>
                        <p class="mb-0"><?php echo number_format($driver['capacity_kg'] ?? 0); ?> kg</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Edit Profile Form -->
        <div class="col-lg-8">
            <div class="info-card">
                <h5 class="mb-4">
                    <i class="fas fa-edit me-2" style="color: var(--primary);"></i>
                    Edit Profile Information
                </h5>
                
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($driver['full_name'] ?? $_SESSION['user_name']); ?>" disabled>
                            <small class="text-muted">Contact admin to change name</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" value="<?php echo htmlspecialchars($driver['email'] ?? $_SESSION['user_email']); ?>" disabled>
                            <small class="text-muted">Contact admin to change email</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($driver['phone'] ?? ''); ?>" placeholder="+237 6XX XXX XXX">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">License Number</label>
                            <input type="text" name="license_number" class="form-control" value="<?php echo htmlspecialchars($driver['license_number'] ?? ''); ?>" placeholder="Driver's license number">
                        </div>
                        
                        <div class="col-12 mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2" placeholder="Your residential address"><?php echo htmlspecialchars($driver['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="col-12 mb-3">
                            <label class="form-label">Emergency Contact</label>
                            <input type="text" name="emergency_contact" class="form-control" value="<?php echo htmlspecialchars($driver['emergency_contact'] ?? ''); ?>" placeholder="Name and phone number">
                        </div>
                        
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i> Save Changes
                            </button>
                            <button type="reset" class="btn btn-secondary ms-2">
                                <i class="fas fa-undo me-2"></i> Reset
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Change Password -->
            <div class="info-card">
                <h5 class="mb-4">
                    <i class="fas fa-key me-2" style="color: var(--primary);"></i>
                    Change Password
                </h5>
                
                <form id="changePasswordForm" onsubmit="return changePassword(event)">
                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-control" required minlength="6">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-warning text-white">
                        <i class="fas fa-key me-2"></i> Update Password
                    </button>
                </form>
            </div>
            
            <!-- Account Settings -->
            <div class="info-card">
                <h5 class="mb-4">
                    <i class="fas fa-cog me-2" style="color: var(--primary);"></i>
                    Account Settings
                </h5>
                
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="emailNotifications" checked>
                    <label class="form-check-label" for="emailNotifications">
                        Email Notifications
                    </label>
                    <small class="d-block text-muted">Receive delivery updates and alerts via email</small>
                </div>
                
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="smsNotifications">
                    <label class="form-check-label" for="smsNotifications">
                        SMS Notifications
                    </label>
                    <small class="d-block text-muted">Receive important updates via SMS</small>
                </div>
                
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" id="shareAnalytics" checked>
                    <label class="form-check-label" for="shareAnalytics">
                        Share Performance Data
                    </label>
                    <small class="d-block text-muted">Allow anonymous performance analytics to improve routes</small>
                </div>
                
                <hr>
                
                <button class="btn btn-danger" onclick="deactivateAccount()">
                    <i class="fas fa-trash-alt me-2"></i> Deactivate Account
                </button>
            </div>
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

async function changePassword(event) {
    event.preventDefault();
    
    const form = event.target;
    const newPassword = form.new_password.value;
    const confirmPassword = form.confirm_password.value;
    
    if (newPassword !== confirmPassword) {
        Swal.fire('Error', 'New passwords do not match', 'error');
        return false;
    }
    
    if (newPassword.length < 6) {
        Swal.fire('Error', 'Password must be at least 6 characters', 'error');
        return false;
    }
    
    const formData = new FormData(form);
    formData.append('action', 'change_password');
    
    try {
        const response = await fetch('api/change_driver_password.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            Swal.fire('Success', 'Password changed successfully', 'success');
            form.reset();
        } else {
            Swal.fire('Error', result.message || 'Failed to change password', 'error');
        }
    } catch (error) {
        Swal.fire('Error', 'An error occurred. Please try again.', 'error');
    }
    
    return false;
}

function deactivateAccount() {
    Swal.fire({
        title: 'Deactivate Account?',
        text: 'Are you sure you want to deactivate your account? This action can be reversed by contacting support.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, deactivate',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#d33'
    }).then((result) => {
        if (result.isConfirmed) {
            // Redirect to deactivation endpoint
            window.location.href = 'api/deactivate_driver.php';
        }
    });
}

// Save notification preferences
document.getElementById('emailNotifications')?.addEventListener('change', function(e) {
    savePreference('email_notifications', e.target.checked);
});

document.getElementById('smsNotifications')?.addEventListener('change', function(e) {
    savePreference('sms_notifications', e.target.checked);
});

document.getElementById('shareAnalytics')?.addEventListener('change', function(e) {
    savePreference('share_analytics', e.target.checked);
});

async function savePreference(key, value) {
    try {
        const response = await fetch('api/save_preference.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ key: key, value: value })
        });
        
        if (response.ok) {
            showToast('Preference saved', 'success');
        }
    } catch (error) {
        console.error('Failed to save preference:', error);
    }
}

function showToast(message, type) {
    // You can implement a toast notification system here
    console.log(message, type);
}
</script>

<?php include 'includes/footer_main.php'; ?>