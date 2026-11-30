<?php
require_once 'config/auth.php';
requireRole('admin');

$target_id = intval($_GET['id'] ?? 0);
$error = '';

$stmt = $conn->prepare("SELECT id, name, email, role, is_active FROM users WHERE id = ?");
$stmt->bind_param("i", $target_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    header("Location: admin_dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? $user['role'];
    $new_password = $_POST['new_password'] ?? '';

    if (empty($name) || empty($email)) {
        $error = "Name and email are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (!in_array($role, ['student', 'lecturer', 'admin'], true)) {
        $error = "Invalid role.";
    } else {
        // Check email uniqueness excluding current user
        $check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->bind_param("si", $email, $target_id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "Another account is already using this email address.";
        } else {
            if (!empty($new_password)) {
                if (strlen($new_password) < 6) {
                    $error = "New password must be at least 6 characters.";
                } else {
                    $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                    $upd = $conn->prepare("UPDATE users SET name = ?, email = ?, role = ?, password = ? WHERE id = ?");
                    $upd->bind_param("ssssi", $name, $email, $role, $hashed, $target_id);
                    $upd->execute();
                    $upd->close();
                    header("Location: admin_dashboard.php");
                    exit;
                }
            } else {
                $upd = $conn->prepare("UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?");
                $upd->bind_param("sssi", $name, $email, $role, $target_id);
                $upd->execute();
                $upd->close();
                header("Location: admin_dashboard.php");
                exit;
            }
        }
        $check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UC-16 Edit User Account</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container" style="max-width: 650px;">
    <div class="card">
        <div class="card-header">
            <h2>Edit User Account #<?= (int)$user['id'] ?> (UC-16)</h2>
            <a href="admin_dashboard.php" class="btn btn-muted btn-sm">Back to Admin Dashboard</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" value="<?= e($user['name']) ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?= e($user['email']) ?>" required>
            </div>
            <div class="form-group">
                <label for="role">Role</label>
                <select id="role" name="role">
                    <option value="student" <?= $user['role'] === 'student' ? 'selected' : '' ?>>Student</option>
                    <option value="lecturer" <?= $user['role'] === 'lecturer' ? 'selected' : '' ?>>Lecturer</option>
                    <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
                </select>
            </div>
            <div class="form-group">
                <label for="new_password">Reset Password (leave blank to keep existing password)</label>
                <input type="password" id="new_password" name="new_password" placeholder="Optional new password (min 6 chars)">
            </div>
            <button type="submit" class="btn-success">Update Account</button>
        </form>
    </div>
</div>

</body>
</html>
