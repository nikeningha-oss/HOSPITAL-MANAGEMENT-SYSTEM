<?php
session_start();
// Database configuration
require 'db.php';

// Initialize variables
$errors = [];
$success = false;

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize inputs
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    $role = $_POST['role'] ?? 'billing';

    // Validation checks
    if (empty($username)) {
        $errors['username'] = 'Username is required';
    } elseif (strlen($username) < 4) {
        $errors['username'] = 'Username must be at least 4 characters';
    }

    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format';
    }

    // Check if username or email already exists
    $stmt = $pdo->prepare("SELECT id FROM staff WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    if ($stmt->rowCount() > 0) {
        $errors['username'] = 'Username or email already exists';
    }

    // Password validation
    if (empty($password)) {
        $errors['password'] = 'Password is required';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters';
    } elseif ($password !== $confirmPassword) {
        $errors['confirm_password'] = 'Passwords do not match';
    }

    // If no errors, proceed with registration
    if (empty($errors)) {
        // Hash password
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            // Insert into database
            $stmt = $pdo->prepare("INSERT INTO staff (username, password, email, first_name, last_name, role) 
                                  VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$username, $passwordHash, $email, $firstName, $lastName, $role]);
            
            // Set success flag and store in session for SweetAlert
            $_SESSION['registration_success'] = true;
            
            // Redirect to login page
            header('Location: staff_login.php');
            exit();
            
        } catch (PDOException $e) {
            $errors['database'] = 'Registration failed. Please try again.';
            error_log("Registration error: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Registration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        body {
            background-image: url('background.avif');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            min-height: 100vh;
        }
        /* Navbar Styles */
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
        /* Form Styles */
        .form-container {
            max-width: 600px;
            margin: 50px auto;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            background-color: white;
        }
        .form-title {
            text-align: center;
            margin-bottom: 30px;
            color: #2c3e50;
        }
        .error-message {
            color: #dc3545;
            font-size: 0.875em;
        }
        .password-strength {
            height: 5px;
            margin-top: 5px;
            background-color: #e9ecef;
            border-radius: 3px;
        }
        .password-strength-bar {
            height: 100%;
            border-radius: 3px;
            transition: width 0.3s;
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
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

    <div class="container">
        <div class="form-container">
            <h2 class="form-title">Staff Registration</h2>
            
            <form method="POST" id="registrationForm" novalidate>
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control <?php echo isset($errors['username']) ? 'is-invalid' : '' ?>" 
                           id="username" name="username" value="<?php echo htmlspecialchars($username ?? '') ?>" required>
                    <?php if (isset($errors['username'])): ?>
                        <div class="error-message"><?php echo $errors['username'] ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : '' ?>" 
                           id="email" name="email" value="<?php echo htmlspecialchars($email ?? '') ?>" required>
                    <?php if (isset($errors['email'])): ?>
                        <div class="error-message"><?php echo $errors['email'] ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="first_name" class="form-label">First Name</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" 
                               value="<?php echo htmlspecialchars($firstName ?? '') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" 
                               value="<?php echo htmlspecialchars($lastName ?? '') ?>" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="role" class="form-label">Role</label>
                    <select class="form-select" id="role" name="role">
                        <option value="billing" <?php echo ($role ?? 'billing') === 'billing' ? 'selected' : '' ?>>Billing Staff</option>
                        <option value="admin" <?php echo ($role ?? 'billing') === 'admin' ? 'selected' : '' ?>>Admin</option>
                    </select>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : '' ?>" 
                           id="password" name="password" required>
                    <div class="password-strength">
                        <div class="password-strength-bar" id="passwordStrength"></div>
                    </div>
                    <?php if (isset($errors['password'])): ?>
                        <div class="error-message"><?php echo $errors['password'] ?></div>
                    <?php endif; ?>
                    <small class="text-muted">Minimum 8 characters</small>
                </div>
                
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <input type="password" class="form-control <?php echo isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" 
                           id="confirm_password" name="confirm_password" required>
                    <?php if (isset($errors['confirm_password'])): ?>
                        <div class="error-message"><?php echo $errors['confirm_password'] ?></div>
                    <?php endif; ?>
                </div>
                
                <?php if (isset($errors['database'])): ?>
                    <div class="alert alert-danger"><?php echo $errors['database'] ?></div>
                <?php endif; ?>
                
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">Register</button>
                </div>
                
                <div class="mt-3 text-center">
                    Already have an account? <a href="staff_login.php">Login here</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- JavaScript Libraries -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        // Password strength indicator
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('passwordStrength');
            let strength = 0;
            
            // Check password length
            if (password.length >= 8) strength += 1;
            if (password.length >= 12) strength += 1;
            
            // Check for mixed case
            if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength += 1;
            
            // Check for numbers
            if (/\d/.test(password)) strength += 1;
            
            // Check for special characters
            if (/[^a-zA-Z0-9]/.test(password)) strength += 1;
            
            // Update strength bar
            const colors = ['#dc3545', '#fd7e14', '#ffc107', '#28a745', '#20c997'];
            const width = (strength / 5) * 100;
            strengthBar.style.width = width + '%';
            strengthBar.style.backgroundColor = colors[strength - 1] || colors[0];
        });
        
        // Form validation with SweetAlert
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            // Clear previous error highlights
            document.querySelectorAll('.is-invalid').forEach(el => {
                el.classList.remove('is-invalid');
            });
            
            // Validate password match
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                document.getElementById('confirm_password').classList.add('is-invalid');
                
                Swal.fire({
                    icon: 'error',
                    title: 'Password Mismatch',
                    text: 'The passwords you entered do not match',
                    confirmButtonColor: '#3085d6',
                });
                return;
            }
            
            // Validate password length
            if (password.length < 8) {
                e.preventDefault();
                document.getElementById('password').classList.add('is-invalid');
                
                Swal.fire({
                    icon: 'error',
                    title: 'Password Too Short',
                    text: 'Password must be at least 8 characters long',
                    confirmButtonColor: '#3085d6',
                });
                return;
            }
            
            // Show loading indicator for submission
            if (!this.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
                
                Swal.fire({
                    icon: 'error',
                    title: 'Missing Information',
                    text: 'Please fill in all required fields',
                    confirmButtonColor: '#3085d6',
                });
                return;
            }
            
            // If all validations pass, show loading indicator
            Swal.fire({
                title: 'Processing Registration',
                html: 'Please wait while we create your account...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        });
        
        // Show success message if redirected from successful registration
        <?php if (isset($_SESSION['registration_success'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'Registration Successful!',
                text: 'You can now login with your credentials',
                confirmButtonColor: '#3085d6',
            });
            <?php unset($_SESSION['registration_success']); ?>
        <?php endif; ?>
    </script>
</body>
</html>