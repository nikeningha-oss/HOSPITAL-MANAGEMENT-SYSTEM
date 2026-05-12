<?php
session_start();
require 'db.php'; // Including the database connection file

// Initialize variables
$firstName = $lastName = $email = $password = $confirmPassword = "";
$errors = [];

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize and trim input
    $firstName = trim(filter_input(INPUT_POST, "first_name", FILTER_SANITIZE_STRING));
    $lastName = trim(filter_input(INPUT_POST, "last_name", FILTER_SANITIZE_STRING));
    $email = trim(filter_input(INPUT_POST, "email", FILTER_SANITIZE_EMAIL));
    $password = trim($_POST["password"]);
    $confirmPassword = trim($_POST["confirm_password"]);

    // Validate input
    if (empty($firstName)) {
        $errors['first_name'] = "First name is required.";
    } elseif (!preg_match("/^[a-zA-Z ]*$/", $firstName)) {
        $errors['first_name'] = "Only letters and spaces allowed.";
    }

    if (empty($lastName)) {
        $errors['last_name'] = "Last name is required.";
    } elseif (!preg_match("/^[a-zA-Z ]*$/", $lastName)) {
        $errors['last_name'] = "Only letters and spaces allowed.";
    }

    if (empty($email)) {
        $errors['email'] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Invalid email format.";
    }

    if (empty($password)) {
        $errors['password'] = "Password is required.";
    } elseif (strlen($password) < 8) {
        $errors['password'] = "Password must be at least 8 characters.";
    } elseif (!preg_match("/[A-Z]/", $password)) {
        $errors['password'] = "Password must contain at least one uppercase letter.";
    } elseif (!preg_match("/[a-z]/", $password)) {
        $errors['password'] = "Password must contain at least one lowercase letter.";
    } elseif (!preg_match("/[0-9]/", $password)) {
        $errors['password'] = "Password must contain at least one number.";
    } elseif (!preg_match("/[^A-Za-z0-9]/", $password)) {
        $errors['password'] = "Password must contain at least one special character.";
    }

    if (empty($confirmPassword)) {
        $errors['confirm_password'] = "Please confirm your password.";
    } elseif ($password !== $confirmPassword) {
        $errors['confirm_password'] = "Passwords do not match.";
    }

    if (empty($errors)) {
        try {
            // Check if the email already exists using pharmacist_id
            $stmt = $pdo->prepare("SELECT pharmacist_id FROM pharmacists WHERE email = :email");
            $stmt->bindParam(':email', $email);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $errors['email'] = "Email already exists. Please use a different email.";
            } else {
                // Hash the password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Prepare and execute the insert statement
                $stmt = $pdo->prepare("INSERT INTO pharmacists (first_name, last_name, email, password) VALUES (:first_name, :last_name, :email, :password)");
                $stmt->bindParam(':first_name', $firstName);
                $stmt->bindParam(':last_name', $lastName);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':password', $hashed_password);

                if ($stmt->execute()) {
                    // Get the newly created pharmacist_id
                    $pharmacist_id = $pdo->lastInsertId();
                    
                    // Store in session
                    $_SESSION['registration_success'] = true;
                    $_SESSION['registered_email'] = $email;
                    $_SESSION['pharmacist_id'] = $pharmacist_id;
                    
                    // Redirect to pharmacist login page with success message
                    $_SESSION['register_success_message'] = "Registration successful! Please login with your credentials.";
                    header("Location: pharmacist_login.php");
                    exit();
                } else {
                    $errors[] = "Error registering. Please try again.";
                }
            }
        } catch (PDOException $e) {
            error_log("Database error during registration: " . $e->getMessage());
            $errors[] = "Database error. Please try again later.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacist Registration | MediCare</title>
    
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
            background-color: #f5f5f5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-image: linear-gradient(rgba(255,255,255,0.9), rgba(255,255,255,0.9)), url('background.avif');
            background-size: cover;
            background-attachment: fixed;
            background-position: center;
        }
        
        .navbar-brand {
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .registration-container {
            max-width: 600px;
            margin: 50px auto;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            padding: 30px;
        }
        
        .registration-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .registration-header i {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .form-label {
            font-weight: 500;
        }
        
        .required-field::after {
            content: " *";
            color: var(--accent-color);
        }
        
        .btn-register {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-register:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            transform: translateY(-2px);
        }
        
        .password-strength {
            height: 5px;
            margin-top: 5px;
            margin-bottom: 15px;
            background-color: #e9ecef;
            border-radius: 3px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: width 0.3s, background-color 0.3s;
        }
        
        .strength-weak {
            background-color: #dc3545;
            width: 30%;
        }
        
        .strength-medium {
            background-color: #fd7e14;
            width: 60%;
        }
        
        .strength-strong {
            background-color: #28a745;
            width: 100%;
        }
        
        .password-requirements {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .password-requirements ul {
            padding-left: 20px;
            margin-bottom: 0;
        }
        
        .password-requirements li {
            margin-bottom: 3px;
        }
        
        .password-requirements .valid {
            color: #28a745;
        }
        
        .password-requirements .invalid {
            color: #6c757d;
        }
        
        .is-invalid {
            border-color: #dc3545 !important;
        }
        
        .invalid-feedback {
            display: block;
            margin-top: -10px;
            margin-bottom: 15px;
        }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
        }
        
        @media (max-width: 768px) {
            .registration-container {
                margin: 20px auto;
                padding: 20px;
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

    <!-- Registration Form -->
    <div class="registration-container">
        <div class="registration-header">
            <i class="fas fa-user-md"></i>
            <h2>Pharmacist Registration</h2>
            <p class="text-muted">Join our team of healthcare professionals</p>
        </div>
        
        <?php if (!empty($errors) && !isset($errors['first_name']) && !isset($errors['last_name']) && 
                 !isset($errors['email']) && !isset($errors['password']) && !isset($errors['confirm_password'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p class="mb-1"><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="registrationForm" novalidate>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="first_name" class="form-label required-field">First Name</label>
                    <input type="text" name="first_name" id="first_name" class="form-control <?php echo isset($errors['first_name']) ? 'is-invalid' : ''; ?>" 
                           value="<?php echo htmlspecialchars($firstName); ?>" required>
                    <?php if (isset($errors['first_name'])): ?>
                        <div class="invalid-feedback"><?php echo htmlspecialchars($errors['first_name']); ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="col-md-6">
                    <label for="last_name" class="form-label required-field">Last Name</label>
                    <input type="text" name="last_name" id="last_name" class="form-control <?php echo isset($errors['last_name']) ? 'is-invalid' : ''; ?>" 
                           value="<?php echo htmlspecialchars($lastName); ?>" required>
                    <?php if (isset($errors['last_name'])): ?>
                        <div class="invalid-feedback"><?php echo htmlspecialchars($errors['last_name']); ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="col-12">
                    <label for="email" class="form-label required-field">Email Address</label>
                    <input type="email" name="email" id="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>" 
                           value="<?php echo htmlspecialchars($email); ?>" required>
                    <?php if (isset($errors['email'])): ?>
                        <div class="invalid-feedback"><?php echo htmlspecialchars($errors['email']); ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="col-12">
                    <label for="password" class="form-label required-field">Password</label>
                    <div class="input-group">
                        <input type="password" name="password" id="password" class="form-control <?php echo isset($errors['password']) ? 'is-invalid' : ''; ?>" required>
                        <button class="btn btn-outline-secondary toggle-password" type="button">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-strength">
                        <div class="password-strength-bar" id="passwordStrengthBar"></div>
                    </div>
                    <div class="password-requirements">
                        <p>Password must meet the following requirements:</p>
                        <ul>
                            <li class="<?php echo (strlen($password) >= 8) ? 'valid' : 'invalid'; ?>" id="lengthReq">At least 8 characters long</li>
                            <li class="<?php echo preg_match("/[A-Z]/", $password) ? 'valid' : 'invalid'; ?>" id="upperReq">At least one uppercase letter</li>
                            <li class="<?php echo preg_match("/[a-z]/", $password) ? 'valid' : 'invalid'; ?>" id="lowerReq">At least one lowercase letter</li>
                            <li class="<?php echo preg_match("/[0-9]/", $password) ? 'valid' : 'invalid'; ?>" id="numberReq">At least one number</li>
                            <li class="<?php echo preg_match("/[^A-Za-z0-9]/", $password) ? 'valid' : 'invalid'; ?>" id="specialReq">At least one special character</li>
                        </ul>
                    </div>
                    <?php if (isset($errors['password'])): ?>
                        <div class="invalid-feedback d-block"><?php echo htmlspecialchars($errors['password']); ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="col-12">
                    <label for="confirm_password" class="form-label required-field">Confirm Password</label>
                    <div class="input-group">
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control <?php echo isset($errors['confirm_password']) ? 'is-invalid' : ''; ?>" required>
                        <button class="btn btn-outline-secondary toggle-password" type="button">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <?php if (isset($errors['confirm_password'])): ?>
                        <div class="invalid-feedback"><?php echo htmlspecialchars($errors['confirm_password']); ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="termsCheck" required>
                        <label class="form-check-label" for="termsCheck">
                            I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Terms and Conditions</a>
                        </label>
                    </div>
                </div>
                
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-register btn-lg w-100">
                        <i class="fas fa-user-plus me-2"></i> Register
                    </button>
                </div>
                
                <div class="col-12 login-link">
                    <p class="text-muted">Already have an account? <a href="pharmacist_login.php">Login here</a></p>
                </div>
            </div>
        </form>
    </div>

    <!-- Terms and Conditions Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1" aria-labelledby="termsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="termsModalLabel">Terms and Conditions</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h6>1. Acceptance of Terms</h6>
                    <p>By registering as a pharmacist with MediCare, you agree to comply with all applicable laws and regulations governing pharmaceutical practice.</p>
                    
                    <h6>2. Professional Conduct</h6>
                    <p>You agree to maintain the highest standards of professional conduct and to provide accurate information in all prescriptions and patient interactions.</p>
                    
                    <h6>3. Data Privacy</h6>
                    <p>You agree to protect patient confidentiality in accordance with HIPAA and other applicable privacy laws.</p>
                    
                    <h6>4. Account Security</h6>
                    <p>You are responsible for maintaining the confidentiality of your account credentials and for all activities that occur under your account.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">I Understand</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-light py-4 mt-5">
        <div class="container text-center">
            <p class="mb-0">&copy; <?php echo date('Y'); ?> MediCare. All rights reserved.</p>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <script>
        $(document).ready(function() {
            // Password visibility toggle
            $('.toggle-password').click(function() {
                const input = $(this).parent().find('input');
                const icon = $(this).find('i');
                
                if (input.attr('type') === 'password') {
                    input.attr('type', 'text');
                    icon.removeClass('fa-eye').addClass('fa-eye-slash');
                } else {
                    input.attr('type', 'password');
                    icon.removeClass('fa-eye-slash').addClass('fa-eye');
                }
            });
            
            // Password strength indicator
            $('#password').on('input', function() {
                const password = $(this).val();
                const strengthBar = $('#passwordStrengthBar');
                let strength = 0;
                
                // Length requirement
                if (password.length >= 8) {
                    $('#lengthReq').removeClass('invalid').addClass('valid');
                    strength += 1;
                } else {
                    $('#lengthReq').removeClass('valid').addClass('invalid');
                }
                
                // Uppercase requirement
                if (/[A-Z]/.test(password)) {
                    $('#upperReq').removeClass('invalid').addClass('valid');
                    strength += 1;
                } else {
                    $('#upperReq').removeClass('valid').addClass('invalid');
                }
                
                // Lowercase requirement
                if (/[a-z]/.test(password)) {
                    $('#lowerReq').removeClass('invalid').addClass('valid');
                    strength += 1;
                } else {
                    $('#lowerReq').removeClass('valid').addClass('invalid');
                }
                
                // Number requirement
                if (/[0-9]/.test(password)) {
                    $('#numberReq').removeClass('invalid').addClass('valid');
                    strength += 1;
                } else {
                    $('#numberReq').removeClass('valid').addClass('invalid');
                }
                
                // Special character requirement
                if (/[^A-Za-z0-9]/.test(password)) {
                    $('#specialReq').removeClass('invalid').addClass('valid');
                    strength += 1;
                } else {
                    $('#specialReq').removeClass('valid').addClass('invalid');
                }
                
                // Update strength bar
                strengthBar.removeClass();
                strengthBar.addClass('password-strength-bar');
                
                if (password.length === 0) {
                    strengthBar.width('0%');
                } else if (strength <= 2) {
                    strengthBar.addClass('strength-weak');
                } else if (strength <= 4) {
                    strengthBar.addClass('strength-medium');
                } else {
                    strengthBar.addClass('strength-strong');
                }
                
                // Check password match
                checkPasswordMatch();
            });
            
            // Confirm password match check
            $('#confirm_password').on('input', checkPasswordMatch);
            
            function checkPasswordMatch() {
                const password = $('#password').val();
                const confirmPassword = $('#confirm_password').val();
                
                if (confirmPassword.length > 0 && password !== confirmPassword) {
                    $('#confirm_password').addClass('is-invalid');
                } else if (confirmPassword.length > 0) {
                    $('#confirm_password').removeClass('is-invalid');
                }
            }
                        // Show success message if redirected from registration
                        <?php if (isset($_SESSION['register_success_message'])): ?>
                Swal.fire({
                    icon: 'success',
                    title: 'Registration Successful',
                    text: '<?= addslashes($_SESSION['register_success_message']) ?>',
                    confirmButtonColor: '#3498db'
                });
                <?php unset($_SESSION['register_success_message']); ?>
            <?php endif; ?>

            
            // Form validation
            $('#registrationForm').on('submit', function(e) {
                let isValid = true;
                
                // Validate required fields
                $('[required]').each(function() {
                    if ($(this).val().trim() === '') {
                        $(this).addClass('is-invalid');
                        isValid = false;
                    }
                });
                
                // Validate password match
                if ($('#password').val() !== $('#confirm_password').val()) {
                    $('#confirm_password').addClass('is-invalid');
                    isValid = false;
                }
                
                // Validate terms checkbox
                if (!$('#termsCheck').is(':checked')) {
                    $('#termsCheck').addClass('is-invalid');
                    isValid = false;
                } else {
                    $('#termsCheck').removeClass('is-invalid');
                }
                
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
            
            // Focus on first input field
            $('form:first *:input[type!=hidden]:first').focus();
        });
    </script>
</body>
</html>