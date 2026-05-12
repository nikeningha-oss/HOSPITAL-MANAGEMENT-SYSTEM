<?php
session_start();
require 'db.php';

// Authentication - Only admins can access this page
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Determine if we're adding or editing
$is_edit = isset($_GET['id']);
$doctor_id = $is_edit ? $_GET['id'] : null;

// Initialize doctor data with all possible fields
$doctor = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'specialization' => '',
    'qualifications' => '',
    'bio' => '',
    'photo' => '',
    'status' => 'active'
];

// Fetch doctor data if editing
if ($is_edit) {
    $stmt = $pdo->prepare("SELECT * FROM doctors WHERE id = ?");
    $stmt->execute([$doctor_id]);
    $doctor = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$doctor) {
        $_SESSION['error_message'] = "Doctor not found";
        header("Location: doctors.php");
        exit();
    }
    
    // Ensure all fields are set
    $doctor = array_merge([
        'qualifications' => '',
        'bio' => '',
        'photo' => '',
        'status' => 'active'
    ], $doctor);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize input
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $specialization = trim($_POST['specialization']);
    $qualifications = trim($_POST['qualifications'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $status = $_POST['status'] ?? 'active';
    
    // Basic validation
    $errors = [];
    if (empty($name)) $errors[] = "Name is required";
    if (empty($email)) $errors[] = "Email is required";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
    
    // Check if email already exists (for new doctors or when email changes)
    $stmt = $pdo->prepare("SELECT id FROM doctors WHERE email = ? AND id != ?");
    $stmt->execute([$email, $doctor_id ?: 0]);
    if ($stmt->fetch()) $errors[] = "Email already exists";
    
    // Handle file upload
    $photo = $doctor['photo'] ?? '';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/doctors/';
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = $_FILES['photo']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $file_ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $new_filename = uniqid('doctor_') . '.' . $file_ext;
            
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $new_filename)) {
                // Delete old photo if it exists
                if (!empty($photo) && file_exists($upload_dir . $photo)) {
                    unlink($upload_dir . $photo);
                }
                $photo = $new_filename;
            } else {
                $errors[] = "Failed to upload photo";
            }
        } else {
            $errors[] = "Only JPG, PNG, and GIF files are allowed";
        }
    }
    
    // If no errors, save to database
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            if ($is_edit) {
                // Update existing doctor
                $stmt = $pdo->prepare("UPDATE doctors SET 
                    name = ?, email = ?, phone = ?, specialization = ?, 
                    qualifications = ?, bio = ?, status = ?, photo = ?
                    WHERE id = ?");
                $stmt->execute([
                    $name, $email, $phone, $specialization,
                    $qualifications, $bio, $status, $photo,
                    $doctor_id
                ]);
                $message = "Doctor updated successfully";
            } else {
                // Create new doctor
                $temp_password = bin2hex(random_bytes(8));
                $hashed_password = password_hash($temp_password, PASSWORD_DEFAULT);
                
                $stmt = $pdo->prepare("INSERT INTO doctors 
                    (name, email, phone, specialization, qualifications, bio, status, photo, password)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $name, $email, $phone, $specialization,
                    $qualifications, $bio, $status, $photo,
                    $hashed_password
                ]);
                $doctor_id = $pdo->lastInsertId();
                $message = "Doctor added successfully. Temporary password: $temp_password";
            }
            
            $pdo->commit();
            
            // Set success message and redirect
            $_SESSION['success_message'] = $message;
            $_SESSION['success_type'] = $is_edit ? 'update' : 'create';
            header("Location: edit_doctor.php?id=$doctor_id");
            exit();
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['error_message'] = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_edit ? 'Edit' : 'Add' ?> Doctor - MediCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .doctor-avatar-lg {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .upload-btn {
            position: relative;
            overflow: hidden;
        }
        .upload-btn input[type="file"] {
            position: absolute;
            top: 0;
            right: 0;
            min-width: 100%;
            min-height: 100%;
            font-size: 100px;
            text-align: right;
            filter: alpha(opacity=0);
            opacity: 0;
            outline: none;
            background: white;
            cursor: inherit;
            display: block;
        }
        .form-section {
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }
    </style>
</head>
<body>
    <?php include 'admin_navbar.php'; ?>
    
    <div class="container py-4">
        <!-- Hidden div to store success message for JavaScript -->
        <div id="successData" 
             data-message="<?= isset($_SESSION['success_message']) ? htmlspecialchars($_SESSION['success_message']) : '' ?>"
             data-type="<?= isset($_SESSION['success_type']) ? htmlspecialchars($_SESSION['success_type']) : '' ?>">
        </div>
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-user-md me-2"></i><?= $is_edit ? 'Edit Doctor' : 'Add New Doctor' ?></h2>
            <a href="doctor_management.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Doctors
            </a>
        </div>

        <!-- Display error messages -->
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= $_SESSION['error_message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="post" enctype="multipart/form-data" id="doctorForm">
                    <div class="form-section">
                        <h5 class="mb-3"><i class="fas fa-id-card me-2"></i>Basic Information</h5>
                        <div class="row mb-4">
                            <div class="col-md-3 text-center">
                                <div class="mb-3">
                                    <?php if (!empty($doctor['photo'])): ?>
                                        <img src="../uploads/doctors/<?= htmlspecialchars($doctor['photo']) ?>" class="doctor-avatar-lg mb-2" id="doctor-photo-preview">
                                    <?php else: ?>
                                        <div class="doctor-avatar-lg bg-light d-flex align-items-center justify-content-center mx-auto mb-2" id="doctor-photo-preview">
                                            <i class="fas fa-user-md fa-3x text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-primary btn-sm upload-btn">
                                        <i class="fas fa-camera me-2"></i>Change Photo
                                        <input type="file" name="photo" id="doctor-photo" accept="image/*">
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-9">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="name" class="form-label">Full Name *</label>
                                        <input type="text" class="form-control" id="name" name="name" required 
                                               value="<?= htmlspecialchars($doctor['name']) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="email" class="form-label">Email *</label>
                                        <input type="email" class="form-control" id="email" name="email" required 
                                               value="<?= htmlspecialchars($doctor['email']) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="phone" class="form-label">Phone</label>
                                        <input type="tel" class="form-control" id="phone" name="phone" 
                                               value="<?= htmlspecialchars($doctor['phone']) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="specialization" class="form-label">Specialization</label>
                                        <input type="text" class="form-control" id="specialization" name="specialization" 
                                               value="<?= htmlspecialchars($doctor['specialization']) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="status" class="form-label">Status</label>
                                        <select class="form-select" id="status" name="status">
                                            <option value="active" <?= ($doctor['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                                            <option value="inactive" <?= ($doctor['status'] ?? 'active') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h5 class="mb-3"><i class="fas fa-graduation-cap me-2"></i>Professional Details</h5>
                        <div class="row g-3">
                            <div class="col-md-12">
                                <label for="qualifications" class="form-label">Qualifications</label>
                                <textarea class="form-control" id="qualifications" name="qualifications" rows="3"><?= htmlspecialchars($doctor['qualifications']) ?></textarea>
                            </div>
                            <div class="col-md-12">
                                <label for="bio" class="form-label">Bio/Description</label>
                                <textarea class="form-control" id="bio" name="bio" rows="4"><?= htmlspecialchars($doctor['bio']) ?></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-save me-2"></i>Save Changes
                        </button>
                        <a href="doctors.php" class="btn btn-outline-secondary">Cancel</a>
                        
                        <?php if ($is_edit): ?>
                            <button type="button" class="btn btn-warning ms-2" data-bs-toggle="modal" data-bs-target="#resetPasswordModal">
                                <i class="fas fa-key me-2"></i>Reset Password
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <?php if ($is_edit): ?>
    <div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="resetPasswordModalLabel">Reset Doctor Password</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="resetPasswordForm" action="admin_doctor_reset_password.php" method="post">
                        <input type="hidden" name="doctor_id" value="<?= $doctor_id ?>">
                        <div class="mb-3">
                            <label for="newPassword" class="form-label">New Password</label>
                            <input type="password" class="form-control" id="newPassword" name="new_password" required>
                        </div>
                        <div class="mb-3">
                            <label for="confirmPassword" class="form-label">Confirm Password</label>
                            <input type="password" class="form-control" id="confirmPassword" name="confirm_password" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" form="resetPasswordForm" class="btn btn-primary">Reset Password</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Preview uploaded photo
        document.getElementById('doctor-photo').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('doctor-photo-preview');
                    if (preview.tagName === 'IMG') {
                        preview.src = e.target.result;
                    } else {
                        // If it's the placeholder div, replace it with an image
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.className = 'doctor-avatar-lg mb-2';
                        img.id = 'doctor-photo-preview';
                        preview.parentNode.replaceChild(img, preview);
                    }
                }
                reader.readAsDataURL(file);
            }
        });

        // Show success message if exists
        document.addEventListener('DOMContentLoaded', function() {
            const successData = document.getElementById('successData');
            const message = successData.dataset.message;
            const type = successData.dataset.type;
            
            if (message) {
                let title = type === 'create' ? 'Doctor Created!' : 'Doctor Updated!';
                let icon = 'success';
                
                Swal.fire({
                    title: title,
                    text: message,
                    icon: icon,
                    confirmButtonColor: '#4e73df',
                });
                
                // Clear the success data
                successData.dataset.message = '';
                successData.dataset.type = '';
            }
        });

        // Form submission handling
        document.getElementById('doctorForm').addEventListener('submit', function(e) {
            // You can add additional client-side validation here if needed
            // For example, check if required fields are filled
            
            // If everything is valid, the form will submit normally
            // The server-side validation will handle the rest
        });

        // Password reset form validation
        if (document.getElementById('resetPasswordForm')) {
            document.getElementById('resetPasswordForm').addEventListener('submit', function(e) {
                const newPassword = document.getElementById('newPassword').value;
                const confirmPassword = document.getElementById('confirmPassword').value;
                
                if (newPassword !== confirmPassword) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Passwords do not match!',
                    });
                } else if (newPassword.length < 8) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Password must be at least 8 characters long!',
                    });
                }
            });
        }
    </script>
</body>
</html>