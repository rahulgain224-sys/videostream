<?php
require_once 'config.php';

echo "<h1>Admin Account Debug</h1>";

try {
    // Check if admins table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'admins'");
    $tableExists = $stmt->rowCount() > 0;
    
    if (!$tableExists) {
        echo "<p style='color: red;'>❌ Admins table does not exist. Creating it now...</p>";
        $pdo->exec("CREATE TABLE admins (
            id INT PRIMARY KEY AUTO_INCREMENT,
            username VARCHAR(100) NOT NULL UNIQUE,
            email VARCHAR(200) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        echo "<p style='color: green;'>✅ Admins table created.</p>";
    } else {
        echo "<p style='color: green;'>✅ Admins table exists.</p>";
    }
    
    // Check existing admins
    $stmt = $pdo->query("SELECT id, username, email FROM admins");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h2>Existing Admin Accounts:</h2>";
    if (empty($admins)) {
        echo "<p style='color: red;'>❌ No admin accounts found.</p>";
    } else {
        echo "<ul>";
        foreach ($admins as $admin) {
            echo "<li>ID: {$admin['id']}, Username: {$admin['username']}, Email: {$admin['email']}</li>";
        }
        echo "</ul>";
    }
    
    // Create/reset admin account
    echo "<h2>Reset Admin Account:</h2>";
    echo "<form method='POST'>";
    echo "<input type='text' name='username' placeholder='Username' value='admin' required style='padding: 10px; margin: 5px;'>";
    echo "<input type='email' name='email' placeholder='Email' value='admin@example.com' required style='padding: 10px; margin: 5px;'>";
    echo "<input type='password' name='password' placeholder='New Password' value='admin123' required style='padding: 10px; margin: 5px;'>";
    echo "<button type='submit' name='create_admin' style='padding: 10px 20px; background: #e50914; color: white; border: none; cursor: pointer;'>Create/Reset Admin</button>";
    echo "</form>";
    
    if (isset($_POST['create_admin'])) {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);
        
        // Delete existing admin with same email
        $stmt = $pdo->prepare("DELETE FROM admins WHERE email = ?");
        $stmt->execute([$email]);
        
        // Create new admin
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO admins (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$username, $email, $hash]);
        
        echo "<p style='color: green; font-weight: bold;'>✅ Admin account created/reset successfully!</p>";
        echo "<p><strong>Username:</strong> $username</p>";
        echo "<p><strong>Email:</strong> $email</p>";
        echo "<p><strong>Password:</strong> $password</p>";
        echo "<p><a href='login.php' style='color: #e50914;'>Go to Login →</a></p>";
        echo "<p style='color: red;'><strong>IMPORTANT:</strong> Delete debug_admin.php after use!</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
