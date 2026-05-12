<?php
session_start();
require 'medical_db.php'; // Using the admin-specific database connection

// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// CSRF Protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle admin registration
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register_admin'])) {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Security token mismatch. Please try again.";
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validate inputs
    $errors = [];
    
    if (empty($username)) $errors[] = "Username is required";
    if (empty($email)) $errors[] = "Email is required";
    if (empty($password)) $errors[] = "Password is required";
    if (empty($confirm_password)) $errors[] = "Confirm Password is required";
    
    if (!empty($errors)) {
        $_SESSION['error'] = implode("<br>", $errors);
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error'] = "Invalid email format";
    } elseif (strlen($password) < 8) {
        $_SESSION['error'] = "Password must be at least 8 characters";
    } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[^A-Za-z0-9]/', $password)) {
        $_SESSION['error'] = "Password must contain at least one uppercase letter, one number, and one special character";
    } elseif ($password !== $confirm_password) {
        $_SESSION['error'] = "Passwords do not match";
    } else {
        try {
            // Check if username or email already exists using admin-specific connection
            $stmt = $pdo->prepare("SELECT id FROM admins WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->rowCount() > 0) {
                $_SESSION['error'] = "Username or email already exists";
            } else {
                // Enhanced password hashing
                $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                
                // Insert new admin with is_active set to true
                $stmt = $pdo->prepare("INSERT INTO admins (username, email, password, created_at, is_active) VALUES (?, ?, ?, NOW(), 1)");
                $stmt->execute([$username, $email, $hashed_password]);

                // Get the new admin ID
                $admin_id = $pdo->lastInsertId();
                
                // Auto-login the new admin
                $_SESSION['admin_id'] = $admin_id;
                $_SESSION['admin_email'] = $email;
                $_SESSION['admin_username'] = $username;
                $_SESSION['admin_name'] = $username;
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['last_activity'] = time();
                
                // Record login in log
                $ip_address = $_SERVER['REMOTE_ADDR'];
                $user_agent = $_SERVER['HTTP_USER_AGENT'];
                $log_stmt = $pdo->prepare("INSERT INTO admin_login_logs (admin_id, ip_address, user_agent) VALUES (?, ?, ?)");
                $log_stmt->execute([$admin_id, $ip_address, $user_agent]);
                
                // Regenerate session ID
                session_regenerate_id(true);
                
                // Set success message and redirect to dashboard
                $_SESSION['success'] = "Registration successful! Welcome to your dashboard.";
                header("Location: admin_dashboard.php");
                exit();
            }
        } catch (PDOException $e) {
            error_log("Database Error: " . $e->getMessage());
            $_SESSION['error'] = "A system error occurred. Please try again later.";
        }
    }
    
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="MediCare Admin Registration">
    <title>Admin Registration | MediCare</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #4e73df;
            --primary-dark: #2e59d9;
            --secondary-color: #2c3e50;
            --light-bg: #f8f9fc;
            --border-radius: 0.5rem;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
            background-image: linear-gradient(rgba(248, 249, 252, 0.95), rgba(248, 249, 252, 0.95)), url('assets/images/medical-bg.jpg');
            min-height: 100vh;
        }
        
        .registration-container {
            max-width: 500px;
            margin: 2rem auto;
            padding: 2rem;
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
        }
        
        .registration-header {
            text-align: center;
            margin-bottom: 2rem;
            color: var(--secondary-color);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        .password-toggle {
            cursor: pointer;
            background: none;
            border: none;
        }
        
        .password-strength {
            height: 4px;
            margin-top: 0.25rem;
            border-radius: 2px;
            transition: all 0.3s;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="registration-container">
                    <div class="registration-header">
                        <i class="fas fa-user-shield fa-3x mb-3" style="color: var(--primary-color);"></i>
                        <h2>Admin Registration</h2>
                        <p class="text-muted">Create your administrator account</p>
                    </div>
                    
                    <form method="POST" id="registrationForm" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        
                        <div class="mb-3">
                            <label for="username" class="form-label fw-bold">Username</label>
                            <input type="text" class="form-control" id="username" name="username" 
                                   required pattern="[a-zA-Z0-9_]{3,20}" 
                                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                            <div class="invalid-feedback">Please choose a valid username (3-20 characters)</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label fw-bold">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                            <div class="invalid-feedback">Please provide a valid email</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label fw-bold">Password</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="password" name="password" 
                                       required minlength="8" 
                                       pattern="^(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}$">
                                <button class="btn btn-outline-secondary password-toggle" type="button" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="password-strength bg-danger" id="passwordStrength"></div>
                            <small class="text-muted">Must contain uppercase, number, and special character</small>
                        </div>
                        
                        <div class="mb-4">
                            <label for="confirm_password" class="form-label fw-bold">Confirm Password</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="confirm_password" 
                                       name="confirm_password" required minlength="8">
                                <button class="btn btn-outline-secondary password-toggle" type="button" id="toggleConfirmPassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="invalid-feedback">Passwords must match</div>
                        </div>
                        
                        <div class="d-grid gap-2 mb-3">
                            <button type="submit" name="register_admin" class="btn btn-primary btn-lg">
                                <i class="fas fa-user-plus me-2"></i>Register Admin
                            </button>
                        </div>
                        
                        <div class="text-center">
                            <p class="text-muted">Already have an account? <a href="Admin_login.php" class="text-decoration-none">Login here</a></p>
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
            // Password visibility toggle
            function togglePassword(inputId, buttonId) {
                const input = $(inputId);
                const icon = $(buttonId).find('i');
                if (input.attr('type') === 'password') {
                    input.attr('type', 'text');
                    icon.removeClass('fa-eye').addClass('fa-eye-slash');
                } else {
                    input.attr('type', 'password');
                    icon.removeClass('fa-eye-slash').addClass('fa-eye');
                }
            }
            
            $('#togglePassword').click(() => togglePassword('#password', this));
            $('#toggleConfirmPassword').click(() => togglePassword('#confirm_password', this));
            
            // Password strength indicator
            $('#password').on('input', function() {
                const password = $(this).val();
                const strengthBar = $('#passwordStrength');
                
                // Reset
                strengthBar.removeClass('bg-danger bg-warning bg-success').css('width', '0%');
                
                if (password.length > 0) {
                    const strength = Math.min(
                        Math.floor(password.length / 2),
                        password.match(/[A-Z]/) ? 3 : 0,
                        password.match(/[0-9]/) ? 3 : 0,
                        password.match(/[^A-Za-z0-9]/) ? 3 : 0
                    );
                    
                    const width = Math.min(100, 25 + (strength * 25));
                    const color = strength < 3 ? 'bg-danger' : strength < 6 ? 'bg-warning' : 'bg-success';
                    
                    strengthBar.addClass(color).css('width', width + '%');
                }
            });
            
            // Form validation
            const form = document.getElementById('registrationForm');
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                
                // Custom password match validation
                if ($('#password').val() !== $('#confirm_password').val()) {
                    $('#confirm_password')[0].setCustomValidity("Passwords must match");
                    event.preventDefault();
                } else {
                    $('#confirm_password')[0].setCustomValidity("");
                }
                
                form.classList.add('was-validated');
            }, false);
            
            // Show messages
            <?php if (isset($_SESSION['error'])): ?>
                Swal.fire({
                    icon: 'error',
                    title: 'Registration Failed',
                    text: '<?= addslashes($_SESSION['error']) ?>',
                    confirmButtonColor: '#4e73df'
                });
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['success'])): ?>
                Swal.fire({
                    icon: 'success',
                    title: 'Registration Successful!',
                    text: '<?= addslashes($_SESSION['success']) ?>',
                    confirmButtonColor: '#4e73df'
                }).then(() => {
                    window.location.href = 'admin_dashboard.php';
                });
                <?php unset($_SESSION['success']); ?>
            <?php endif; ?>
        });
    </script>
</body>
</html>