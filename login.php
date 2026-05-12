<?php
/**
 * =====================================================
 * LOGIN PAGE - Clean version, users enter own credentials
 * No auto-fill, just normal login form
 * =====================================================
 */

require_once 'includes/config.php';

// If already logged in, redirect to appropriate dashboard
if (isLoggedIn()) {
    if (isAdmin()) redirect('/admin/dashboard.php');
    if (isCustomer()) redirect('/customer/dashboard.php');
    if (isDriver()) redirect('/driver/dashboard.php');
}

$error = '';
$success = '';

// Check if coming from registration
if (isset($_GET['registered'])) {
    $success = "Registration successful! Please login with your credentials.";
}

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $admin_code = $_POST['admin_code'] ?? '';
    $remember = isset($_POST['remember']);
    
    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password";
    } else {
        // Get user from database
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Check password
            if (password_verify($password, $user['password_hash'])) {
                
                // Check if account is active
                if ($user['is_active'] == 0) {
                    // Check if there's an approval_status column
                    $column_check = $pdo->query("SHOW COLUMNS FROM users LIKE 'approval_status'");
                    $has_approval = $column_check->rowCount() > 0;
                    
                    if ($has_approval && $user['approval_status'] === 'pending') {
                        $error = "Your account is pending approval. Please wait for admin verification.";
                    } else {
                        $error = "Your account has been deactivated. Please contact support.";
                    }
                } else {
                    // If user is admin, validate admin code
                    if ($user['role'] === 'admin') {
                        // Valid admin codes (you can store these in database)
                        $valid_admin_codes = [
                            'CMR-LOGISTICS-2024',
                            'ADMIN-SECRET-2024',
                            'TRACKMASTER-ADMIN'
                        ];
                        
                        if (empty($admin_code)) {
                            $error = "Admin code is required for admin login";
                        } elseif (!in_array($admin_code, $valid_admin_codes)) {
                            $error = "Invalid admin code";
                            // Log failed attempt
                            error_log("Failed admin login attempt for {$email} from IP: {$_SERVER['REMOTE_ADDR']}");
                        } else {
                            // Admin code valid - proceed with login
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['user_name'] = trim($user['first_name'] . ' ' . $user['last_name']);
                            $_SESSION['user_email'] = $user['email'];
                            $_SESSION['user_role'] = $user['role'];
                            $_SESSION['admin_verified'] = true;
                            
                            // Update last login
                            $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
                            
                            // Remember me (30 days)
                            if ($remember) {
                                $token = bin2hex(random_bytes(32));
                                setcookie('remember_token', $token, time() + (86400 * 30), '/');
                                $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?")->execute([$token, $user['id']]);
                            }
                            
                            // Log successful admin login
                            $ip = $_SERVER['REMOTE_ADDR'];
                            @$pdo->prepare("INSERT INTO admin_login_log (admin_id, ip_address) VALUES (?, ?)")
                                ->execute([$user['id'], $ip]);
                            
                            redirect('/admin/dashboard.php');
                        }
                    } else {
                        // Regular login for non-admin users
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = trim($user['first_name'] . ' ' . $user['last_name']);
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_role'] = $user['role'];
                        
                        // Update last login
                        $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
                        
                        // Remember me (30 days)
                        if ($remember) {
                            $token = bin2hex(random_bytes(32));
                            setcookie('remember_token', $token, time() + (86400 * 30), '/');
                            $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?")->execute([$token, $user['id']]);
                        }
                        
                        // Redirect based on role
                        if ($user['role'] === 'driver') {
                            redirect('/driver/dashboard.php');
                        } else {
                            redirect('/customer/dashboard.php');
                        }
                    }
                }
            } else {
                $error = "Invalid email or password";
            }
        } else {
            $error = "No account found with this email";
        }
    }
}

$page_title = 'Login - TrackMaster Logistics';
include 'includes/header_main.php';
?>

