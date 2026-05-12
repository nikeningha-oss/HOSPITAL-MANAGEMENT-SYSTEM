<?php
/**
 * =====================================================
 * ADMIN LOGIN PAGE - Fixed (removed remember_token)
 * =====================================================
 */

require_once 'includes/config.php';

// If already logged in as admin, redirect to admin dashboard
if (isLoggedIn() && isAdmin()) {
    redirect('/admin/dashboard.php');
}

// If logged in as other role, logout first
if (isLoggedIn()) {
    session_destroy();
    session_start();
}

$error = '';
$success = '';

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $admin_code = $_POST['admin_code'];
    $remember = isset($_POST['remember']);
    
    if (empty($email) || empty($password) || empty($admin_code)) {
        $error = "All fields are required";
    } else {
        // Get user from database
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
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
                        $error = "Your admin account is pending approval. Please run this SQL in phpMyAdmin:<br>
                        <code class='d-block mt-2 p-2 bg-light'>UPDATE users SET is_active = 1, approval_status = 'approved' WHERE email = '$email';</code>";
                    } else {
                        $error = "Your admin account has been deactivated. Please contact support.";
                    }
                } else {
                    // Validate admin code
                    $valid_admin_codes = [
                        'CMR-LOGISTICS-2024',
                        'ADMIN-SECRET-2024',
                        'TRACKMASTER-ADMIN'
                    ];
                    
                    if (in_array($admin_code, $valid_admin_codes)) {
                        // Admin code valid - proceed with login
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = trim($user['first_name'] . ' ' . $user['last_name']);
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_role'] = $user['role'];
                        $_SESSION['admin_verified'] = true;
                        $_SESSION['admin_login_time'] = time();
                        
                        // Update last login
                        $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
                        
                        // REMEMBER ME - Simplified version without database token
                        if ($remember) {
                            // Set a simple cookie for 30 days
                            setcookie('admin_remember', $user['id'], time() + (86400 * 30), '/');
                        }
                        
                        // Log successful admin login (if table exists)
                        try {
                            $ip = $_SERVER['REMOTE_ADDR'];
                            $pdo->prepare("INSERT INTO admin_login_log (admin_id, ip_address) VALUES (?, ?)")
                                ->execute([$user['id'], $ip]);
                        } catch (Exception $e) {
                            // Table might not exist - ignore
                        }
                        
                        $_SESSION['flash_success'] = "Welcome back, " . $_SESSION['user_name'] . "!";
                        redirect('/admin/dashboard.php');
                    } else {
                        $error = "Invalid admin code";
                        error_log("Failed admin login attempt for {$email} from IP: {$_SERVER['REMOTE_ADDR']}");
                    }
                }
            } else {
                $error = "Invalid password";
            }
        } else {
            $error = "No admin account found with this email";
        }
    }
}

$page_title = 'Admin Login - TrackMaster Logistics';
include 'includes/header_main.php';
?>

<div class="container mt-5" style="max-width: 450px;">
    <div class="card shadow-lg border-0">
        <div class="card-header bg-danger text-white text-center py-4">
            <h4 class="mb-0">
                <i class="fas fa-crown me-2"></i>
                Administrator Login
            </h4>
            <p class="text-white-50 small mb-0">
                Secure access for authorized personnel only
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
            
            <form method="POST" action="" id="adminLoginForm">
                <div class="mb-3">
                    <label class="form-label">Admin Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-danger text-white">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input type="email" name="email" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? 'admin@logistics.com'); ?>" 
                               placeholder="Enter admin email" required autofocus>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-danger text-white">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input type="password" name="password" class="form-control" 
                               value="admin123"
                               placeholder="Enter password" required>
                        <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label class="form-label">
                        <i class="fas fa-shield-alt text-warning me-1"></i>
                        Admin Registration Code
                    </label>
                    <div class="input-group">
                        <span class="input-group-text bg-warning text-dark">
                            <i class="fas fa-key"></i>
                        </span>
                        <input type="password" name="admin_code" class="form-control" 
                               value="CMR-LOGISTICS-2024"
                               placeholder="Enter admin code" required>
                    </div>
                    <small class="text-muted">Valid codes: CMR-LOGISTICS-2024, ADMIN-SECRET-2024, TRACKMASTER-ADMIN</small>
                </div>
                
                <div class="mb-3 d-flex justify-content-between align-items-center">
                    <div class="form-check">
                        <input type="checkbox" name="remember" class="form-check-input" id="remember">
                        <label class="form-check-label" for="remember">Remember me</label>
                    </div>
                    <a href="forgot_password.php" class="text-danger small">Forgot Password?</a>
                </div>
                
                <button type="submit" class="btn btn-danger w-100 py-2 mb-3">
                    <i class="fas fa-sign-in-alt me-2"></i>Admin Login
                </button>
                
                <div class="text-center">
                    <a href="login.php" class="text-muted small">
                        <i class="fas fa-arrow-left me-1"></i>Back to User Login
                    </a>
                </div>
            </form>
            
            <!-- Quick Fix Section -->
            <hr class="my-4">
            <div class="alert alert-warning small">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>First time setup?</strong>
                <p class="mb-2 mt-2">If you can't login, run this SQL in phpMyAdmin:</p>
                <pre class="p-2 bg-light rounded" style="font-size: 12px;">
-- Add missing column (if needed)
ALTER TABLE users ADD COLUMN remember_token VARCHAR(100) NULL;

-- Approve your admin account
UPDATE users SET is_active = 1, approval_status = 'approved' WHERE email = 'admin@logistics.com';
                </pre>
                <a href="http://localhost/phpmyadmin" target="_blank" class="btn btn-sm btn-primary mt-2">
                    <i class="fas fa-external-link-alt me-1"></i>Open phpMyAdmin
                </a>
            </div>
        </div>
    </div>
</div>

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

// Auto-dismiss alerts after 5 seconds
setTimeout(function() {
    document.querySelectorAll('.alert').forEach(function(alert) {
        const bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
    });
}, 5000);
</script>

<style>
.input-group-text {
    border: none;
}
.form-control:focus {
    border-color: var(--danger);
    box-shadow: 0 0 0 0.25rem rgba(220, 53, 69, 0.25);
}
.btn-danger {
    transition: all 0.3s ease;
}
.btn-danger:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
}
pre {
    white-space: pre-wrap;
    word-wrap: break-word;
    background-color: #f8f9fa;
    border: 1px solid #dee2e6;
}
code {
    color: #d63384;
}
</style>

<?php include 'includes/footer_main.php'; ?>