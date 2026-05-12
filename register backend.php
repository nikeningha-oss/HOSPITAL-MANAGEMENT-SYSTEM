$doctor_type = $_POST['doctor_type'];

// Modify the prepared statement to include the doctor type
$stmt = $conn->prepare("INSERT INTO doctors (email, password, specialty) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $email, $password, $doctor_type);