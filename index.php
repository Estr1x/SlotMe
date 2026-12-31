<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/actions.php';

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        handle_action();
    } catch (AppException $exception) {
        $error = $exception->getMessage();
    }
}

$user = null;
if (isset($_SESSION['user_id'])) {
    try {
        $user = require_role(['STUDENT', 'LECTURER', 'ADMIN']);
    } catch (AppException $exception) {
        $error = $error ?: $exception->getMessage();
    }
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$csrf = csrf_token();

if (!$user) {
    require __DIR__ . '/views/login.php';
    exit;
}

$role = $user['role'];
$pageTitles = [
    'STUDENT' => ['dashboard' => 'Student dashboard', 'slots' => 'Find a consultation', 'consultations' => 'My consultations'],
    'LECTURER' => ['dashboard' => 'Lecturer dashboard', 'create-slot' => 'Publish availability', 'requests' => 'Student requests', 'my-slots' => 'My availability'],
    'ADMIN' => ['dashboard' => 'Admin dashboard', 'create-account' => 'Create an account', 'accounts' => 'Account directory', 'activity-log' => 'Slot activity log'],
];
$defaultPages = ['STUDENT' => 'dashboard', 'LECTURER' => 'dashboard', 'ADMIN' => 'dashboard'];
$requestedPage = $_GET['page'] ?? '';
$currentPage = is_string($requestedPage) && isset($pageTitles[$role][$requestedPage])
    ? $requestedPage
    : $defaultPages[$role];
$pageTitle = $pageTitles[$role][$currentPage];
$notificationsStmt = $pdo->prepare(
    'SELECT notification_id, message, type, sent_at, is_read FROM notifications WHERE user_id = ? ORDER BY sent_at DESC LIMIT 20'
);
$notificationsStmt->execute([$user['user_id']]);
$notifications = $notificationsStmt->fetchAll();
$unreadStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
$unreadStmt->execute([$user['user_id']]);
$unreadCount = (int)$unreadStmt->fetchColumn();

if ($role === 'STUDENT') {
    $lecturers = $pdo->query("SELECT u.user_id, u.name, l.office_room FROM users u JOIN lecturers l ON l.user_id = u.user_id WHERE u.is_active = 1 ORDER BY u.name")->fetchAll();
    $sql = "SELECT s.*, u.name AS lecturer_name FROM consultation_slots s JOIN users u ON u.user_id = s.lecturer_id
            WHERE s.is_active = 1 AND s.is_booked = 0 AND u.is_active = 1 AND TIMESTAMP(s.slot_date, s.start_time) > NOW()";
    $params = [];
    $lecturerFilter = $_GET['lecturer_id'] ?? '';
    if (is_string($lecturerFilter) && $lecturerFilter !== '') {
        $lecturerId = filter_var($lecturerFilter, FILTER_VALIDATE_INT);
        if ($lecturerId !== false && $lecturerId > 0) {
            $sql .= ' AND s.lecturer_id = ?';
            $params[] = $lecturerId;
        }
    }
    $dateFilter = $_GET['slot_date'] ?? '';
    if (is_string($dateFilter) && $dateFilter !== '') {
        $sql .= ' AND s.slot_date = ?';
        $params[] = $dateFilter;
    }
    $typeFilter = $_GET['slot_type'] ?? '';
    if (is_string($typeFilter) && in_array($typeFilter, ['FACE_TO_FACE', 'ONLINE'], true)) {
        $sql .= $typeFilter === 'ONLINE' ? ' AND s.allows_online = 1' : ' AND s.allows_face_to_face = 1';
    }
    $sql .= ' ORDER BY s.slot_date, s.start_time';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $availableSlots = $stmt->fetchAll();

    $stmt = $pdo->prepare(
        'SELECT c.*, s.slot_date, s.start_time, s.end_time, s.location, lu.name AS lecturer_name, lu.email AS lecturer_email
         FROM consultations c JOIN consultation_slots s ON s.slot_id = c.slot_id JOIN users lu ON lu.user_id = s.lecturer_id
         WHERE c.student_id = ? ORDER BY s.slot_date DESC, s.start_time DESC'
    );
    $stmt->execute([$user['user_id']]);
    $consultations = $stmt->fetchAll();
    $counts = ['PENDING' => 0, 'APPROVED' => 0, 'COMPLETED' => 0];
    foreach ($consultations as $consultation) {
        if (isset($counts[$consultation['status']])) {
            $counts[$consultation['status']]++;
        }
    }
    $remindersStmt = $pdo->prepare(
        "SELECT c.consultation_id, s.slot_date, s.start_time, u.name AS lecturer_name
         FROM consultations c JOIN consultation_slots s ON s.slot_id = c.slot_id JOIN users u ON u.user_id = s.lecturer_id
         WHERE c.student_id = ? AND c.status = 'APPROVED'
           AND TIMESTAMP(s.slot_date, s.start_time) > NOW()
           AND (s.slot_date = CURDATE() OR TIMESTAMP(s.slot_date, s.start_time) <= DATE_ADD(NOW(), INTERVAL 1 HOUR))
         ORDER BY s.slot_date, s.start_time"
    );
    $remindersStmt->execute([$user['user_id']]);
    $reminders = $remindersStmt->fetchAll();
    require __DIR__ . '/views/student.php';
} elseif ($role === 'LECTURER') {
    $stmt = $pdo->prepare(
        'SELECT s.*, (SELECT c.consultation_id FROM consultations c WHERE c.slot_id = s.slot_id AND c.status IN ("PENDING","APPROVED") LIMIT 1) AS consultation_id
         FROM consultation_slots s WHERE s.lecturer_id = ? AND s.is_active = 1 ORDER BY s.slot_date, s.start_time'
    );
    $stmt->execute([$user['user_id']]);
    $slots = $stmt->fetchAll();

    $stmt = $pdo->prepare(
        'SELECT c.*, s.slot_date, s.start_time, s.end_time, s.location, u.name AS student_name, u.email AS student_email
         FROM consultations c JOIN consultation_slots s ON s.slot_id = c.slot_id JOIN users u ON u.user_id = c.student_id
         WHERE s.lecturer_id = ? ORDER BY FIELD(c.status, "PENDING","APPROVED","COMPLETED","REJECTED","CANCELLED"), s.slot_date, s.start_time'
    );
    $stmt->execute([$user['user_id']]);
    $consultations = $stmt->fetchAll();
    $counts = ['PENDING' => 0, 'APPROVED' => 0, 'COMPLETED' => 0];
    foreach ($consultations as $consultation) {
        if (isset($counts[$consultation['status']])) {
            $counts[$consultation['status']]++;
        }
    }
    $remindersStmt = $pdo->prepare(
        "SELECT c.consultation_id, s.slot_date, s.start_time, u.name AS student_name
         FROM consultations c JOIN consultation_slots s ON s.slot_id = c.slot_id JOIN users u ON u.user_id = c.student_id
         WHERE s.lecturer_id = ? AND c.status = 'APPROVED'
           AND TIMESTAMP(s.slot_date, s.start_time) > NOW()
           AND (s.slot_date = CURDATE() OR TIMESTAMP(s.slot_date, s.start_time) <= DATE_ADD(NOW(), INTERVAL 1 HOUR))
         ORDER BY s.slot_date, s.start_time"
    );
    $remindersStmt->execute([$user['user_id']]);
    $reminders = $remindersStmt->fetchAll();
    require __DIR__ . '/views/lecturer.php';
} else {
    $users = $pdo->query(
        'SELECT u.user_id, u.name, u.email, u.role, u.is_active, s.student_no, l.staff_no, l.office_room
         FROM users u LEFT JOIN students s ON s.user_id = u.user_id LEFT JOIN lecturers l ON l.user_id = u.user_id
         ORDER BY u.role, u.name'
    )->fetchAll();
    $accountCounts = ['total' => count($users), 'students' => 0, 'lecturers' => 0, 'inactive' => 0];
    foreach ($users as $account) {
        if ($account['role'] === 'STUDENT') {
            $accountCounts['students']++;
        } elseif ($account['role'] === 'LECTURER') {
            $accountCounts['lecturers']++;
        }
        if (!(bool)$account['is_active']) {
            $accountCounts['inactive']++;
        }
    }
    if ($currentPage === 'activity-log') {
        $activityLogs = $pdo->query(
            'SELECT a.activity_id, a.event_type, a.slot_id, a.slot_date, a.start_time, a.end_time,
                    a.allows_face_to_face, a.allows_online, a.location, a.details, a.created_at,
                    actor.name AS actor_name, actor.role AS actor_role,
                    lecturer.name AS lecturer_name, student.name AS student_name, c.purpose,
                    c.consultation_type, c.participant_type, c.attendee_count
             FROM slot_activity_log a
             LEFT JOIN users actor ON actor.user_id = a.actor_user_id
             LEFT JOIN consultation_slots s ON s.slot_id = a.slot_id
             LEFT JOIN users lecturer ON lecturer.user_id = s.lecturer_id
             LEFT JOIN consultations c ON c.consultation_id = a.consultation_id
             LEFT JOIN users student ON student.user_id = c.student_id
             ORDER BY a.created_at DESC, a.activity_id DESC'
        )->fetchAll();
    }
    require __DIR__ . '/views/admin.php';
}
