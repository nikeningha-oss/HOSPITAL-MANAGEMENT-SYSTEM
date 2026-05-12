<?php
session_start();

// Strict doctor-only access control
if (!isset($_SESSION['doctor_id'])) {
    header("Location: doctor_login.php?redirect=edit_availability");
    exit();
}

// Check if the user role is doctor (this might be redundant if only doctors can access)
if ($_SESSION['user_role'] !== 'doctor') {
    header("Location: unauthorized.php");
    exit();
}

// Include database connection
require 'db.php';

// Get current doctor ID
$doctor_id = $_SESSION['doctor_id'];

// Initialize messages
$success_message = '';
$error_message = '';

// Get current availability
try {
    $stmt = $pdo->prepare("SELECT * FROM doctor_availability WHERE doctor_id = ?");
    $stmt->execute([$doctor_id]);
    $current_availability = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error loading availability: " . $e->getMessage();
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_availability'])) {
    try {
        // Form data processing
        $monday = isset($_POST['monday']) ? 1 : 0;
        $tuesday = isset($_POST['tuesday']) ? 1 : 0;
        $wednesday = isset($_POST['wednesday']) ? 1 : 0;
        $thursday = isset($_POST['thursday']) ? 1 : 0;
        $friday = isset($_POST['friday']) ? 1 : 0;
        $saturday = isset($_POST['saturday']) ? 1 : 0;
        $sunday = isset($_POST['sunday']) ? 1 : 0;
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        
        if ($current_availability) {
            // Update existing availability
            $stmt = $pdo->prepare("UPDATE doctor_availability 
                                  SET monday = ?, tuesday = ?, wednesday = ?, thursday = ?, 
                                      friday = ?, saturday = ?, sunday = ?, 
                                      start_time = ?, end_time = ?, last_updated = NOW()
                                  WHERE doctor_id = ?");
            $stmt->execute([$monday, $tuesday, $wednesday, $thursday, $friday, $saturday, $sunday, 
            $start_time, $end_time, $doctor_id]);
        } else {
            // Insert new availability
            $stmt = $pdo->prepare("INSERT INTO doctor_availability 
                                  (doctor_id, monday, tuesday, wednesday, thursday, 
                                   friday, saturday, sunday, start_time, end_time, last_updated)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$doctor_id, $monday, $tuesday, $wednesday, $thursday, $friday, $saturday, $sunday, 
                          $start_time, $end_time]);
        }
        
        $success_message = "Availability updated successfully!";
        
        // Refresh current availability
        $stmt = $pdo->prepare("SELECT * FROM doctor_availability WHERE doctor_id = ?");
        $stmt->execute([$doctor_id]);
        $current_availability = $stmt->fetch(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        $error_message = "Error updating availability: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Availability | MediCare</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Styles for the page */
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --accent: #e74c3c;
            --light: #f8f9fa;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f5f5;
        }
        
        .navbar {
            background-color: var(--primary) !important;
        }
        
        .navbar-brand {
            font-weight: 700;
        }
        
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .card-header {
            background-color: var(--primary);
            color: white;
            border-radius: 10px 10px 0 0 !important;
        }
        
        .btn-primary {
            background-color: var(--secondary);
            border-color: var(--secondary);
        }
        
        .form-check-input:checked {
            background-color: var(--secondary);
            border-color: var(--secondary);
        }
        
        .time-input {
            max-width: 200px;
        }
        
        .day-label {
            font-weight: 500;
        }
        
        .last-updated {
            font-size: 0.9rem;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <!-- Navigation (same as patients.php) -->
    <nav class="navbar navbar-expand-lg navbar-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="doctor_dashboard.php">
                <i class="fas fa-hospital me-2"></i>MediCare
            </a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="doctor_dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="patients.php">
                            <i class="fas fa-user-injured me-1"></i> Patients
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="appointments.php">
                            <i class="fas fa-calendar-check me-1"></i> Appointments
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="edit_availability.php">
                            <i class="fas fa-calendar-alt me-1"></i> Availability
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                        <span class="nav-link">
                            <i class="fas fa-user-md me-1"></i> Dr. <?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mb-5">
        <div class="row mb-4">
            <div class="col-md-8">
                <h2><i class="fas fa-calendar-alt me-2"></i> Edit Availability</h2>
                <?php if ($current_availability && isset($current_availability['last_updated'])): ?>
                    <p class="last-updated">Last updated: <?= date('M j, Y \a\t g:i a', strtotime($current_availability['last_updated'])) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Alerts -->
        <?php if ($success_message): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= $success_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= $error_message ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Set Your Working Schedule</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="edit_availability.php">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h5>Available Days</h5>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="monday" name="monday" 
                                    <?= ($current_availability && $current_availability['monday']) ? 'checked' : '' ?>>
                                <label class="form-check-label day-label" for="monday">Monday</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="tuesday" name="tuesday" 
                                    <?= ($current_availability && $current_availability['tuesday']) ? 'checked' : '' ?>>
                                <label class="form-check-label day-label" for="tuesday">Tuesday</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="wednesday" name="wednesday" 
                                    <?= ($current_availability && $current_availability['wednesday']) ? 'checked' : '' ?>>
                                <label class="form-check-label day-label" for="wednesday">Wednesday</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="thursday" name="thursday" 
                                    <?= ($current_availability && $current_availability['thursday']) ? 'checked' : '' ?>>
                                <label class="form-check-label day-label" for="thursday">Thursday</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="friday" name="friday" 
                                    <?= ($current_availability && $current_availability['friday']) ? 'checked' : '' ?>>
                                <label class="form-check-label day-label" for="friday">Friday</label>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="saturday" name="saturday" 
                                    <?= ($current_availability && $current_availability['saturday']) ? 'checked' : '' ?>>
                                <label class="form-check-label day-label" for="saturday">Saturday</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="sunday" name="sunday" 
                                    <?= ($current_availability && $current_availability['sunday']) ? 'checked' : '' ?>>
                                <label class="form-check-label day-label" for="sunday">Sunday</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h5>Working Hours</h5>
                            <div class="mb-3">
                                <label for="start_time" class="form-label">Start Time</label>
                                <input type="time" class="form-control time-input" id="start_time" name="start_time" 
                                    value="<?= $current_availability ? htmlspecialchars($current_availability['start_time']) : '09:00' ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="end_time" class="form-label">End Time</label>
                                <input type="time" class="form-control time-input" id="end_time" name="end_time" 
                                    value="<?= $current_availability ? htmlspecialchars($current_availability['end_time']) : '17:00' ?>" required>
                            </div>
                            <div class="alert alert-info mt-3">
                                <i class="fas fa-info-circle me-2"></i> These hours will be used for scheduling appointments.
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="doctor_dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
                        </a>
                        <button type="submit" name="update_availability" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>