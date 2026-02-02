<?php
// Login page
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

require_once "../config/db.php";
require_once "../includes/csrf.php";

$error = "";
$success = "";

if (isset($_GET['logout'])) {
    $success = "You have been successfully logged out.";
}

if (isset($_GET['timeout'])) {
    $error = "Your session has expired. Please login again.";
}

if (isset($_GET['registered'])) {
    $success = "Registration successful! You can now login.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf_token();
    
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password.";
    } else {
        // check database
        $stmt = $conn->prepare("SELECT user_id, username, password, full_name, role FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                // login successful
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['last_activity'] = time();
                $_SESSION['created'] = time();
                
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid username or password.";
            }
        } else {
            $error = "Invalid username or password.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Hostel Booking System</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .login-container {
            max-width: 400px;
            margin: 100px auto;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header h1 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        .login-header p {
            color: #7f8c8d;
        }
    </style>
</head>
<body>

<div class="login-container">
    <div class="login-header">
        <h1>🏨 Hostel Booking</h1>
        <p>Please login to continue</p>
    </div>

    <?php if ($error): ?>
        <div class="message error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="message success">✅ <?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <?php csrf_field(); ?>
        
        <div class="form-group">
            <label>Username:</label>
            <input type="text" name="username" placeholder="Enter your username" 
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
        </div>

        <div class="form-group">
            <label>Password:</label>
            <input type="password" name="password" placeholder="Enter your password" required>
        </div>

        <button type="submit" class="btn btn-success" style="width: 100%;">🔐 Login</button>
    </form>

    <div style="text-align: center; margin-top: 20px;">
        <p>Don't have an account? <a href="register.php">Register here</a></p>
    </div>

    

</body>
</html>
