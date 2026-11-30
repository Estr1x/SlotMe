<?php
/**
 * Create a new notification for a user (UC-18)
 */
function addNotification(mysqli $conn, int $userId, string $title, string $message): void {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $userId, $title, $message);
    $stmt->execute();
    $stmt->close();
}

/**
 * Count unread notifications for a user
 */
function getUnreadNotificationCount(mysqli $conn, int $userId): int {
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int)($res['cnt'] ?? 0);
}

/**
 * Fetch recent notifications for a user
 */
function getUserNotifications(mysqli $conn, int $userId, int $limit = 10): array {
    $stmt = $conn->prepare("SELECT id, title, message, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param("ii", $userId, $limit);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}
?>
