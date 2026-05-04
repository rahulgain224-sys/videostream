<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_email = trim($_POST['email']);
    $new_password = trim($_POST['password']);
    
    if (!empty($new_email) && !empty($new_password)) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        try {
            // Update existing admin or create new one
            $stmt = $pdo->prepare("UPDATE admins SET email = :email, password = :password WHERE username = 'admin'");
            $stmt->bindParam(':email', $new_email);
            $stmt->bindParam(':password', $hashed_password);
            $stmt->execute();
            
            $message = 'Password updated successfully! You can now login.';
            $messageType = 'success';
        } catch (PDOException $e) {
            $message = 'Error updating password: ' . $e->getMessage();
            $messageType = 'danger';
        }
    } else {
        $message = 'Please fill in all fields.';
        $messageType = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Admin Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #141414;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .reset-container {
            background-color: #1a1a1a;
            padding: 40px;
            border-radius: 10px;
            max-width: 400px;
            width: 100%;
        }
        .reset-container h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #e50914;
        }
        .form-control {
            background-color: #2a2a2a;
            border: 1px solid #444;
            color: #ffffff;
        }
        .form-control:focus {
            background-color: #2a2a2a;
            border-color: #e50914;
            color: #ffffff;
        }
        .btn-reset {
            background-color: #e50914;
            border: none;
            width: 100%;
            padding: 12px;
            font-weight: 600;
        }
        .btn-reset:hover {
            background-color: #b20710;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <h2>Reset Admin Password</h2>
        
        <?php if (isset($message)): ?>
            <div class="alert alert-<?php echo htmlspecialchars($messageType); ?> alert-dismissible fade show" role="alert">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="mb-3">
                <label for="email" class="form-label">New Email</label>
                <input type="email" class="form-control" id="email" name="email" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">New Password</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-reset">Update Password</button>
        </form>
        
        <div class="mt-3 text-center">
            <a href="login.php" style="color: #e50914; text-decoration: none;">Back to Login</a>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
