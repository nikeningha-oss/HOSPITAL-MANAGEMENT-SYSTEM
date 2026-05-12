<?php
session_start();
// Check if user is logged in as either admin or doctor
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['doctor_id'])) {
    header("Location: login.php");
    exit();
}

$is_admin = isset($_SESSION['admin_id']);
$is_doctor = isset($_SESSION['doctor_id']);
$user_id = $is_admin ? $_SESSION['admin_id'] : $_SESSION['doctor_id'];

include 'db.php'; // Database connection

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_id = $_POST['patient_id'];
    $doctor_id = $is_doctor ? $_SESSION['doctor_id'] : $_POST['doctor_id'];
    $date = $_POST['date'];
    $time = $_POST['time'];
    $status = $_POST['status'];
    $notes = $_POST['notes'] ?? '';

    $stmt = $pdo->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status, notes) 
                          VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$patient_id, $doctor_id, $date, $time, $status, $notes]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['success_message'] = "Appointment added successfully!";
    } else {
        $_SESSION['error_message'] = "Failed to add appointment.";
    }

    header("Location: manage_appointments.php");
    exit();
}

// Fetch patients to populate dropdown
$patients = $pdo->query("SELECT id, name FROM patients WHERE status = 'active'")->fetchAll(PDO::FETCH_ASSOC);

// Fetch doctors if admin is adding appointment
$doctors = [];
if ($is_admin) {
    $doctors = $pdo->query("SELECT id, name FROM doctors WHERE status = 'active'")->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_admin ? 'Admin' : 'Doctor' ?> Add Appointment | MediCare</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        :root {
            --primary-blue: #1a8cff;
            --primary-teal: #20c997;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
        }
        
        .appointment-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            padding: 2rem;
            max-width: 700px;
            margin: 2rem auto;
        }
        
        .form-header {
            border-bottom: 2px solid var(--primary-blue);
            padding-bottom: 1rem;
            margin-bottom: 1.5rem;
            color: var(--primary-blue);
        }
        
        .time-slot-container {
            display: flex;
            gap: 10px;
        }
        
        .time-slot-container .form-control {
            flex: 1;
        }
    </style>
</head>
<body>
    <?php include $is_admin ? 'admin_navbar.php' : 'doctor_navbar.php'; ?>

    <div class="container">
        <div class="appointment-card">
            <div class="form-header">
                <h2><i class="fas fa-calendar-plus me-2"></i>Add New Appointment</h2>
                <p class="text-muted mb-0">Fill in the details to schedule a new appointment</p>
            </div>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= $_SESSION['error_message'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['error_message']); ?>
            <?php endif; ?>
            
            <form action="" method="POST" id="appointmentForm">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="patient_id" class="form-label">Patient</label>
                        <select class="form-select" id="patient_id" name="patient_id" required>
                            <option value="">Select Patient</option>
                            <?php foreach ($patients as $patient): ?>
                                <option value="<?= htmlspecialchars($patient['id']) ?>">
                                    <?= htmlspecialchars($patient['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php if ($is_admin): ?>
                        <div class="col-md-6">
                            <label for="doctor_id" class="form-label">Doctor</label>
                            <select class="form-select" id="doctor_id" name="doctor_id" required>
                                <option value="">Select Doctor</option>
                                <?php foreach ($doctors as $doctor): ?>
                                    <option value="<?= htmlspecialchars($doctor['id']) ?>">
                                        <?= htmlspecialchars($doctor['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="date" class="form-label">Date</label>
                        <input type="date" class="form-control" id="date" name="date" 
                               min="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="time" class="form-label">Time</label>
                        <input type="time" class="form-control" id="time" name="time" 
                               min="08:00" max="18:00" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-select" id="status" name="status" required>
                        <option value="Scheduled" selected>Scheduled</option>
                        <option value="Confirmed">Confirmed</option>
                        <option value="Cancelled">Cancelled</option>
                        <?= $is_admin ? '<option value="Completed">Completed</option>' : '' ?>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label for="notes" class="form-label">Notes (Optional)</label>
                    <textarea class="form-control" id="notes" name="notes" rows="3"></textarea>
                </div>
                
                <div class="d-flex justify-content-end gap-2">
                    <a href="manage_appointments.php" class="btn btn-secondary">
                        <i class="fas fa-times me-2"></i>Cancel
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Save Appointment
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        // Form validation
        document.getElementById('appointmentForm').addEventListener('submit', function(e) {
            const date = document.getElementById('date').value;
            const selectedDate = new Date(date);
            const today = new Date();
            
            // Reset time for accurate comparison
            today.setHours(0, 0, 0, 0);
            selectedDate.setHours(0, 0, 0, 0);
            
            if (selectedDate < today) {
                e.preventDefault();
                Swal.fire({
                    title: 'Invalid Date',
                    text: 'Appointment date cannot be in the past',
                    icon: 'error',
                    confirmButtonColor: '#1a8cff'
                });
            }
        });
        
        // Time validation
        document.getElementById('time').addEventListener('change', function() {
            const time = this.value;
            const [hours, minutes] = time.split(':').map(Number);
            
            if (hours < 8 || hours > 18) {
                Swal.fire({
                    title: 'Outside Working Hours',
                    text: 'Please select a time between 8:00 AM and 6:00 PM',
                    icon: 'warning',
                    confirmButtonColor: '#1a8cff'
                });
                this.value = '';
            }
        });
        
        // Date validation to prevent weekends
        document.getElementById('date').addEventListener('change', function() {
            const date = new Date(this.value);
            if (date.getDay() === 0 || date.getDay() === 6) { // Sunday or Saturday
                Swal.fire({
                    title: 'Weekend Selected',
                    text: 'Our clinic is closed on weekends. Please select a weekday.',
                    icon: 'warning',
                    confirmButtonColor: '#1a8cff'
                }).then(() => {
                    this.value = '';
                });
            }
        });
    </script>
</body>
</html>