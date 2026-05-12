<?php
/**
 * =====================================================
 * ADMIN EDIT USER - Edit existing user details
 * =====================================================
 */

require_once 'includes/config.php';

if (!isAdmin()) {
    redirect('/admin_login.php');
}

$page_title = 'Edit User';
$error = '';
$success = '';

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$user_id) {
    $_SESSION['flash_error'] = "No user specified";
    redirect('/admin_users.php');
}

// Get user details
$stmt = $pdo->prepare("
    SELECT u.*, 
           d.license_number, d.experience_years, d.vehicle_type_preference,
           a.company_name, a.company_registration, a.position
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

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $role = sanitize($_POST['role']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $approval_status = sanitize($_POST['approval_status']);
    
    // Validation
    if (empty($first_name) || empty($last_name) || empty($email)) {
        $error = "Please fill in all required fields";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Update user
            $stmt = $pdo->prepare("
                UPDATE users SET
                    first_name = ?, last_name = ?, email = ?, phone = ?,
                    role = ?, is_active = ?, approval_status = ?
                WHERE id = ?
            ");
            $stmt->execute([$first_name, $last_name, $email, $phone, $role, $is_active, $approval_status, $user_id]);
            
            // Update driver details if applicable
            if ($role === 'driver' && isset($_POST['license_number'])) {
                $license = sanitize($_POST['license_number']);
                $experience = (int)$_POST['experience_years'];
                
                // Check if driver_details record exists
                $check = $pdo->prepare("SELECT id FROM driver_details WHERE user_id = ?");
                $check->execute([$user_id]);
                
                if ($check->fetch()) {
                    $stmt = $pdo->prepare("
                        UPDATE driver_details SET
                            license_number = ?, experience_years = ?
                        WHERE user_id = ?
                    ");
                    $stmt->execute([$license, $experience, $user_id]);
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO driver_details (user_id, license_number, experience_years)
                        VALUES (?, ?, ?)
                    ");
                    $stmt->execute([$user_id, $license, $experience]);
                }
            }
            
            $pdo->commit();
            $_SESSION['flash_success'] = "User updated successfully!";
            redirect('/admin_view_user.php?id=' . $user_id);
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Error updating user: " . $e->getMessage();
        }
    }
}

include 'includes/header_main.php';
include 'includes/header_admin.php';
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">
                <i class="fas fa-edit me-2" style="color: var(--secondary);"></i>
                Edit User
            </h2>
            <p class="text-muted mb-0">Editing: <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
        </div>
        <div class="btn-group">
            <a href="admin_view_user.php?id=<?php echo $user_id; ?>" class="btn btn-outline-primary">
                <i class="fas fa-eye me-2"></i>View
            </a>
            <a href="admin_users.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back
            </a>
        </div>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0">
                <i class="fas fa-user me-2" style="color: var(--primary);"></i>
                User Information
            </h5>
        </div>
        <div class="card-body p-4">
            <form method="POST" id="editUserForm">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">First Name *</label>
                        <input type="text" name="first_name" class="form-control" 
                               value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Last Name *</label>
                        <input type="text" name="last_name" class="form-control" 
                               value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Email Address *</label>
                        <input type="email" name="email" class="form-control" 
                               value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Phone Number</label>
                        <input type="text" name="phone" class="form-control" 
                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">Role</label>
                        <select name="role" class="form-select" id="roleSelect" required>
                            <option value="customer" <?php echo $user['role'] === 'customer' ? 'selected' : ''; ?>>Customer</option>
                            <option value="driver" <?php echo $user['role'] === 'driver' ? 'selected' : ''; ?>>Driver</option>
                            <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label fw-semibold">Status</label>
                        <select name="approval_status" class="form-select">
                            <option value="approved" <?php echo ($user['approval_status'] ?? '') === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="pending" <?php echo ($user['approval_status'] ?? '') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="rejected" <?php echo ($user['approval_status'] ?? '') === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="form-check mt-4">
                            <input type="checkbox" name="is_active" class="form-check-input" id="isActive"
                                   <?php echo $user['is_active'] ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-semibold" for="isActive">Active Account</label>
                        </div>
                    </div>
                </div>
                
                <!-- Driver Specific Fields -->
                <div id="driverFields" style="display: <?php echo $user['role'] === 'driver' ? 'block' : 'none'; ?>;">
                    <hr>
                    <h6 class="fw-bold mb-3" style="color: var(--primary);">Driver Information</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">License Number</label>
                            <input type="text" name="license_number" class="form-control" 
                                   value="<?php echo htmlspecialchars($user['license_number'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Years of Experience</label>
                            <select name="experience_years" class="form-select">
                                <option value="0" <?php echo ($user['experience_years'] ?? 0) == 0 ? 'selected' : ''; ?>>Less than 1 year</option>
                                <option value="1" <?php echo ($user['experience_years'] ?? 0) == 1 ? 'selected' : ''; ?>>1-2 years</option>
                                <option value="3" <?php echo ($user['experience_years'] ?? 0) == 3 ? 'selected' : ''; ?>>3-5 years</option>
                                <option value="6" <?php echo ($user['experience_years'] ?? 0) == 6 ? 'selected' : ''; ?>>6-10 years</option>
                                <option value="10" <?php echo ($user['experience_years'] ?? 0) == 10 ? 'selected' : ''; ?>>10+ years</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <hr>
                
                <div class="d-flex justify-content-end gap-2">
                    <a href="admin_view_user.php?id=<?php echo $user_id; ?>" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Update User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Show/hide driver fields based on role selection
document.getElementById('roleSelect').addEventListener('change', function() {
    const driverFields = document.getElementById('driverFields');
    driverFields.style.display = this.value === 'driver' ? 'block' : 'none';
});
</script>

<?php include 'includes/footer_main.php'; ?>