<?php
require 'db.php';

try {
    // Create tables
    $tables = [
        "admins" => "CREATE TABLE IF NOT EXISTS admins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            name VARCHAR(100) NOT NULL,
            is_active BOOLEAN DEFAULT TRUE,
            last_login DATETIME NULL,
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
            email VARCHAR(100) NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_email (email),
            INDEX idx_time (attempt_time)
        ) ENGINE=InnoDB"
    ];

    foreach ($tables as $table => $sql) {
        $pdo->exec($sql);
        echo "Table '{$table}' created successfully.<br>";
    }

    // Create initial admin account if none exists
    $stmt = $pdo->query("SELECT COUNT(*) FROM admins");
    $adminCount = $stmt->fetchColumn();

    if ($adminCount == 0) {
        $username = 'admin';
        $email = 'admin@example.com';
        $password = password_hash('admin123', PASSWORD_DEFAULT);
        $name = 'System Administrator';

        $stmt = $pdo->prepare("INSERT INTO admins (username, email, password, name) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $email, $password, $name]);
        
        echo "Default admin account created:<br>";
        echo "Username: admin<br>Password: admin123<br>";
        echo "<strong>IMPORTANT:</strong> Change this password immediately after login!";
    } else {
        echo "Admin accounts already exist in the database.";
    }

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Database Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
    <div class="container">
        <h1 class="mb-4">Database Setup Complete</h1>
        <div class="alert alert-success">
            The database tables have been created successfully.
        </div>
        <a href="Admin_login.php" class="btn btn-primary">Go to Login Page</a>
    </div>
</body>
</html>