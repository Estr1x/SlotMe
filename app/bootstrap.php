<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Kuala_Lumpur');

$config = require __DIR__ . '/../config.php';
$GLOBALS['slotme_config'] = $config;
require_once __DIR__ . '/mail.php';
$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $config['db_host'],
    $config['db_port'],
    $config['db_name']
);

$pdo = new PDO($dsn, $config['db_user'], $config['db_password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
$pdo->exec("SET time_zone = '+08:00'");

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

final class AppException extends RuntimeException
{
}

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        throw new AppException('Your session form expired. Please try again.');
    }
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function redirect_home(): never
{
    $page = $_POST['page'] ?? '';
    $validPages = ['dashboard', 'slots', 'consultations', 'create-slot', 'requests', 'my-slots', 'create-account', 'accounts', 'activity-log'];
    if (is_string($page) && in_array($page, $validPages, true)) {
        header('Location: index.php?page=' . rawurlencode($page));
    } else {
        header('Location: index.php');
    }
    exit;
}

function require_role(array $roles): array
{
    global $pdo;
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        throw new AppException('Please log in to continue.');
    }

    $stmt = $pdo->prepare('SELECT user_id, name, email, role, is_active FROM users WHERE user_id = ?');
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user || !(bool)$user['is_active']) {
        $_SESSION = [];
        session_regenerate_id(true);
        throw new AppException('Your account is inactive or your session has expired. Please log in again.');
    }
    if (!in_array($user['role'], $roles, true)) {
        throw new AppException('You do not have permission to perform that action.');
    }
    return $user;
}

function post_string(string $key, int $maxLength = 255, bool $required = true): string
{
    $raw = $_POST[$key] ?? '';
    if (!is_string($raw)) {
        throw new AppException('One of the submitted fields is invalid.');
    }
    $value = trim($raw);
    if ($required && $value === '') {
        throw new AppException('Please complete all required fields.');
    }
    if (mb_strlen($value) > $maxLength) {
        throw new AppException('One of the submitted fields is too long.');
    }
    return $value;
}

function positive_int(string $key): int
{
    $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
    if ($value === false || $value < 1) {
        throw new AppException('The selected record is invalid.');
    }
    return $value;
}

function notify_user(
    int $userId,
    ?int $consultationId,
    string $type,
    string $message,
    ?string $emailSubject = null,
    ?string $emailBody = null
): void
{
    global $pdo;
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, consultation_id, type, channel, message) VALUES (?, ?, ?, "IN_APP", ?)'
    );
    $stmt->execute([$userId, $consultationId, $type, $message]);

    if (($GLOBALS['slotme_config']['email_enabled'] ?? false) && $emailSubject !== null) {
        $userStmt = $pdo->prepare('SELECT name, email FROM users WHERE user_id = ? AND is_active = 1');
        $userStmt->execute([$userId]);
        $recipient = $userStmt->fetch();
        if ($recipient && send_email(
            (string)$recipient['email'],
            (string)$recipient['name'],
            $emailSubject,
            $emailBody ?? $message
        )) {
            $emailStmt = $pdo->prepare(
                'INSERT INTO notifications
                 (user_id, consultation_id, type, channel, message, is_read)
                 VALUES (?, ?, ?, "EMAIL", ?, 1)'
            );
            $emailStmt->execute([$userId, $consultationId, $type, $message . ' Email sent.']);
        }
    }
}

function consultation_type_label(string $type): string
{
    return $type === 'FACE_TO_FACE' ? 'Face-to-Face' : 'Online';
}

function require_valid_slot_fields(): array
{
    $date = post_string('slot_date', 10);
    $start = post_string('start_time', 5);
    $end = post_string('end_time', 5);
    $allowsFace = isset($_POST['allows_face_to_face']) ? 1 : 0;
    $allowsOnline = isset($_POST['allows_online']) ? 1 : 0;
    $location = post_string('location', 100, false);

    $dateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$dateValue || $dateValue->format('Y-m-d') !== $date || $dateValue < new DateTimeImmutable('today')) {
        throw new AppException('Choose a valid future date for the consultation slot.');
    }
    if (!preg_match('/^\d{2}:\d{2}$/', $start) || !preg_match('/^\d{2}:\d{2}$/', $end) || $end <= $start) {
        throw new AppException('The end time must be later than the start time.');
    }
    if (!$allowsFace && !$allowsOnline) {
        throw new AppException('Select at least one consultation type.');
    }
    if ($allowsFace && $location === '') {
        throw new AppException('Enter the location for face-to-face consultations.');
    }
    if ($date === (new DateTimeImmutable('today'))->format('Y-m-d') && $start <= date('H:i')) {
        throw new AppException('The slot must start in the future.');
    }
    return [$date, $start, $end, $allowsFace, $allowsOnline, $location];
}
