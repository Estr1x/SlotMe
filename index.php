<?php
require_once 'config/db.php';

// Redirect already authenticated users to their role dashboard
if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    $dest = match ($_SESSION['role']) {
        'admin' => 'admin_dashboard.php',
        'lecturer' => 'lecturer_dashboard.php',
        default => 'student_dashboard.php'
    };
    header("Location: " . $dest);
    exit;
}

$error = '';
if (isset($_GET['deactivated'])) {
    $error = "Your account has been deactivated. Please contact the Administrator.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address format.";
    } else {
        $stmt = $conn->prepare("SELECT id, name, password, role, is_active FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                if ((int)$user['is_active'] !== 1) {
                    $error = "Your account is deactivated. Please contact the Administrator.";
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$user['id'];
                    $_SESSION['name'] = $user['name'];
                    $_SESSION['role'] = $user['role'];

                    $dest = match ($user['role']) {
                        'admin' => 'admin_dashboard.php',
                        'lecturer' => 'lecturer_dashboard.php',
                        default => 'student_dashboard.php'
                    };
                    header("Location: " . $dest);
                    exit;
                }
            } else {
                $error = "Invalid email or password.";
            }
        } else {
            $error = "Invalid email or password.";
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
    <title>UC-01 Log In | Student Consultation Booking System</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="auth-box">
    <h2 style="margin-bottom: 0.35rem; color: #1e3a8a;">Student Consultation Booking System</h2>
    <p class="text-muted" style="margin-bottom: 1.25rem;">Sign in to access your Student, Lecturer, or Administrator portal.</p>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" placeholder="e.g. ali@student.uum.edu.my" required>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Enter your password" required>
        </div>
        <button type="submit" style="width: 100%;">Log In</button>
    </form>

    <p style="margin-top: 1rem; font-size: 0.9rem;">
        New student? <a href="register.php">Create a student account</a>
    </p>

    <div style="margin-top: 1.25rem; padding-top: 0.85rem; border-top: 1px solid #e2e8f0;" class="text-muted">
        <strong>Demo Accounts (Password: <code>password</code>)</strong><br>
        Admin: <code>admin@uum.edu.my</code><br>
        Lecturer: <code>ahmad@uum.edu.my</code><br>
        Student 1: <code>ali@student.uum.edu.my</code><br>
        Student 2: <code>aina@student.uum.edu.my</code>
    </div>
</div>
</body>
</html>
