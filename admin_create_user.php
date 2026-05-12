<?php
/**
 * =====================================================
 * ADMIN CREATE USER - Manually create new users
 * =====================================================
 */

require_once 'includes/config.php';

if (!isAdmin()) {
    redirect('/admin_login.php');
}

$page_title = 'Create New User';
$error = '';
$success = '';

// Generate a random password
function generateRandomPassword($length = 8) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()';
    return substr(str_shuffle($chars), 0, $length);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $role = sanitize($_POST['role']);
    $password = $_POST['password'] ?? generateRandomPassword();
    $send_email = isset($_POST['send_email']);
    
    // Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($role)) {
        $error = "Please fill in all required fields";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } else {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            $error = "Email already registered";
        } else {
            // Hash password
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $username = explode('@', $email)[0] . rand(100, 999);
            
            try {
                // Insert user
                $stmt = $pdo->prepare("
                    INSERT INTO users (
                        username, email, password_hash, first_name, last_name, 
                        phone, role, is_active, approval_status, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, 1, 'approved', NOW())
                ");
                
                $stmt->execute([
                    $username, $email, $hashed, $first_name, $last_name,
                    $phone, $role
                ]);
                
                $user_id = $pdo->lastInsertId();
                
                // Handle role-specific details
                if ($role === 'driver' && isset($_POST['license_number'])) {
                    $license = sanitize($_POST['license_number']);
                    $experience = (int)$_POST['experience_years'];
                    
                    // Check if driver_details table exists
                    $table_check = $pdo->query("SHOW TABLES LIKE 'driver_details'");
                    if ($table_check->rowCount() > 0) {
                        $stmt = $pdo->prepare("
                            INSERT INTO driver_details (user_id, license_number, experience_years, verified)
                            VALUES (?, ?, ?, 1)
                        ");
                        $stmt->execute([$user_id, $license, $experience]);
                    }
                }
                
                // Send email if requested
                if ($send_email) {
                    $to = $email;
                    $subject = "Your TrackMaster Account Has Been Created";
                    $message = "Hello $first_name,\n\n";
                    $message .= "An administrator has created an account for you on TrackMaster.\n\n";
                    $message .= "Login credentials:\n";
                    $message .= "Email: $email\n";
                    $message .= "Password: $password\n\n";
                    $message .= "Login here: " . SITE_URL . "/login.php\n\n";
                    $message .= "Please change your password after first login.\n\n";
                    $message .= "Thank you for choosing TrackMaster!";
                    
                    mail($to, $subject, $message);
                }
                
                $_SESSION['flash_success'] = "User created successfully! " . ($send_email ? "Login details sent to $email." : "");
                redirect('/admin_users.php');
                
            } catch (Exception $e) {
                $error = "Error creating user: " . $e->getMessage();
            }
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
                <i class="fas fa-user-plus me-2" style="color: var(--secondary);"></i>
                Create New User
            </h2>
            <p class="text-muted mb-0">Manually add users to the system</p>
        </div>
        <a href="admin_users.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Users
        </a>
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
            <form method="POST" id="createUserForm">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">First Name *</label>
                        <input type="text" name="first_name" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Last Name *</label>
                        <input type="text" name="last_name" class="form-control" required>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Email Address *</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Phone Number</label>
                        <input type="text" name="phone" class="form-control" placeholder="6XXXXXXXX">
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">User Role *</label>
                        <select name="role" class="form-select" id="roleSelect" required>
                            <option value="">Select Role</option>
                            <option value="customer">Customer</option>
                            <option value="driver">Driver</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold">Password</label>
                        <div class="input-group">
                            <input type="text" name="password" class="form-control" id="password" 
                                   value="<?php echo generateRandomPassword(); ?>" readonly>
                            <button class="btn btn-outline-secondary" type="button" onclick="generateNewPassword()">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </div>
                        <small class="text-muted">Auto-generated. User can change after login.</small>
                    </div>
                </div>
                
                <!-- Driver Specific Fields -->
                <div id="driverFields" style="display: none;">
                    <hr>
                    <h6 class="fw-bold mb-3" style="color: var(--primary);">Driver Information</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">License Number</label>
                            <input type="text" name="license_number" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Years of Experience</label>
                            <select name="experience_years" class="form-select">
                                <option value="0">Less than 1 year</option>
                                <option value="1">1-2 years</option>
                                <option value="3">3-5 years</option>
                                <option value="6">6-10 years</option>
                                <option value="10">10+ years</option>
                            </select>
                        </div>
                    </div>
                </div>
                
                <hr>
                
                <div class="mb-3 form-check">
                    <input type="checkbox" name="send_email" class="form-check-input" id="sendEmail" checked>
                    <label class="form-check-label" for="sendEmail">
                        <strong>Send login credentials via email</strong>
                        <br>
                        <small class="text-muted">User will receive email with login details</small>
                    </label>
                </div>
                
                <div class="d-flex justify-content-end gap-2">
                    <a href="admin_users.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Create User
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

// Generate new random password
function generateNewPassword() {
    const chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    let password = '';
    for (let i = 0; i < 8; i++) {
        password += chars[Math.floor(Math.random() * chars.length)];
    }
    document.getElementById('password').value = password;
}

// Form validation
document.getElementById('createUserForm').addEventListener('submit', function(e) {
    const role = document.getElementById('roleSelect').value;
    if (!role) {
        e.preventDefault();
        alert('Please select a user role');
    }
});
</script>

<?php include 'includes/footer_main.php'; ?>