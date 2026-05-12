<?php
// medical_db.php - Admin-specific database connection

// Database configuration
$host = 'localhost';   // Database host
$db   = 'medical_db';  // Database name
$user = 'root';        // Database username
$pass = '';            // Database password
$charset = 'utf8mb4';  // Recommended charset

// Set PDO options
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false, // Important for security
    PDO::ATTR_PERSISTENT         => false, // Consider `true` for production if needed
];

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

try {
    // Create a new PDO instance
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // Test connection by running a simple query
    $pdo->query("SELECT 1");

} catch (PDOException $e) {
    // Log the error securely instead of displaying it
    error_log("Admin Database connection error: " . $e->getMessage());
    
    // Show generic error message
    die("Could not connect to the database. Please try again later.");
}

// Admin-specific helper functions
function admin_table_exists($pdo, $tableName) {
    try {
        $result = $pdo->query("SELECT 1 FROM $tableName LIMIT 1");
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

function verify_admin_credentials($pdo, $email, $password) {
    try {
        $stmt = $pdo->prepare("SELECT id, username, email, password, name, is_active FROM admins WHERE email = ?");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();
        
        if ($admin && password_verify($password, $admin['password'])) {
            return $admin;
        }
        return false;
    } catch (PDOException $e) {
        error_log("Admin credential verification failed: " . $e->getMessage());
        return false;
    }
}
?>