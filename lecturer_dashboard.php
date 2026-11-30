<?php
require_once 'config/auth.php';
require_once 'includes/notifications.php';
requireRole('lecturer');

$lecturer_id = (int)$_SESSION['user_id'];
$message = '';
$error = '';

// UC-18: Mark notifications as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_read') {
    $notif_id = intval($_POST['notif_id'] ?? 0);
    if ($notif_id > 0) {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $notif_id, $lecturer_id);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->bind_param("i", $lecturer_id);
        $stmt->execute();
        $stmt->close();
    }
    $message = "Notifications updated.";
}

// UC-09 Create slot + UC-14 Consultation type info
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_slot') {
    $slot_date = $_POST['slot_date'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $consultation_type = $_POST['consultation_type'] ?? 'Face-to-Face';
    $location = trim($_POST['location'] ?? '');
    $meeting_link = trim($_POST['meeting_link'] ?? '');

    if (empty($slot_date) || empty($start_time) || empty($end_time)) {
        $error = "Date, start time, and end time are required.";
    } elseif ($slot_date < date('Y-m-d')) {
        $error = "Cannot create consultation slots in the past.";
    } elseif ($end_time <= $start_time) {
        $error = "End time must be later than start time.";
    } elseif (!in_array($consultation_type, ['Face-to-Face', 'Online'], true)) {
        $error = "Invalid consultation type.";
    } elseif ($consultation_type === 'Face-to-Face' && empty($location)) {
        $error = "Please provide a consultation location for Face-to-Face sessions.";
    } elseif ($consultation_type === 'Online' && empty($meeting_link)) {
        $error = "Please provide a meeting link for Online sessions.";
    } else {
        // Check overlapping slots for this lecturer on the same date
        $overlapStmt = $conn->prepare("
            SELECT id FROM consultation_slots
            WHERE lecturer_id = ? AND slot_date = ? AND start_time < ? AND end_time > ?
        ");
        $overlapStmt->bind_param("isss", $lecturer_id, $slot_date, $end_time, $start_time);
        $overlapStmt->execute();
        $hasOverlap = $overlapStmt->get_result()->num_rows > 0;
        $overlapStmt->close();

        if ($hasOverlap) {
            $error = "You already have a consultation slot overlapping this date and time range.";
        } else {
            $locVal = ($consultation_type === 'Face-to-Face') ? $location : null;
            $linkVal = ($consultation_type === 'Online') ? $meeting_link : null;

            $stmt = $conn->prepare("
                INSERT INTO consultation_slots (lecturer_id, slot_date, start_time, end_time, consultation_type, location, meeting_link)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("issssss", $lecturer_id, $slot_date, $start_time, $end_time, $consultation_type, $locVal, $linkVal);

            if ($stmt->execute()) {
                $message = "Consultation slot created successfully.";
            } else {
                $error = "Failed to create consultation slot.";
            }
            $stmt->close();
        }
    }
}

// UC-10 Delete slot (only if not booked)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_slot') {
    $slot_id = intval($_POST['slot_id'] ?? 0);

    $checkStmt = $conn->prepare("SELECT is_booked FROM consultation_slots WHERE id = ? AND lecturer_id = ?");
    $checkStmt->bind_param("ii", $slot_id, $lecturer_id);
    $checkStmt->execute();
    $slot = $checkStmt->get_result()->fetch_assoc();
    $checkStmt->close();

    if (!$slot) {
        $error = "Slot not found.";
    } elseif ((int)$slot['is_booked'] === 1) {
        $error = "Cannot delete a booked slot. Reject or handle the active consultation first.";
    } else {
        $delStmt = $conn->prepare("DELETE FROM consultation_slots WHERE id = ? AND lecturer_id = ?");
        $delStmt->bind_param("ii", $slot_id, $lecturer_id);
        $delStmt->execute();
        $delStmt->close();
        $message = "Consultation slot deleted.";
    }
}

// UC-12 Update status (Pending -> Approved -> Completed) & UC-13 Reject request (<<extend>>)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    $booking_id = intval($_POST['booking_id'] ?? 0);
    $new_status = $_POST['new_status'] ?? '';
    $rejection_reason = trim($_POST['rejection_reason'] ?? '');

    if (in_array($new_status, ['Approved', 'Rejected', 'Completed'], true)) {
        $conn->begin_transaction();
        try {
            $checkStmt = $conn->prepare("
                SELECT b.slot_id, b.student_id, b.status, s.slot_date, s.start_time
                FROM bookings b
                JOIN consultation_slots s ON b.slot_id = s.id
                WHERE b.id = ? AND s.lecturer_id = ? FOR UPDATE
            ");
            $checkStmt->bind_param("ii", $booking_id, $lecturer_id);
            $checkStmt->execute();
            $booking = $checkStmt->get_result()->fetch_assoc();
            $checkStmt->close();

            $validTransition = false;
            if ($booking) {
                if ($booking['status'] === 'Pending' && in_array($new_status, ['Approved', 'Rejected'], true)) {
                    $validTransition = true;
                } elseif ($booking['status'] === 'Approved' && $new_status === 'Completed') {
                    $validTransition = true;
                }
            }

            if ($validTransition) {
                $reasonVal = ($new_status === 'Rejected' && !empty($rejection_reason)) ? $rejection_reason : null;
                $updStmt = $conn->prepare("UPDATE bookings SET status = ?, rejection_reason = ? WHERE id = ?");
                $updStmt->bind_param("ssi", $new_status, $reasonVal, $booking_id);
                $updStmt->execute();
                $updStmt->close();

                // UC-13: If rejected, release the slot back to available
                if ($new_status === 'Rejected') {
                    $freeSlot = $conn->prepare("UPDATE consultation_slots SET is_booked = 0 WHERE id = ?");
                    $freeSlot->bind_param("i", $booking['slot_id']);
                    $freeSlot->execute();
                    $freeSlot->close();
                }

                // UC-18: Send notification to student
                $notifTitle = "Consultation Request " . $new_status;
                $notifMsg = $_SESSION['name'] . " marked your consultation on " . $booking['slot_date'] .
                            " (" . substr($booking['start_time'], 0, 5) . ") as " . $new_status . ".";
                if ($reasonVal !== null) {
                    $notifMsg .= " Reason: " . $reasonVal;
                }
                addNotification($conn, (int)$booking['student_id'], $notifTitle, $notifMsg);

                $conn->commit();
                $message = "Consultation status updated to {$new_status}.";
            } else {
                $conn->rollback();
                $error = "Invalid status transition.";
            }
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed to update consultation status.";
        }
    }
}

// UC-19 View dashboard summary metrics
$kpi = $conn->query("
    SELECT
        (SELECT COUNT(*) FROM consultation_slots WHERE lecturer_id = {$lecturer_id} AND is_booked = 0 AND slot_date >= CURDATE()) AS open_slots,
        (SELECT COUNT(*) FROM bookings b JOIN consultation_slots s ON b.slot_id = s.id WHERE s.lecturer_id = {$lecturer_id} AND b.status = 'Pending') AS pending_req,
        (SELECT COUNT(*) FROM bookings b JOIN consultation_slots s ON b.slot_id = s.id WHERE s.lecturer_id = {$lecturer_id} AND b.status = 'Approved') AS approved_req,
        (SELECT COUNT(*) FROM bookings b JOIN consultation_slots s ON b.slot_id = s.id WHERE s.lecturer_id = {$lecturer_id} AND b.status = 'Completed') AS completed_req
")->fetch_assoc();

// UC-11 View requests & upcoming consultations
$reqStmt = $conn->prepare("
    SELECT b.id AS booking_id, b.topic, b.status, b.rejection_reason,
           s.slot_date, s.start_time, s.end_time, s.consultation_type, s.location, s.meeting_link,
           u.name AS student_name, u.email AS student_email
    FROM bookings b
    JOIN consultation_slots s ON b.slot_id = s.id
    JOIN users u ON b.student_id = u.id
    WHERE s.lecturer_id = ? AND b.status != 'Cancelled'
    ORDER BY FIELD(b.status, 'Pending', 'Approved', 'Completed', 'Rejected'), s.slot_date ASC, s.start_time ASC
");
$reqStmt->bind_param("i", $lecturer_id);
$reqStmt->execute();
$requests = $reqStmt->get_result();

// Fetch lecturer's slots for UC-10 Edit / delete slot
$slotsStmt = $conn->prepare("SELECT * FROM consultation_slots WHERE lecturer_id = ? ORDER BY slot_date DESC, start_time DESC");
$slotsStmt->bind_param("i", $lecturer_id);
$slotsStmt->execute();
$mySlots = $slotsStmt->get_result();

$notifications = getUserNotifications($conn, $lecturer_id, 8);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lecturer Dashboard | Student Consultation Booking System</title>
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

    <!-- UC-19 View Dashboard KPI Summary -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Open Available Slots</div>
            <div class="stat-value"><?= (int)($kpi['open_slots'] ?? 0) ?></div>
        </div>
        <div class="stat-card amber">
            <div class="stat-label">Pending Requests</div>
            <div class="stat-value"><?= (int)($kpi['pending_req'] ?? 0) ?></div>
        </div>
        <div class="stat-card green">
            <div class="stat-label">Approved Upcoming</div>
            <div class="stat-value"><?= (int)($kpi['approved_req'] ?? 0) ?></div>
        </div>
        <div class="stat-card sky">
            <div class="stat-label">Completed Sessions</div>
            <div class="stat-value"><?= (int)($kpi['completed_req'] ?? 0) ?></div>
        </div>
    </div>

    <!-- UC-09 Create slot & UC-14 Consultation type info -->
    <div class="card">
        <div class="card-header">
            <h2>Create Consultation Slot (UC-09 / UC-14)</h2>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="create_slot">
            <div class="form-row">
                <div>
                    <label for="slot_date">Date</label>
                    <input type="date" id="slot_date" name="slot_date" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div>
                    <label for="start_time">Start Time</label>
                    <input type="time" id="start_time" name="start_time" required>
                </div>
                <div>
                    <label for="end_time">End Time</label>
                    <input type="time" id="end_time" name="end_time" required>
                </div>
                <div>
                    <label for="consultation_type">Consultation Type (UC-14)</label>
                    <select id="consultation_type" name="consultation_type" onchange="toggleTypeFields()">
                        <option value="Face-to-Face">Face-to-Face</option>
                        <option value="Online">Online</option>
                    </select>
                </div>
            </div>

            <div class="form-group" id="location_group">
                <label for="location">Consultation Location (Room / Office)</label>
                <input type="text" id="location" name="location" placeholder="e.g. Room 3.14, SOC Building">
            </div>

            <div class="form-group" id="link_group" style="display: none;">
                <label for="meeting_link">Online Meeting Link (Google Meet / Zoom / Webex)</label>
                <input type="url" id="meeting_link" name="meeting_link" placeholder="e.g. https://meet.google.com/abc-defg-hij">
            </div>

            <button type="submit">Create Slot</button>
        </form>
    </div>

    <!-- UC-11 View requests, UC-12 Update status, UC-13 Reject request -->
    <div class="card">
        <div class="card-header">
            <h2>Student Consultation Requests (UC-11 / UC-12 / UC-13)</h2>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Date & Time</th>
                        <th>Topic</th>
                        <th>Type & Details</th>
                        <th>Status</th>
                        <th>Actions (UC-12 / UC-13)</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($requests->num_rows > 0): ?>
                    <?php while ($r = $requests->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <strong><?= e($r['student_name']) ?></strong><br>
                                <span class="text-muted"><?= e($r['student_email']) ?></span>
                            </td>
                            <td>
                                <?= e($r['slot_date']) ?><br>
                                <span class="text-muted"><?= e(substr($r['start_time'], 0, 5)) ?> - <?= e(substr($r['end_time'], 0, 5)) ?></span>
                            </td>
                            <td><?= e($r['topic']) ?></td>
                            <td>
                                <?php if ($r['consultation_type'] === 'Online'): ?>
                                    <span class="badge badge-online">Online</span><br>
                                    <a href="<?= e($r['meeting_link']) ?>" target="_blank" rel="noopener noreferrer">Meeting Link</a>
                                <?php else: ?>
                                    <span class="badge badge-f2f">Face-to-Face</span><br>
                                    <span class="text-muted"><?= e($r['location']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-<?= strtolower(e($r['status'])) ?>">
                                    <?= e($r['status']) ?>
                                </span>
                                <?php if ($r['status'] === 'Rejected' && !empty($r['rejection_reason'])): ?>
                                    <div class="text-muted" style="margin-top: 0.25rem;">Reason: <?= e($r['rejection_reason']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($r['status'] === 'Pending'): ?>
                                    <div class="inline-form">
                                        <!-- Approve (UC-12) -->
                                        <form method="POST" action="">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="booking_id" value="<?= (int)$r['booking_id'] ?>">
                                            <input type="hidden" name="new_status" value="Approved">
                                            <button type="submit" class="btn-success btn-sm">Approve</button>
                                        </form>
                                        <!-- Reject with optional reason (UC-13) -->
                                        <form method="POST" action="" class="inline-form">
                                            <input type="hidden" name="action" value="update_status">
                                            <input type="hidden" name="booking_id" value="<?= (int)$r['booking_id'] ?>">
                                            <input type="hidden" name="new_status" value="Rejected">
                                            <input type="text" name="rejection_reason" placeholder="Reason (optional)" style="width: 135px; padding: 0.3rem 0.5rem; font-size: 0.8rem;">
                                            <button type="submit" class="btn-danger btn-sm">Reject</button>
                                        </form>
                                    </div>
                                <?php elseif ($r['status'] === 'Approved'): ?>
                                    <!-- Mark Completed (UC-12) -->
                                    <form method="POST" action="">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="booking_id" value="<?= (int)$r['booking_id'] ?>">
                                        <input type="hidden" name="new_status" value="Completed">
                                        <button type="submit" class="btn-info btn-sm">Mark Completed</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">No actions</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-muted">No consultation requests found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- UC-10 Edit / delete slot -->
    <div class="card">
        <div class="card-header">
            <h2>My Consultation Slots (UC-10 Edit / Delete)</h2>
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Consultation Type</th>
                        <th>Location / Meeting Link</th>
                        <th>Status</th>
                        <th>Manage Slot (UC-10)</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($mySlots->num_rows > 0): ?>
                    <?php while ($s = $mySlots->fetch_assoc()): ?>
                        <tr>
                            <td><?= e($s['slot_date']) ?></td>
                            <td><?= e(substr($s['start_time'], 0, 5)) ?> - <?= e(substr($s['end_time'], 0, 5)) ?></td>
                            <td><?= e($s['consultation_type']) ?></td>
                            <td><?= e($s['consultation_type'] === 'Online' ? $s['meeting_link'] : $s['location']) ?></td>
                            <td>
                                <?php if ((int)$s['is_booked'] === 1): ?>
                                    <span class="badge badge-pending">Booked</span>
                                <?php else: ?>
                                    <span class="badge badge-approved">Available</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((int)$s['is_booked'] === 0): ?>
                                    <div class="inline-form">
                                        <a href="edit_slot.php?id=<?= (int)$s['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                        <form method="POST" action="" onsubmit="return confirm('Delete this consultation slot?');">
                                            <input type="hidden" name="action" value="delete_slot">
                                            <input type="hidden" name="slot_id" value="<?= (int)$s['id'] ?>">
                                            <button type="submit" class="btn-danger btn-sm">Delete</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">Locked (Active Booking)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-muted">You have not created any consultation slots yet.</td></tr>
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

<script>
function toggleTypeFields() {
    const type = document.getElementById('consultation_type').value;
    document.getElementById('location_group').style.display = (type === 'Face-to-Face') ? 'block' : 'none';
    document.getElementById('link_group').style.display = (type === 'Online') ? 'block' : 'none';
}
</script>
</body>
</html>
