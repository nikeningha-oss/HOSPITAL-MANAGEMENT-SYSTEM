<?php
session_start();
require 'db.php';

// Authentication - Only admins and doctors can access this page
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['doctor_id'])) {
    header("Location: login.php");
    exit();
}

$is_admin = isset($_SESSION['admin_id']);
$is_doctor = isset($_SESSION['doctor_id']);
$user_id = $is_admin ? $_SESSION['admin_id'] : $_SESSION['doctor_id'];

// Initialize patient data with default values
$patient = [
    'id' => '',
    'name' => '',
    'email' => '',
    'telephone' => '',  // Changed from 'phone' to 'telephone' to match database
    'dob' => '',
    'gender' => '',
    'blood_group' => '',
    'address' => '',
    'city' => '',
    'emergency_contact' => '',
    'allergies' => '',
    'medical_history' => '',
    'photo' => ''
];

// Get patient ID
if (!isset($_GET['id'])) {
    header("Location: " . ($is_admin ? "admin_dashboard.php" : "doctor_dashboard.php"));
    exit();
}

$patient_id = (int)$_GET['id'];

// Fetch patient data with access control
if ($is_doctor) {
    // Doctors can only edit patients they have appointments with
    $stmt = $pdo->prepare("SELECT p.* FROM patients p
                          JOIN appointments a ON p.id = a.patient_id
                          WHERE p.id = ? AND a.doctor_id = ?
                          GROUP BY p.id");
    $stmt->execute([$patient_id, $user_id]);
} else {
    // Admins can edit any patient
    $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
    $stmt->execute([$patient_id]);
}

$patient_data = $stmt->fetch(PDO::FETCH_ASSOC);

if ($patient_data) {
    $patient = array_merge($patient, $patient_data);
}

if (!$patient_data) {
    $_SESSION['error_message'] = $is_doctor 
        ? "Patient not found or you don't have access" 
        : "Patient not found";
    header("Location: " . ($is_admin ? "patient_records.php" : "view_patients.php"));
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Collect and sanitize input
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');  // Changed to match form field name
    $dob = trim($_POST['dob'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $blood_group = trim($_POST['blood_group'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $emergency_contact = trim($_POST['emergency_contact'] ?? '');
    $allergies = trim($_POST['allergies'] ?? '');
    $medical_history = trim($_POST['medical_history'] ?? '');
    
    // Basic validation
    $errors = [];
    if (empty($name)) $errors[] = "Name is required";
    if (empty($email)) $errors[] = "Email is required";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format";
    
    // Validate telephone format if provided
    if (!empty($telephone) && !preg_match('/^[\d\s\-+()]{10,20}$/', $telephone)) {
        $errors[] = "Invalid phone number format";
    }
    
    // Check if email already exists for another patient
    $stmt = $pdo->prepare("SELECT id FROM patients WHERE email = ? AND id != ?");
    $stmt->execute([$email, $patient_id]);
    if ($stmt->fetch()) $errors[] = "Email already exists for another patient";

    // Handle file upload
    $photo = $patient['photo'] ?? '';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/patients/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = $_FILES['photo']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $file_ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
            $new_filename = uniqid('patient_') . '.' . $file_ext;
            
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_dir . $new_filename)) {
                // Delete old photo if it exists
                if (!empty($photo) && file_exists($upload_dir . $photo)) {
                    @unlink($upload_dir . $photo);
                }
                $photo = $new_filename;
            } else {
                $errors[] = "Failed to upload photo";
            }
        } else {
            $errors[] = "Only JPG, PNG, and GIF files are allowed";
        }
    }
    
    // If no errors, update patient record
    if (empty($errors)) {
        $stmt = $pdo->prepare("UPDATE patients SET 
            name = ?, email = ?, telephone = ?, dob = ?, gender = ?, 
            blood_group = ?, address = ?, city = ?, emergency_contact = ?, 
            allergies = ?, medical_history = ?, photo = ?
            WHERE id = ?");
        
        $success = $stmt->execute([
            $name, $email, $telephone, $dob, $gender,
            $blood_group, $address, $city, $emergency_contact,
            $allergies, $medical_history, $photo,
            $patient_id
        ]);
        
        if ($success) {
            $_SESSION['success_message'] = "Patient updated successfully";
            // Refresh patient data
            $stmt = $pdo->prepare("SELECT * FROM patients WHERE id = ?");
            $stmt->execute([$patient_id]);
            $patient = array_merge($patient, $stmt->fetch(PDO::FETCH_ASSOC));
        } else {
            $_SESSION['error_message'] = "Failed to update patient";
        }
    } else {
        $_SESSION['error_message'] = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Patient - MediCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        .patient-avatar-lg {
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
        .is-invalid {
            border-color: #dc3545;
        }
        .invalid-feedback {
            color: #dc3545;
            font-size: 0.875em;
        }
    </style>
</head>
<body>
    <?php include ($is_admin ? 'admin_navbar.php' : 'doctor_navbar.php'); ?>
    
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-user me-2"></i>Edit Patient</h2>
            <a href="<?= $is_admin ? 'patient_records.php' : 'view_patients.php' ?>" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back to Patients
            </a>
        </div>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($_SESSION['error_message']) ?></div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_SESSION['success_message']) ?></div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="post" enctype="multipart/form-data" id="patientForm">
                    <div class="row mb-4">
                        <div class="col-md-3 text-center">
                            <div class="mb-3">
                                <?php if (!empty($patient['photo'])): ?>
                                    <img src="../uploads/patients/<?= htmlspecialchars($patient['photo']) ?>" 
                                         class="patient-avatar-lg mb-2" 
                                         id="patient-photo-preview"
                                         alt="Patient Photo">
                                <?php else: ?>
                                    <div class="patient-avatar-lg bg-light d-flex align-items-center justify-content-center mx-auto mb-2" id="patient-photo-preview">
                                        <i class="fas fa-user fa-3x text-muted"></i>
                                    </div>
                                <?php endif; ?>
                                <button type="button" class="btn btn-primary btn-sm upload-btn">
                                    <i class="fas fa-camera me-2"></i>Change Photo
                                    <input type="file" name="photo" id="patient-photo" accept="image/*">
                                </button>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="name" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" required 
                                           value="<?= htmlspecialchars($patient['name']) ?>">
                                    <div class="invalid-feedback">Please provide a name</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email *</label>
                                    <input type="email" class="form-control" id="email" name="email" required 
                                           value="<?= htmlspecialchars($patient['email']) ?>">
                                    <div class="invalid-feedback">Please provide a valid email</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="telephone" class="form-label">Telephone</label>
                                    <input type="tel" class="form-control" id="telephone" name="telephone" 
                                           value="<?= htmlspecialchars($patient['telephone']) ?>"
                                           pattern="[\d\s\-+()]{10,20}" title="10-20 digit phone number">
                                    <div class="invalid-feedback">Please provide a valid phone number</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="dob" class="form-label">Date of Birth</label>
                                    <input type="date" class="form-control" id="dob" name="dob" 
                                           value="<?= htmlspecialchars($patient['dob']) ?>"
                                           max="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="gender" class="form-label">Gender</label>
                                    <select class="form-select" id="gender" name="gender">
                                        <option value="">Select Gender</option>
                                        <option value="Male" <?= $patient['gender'] === 'Male' ? 'selected' : '' ?>>Male</option>
                                        <option value="Female" <?= $patient['gender'] === 'Female' ? 'selected' : '' ?>>Female</option>
                                        <option value="Other" <?= $patient['gender'] === 'Other' ? 'selected' : '' ?>>Other</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="blood_group" class="form-label">Blood Group</label>
                                    <select class="form-select" id="blood_group" name="blood_group">
                                        <option value="">Select Blood Group</option>
                                        <option value="A+" <?= $patient['blood_group'] === 'A+' ? 'selected' : '' ?>>A+</option>
                                        <option value="A-" <?= $patient['blood_group'] === 'A-' ? 'selected' : '' ?>>A-</option>
                                        <option value="B+" <?= $patient['blood_group'] === 'B+' ? 'selected' : '' ?>>B+</option>
                                        <option value="B-" <?= $patient['blood_group'] === 'B-' ? 'selected' : '' ?>>B-</option>
                                        <option value="AB+" <?= $patient['blood_group'] === 'AB+' ? 'selected' : '' ?>>AB+</option>
                                        <option value="AB-" <?= $patient['blood_group'] === 'AB-' ? 'selected' : '' ?>>AB-</option>
                                        <option value="O+" <?= $patient['blood_group'] === 'O+' ? 'selected' : '' ?>>O+</option>
                                        <option value="O-" <?= $patient['blood_group'] === 'O-' ? 'selected' : '' ?>>O-</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="address" class="form-label">Address</label>
                            <input type="text" class="form-control" id="address" name="address" 
                                   value="<?= htmlspecialchars($patient['address']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="city" class="form-label">City</label>
                            <input type="text" class="form-control" id="city" name="city" 
                                   value="<?= htmlspecialchars($patient['city']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="emergency_contact" class="form-label">Emergency Contact</label>
                            <input type="text" class="form-control" id="emergency_contact" name="emergency_contact" 
                                   value="<?= htmlspecialchars($patient['emergency_contact']) ?>">
                        </div>
                    </div>
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="allergies" class="form-label">Allergies</label>
                            <textarea class="form-control" id="allergies" name="allergies" rows="3"><?= htmlspecialchars($patient['allergies']) ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="medical_history" class="form-label">Medical History</label>
                            <textarea class="form-control" id="medical_history" name="medical_history" rows="3"><?= htmlspecialchars($patient['medical_history']) ?></textarea>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-save me-2"></i>Save Changes
                        </button>
                        <button type="button" class="btn btn-outline-secondary" id="cancelButton">
                            <i class="fas fa-times me-2"></i>Cancel
                        </button>
                        
                        <?php if ($is_admin): ?>
                            <a href="delete_patient.php?id=<?= $patient_id ?>" 
                               class="btn btn-danger float-end" 
                               id="deleteButton">
                                <i class="fas fa-trash me-2"></i>Delete Patient
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Preview uploaded photo
        document.getElementById('patient-photo').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('patient-photo-preview');
                    if (preview.tagName === 'IMG') {
                        preview.src = e.target.result;
                    } else {
                        // If it's the placeholder div, replace it with an image
                        const img = document.createElement('img');
                        img.src = e.target.result;
                        img.className = 'patient-avatar-lg mb-2';
                        img.id = 'patient-photo-preview';
                        img.alt = 'Patient Photo Preview';
                        preview.parentNode.replaceChild(img, preview);
                    }
                }
                reader.readAsDataURL(file);
            }
        });

        // Set max date for date of birth to today
        document.getElementById('dob').max = new Date().toISOString().split('T')[0];

        // Cancel button functionality
        document.getElementById('cancelButton').addEventListener('click', function() {
            const form = document.getElementById('patientForm');
            let hasChanges = false;
            
            // Check if any form fields have been modified
            const inputs = form.querySelectorAll('input, select, textarea');
            inputs.forEach(input => {
                if (input.type !== 'file' && input.value !== input.defaultValue) {
                    hasChanges = true;
                }
            });
            
            if (hasChanges) {
                Swal.fire({
                    title: 'Unsaved Changes',
                    text: 'You have unsaved changes. Are you sure you want to leave?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, leave page',
                    cancelButtonText: 'No, stay here'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = "<?= $is_admin ? 'patient_records.php' : 'view_patients.php' ?>";
                    }
                });
            } else {
                window.location.href = "<?= $is_admin ? 'patient_records.php' : 'view_patients.php' ?>";
            }
        });

        // Delete button confirmation
        <?php if ($is_admin): ?>
        document.getElementById('deleteButton').addEventListener('click', function(e) {
            e.preventDefault();
            const deleteUrl = this.href;
            
            Swal.fire({
                title: 'Delete Patient?',
                text: "This will permanently delete the patient record and all related data!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = deleteUrl;
                }
            });
        });
        <?php endif; ?>

        // Form submission handling
        document.getElementById('patientForm').addEventListener('submit', function(e) {
            // Clear previous invalid states
            document.querySelectorAll('.is-invalid').forEach(el => {
                el.classList.remove('is-invalid');
            });
            
            let isValid = true;
            
            // Validate required fields
            const requiredFields = document.querySelectorAll('[required]');
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('is-invalid');
                    isValid = false;
                }
            });
            
            // Validate email format
            const emailField = document.getElementById('email');
            if (emailField.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailField.value)) {
                emailField.classList.add('is-invalid');
                isValid = false;
            }
            
            // Validate telephone format if provided
            const telephoneField = document.getElementById('telephone');
            if (telephoneField.value && !/^[\d\s\-+()]{10,20}$/.test(telephoneField.value)) {
                telephoneField.classList.add('is-invalid');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                Swal.fire({
                    title: 'Form Errors',
                    text: 'Please correct the highlighted fields',
                    icon: 'error',
                    confirmButtonColor: '#3085d6'
                });
            }
        });
    </script>
</body>
</html>