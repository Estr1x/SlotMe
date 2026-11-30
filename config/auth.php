<?php
require_once __DIR__ . '/db.php';

/**
 * Enforce login and specific role access, and ensure account is still active (UC-01 & UC-17)
 */
function requireRole(string $requiredRole): void {
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        header("Location: index.php");
        exit;
    }

    if ($_SESSION['role'] !== $requiredRole) {
        header("Location: index.php");
        exit;
    }

    // Verify account remains active in database
    global $conn;
    $stmt = $conn->prepare("SELECT is_active, name FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$user || (int)$user['is_active'] !== 1) {
        session_unset();
        session_destroy();
        header("Location: index.php?deactivated=1");
        exit;
    }

    $_SESSION['name'] = $user['name'];
}
?>
