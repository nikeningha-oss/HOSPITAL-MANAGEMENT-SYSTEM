<?php
/**
 * =====================================================
 * REGISTER PAGE - Multi-role registration
 * Customers, Drivers, and Admins can register
 * =====================================================
 */

require_once 'includes/config.php';

// If already logged in, redirect
if (isLoggedIn()) {
    if (isAdmin()) redirect('/admin/dashboard.php');
    if (isCustomer()) redirect('/customer/dashboard.php');
    if (isDriver()) redirect('/driver/dashboard.php');
}

$error = '';
$success = '';
$user_type = $_GET['type'] ?? 'customer'; // Default to customer

// Check which tables exist
$tables_exist = [
    'driver_details' => false,
    'admin_details' => false
];

try {
    $result = $pdo->query("SHOW TABLES LIKE 'driver_details'");
    $tables_exist['driver_details'] = $result->rowCount() > 0;
    
    $result = $pdo->query("SHOW TABLES LIKE 'admin_details'");
    $tables_exist['admin_details'] = $result->rowCount() > 0;
} catch (Exception $e) {
    // Tables don't exist
}

// Process registration form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_type = sanitize($_POST['user_type']);
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $terms = isset($_POST['terms']);
    
    // Common validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($password)) {
        $error = "All fields are required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } elseif (!$terms) {
        $error = "You must agree to the Terms & Conditions";
    } else {
        
        // Role-specific validations
        if ($user_type === 'driver') {
            $license_number = sanitize($_POST['license_number']);
            $experience_years = (int)$_POST['experience_years'];
            $vehicle_type = sanitize($_POST['vehicle_type']);
            
            if (empty($license_number)) {
                $error = "License number is required for drivers";
            } elseif (!$tables_exist['driver_details']) {
                $error = "Driver registration is temporarily unavailable. Please contact support.";
            }
        }
        
        if ($user_type === 'admin') {
            $company_name = sanitize($_POST['company_name']);
            $company_reg = sanitize($_POST['company_registration']);
            $position = sanitize($_POST['position']);
            $admin_code = $_POST['admin_code'];
            
            // Secret admin code for security - YOU CAN CHANGE THIS
            $valid_admin_code = 'CMR-LOGISTICS-2024'; 
            
            if (empty($company_name)) {
                $error = "Company name is required for admin registration";
            } elseif ($admin_code !== $valid_admin_code) {
                $error = "Invalid admin registration code";
            } elseif (!$tables_exist['admin_details']) {
                $error = "Admin registration is temporarily unavailable. Please contact support.";
            }
        }
        
        // If no errors, proceed with registration
        if (empty($error)) {
            // Check if email exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $error = "Email already registered";
            } else {
                // Hash password
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                
                // Create username from email
                $username = explode('@', $email)[0] . rand(100, 999);
                
                // Begin transaction
                $pdo->beginTransaction();
                
                try {
                    // Determine if account needs approval
                    $is_active = ($user_type === 'customer') ? 1 : 0; // Only customers are auto-active
                    
                    // Check if approval_status column exists
                    $column_check = $pdo->query("SHOW COLUMNS FROM users LIKE 'approval_status'");
                    $has_approval = $column_check->rowCount() > 0;
                    
                    if ($has_approval) {
                        // Insert with approval_status
                        $stmt = $pdo->prepare("
                            INSERT INTO users (
                                username, email, password_hash, first_name, last_name, 
                                phone, role, is_active, approval_status, created_at
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
                        ");
                        
                        $stmt->execute([
                            $username, $email, $hashed, $first_name, $last_name,
                            $phone, $user_type, $is_active
                        ]);
                    } else {
                        // Insert without approval_status
                        $stmt = $pdo->prepare("
                            INSERT INTO users (
                                username, email, password_hash, first_name, last_name, 
                                phone, role, is_active, created_at
                            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                        ");
                        
                        $stmt->execute([
                            $username, $email, $hashed, $first_name, $last_name,
                            $phone, $user_type, $is_active
                        ]);
                    }
                    
                    $user_id = $pdo->lastInsertId();
                    
                    // Role-specific additional data
                    if ($user_type === 'driver' && $tables_exist['driver_details']) {
                        $stmt = $pdo->prepare("
                            INSERT INTO driver_details (
                                user_id, license_number, experience_years, 
                                vehicle_type_preference, verified
                            ) VALUES (?, ?, ?, ?, 0)
                        ");
                        $stmt->execute([$user_id, $license_number, $experience_years, $vehicle_type]);
                        
                        $success = "Driver registration submitted! An admin will verify your license.";
                        
                    } elseif ($user_type === 'admin' && $tables_exist['admin_details']) {
                        $stmt = $pdo->prepare("
                            INSERT INTO admin_details (
                                user_id, company_name, company_registration, 
                                position, verified
                            ) VALUES (?, ?, ?, ?, 0)
                        ");
                        $stmt->execute([$user_id, $company_name, $company_reg, $position]);
                        
                        $success = "Admin registration submitted! Our team will verify and activate your account.";
                        
                    } else {
                        // Customer - automatically active
                        $success = "Registration successful! You can now login.";
                    }
                    
                    $pdo->commit();
                    
                    // Clear form
                    $_POST = [];
                    
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = "Registration failed: " . $e->getMessage();
                }
            }
        }
    }
}

$page_title = 'Register - Choose Account Type';
include 'includes/header_main.php';
?>

<div class="container mt-5" style="max-width: 600px;">
    <!-- User Type Selection Tabs -->
    <div class="text-center mb-4">
        <h2 class="fw-bold text-primary">Create Account</h2>
        <p class="text-muted">Choose your account type to get started</p>
    </div>
    
    <div class="card shadow-lg border-0">
        <div class="card-header bg-white border-0 pt-4">
            <ul class="nav nav-pills nav-justified" id="userTypeTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $user_type === 'customer' ? 'active' : ''; ?>" 
                            id="customer-tab" 
                            data-bs-toggle="tab" 
                            data-bs-target="#customer"
                            type="button"
                            onclick="switchUserType('customer')">
                        <i class="fas fa-user me-2"></i>
                        Customer
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $user_type === 'driver' ? 'active' : ''; ?>" 
                            id="driver-tab" 
                            data-bs-toggle="tab" 
                            data-bs-target="#driver"
                            type="button"
                            onclick="switchUserType('driver')">
                        <i class="fas fa-truck me-2"></i>
                        Driver
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $user_type === 'admin' ? 'active' : ''; ?>" 
                            id="admin-tab" 
                            data-bs-toggle="tab" 
                            data-bs-target="#admin"
                            type="button"
                            onclick="switchUserType('admin')">
                        <i class="fas fa-crown me-2"></i>
                        Admin
                    </button>
                </li>
            </ul>
        </div>
        
        <div class="card-body p-4">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" id="registrationForm">
                <input type="hidden" name="user_type" id="user_type" value="<?php echo $user_type; ?>">
                
                <!-- Common Fields for All Users -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">First Name *</label>
                        <input type="text" name="first_name" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Last Name *</label>
                        <input type="text" name="last_name" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Email Address *</label>
                    <div class="input-group">
                        <span class="input-group-text bg-primary text-white">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input type="email" name="email" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Phone Number</label>
                    <div class="input-group">
                        <span class="input-group-text bg-primary text-white">
                            <i class="fas fa-phone"></i>
                        </span>
                        <input type="tel" name="phone" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" placeholder="6XXXXXXXX">
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Password *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-primary text-white">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input type="password" name="password" class="form-control" id="password" required>
                        </div>
                        <small class="text-muted">Min. 6 characters</small>
                        <div id="password-strength" class="mt-1"></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Confirm Password *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-primary text-white">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input type="password" name="confirm_password" class="form-control" id="confirm_password" required>
                        </div>
                        <div id="password-match" class="small mt-1"></div>
                    </div>
                </div>
                
                <!-- Driver Specific Fields -->
                <div id="driver-fields" style="display: <?php echo $user_type === 'driver' ? 'block' : 'none'; ?>;">
                    <hr>
                    <h5 class="text-primary mb-3">Driver Information</h5>
                    
                    <div class="mb-3">
                        <label class="form-label">Driver's License Number *</label>
                        <input type="text" name="license_number" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['license_number'] ?? ''); ?>">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Years of Experience</label>
                            <select name="experience_years" class="form-select">
                                <option value="0">Less than 1 year</option>
                                <option value="1">1-2 years</option>
                                <option value="3">3-5 years</option>
                                <option value="6">6-10 years</option>
                                <option value="10">10+ years</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Preferred Vehicle Type</label>
                            <select name="vehicle_type" class="form-select">
                                <option value="truck">Truck</option>
                                <option value="van">Van</option>
                                <option value="motorcycle">Motorcycle</option>
                                <option value="any">Any</option>
                            </select>
                        </div>
                    </div>
                    
                    <?php if (!$tables_exist['driver_details']): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Driver registration is currently disabled. Please contact support.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Your driver account will be verified by admin before activation.
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Admin Specific Fields -->
                <div id="admin-fields" style="display: <?php echo $user_type === 'admin' ? 'block' : 'none'; ?>;">
                    <hr>
                    <h5 class="text-primary mb-3">Administrator Information</h5>
                    
                    <div class="mb-3">
                        <label class="form-label">Company/Organization Name *</label>
                        <input type="text" name="company_name" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['company_name'] ?? ''); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Company Registration Number</label>
                        <input type="text" name="company_registration" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['company_registration'] ?? ''); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Your Position</label>
                        <input type="text" name="position" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['position'] ?? ''); ?>" 
                               placeholder="e.g., Logistics Manager">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Admin Registration Code *</label>
                        <div class="input-group">
                            <span class="input-group-text bg-warning text-dark">
                                <i class="fas fa-key"></i>
                            </span>
                            <input type="password" name="admin_code" class="form-control" 
                                   placeholder="Enter admin code">
                        </div>
                        <small class="text-muted">Contact TrackMaster to get an admin registration code</small>
                    </div>
                    
                    <?php if (!$tables_exist['admin_details']): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Admin registration is currently disabled. Please contact support.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-shield-alt me-2"></i>
                            Admin accounts require verification and will be activated within 24-48 hours.
                        </div>
                    <?php endif; ?>
                </div>
                
                <hr>
                
                <!-- Terms and Conditions -->
                <div class="mb-3 form-check">
                    <input type="checkbox" name="terms" class="form-check-input" id="terms" checked>
                    <label class="form-check-label" for="terms">
                        I agree to the <a href="#" class="text-primary">Terms & Conditions</a> and 
                        <a href="#" class="text-primary">Privacy Policy</a>
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 py-2 mb-3" <?php echo (!$tables_exist['driver_details'] && $user_type === 'driver') || (!$tables_exist['admin_details'] && $user_type === 'admin') ? 'disabled' : ''; ?>>
                    <i class="fas fa-user-plus me-2"></i>Create Account
                </button>
                
                <div class="text-center">
                    <p class="mb-0">Already have an account? <a href="login.php" class="text-primary">Login here</a></p>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Info Cards -->
    <div class="row mt-4 g-3">
        <div class="col-md-4">
            <div class="card border-0 bg-light">
                <div class="card-body text-center p-3">
                    <i class="fas fa-user fa-2x text-primary mb-2"></i>
                    <h6 class="fw-bold">Customer</h6>
                    <small class="text-muted">Track your shipments</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 bg-light">
                <div class="card-body text-center p-3">
                    <i class="fas fa-truck fa-2x text-success mb-2"></i>
                    <h6 class="fw-bold">Driver</h6>
                    <small class="text-muted">Manage deliveries</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 bg-light">
                <div class="card-body text-center p-3">
                    <i class="fas fa-crown fa-2x text-warning mb-2"></i>
                    <h6 class="fw-bold">Admin</h6>
                    <small class="text-muted">Full system access</small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function switchUserType(type) {
    document.getElementById('user_type').value = type;
    
    // Show/hide appropriate fields
    document.getElementById('driver-fields').style.display = type === 'driver' ? 'block' : 'none';
    document.getElementById('admin-fields').style.display = type === 'admin' ? 'block' : 'none';
    
    // Update required attributes
    const licenseInput = document.querySelector('input[name="license_number"]');
    const adminCode = document.querySelector('input[name="admin_code"]');
    const companyName = document.querySelector('input[name="company_name"]');
    
    if (type === 'driver') {
        licenseInput?.setAttribute('required', 'required');
    } else {
        licenseInput?.removeAttribute('required');
    }
    
    if (type === 'admin') {
        adminCode?.setAttribute('required', 'required');
        companyName?.setAttribute('required', 'required');
    } else {
        adminCode?.removeAttribute('required');
        companyName?.removeAttribute('required');
    }
}

