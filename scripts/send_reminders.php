<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

try {
    $pdo->exec(
        "ALTER TABLE notifications
         MODIFY COLUMN type ENUM('REQUESTED','APPROVED','REJECTED','CANCELLED','COMPLETED','REMINDER') NOT NULL"
    );
} catch (Throwable $exception) {
    fwrite(STDERR, 'Could not update notification types: ' . $exception->getMessage() . PHP_EOL);
}

$consultations = $pdo->query(
    "SELECT c.consultation_id, c.status, s.slot_date, s.start_time, s.end_time,
            su.user_id AS student_id, su.name AS student_name, su.email AS student_email,
            lu.user_id AS lecturer_id, lu.name AS lecturer_name, lu.email AS lecturer_email
     FROM consultations c
     JOIN consultation_slots s ON s.slot_id = c.slot_id
     JOIN users su ON su.user_id = c.student_id
     JOIN users lu ON lu.user_id = s.lecturer_id
     WHERE c.status = 'APPROVED'
       AND su.is_active = 1
       AND lu.is_active = 1
       AND (
            s.slot_date = CURDATE()
            OR TIMESTAMP(s.slot_date, s.start_time) BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 1 HOUR)
       )
     ORDER BY s.slot_date, s.start_time"
)->fetchAll();

$sent = 0;
$inApp = 0;

foreach ($consultations as $consultation) {
    $dateTime = date('D, M j, Y \a\t g:i a', strtotime($consultation['slot_date'] . ' ' . $consultation['start_time']));
    $slotTimestamp = strtotime($consultation['slot_date'] . ' ' . $consultation['start_time']);
    $nowTimestamp = time();
    $reminderKinds = [];

    if ((string)$consultation['slot_date'] === date('Y-m-d') && $slotTimestamp > $nowTimestamp) {
        $reminderKinds[] = [
            'key' => 'TODAY',
            'prefix' => 'Today reminder:',
        ];
    }
    if ($slotTimestamp > $nowTimestamp && $slotTimestamp - $nowTimestamp <= 3600) {
        $reminderKinds[] = [
            'key' => 'ONE_HOUR',
            'prefix' => 'One-hour reminder:',
        ];
    }

    foreach ($reminderKinds as $reminderKind) {
        $pairs = [
            [
                'user_id' => (int)$consultation['student_id'],
                'name' => (string)$consultation['student_name'],
                'email' => (string)$consultation['student_email'],
                'message' => $reminderKind['prefix'] . ' your consultation with ' . $consultation['lecturer_name'] . ' is on ' . $dateTime . '.',
            ],
            [
                'user_id' => (int)$consultation['lecturer_id'],
                'name' => (string)$consultation['lecturer_name'],
                'email' => (string)$consultation['lecturer_email'],
                'message' => $reminderKind['prefix'] . ' your consultation with ' . $consultation['student_name'] . ' is on ' . $dateTime . '.',
            ],
        ];

        foreach ($pairs as $recipient) {
            $check = $pdo->prepare(
                "SELECT notification_id FROM notifications
                 WHERE user_id = ? AND consultation_id = ? AND type = 'REMINDER'
                   AND channel = 'IN_APP' AND message = ?
                 LIMIT 1"
            );
            $check->execute([
                $recipient['user_id'],
                (int)$consultation['consultation_id'],
                $recipient['message'],
            ]);
            if (!$check->fetch()) {
            $insert = $pdo->prepare(
                'INSERT INTO notifications
                 (user_id, consultation_id, type, channel, message)
                 VALUES (?, ?, "REMINDER", "IN_APP", ?)'
            );
            $insert->execute([
                $recipient['user_id'],
                (int)$consultation['consultation_id'],
                $recipient['message'],
            ]);
            $inApp++;
            }

            $emailCheck = $pdo->prepare(
                "SELECT notification_id FROM notifications
                 WHERE user_id = ? AND consultation_id = ? AND type = 'REMINDER'
                   AND channel = 'EMAIL' AND message LIKE ?
                 LIMIT 1"
            );
            $emailCheck->execute([
                $recipient['user_id'],
                (int)$consultation['consultation_id'],
                $recipient['message'] . '%',
            ]);
            if (!$emailCheck->fetch()
                && send_email(
                    $recipient['email'],
                    $recipient['name'],
                    $reminderKind['key'] === 'TODAY'
                        ? 'Consultation reminder for today - SlotMe'
                        : 'Consultation starts in one hour - SlotMe',
                    $recipient['message']
                )) {
                $insertEmail = $pdo->prepare(
                    'INSERT INTO notifications
                     (user_id, consultation_id, type, channel, message, is_read)
                     VALUES (?, ?, "REMINDER", "EMAIL", ?, 1)'
                );
                $insertEmail->execute([
                    $recipient['user_id'],
                    (int)$consultation['consultation_id'],
                    $recipient['message'] . ' Email sent.',
                ]);
                $sent++;
            }
        }
    }
}

echo 'Created ' . $inApp . ' in-app reminder(s); sent ' . $sent . ' email reminder(s).' . PHP_EOL;
