<?php
session_start();
require 'db.php'; // PDO connection

// Check receptionist login
if (!isset($_SESSION['receptionist_id'])) {
    header("Location: receptionist_login.php");
    exit();
}

// Initialize variables
$success_message = $error_message = "";
$available_slots = $doctors = [];
$form_data = [
    'patient_id' => '',
    'doctor_id' => '',
    'appointment_date' => '',
    'appointment_time' => '',
    'reason' => '',
    'notes' => ''
];

// Fetch active doctors
try {
    $stmt = $pdo->prepare("SELECT id, name, specialization FROM doctors WHERE status = 'active'");
    $stmt->execute();
    $doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error_message = "Error fetching doctors: " . $e->getMessage();
}

// Check doctor availability
function isDoctorAvailable(PDO $pdo, int $doctor_id, string $date): bool {
    // Check leave periods
    $stmt = $pdo->prepare("SELECT id FROM doctor_leave 
                          WHERE doctor_id = ? AND ? BETWEEN start_date AND end_date");
    $stmt->execute([$doctor_id, $date]);
    if ($stmt->fetch()) return false;
    
    // Check working schedule
    $day_of_week = date('l', strtotime($date));
    $stmt = $pdo->prepare("SELECT id FROM doctor_schedule 
                          WHERE doctor_id = ? AND day_of_week = ?");
    $stmt->execute([$doctor_id, $day_of_week]);
    return (bool)$stmt->fetch();
}

// Get available time slots
function getAvailableTimeSlots(PDO $pdo, string $date, int $doctor_id): array {
    if (!isDoctorAvailable($pdo, $doctor_id, $date)) return [];

    // Get working hours
    $day_of_week = date('l', strtotime($date));
    $stmt = $pdo->prepare("SELECT start_time, end_time FROM doctor_schedule 
                          WHERE doctor_id = ? AND day_of_week = ?");
    $stmt->execute([$doctor_id, $day_of_week]);
    $schedule = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $start = new DateTime($schedule['start_time'] ?? '09:00');
    $end = new DateTime($schedule['end_time'] ?? '17:00');
    $interval = new DateInterval('PT30M');
    $slots = [];

    // Generate slots
    while ($start < $end) {
        $slots[$start->format('H:i')] = true;
        $start->add($interval);
    }

    // Remove booked slots
    $stmt = $pdo->prepare("SELECT appointment_time FROM appointments 
                          WHERE appointment_date = ? 
                          AND doctor_id = ?
                          AND status != 'cancelled'");
    $stmt->execute([$date, $doctor_id]);
    
    while ($time = $stmt->fetchColumn()) {
        if (isset($slots[$time])) $slots[$time] = false;
    }

    return array_filter($slots);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['get_slots'])) {
    $form_data = array_map('trim', $_POST);
    
    try {
        // Validate required fields
        $required = ['patient_id', 'doctor_id', 'appointment_date', 'appointment_time'];
        foreach ($required as $field) {
            if (empty($form_data[$field])) {
                throw new Exception("Please fill in all required fields");
            }
        }

        // Validate doctor availability
        if (!isDoctorAvailable($pdo, $form_data['doctor_id'], $form_data['appointment_date'])) {
            throw new Exception("Doctor is not available on the selected date");
        }

        // Check slot availability
        $stmt = $pdo->prepare("SELECT id FROM appointments 
                              WHERE appointment_date = ? 
                              AND appointment_time = ? 
                              AND doctor_id = ?");
        $stmt->execute([
            $form_data['appointment_date'],
            $form_data['appointment_time'],
            $form_data['doctor_id']
        ]);
        
        if ($stmt->fetch()) {
            throw new Exception("The selected time slot is already booked");
        }

        // Create appointment
        $stmt = $pdo->prepare("INSERT INTO appointments 
                              (patient_id, doctor_id, appointment_date, appointment_time, 
                               reason, notes, status, created_at) 
                              VALUES (?, ?, ?, ?, ?, ?, 'scheduled', NOW())");
        $stmt->execute([
            $form_data['patient_id'],
            $form_data['doctor_id'],
            $form_data['appointment_date'],
            $form_data['appointment_time'],
            $form_data['reason'],
            $form_data['notes'] ?? ''
        ]);

        $_SESSION['success_message'] = "Appointment scheduled successfully!";
        header("Location: schedule_appointment.php");
        exit();
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Get available slots for AJAX
if (isset($_POST['get_slots'])) {
    header('Content-Type: application/json');
    try {
        if (!isset($_POST['doctor_id']) || !isset($_POST['appointment_date'])) {
            throw new Exception("Missing parameters");
        }
        
        $slots = getAvailableTimeSlots(
            $pdo, 
            $_POST['appointment_date'], 
            (int)$_POST['doctor_id']
        );
        
        echo json_encode([
            'success' => true,
            'slots' => array_keys($slots),
            'schedule_info' => getDoctorScheduleInfo($pdo, (int)$_POST['doctor_id'], $_POST['appointment_date'])
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
    exit();
}

function getDoctorScheduleInfo(PDO $pdo, int $doctor_id, string $date): array {
    $day_of_week = date('l', strtotime($date));
    $stmt = $pdo->prepare("SELECT start_time, end_time FROM doctor_schedule 
                          WHERE doctor_id = ? AND day_of_week = ?");
    $stmt->execute([$doctor_id, $day_of_week]);
    
    if (!$schedule = $stmt->fetch()) {
        return [
            'working_today' => false,
            'message' => 'Not scheduled to work this day'
        ];
    }
    
    return [
        'working_today' => true,
        'start_time' => $schedule['start_time'],
        'end_time' => $schedule['end_time'],
        'message' => sprintf(
            "Available %s to %s",
            date('h:i A', strtotime($schedule['start_time'])),
            date('h:i A', strtotime($schedule['end_time']))
        )
    ];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Appointment | MediCare</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #4e73df;
            --primary-dark: #224abe;
            --accent-color: #1cc88a;
            --danger-color: #e74a3b;
            --warning-color: #f6c23e;
        }
        
        body {
            background-color: #f8f9fc;
            font-family: 'Nunito', sans-serif;
        }
        
        .sidebar {
            background: linear-gradient(180deg, var(--primary-color) 10%, var(--primary-dark) 100%);
            min-height: 100vh;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(33, 40, 50, 0.15);
        }
        
        .sidebar-brand {
            color: white;
            text-align: center;
            padding: 1.5rem 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 0.75rem 1rem;
            margin: 0.25rem 0.5rem;
            border-radius: 0.35rem;
            transition: all 0.3s;
        }
        
        .nav-link:hover, .nav-link.active {
            color: white;
            background-color: rgba(255, 255, 255, 0.2);
        }
        
        .nav-link i {
            width: 20px;
            margin-right: 0.5rem;
            text-align: center;
        }
        
        .main-content {
            background-color: #f8f9fc;
        }
        
        .card {
            border: none;
            border-radius: 0.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(33, 40, 50, 0.1);
            transition: transform 0.3s;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .card-header {
            background-color: var(--primary-color);
            color: white;
            border-radius: 0.5rem 0.5rem 0 0 !important;
            padding: 1rem 1.5rem;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
        }
        
        .btn-success {
            background-color: var(--accent-color);
            border-color: var(--accent-color);
        }
        
        .btn-danger {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }
        
        .time-slot {
            cursor: pointer;
            transition: all 0.3s;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .time-slot:hover {
            transform: translateY(-3px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05);
        }
        
        .time-slot.selected {
            background-color: var(--accent-color) !important;
            color: white;
            border-color: var(--accent-color);
        }
        
        .time-slot.booked {
            background-color: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
            opacity: 0.7;
        }
        
        .patient-search-container {
            position: relative;
        }
        
        .patient-search-results {
            position: absolute;
            z-index: 1000;
            width: 100%;
            max-height: 250px;
            overflow-y: auto;
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 0 0 0.5rem 0.5rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
            display: none;
        }
        
        .patient-search-item {
            padding: 0.75rem 1.25rem;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .patient-search-item:hover {
            background-color: #f8f9fa;
        }
        
        .status-badge {
            font-size: 0.8rem;
            font-weight: 600;
            padding: 0.35rem 0.75rem;
            border-radius: 0.35rem;
        }
        
        .action-btn {
            width: 32px;
            height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar p-0">
                <div class="sidebar-brand">
                    <h4><i class="fas fa-hospital me-2"></i>MediCare</h4>
                    <p class="small mb-0">Receptionist Portal</p>
                </div>
                <nav class="nav flex-column mt-3">
                    <a class="nav-link" href="receptionist_dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a class="nav-link active" href="schedule_appointment.php">
                        <i class="fas fa-calendar-plus"></i> Schedule
                    </a>
                    <a class="nav-link" href="view_appointments.php">
                        <i class="fas fa-list"></i> Appointments
                    </a>
                    <a class="nav-link" href="manage_patient_record_recep.php">
                        <i class="fas fa-users"></i> Patients
                    </a>
                    <a class="nav-link" href="register.php">
                        <i class="fas fa-user-plus"></i> Register
                    </a>
                    <a class="nav-link" href="report_generation.php">
                        <i class="fas fa-chart-bar"></i> Reports
                    </a>
                    <div class="mt-3"></div>
                    <a class="nav-link text-danger" href="#" id="logoutBtn">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4 main-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="fas fa-calendar-plus text-primary me-2"></i>
                        Schedule New Appointment
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="view_appointments.php" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-list me-1"></i> View All Appointments
                        </a>
                    </div>
                </div>

                <!-- Alerts -->
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i>
                        <?= htmlspecialchars($_SESSION['success_message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php endif; ?>
                
                <?php if ($error_message): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?= htmlspecialchars($error_message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Appointment Form -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-plus me-2"></i>
                            Appointment Details
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="appointmentForm">
                            <div class="row g-3">
                                <!-- Patient Search -->
                                <div class="col-md-6">
                                    <label class="form-label">Search Patient</label>
                                    <div class="patient-search-container">
                                        <div class="input-group">
                                            <input type="text" id="patientSearch" class="form-control" placeholder="Search by name or ID">
                                            <button class="btn btn-outline-secondary" type="button" id="searchBtn">
                                                <i class="fas fa-search"></i>
                                            </button>
                                        </div>
                                        <div id="patientSearchResults" class="patient-search-results"></div>
                                    </div>
                                </div>
                                
                                <!-- Patient ID -->
                                <div class="col-md-6">
                                    <label for="patient_id" class="form-label">Patient ID *</label>
                                    <input type="text" class="form-control" id="patient_id" name="patient_id" 
                                           value="<?= htmlspecialchars($form_data['patient_id']) ?>" required>
                                </div>
                                
                                <!-- Doctor Selection -->
                                <div class="col-md-6">
                                    <label for="doctor_id" class="form-label">Doctor *</label>
                                    <select class="form-select" id="doctor_id" name="doctor_id" required>
                                        <option value="">Select Doctor</option>
                                        <?php foreach ($doctors as $doctor): ?>
                                            <option value="<?= $doctor['id'] ?>" 
                                                <?= $form_data['doctor_id'] == $doctor['id'] ? 'selected' : '' ?>>
                                                Dr. <?= htmlspecialchars($doctor['name']) ?> (<?= htmlspecialchars($doctor['specialization']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <!-- Appointment Date -->
                                <div class="col-md-6">
                                    <label for="appointment_date" class="form-label">Date *</label>
                                    <input type="date" class="form-control" id="appointment_date" name="appointment_date" 
                                           min="<?= date('Y-m-d') ?>" 
                                           value="<?= htmlspecialchars($form_data['appointment_date']) ?>" required>
                                </div>
                                
                                <!-- Time Slots -->
                                <div class="col-12">
                                    <label class="form-label">Available Time Slots *</label>
                                    <div class="row g-2" id="timeSlotsContainer">
                                        <div class="col-12">
                                            <div class="alert alert-info mb-0">
                                                <i class="fas fa-info-circle me-2"></i>
                                                Select a doctor and date to view available time slots
                                            </div>
                                        </div>
                                    </div>
                                    <input type="hidden" id="appointment_time" name="appointment_time" 
                                           value="<?= htmlspecialchars($form_data['appointment_time']) ?>">
                                </div>
                                
                                <!-- Reason -->
                                <div class="col-md-6">
                                    <label for="reason" class="form-label">Reason *</label>
                                    <textarea class="form-control" id="reason" name="reason" rows="3" required><?= 
                                        htmlspecialchars($form_data['reason']) ?></textarea>
                                </div>
                                
                                <!-- Notes -->
                                <div class="col-md-6">
                                    <label for="notes" class="form-label">Notes</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3"><?= 
                                        htmlspecialchars($form_data['notes']) ?></textarea>
                                </div>
                                
                                <!-- Form Actions -->
                                <div class="col-12 mt-3">
                                    <button type="submit" class="btn btn-primary px-4 me-2">
                                        <i class="fas fa-calendar-check me-2"></i>
                                        Schedule Appointment
                                    </button>
                                    <button type="reset" class="btn btn-outline-secondary px-4">
                                        <i class="fas fa-undo me-2"></i>
                                        Reset Form
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Today's Appointments -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-list me-2"></i>
                            Today's Appointments
                        </h5>
                        <span class="badge bg-primary">
                            <?= date('l, F j, Y') ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Time</th>
                                        <th>Patient</th>
                                        <th>Doctor</th>
                                        <th>Reason</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    try {
                                        $stmt = $pdo->prepare("SELECT a.*, p.name as patient_name, 
                                                              d.name as doctor_name 
                                                              FROM appointments a
                                                              JOIN patients p ON a.patient_id = p.id
                                                              JOIN doctors d ON a.doctor_id = d.id
                                                              WHERE a.appointment_date = CURDATE()
                                                              ORDER BY a.appointment_time");
                                        $stmt->execute();
                                        
                                        if ($stmt->rowCount() > 0) {
                                            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)):
                                                $status_class = [
                                                    'scheduled' => 'bg-primary',
                                                    'confirmed' => 'bg-success',
                                                    'completed' => 'bg-info',
                                                    'cancelled' => 'bg-danger'
                                                ][$row['status']] ?? 'bg-secondary';
                                    ?>
                                                <tr>
                                                    <td><?= date('h:i A', strtotime($row['appointment_time'])) ?></td>
                                                    <td><?= htmlspecialchars($row['patient_name']) ?></td>
                                                    <td>Dr. <?= htmlspecialchars($row['doctor_name']) ?></td>
                                                    <td><?= htmlspecialchars($row['reason']) ?></td>
                                                    <td>
                                                        <span class="status-badge <?= $status_class ?>">
                                                            <?= ucfirst($row['status']) ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <div class="d-flex gap-2">
                                                            <a href="view_appointment.php?id=<?= $row['id'] ?>" 
                                                               class="btn btn-sm btn-outline-primary action-btn" 
                                                               title="View">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                            <a href="edit_appointment.php?id=<?= $row['id'] ?>" 
                                                               class="btn btn-sm btn-outline-warning action-btn" 
                                                               title="Edit">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <button class="btn btn-sm btn-outline-danger action-btn cancel-appointment" 
                                                                    title="Cancel"
                                                                    data-id="<?= $row['id'] ?>">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                    <?php
                                            endwhile;
                                        } else {
                                            echo '<tr><td colspan="6" class="text-center py-4">No appointments scheduled for today</td></tr>';
                                        }
                                    } catch (PDOException $e) {
                                        echo '<tr><td colspan="6" class="text-center text-danger py-4">Error loading appointments</td></tr>';
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Custom Script -->
    <script>
        $(document).ready(function() {
            // Initialize tooltips
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
            tooltipTriggerList.map(function (tooltipTriggerEl) {
                return new bootstrap.Tooltip(tooltipTriggerEl);
            });

            // Patient search functionality
            $('#patientSearch').on('input', function() {
                const term = $(this).val().trim();
                if (term.length < 2) {
                    $('#patientSearchResults').hide();
                    return;
                }
                
                $.get('search_patients.php', { term: term }, function(data) {
                    const results = $('#patientSearchResults');
                    results.empty();
                    
                    if (data.length > 0) {
                        data.forEach(patient => {
                            results.append(`
                                <div class="patient-search-item" 
                                     data-id="${patient.id}" 
                                     data-name="${patient.name}">
                                    <strong>${patient.name}</strong>
                                    <div class="small text-muted">ID: ${patient.id}</div>
                                </div>
                            `);
                        });
                        results.show();
                    } else {
                        results.html(`
                            <div class="patient-search-item text-muted">
                                No patients found
                            </div>
                        `).show();
                    }
                }, 'json').fail(function() {
                    $('#patientSearchResults').html(`
                        <div class="patient-search-item text-danger">
                            Error searching patients
                        </div>
                    `).show();
                });
            });
            
            // Patient selection from search results
            $(document).on('click', '.patient-search-item', function() {
                $('#patient_id').val($(this).data('id'));
                $('#patientSearch').val($(this).data('name'));
                $('#patientSearchResults').hide();
            });
            
            // Hide search results when clicking elsewhere
            $(document).click(function(e) {
                if (!$(e.target).closest('.patient-search-container').length) {
                    $('#patientSearchResults').hide();
                }
            });
            
            // Load available time slots when doctor or date changes
            $('#doctor_id, #appointment_date').change(function() {
                const doctorId = $('#doctor_id').val();
                const date = $('#appointment_date').val();
                
                if (!doctorId || !date) return;
                
                $('#timeSlotsContainer').html(`
                    <div class="col-12">
                        <div class="alert alert-info mb-0">
                            <i class="fas fa-spinner fa-spin me-2"></i>
                            Loading available time slots...
                        </div>
                    </div>
                `);
                
                $.ajax({
                    url: window.location.href,
                    method: 'POST',
                    data: {
                        get_slots: true,
                        doctor_id: doctorId,
                        appointment_date: date
                    },
                    dataType: 'json',
                    success: function(response) {
                        const container = $('#timeSlotsContainer');
                        container.empty();
                        
                        if (response.success) {
                            // Show schedule information
                            const info = response.schedule_info;
                            container.append(`
                                <div class="col-12 mb-3">
                                    <div class="alert ${info.working_today ? 'alert-info' : 'alert-warning'}">
                                        <i class="fas ${info.working_today ? 'fa-check-circle' : 'fa-exclamation-circle'} me-2"></i>
                                        ${info.message}
                                    </div>
                                </div>
                            `);
                            
                            // Show available slots if any
                            if (response.slots.length > 0) {
                                response.slots.forEach(slot => {
                                    container.append(`
                                        <div class="col-md-3 col-sm-4 col-6">
                                            <div class="card time-slot p-3 text-center mb-3" data-time="${slot}">
                                                <h5 class="mb-0">${slot}</h5>
                                                <small class="text-muted">Available</small>
                                            </div>
                                        </div>
                                    `);
                                });
                            } else if (info.working_today) {
                                container.append(`
                                    <div class="col-12">
                                        <div class="alert alert-warning mb-0">
                                            <i class="fas fa-exclamation-circle me-2"></i>
                                            No available slots remaining for this date
                                        </div>
                                    </div>
                                `);
                            }
                        } else {
                            container.html(`
                                <div class="col-12">
                                    <div class="alert alert-danger mb-0">
                                        <i class="fas fa-times-circle me-2"></i>
                                        ${response.message}
                                    </div>
                                </div>
                            `);
                        }
                    },
                    error: function() {
                        $('#timeSlotsContainer').html(`
                            <div class="col-12">
                                <div class="alert alert-danger mb-0">
                                    <i class="fas fa-times-circle me-2"></i>
                                    Error loading time slots
                                </div>
                            </div>
                        `);
                    }
                });
            });
            
            // Time slot selection
            $(document).on('click', '.time-slot', function() {
                $('.time-slot').removeClass('selected');
                $(this).addClass('selected');
                $('#appointment_time').val($(this).data('time'));
            });
            
            // Form submission with validation
            $('#appointmentForm').submit(function(e) {
                if (!$('#appointment_time').val()) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'error',
                        title: 'Missing Time Slot',
                        text: 'Please select an available time slot',
                        confirmButtonColor: '#4e73df'
                    });
                }
            });
            
            // Logout confirmation
            $('#logoutBtn').click(function(e) {
                e.preventDefault();
                Swal.fire({
                    title: 'Confirm Logout',
                    text: 'Are you sure you want to logout?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#4e73df',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, Logout'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'logout.php';
                    }
                });
            });
            
            // Cancel appointment confirmation
            $(document).on('click', '.cancel-appointment', function() {
                const appointmentId = $(this).data('id');
                Swal.fire({
                    title: 'Cancel Appointment',
                    text: 'Are you sure you want to cancel this appointment?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e74a3b',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, Cancel',
                    cancelButtonText: 'No, Keep It'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post('cancel_appointment.php', { id: appointmentId }, function(response) {
                            if (response.success) {
                                Swal.fire({
                                    title: 'Cancelled!',
                                    text: 'Appointment has been cancelled',
                                    icon: 'success',
                                    confirmButtonColor: '#4e73df'
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    title: 'Error!',
                                    text: response.message || 'Failed to cancel appointment',
                                    icon: 'error',
                                    confirmButtonColor: '#4e73df'
                                });
                            }
                        }, 'json').fail(function() {
                            Swal.fire({
                                title: 'Error!',
                                text: 'Failed to cancel appointment',
                                icon: 'error',
                                confirmButtonColor: '#4e73df'
                            });
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>