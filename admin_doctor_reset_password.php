<?php
session_start();
require 'db.php';

// Check if user is logged in as admin or doctor
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['doctor_id'])) {
    header("Location: login.php");
    exit();
}

// Determine user type and ID
$is_admin = isset($_SESSION['admin_id']);
$user_id = $is_admin ? $_SESSION['admin_id'] : $_SESSION['doctor_id'];
$user_type = $is_admin ? 'admin' : 'doctor';
$table = $is_admin ? 'admins' : 'doctors';

// Initialize variables
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validate inputs
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = "All fields are required";
    } elseif ($new_password !== $confirm_password) {
        $error = "New passwords do not match";
    } elseif (strlen($new_password) < 8) {
        $error = "Password must be at least 8 characters long";
    } else {
        // Verify current password
        $stmt = $pdo->prepare("SELECT password FROM $table WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        if ($user && password_verify($current_password, $user['password'])) {
            // Update password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $update_stmt = $pdo->prepare("UPDATE $table SET password = ? WHERE id = ?");
            
            if ($update_stmt->execute([$hashed_password, $user_id])) {
                $success = "Password updated successfully!";
                // Clear form
                $current_password = $new_password = $confirm_password = '';
            } else {
                $error = "Failed to update password. Please try again.";
            }
        } else {
            $error = "Current password is incorrect";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | MediCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #f8f9fc;
            --accent-color: #1cc88a;
            --dark-color: #5a5c69;
        }
        
        body {
            background-color: #f8f9fc;
            font-family: 'Nunito', sans-serif;
        }
        
        .password-container {
            max-width: 500px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .password-header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .password-header i {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .password-header h2 {
            color: var(--dark-color);
        }
        
        .form-label {
            font-weight: 600;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .password-strength {
            height: 5px;
            background: #e9ecef;
            margin-top: 5px;
            border-radius: 3px;
            overflow: hidden;
        }
        
        .strength-meter {
            height: 100%;
            width: 0;
            transition: width 0.3s, background 0.3s;
        }
        
        .password-requirements {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 5px;
        }
        
        .requirement {
            display: flex;
            align-items: center;
            margin-bottom: 3px;
        }
        
        .requirement i {
            margin-right: 5px;
            font-size: 0.7rem;
        }
        
        .fa-check {
            color: var(--accent-color);
        }
        
        .fa-times {
            color: #dc3545;
        }
    </style>
</head>
<body>
    <?php include ($is_admin ? 'admin_navbar.php' : 'doctor_navbar.php'); ?>
    
    <div class="container">
        <div class="password-container">
            <div class="password-header">
                <i class="fas fa-key"></i>
                <h2>Reset Your Password</h2>
                <p class="text-muted">Please enter your current and new password</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <form method="POST" id="passwordForm">
                <div class="mb-3">
                    <label for="current_password" class="form-label">Current Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                        <button class="btn btn-outline-secondary toggle-password" type="button">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="new_password" class="form-label">New Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="new_password" name="new_password" required>
                        <button class="btn btn-outline-secondary toggle-password" type="button">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-strength">
                        <div class="strength-meter" id="strengthMeter"></div>
                    </div>
                    <div class="password-requirements">
                        <div class="requirement">
                            <i class="fas" id="lengthCheck"></i>
                            <span>At least 8 characters</span>
                        </div>
                        <div class="requirement">
                            <i class="fas" id="numberCheck"></i>
                            <span>Contains a number</span>
                        </div>
                        <div class="requirement">
                            <i class="fas" id="specialCheck"></i>
                            <span>Contains a special character</span>
                        </div>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        <button class="btn btn-outline-secondary toggle-password" type="button">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div id="passwordMatch" class="text-danger small mt-1"></div>
                </div>
                
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save me-2"></i> Update Password
                    </button>
                    <a href="<?= $is_admin ? 'admin_dashboard.php' : 'doctor_dashboard.php' ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Toggle password visibility
        document.querySelectorAll('.toggle-password').forEach(button => {
            button.addEventListener('click', function() {
                const input = this.parentElement.querySelector('input');
                const icon = this.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            });
        });

        // Password strength checker
        const newPassword = document.getElementById('new_password');
        const strengthMeter = document.getElementById('strengthMeter');
        const lengthCheck = document.getElementById('lengthCheck');
        const numberCheck = document.getElementById('numberCheck');
        const specialCheck = document.getElementById('specialCheck');
        const confirmPassword = document.getElementById('confirm_password');
        const passwordMatch = document.getElementById('passwordMatch');
        
        newPassword.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            
            // Check password length
            if (password.length >= 8) {
                strength += 1;
                lengthCheck.className = 'fas fa-check';
            } else {
                lengthCheck.className = 'fas fa-times';
            }
            
            // Check for numbers
            if (/\d/.test(password)) {
                strength += 1;
                numberCheck.className = 'fas fa-check';
            } else {
                numberCheck.className = 'fas fa-times';
            }
            
            // Check for special characters
            if (/[!@#$%^&*(),.?":{}|<>]/.test(password)) {
                strength += 1;
                specialCheck.className = 'fas fa-check';
            } else {
                specialCheck.className = 'fas fa-times';
            }
            
            // Update strength meter
            let width = 0;
            let color = '#dc3545'; // red
            
            if (strength === 1) {
                width = 33;
                color = '#dc3545'; // red
            } else if (strength === 2) {
                width = 66;
                color = '#ffc107'; // yellow
            } else if (strength === 3) {
                width = 100;
                color = '#28a745'; // green
            }
            
            strengthMeter.style.width = width + '%';
            strengthMeter.style.background = color;
        });
        
        // Confirm password match
        confirmPassword.addEventListener('input', function() {
            if (this.value !== newPassword.value) {
                passwordMatch.textContent = 'Passwords do not match';
            } else {
                passwordMatch.textContent = '';
            }
        });
        
        // Form submission validation
        document.getElementById('passwordForm').addEventListener('submit', function(e) {
            if (newPassword.value !== confirmPassword.value) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Passwords do not match!',
                });
            } else if (newPassword.value.length < 8) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Password must be at least 8 characters long!',
                });
            }
        });
    </script>
</body>
</html>