// Form validation
document.getElementById('registrationForm').addEventListener('submit', function(e) {
    const userType = document.getElementById('user_type').value;
    
    if (userType === 'driver') {
        const license = document.querySelector('input[name="license_number"]')?.value;
        if (!license) {
            e.preventDefault();
            alert('Please enter your driver\'s license number');
        }
    }
    
    if (userType === 'admin') {
        const adminCode = document.querySelector('input[name="admin_code"]')?.value;
        const companyName = document.querySelector('input[name="company_name"]')?.value;
        if (!adminCode) {
            e.preventDefault();
            alert('Please enter the admin registration code');
        }
        if (!companyName) {
            e.preventDefault();
            alert('Please enter your company name');
        }
    }
});

// Password strength indicator
document.getElementById('password').addEventListener('input', function() {
    const password = this.value;
    let strength = 0;
    
    if (password.length >= 6) strength += 1;
    if (password.match(/[a-z]+/)) strength += 1;
    if (password.match(/[A-Z]+/)) strength += 1;
    if (password.match(/[0-9]+/)) strength += 1;
    if (password.match(/[$@#&!]+/)) strength += 1;
    
    const strengthBar = document.getElementById('password-strength');
    
    if (strength <= 2) {
        strengthBar.innerHTML = '<div class="progress-bar bg-danger" role="progressbar" style="width: 40%">Weak</div>';
    } else if (strength <= 4) {
        strengthBar.innerHTML = '<div class="progress-bar bg-warning" role="progressbar" style="width: 70%">Medium</div>';
    } else {
        strengthBar.innerHTML = '<div class="progress-bar bg-success" role="progressbar" style="width: 100%">Strong</div>';
    }
    strengthBar.className = 'progress';
});

// Password match indicator
document.getElementById('confirm_password').addEventListener('input', function() {
    const password = document.getElementById('password').value;
    const confirm = this.value;
    const matchDiv = document.getElementById('password-match');
    
    if (confirm.length === 0) {
        matchDiv.innerHTML = '';
    } else if (password === confirm) {
        matchDiv.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Passwords match</span>';
    } else {
        matchDiv.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-circle"></i> Passwords do not match</span>';
    }
});
</script>

<style>
.progress {
    height: 20px;
    border-radius: 10px;
}
.progress-bar {
    border-radius: 10px;
    color: white;
    font-size: 12px;
    line-height: 20px;
}
</style>

<?php include 'includes/footer_main.php'; ?>