<?php
session_start();

// Function to generate patient code
function generatePatientCode() {
    $prefix = "PAT";
    $randomNum = rand(1000, 9999);
    return $prefix . $randomNum;
}

$patient_code = generatePatientCode();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Registration | MediCare</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    
    <style>
        :root {
            --primary-color: #1a8cff;
            --secondary-color: #20c997;
            --dark-color: #343a40;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            background-image: url('background.avif');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            background-blend-mode: overlay;
            background-color: rgba(248, 249, 250, 0.9);
        }
        
        .registration-container {
            max-width: 700px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .registration-header {
            color: var(--primary-color);
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--primary-color);
        }
        
        .form-label {
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .required-field::after {
            content: " *";
            color: #dc3545;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border: none;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            background-color: #0d6efd;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(26, 140, 255, 0.3);
        }
        
        .btn-secondary {
            background-color: #6c757d;
            border: none;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-secondary:hover {
            background-color: #5c636a;
            transform: translateY(-2px);
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            padding: 10px 15px;
            border: 1px solid #ced4da;
            transition: all 0.3s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(26, 140, 255, 0.25);
        }
        
        .patient-code {
            background-color: #f8f9fa;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .section-title {
            color: var(--primary-color);
            margin: 1.5rem 0 1rem;
            font-size: 1.2rem;
            font-weight: 600;
        }
        
        .form-note {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 0.25rem;
        }
        
        @media (max-width: 768px) {
            .registration-container {
                margin: 1rem;
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="registration-container">
        <h2 class="registration-header">
            <i class="fas fa-user-plus me-2"></i>Patient Registration
        </h2>
        
        <form action="register.php" method="POST" id="registrationForm" novalidate>
            <!-- Patient Information Section -->
            <h5 class="section-title">
                <i class="fas fa-id-card me-2"></i>Patient Information
            </h5>
            
            <div class="row mb-4">
                <div class="col-md-6 mb-3">
                    <label for="patientCode" class="form-label">Patient Code</label>
                    <input type="text" class="form-control patient-code" id="patientCode" 
                           name="patient_code" value="<?php echo htmlspecialchars($patient_code); ?>" readonly>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="fullName" class="form-label required-field">Full Name</label>
                    <input type="text" class="form-control" id="fullName" name="full_name" required>
                </div>
            </div>
            
            <div class="row mb-4">
                <div class="col-md-6 mb-3">
                    <label for="dob" class="form-label required-field">Date of Birth</label>
                    <input type="date" class="form-control" id="dob" name="dob" required>
                    <div class="form-note">Format: MM/DD/YYYY</div>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="gender" class="form-label required-field">Gender</label>
                    <select class="form-select" id="gender" name="gender" required>
                        <option value="" selected disabled>Select Gender</option>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="other">Other</option>
                        <option value="prefer-not-to-say">Prefer not to say</option>
                    </select>
                </div>
            </div>
            
            <div class="mb-4">
                <label for="address" class="form-label required-field">Address</label>
                <textarea class="form-control" id="address" name="address" rows="3" required></textarea>
            </div>
            
            <!-- Contact Information Section -->
            <h5 class="section-title">
                <i class="fas fa-address-book me-2"></i>Contact Information
            </h5>
            
            <div class="row mb-4">
                <div class="col-md-6 mb-3">
                    <label for="username" class="form-label required-field">Username</label>
                    <input type="text" class="form-control" id="username" name="username" required>
                    <div class="form-note">Minimum 6 characters</div>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="email" class="form-label required-field">Email</label>
                    <input type="email" class="form-control" id="email" name="email" required>
                </div>
            </div>
            
            <div class="row mb-4">
                <div class="col-md-6 mb-3">
                    <label for="telephone" class="form-label required-field">Telephone Number</label>
                    <input type="tel" class="form-control" id="telephone" name="telephone" required>
                    <div class="form-note">Format: 123-456-7890</div>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="password" class="form-label required-field">Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="password" name="password" required>
                        <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="form-note">Minimum 8 characters with numbers</div>
                </div>
            </div>
            
            <!-- Emergency Contact Section -->
            <h5 class="section-title">
                <i class="fas fa-exclamation-triangle me-2"></i>Emergency Contact
            </h5>
            
            <div class="row mb-4">
                <div class="col-md-6 mb-3">
                    <label for="emergencyContactName" class="form-label required-field">Emergency Contact Name</label>
                    <input type="text" class="form-control" id="emergencyContactName" name="emergency_contact_name" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="emergencyContactNumber" class="form-label required-field">Emergency Contact Number</label>
                    <input type="tel" class="form-control" id="emergencyContactNumber" name="emergency_contact_number" required>
                </div>
            </div>
            
            <!-- Medical Information Section -->
            <h5 class="section-title">
                <i class="fas fa-heartbeat me-2"></i>Medical Information
            </h5>
            
            <div class="row mb-4">
                <div class="col-md-6 mb-3">
                    <label for="bloodType" class="form-label">Blood Type</label>
                    <select class="form-select" id="bloodType" name="blood_type">
                        <option value="" selected disabled>Select Blood Type</option>
                        <option value="A+">A+</option>
                        <option value="A-">A-</option>
                        <option value="B+">B+</option>
                        <option value="B-">B-</option>
                        <option value="AB+">AB+</option>
                        <option value="AB-">AB-</option>
                        <option value="O+">O+</option>
                        <option value="O-">O-</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="allergies" class="form-label">Allergies</label>
                    <input type="text" class="form-control" id="allergies" name="allergies">
                    <div class="form-note">Separate multiple allergies with commas</div>
                </div>
            </div>
            
            <div class="mb-4">
                <label for="medicalHistory" class="form-label">Medical History</label>
                <textarea class="form-control" id="medicalHistory" name="medical_history" rows="3"></textarea>
                <div class="form-note">Any past surgeries, chronic conditions, etc.</div>
            </div>
            
            <!-- Form Actions -->
            <div class="d-grid gap-3">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-user-plus me-2"></i>Register Patient
                </button>
                <a href="receptionist_Dashboard.php" class="btn btn-secondary btn-lg">
                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                </a>
            </div>
        </form>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });
        
        // Form validation
        document.getElementById('registrationForm').addEventListener('submit', function(event) {
            let isValid = true;
            
            // Validate required fields
            const requiredFields = this.querySelectorAll('[required]');
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('is-invalid');
                    isValid = false;
                } else {
                    field.classList.remove('is-invalid');
                }
            });
            
            // Validate email format
            const emailField = document.getElementById('email');
            if (emailField.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailField.value)) {
                emailField.classList.add('is-invalid');
                isValid = false;
            }
            
            // Validate password strength
            const passwordField = document.getElementById('password');
            if (passwordField.value && passwordField.value.length < 8) {
                passwordField.classList.add('is-invalid');
                isValid = false;
            }
            
            if (!isValid) {
                event.preventDefault();
                // Scroll to first invalid field
                const firstInvalid = this.querySelector('.is-invalid');
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstInvalid.focus();
            }
        });
        
        // Real-time validation
        document.querySelectorAll('input, select, textarea').forEach(field => {
            field.addEventListener('input', function() {
                if (this.hasAttribute('required') && !this.value.trim()) {
                    this.classList.add('is-invalid');
                } else {
                    this.classList.remove('is-invalid');
                }
            });
        });
    </script>
</body>
</html>