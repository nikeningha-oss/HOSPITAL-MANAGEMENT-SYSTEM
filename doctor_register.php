<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['doctor_id'])) {
    header("Location: doctor_dashboard.php");
    exit();
}

require 'db.php'; // Database connection with PDO

$errors = [];
$form_data = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'specialization' => ''
];

// Specializations list
$specializations = [
    'Cardiology',
    'Dermatology',
    'Endocrinology',
    'Gastroenterology',
    'Neurology',
    'Oncology',
    'Pediatrics',
    'Psychiatry',
    'Radiology',
    'Surgery'
];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize and validate inputs
    $form_data['name'] = trim($_POST['name']);
    $form_data['email'] = trim($_POST['email']);
    $form_data['phone'] = trim($_POST['phone']);
    $form_data['specialization'] = trim($_POST['specialization']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($form_data['name'])) {
        $errors['name'] = "Name is required";
    }

    if (empty($form_data['email'])) {
        $errors['email'] = "Email is required";
    } elseif (!filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Invalid email format";
    }

    if (empty($password)) {
        $errors['password'] = "Password is required";
    } elseif (strlen($password) < 8) {
        $errors['password'] = "Password must be at least 8 characters";
    }

    if ($password !== $confirm_password) {
        $errors['confirm_password'] = "Passwords do not match";
    }

    if (empty($form_data['phone'])) {
        $errors['phone'] = "Phone number is required";
    }

    if (empty($form_data['specialization'])) {
        $errors['specialization'] = "Specialization is required";
    }

    // Check if email exists only if no other errors
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM doctors WHERE email = ?");
            $stmt->execute([$form_data['email']]);
            
            if ($stmt->rowCount() > 0) {
                $errors['email'] = "Email already registered";
            }
        } catch (PDOException $e) {
            $errors['database'] = "Database error: " . $e->getMessage();
        }
    }

    // If no errors, proceed with registration
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO doctors (name, email, password, phone, specialization, registration_date) 
                                 VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([
                $form_data['name'],
                $form_data['email'],
                $hashed_password,
                $form_data['phone'],
                $form_data['specialization']
            ]);
            
            $_SESSION['doctor_id'] = $pdo->lastInsertId();
            $_SESSION['doctor_name'] = $form_data['name'];
            $_SESSION['role'] = 'doctor';
            
            // Send welcome email (would need actual mail server setup)
            // $this->sendWelcomeEmail($form_data['email'], $form_data['name']);
            
            header("Location: doctor_dashboard.php");
            exit();
        } catch (PDOException $e) {
            $errors['database'] = "Registration failed: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Registration | MediCare</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --accent-color: #e74c3c;
            --light-bg: #f8f9fa;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-bg);
            background-image: url('background.avif');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }
        
        .registration-container {
            max-width: 600px;
            margin: 80px auto;
            padding: 30px;
            background-color: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        .registration-header {
            color: var(--secondary-color);
            margin-bottom: 30px;
            text-align: center;
            position: relative;
            padding-bottom: 15px;
        }
        
        .registration-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 25%;
            width: 50%;
            height: 3px;
            background-color: var(--primary-color);
            border-radius: 3px;
        }
        
        .form-label {
            font-weight: 500;
            color: var(--secondary-color);
        }
        
        .form-control {
            padding: 12px 15px;
            border-radius: 8px;
            border: 1px solid #ced4da;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(52, 152, 219, 0.25);
        }
        
        .btn-register {
            background-color: var(--primary-color);
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
            width: 100%;
        }
        
        .btn-register:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
        }
        
        .password-strength {
            height: 5px;
            margin-top: 5px;
            background-color: #e9ecef;
            border-radius: 3px;
            overflow: hidden;
        }
        
        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: width 0.3s ease;
        }
        
        .is-invalid {
            border-color: var(--accent-color);
        }
        
        .invalid-feedback {
            color: var(--accent-color);
        }
        
        .specialization-select {
            position: relative;
        }
        
        .specialization-select::after {
            content: '\f078';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            pointer-events: none;
            color: #6c757d;
        }
        
        @media (max-width: 768px) {
            .registration-container {
                margin: 40px 15px;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark" style="background-color: var(--secondary-color);">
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
                        <a class="nav-link" href="index.php"><i class="fas fa-home me-1"></i> Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.php"><i class="fas fa-info-circle me-1"></i> About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="services.php"><i class="fas fa-procedures me-1"></i> Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php"><i class="fas fa-envelope me-1"></i> Contact</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt me-1"></i> Login</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Registration Form -->
    <div class="registration-container">
        <h2 class="registration-header">
            <i class="fas fa-user-md me-2"></i>Doctor Registration
        </h2>
        
        <?php if (!empty($errors['database'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= htmlspecialchars($errors['database']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" novalidate>
            <div class="mb-4">
                <label for="name" class="form-label">
                    <i class="fas fa-user me-2"></i>Full Name
                </label>
                <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" 
                       id="name" name="name" value="<?= htmlspecialchars($form_data['name']) ?>" required>
                <?php if (isset($errors['name'])): ?>
                    <div class="invalid-feedback"><?= htmlspecialchars($errors['name']) ?></div>
                <?php endif; ?>
            </div>
            
            <div class="mb-4">
                <label for="email" class="form-label">
                    <i class="fas fa-envelope me-2"></i>Email Address
                </label>
                <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" 
                       id="email" name="email" value="<?= htmlspecialchars($form_data['email']) ?>" required>
                <?php if (isset($errors['email'])): ?>
                    <div class="invalid-feedback"><?= htmlspecialchars($errors['email']) ?></div>
                <?php endif; ?>
            </div>
            
            <div class="mb-4">
                <label for="password" class="form-label">
                    <i class="fas fa-lock me-2"></i>Password
                </label>
                <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" 
                       id="password" name="password" required>
                <div class="password-strength mt-2">
                    <div class="password-strength-bar" id="passwordStrengthBar"></div>
                </div>
                <?php if (isset($errors['password'])): ?>
                    <div class="invalid-feedback"><?= htmlspecialchars($errors['password']) ?></div>
                <?php else: ?>
                    <small class="text-muted">Minimum 8 characters</small>
                <?php endif; ?>
            </div>
            
            <div class="mb-4">
                <label for="confirm_password" class="form-label">
                    <i class="fas fa-lock me-2"></i>Confirm Password
                </label>
                <input type="password" class="form-control <?= isset($errors['confirm_password']) ? 'is-invalid' : '' ?>" 
                       id="confirm_password" name="confirm_password" required>
                <?php if (isset($errors['confirm_password'])): ?>
                    <div class="invalid-feedback"><?= htmlspecialchars($errors['confirm_password']) ?></div>
                <?php endif; ?>
            </div>
            
            <div class="mb-4">
                <label for="phone" class="form-label">
                    <i class="fas fa-phone me-2"></i>Phone Number
                </label>
                <input type="tel" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" 
                       id="phone" name="phone" value="<?= htmlspecialchars($form_data['phone']) ?>" required>
                <?php if (isset($errors['phone'])): ?>
                    <div class="invalid-feedback"><?= htmlspecialchars($errors['phone']) ?></div>
                <?php endif; ?>
            </div>
            
            <div class="mb-4 specialization-select">
                <label for="specialization" class="form-label">
                    <i class="fas fa-stethoscope me-2"></i>Specialization
                </label>
                <select class="form-select <?= isset($errors['specialization']) ? 'is-invalid' : '' ?>" 
                        id="specialization" name="specialization" required>
                    <option value="">Select your specialization</option>
                    <?php foreach ($specializations as $spec): ?>
                        <option value="<?= htmlspecialchars($spec) ?>" 
                            <?= ($form_data['specialization'] === $spec) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($spec) ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="Other">Other (please specify)</option>
                </select>
                <input type="text" class="form-control mt-2 d-none" id="otherSpecialization" 
                       name="other_specialization" placeholder="Enter your specialization">
                <?php if (isset($errors['specialization'])): ?>
                    <div class="invalid-feedback"><?= htmlspecialchars($errors['specialization']) ?></div>
                <?php endif; ?>
            </div>
            
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                <label class="form-check-label" for="terms">
                    I agree to the <a href="terms.php" target="_blank">Terms of Service</a> and 
                    <a href="privacy.php" target="_blank">Privacy Policy</a>
                </label>
            </div>
            
            <button type="submit" class="btn btn-register mb-3">
                <i class="fas fa-user-plus me-2"></i>Register
            </button>
            
            <div class="text-center mt-3">
                <p>Already have an account? <a href="login.php">Login here</a></p>
            </div>
        </form>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Password strength indicator
            $('#password').on('input', function() {
                const password = $(this).val();
                let strength = 0;
                
                if (password.length >= 8) strength += 1;
                if (password.match(/[A-Z]/)) strength += 1;
                if (password.match(/[0-9]/)) strength += 1;
                if (password.match(/[^A-Za-z0-9]/)) strength += 1;
                
                const strengthPercent = strength * 25;
                const $bar = $('#passwordStrengthBar');
                
                $bar.css('width', strengthPercent + '%');
                
                if (strength <= 1) {
                    $bar.css('background-color', '#dc3545'); // Red
                } else if (strength <= 2) {
                    $bar.css('background-color', '#fd7e14'); // Orange
                } else if (strength <= 3) {
                    $bar.css('background-color', '#ffc107'); // Yellow
                } else {
                    $bar.css('background-color', '#28a745'); // Green
                }
            });
            
            // Show other specialization field if "Other" is selected
            $('#specialization').change(function() {
                if ($(this).val() === 'Other') {
                    $('#otherSpecialization').removeClass('d-none').prop('required', true);
                } else {
                    $('#otherSpecialization').addClass('d-none').prop('required', false);
                }
            });
            
            // Initialize phone input mask
            $('#phone').on('input', function() {
                $(this).val($(this).val().replace(/[^0-9+]/g, ''));
            });
            
            // Focus on first field
            $('#name').focus();
        });
    </script>
</body>
</html>