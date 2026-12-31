<?php
declare(strict_types=1);

function record_slot_activity(
    string $eventType,
    int $actorUserId,
    array $slot,
    ?int $consultationId = null,
    ?string $details = null
): void {
    global $pdo;
    $stmt = $pdo->prepare(
        'INSERT INTO slot_activity_log
         (actor_user_id, event_type, slot_id, consultation_id, slot_date, start_time, end_time,
          allows_face_to_face, allows_online, location, details)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $actorUserId,
        $eventType,
        $slot['slot_id'],
        $consultationId,
        $slot['slot_date'],
        $slot['start_time'],
        $slot['end_time'],
        $slot['allows_face_to_face'],
        $slot['allows_online'],
        $slot['location'],
        $details,
    ]);
}

function slot_activity_snapshot(array $slot): array
{
    return [
        'slot_date' => $slot['slot_date'],
        'start_time' => $slot['start_time'],
        'end_time' => $slot['end_time'],
        'allows_face_to_face' => (bool)$slot['allows_face_to_face'],
        'allows_online' => (bool)$slot['allows_online'],
        'location' => $slot['location'],
    ];
}

function handle_action(): void
{
    global $pdo;
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'login') {
        $email = post_string('email', 150);
        $password = post_string('password', 4096);
        $stmt = $pdo->prepare('SELECT user_id, name, password_hash, role, is_active FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $account = $stmt->fetch();
        if (!$account || !(bool)$account['is_active'] || !password_verify($password, $account['password_hash'])) {
            throw new AppException('Invalid email or password, or the account is inactive.');
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$account['user_id'];
        unset($_SESSION['csrf_token']);
        flash('Welcome, ' . $account['name'] . '.');
        redirect_home();
    }

    if ($action === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('You have been logged out.');
        redirect_home();
    }

    $sessionUser = require_role(['STUDENT', 'LECTURER', 'ADMIN']);

    switch ($action) {
        case 'book':
            require_role(['STUDENT']);
            $slotId = positive_int('slot_id');
            $purpose = post_string('purpose', 255);
            $type = post_string('consultation_type', 20);
            $participant = post_string('participant_type', 20);
            $attendeesRaw = $_POST['attendee_count'] ?? '';
            if (!is_string($attendeesRaw)) {
                throw new AppException('Enter a valid attendee count.');
            }
            $attendeesRaw = trim($attendeesRaw);
            $attendees = null;
            if ($participant === 'GROUP') {
                $attendees = filter_var($attendeesRaw, FILTER_VALIDATE_INT);
                if ($attendees === false || $attendees < 2) {
                    throw new AppException('For a group consultation, enter an approximate attendee count of at least 2.');
                }
            } elseif ($participant !== 'INDIVIDUAL') {
                throw new AppException('Choose Individual or Group for the consultation.');
            }
            if (!in_array($type, ['FACE_TO_FACE', 'ONLINE'], true)) {
                throw new AppException('Choose a valid consultation type.');
            }

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare(
                    'SELECT s.*, u.is_active AS lecturer_active FROM consultation_slots s
                     JOIN users u ON u.user_id = s.lecturer_id WHERE s.slot_id = ? FOR UPDATE'
                );
                $stmt->execute([$slotId]);
                $slot = $stmt->fetch();
                if (!$slot || !(bool)$slot['lecturer_active'] || !(bool)$slot['is_active'] || (bool)$slot['is_booked']
                    || strtotime($slot['slot_date'] . ' ' . $slot['start_time']) <= time()) {
                    throw new AppException('This slot is no longer available. Refresh the page and choose another.');
                }
                if (($type === 'FACE_TO_FACE' && !(bool)$slot['allows_face_to_face'])
                    || ($type === 'ONLINE' && !(bool)$slot['allows_online'])) {
                    throw new AppException('That consultation type is not allowed for this slot.');
                }
                $stmt = $pdo->prepare(
                    "SELECT consultation_id FROM consultations WHERE slot_id = ? AND status IN ('PENDING','APPROVED')"
                );
                $stmt->execute([$slotId]);
                if ($stmt->fetch()) {
                    throw new AppException('This slot has just been booked. Refresh the page and choose another.');
                }
                $stmt = $pdo->prepare(
                    'INSERT INTO consultations (slot_id, student_id, purpose, consultation_type, participant_type, attendee_count, status)
                     VALUES (?, ?, ?, ?, ?, ?, "PENDING")'
                );
                $stmt->execute([$slotId, $sessionUser['user_id'], $purpose, $type, $participant, $attendees]);
                $consultationId = (int)$pdo->lastInsertId();
                $pdo->prepare('UPDATE consultation_slots SET is_booked = 1 WHERE slot_id = ?')->execute([$slotId]);
                notify_user(
                    (int)$slot['lecturer_id'],
                    $consultationId,
                    'REQUESTED',
                    'A student has requested your consultation slot.',
                    'New consultation request on SlotMe',
                    'A student has requested a consultation slot on ' . $slot['slot_date'] . ' at ' . substr((string)$slot['start_time'], 0, 5) . '. Please review the request in SlotMe.'
                );
                record_slot_activity('BOOKED', (int)$sessionUser['user_id'], $slot, $consultationId);
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            flash('Consultation requested. Its status is Pending.');
            break;

        case 'cancel':
            require_role(['STUDENT']);
            $consultationId = positive_int('consultation_id');
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare(
                    'SELECT c.*, s.lecturer_id, s.slot_date, s.start_time, s.end_time, s.allows_face_to_face,
                            s.allows_online, s.location
                     FROM consultations c JOIN consultation_slots s ON s.slot_id = c.slot_id
                     WHERE c.consultation_id = ? AND c.student_id = ? FOR UPDATE'
                );
                $stmt->execute([$consultationId, $sessionUser['user_id']]);
                $consultation = $stmt->fetch();
                if (!$consultation || !in_array($consultation['status'], ['PENDING', 'APPROVED'], true)) {
                    throw new AppException('Only Pending or Approved consultations can be cancelled.');
                }
                $pdo->prepare("UPDATE consultations SET status = 'CANCELLED' WHERE consultation_id = ?")->execute([$consultationId]);
                $pdo->prepare('UPDATE consultation_slots SET is_booked = 0 WHERE slot_id = ?')->execute([$consultation['slot_id']]);
                notify_user(
                    (int)$consultation['lecturer_id'],
                    $consultationId,
                    'CANCELLED',
                    'A student cancelled a consultation.',
                    'Consultation cancelled',
                    'A student cancelled the consultation scheduled for ' . $consultation['slot_date'] . ' at ' . substr((string)$consultation['start_time'], 0, 5) . '.'
                );
                notify_user(
                    (int)$sessionUser['user_id'],
                    $consultationId,
                    'CANCELLED',
                    'Your consultation was cancelled.',
                    'Consultation cancelled',
                    'Your consultation scheduled for ' . $consultation['slot_date'] . ' at ' . substr((string)$consultation['start_time'], 0, 5) . ' has been cancelled.'
                );
                record_slot_activity('CANCELLED', (int)$sessionUser['user_id'], $consultation, $consultationId);
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            flash('Consultation cancelled and its slot released.');
            break;

        case 'create_slot':
            require_role(['LECTURER']);
            [$date, $start, $end, $face, $online, $location] = require_valid_slot_fields();
            $pdo->beginTransaction();
            try {
                $pdo->prepare('SELECT user_id FROM users WHERE user_id = ? FOR UPDATE')->execute([$sessionUser['user_id']]);
                $stmt = $pdo->prepare(
                    'SELECT slot_id FROM consultation_slots WHERE lecturer_id = ? AND is_active = 1 AND slot_date = ?
                     AND start_time < ? AND end_time > ? FOR UPDATE'
                );
                $stmt->execute([$sessionUser['user_id'], $date, $end, $start]);
                if ($stmt->fetch()) {
                    throw new AppException('This slot overlaps another slot on your schedule.');
                }
                $stmt = $pdo->prepare(
                    'INSERT INTO consultation_slots
                     (lecturer_id, slot_date, start_time, end_time, allows_face_to_face, allows_online, location)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$sessionUser['user_id'], $date, $start, $end, $face, $online, $location ?: null]);
                $slotId = (int)$pdo->lastInsertId();
                record_slot_activity('SLOT_CREATED', (int)$sessionUser['user_id'], [
                    'slot_id' => $slotId,
                    'slot_date' => $date,
                    'start_time' => $start,
                    'end_time' => $end,
                    'allows_face_to_face' => $face,
                    'allows_online' => $online,
                    'location' => $location ?: null,
                ]);
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            flash('Consultation slot created.');
            break;

        case 'edit_slot':
            require_role(['LECTURER']);
            $slotId = positive_int('slot_id');
            [$date, $start, $end, $face, $online, $location] = require_valid_slot_fields();
            $pdo->beginTransaction();
            try {
                $pdo->prepare('SELECT user_id FROM users WHERE user_id = ? FOR UPDATE')->execute([$sessionUser['user_id']]);
                $stmt = $pdo->prepare(
                    'SELECT * FROM consultation_slots
                     WHERE slot_id = ? AND lecturer_id = ? AND is_active = 1 AND is_booked = 0 FOR UPDATE'
                );
                $stmt->execute([$slotId, $sessionUser['user_id']]);
                $existingSlot = $stmt->fetch();
                if (!$existingSlot) {
                    throw new AppException('Only your active, unbooked slots can be edited.');
                }
                $stmt = $pdo->prepare(
                    'SELECT slot_id FROM consultation_slots WHERE lecturer_id = ? AND is_active = 1 AND slot_id <> ? AND slot_date = ?
                     AND start_time < ? AND end_time > ? FOR UPDATE'
                );
                $stmt->execute([$sessionUser['user_id'], $slotId, $date, $end, $start]);
                if ($stmt->fetch()) {
                    throw new AppException('This slot overlaps another slot on your schedule.');
                }
                $stmt = $pdo->prepare(
                    'UPDATE consultation_slots SET slot_date = ?, start_time = ?, end_time = ?, allows_face_to_face = ?,
                     allows_online = ?, location = ? WHERE slot_id = ?'
                );
                $stmt->execute([$date, $start, $end, $face, $online, $location ?: null, $slotId]);
                $updatedSlot = array_merge($existingSlot, [
                    'slot_date' => $date,
                    'start_time' => $start,
                    'end_time' => $end,
                    'allows_face_to_face' => $face,
                    'allows_online' => $online,
                    'location' => $location ?: null,
                ]);
                $details = json_encode([
                    'before' => slot_activity_snapshot($existingSlot),
                    'after' => slot_activity_snapshot($updatedSlot),
                ], JSON_THROW_ON_ERROR);
                record_slot_activity('SLOT_UPDATED', (int)$sessionUser['user_id'], $updatedSlot, null, $details);
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            flash('Consultation slot updated.');
            break;

        case 'delete_slot':
            require_role(['LECTURER']);
            $slotId = positive_int('slot_id');
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare(
                    'SELECT * FROM consultation_slots
                     WHERE slot_id = ? AND lecturer_id = ? AND is_booked = 0 AND is_active = 1 FOR UPDATE'
                );
                $stmt->execute([$slotId, $sessionUser['user_id']]);
                $slot = $stmt->fetch();
                if (!$slot) {
                    throw new AppException('Only your active, unbooked slots can be deleted.');
                }
                $pdo->prepare('UPDATE consultation_slots SET is_active = 0 WHERE slot_id = ?')->execute([$slotId]);
                record_slot_activity('SLOT_REMOVED', (int)$sessionUser['user_id'], $slot);
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            flash('Consultation slot deleted.');
            break;

        case 'update_status':
            require_role(['LECTURER']);
            $consultationId = positive_int('consultation_id');
            $newStatus = post_string('new_status', 20);
            $reason = post_string('rejection_reason', 255, false);
            $meetingLink = post_string('meeting_link', 255, false);
            if (!in_array($newStatus, ['APPROVED', 'REJECTED', 'COMPLETED'], true)) {
                throw new AppException('Choose a valid consultation status.');
            }
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare(
                    'SELECT c.*, s.lecturer_id, s.slot_date, s.start_time, s.end_time, s.allows_face_to_face,
                            s.allows_online, s.location
                     FROM consultations c
                     JOIN consultation_slots s ON s.slot_id = c.slot_id
                     WHERE c.consultation_id = ? AND s.lecturer_id = ? FOR UPDATE'
                );
                $stmt->execute([$consultationId, $sessionUser['user_id']]);
                $consultation = $stmt->fetch();
                if (!$consultation) {
                    throw new AppException('Consultation not found.');
                }
                $valid = ($consultation['status'] === 'PENDING' && in_array($newStatus, ['APPROVED', 'REJECTED'], true))
                    || ($consultation['status'] === 'APPROVED' && $newStatus === 'COMPLETED');
                if (!$valid) {
                    throw new AppException('That status transition is not allowed. Pending can be approved or rejected; Approved can be completed.');
                }
                if ($newStatus === 'APPROVED' && $consultation['consultation_type'] === 'ONLINE' && $meetingLink === '') {
                    throw new AppException('Provide a meeting link when approving an online consultation.');
                }
                if ($newStatus === 'APPROVED' && $consultation['consultation_type'] === 'ONLINE'
                    && (!filter_var($meetingLink, FILTER_VALIDATE_URL)
                        || !in_array(parse_url($meetingLink, PHP_URL_SCHEME), ['http', 'https'], true))) {
                    throw new AppException('Enter a valid HTTPS or HTTP meeting link to approve this online consultation.');
                }
                $stmt = $pdo->prepare(
                    'UPDATE consultations SET status = ?, rejection_reason = ?, meeting_link = ? WHERE consultation_id = ?'
                );
                $stmt->execute([
                    $newStatus,
                    $newStatus === 'REJECTED' ? ($reason ?: null) : null,
                    $newStatus === 'APPROVED' && $consultation['consultation_type'] === 'ONLINE'
                        ? $meetingLink
                        : ($newStatus === 'COMPLETED' ? $consultation['meeting_link'] : null),
                    $consultationId,
                ]);
                if ($newStatus === 'REJECTED') {
                    $pdo->prepare('UPDATE consultation_slots SET is_booked = 0 WHERE slot_id = ?')->execute([$consultation['slot_id']]);
                }
                $message = 'Your consultation was ' . strtolower($newStatus) . '.';
                $emailDetails = 'The consultation for ' . $consultation['slot_date'] . ' at ' . substr((string)$consultation['start_time'], 0, 5) . ' was ' . strtolower($newStatus) . '.';
                if ($newStatus === 'REJECTED' && $reason !== '') {
                    $emailDetails .= ' Lecturer\'s note: ' . $reason;
                }
                if ($newStatus === 'APPROVED' && $consultation['consultation_type'] === 'ONLINE' && $meetingLink !== '') {
                    $emailDetails .= ' Meeting link: ' . $meetingLink;
                }
                notify_user(
                    (int)$consultation['student_id'],
                    $consultationId,
                    $newStatus,
                    $message,
                    'Consultation ' . strtolower($newStatus) . ' - SlotMe',
                    $emailDetails
                );
                notify_user(
                    (int)$sessionUser['user_id'],
                    $consultationId,
                    $newStatus,
                    'Consultation status updated to ' . strtolower($newStatus) . '.',
                    'Consultation status updated - SlotMe',
                    'You updated the consultation status to ' . strtolower($newStatus) . ' for ' . $consultation['slot_date'] . ' at ' . substr((string)$consultation['start_time'], 0, 5) . '.'
                );
                record_slot_activity($newStatus, (int)$sessionUser['user_id'], $consultation, $consultationId);
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            flash('Consultation status updated.');
            break;

        case 'create_account':
            require_role(['ADMIN']);
            $name = post_string('name', 100);
            $email = post_string('email', 150);
            $role = post_string('role', 20);
            $password = post_string('password', 4096);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
                throw new AppException('Enter a valid email and a password of at least 8 characters.');
            }
            if (!in_array($role, ['STUDENT', 'LECTURER'], true)) {
                throw new AppException('Administrators can create student or lecturer accounts.');
            }
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
                $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
                $userId = (int)$pdo->lastInsertId();
                if ($role === 'STUDENT') {
                    $number = post_string('student_no', 20);
                    $pdo->prepare('INSERT INTO students (user_id, student_no) VALUES (?, ?)')->execute([$userId, $number]);
                } else {
                    $number = post_string('staff_no', 20);
                    $room = post_string('office_room', 50, false);
                    $pdo->prepare('INSERT INTO lecturers (user_id, staff_no, office_room) VALUES (?, ?, ?)')->execute([$userId, $number, $room ?: null]);
                }
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($exception instanceof PDOException && $exception->getCode() === '23000') {
                    throw new AppException('That email or student/staff number is already in use.');
                }
                throw $exception;
            }
            flash('User account created.');
            break;

        case 'edit_account':
            require_role(['ADMIN']);
            $userId = positive_int('user_id');
            $name = post_string('name', 100);
            $email = post_string('email', 150);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new AppException('Enter a valid email address.');
            }
            $passwordRaw = $_POST['new_password'] ?? '';
            if (!is_string($passwordRaw)) {
                throw new AppException('The new password is invalid.');
            }
            $password = trim($passwordRaw);
            if ($password !== '' && strlen($password) < 8) {
                throw new AppException('A new password must be at least 8 characters.');
            }
            $studentNo = isset($_POST['student_no']) ? post_string('student_no', 20) : null;
            $staffNo = isset($_POST['staff_no']) ? post_string('staff_no', 20) : null;
            $officeRoom = isset($_POST['staff_no']) ? post_string('office_room', 50, false) : null;
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('UPDATE users SET name = ?, email = ? WHERE user_id = ?');
                $stmt->execute([$name, $email, $userId]);
                if ($stmt->rowCount() === 0) {
                    $stmt = $pdo->prepare('SELECT user_id FROM users WHERE user_id = ?');
                    $stmt->execute([$userId]);
                    if (!$stmt->fetch()) {
                        throw new AppException('User account not found.');
                    }
                }
                if ($password !== '') {
                    $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
                        ->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
                }
                if ($studentNo !== null) {
                    $stmt = $pdo->prepare('UPDATE students SET student_no = ? WHERE user_id = ?');
                    $stmt->execute([$studentNo, $userId]);
                }
                if ($staffNo !== null) {
                    $stmt = $pdo->prepare('UPDATE lecturers SET staff_no = ?, office_room = ? WHERE user_id = ?');
                    $stmt->execute([$staffNo, $officeRoom ?: null, $userId]);
                }
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($exception instanceof PDOException && $exception->getCode() === '23000') {
                    throw new AppException('That email or student/staff number is already in use.');
                }
                throw $exception;
            }
            flash('User account updated.');
            break;

        case 'toggle_account':
            require_role(['ADMIN']);
            $userId = positive_int('user_id');
            if ($userId === (int)$sessionUser['user_id']) {
                throw new AppException('You cannot deactivate your own administrator account.');
            }
            $active = $_POST['is_active'] ?? '';
            if (!is_string($active)) {
                throw new AppException('The requested account status is invalid.');
            }
            if (!in_array($active, ['0', '1'], true)) {
                throw new AppException('The requested account status is invalid.');
            }
            $stmt = $pdo->prepare('UPDATE users SET is_active = ? WHERE user_id = ? AND role IN ("STUDENT","LECTURER")');
            $stmt->execute([(int)$active, $userId]);
            if ($stmt->rowCount() !== 1) {
                throw new AppException('Student or lecturer account not found.');
            }
            flash($active === '1' ? 'Account reactivated.' : 'Account deactivated.');
            break;

        case 'read_notifications':
            $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
            $stmt->execute([$sessionUser['user_id']]);
            flash('Notifications marked as read.');
            break;

        default:
            throw new AppException('The requested action is not available.');
    }
    redirect_home();
}