<div class="container mt-5" style="max-width: 450px;">
    <div class="card shadow-lg border-0">
        <div class="card-header bg-primary text-white text-center py-4">
            <h4 class="mb-0">
                <i class="fas fa-sign-in-alt me-2"></i>
                Welcome Back
            </h4>
            <p class="text-white-50 small mb-0">
                Login with your registered credentials
            </p>
        </div>
        <div class="card-body p-4">
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="loginForm">
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-primary text-white">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input type="email" name="email" class="form-control" 
                               id="emailInput"
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                               placeholder="Enter your registered email" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-primary text-white">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input type="password" name="password" class="form-control" 
                               id="passwordInput"
                               placeholder="Enter your password" required>
                        <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <!-- Admin Code Field (hidden by default, shows when admin email pattern is detected) -->
                <div id="adminCodeField" class="mb-3" style="display: none;">
                    <label class="form-label">
                        <i class="fas fa-shield-alt text-warning me-1"></i>
                        Admin Registration Code
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-warning text-dark">
                            <i class="fas fa-key"></i>
                        </span>
                        <input type="password" name="admin_code" class="form-control" 
                               id="adminCodeInput"
                               placeholder="Enter your admin code">
                    </div>
                    <small class="text-muted">Required only for admin accounts</small>
                </div>
                
                <div class="mb-3 d-flex justify-content-between align-items-center">
                    <div class="form-check">
                        <input type="checkbox" name="remember" class="form-check-input" id="remember">
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>
                    <a href="forgot_password.php" class="text-primary small">Forgot Password?</a>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                    <i class="fas fa-sign-in-alt me-2"></i>Login
                </button>
                
                <div class="text-center">
                    <p class="mb-0">Don't have an account? 
                        <a href="register.php" class="text-primary fw-bold">Register here</a>
                    </p>
                </div>
            </form>
            
            <!-- Simple role indicators (not clickable, just for information) -->
            <hr class="my-4">
            <div class="row text-center g-2">
                <div class="col-4">
                    <div class="p-2">
                        <i class="fas fa-user-circle fa-2x text-primary mb-1"></i>
                        <p class="mb-0 small fw-bold">Customer</p>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-2">
                        <i class="fas fa-truck fa-2x text-success mb-1"></i>
                        <p class="mb-0 small fw-bold">Driver</p>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-2">
                        <i class="fas fa-crown fa-2x text-warning mb-1"></i>
                        <p class="mb-0 small fw-bold">Admin</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- At the bottom of login.php, before closing body tag -->
<script src="js/auth.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
    }
});
</script>
<script>
// Toggle password visibility
document.getElementById('togglePassword').addEventListener('click', function() {
    const passwordInput = document.querySelector('input[name="password"]');
    const icon = this.querySelector('i');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        passwordInput.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
});

// Show admin code field when admin email is detected
document.getElementById('emailInput').addEventListener('input', function() {
    const email = this.value.toLowerCase();
    const adminCodeField = document.getElementById('adminCodeField');
    const adminCodeInput = document.getElementById('adminCodeInput');
    
    // Check if email looks like an admin email (contains 'admin')
    if (email.includes('admin')) {
        adminCodeField.style.display = 'block';
    } else {
        adminCodeField.style.display = 'none';
        adminCodeInput.value = ''; // Clear admin code for non-admin users
    }
});

// Auto-dismiss alerts after 5 seconds
setTimeout(function() {
    document.querySelectorAll('.alert').forEach(function(alert) {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);

// Prevent form resubmission on page refresh
if (window.history.replaceState) {
    window.history.replaceState(null, null, window.location.href);
}
</script>

<style>
/* Custom styles */
.input-group-text {
    border: none;
}
.form-control:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 0.25rem rgba(10, 42, 68, 0.25);
}
.btn-primary {
    transition: all 0.3s ease;
}
.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(10, 42, 68, 0.3);
}
</style>

<?php include 'includes/footer_main.php'; ?>