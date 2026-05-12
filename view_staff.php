<?php
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

include 'db.php';

$error_message = '';
$success_message = '';

// Get staff ID from URL
$staff_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch staff details
$staff = [];
try {
    $stmt = $pdo->prepare("
        SELECT s.*, m.name as manager_name 
        FROM staff s
        LEFT JOIN staff m ON s.reporting_to = m.id
        WHERE s.id = ?
    ");
    $stmt->execute([$staff_id]);
    $staff = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$staff) {
        throw new Exception("Staff member not found");
    }
} catch (Exception $e) {
    $error_message = $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate input
        $required_fields = ['name', 'email', 'phone', 'role', 'department', 'status'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Please fill in all required fields");
            }
        }

        // Handle file upload
        $photo_path = $staff['photo_path'] ?? null;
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
                // Delete old photo if it exists
                if ($photo_path && file_exists($photo_path)) {
                    unlink($photo_path);
                }
                $photo_path = $destination;
            } else {
                throw new Exception("Failed to upload photo");
            }
        }

        // Update staff member
        $stmt = $pdo->prepare("
            UPDATE staff SET
                name = ?,
                email = ?,
                phone = ?,
                role = ?,
                department = ?,
                specialization = ?,
                status = ?,
                photo_path = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        
        $stmt->execute([
            $_POST['name'],
            $_POST['email'],
            $_POST['phone'],
            $_POST['role'],
            $_POST['department'],
            $_POST['specialization'] ?? null,
            $_POST['status'],
            $photo_path,
            $staff_id
        ]);
        
        $_SESSION['success_message'] = "Staff member updated successfully";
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
    <title><?= $staff ? 'Edit' : 'View' ?> Staff | MediCare</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #1a8cff;
            --secondary-color: #20c997;
            --sidebar-width: 280px;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            margin-left: var(--sidebar-width);
        }
        
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(180deg, #1a237e, var(--primary-color));
            color: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        
        .main-content {
            padding: 2rem;
        }
        
        .staff-profile-card {
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .staff-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid white;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
        }
        
        .profile-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            padding: 2rem;
            color: white;
            position: relative;
        }
        
        .role-badge {
            padding: 0.5em 1em;
            font-size: 0.9em;
            font-weight: 700;
            border-radius: 50px;
            text-transform: capitalize;
        }
        
        .badge-doctor { background-color: #6610f2; color: white; }
        .badge-nurse { background-color: #fd7e14; color: white; }
        .badge-receptionist { background-color: #20c997; color: white; }
        .badge-pharmacist { background-color: #6f42c1; color: white; }
        .badge-admin { background-color: #dc3545; color: white; }
        
        .status-badge {
            padding: 0.5em 1em;
            font-size: 0.9em;
            font-weight: 700;
            border-radius: 50px;
        }
        
        .bg-active { background-color: #28a745; color: white; }
        .bg-on_leave { background-color: #ffc107; color: black; }
        .bg-suspended { background-color: #dc3545; color: white; }
        
        .section-title {
            color: var(--primary-color);
            border-bottom: 2px solid #eee;
            padding-bottom: 0.5rem;
            margin-bottom: 1.5rem;
        }
        
        .form-control:disabled, .form-control[readonly] {
            background-color: #f8f9fa;
            opacity: 1;
        }
        
        .photo-upload {
            position: relative;
            display: inline-block;
        }
        
        .photo-upload-label {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: var(--primary-color);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        
        .photo-upload-label:hover {
            background: #0d6efd;
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <div class="sidebar-brand text-white p-3 text-center">
            <h2><i class="fas fa-hospital me-2"></i>MediCare</h2>
        </div>
        <nav class="nav flex-column mt-4">
            <a class="nav-link text-white" href="admin_dashboard.php">
                <i class="fas fa-tachometer-alt me-3"></i>Dashboard
            </a>
            <a class="nav-link text-white" href="staff_management.php">
                <i class="fas fa-user-nurse me-3"></i>Staff Management
            </a>
            <a class="nav-link text-white" href="appointment_admin.php">
                <i class="fas fa-calendar-check me-3"></i>Appointments
            </a>
            <a class="nav-link text-white" href="patient_records.php">
                <i class="fas fa-file-medical me-3"></i>Patient Records
            </a>
            <a class="nav-link text-white" href="#" onclick="confirmLogout()">
                <i class="fas fa-sign-out-alt me-3"></i>Logout
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>
                    <i class="fas fa-user-edit me-2"></i>
                    <?= $staff ? 'Edit Staff Member' : 'View Staff Member' ?>
                </h2>
                <a href="staff_management.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Staff List
                </a>
            </div>
            
            <!-- Display messages -->
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= $_SESSION['success_message'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= $error_message ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($staff): ?>
            <div class="card staff-profile-card mb-4">
                <div class="profile-header text-center">
                    <div class="photo-upload d-inline-block position-relative">
                        <?php if (!empty($staff['photo_path'])): ?>
                            <img src="<?= htmlspecialchars($staff['photo_path']) ?>" class="staff-photo mb-3" alt="Staff Photo">
                        <?php else: ?>
                            <div class="staff-photo mb-3 bg-light d-flex align-items-center justify-content-center">
                                <i class="fas fa-user text-white fa-4x"></i>
                            </div>
                        <?php endif; ?>
                        <?php if ($_SERVER['REQUEST_METHOD'] !== 'POST'): ?>
                        <label for="photo" class="photo-upload-label" title="Change photo">
                            <i class="fas fa-camera"></i>
                            <input type="file" id="photo" name="photo" accept="image/*" class="d-none">
                        </label>
                        <?php endif; ?>
                    </div>
                    <h3><?= htmlspecialchars($staff['name']) ?></h3>
                    <span class="role-badge badge-<?= $staff['role'] ?> mt-2 d-inline-block">
                        <?= ucfirst($staff['role']) ?>
                    </span>
                    <span class="status-badge bg-<?= $staff['status'] ?> mt-2 d-inline-block ms-2">
                        <?= ucfirst(str_replace('_', ' ', $staff['status'])) ?>
                    </span>
                </div>
                
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <!-- Personal Information -->
                            <div class="col-md-6">
                                <h4 class="section-title">
                                    <i class="fas fa-user me-2"></i>Personal Information
                                </h4>
                                
                                <div class="mb-3">
                                    <label for="name" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?= htmlspecialchars($staff['name']) ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?= htmlspecialchars($staff['email']) ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?= htmlspecialchars($staff['phone']) ?>" required>
                                </div>
                            </div>
                            
                            <!-- Professional Information -->
                            <div class="col-md-6">
                                <h4 class="section-title">
                                    <i class="fas fa-briefcase me-2"></i>Professional Information
                                </h4>
                                
                                <div class="mb-3">
                                    <label for="role" class="form-label">Role</label>
                                    <select class="form-select" id="role" name="role" required>
                                        <option value="doctor" <?= $staff['role'] === 'doctor' ? 'selected' : '' ?>>Doctor</option>
                                        <option value="nurse" <?= $staff['role'] === 'nurse' ? 'selected' : '' ?>>Nurse</option>
                                        <option value="receptionist" <?= $staff['role'] === 'receptionist' ? 'selected' : '' ?>>Receptionist</option>
                                        <option value="pharmacist" <?= $staff['role'] === 'pharmacist' ? 'selected' : '' ?>>Pharmacist</option>
                                        <option value="admin" <?= $staff['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="department" class="form-label">Department</label>
                                    <select class="form-select" id="department" name="department" required>
                                        <option value="Cardiology" <?= $staff['department'] === 'Cardiology' ? 'selected' : '' ?>>Cardiology</option>
                                        <option value="Pediatrics" <?= $staff['department'] === 'Pediatrics' ? 'selected' : '' ?>>Pediatrics</option>
                                        <option value="Neurology" <?= $staff['department'] === 'Neurology' ? 'selected' : '' ?>>Neurology</option>
                                        <option value="Orthopedics" <?= $staff['department'] === 'Orthopedics' ? 'selected' : '' ?>>Orthopedics</option>
                                        <option value="Emergency" <?= $staff['department'] === 'Emergency' ? 'selected' : '' ?>>Emergency</option>
                                        <option value="Administration" <?= $staff['department'] === 'Administration' ? 'selected' : '' ?>>Administration</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="specialization" class="form-label">Specialization</label>
                                    <input type="text" class="form-control" id="specialization" name="specialization" 
                                           value="<?= htmlspecialchars($staff['specialization'] ?? '') ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="active" <?= $staff['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                        <option value="on_leave" <?= $staff['status'] === 'on_leave' ? 'selected' : '' ?>>On Leave</option>
                                        <option value="suspended" <?= $staff['status'] === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-end mt-4">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-save me-2"></i>Save Changes
                            </button>
                            <a href="staff_management.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            <?php else: ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i>Staff member not found
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Photo preview functionality
        document.getElementById('photo').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    document.querySelector('.staff-photo').src = event.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
        
        // Confirm before leaving page with unsaved changes
        let formChanged = false;
        const form = document.querySelector('form');
        const inputs = form.querySelectorAll('input, select, textarea');
        
        inputs.forEach(input => {
            input.addEventListener('input', () => formChanged = true);
        });
        
        window.addEventListener('beforeunload', (e) => {
            if (formChanged) {
                e.preventDefault();
                e.returnValue = 'You have unsaved changes. Are you sure you want to leave?';
            }
        });
        
        form.addEventListener('submit', () => formChanged = false);
    </script>
</body>
</html>