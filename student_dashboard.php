<?php
require_once 'config/auth.php';
require_once 'includes/notifications.php';
requireRole('student');

$student_id = (int)$_SESSION['user_id'];
$message = '';
$error = '';

// UC-18: Mark notifications as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_read') {
    $notif_id = intval($_POST['notif_id'] ?? 0);
    if ($notif_id > 0) {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $notif_id, $student_id);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $stmt->close();
    }
    $message = "Notifications updated.";
}

// UC-05 Request consultation + UC-06 Prevent double-booking (<<include>>)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'book') {
    $slot_id = intval($_POST['slot_id'] ?? 0);
    $topic = trim($_POST['topic'] ?? '');

    if ($slot_id <= 0 || empty($topic)) {
        $error = "Please enter a consultation topic before submitting your request.";
    } else {
        $conn->begin_transaction();
        try {
            // Lock the slot row (FOR UPDATE) to prevent concurrent double-booking (UC-06)
            $lockStmt = $conn->prepare("
                SELECT s.is_booked, s.lecturer_id, s.slot_date, s.start_time, s.end_time, u.name AS lecturer_name
                FROM consultation_slots s
                JOIN users u ON s.lecturer_id = u.id
                WHERE s.id = ? FOR UPDATE
            ");
            $lockStmt->bind_param("i", $slot_id);
            $lockStmt->execute();
            $slot = $lockStmt->get_result()->fetch_assoc();
            $lockStmt->close();

            if (!$slot || (int)$slot['is_booked'] === 1) {
                $conn->rollback();
                $error = "This consultation slot is no longer available.";
            } else {
                // Also prevent the same student from double-booking an overlapping time slot
                $overlapStmt = $conn->prepare("
                    SELECT b.id
                    FROM bookings b
                    JOIN consultation_slots s ON b.slot_id = s.id
                    WHERE b.student_id = ?
                      AND b.status IN ('Pending', 'Approved')
                      AND s.slot_date = ?
                      AND s.start_time < ?
                      AND s.end_time > ?
                ");
                $overlapStmt->bind_param("isss", $student_id, $slot['slot_date'], $slot['end_time'], $slot['start_time']);
                $overlapStmt->execute();
                $hasOverlap = $overlapStmt->get_result()->num_rows > 0;
                $overlapStmt->close();

                if ($hasOverlap) {
                    $conn->rollback();
                    $error = "You already have another active consultation scheduled at this date and time.";
                } else {
                    $insertStmt = $conn->prepare("INSERT INTO bookings (slot_id, student_id, topic, status) VALUES (?, ?, ?, 'Pending')");
                    $insertStmt->bind_param("iis", $slot_id, $student_id, $topic);
                    $insertStmt->execute();
                    $insertStmt->close();

                    $updateSlot = $conn->prepare("UPDATE consultation_slots SET is_booked = 1 WHERE id = ?");
                    $updateSlot->bind_param("i", $slot_id);
                    $updateSlot->execute();
                    $updateSlot->close();

                    // UC-18: Notify Lecturer of new consultation request
                    $notifMsg = $_SESSION['name'] . " requested a consultation on " . $slot['slot_date'] .
                                " (" . substr($slot['start_time'], 0, 5) . ") regarding: " . $topic;
                    addNotification($conn, (int)$slot['lecturer_id'], "New Consultation Request", $notifMsg);

                    $conn->commit();
                    $message = "Consultation request submitted successfully (Status: Pending).";
                }
            }
        } catch (Exception $e) {
            $conn->rollback();
            $error = "An error occurred while booking the consultation slot.";
        }
    }
}

// UC-08 Cancel consultation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    $booking_id = intval($_POST['booking_id'] ?? 0);

    $conn->begin_transaction();
    try {
        $checkStmt = $conn->prepare("
            SELECT b.slot_id, b.status, b.topic, s.lecturer_id, s.slot_date, s.start_time
            FROM bookings b
            JOIN consultation_slots s ON b.slot_id = s.id
            WHERE b.id = ? AND b.student_id = ? FOR UPDATE
        ");
        $checkStmt->bind_param("ii", $booking_id, $student_id);
        $checkStmt->execute();
        $booking = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        if ($booking && in_array($booking['status'], ['Pending', 'Approved'], true)) {
            $cancelStmt = $conn->prepare("UPDATE bookings SET status = 'Cancelled' WHERE id = ?");
            $cancelStmt->bind_param("i", $booking_id);
            $cancelStmt->execute();
            $cancelStmt->close();

            // Release the slot back to available pool
            $freeSlot = $conn->prepare("UPDATE consultation_slots SET is_booked = 0 WHERE id = ?");
            $freeSlot->bind_param("i", $booking['slot_id']);
            $freeSlot->execute();
            $freeSlot->close();

            // UC-18: Notify Lecturer of cancellation
            $notifMsg = $_SESSION['name'] . " cancelled their consultation on " . $booking['slot_date'] .
                        " (" . substr($booking['start_time'], 0, 5) . ").";
            addNotification($conn, (int)$booking['lecturer_id'], "Consultation Cancelled", $notifMsg);

            $conn->commit();
            $message = "Consultation cancelled and slot released.";
        } else {
            $conn->rollback();
            $error = "This consultation cannot be cancelled.";
        }
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Error cancelling consultation.";
    }
}

// Fetch Lecturers for Filter Dropdown (UC-04)
$lecturersRes = $conn->query("SELECT id, name FROM users WHERE role = 'lecturer' AND is_active = 1 ORDER BY name ASC");

// UC-03 View available slots + UC-04 Search / filter slots (<<extend>>)
$filter_lecturer = intval($_GET['filter_lecturer'] ?? 0);
$filter_date = $_GET['filter_date'] ?? '';
$filter_type = $_GET['filter_type'] ?? '';

$query = "SELECT s.*, u.name AS lecturer_name
          FROM consultation_slots s
          JOIN users u ON s.lecturer_id = u.id
          WHERE s.is_booked = 0 AND s.slot_date >= CURDATE() AND u.is_active = 1";
$params = [];
$types = "";

if ($filter_lecturer > 0) {
    $query .= " AND s.lecturer_id = ?";
    $params[] = $filter_lecturer;
    $types .= "i";
}
if (!empty($filter_date)) {
    $query .= " AND s.slot_date = ?";
    $params[] = $filter_date;
    $types .= "s";
}
if (!empty($filter_type) && in_array($filter_type, ['Face-to-Face', 'Online'], true)) {
    $query .= " AND s.consultation_type = ?";
    $params[] = $filter_type;
    $types .= "s";
}
$query .= " ORDER BY s.slot_date ASC, s.start_time ASC";

$slotStmt = $conn->prepare($query);
if (!empty($params)) {
    $slotStmt->bind_param($types, ...$params);
}
$slotStmt->execute();
$availableSlots = $slotStmt->get_result();

// UC-07 View my consultations
$myBookingsStmt = $conn->prepare("
    SELECT b.id AS booking_id, b.topic, b.status, b.rejection_reason,
           s.slot_date, s.start_time, s.end_time, s.consultation_type, s.location, s.meeting_link,
           u.name AS lecturer_name
    FROM bookings b
    JOIN consultation_slots s ON b.slot_id = s.id
    JOIN users u ON s.lecturer_id = u.id
    WHERE b.student_id = ?
    ORDER BY s.slot_date DESC, s.start_time DESC
");
$myBookingsStmt->bind_param("i", $student_id);
$myBookingsStmt->execute();
$myBookings = $myBookingsStmt->get_result();

// Summary KPIs
$statRes = $conn->query("
    SELECT
        SUM(status = 'Pending') AS pending_cnt,
        SUM(status = 'Approved') AS approved_cnt,
        SUM(status = 'Completed') AS completed_cnt
    FROM bookings WHERE student_id = {$student_id}
")->fetch_assoc();

$notifications = getUserNotifications($conn, $student_id, 8);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | Student Consultation Booking System</title>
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

    <!-- Student Overview Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Available Slots</div>
            <div class="stat-value"><?= (int)$availableSlots->num_rows ?></div>
        </div>
        <div class="stat-card amber">
            <div class="stat-label">Pending Requests</div>
            <div class="stat-value"><?= (int)($statRes['pending_cnt'] ?? 0) ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-label">Approved Upcoming</div>
            <div class="stat-value"><?= (int)($statRes['approved_cnt'] ?? 0) ?></div>
        </div>
        <div class="stat-card sky">
            <div class="stat-label">Completed Sessions</div>
            <div class="stat-value"><?= (int)($statRes['completed_cnt'] ?? 0) ?></div>
        </div>
    </div>

    <!-- UC-03 View available slots & UC-04 Search / filter slots -->
    <div class="card">
        <div class="card-header">
            <h2>Available Consultation Slots (UC-03 / UC-04)</h2>
        </div>

        <form method="GET" action="" class="form-row" style="background: #f8fafc; padding: 0.9rem; border-radius: 6px; border: 1px solid #e2e8f0;">
            <div>
                <label for="filter_lecturer">Lecturer</label>
                <select id="filter_lecturer" name="filter_lecturer">
                    <option value="0">All Lecturers</option>
                    <?php while ($lec = $lecturersRes->fetch_assoc()): ?>
                        <option value="<?= (int)$lec['id'] ?>" <?= $filter_lecturer === (int)$lec['id'] ? 'selected' : '' ?>>
                            <?= e($lec['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div>
                <label for="filter_date">Date</label>
                <input type="date" id="filter_date" name="filter_date" value="<?= e($filter_date) ?>">
            </div>
            <div>
                <label for="filter_type">Consultation Type</label>
                <select id="filter_type" name="filter_type">
                    <option value="">All Types</option>
                    <option value="Face-to-Face" <?= $filter_type === 'Face-to-Face' ? 'selected' : '' ?>>Face-to-Face</option>
                    <option value="Online" <?= $filter_type === 'Online' ? 'selected' : '' ?>>Online</option>
                </select>
            </div>
            <div style="display: flex; align-items: flex-end; gap: 0.5rem;">
                <button type="submit">Search / Filter</button>
                <a href="student_dashboard.php" class="btn btn-muted">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Lecturer</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Consultation Type</th>
                        <th>Request Consultation (UC-05)</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($availableSlots->num_rows > 0): ?>
                    <?php while ($slot = $availableSlots->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= e($slot['lecturer_name']) ?></strong></td>
                            <td><?= e($slot['slot_date']) ?></td>
                            <td><?= e(substr($slot['start_time'], 0, 5)) ?> - <?= e(substr($slot['end_time'], 0, 5)) ?></td>
                            <td>
                                <?php if ($slot['consultation_type'] === 'Online'): ?>
                                    <span class="badge badge-online">Online</span><br>
                                    <span class="text-muted">Meeting link shared upon approval</span>
                                <?php else: ?>
                                    <span class="badge badge-f2f">Face-to-Face</span><br>
                                    <span class="text-muted">Location: <?= e($slot['location']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" action="" class="inline-form">
                                    <input type="hidden" name="action" value="book">
                                    <input type="hidden" name="slot_id" value="<?= (int)$slot['id'] ?>">
                                    <input type="text" name="topic" placeholder="Enter consultation topic..." style="min-width: 190px;" required>
                                    <button type="submit" class="btn-success btn-sm">Book Slot</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-muted">No available consultation slots match your filter criteria.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- UC-07 View my consultations & UC-08 Cancel consultation -->
    <div class="card">
        <div class="card-header">
            <h2>My Consultations (UC-07 / UC-08)</h2>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Lecturer</th>
                        <th>Date & Time</th>
                        <th>Topic</th>
                        <th>Type & Venue / Link</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($myBookings->num_rows > 0): ?>
                    <?php while ($b = $myBookings->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= e($b['lecturer_name']) ?></strong></td>
                            <td>
                                <?= e($b['slot_date']) ?><br>
                                <span class="text-muted"><?= e(substr($b['start_time'], 0, 5)) ?> - <?= e(substr($b['end_time'], 0, 5)) ?></span>
                            </td>
                            <td><?= e($b['topic']) ?></td>
                            <td>
                                <?php if ($b['consultation_type'] === 'Online'): ?>
                                    <span class="badge badge-online">Online</span><br>
                                    <?php if (in_array($b['status'], ['Approved', 'Completed'], true) && !empty($b['meeting_link'])): ?>
                                        <a href="<?= e($b['meeting_link']) ?>" target="_blank" rel="noopener noreferrer">Join Online Meeting</a>
                                    <?php else: ?>
                                        <span class="text-muted">Link available once approved</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge badge-f2f">Face-to-Face</span><br>
                                    <span class="text-muted"><?= e($b['location']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-<?= strtolower(e($b['status'])) ?>">
                                    <?= e($b['status']) ?>
                                </span>
                                <?php if ($b['status'] === 'Rejected' && !empty($b['rejection_reason'])): ?>
                                    <div class="text-muted" style="margin-top: 0.25rem;">Reason: <?= e($b['rejection_reason']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (in_array($b['status'], ['Pending', 'Approved'], true)): ?>
                                    <form method="POST" action="" onsubmit="return confirm('Are you sure you want to cancel this consultation?');">
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="booking_id" value="<?= (int)$b['booking_id'] ?>">
                                        <button type="submit" class="btn-danger btn-sm">Cancel</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-muted">You have not requested any consultations yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- UC-18 Receive Notifications -->
    <div class="card" id="notifications-section">
        <div class="card-header">
            <h2>Notifications (UC-18)</h2>
            <form method="POST" action="">
                <input type="hidden" name="action" value="mark_read">
                <input type="hidden" name="notif_id" value="0">
                <button type="submit" class="btn-muted btn-sm">Mark All as Read</button>
            </form>
        </div>
        <?php if (!empty($notifications)): ?>
            <ul class="notif-list">
                <?php foreach ($notifications as $n): ?>
                    <li class="notif-item <?= (int)$n['is_read'] === 0 ? 'unread' : '' ?>">
                        <div>
                            <div class="notif-title"><?= e($n['title']) ?></div>
                            <div class="notif-msg"><?= e($n['message']) ?></div>
                            <div class="notif-time"><?= e($n['created_at']) ?></div>
                        </div>
                        <?php if ((int)$n['is_read'] === 0): ?>
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="mark_read">
                                <input type="hidden" name="notif_id" value="<?= (int)$n['id'] ?>">
                                <button type="submit" class="btn-info btn-sm">Mark Read</button>
                            </form>
                        <?php else: ?>
                            <span class="text-muted">Read</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="text-muted">No notifications available.</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
