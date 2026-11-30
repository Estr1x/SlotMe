<?php
require_once __DIR__ . '/notifications.php';

$unreadCount = 0;
if (isset($_SESSION['user_id']) && in_array($_SESSION['role'], ['student', 'lecturer'], true)) {
    $unreadCount = getUnreadNotificationCount($conn, (int)$_SESSION['user_id']);
}

$roleLabel = match ($_SESSION['role'] ?? '') {
    'admin' => 'Administrator Portal',
    'lecturer' => 'Lecturer Portal',
    'student' => 'Student Portal',
    default => 'Consultation System'
};
?>
<div class="navbar">
    <div class="navbar-brand">
        <h1><?= e($roleLabel) ?></h1>
        <span class="navbar-user">Signed in as <strong><?= e($_SESSION['name'] ?? '') ?></strong></span>
    </div>
    <div class="navbar-actions">
        <?php if (in_array($_SESSION['role'] ?? '', ['student', 'lecturer'], true)): ?>
            <a href="#notifications-section" class="nav-notif">
                Notifications
                <?php if ($unreadCount > 0): ?>
                    <span class="notif-pill"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
        <?php endif; ?>
        <a href="logout.php" class="btn-logout">Log Out</a>
    </div>
</div>
