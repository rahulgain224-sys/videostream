<?php
require_once 'config.php';

try {
    // Create admins table
    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(100) NOT NULL UNIQUE,
        email VARCHAR(200) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Check if admin already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM admins WHERE username = ?");
    $stmt->execute(['admin']);
    $count = $stmt->fetchColumn();
    
    if ($count > 0) {
        echo "Admin account already exists.<br>";
        echo "Username: admin<br>";
        echo "Password: admin123<br>";
        echo "<br><a href='login.php'>Go to Login</a>";
    } else {
        // Create admin account
        $hash = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO admins (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute(['admin', 'admin@example.com', $hash]);
        
        echo "Admin account created successfully!<br>";
        echo "Username: admin<br>";
        echo "Password: admin123<br>";
        echo "<br><strong>IMPORTANT:</strong> Delete this file (setup_admin.php) after use for security.<br>";
        echo "<br><a href='login.php'>Go to Login</a>";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
