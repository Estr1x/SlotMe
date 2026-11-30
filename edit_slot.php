<?php
require_once 'config/auth.php';
requireRole('lecturer');

$lecturer_id = (int)$_SESSION['user_id'];
$slot_id = intval($_GET['id'] ?? 0);
$error = '';

$stmt = $conn->prepare("SELECT * FROM consultation_slots WHERE id = ? AND lecturer_id = ?");
$stmt->bind_param("ii", $slot_id, $lecturer_id);
$stmt->execute();
$slot = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$slot || (int)$slot['is_booked'] === 1) {
    header("Location: lecturer_dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $slot_date = $_POST['slot_date'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $consultation_type = $_POST['consultation_type'] ?? 'Face-to-Face';
    $location = trim($_POST['location'] ?? '');
    $meeting_link = trim($_POST['meeting_link'] ?? '');

    if (empty($slot_date) || empty($start_time) || empty($end_time)) {
        $error = "Date, start time, and end time are required.";
    } elseif ($slot_date < date('Y-m-d')) {
        $error = "Slot date cannot be in the past.";
    } elseif ($end_time <= $start_time) {
        $error = "End time must be later than start time.";
    } elseif (!in_array($consultation_type, ['Face-to-Face', 'Online'], true)) {
        $error = "Invalid consultation type.";
    } elseif ($consultation_type === 'Face-to-Face' && empty($location)) {
        $error = "Please enter a consultation location for Face-to-Face sessions.";
    } elseif ($consultation_type === 'Online' && empty($meeting_link)) {
        $error = "Please enter a meeting link for Online sessions.";
    } else {
        // Check overlap excluding current slot
        $overlapStmt = $conn->prepare("
            SELECT id FROM consultation_slots
            WHERE lecturer_id = ? AND id != ? AND slot_date = ? AND start_time < ? AND end_time > ?
        ");
        $overlapStmt->bind_param("iisss", $lecturer_id, $slot_id, $slot_date, $end_time, $start_time);
        $overlapStmt->execute();
        $hasOverlap = $overlapStmt->get_result()->num_rows > 0;
        $overlapStmt->close();

        if ($hasOverlap) {
            $error = "Updated time overlaps with another existing slot.";
        } else {
            $locVal = ($consultation_type === 'Face-to-Face') ? $location : null;
            $linkVal = ($consultation_type === 'Online') ? $meeting_link : null;

            $updStmt = $conn->prepare("
                UPDATE consultation_slots
                SET slot_date = ?, start_time = ?, end_time = ?, consultation_type = ?, location = ?, meeting_link = ?
                WHERE id = ? AND lecturer_id = ? AND is_booked = 0
            ");
            $updStmt->bind_param("ssssssii", $slot_date, $start_time, $end_time, $consultation_type, $locVal, $linkVal, $slot_id, $lecturer_id);

            if ($updStmt->execute()) {
                header("Location: lecturer_dashboard.php");
                exit;
            } else {
                $error = "Failed to update slot.";
            }
            $updStmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UC-10 Edit Consultation Slot</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container" style="max-width: 720px;">
    <div class="card">
        <div class="card-header">
            <h2>Edit Consultation Slot (UC-10 / UC-14)</h2>
            <a href="lecturer_dashboard.php" class="btn btn-muted btn-sm">Back to Dashboard</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-row">
                <div>
                    <label for="slot_date">Date</label>
                    <input type="date" id="slot_date" name="slot_date" value="<?= e($slot['slot_date']) ?>" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div>
                    <label for="start_time">Start Time</label>
                    <input type="time" id="start_time" name="start_time" value="<?= e(substr($slot['start_time'], 0, 5)) ?>" required>
                </div>
                <div>
                    <label for="end_time">End Time</label>
                    <input type="time" id="end_time" name="end_time" value="<?= e(substr($slot['end_time'], 0, 5)) ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="consultation_type">Consultation Type (UC-14)</label>
                <select id="consultation_type" name="consultation_type" onchange="toggleTypeFields()">
                    <option value="Face-to-Face" <?= $slot['consultation_type'] === 'Face-to-Face' ? 'selected' : '' ?>>Face-to-Face</option>
                    <option value="Online" <?= $slot['consultation_type'] === 'Online' ? 'selected' : '' ?>>Online</option>
                </select>
            </div>

            <div class="form-group" id="location_group" style="display: <?= $slot['consultation_type'] === 'Face-to-Face' ? 'block' : 'none' ?>;">
                <label for="location">Consultation Location</label>
                <input type="text" id="location" name="location" value="<?= e($slot['location'] ?? '') ?>" placeholder="e.g. Room 3.14, SOC Building">
            </div>

            <div class="form-group" id="link_group" style="display: <?= $slot['consultation_type'] === 'Online' ? 'block' : 'none' ?>;">
                <label for="meeting_link">Online Meeting Link</label>
                <input type="url" id="meeting_link" name="meeting_link" value="<?= e($slot['meeting_link'] ?? '') ?>" placeholder="e.g. https://meet.google.com/abc-defg-hij">
            </div>

            <button type="submit" class="btn-success">Save Changes</button>
        </form>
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
