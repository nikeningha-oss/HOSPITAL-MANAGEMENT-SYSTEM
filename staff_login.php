<?php
session_start();
require 'db.php'; // This contains our database connection

$error = '';

// Process login form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    // Validate inputs
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        try {
            // Check staff credentials - $pdo is already available from db.php
            $stmt = $pdo->prepare("SELECT id, username, password, role, first_name FROM staff WHERE username = ?");
            $stmt->execute([$username]);
            $staff = $stmt->fetch();
            
            if ($staff && password_verify($password, $staff['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $staff['id'];
                $_SESSION['user_username'] = $staff['username'];
                $_SESSION['user_role'] = $staff['role'];
                $_SESSION['user_name'] = $staff['first_name'];
                
                // Update last login
                $update = $pdo->prepare("UPDATE staff SET last_login = NOW() WHERE id = ?");
                $update->execute([$staff['id']]);
                
                // Redirect immediately to invoice page
                header("Location: invoice.php");
                exit();
            } else {
                $error = 'Invalid username or password';
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// If already logged in, redirect to invoice page
if (isset($_SESSION['user_id'])) {
    header("Location: invoice.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Login - MediCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        body {
            background-image: url('background.avif');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        .navbar {
            background-color: rgba(0, 123, 255, 0.9);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .navbar-brand {
            font-weight: 600;
            font-size: 1.5rem;
        }
        
        .nav-link {
            color: rgba(255, 255, 255, 0.85) !important;
            font-weight: 500;
            margin: 0 5px;
            transition: all 0.3s;
        }
        
        .nav-link:hover {
            color: white !important;
            transform: translateY(-2px);
        }
        
        .login-container {
            max-width: 500px;
            margin: auto;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            background-color: rgba(255, 255, 255, 0.95);
        }
        
        .login-title {
            text-align: center;
            margin-bottom: 30px;
            color: #2c3e50;
        }
        
        .form-control:focus {
            border-color: #4e73df;
            box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
        }
        
        .btn-primary {
            background-color: #4e73df;
            border-color: #4e73df;
        }
        
        .btn-primary:hover {
            background-color: #2e59d9;
            border-color: #2653d4;
        }
        
        .footer {
            margin-top: auto;
            padding: 20px 0;
            background-color: rgba(0, 0, 0, 0.7);
            color: white;
            text-align: center;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-hospital me-2"></i>MediCare
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <div class="navbar-nav ms-auto">
                    <a class="nav-link" href="index.php"><i class="fas fa-home me-1"></i> Home</a>
                    <a class="nav-link" href="about.php"><i class="fas fa-info-circle me-1"></i> About</a>
                    <a class="nav-link" href="services.php"><i class="fas fa-procedures me-1"></i> Services</a>
                    <a class="nav-link" href="contact.php"><i class="fas fa-envelope me-1"></i> Contact</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container my-auto py-5">
        <div class="login-container">
            <h2 class="login-title"><i class="fas fa-sign-in-alt me-2"></i>Staff Login</h2>
            
            <form method="POST" id="loginForm">
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-user"></i></span>
                        <input type="text" class="form-control" id="username" name="username" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                </div>
                
                <div class="d-grid gap-2 mb-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt me-1"></i> Login
                    </button>
                </div>
                
                <div class="text-center">
                    <a href="forgot_password.php" class="text-decoration-none">
                        <i class="fas fa-key me-1"></i> Forgot Password?
                    </a> | 
                    <a href="staff_register.php" class="text-decoration-none">
                        <i class="fas fa-user-plus me-1"></i> Register New Staff
                    </a>
                </div>
            </form>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <p class="mb-0">&copy; <?= date('Y') ?> MediCare Hospital. All rights reserved.</p>
        </div>
    </footer>
    
    <!-- JavaScript Libraries -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        // Display error message if exists
        <?php if (!empty($error)): ?>
            Swal.fire({
                icon: 'error',
                title: 'Login Failed',
                text: '<?= addslashes($error) ?>'
            });
        <?php endif; ?>
        
        // Display success message if redirected from registration
        <?php if (isset($_GET['registered']) && $_GET['registered'] == 'true'): ?>
            Swal.fire({
                icon: 'success',
                title: 'Registration Successful!',
                text: 'Please login with your credentials'
            });
        <?php endif; ?>
        
        // Form validation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;
            
            if (!username || !password) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Missing Information',
                    text: 'Please enter both username and password'
                });
            }
        });
    </script>
</body>
</html>