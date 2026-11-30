<?php
require_once 'config/auth.php';
requireRole('admin');

$admin_id = (int)$_SESSION['user_id'];
$message = '';
$error = '';

// UC-15 Create user account
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_user') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'student';

    if (empty($name) || empty($email) || empty($password)) {
        $error = "Name, email, and initial password are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address format.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif (!in_array($role, ['student', 'lecturer', 'admin'], true)) {
        $error = "Invalid user role selected.";
    } else {
        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "An account with this email already exists.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, is_active) VALUES (?, ?, ?, ?, 1)");
            $stmt->bind_param("ssss", $name, $email, $hashed, $role);
            if ($stmt->execute()) {
                $message = "User account ({$name}) created successfully.";
            } else {
                $error = "Failed to create user account.";
            }
            $stmt->close();
        }
        $check->close();
    }
}

// UC-17 Deactivate / reactivate account
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_status') {
    $target_id = intval($_POST['user_id'] ?? 0);
    $new_state = intval($_POST['new_state'] ?? 0);

    if ($target_id === $admin_id) {
        $error = "You cannot deactivate your own Administrator account.";
    } elseif (!in_array($new_state, [0, 1], true)) {
        $error = "Invalid status state.";
    } else {
        $stmt = $conn->prepare("UPDATE users SET is_active = ? WHERE id = ?");
        $stmt->bind_param("ii", $new_state, $target_id);
        if ($stmt->execute()) {
            $message = ($new_state === 1) ? "User account reactivated." : "User account deactivated.";
        } else {
            $error = "Failed to update account status.";
        }
        $stmt->close();
    }
}

// Summary KPIs
$userStats = $conn->query("
    SELECT
        COUNT(*) AS total_users,
        SUM(role = 'student') AS student_cnt,
        SUM(role = 'lecturer') AS lecturer_cnt,
        SUM(is_active = 0) AS inactive_cnt
    FROM users
")->fetch_assoc();

// UC-16 View / edit account list with search/filter
$search = trim($_GET['search'] ?? '');
$roleFilter = $_GET['role_filter'] ?? '';

$sql = "SELECT id, name, email, role, is_active, created_at FROM users WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (name LIKE ? OR email LIKE ?)";
    $like = "%" . $search . "%";
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}
if (!empty($roleFilter) && in_array($roleFilter, ['student', 'lecturer', 'admin'], true)) {
    $sql .= " AND role = ?";
    $params[] = $roleFilter;
    $types .= "s";
}
$sql .= " ORDER BY role ASC, name ASC";

$userStmt = $conn->prepare($sql);
if (!empty($params)) {
    $userStmt->bind_param($types, ...$params);
}
$userStmt->execute();
$usersList = $userStmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Dashboard | Student Consultation Booking System</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container">
    <?php if ($message): ?>
        <div class="alert alert-success"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <!-- Admin System Metrics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Total Accounts</div>
            <div class="stat-value"><?= (int)($userStats['total_users'] ?? 0) ?></div>
        </div>
        <div class="stat-card sky">
            <div class="stat-label">Students</div>
            <div class="stat-value"><?= (int)($userStats['student_cnt'] ?? 0) ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-label">Lecturers</div>
            <div class="stat-value"><?= (int)($userStats['lecturer_cnt'] ?? 0) ?></div>
        </div>
        <div class="stat-card amber">
            <div class="stat-label">Deactivated Accounts</div>
            <div class="stat-value"><?= (int)($userStats['inactive_cnt'] ?? 0) ?></div>
        </div>
    </div>

    <!-- UC-15 Create user account -->
    <div class="card">
        <div class="card-header">
            <h2>Create User Account (UC-15)</h2>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="create_user">
            <div class="form-row">
                <div>
                    <label for="name">Full Name</label>
                    <input type="text" id="name" name="name" placeholder="e.g. Dr. Nurul Huda" required>
                </div>
                <div>
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="e.g. nurul@uum.edu.my" required>
                </div>
                <div>
                    <label for="role">Role</label>
                    <select id="role" name="role">
                        <option value="student">Student</option>
                        <option value="lecturer">Lecturer</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                <div>
                    <label for="password">Initial Password</label>
                    <input type="password" id="password" name="password" placeholder="Min 6 characters" required>
                </div>
            </div>
            <button type="submit" class="btn-success">Create Account</button>
        </form>
    </div>

    <!-- UC-16 View / edit account & UC-17 Deactivate / reactivate -->
    <div class="card">
        <div class="card-header">
            <h2>Manage User Accounts (UC-16 / UC-17)</h2>
        </div>

        <form method="GET" action="" class="form-row" style="background: #f8fafc; padding: 0.85rem; border-radius: 6px; border: 1px solid #e2e8f0;">
            <div>
                <label for="search">Search Name or Email</label>
                <input type="text" id="search" name="search" value="<?= e($search) ?>" placeholder="Search users...">
            </div>
            <div>
                <label for="role_filter">Filter by Role</label>
                <select id="role_filter" name="role_filter">
                    <option value="">All Roles</option>
                    <option value="student" <?= $roleFilter === 'student' ? 'selected' : '' ?>>Student</option>
                    <option value="lecturer" <?= $roleFilter === 'lecturer' ? 'selected' : '' ?>>Lecturer</option>
                    <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Administrator</option>
                </select>
            </div>
            <div style="display: flex; align-items: flex-end; gap: 0.5rem;">
                <button type="submit">Filter</button>
                <a href="admin_dashboard.php" class="btn btn-muted">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Account Status</th>
                        <th>Actions (UC-16 / UC-17)</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($usersList->num_rows > 0): ?>
                    <?php while ($u = $usersList->fetch_assoc()): ?>
                        <tr>
                            <td>#<?= (int)$u['id'] ?></td>
                            <td><strong><?= e($u['name']) ?></strong></td>
                            <td><?= e($u['email']) ?></td>
                            <td style="text-transform: capitalize;"><?= e($u['role']) ?></td>
                            <td>
                                <?php if ((int)$u['is_active'] === 1): ?>
                                    <span class="badge badge-active">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-inactive">Deactivated</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="inline-form">
                                    <!-- UC-16 Edit Account -->
                                    <a href="edit_user.php?id=<?= (int)$u['id'] ?>" class="btn btn-warning btn-sm">Edit</a>

                                    <!-- UC-17 Deactivate / Reactivate -->
                                    <?php if ((int)$u['id'] !== $admin_id): ?>
                                        <form method="POST" action="">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <?php if ((int)$u['is_active'] === 1): ?>
                                                <input type="hidden" name="new_state" value="0">
                                                <button type="submit" class="btn-danger btn-sm">Deactivate</button>
                                            <?php else: ?>
                                                <input type="hidden" name="new_state" value="1">
                                                <button type="submit" class="btn-success btn-sm">Reactivate</button>
                                            <?php endif; ?>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">(Current Session)</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-muted">No user accounts found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>
