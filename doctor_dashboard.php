<?php
session_start();

// Check if the doctor is logged in
if (!isset($_SESSION['doctor_id'])) {
    header("Location: doctor_login.php");
    exit();
}

$doctor_id = $_SESSION['doctor_id'];

// Database connection using PDO
$dsn = "mysql:host=localhost;dbname=medical_db;charset=utf8";
$username = "root";
$password = "";

try {
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Fetch doctor's profile
$stmt = $pdo->prepare("SELECT name, specialization, email, phone, photo FROM doctors WHERE id = :doctor_id");
$stmt->bindParam(':doctor_id', $doctor_id, PDO::PARAM_INT);
$stmt->execute();
$doctor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$doctor) {
    die("Doctor not found.");
}

// Set default profile image if not set
$profile_image = !empty($doctor['photo']) ? $doctor['photo'] : 'default-profile.jpg';

// Fetch upcoming appointments
$stmt = $pdo->prepare("SELECT a.id, p.name AS patient_name, a.date, a.time, a.status, a.notes 
                       FROM appointments a 
                       JOIN patients p ON a.patient_id = p.id 
                       WHERE a.doctor_id = :doctor_id 
                       AND a.date >= CURDATE() 
                       ORDER BY a.date, a.time");
$stmt->bindParam(':doctor_id', $doctor_id, PDO::PARAM_INT);
$stmt->execute();
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count today's appointments
$stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM appointments 
                       WHERE doctor_id = :doctor_id AND date = CURDATE()");
$stmt->bindParam(':doctor_id', $doctor_id, PDO::PARAM_INT);
$stmt->execute();
$today_appointments = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Count total patients
$total_patients_stmt = $pdo->prepare("SELECT COUNT(DISTINCT patient_id) AS count FROM appointments 
                                       WHERE doctor_id = :doctor_id");
$total_patients_stmt->bindParam(':doctor_id', $doctor_id, PDO::PARAM_INT);
$total_patients_stmt->execute();
$total_patients = $total_patients_stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Count prescriptions
$total_prescriptions_stmt = $pdo->prepare("SELECT COUNT(*) AS count FROM prescriptions 
                                            WHERE doctor_id = :doctor_id");
$total_prescriptions_stmt->bindParam(':doctor_id', $doctor_id, PDO::PARAM_INT);
$total_prescriptions_stmt->execute();
$total_prescriptions = $total_prescriptions_stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Fetch referral history
$stmt = $pdo->prepare("SELECT r.id, p.id AS patient_id, p.name AS patient_name, 
                       d.name AS referring_doctor, r.date, r.status, r.notes
                       FROM referrals r 
                       JOIN patients p ON r.patient_id = p.id 
                       JOIN doctors d ON r.referring_doctor_id = d.id 
                       WHERE r.referred_doctor_id = :doctor_id 
                       ORDER BY r.date DESC");
$stmt->bindParam(':doctor_id', $doctor_id, PDO::PARAM_INT);
$stmt->execute();
$referrals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch pharmacists for prescription submission
$pharmacists_stmt = $pdo->query("SELECT id, name FROM doctors WHERE specialization = 'Pharmacist'");
$pharmacists = $pharmacists_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch doctor's current availability
$availability = [];
$availability_map = [];

try {
    // Check if table exists first
    $table_exists_stmt = $pdo->query("SHOW TABLES LIKE 'doctor_availability'");
    
    if ($table_exists_stmt->rowCount() > 0) {
        $availability_stmt = $pdo->prepare("SELECT day, start_time, end_time, is_available 
                                             FROM doctor_availability 
                                             WHERE doctor_id = :doctor_id");
        $availability_stmt->bindParam(':doctor_id', $doctor_id, PDO::PARAM_INT);
        $availability_stmt->execute();
        $availability = $availability_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Convert availability to associative array for easy access
        foreach ($availability as $slot) {
            $availability_map[strtolower($slot['day'])] = $slot;
        }
    }
} catch (Exception $e) {
    error_log("Error fetching availability: " . $e->getMessage());
}

// Close the database connection
$pdo = null;

// Now, you can use the fetched data as needed in your application
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard | MediCare</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <!-- FullCalendar -->
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #858796;
            --success-color: #1cc88a;
            --info-color: #36b9cc;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --light-color: #f8f9fc;
            --dark-color: #5a5c69;
        }
        
        body {
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: #f8f9fc;
        }
        
        .sidebar {
            background: linear-gradient(180deg, var(--primary-color) 10%, #224abe 100%);
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 100;
            width: 14rem;
            padding-top: 1rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            transition: all 0.3s;
        }
        
        .sidebar-brand {
            height: 4.375rem;
            text-decoration: none;
            font-size: 1.2rem;
            font-weight: 800;
            padding: 1.5rem 1rem;
            text-align: center;
            letter-spacing: 0.05rem;
            z-index: 1;
            color: #fff !important;
        }
        
        .sidebar-divider {
            border-top: 1px solid rgba(255, 255, 255, 0.15);
            margin: 0 1rem 1rem;
        }
        
        .sidebar-heading {
            color: rgba(255, 255, 255, 0.4);
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
            padding: 0 1rem;
            margin-bottom: 0.5rem;
        }
        
        .sidebar-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 0.75rem 1rem;
            margin: 0 0.5rem;
            border-radius: 0.35rem;
            display: flex;
            align-items: center;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .sidebar-link i {
            margin-right: 0.5rem;
            color: rgba(255, 255, 255, 0.3);
        }
        
        .sidebar-link:hover {
            color: #fff;
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-link:hover i {
            color: rgba(255, 255, 255, 0.8);
        }
        
        .sidebar-link.active {
            color: #fff;
            background-color: rgba(255, 255, 255, 0.2);
        }
        
        .sidebar-link.active i {
            color: #fff;
        }
        
        .profile-img {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            margin: 0 auto;
            display: block;
            border: 5px solid rgba(255, 255, 255, 0.2);
        }
        
        .topbar {
            height: 4.375rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            background-color: #fff;
            padding: 0 1.5rem;
        }
        
        .container-fluid {
            padding-left: 15.5rem;
            padding-right: 1.5rem;
            padding-top: 1.5rem;
            padding-bottom: 1.5rem;
        }
        
        .card {
            border: none;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            margin-bottom: 1.5rem;
        }
        
        .card-header {
            background-color: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
            padding: 1rem 1.35rem;
            border-radius: 0.35rem 0.35rem 0 0 !important;
        }
        
        .card-body {
            padding: 1.5rem;
        }
        
        .bg-primary {
            background-color: var(--primary-color) !important;
        }
        
        .bg-success {
            background-color: var(--success-color) !important;
        }
        
        .bg-info {
            background-color: var(--info-color) !important;
        }
        
        .bg-warning {
            background-color: var(--warning-color) !important;
        }
        
        .bg-danger {
            background-color: var(--danger-color) !important;
        }
        
        .text-primary {
            color: var(--primary-color) !important;
        }
        
        .text-success {
            color: var(--success-color) !important;
        }
        
        .text-info {
            color: var(--info-color) !important;
        }
        
        .text-warning {
            color: var(--warning-color) !important;
        }
        
        .text-danger {
            color: var(--danger-color) !important;
        }
        
        .badge {
            font-weight: 600;
            padding: 0.35em 0.65em;
        }
        
        .badge-primary {
            background-color: var(--primary-color);
        }
        
        .badge-success {
            background-color: var(--success-color);
        }
        
        .badge-info {
            background-color: var(--info-color);
        }
        
        .badge-warning {
            background-color: var(--warning-color);
        }
        
        .badge-danger {
            background-color: var(--danger-color);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: #2e59d9;
            border-color: #2653d4;
        }
        
        .btn-success {
            background-color: var(--success-color);
            border-color: var(--success-color);
        }
        
        .btn-info {
            background-color: var(--info-color);
            border-color: var(--info-color);
        }
        
        .btn-warning {
            background-color: var(--warning-color);
            border-color: var(--warning-color);
        }
        
        .btn-danger {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }
        
        .fc-daygrid-event {
            cursor: pointer;
            border-radius: 0.25rem;
            font-size: 0.85rem;
            padding: 0.1rem 0.25rem;
        }
        
        .avatar-sm {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .avatar-md {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .avatar-lg {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .dropdown-menu {
            border: none;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }
        
        .dropdown-item {
            padding: 0.5rem 1.5rem;
        }
        
        .dropdown-item i {
            margin-right: 0.5rem;
            color: var(--secondary-color);
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table th {
            border-top: none;
            font-weight: 600;
            color: var(--dark-color);
            padding: 1rem;
        }
        
        .table td {
            padding: 1rem;
            vertical-align: middle;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(0, 0, 0, 0.02);
        }
        
        .alert {
            border: none;
            border-left: 4px solid;
        }
        
        .alert-success {
            border-left-color: var(--success-color);
        }
        
        .alert-danger {
            border-left-color: var(--danger-color);
        }
        
        .alert-info {
            border-left-color: var(--info-color);
        }
        
        .stat-card {
            border-left: 4px solid;
            border-radius: 0.35rem;
            transition: all 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1.5rem 0 rgba(58, 59, 69, 0.2);
        }
        
        .stat-card .card-body {
            padding: 1rem 1.5rem;
        }
        
        .stat-card .stat-card-title {
            font-size: 0.875rem;
            font-weight: 600;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 0.25rem;
        }
        
        .stat-card .stat-card-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: #fff;
        }
        
        .stat-card .stat-card-icon {
            font-size: 2rem;
            color: rgba(255, 255, 255, 0.3);
        }
        
        .availability-day {
            padding: 0.5rem;
            margin-bottom: 0.5rem;
            border-radius: 0.25rem;
            background-color: rgba(0, 0, 0, 0.03);
        }
        
        .availability-day.available {
            background-color: rgba(28, 200, 138, 0.1);
            border-left: 4px solid var(--success-color);
        }
        
        .availability-day.unavailable {
            background-color: rgba(231, 74, 59, 0.1);
            border-left: 4px solid var(--danger-color);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 6.5rem;
                overflow: hidden;
            }
            
            .sidebar .sidebar-brand {
                display: none;
            }
            
            .sidebar .sidebar-link span {
                display: none;
            }
            
            .sidebar .sidebar-link i {
                margin-right: 0;
                font-size: 1.2rem;
            }
            
            .container-fluid {
                padding-left: 7rem;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand text-white text-center py-4">
            <i class="fas fa-hospital fa-2x mb-2"></i>
            <h5>MediCare</h5>
        </div>
        
        <div class="sidebar-divider"></div>
        
        <div class="text-center mb-4">
            <img src="<?= htmlspecialchars($profile_image) ?>" alt="Profile" class="profile-img mb-2">
            <h5 class="text-white">Dr. <?= htmlspecialchars($doctor['name']) ?></h5>
            <p class="text-white-50 small"><?= htmlspecialchars($doctor['specialization']) ?></p>
        </div>
        
        <div class="sidebar-divider"></div>
        
        <a href="#dashboard" class="sidebar-link active">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        
        <div class="sidebar-heading">Patient Management</div>
        
        <a href="view_patient.php" class="sidebar-link">
            <i class="fas fa-user-injured"></i>
            <span>View Patients</span>
        </a>
        
        <a href="manage_appointment.php" class="sidebar-link">
            <i class="fas fa-calendar-check"></i>
            <span>Appointments</span>
        </a>
        
        <a href="manage_availability.php" class="sidebar-link">
            <i class="fas fa-calendar-alt"></i>
            <span>My Availability</span>
        </a>
        
        <a href="manage_patient_record.php" class="sidebar-link">
            <i class="fas fa-notes-medical"></i>
            <span>Patient Records</span>
        </a>
        
        <div class="sidebar-heading">Medical Actions</div>
        
        <a href="prescription.php" class="sidebar-link">
            <i class="fas fa-prescription"></i>
            <span>Prescriptions</span>
        </a>
        
        <a href="consult_patient.php" class="sidebar-link">
            <i class="fas fa-comment-medical"></i>
            <span>Consult Patient</span>
        </a>
        
        <div class="sidebar-heading">More</div>
        
        <div class="dropdown">
            <a class="sidebar-link dropdown-toggle" data-bs-toggle="dropdown">
                <i class="fas fa-ellipsis-h"></i>
                <span>More Functions</span>
            </a>
            <ul class="dropdown-menu">
                <li><a class="dropdown-item" href="#"><i class="fas fa-comment me-2"></i>Patient Feedback</a></li>
                <li><a class="dropdown-item" href="#"><i class="fas fa-file-medical me-2"></i>Medical Reports</a></li>
                <li><a class="dropdown-item" href="#"><i class="fas fa-cog me-2"></i>Settings</a></li>
            </ul>
        </div>
    </div>

    <!-- Topbar -->
    <nav class="topbar navbar navbar-expand navbar-light bg-white mb-4 static-top">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between w-100">
                <div class="d-none d-md-inline-block">
                    <h5 class="mb-0 text-gray-800">Doctor Dashboard</h5>
                </div>
                <div class="d-flex align-items-center">
                    <span class="me-3 small">Welcome, Dr. <?= htmlspecialchars($doctor['name']) ?></span>
                    <a href="logout.php" class="btn btn-sm btn-danger" id="logoutBtn">
                        <i class="fas fa-sign-out-alt me-1"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container-fluid">
        <!-- Success/Error Messages -->
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?= htmlspecialchars($_GET['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Doctor Profile Section -->
        <div class="row mb-4">
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-body text-center">
                        <img src="<?= htmlspecialchars($profile_image) ?>" alt="Profile" class="avatar-lg mb-3">
                        <h4>Dr. <?= htmlspecialchars($doctor['name']) ?></h4>
                        <p class="text-primary mb-3"><?= htmlspecialchars($doctor['specialization']) ?></p>
                        
                        <div class="d-flex justify-content-center mb-3">
                            <div class="me-4">
                                <i class="fas fa-envelope text-primary me-2"></i>
                                <span><?= htmlspecialchars($doctor['email']) ?></span>
                            </div>
                            <div>
                                <i class="fas fa-phone text-primary me-2"></i>
                                <span><?= htmlspecialchars($doctor['phone']) ?></span>
                            </div>
                        </div>
                        
                        <button class="btn btn-outline-primary me-2" id="editProfileBtn">
                            <i class="fas fa-edit me-1"></i> Edit Profile
                        </button>
                        <button class="btn btn-outline-secondary" id="changePhotoBtn">
                            <i class="fas fa-camera me-1"></i> Change Photo
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-8">
                <!-- Quick Stats -->
                <div class="row">
                    <div class="col-xl-4 col-md-6 mb-4">
                        <div class="stat-card bg-primary h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col">
                                        <div class="stat-card-title">Today's Appointments</div>
                                        <div class="stat-card-value"><?= $today_appointments ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-calendar-day stat-card-icon"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-4 col-md-6 mb-4">
                        <div class="stat-card bg-success h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col">
                                        <div class="stat-card-title">Total Patients</div>
                                        <div class="stat-card-value"><?= $total_patients ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-user-friends stat-card-icon"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-4 col-md-6 mb-4">
                        <div class="stat-card bg-info h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col">
                                        <div class="stat-card-title">Prescriptions</div>
                                        <div class="stat-card-value"><?= $total_prescriptions ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-prescription-bottle-alt stat-card-icon"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Availability Summary -->
                <div class="card mb-4">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-clock text-warning me-2"></i>Current Availability</h5>
                        <a href="edit_availability.php" class="btn btn-sm btn-warning">
                            <i class="fas fa-edit me-1"></i> Edit
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php
                            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                            foreach ($days as $day):
                                $slot = $availability_map[strtolower($day)] ?? null;
                                $is_available = $slot && $slot['is_available'];
                            ?>
                            <div class="col-md-6 mb-2">
                                <div class="availability-day <?= $is_available ? 'available' : 'unavailable' ?>">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <strong><?= $day ?></strong>
                                        <span class="badge bg-<?= $is_available ? 'success' : 'danger' ?>">
                                            <?= $is_available ? 'Available' : 'Unavailable' ?>
                                        </span>
                                    </div>
                                    <?php if ($is_available): ?>
                                    <div class="small mt-1">
                                        <i class="fas fa-clock me-1"></i>
                                        <?= date('g:i A', strtotime($slot['start_time'])) ?> - <?= date('g:i A', strtotime($slot['end_time'])) ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Calendar View Section -->
        <div class="card mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-calendar text-secondary me-2"></i>Appointment Calendar</h5>
                <div>
                    <a href="manage_appointment.php" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus me-1"></i> New Appointment
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div id="calendar"></div>
            </div>
        </div>

        <!-- Quick Actions Row -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-bolt text-info me-2"></i>Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <button class="btn btn-outline-primary w-100 mb-2" id="quickPrescriptionBtn">
                            <i class="fas fa-prescription me-2"></i> New Prescription
                        </button>
                        <button class="btn btn-outline-success w-100 mb-2" id="quickConsultationBtn">
                            <i class="fas fa-comment-medical me-2"></i> Start Consultation
                        </button>
                        <button class="btn btn-outline-info w-100 mb-2" id="quickReferralBtn">
                            <i class="fas fa-exchange-alt me-2"></i> Create Referral
                        </button>
                        <button class="btn btn-outline-warning w-100" id="quickNoteBtn">
                            <i class="fas fa-sticky-note me-2"></i> Add Clinical Note
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <!-- Prescription Submission Section -->
                <div class="card h-100">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-prescription text-primary me-2"></i>New Prescription</h5>
                    </div>
                    <div class="card-body">
                        <form id="prescriptionForm" action="submit_prescription.php" method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="patient_id" class="form-label">Patient</label>
                                        <select class="form-select" id="patient_id" name="patient_id" required>
                                            <option value="">Select Patient</option>
                                            <?php
                                            $conn = new mysqli($servername, $username, $password, $dbname);
                                            $patients = $conn->query("SELECT DISTINCT p.id, p.name 
                                                                     FROM patients p 
                                                                     JOIN appointments a ON p.id = a.patient_id 
                                                                     WHERE a.doctor_id = $doctor_id")
                                                       ->fetch_all(MYSQLI_ASSOC);
                                            foreach ($patients as $patient):
                                            ?>
                                            <option value="<?= $patient['id'] ?>"><?= htmlspecialchars($patient['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="pharmacist_id" class="form-label">Pharmacist</label>
                                        <select class="form-select" id="pharmacist_id" name="pharmacist_id" required>
                                            <option value="">Select Pharmacist</option>
                                            <?php foreach ($pharmacists as $pharmacist): ?>
                                                <option value="<?= $pharmacist['id'] ?>">
                                                    <?= htmlspecialchars($pharmacist['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="medication" class="form-label">Medication</label>
                                        <input type="text" class="form-control" id="medication" name="medication" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="dosage" class="form-label">Dosage</label>
                                        <input type="text" class="form-control" id="dosage" name="dosage" required>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="instructions" class="form-label">Instructions</label>
                                <textarea class="form-control" id="instructions" name="instructions" rows="3"></textarea>
                            </div>
                            <div class="d-flex justify-content-end">
                                <button type="reset" class="btn btn-outline-secondary me-2">
                                    <i class="fas fa-times me-1"></i> Cancel
                                </button>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-paper-plane me-1"></i> Submit Prescription
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Upcoming Appointments Section -->
        <div class="card mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-calendar-check text-success me-2"></i>Upcoming Appointments</h5>
                <div>
                    <button class="btn btn-sm btn-success" id="refreshAppointmentsBtn">
                        <i class="fas fa-sync-alt me-1"></i> Refresh
                    </button>
                </div>
            </div>
            <div class="card-body">
                <?php if (count($appointments) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointments as $appointment): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="default-patient.jpg" alt="Patient" class="avatar-sm me-2">
                                                <div>
                                                    <h6 class="mb-0"><?= htmlspecialchars($appointment['patient_name']) ?></h6>
                                                    <?php if (!empty($appointment['notes'])): ?>
                                                        <small class="text-muted" title="<?= htmlspecialchars($appointment['notes']) ?>">
                                                            <i class="fas fa-info-circle"></i> Has notes
                                                        </small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= date('M j, Y', strtotime($appointment['date'])) ?></td>
                                        <td><?= date('g:i A', strtotime($appointment['time'])) ?></td>
                                        <td>
                                            <span class="badge bg-<?= 
                                                $appointment['status'] === 'Scheduled' ? 'primary' : 
                                                ($appointment['status'] === 'Completed' ? 'success' : 'danger') ?>">
                                                <?= $appointment['status'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex">
                                                <button class="btn btn-sm btn-info me-1 view-appointment" 
                                                        data-id="<?= $appointment['id'] ?>">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if ($appointment['status'] === 'Scheduled'): ?>
                                                    <button class="btn btn-sm btn-success me-1 complete-appointment" 
                                                            data-id="<?= $appointment['id'] ?>">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-danger cancel-appointment" 
                                                            data-id="<?= $appointment['id'] ?>">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                        <h5>No upcoming appointments</h5>
                        <p class="text-muted">You don't have any scheduled appointments at the moment.</p>
                        <a href="manage_appointment.php" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i> Schedule Appointment
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Referral History Section -->
        <div class="card mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-exchange-alt text-info me-2"></i>Referral History</h5>
                <div>
                    <button class="btn btn-sm btn-info" id="newReferralBtn">
                        <i class="fas fa-plus me-1"></i> New Referral
                    </button>
                </div>
            </div>
            <div class="card-body">
                <?php if (count($referrals) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Referring Doctor</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($referrals as $referral): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="default-patient.jpg" alt="Patient" class="avatar-sm me-2">
                                                <div>
                                                    <h6 class="mb-0"><?= htmlspecialchars($referral['patient_name']) ?></h6>
                                                    <small class="text-muted">ID: <?= $referral['patient_id'] ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>Dr. <?= htmlspecialchars($referral['referring_doctor']) ?></td>
                                        <td><?= date('M j, Y', strtotime($referral['date'])) ?></td>
                                        <td>
                                            <span class="badge bg-<?= 
                                                $referral['status'] === 'accepted' ? 'success' : 
                                                ($referral['status'] === 'rejected' ? 'danger' : 'warning') ?>">
                                                <?= ucfirst($referral['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex">
                                                <button class="btn btn-sm btn-info me-1 view-referral-notes" 
                                                        data-notes="<?= htmlspecialchars($referral['notes']) ?>">
                                                    <i class="fas fa-file-alt"></i>
                                                </button>
                                                <?php if ($referral['status'] === 'pending'): ?>
                                                    <button class="btn btn-sm btn-success me-1 accept-referral" 
                                                            data-id="<?= $referral['id'] ?>">
                                                        <i class="fas fa-check"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-danger reject-referral" 
                                                            data-id="<?= $referral['id'] ?>">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <button class="btn btn-sm btn-primary continue-treatment" 
                                                        data-id="<?= $referral['patient_id'] ?>">
                                                    <i class="fas fa-play"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="fas fa-exchange-alt fa-3x text-muted mb-3"></i>
                        <h5>No referral history</h5>
                        <p class="text-muted">You haven't received any referrals yet.</p>
                        <button class="btn btn-info" id="createFirstReferralBtn">
                            <i class="fas fa-plus me-1"></i> Create Referral
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- FullCalendar -->
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <!-- Custom Scripts -->
    <script>
        // Initialize Toast for notifications
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });
        
        // Show welcome message
        <?php if (isset($_GET['login_success'])): ?>
            Toast.fire({
                icon: 'success',
                title: 'Welcome back, Dr. <?= $doctor['name'] ?>!'
            });
        <?php endif; ?>

        // Initialize calendar
        document.addEventListener('DOMContentLoaded', function() {
            // Calendar initialization
            const calendarEl = document.getElementById('calendar');
            if (calendarEl) {
                const calendar = new FullCalendar.Calendar(calendarEl, {
                    initialView: 'dayGridMonth',
                    headerToolbar: {
                        left: 'prev,next today',
                        center: 'title',
                        right: 'dayGridMonth,timeGridWeek,timeGridDay'
                    },
                    events: [
                        <?php foreach ($appointments as $appointment): ?>
                        {
                            title: '<?= addslashes($appointment["patient_name"]) ?>',
                            start: '<?= $appointment["date"] ?>T<?= $appointment["time"] ?>',
                            color: '<?= $appointment["status"] === "Scheduled" ? "#4e73df" : 
                                    ($appointment["status"] === "Completed" ? "#1cc88a" : "#e74a3b") ?>',
                            extendedProps: {
                                status: '<?= $appointment["status"] ?>',
                                notes: '<?= addslashes($appointment["notes"]) ?>'
                            }
                        }
                        <?php endforeach; ?>
                    ]
                    eventClick: function(info) {
                        Swal.fire({
                            title: 'Appointment Details',
                            html: `
                                <div class="text-start">
                                    <p><strong>Patient:</strong> ${info.event.title}</p>
                                    <p><strong>Date:</strong> ${info.event.start.toLocaleDateString()}</p>
                                    <p><strong>Time:</strong> ${info.event.start.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</p>
                                    <p><strong>Status:</strong> <span class="badge bg-${info.event.extendedProps.status === 'Scheduled' ? 'primary' : 
                                        info.event.extendedProps.status === 'Completed' ? 'success' : 'danger'}">${info.event.extendedProps.status}</span></p>
                                    ${info.event.extendedProps.notes ? `<p><strong>Notes:</strong> ${info.event.extendedProps.notes}</p>` : ''}
                                </div>
                            `,
                            icon: 'info',
                            confirmButtonText: 'Close',
                            showCancelButton: true,
                            cancelButtonText: 'View Full Details'
                        }).then((result) => {
                            if (result.isDismissed && result.dismiss === Swal.DismissReason.cancel) {
                                window.location.href = `patient_details.php?id=${info.event.id}`;
                            }
                        });
                    }
                });
                calendar.render();
            }

            // Logout confirmation
            const logoutBtn = document.getElementById('logoutBtn');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const logoutUrl = this.href;
                    
                    Swal.fire({
                        title: 'Ready to Leave?',
                        text: 'Are you sure you want to logout?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#4e73df',
                        cancelButtonColor: '#858796',
                        confirmButtonText: 'Yes, logout',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = logoutUrl;
                        }
                    });
                });
            }

            // Edit profile button
            const editProfileBtn = document.getElementById('editProfileBtn');
            if (editProfileBtn) {
                editProfileBtn.addEventListener('click', function() {
                    Swal.fire({
                        title: 'Edit Profile',
                        html: `
                            <form id="editProfileForm" class="text-start">
                                <div class="mb-3">
                                    <label for="editName" class="form-label">Name</label>
                                    <input type="text" class="form-control" id="editName" 
                                           value="<?= htmlspecialchars($doctor['name']) ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="editEmail" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="editEmail" 
                                           value="<?= htmlspecialchars($doctor['email']) ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="editPhone" class="form-label">Phone</label>
                                    <input type="tel" class="form-control" id="editPhone" 
                                           value="<?= htmlspecialchars($doctor['phone']) ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="editSpecialization" class="form-label">Specialization</label>
                                    <input type="text" class="form-control" id="editSpecialization" 
                                           value="<?= htmlspecialchars($doctor['specialization']) ?>">
                                </div>
                            </form>
                        `,
                        showCancelButton: true,
                        confirmButtonText: 'Save Changes',
                        cancelButtonText: 'Cancel',
                        focusConfirm: false,
                        preConfirm: () => {
                            return fetch('update_profile.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                },
                                body: `name=${encodeURIComponent(document.getElementById('editName').value)}&email=${encodeURIComponent(document.getElementById('editEmail').value)}&phone=${encodeURIComponent(document.getElementById('editPhone').value)}&specialization=${encodeURIComponent(document.getElementById('editSpecialization').value)}`
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (!data.success) {
                                    throw new Error(data.message || 'Failed to update profile');
                                }
                                return data;
                            })
                            .catch(error => {
                                Swal.showValidationMessage(
                                    `Request failed: ${error}`
                                );
                            });
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            Toast.fire({
                                icon: 'success',
                                title: 'Profile updated successfully!'
                            }).then(() => {
                                location.reload();
                            });
                        }
                    });
                });
            }

            // Change photo button
            const changePhotoBtn = document.getElementById('changePhotoBtn');
            if (changePhotoBtn) {
                changePhotoBtn.addEventListener('click', function() {
                    Swal.fire({
                        title: 'Change Profile Photo',
                        html: `
                            <div class="text-center mb-3">
                                <img id="profilePreview" src="<?= htmlspecialchars($profile_image) ?>" 
                                     class="avatar-lg rounded-circle mb-3" alt="Current Photo">
                                <input type="file" id="profilePhoto" class="form-control" accept="image/*">
                            </div>
                            <div class="progress mb-3 d-none" id="uploadProgress">
                                <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                     role="progressbar" style="width: 0%"></div>
                            </div>
                        `,
                        showCancelButton: true,
                        confirmButtonText: 'Upload Photo',
                        cancelButtonText: 'Cancel',
                        preConfirm: () => {
                            const fileInput = document.getElementById('profilePhoto');
                            if (!fileInput.files || fileInput.files.length === 0) {
                                Swal.showValidationMessage('Please select a photo to upload');
                                return false;
                            }
                            
                            const file = fileInput.files[0];
                            if (file.size > 2 * 1024 * 1024) { // 2MB limit
                                Swal.showValidationMessage('File size must be less than 2MB');
                                return false;
                            }
                            
                            const formData = new FormData();
                            formData.append('profile_photo', file);
                            
                            const progressBar = document.getElementById('uploadProgress');
                            progressBar.classList.remove('d-none');
                            const progressBarInner = progressBar.querySelector('.progress-bar');
                            
                            return fetch('upload_profile_photo.php', {
                                method: 'POST',
                                body: formData,
                                onUploadProgress: (progressEvent) => {
                                    const percentCompleted = Math.round(
                                        (progressEvent.loaded * 100) / progressEvent.total
                                    );
                                    progressBarInner.style.width = `${percentCompleted}%`;
                                }
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (!data.success) {
                                    throw new Error(data.message || 'Failed to upload photo');
                                }
                                return data;
                            })
                            .catch(error => {
                                Swal.showValidationMessage(
                                    `Upload failed: ${error}`
                                );
                            });
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            Toast.fire({
                                icon: 'success',
                                title: 'Profile photo updated!'
                            }).then(() => {
                                location.reload();
                            });
                        }
                    });
                    
                    // Preview image when selected
                    document.getElementById('profilePhoto').addEventListener('change', function(e) {
                        const file = e.target.files[0];
                        if (file) {
                            const reader = new FileReader();
                            reader.onload = function(event) {
                                document.getElementById('profilePreview').src = event.target.result;
                            };
                            reader.readAsDataURL(file);
                        }
                    });
                });
            }

            // Prescription form submission
            const prescriptionForm = document.getElementById('prescriptionForm');
            if (prescriptionForm) {
                prescriptionForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const form = this;
                    
                    Swal.fire({
                        title: 'Confirm Prescription',
                        html: `
                            <div class="text-start">
                                <p><strong>Patient:</strong> ${form.patient_id.options[form.patient_id.selectedIndex].text}</p>
                                <p><strong>Medication:</strong> ${form.medication.value}</p>
                                <p><strong>Dosage:</strong> ${form.dosage.value}</p>
                                ${form.instructions.value ? `<p><strong>Instructions:</strong> ${form.instructions.value}</p>` : ''}
                            </div>
                        `,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Submit Prescription',
                        cancelButtonText: 'Review',
                        focusConfirm: false
                    }).then((result) => {
                        if (result.isConfirmed) {
                            fetch('submit_prescription.php', {
                                method: 'POST',
                                body: new FormData(form)
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    Toast.fire({
                                        icon: 'success',
                                        title: 'Prescription submitted successfully!'
                                    }).then(() => {
                                        form.reset();
                                        // Optionally refresh prescriptions count
                                        // location.reload();
                                    });
                                } else {
                                    Swal.fire(
                                        'Error!',
                                        data.message || 'Failed to submit prescription.',
                                        'error'
                                    );
                                }
                            })
                            .catch(error => {
                                Swal.fire(
                                    'Error!',
                                    'An error occurred while submitting the prescription.',
                                    'error'
                                );
                            });
                        }
                    });
                });
            }

            // Quick prescription button
            const quickPrescriptionBtn = document.getElementById('quickPrescriptionBtn');
            if (quickPrescriptionBtn) {
                quickPrescriptionBtn.addEventListener('click', function() {
                    Swal.fire({
                        title: 'Quick Prescription',
                        html: `
                            <form id="quickPrescriptionForm" class="text-start">
                                <div class="mb-3">
                                    <label class="form-label">Patient</label>
                                    <select class="form-select" id="quickPatient" required>
                                        <option value="">Select Patient</option>
                                        <?php foreach ($patients as $patient): ?>
                                        <option value="<?= $patient['id'] ?>"><?= htmlspecialchars($patient['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Medication</label>
                                    <input type="text" class="form-control" id="quickMedication" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Dosage</label>
                                    <input type="text" class="form-control" id="quickDosage" required>
                                </div>
                            </form>
                        `,
                        showCancelButton: true,
                        confirmButtonText: 'Submit',
                        cancelButtonText: 'Cancel',
                        preConfirm: () => {
                            const patient = document.getElementById('quickPatient').value;
                            const medication = document.getElementById('quickMedication').value;
                            const dosage = document.getElementById('quickDosage').value;
                            
                            if (!patient || !medication || !dosage) {
                                Swal.showValidationMessage('Please fill all fields');
                                return false;
                            }
                            
                            return fetch('quick_prescription.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                },
                                body: `patient_id=${patient}&medication=${encodeURIComponent(medication)}&dosage=${encodeURIComponent(dosage)}&doctor_id=<?= $doctor_id ?>`
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (!data.success) {
                                    throw new Error(data.message || 'Failed to create prescription');
                                }
                                return data;
                            })
                            .catch(error => {
                                Swal.showValidationMessage(
                                    `Request failed: ${error}`
                                );
                            });
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            Toast.fire({
                                icon: 'success',
                                title: 'Prescription created!'
                            }).then(() => {
                                location.reload();
                            });
                        }
                    });
                });
            }

            // Appointment actions
            document.querySelectorAll('.view-appointment').forEach(button => {
                button.addEventListener('click', function() {
                    const appointmentId = this.getAttribute('data-id');
                    // You would fetch appointment details here, but for demo we'll show a simple alert
                    Swal.fire({
                        title: 'Appointment Details',
                        text: 'Detailed view of appointment would be shown here',
                        icon: 'info'
                    });
                });
            });

            document.querySelectorAll('.complete-appointment').forEach(button => {
                button.addEventListener('click', function() {
                    const appointmentId = this.getAttribute('data-id');
                    
                    Swal.fire({
                        title: 'Complete Appointment',
                        text: 'Mark this appointment as completed?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#1cc88a',
                        cancelButtonColor: '#858796',
                        confirmButtonText: 'Yes, complete',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            fetch('complete_appointment.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                },
                                body: `appointment_id=${appointmentId}`
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    Toast.fire({
                                        icon: 'success',
                                        title: 'Appointment marked as completed!'
                                    }).then(() => {
                                        location.reload();
                                    });
                                } else {
                                    Swal.fire(
                                        'Error!',
                                        data.message || 'Failed to complete appointment.',
                                        'error'
                                    );
                                }
                            })
                            .catch(error => {
                                Swal.fire(
                                    'Error!',
                                    'An error occurred while completing the appointment.',
                                    'error'
                                );
                            });
                        }
                    });
                });
            });

            document.querySelectorAll('.cancel-appointment').forEach(button => {
                button.addEventListener('click', function() {
                    const appointmentId = this.getAttribute('data-id');
                    
                    Swal.fire({
                        title: 'Cancel Appointment',
                        html: `
                            <p>Are you sure you want to cancel this appointment?</p>
                            <div class="form-floating mb-3">
                                <textarea class="form-control" id="cancelReason" 
                                          placeholder="Reason for cancellation"></textarea>
                                <label for="cancelReason">Reason (optional)</label>
                            </div>
                        `,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#e74a3b',
                        cancelButtonColor: '#858796',
                        confirmButtonText: 'Yes, cancel',
                        cancelButtonText: 'No, keep',
                        preConfirm: () => {
                            return {
                                reason: document.getElementById('cancelReason').value
                            };
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            const reason = result.value.reason;
                            
                            fetch('cancel_appointment.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                },
                                body: `appointment_id=${appointmentId}&reason=${encodeURIComponent(reason)}`
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    Toast.fire({
                                        icon: 'success',
                                        title: 'Appointment cancelled!'
                                    }).then(() => {
                                        location.reload();
                                    });
                                } else {
                                    Swal.fire(
                                        'Error!',
                                        data.message || 'Failed to cancel appointment.',
                                        'error'
                                    );
                                }
                            })
                            .catch(error => {
                                Swal.fire(
                                    'Error!',
                                    'An error occurred while cancelling the appointment.',
                                    'error'
                                );
                            });
                        }
                    });
                });
            });

            // Referral actions
            document.querySelectorAll('.view-referral-notes').forEach(button => {
                button.addEventListener('click', function() {
                    const notes = this.getAttribute('data-notes');
                    Swal.fire({
                        title: 'Referral Notes',
                        text: notes || 'No notes available for this referral',
                        icon: 'info'
                    });
                });
            });

            document.querySelectorAll('.accept-referral').forEach(button => {
                button.addEventListener('click', function() {
                    const referralId = this.getAttribute('data-id');
                    
                    Swal.fire({
                        title: 'Accept Referral',
                        text: 'Are you sure you want to accept this referral?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#1cc88a',
                        cancelButtonColor: '#858796',
                        confirmButtonText: 'Yes, accept',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            fetch('update_referral.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                },
                                body: `referral_id=${referralId}&status=accepted`
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    Toast.fire({
                                        icon: 'success',
                                        title: 'Referral accepted!'
                                    }).then(() => {
                                        location.reload();
                                    });
                                } else {
                                    Swal.fire(
                                        'Error!',
                                        data.message || 'Failed to accept referral.',
                                        'error'
                                    );
                                }
                            })
                            .catch(error => {
                                Swal.fire(
                                    'Error!',
                                    'An error occurred while accepting the referral.',
                                    'error'
                                );
                            });
                        }
                    });
                });
            });

            document.querySelectorAll('.reject-referral').forEach(button => {
                button.addEventListener('click', function() {
                    const referralId = this.getAttribute('data-id');
                    
                    Swal.fire({
                        title: 'Reject Referral',
                        html: `
                            <p>Are you sure you want to reject this referral?</p>
                            <div class="form-floating mb-3">
                                <textarea class="form-control" id="rejectReason" 
                                          placeholder="Reason for rejection"></textarea>
                                <label for="rejectReason">Reason (optional)</label>
                            </div>
                        `,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#e74a3b',
                        cancelButtonColor: '#858796',
                        confirmButtonText: 'Yes, reject',
                        cancelButtonText: 'Cancel',
                        preConfirm: () => {
                            return {
                                reason: document.getElementById('rejectReason').value
                            };
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            const reason = result.value.reason;
                            
                            fetch('update_referral.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                },
                                body: `referral_id=${referralId}&status=rejected&reason=${encodeURIComponent(reason)}`
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    Toast.fire({
                                        icon: 'success',
                                        title: 'Referral rejected!'
                                    }).then(() => {
                                        location.reload();
                                    });
                                } else {
                                    Swal.fire(
                                        'Error!',
                                        data.message || 'Failed to reject referral.',
                                        'error'
                                    );
                                }
                            })
                            .catch(error => {
                                Swal.fire(
                                    'Error!',
                                    'An error occurred while rejecting the referral.',
                                    'error'
                                );
                            });
                        }
                    });
                });
            });

            // Continue treatment button
            document.querySelectorAll('.continue-treatment').forEach(button => {
                button.addEventListener('click', function() {
                    const patientId = this.getAttribute('data-id');
                    
                    Swal.fire({
                        title: 'Continue Treatment',
                        text: 'Start treatment for this patient?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#4e73df',
                        cancelButtonColor: '#858796',
                        confirmButtonText: 'Yes, continue',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = `continue_treatment.php?patient_id=${patientId}`;
                        }
                    });
                });
            });

            // New referral button
            const newReferralBtn = document.getElementById('newReferralBtn');
            if (newReferralBtn) {
                newReferralBtn.addEventListener('click', function() {
                    Swal.fire({
                        title: 'New Referral',
                        html: `
                            <form id="newReferralForm" class="text-start">
                                <div class="mb-3">
                                    <label class="form-label">Patient</label>
                                    <select class="form-select" id="referralPatient" required>
                                        <option value="">Select Patient</option>
                                        <?php 
                                        $conn = new mysqli($servername, $username, $password, $dbname);
                                        $patients = $conn->query("SELECT id, name FROM patients")->fetch_all(MYSQLI_ASSOC);
                                        foreach ($patients as $patient): ?>
                                        <option value="<?= $patient['id'] ?>"><?= htmlspecialchars($patient['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Referred To</label>
                                    <select class="form-select" id="referredDoctor" required>
                                        <option value="">Select Doctor</option>
                                        <?php 
                                        $doctors = $conn->query("SELECT id, name, specialization FROM doctors WHERE id != $doctor_id")->fetch_all(MYSQLI_ASSOC);
                                        foreach ($doctors as $doc): ?>
                                        <option value="<?= $doc['id'] ?>">Dr. <?= htmlspecialchars($doc['name']) ?> (<?= htmlspecialchars($doc['specialization']) ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Notes</label>
                                    <textarea class="form-control" id="referralNotes" rows="3"></textarea>
                                </div>
                            </form>
                        `,
                        showCancelButton: true,
                        confirmButtonText: 'Submit Referral',
                        cancelButtonText: 'Cancel',
                        preConfirm: () => {
                            const patient = document.getElementById('referralPatient').value;
                            const doctor = document.getElementById('referredDoctor').value;
                            const notes = document.getElementById('referralNotes').value;
                            
                            if (!patient || !doctor) {
                                Swal.showValidationMessage('Please select both patient and doctor');
                                return false;
                            }
                            
                            return fetch('create_referral.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                },
                                body: `patient_id=${patient}&referred_doctor_id=${doctor}&notes=${encodeURIComponent(notes)}&referring_doctor_id=<?= $doctor_id ?>`
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (!data.success) {
                                    throw new Error(data.message || 'Failed to create referral');
                                }
                                return data;
                            })
                            .catch(error => {
                                Swal.showValidationMessage(
                                    `Request failed: ${error}`
                                );
                            });
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            Toast.fire({
                                icon: 'success',
                                title: 'Referral created successfully!'
                            }).then(() => {
                                location.reload();
                            });
                        }
                    });
                });
            }

            // Create first referral button (shown when no referrals exist)
            const createFirstReferralBtn = document.getElementById('createFirstReferralBtn');
            if (createFirstReferralBtn) {
                createFirstReferralBtn.addEventListener('click', function() {
                    newReferralBtn.click(); // Trigger the same functionality as new referral button
                });
            }

            // Refresh appointments button
            const refreshAppointmentsBtn = document.getElementById('refreshAppointmentsBtn');
            if (refreshAppointmentsBtn) {
                refreshAppointmentsBtn.addEventListener('click', function() {
                    // Show loading state
                    const originalText = this.innerHTML;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Refreshing...';
                    this.disabled = true;
                    
                    // Simulate refresh (in a real app, you might fetch new data)
                    setTimeout(() => {
                        this.innerHTML = originalText;
                        this.disabled = false;
                        Toast.fire({
                            icon: 'success',
                            title: 'Appointments refreshed!'
                        });
                    }, 1500);
                });
            }

            // Quick actions buttons
            const quickConsultationBtn = document.getElementById('quickConsultationBtn');
            if (quickConsultationBtn) {
                quickConsultationBtn.addEventListener('click', function() {
                    Swal.fire({
                        title: 'Start Consultation',
                        html: `
                            <form id="quickConsultationForm" class="text-start">
                                <div class="mb-3">
                                    <label class="form-label">Patient</label>
                                    <select class="form-select" id="consultationPatient" required>
                                        <option value="">Select Patient</option>
                                        <?php foreach ($patients as $patient): ?>
                                        <option value="<?= $patient['id'] ?>"><?= htmlspecialchars($patient['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Consultation Type</label>
                                    <select class="form-select" id="consultationType" required>
                                        <option value="">Select Type</option>
                                        <option value="Follow-up">Follow-up</option>
                                        <option value="New Issue">New Issue</option>
                                        <option value="Chronic Care">Chronic Care</option>
                                        <option value="Preventive Care">Preventive Care</option>
                                    </select>
                                </div>
                            </form>
                        `,
                        showCancelButton: true,
                        confirmButtonText: 'Start Consultation',
                        cancelButtonText: 'Cancel',
                        preConfirm: () => {
                            const patient = document.getElementById('consultationPatient').value;
                            const type = document.getElementById('consultationType').value;
                            
                            if (!patient || !type) {
                                Swal.showValidationMessage('Please fill all fields');
                                return false;
                            }
                            
                            return {
                                patient: patient,
                                type: type
                            };
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = `consult_patient.php?patient_id=${result.value.patient}&type=${encodeURIComponent(result.value.type)}`;
                        }
                    });
                });
            }

            const quickReferralBtn = document.getElementById('quickReferralBtn');
            if (quickReferralBtn) {
                quickReferralBtn.addEventListener('click', function() {
                    newReferralBtn.click(); // Reuse the new referral functionality
                });
            }

            const quickNoteBtn = document.getElementById('quickNoteBtn');
            if (quickNoteBtn) {
                quickNoteBtn.addEventListener('click', function() {
                    Swal.fire({
                        title: 'Add Clinical Note',
                        html: `
                            <form id="quickNoteForm" class="text-start">
                                <div class="mb-3">
                                    <label class="form-label">Patient</label>
                                    <select class="form-select" id="notePatient" required>
                                        <option value="">Select Patient</option>
                                        <?php foreach ($patients as $patient): ?>
                                        <option value="<?= $patient['id'] ?>"><?= htmlspecialchars($patient['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Note</label>
                                    <textarea class="form-control" id="clinicalNote" rows="4" required></textarea>
                                </div>
                            </form>
                        `,
                        showCancelButton: true,
                        confirmButtonText: 'Save Note',
                        cancelButtonText: 'Cancel',
                        preConfirm: () => {
                            const patient = document.getElementById('notePatient').value;
                            const note = document.getElementById('clinicalNote').value;
                            
                            if (!patient || !note) {
                                Swal.showValidationMessage('Please fill all fields');
                                return false;
                            }
                            
                            return fetch('add_clinical_note.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                },
                                body: `patient_id=${patient}&note=${encodeURIComponent(note)}&doctor_id=<?= $doctor_id ?>`
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (!data.success) {
                                    throw new Error(data.message || 'Failed to save note');
                                }
                                return data;
                            })
                            .catch(error => {
                                Swal.showValidationMessage(
                                    `Request failed: ${error}`
                                );
                            });
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            Toast.fire({
                                icon: 'success',
                                title: 'Clinical note saved!'
                            });
                        }
                    });
                });
            }
        });
    </script>
</body>
</html>