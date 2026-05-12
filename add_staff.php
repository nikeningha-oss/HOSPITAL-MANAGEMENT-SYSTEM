<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

include 'db.php';

$error_message = '';
$success_message = '';

// Form submission handling
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate and sanitize input
        $required_fields = ['name', 'email', 'phone', 'role', 'department', 'status'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Please fill in all required fields");
            }
        }

        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM staff WHERE email = ?");
        $stmt->execute([$_POST['email']]);
        if ($stmt->rowCount() > 0) {
            throw new Exception("Email already exists in the system");
        }

        // Handle file upload
        $photo_path = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = 'uploads/staff_photos/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (!in_array(strtolower($file_ext), $allowed_ext)) {
                throw new Exception("Only JPG, JPEG, PNG & GIF files are allowed");
            }
            
            $new_filename = uniqid('staff_', true) . '.' . $file_ext;
            $destination = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $destination)) {
                $photo_path = $destination;
            } else {
                throw new Exception("Failed to upload photo");
            }
        }

        // Insert new staff member
        $stmt = $pdo->prepare("
            INSERT INTO staff (
                name, email, phone, role, department, specialization, 
                status, photo_path, hire_date, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW(), NOW())
        ");
        
        $stmt->execute([
            $_POST['name'],
            $_POST['email'],
            $_POST['phone'],
            $_POST['role'],
            $_POST['department'],
            $_POST['specialization'] ?? null,
            $_POST['status'],
            $photo_path
        ]);
        
        $_SESSION['success_message'] = "Staff member added successfully";
        header("Location: staff_management.php");
        exit();
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Staff | MediCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a8cff;
            --secondary-color: #20c997;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .form-section {
            margin-bottom: 2rem;
        }
        
        .section-title {
            color: var(--primary-color);
            border-bottom: 2px solid var(--primary-color);
            padding-bottom: 0.5rem;
            margin-bottom: 1.5rem;
        }
        
        .staff-photo-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #dee2e6;
            display: block;
            margin: 0 auto 1rem;
        }
        
        .photo-upload {
            text-align: center;
            margin-bottom: 1.5rem;
        }
        
        .role-badge {
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 700;
            border-radius: 0.25rem;
            text-transform: capitalize;
        }
        
        .badge-doctor { background-color: #6610f2; color: white; }
        .badge-nurse { background-color: #fd7e14; color: white; }
        .badge-receptionist { background-color: #20c997; color: white; }
        .badge-pharmacist { background-color: #6f42c1; color: white; }
        .badge-admin { background-color: #dc3545; color: white; }
        .badge-technician { background-color: #ffc107; color: black; }
        .badge-therapist { background-color: #17a2b8; color: white; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <h2><i class="fas fa-hospital me-2"></i>MediCare</h2>
        </div>
        <nav class="nav flex-column mt-4">
            <a class="nav-link active" href="admin_dashboard.php">
                <i class="fas fa-tachometer-alt me-3"></i>Dashboard
            </a>
            <a class="nav-link" href="staff_management.php">
                <i class="fas fa-user-nurse me-3"></i>Staff Management
            </a>
            <a class="nav-link" href="appointment_admin.php">
                <i class="fas fa-calendar-check me-3"></i>Appointments
            </a>
            <a class="nav-link" href="patient_record.php">
                <i class="fas fa-file-medical me-3"></i>Patient Records
            </a>
            <a class="nav-link" href="#" onclick="confirmLogout()">
                <i class="fas fa-sign-out-alt me-3"></i>Logout
            </a>
        </nav>
    </div>
    
    
    <div class="main-content" style="margin-left: 280px; padding: 2rem;">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-user-plus me-2"></i>Add New Staff Member</h2>
                <a href="staff_management.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Staff List
                </a>
            </div>
            
            <!-- Display messages -->
            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= $error_message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <!-- Personal Information Section -->
                        <div class="form-section">
                            <h4 class="section-title"><i class="fas fa-user me-2"></i>Personal Information</h4>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="photo-upload">
                                        <img id="photoPreview" src="https://via.placeholder.com/150" class="staff-photo-preview" alt="Staff Photo Preview">
                                        <label for="photo" class="btn btn-sm btn-outline-primary mt-2">
                                            <i class="fas fa-camera me-2"></i>Upload Photo
                                        </label>
                                        <input type="file" id="photo" name="photo" accept="image/*" class="d-none" onchange="previewPhoto(this)">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="name" name="name" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control" id="email" name="email" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="phone" class="form-label">Phone Number <span class="text-danger">*</span></label>
                                        <input type="tel" class="form-control" id="phone" name="phone" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Professional Information Section -->
                        <div class="form-section">
                            <h4 class="section-title"><i class="fas fa-briefcase me-2"></i>Professional Information</h4>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                                        <select class="form-select" id="role" name="role" required>
                                            <option value="">Select Role</option>
                                            <option value="doctor">Doctor</option>
                                            <option value="nurse">Nurse</option>
                                            <option value="receptionist">Receptionist</option>
                                            <option value="pharmacist">Pharmacist</option>
                                            <option value="technician">Technician</option>
                                            <option value="therapist">Therapist</option>
                                            <option value="admin">Administrator</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="department" class="form-label">Department <span class="text-danger">*</span></label>
                                        <select class="form-select" id="department" name="department" required>
                                            <option value="">Select Department</option>
                                            <option value="Cardiology">Cardiology</option>
                                            <option value="Pediatrics">Pediatrics</option>
                                            <option value="Neurology">Neurology</option>
                                            <option value="Orthopedics">Orthopedics</option>
                                            <option value="Emergency">Emergency</option>
                                            <option value="Administration">Administration</option>
                                            <option value="Pharmacy">Pharmacy</option>
                                            <option value="Laboratory">Laboratory</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="specialization" class="form-label">Specialization</label>
                                        <input type="text" class="form-control" id="specialization" name="specialization">
                                        <small class="text-muted">For doctors/nurses only (e.g., Cardiologist, Pediatric Nurse)</small>
                                    </div>
                                    <div class="mb-3">
                                        <label for="status" class="form-label">Employment Status <span class="text-danger">*</span></label>
                                        <select class="form-select" id="status" name="status" required>
                                            <option value="active">Active</option>
                                            <option value="on_leave">On Leave</option>
                                            <option value="probation">Probation</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Login Credentials Section -->
                        <div class="form-section">
                            <h4 class="section-title"><i class="fas fa-key me-2"></i>Login Credentials</h4>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="username" class="form-label">Username</label>
                                        <input type="text" class="form-control" id="username" name="username">
                                        <small class="text-muted">Leave blank to use email as username</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="password" class="form-label">Temporary Password</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="password" name="password" value="<?= bin2hex(random_bytes(4)) ?>">
                                            <button class="btn btn-outline-secondary" type="button" onclick="generatePassword()">
                                                <i class="fas fa-sync-alt"></i> Generate
                                            </button>
                                        </div>
                                        <small class="text-muted">Staff will be required to change this on first login</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                            <button type="reset" class="btn btn-outline-secondary me-md-2">
                                <i class="fas fa-undo me-2"></i>Reset Form
                            </button>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Save Staff Member
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Photo preview functionality
        function previewPhoto(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('photoPreview').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Generate random password
        function generatePassword() {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
            let password = '';
            for (let i = 0; i < 8; i++) {
                password += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            document.getElementById('password').value = password;
        }
        
        // Role-specific field handling
        document.getElementById('role').addEventListener('change', function() {
            const specializationField = document.getElementById('specialization');
            if (this.value === 'doctor' || this.value === 'nurse') {
                specializationField.required = true;
                specializationField.closest('.mb-3').style.display = 'block';
            } else {
                specializationField.required = false;
                specializationField.closest('.mb-3').style.display = 'none';
            }
        });
    </script>
</body>
</html>