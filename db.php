<?php
// db.php - Enhanced Database Connection File
$host = 'localhost';   // Database host
$db = 'medical_db';    // Database name
$user = 'root';        // Database username
$pass = '';            // Database password
$charset = 'utf8mb4';   // Recommended charset

// Set PDO options
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false, // Important for security
    PDO::ATTR_PERSISTENT         => false, // Consider `true` for potential performance in production
];

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

try {
    // Create a new PDO instance
    $pdo = new PDO($dsn, $user, $pass, $options);

    // Test connection by running a simple query
    $pdo->query("SELECT 1");

} catch (PDOException $e) {
    // Log the error securely instead of displaying it
    error_log("Database connection error: " . $e->getMessage());

    // Show generic error message
    die("Could not connect to the database. Please try again later.");
}

// Function to safely prepare statements
function prepare_query($sql) {
    global $pdo;
    try {
        return $pdo->prepare($sql);
    } catch (PDOException $e) {
        error_log("Query preparation error: " . $e->getMessage());
        return false;
    }
}

// Create tables if they don't exist (run this once)
function create_tables_if_needed() {
    global $pdo;

    $tables = [
        "admins" => "CREATE TABLE IF NOT EXISTS admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            name VARCHAR(100) NOT NULL,
            is_active BOOLEAN DEFAULT TRUE,
            remember_token VARCHAR(64) NULL,
            token_expiry DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        "admin_login_logs" => "CREATE TABLE IF NOT EXISTS admin_login_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            admin_id INT NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            user_agent TEXT NOT NULL,
            login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        "admin_login_attempts" => "CREATE TABLE IF NOT EXISTS admin_login_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_email (email),
            INDEX idx_time (attempt_time)
        ) ENGINE=InnoDB"
    ];

    foreach ($tables as $table => $sql) {
        try {
            $pdo->exec($sql);
        } catch (PDOException $e) {
            error_log("Table creation error ($table): " . $e->getMessage());
        }
    }
}

// Uncomment this line to create tables when needed (run once then comment out)
// create_tables_if_needed();

// Function to create initial admin (run once then comment out)
function create_initial_admin() {
    global $pdo;

    $email = 'admin@example.com';
    $password = password_hash('admin123', PASSWORD_DEFAULT);
    $name = 'System Administrator';

    try {
        // Check if an admin already exists
        $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM admins");
        $stmt_check->execute();
        $admin_count = $stmt_check->fetchColumn();

        if ($admin_count === '0') {
            $stmt = $pdo->prepare("INSERT INTO admins (email, password, name) VALUES (?, ?, ?)");
            $stmt->execute([$email, $password, $name]);
            return true;
        } else {
            error_log("Initial admin not created: An admin account already exists.");
            return false;
        }
    } catch (PDOException $e) {
        error_log("Admin creation error: " . $e->getMessage());
        return false;
    }
}

// Uncomment this line to create initial admin if no admins exist (run once then comment out)
create_initial_admin();
?>