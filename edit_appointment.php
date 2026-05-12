<?php
session_start();
if (!isset($_SESSION['doctor_id'])) {
    header("Location: login.php");
    exit();
}

$doctor_id = $_SESSION['doctor_id'];
$appointments = [];

// Database connection
$servername = "localhost";
$username = "your_username";  // Replace with your database username
$password = "your_password";  // Replace with your database password
$dbname = "medical_db";  // Replace with your database name

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch appointments associated with the doctor
$stmt = $conn->prepare("SELECT a.id, a.date, a.time, p.name, a.status FROM appointments a JOIN patients p ON a.patient_id = p.id WHERE p.doctor_id = ?");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $appointments[] = $row;
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
 
    <!-- Bootstrap CSS -->
    <link href="bootstrap.min.css" rel="stylesheet">
    <link href="bootstrap.css" rel="stylesheet">
    <!--font awesome-->
    <link href="all.css" rel="stylesheet">
    <link href="all.min.css" rel="stylesheet">
>
    <title>Manage Appointments</title>
    <style>
        body {
            background-image: url('background.avif');
            background-color: #f8f9fa; /* Light background color */
        }
        .container {
            margin-top: 20px;
        }
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-light shadow-sm">
    <div class="container">
        <a class="navbar-brand" href="#">🏥 MediCare</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="doctor_dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link active" href="#">Manage Appointments</a></li>
                <li class="nav-item"><a class="nav-link" href="#">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container">
    <h2 class="text-center">Manage Appointments</h2>

    <!-- Display success message if available -->
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-success" role="alert">
            <?php echo $_SESSION['message']; ?>
            <script>
                setTimeout(function() {
                    window.location.href = 'manage_appointments.php'; // Redirect after 5 seconds
                }, 5000); // 5000 milliseconds = 5 seconds
            </script>
        </div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Appointment ID</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Patient Name</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($appointments) > 0): ?>
                        <?php foreach ($appointments as $appointment): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($appointment['id']); ?></td>
                                <td><?php echo htmlspecialchars($appointment['date']); ?></td>
                                <td><?php echo htmlspecialchars($appointment['time']); ?></td>
                                <td><?php echo htmlspecialchars($appointment['name']); ?></td>
                                <td><?php echo htmlspecialchars($appointment['status']); ?></td>
                                <td>
                                    <a href="edit_appointment.php?id=<?php echo $appointment['id']; ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <a href="delete_appointment.php?id=<?php echo $appointment['id']; ?>" class="btn btn-danger btn-sm">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center">No appointments found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <div class="text-end">
                <a href="add_appointment.php" class="btn btn-success">Add Appointment</a>
            </div>
        </div>
    </div>
</div>
    <!-- Bootstrap 5 JS -->
    <script src="bootstrap.min.js"></script>
    <script src="bootstrap.js"></script>
        <!--awesome 6 JS-->
        <script src="all.js"></script>
    <script src="all.min.js"></script>

</body>
</html>