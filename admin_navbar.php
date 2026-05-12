<nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #1a8cff, #20c997);">
    <div class="container">
        <a class="navbar-brand" href="admin_dashboard.php">
            <i class="fas fa-hospital me-2"></i>MediCare Admin
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="admin_dashboard.php"><i class="fas fa-tachometer-alt me-1"></i>Dashboard</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="patient_record.php"><i class="fas fa-procedures me-1"></i>Patients</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="doctor_management.php"><i class="fas fa-user-md me-1"></i>Doctors</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="appointment_admin.php"><i class="fas fa-calendar-check me-1"></i>Appointments</a>
                </li>
            </ul>
            
            <div class="d-flex align-items-center">
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-white text-decoration-none dropdown-toggle" 
                       id="adminDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <img src="../uploads/admin_avatar.png" alt="Admin" width="32" height="32" class="rounded-circle me-2">
                        <strong><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Admin') ?></strong>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end">
                        <li><a class="dropdown-item" href="admin_profile.php"><i class="fas fa-user-cog me-2"></i>Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Log Out</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>