<?php
// Registration page
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

require_once "../config/db.php";
require_once "../includes/csrf.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verify_csrf_token();
    
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    
    // validation
    if (empty($username) || empty($email) || empty($password) || empty($full_name)) {
        $error = "All fields are required.";
    } elseif (strlen($username) < 3) {
        $error = "Username must be at least 3 characters long.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // check if username exists
        $check_username = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
        $check_username->bind_param("s", $username);
        $check_username->execute();
        $result_username = $check_username->get_result();
        
        if ($result_username->num_rows > 0) {
            $error = "Username already exists. Please choose another.";
        } else {
            // check if email exists
            $check_email = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
            $check_email->bind_param("s", $email);
            $check_email->execute();
            $result_email = $check_email->get_result();
            
            if ($result_email->num_rows > 0) {
                $error = "Email already registered. Please use another email.";
            } else {
                // hash password and insert
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                $stmt = $conn->prepare(
                    "INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, 'student')"
                );
                $stmt->bind_param("ssss", $username, $email, $hashed_password, $full_name);
                
                if ($stmt->execute()) {
                    header("Location: login.php?registered=1");
                    exit();
                } else {
                    $error = "Registration failed. Please try again.";
                }
                $stmt->close();
            }
            $check_email->close();
        }
        $check_username->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Hostel Booking System</title>
    <link rel="stylesheet" href="../assets/style.css">
    <style>
        .register-container {
            max-width: 500px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .register-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .register-header h1 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        .register-header p {
            color: #7f8c8d;
        }
        .password-requirements {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 5px;
        }
    </style>
</head>
<body>

<div class="register-container">
    <div class="register-header">
        <h1>📝 Create Account</h1>
        <p>Register for Hostel Booking System</p>
    </div>

    <?php if ($error): ?>
        <div class="message error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="register.php">
        <?php csrf_field(); ?>
        
        <div class="form-group">
            <label>Full Name: *</label>
            <input type="text" name="full_name" placeholder="Enter your full name" 
                   value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label>Username: *</label>
            <input type="text" name="username" placeholder="Choose a username (min 3 characters)" 
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" minlength="3" required>
            <small>This will be used to login</small>
        </div>

        <div class="form-group">
            <label>Email: *</label>
            <input type="email" name="email" placeholder="Enter your email address" 
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label>Password: *</label>
            <input type="password" name="password" placeholder="Create a password (min 6 characters)" 
                   minlength="6" required>
            <div class="password-requirements">
                Minimum 6 characters
            </div>
        </div>

        <div class="form-group">
            <label>Confirm Password: *</label>
            <input type="password" name="confirm_password" placeholder="Re-enter your password" 
                   minlength="6" required>
        </div>

        <button type="submit" class="btn btn-success" style="width: 100%;">✅ Register</button>
    </form>

    <div style="text-align: center; margin-top: 20px;">
        <p>Already have an account? <a href="login.php">Login here</a></p>
    </div>
</div>

</body>
</html>
