<?php
session_start();
require 'db.php'; // Include your database connection file

// Redirect if already logged in
if (isset($_SESSION['pharmacist_id'])) {
    header("Location: pharmacist_dashboard.php");
    exit();
}

// Initialize variables
$email = $password = "";
$errors = [];

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize and validate input
    $email = trim(filter_input(INPUT_POST, "email", FILTER_SANITIZE_EMAIL));
    $password = trim($_POST["password"]);

    // Validate input
    if (empty($email)) {
        $errors['email'] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Invalid email format.";
    }

    if (empty($password)) {
        $errors['password'] = "Password is required.";
    }

    if (empty($errors)) {
        try {
            // Check credentials
            $stmt = $pdo->prepare("SELECT * FROM pharmacists WHERE email = :email");
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            $pharmacist = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($pharmacist) {
                // Verify the password
                if (password_verify($password, $pharmacist['password'])) {
                    // Regenerate session ID to prevent session fixation
                    session_regenerate_id(true);
                    
                    // Store user data in session
                    $_SESSION['pharmacist_id'] = $pharmacist['pharmacist_id'];
                    $_SESSION['first_name'] = $pharmacist['first_name'];
                    $_SESSION['last_name'] = $pharmacist['last_name'];
                    $_SESSION['email'] = $pharmacist['email'];
                    $_SESSION['last_login'] = time();
                    
                    // Set a secure cookie
                    setcookie('pharmacist_login', '1', [
                        'expires' => time() + 86400 * 30, // 30 days
                        'path' => '/',
                        'domain' => '',
                        'secure' => true,
                        'httponly' => true,
                        'samesite' => 'Strict'
                    ]);
                    
                    // Log login activity
                    $logStmt = $pdo->prepare("INSERT INTO login_logs (user_id, user_type, ip_address) VALUES (:user_id, 'pharmacist', :ip)");
                    $logStmt->bindParam(':user_id', $pharmacist['pharmacist_id']);
                    $logStmt->bindParam(':ip', $_SERVER['REMOTE_ADDR']);
                    $logStmt->execute();
                    
                    $_SESSION['success_message'] = "Login successful! Welcome back, " . htmlspecialchars($pharmacist['first_name']) . ".";
                    
                    // Redirect to intended page or dashboard
                    $redirect = isset($_SESSION['redirect_url']) ? $_SESSION['redirect_url'] : 'pharmacist_dashboard.php';
                    unset($_SESSION['redirect_url']);
                    header("Location: " . $redirect);
                    exit();
                } else {
                    // Log failed login attempt
                    $logStmt = $pdo->prepare("INSERT INTO failed_logins (email, ip_address) VALUES (:email, :ip)");
                    $logStmt->bindParam(':email', $email);
                    $logStmt->bindParam(':ip', $_SERVER['REMOTE_ADDR']);
                    $logStmt->execute();
                    
                    $errors['password'] = "Invalid email or password."; // Generic message for security
                }
            } else {
                $errors['email'] = "Invalid email or password."; // Generic message for security
            }
        } catch (PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            $errors[] = "A system error occurred. Please try again later.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacist Login | MediCare</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2980b9;
            --accent-color: #e74c3c;
            --light-bg: #f8f9fa;
            --dark-bg: #343a40;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-image: linear-gradient(rgba(255,255,255,0.9), rgba(255,255,255,0.9)), url('background.avif');
            background-size: cover;
            background-attachment: fixed;
            background-position: center;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .login-container {
            max-width: 450px;
            margin: auto;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            padding: 40px;
            width: 100%;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .login-header i {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .login-header h2 {
            color: var(--primary-color);
            font-weight: 600;
        }
        
        .login-header p {
            color: #6c757d;
        }
        
        .form-label {
            font-weight: 500;
        }
        
        .btn-login {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-login:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            transform: translateY(-2px);
        }
        
        .password-toggle {
            cursor: pointer;
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }
        
        .password-container {
            position: relative;
        }
        
        .forgot-password {
            text-align: right;
            margin-top: -15px;
            margin-bottom: 20px;
        }
        
        .login-footer {
            text-align: center;
            margin-top: 20px;
        }
        
        .alert {
            margin-bottom: 20px;
        }
        
        @media (max-width: 576px) {
            .login-container {
                padding: 25px;
                margin: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-hospital me-2"></i>MediCare
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="pharmacist_login.php"><i class="fas fa-sign-in-alt me-1"></i> Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php"><i class="fas fa-home me-1"></i> Home</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <div class="container d-flex flex-grow-1 align-items-center">
        <div class="login-container">
            <div class="login-header">
                <i class="fas fa-user-md"></i>
                <h2>Pharmacist Login</h2>
                <p>Access your MediCare account</p>
            </div>
            
            <?php if (!empty($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $_SESSION['success_message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>
            
            <?php if (!empty($errors) && !isset($errors['email']) && !isset($errors['password'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p class="mb-1"><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="loginForm" novalidate>
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" name="email" id="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>" 
                           value="<?php echo htmlspecialchars($email); ?>" required autofocus>
                    <?php if (isset($errors['email'])): ?>
                        <div class="invalid-feedback"><?php echo htmlspecialchars($errors['email']); ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="password-container">
                        <input type="password" name="password" id="password" class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" required>
                        <span class="password-toggle" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                    <?php if (isset($errors['password'])): ?>
                        <div class="invalid-feedback d-block"><?php echo htmlspecialchars($errors['password']); ?></div>
                    <?php endif; ?>
                    <div class="forgot-password">
                        <a href="forgot_password.php">Forgot password?</a>
                    </div>
                </div>
                
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="rememberMe" name="rememberMe">
                    <label class="form-check-label" for="rememberMe">Remember me</label>
                </div>
                
                <button type="submit" class="btn btn-login btn-lg w-100 mb-3">
                    <i class="fas fa-sign-in-alt me-2"></i> Login
                </button>
                
                <div class="login-footer">
                    <p class="text-muted">Don't have an account? <a href="pharmacist_register.php">Register here</a></p>
                </div>
            </form>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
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
            $('#loginForm').on('submit', function(e) {
                let isValid = true;
                
                // Validate required fields
                $('[required]').each(function() {
                    if ($(this).val().trim() === '') {
                        $(this).addClass('is-invalid');
                        isValid = false;
                    }
                });
                
                if (!isValid) {
                    e.preventDefault();
                    $('html, body').animate({
                        scrollTop: $('.is-invalid').first().offset().top - 100
                    }, 500);
                }
            });
            
            // Clear invalid state when user starts typing
            $('input').on('input', function() {
                if ($(this).hasClass('is-invalid')) {
                    $(this).removeClass('is-invalid');
                }
            });
            
            // Remember me functionality
            if (localStorage.getItem('rememberEmail')) {
                $('#email').val(localStorage.getItem('rememberEmail'));
                $('#rememberMe').prop('checked', true);
            }
            
            $('#loginForm').on('submit', function() {
                if ($('#rememberMe').is(':checked')) {
                    localStorage.setItem('rememberEmail', $('#email').val());
                } else {
                    localStorage.removeItem('rememberEmail');
                }
            });
        });
    </script>
</body>
</html>