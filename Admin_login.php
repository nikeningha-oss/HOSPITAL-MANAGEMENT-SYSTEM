<?php
session_start();
require 'medical_db.php'; // Use the admin-specific database connection

// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

$error = '';

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // Validate inputs
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password';
    } else {
        try {
            // Use the admin-specific credential verification function
            $admin = verify_admin_credentials($pdo, $email, $password);
            
            if ($admin) {
                // Check if account is active
                if (!$admin['is_active']) {
                    $error = 'Your account has been deactivated. Please contact support.';
                } else {
                    // Successful login
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['admin_email'] = $admin['email'];
                    $_SESSION['admin_name'] = $admin['name'];
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['last_activity'] = time();
                    
                    // Update last login time
                    $update = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
                    $update->execute([$admin['id']]);
                    
                    // Record login in log
                    $ip_address = $_SERVER['REMOTE_ADDR'];
                    $user_agent = $_SERVER['HTTP_USER_AGENT'];
                    $log_stmt = $pdo->prepare("INSERT INTO admin_login_logs (admin_id, ip_address, user_agent) VALUES (?, ?, ?)");
                    $log_stmt->execute([$admin['id'], $ip_address, $user_agent]);
                    
                    // Clear any failed attempts
                    $clear_attempts = $pdo->prepare("DELETE FROM admin_login_attempts WHERE email = ?");
                    $clear_attempts->execute([$email]);
                    
                    // Regenerate session ID to prevent session fixation
                    session_regenerate_id(true);
                    
                    // Redirect to admin dashboard
                    header("Location: admin_dashboard.php");
                    exit();
                }
            } else {
                // Record failed attempt
                $ip_address = $_SERVER['REMOTE_ADDR'];
                $attempt_stmt = $pdo->prepare("INSERT INTO admin_login_attempts (email, ip_address) VALUES (?, ?)");
                $attempt_stmt->execute([$email, $ip_address]);
                
                $error = 'Invalid email or password';
            }
        } catch (PDOException $e) {
            error_log("Database Error during login [Email: $email]: " . $e->getMessage());
            $error = "A system error occurred. Please try again later.";
        } catch (Exception $e) {
            error_log("System Error during login [Email: $email]: " . $e->getMessage());
            $error = "A system error occurred. Please try again later.";
        }
    }
}

// If already logged in, redirect to dashboard
if (isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - MediCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        :root {
            --primary-color: #4e73df;
            --primary-dark: #2e59d9;
            --danger-color: #e74a3b;
        }
        
        body {
            background-color: #f8f9fc;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        
        .login-container {
            max-width: 450px;
            margin: auto;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            background-color: white;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .login-header i {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
        }
        
        .btn-login {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 0.75rem;
            font-weight: 600;
        }
        
        .password-toggle {
            cursor: pointer;
            background: none;
            border: none;
        }
    </style>
</head>
<body>
    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="login-container">
                    <div class="login-header">
                        <i class="fas fa-lock fa-2x"></i>
                        <h2>Admin Portal</h2>
                        <p class="text-muted">MediCare Hospital Management System</p>
                    </div>
                    
                    <form method="POST" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                <input type="email" class="form-control" id="email" name="email" 
                                       required placeholder="Enter your email address">
                                <div class="invalid-feedback">Please enter a valid email address</div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-key"></i></span>
                                <input type="password" class="form-control" id="password" name="password" 
                                       required placeholder="Enter your password">
                                <button class="btn btn-outline-secondary password-toggle" type="button" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <div class="invalid-feedback">Please enter your password</div>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2 mb-3">
                            <button type="submit" class="btn btn-login btn-primary">
                                <i class="fas fa-sign-in-alt me-2"></i> Login
                            </button>
                        </div>
                        
                        <div class="text-center">
                            <a href="Admin_register.php" class="text-decoration-none">
                                <i class="fas fa-question-circle me-1"></i> Don't have an account.!
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        $(document).ready(function() {
            // Toggle password visibility
            $('#togglePassword').click(function() {
                const passwordInput = $('#password');
                const icon = $(this).find('i');
                
                if (passwordInput.attr('type') === 'password') {
                    passwordInput.attr('type', 'text');
                    icon.removeClass('fa-eye').addClass('fa-eye-slash');
                } else {
                    passwordInput.attr('type', 'password');
                    icon.removeClass('fa-eye-slash').addClass('fa-eye');
                }
            });
            
            // Form validation
            const form = document.querySelector('.needs-validation');
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
            
            // Display error message if exists
            <?php if (!empty($error)): ?>
                Swal.fire({
                    icon: 'error',
                    title: 'Login Failed',
                    text: '<?= addslashes($error) ?>',
                    confirmButtonColor: '#4e73df'
                });
            <?php endif; ?>
        });
    </script>
</body>
</html>