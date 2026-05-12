<?php
session_start();

// Check if receptionist is logged in
if (!isset($_SESSION['receptionist_id'])) {
    header("Location: receptionist_login.php");
    exit();
}

// Initialize attempts if not set
if (!isset($_SESSION['retrieve_attempts'])) {
    $_SESSION['retrieve_attempts'] = 0;
    $_SESSION['last_attempt_time'] = 0;
}

// Database connection (should be in a separate included file)
require 'db.php';

$error_message = '';
$success_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Rate limiting check (max 5 attempts per minute)
    $current_time = time();
    if ($_SESSION['retrieve_attempts'] >= 5 && ($current_time - $_SESSION['last_attempt_time']) < 60) {
        $error_message = "Too many attempts. Please wait 1 minute before trying again.";
    } else {
        $full_name = trim($_POST['full_name']);
        $contact = trim($_POST['contact']);

        // Validate inputs
        if (empty($full_name) || empty($contact)) {
            $error_message = "Please fill in all fields";
        } else {
            // Increment attempt counter
            $_SESSION['retrieve_attempts']++;
            $_SESSION['last_attempt_time'] = $current_time;

            try {
                // Prepare statement to retrieve patient with PDO for security
                $stmt = $pdo->prepare("SELECT id, patient_code, full_name FROM patients 
                                      WHERE full_name = :full_name 
                                      AND (telephone = :contact OR email = :contact)");
                $stmt->execute([
                    ':full_name' => $full_name,
                    ':contact' => $contact
                ]);
                
                if ($stmt->rowCount() > 0) {
                    $patient = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    // Store patient info in session
                    $_SESSION['retrieved_patient'] = [
                        'id' => $patient['id'],
                        'code' => $patient['patient_code'],
                        'name' => $patient['full_name']
                    ];
                    
                    $success_message = "Patient found! Code: " . htmlspecialchars($patient['patient_code']);
                } else {
                    $error_message = "No patient found with the provided details";
                }
            } catch (PDOException $e) {
                $error_message = "Database error: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Retrieve Patient | MediCare</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2c3e50;
            --success-color: #28a745;
            --danger-color: #dc3545;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-image: url('background.avif');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
        }
        
        .container {
            margin-top: 80px;
            max-width: 600px;
        }
        
        .form-card {
            background-color: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        .form-title {
            color: var(--secondary-color);
            margin-bottom: 25px;
            text-align: center;
            font-weight: 600;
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
        
        .btn-primary {
            background-color: var(--primary-color);
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
            transform: translateY(-2px);
        }
        
        .btn-outline-secondary {
            padding: 12px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .patient-code-display {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
            border-left: 4px solid var(--success-color);
        }
        
        .code-value {
            font-family: monospace;
            font-size: 1.2rem;
            font-weight: bold;
            color: var(--secondary-color);
        }
        
        .attempts-warning {
            font-size: 0.9rem;
            color: var(--danger-color);
            text-align: center;
            margin-top: 10px;
        }
        
        @media (max-width: 576px) {
            .container {
                margin-top: 40px;
                padding: 15px;
            }
            
            .form-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
 
    
    <div class="container">
        <div class="form-card">
            <h2 class="form-title">
                <i class="fas fa-user-clock me-2"></i>Retrieve Patient
            </h2>
            
            <!-- Display messages -->
            <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= htmlspecialchars($error_message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= htmlspecialchars($success_message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                
                <div class="patient-code-display">
                    <h5><i class="fas fa-user-check text-success me-2"></i>Patient Retrieved</h5>
                    <p class="mb-1"><strong>Name:</strong> <?= htmlspecialchars($_SESSION['retrieved_patient']['name']) ?></p>
                    <p class="mb-1"><strong>Code:</strong> <span class="code-value"><?= htmlspecialchars($_SESSION['retrieved_patient']['code']) ?></span></p>
                    
                    <div class="d-grid gap-2 mt-3">
                        <a href="patient_details.php?id=<?= $_SESSION['retrieved_patient']['id'] ?>" class="btn btn-primary">
                            <i class="fas fa-user-circle me-2"></i>View Patient Details
                        </a>
                        <a href="schedule_appointment.php?patient_id=<?= $_SESSION['retrieved_patient']['id'] ?>" class="btn btn-outline-primary">
                            <i class="fas fa-calendar-plus me-2"></i>Schedule Appointment
                        </a>
                        <a href="receptionist_dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-tachometer-alt me-2"></i>Return to Dashboard
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <form action="" method="POST" id="retrieveForm">
                    <div class="mb-4">
                        <label for="fullName" class="form-label">
                            <i class="fas fa-user me-2"></i>Full Name
                        </label>
                        <input type="text" class="form-control" id="fullName" name="full_name" required
                               value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                    </div>
                    
                    <div class="mb-4">
                        <label for="contact" class="form-label">
                            <i class="fas fa-phone-alt me-2"></i>Telephone or Email
                        </label>
                        <input type="text" class="form-control" id="contact" name="contact" required
                               value="<?= htmlspecialchars($_POST['contact'] ?? '') ?>">
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-2"></i>Retrieve Patient
                        </button>
                        <a href="receptionist_dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                    </div>
                    
                    <?php if ($_SESSION['retrieve_attempts'] > 0): ?>
                        <div class="attempts-warning">
                            <i class="fas fa-info-circle me-2"></i>
                            Attempts: <?= $_SESSION['retrieve_attempts'] ?>/5 (resets in 1 minute)
                        </div>
                    <?php endif; ?>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(document).ready(function() {
            // Auto-focus the first field
            $('#fullName').focus();
            
            // Form submission handler
            $('#retrieveForm').submit(function() {
                // You could add client-side validation here
                $('button[type="submit"]').prop('disabled', true)
                    .html('<i class="fas fa-spinner fa-spin me-2"></i>Searching...');
            });
            
            // Show remaining time if rate limited
            <?php if ($_SESSION['retrieve_attempts'] >= 5): ?>
                let remainingTime = 60 - (<?= time() ?> - <?= $_SESSION['last_attempt_time'] ?>);
                if (remainingTime > 0) {
                    const timerElement = $('.attempts-warning');
                    const timerInterval = setInterval(function() {
                        remainingTime--;
                        timerElement.html(
                            '<i class="fas fa-clock me-2"></i>Please wait ' + 
                            remainingTime + ' seconds before trying again'
                        );
                        if (remainingTime <= 0) {
                            clearInterval(timerInterval);
                            location.reload();
                        }
                    }, 1000);
                }
            <?php endif; ?>
        });
    </script>
</body>
</html>