<?php
/**
 * =====================================================
 * FORGOT PASSWORD - Shared by ALL
 * =====================================================
 */

require_once 'includes/config.php';

// If already logged in, redirect
if (isLoggedIn()) {
    if (isAdmin()) redirect('/admin_dashboard.php');
    if (isCustomer()) redirect('/customer_dashboard.php');
    if (isDriver()) redirect('/driver_dashboard.php');
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        // In production, send email with reset link
        // For now, just show message
        $message = "Password reset link has been sent to your email.";
    } else {
        $error = "Email not found in our system";
    }
}

$page_title = 'Forgot Password';
include 'includes/header_main.php';
?>

<div class="container mt-5" style="max-width: 450px;">
    <div class="card shadow-lg border-0">
        <div class="card-header bg-primary text-white text-center py-4">
            <h4 class="mb-0"><i class="fas fa-key me-2"></i>Reset Password</h4>
        </div>
        <div class="card-body p-4">
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <p class="text-muted small mb-4">
                Enter your email address and we'll send you a link to reset your password.
            </p>
            
            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-primary text-white">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                    <i class="fas fa-paper-plane me-2"></i>Send Reset Link
                </button>
                
                <div class="text-center">
                    <a href="login.php" class="text-primary">Back to Login</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer_main.php'; ?>