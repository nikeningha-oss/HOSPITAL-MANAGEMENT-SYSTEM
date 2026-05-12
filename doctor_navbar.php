<nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #1a8cff, #20c997);">
    <div class="container">
        <a class="navbar-brand" href="doctor_dashboard.php">
            <i class="fas fa-user-md me-2"></i>MediCare Doctor
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#doctorNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="doctorNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="doctor_dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="view_patients.php"><i class="fas fa-procedures me-1"></i>My Patients</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="doctor_appointments.php"><i class="fas fa-calendar-check me-1"></i>Appointments</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="prescription_management.php"><i class="fas fa-prescription me-1"></i>Prescriptions</a>
                </li>
            </ul>
            
            <div class="d-flex align-items-center">
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" 
                       id="doctorDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <img src="../uploads/doctor_avatar.png" alt="Doctor" width="32" height="32" class="rounded-circle me-2">
                        <strong>Dr. <?= htmlspecialchars($_SESSION['doctor_name'] ?? 'Doctor') ?></strong>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end">
                        <li><a class="dropdown-item" href="doctor_profile.php"><i class="fas fa-user-md me-2"></i>Profile</a></li>
                        <li><a class="dropdown-item" href="doctor_schedule.php"><i class="fas fa-clock me-2"></i>Schedule</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Log Out</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>