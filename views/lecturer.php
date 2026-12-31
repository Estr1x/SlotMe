<?php
$role = 'LECTURER';
require __DIR__ . '/layout-top.php';
$openSlotCount = count(array_filter($slots, static fn(array $slot): bool => !(bool)$slot['is_booked'] && strtotime($slot['slot_date'] . ' ' . $slot['start_time']) > time()));
?>
<?php if ($currentPage === 'dashboard'): ?>
<section class="welcome-row">
    <div><p class="section-kicker">LECTURER OVERVIEW</p><h2>Welcome, <?= e($user['name']) ?>.</h2><p>Review student requests and manage your consultation availability.</p></div>
    <a class="button primary" href="index.php?page=create-slot">+ Publish a time</a>
</section>
<section class="summary-strip" aria-label="Lecturer dashboard summary">
    <div class="summary-item"><span class="summary-icon olive">◷</span><div><strong><?= $openSlotCount ?></strong><span>open slots</span></div></div>
    <div class="summary-item"><span class="summary-icon amber">…</span><div><strong><?= $counts['PENDING'] ?></strong><span>need a reply</span></div></div>
    <div class="summary-item"><span class="summary-icon green">✓</span><div><strong><?= $counts['APPROVED'] ?></strong><span>approved</span></div></div>
    <div class="summary-item"><span class="summary-icon lilac">↗</span><div><strong><?= count($reminders) ?></strong><span>upcoming today</span></div></div>
</section>
<?php endif; ?>

<section class="welcome-row">
    <?php if ($currentPage === 'requests'): ?>
        <div><p class="section-kicker">YOUR TIME, WELL SPENT</p><h2>Make room for your students.</h2><p>Review requests and keep each consultation moving with a clear status.</p></div>
        <a class="button primary" href="index.php?page=create-slot">+ Publish a time</a>
    <?php elseif ($currentPage === 'create-slot'): ?>
        <div><p class="section-kicker">ADD TO YOUR DIARY</p><h2>Offer a time to talk.</h2><p>Choose when you are free and which consultation formats students may request.</p></div>
    <?php else: ?>
        <div><p class="section-kicker">YOUR PUBLISHED TIMES</p><h2>Your availability, at a glance.</h2><p>Edit or remove open times here. Booked slots stay protected.</p></div>
        <a class="button primary" href="index.php?page=create-slot">+ Publish a time</a>
    <?php endif; ?>
</section>
<?php if ($reminders): ?>
<section class="notice reminder"><span class="notice-mark">↗</span><div><strong>Coming up today or within the next hour</strong>
    <?php foreach ($reminders as $reminder): ?><p><?= e(date('D, M j · g:i a', strtotime($reminder['slot_date'] . ' ' . $reminder['start_time']))) ?> · <?= e($reminder['student_name']) ?></p><?php endforeach; ?></div>
</section>
<?php endif; ?>
<?php if ($currentPage === 'requests'): ?>
<section class="summary-strip" aria-label="Consultation summary">
    <div class="summary-item"><span class="summary-icon olive">◷</span><div><strong><?= $openSlotCount ?></strong><span>open times</span></div></div>
    <div class="summary-item"><span class="summary-icon amber">…</span><div><strong><?= $counts['PENDING'] ?></strong><span>need a reply</span></div></div>
    <div class="summary-item"><span class="summary-icon green">✓</span><div><strong><?= $counts['APPROVED'] ?></strong><span>approved</span></div></div>
    <div class="summary-item"><span class="summary-icon lilac">↗</span><div><strong><?= $counts['COMPLETED'] ?></strong><span>completed</span></div></div>
</section>
<?php endif; ?>

<?php if ($currentPage === 'create-slot'): ?>
<section class="content-section" id="create-slot">
    <div class="section-heading"><div><p class="section-kicker">ADD TO YOUR DIARY</p><h2>Publish availability</h2></div></div>
    <form method="post" class="slot-editor">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="create_slot"><input type="hidden" name="page" value="create-slot">
        <div class="editor-fields">
            <label>Date<input type="date" name="slot_date" min="<?= e(date('Y-m-d')) ?>" required></label>
            <label>Starts at<input type="time" name="start_time" required></label>
            <label>Ends at<input type="time" name="end_time" required></label>
            <label>Room or location<input name="location" maxlength="100" placeholder="Needed for face-to-face sessions"></label>
        </div>
        <div class="editor-footer"><fieldset class="type-options"><legend>Which formats can students choose?</legend>
            <label class="check-label"><input type="checkbox" name="allows_face_to_face" value="1"> Face-to-Face</label>
            <label class="check-label"><input type="checkbox" name="allows_online" value="1"> Online</label>
        </fieldset><button class="button book-button" type="submit">Publish time <span aria-hidden="true">→</span></button></div>
    </form>
</section>
<?php endif; ?>

<?php if ($currentPage === 'requests'): ?>
<section class="content-section" id="requests">
    <div class="section-heading"><div><p class="section-kicker">IN YOUR INBOX</p><h2>Student requests</h2></div><span class="section-aside"><?= count($consultations) ?> total</span></div>
    <?php if ($consultations): ?><div class="work-list">
        <?php foreach ($consultations as $consultation): ?>
            <article class="work-card">
                <div class="work-heading">
                    <div class="student-avatar"><?= e(mb_strtoupper(mb_substr($consultation['student_name'], 0, 1))) ?></div>
                    <div class="work-title"><span class="micro-label"><?= e($consultation['student_email']) ?></span><h3><?= e($consultation['purpose']) ?></h3></div>
                    <span class="status <?= e(strtolower($consultation['status'])) ?>"><?= e(ucfirst(strtolower($consultation['status']))) ?></span>
                </div>
                <div class="work-details">
                    <span><?= e($consultation['student_name']) ?></span>
                    <span><?= e(date('D, M j', strtotime($consultation['slot_date']))) ?> · <?= e(date('g:i a', strtotime($consultation['start_time']))) ?>–<?= e(date('g:i a', strtotime($consultation['end_time']))) ?></span>
                    <span><?= e(consultation_type_label($consultation['consultation_type'])) ?> · <?= e(ucfirst(strtolower($consultation['participant_type']))) ?><?= $consultation['attendee_count'] ? ' (' . (int)$consultation['attendee_count'] . ')' : '' ?></span>
                </div>
                <?php if ($consultation['meeting_link']): ?><a class="detail-link" href="<?= e($consultation['meeting_link']) ?>" target="_blank" rel="noopener noreferrer">Open meeting link ↗</a><?php endif; ?>
                <?php if ($consultation['rejection_reason']): ?><p class="inline-detail">Reason: <?= e($consultation['rejection_reason']) ?></p><?php endif; ?>
                <?php if ($consultation['status'] === 'PENDING' || $consultation['status'] === 'APPROVED'): ?>
                    <form method="post" class="status-editor" onsubmit="return confirmConsultationUpdate(this)">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="update_status"><input type="hidden" name="consultation_id" value="<?= (int)$consultation['consultation_id'] ?>"><input type="hidden" name="page" value="requests">
                        <label>Next step<select name="new_status" required>
                            <?php if ($consultation['status'] === 'PENDING'): ?><option value="APPROVED">Approve request</option><option value="REJECTED">Reject request</option>
                            <?php else: ?><option value="COMPLETED">Mark completed</option><?php endif; ?>
                        </select></label>
                        <?php if ($consultation['status'] === 'PENDING'): ?>
                            <?php if ($consultation['consultation_type'] === 'ONLINE'): ?><label>Meeting link<input type="url" name="meeting_link" maxlength="255" placeholder="Required to approve online"></label><?php endif; ?>
                            <label class="reason-field">Rejection note <span>(optional)</span><input name="rejection_reason" maxlength="255" placeholder="Shown to the student if rejected"></label>
                        <?php endif; ?>
                        <button class="button dark-button" type="submit"><?= $consultation['status'] === 'PENDING' ? 'Save decision' : 'Update status' ?></button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div><?php else: ?><div class="empty-state"><span class="empty-illustration">✳</span><h3>No requests yet</h3><p>Student requests will appear here once a time is booked.</p></div><?php endif; ?>
</section>
<?php endif; ?>

<?php if ($currentPage === 'my-slots'): ?>
<section class="content-section" id="my-slots">
    <div class="section-heading"><div><p class="section-kicker">YOUR PUBLISHED TIMES</p><h2>My availability</h2></div><span class="section-aside"><?= count($slots) ?> total</span></div>
    <?php if ($slots): ?><div class="managed-slots">
        <?php foreach ($slots as $slot): ?>
            <article class="managed-slot">
                <div class="managed-date"><span><?= e(date('D', strtotime($slot['slot_date']))) ?></span><strong><?= e(date('M j', strtotime($slot['slot_date']))) ?></strong><small><?= e(date('g:i a', strtotime($slot['start_time']))) ?>–<?= e(date('g:i a', strtotime($slot['end_time']))) ?></small></div>
                <div class="managed-info"><div class="type-tags"><?php if ((bool)$slot['allows_face_to_face']): ?><span class="badge">Face-to-Face</span><?php endif; ?><?php if ((bool)$slot['allows_online']): ?><span class="badge blue">Online</span><?php endif; ?></div><p><?= e($slot['location'] ?? 'Online link is added when you approve a request') ?></p></div>
                <div class="managed-state"><?php if ((bool)$slot['is_booked']): ?><span class="status pending">Booked</span>
                    <?php elseif (strtotime($slot['slot_date'] . ' ' . $slot['start_time']) <= time()): ?><span class="status cancelled">Past</span>
                    <?php else: ?><span class="status completed">Open</span><?php endif; ?></div>
                <?php if (!(bool)$slot['is_booked']): ?>
                    <div class="managed-actions">
                        <details class="edit-details"><summary>Edit details</summary>
                            <form method="post" class="stack compact-form">
                                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="edit_slot"><input type="hidden" name="slot_id" value="<?= (int)$slot['slot_id'] ?>"><input type="hidden" name="page" value="my-slots">
                                <label>Date<input type="date" name="slot_date" min="<?= e(date('Y-m-d')) ?>" value="<?= e($slot['slot_date']) ?>" required></label>
                                <label>Starts at<input type="time" name="start_time" value="<?= e(substr($slot['start_time'], 0, 5)) ?>" required></label>
                                <label>Ends at<input type="time" name="end_time" value="<?= e(substr($slot['end_time'], 0, 5)) ?>" required></label>
                                <label>Location<input name="location" maxlength="100" value="<?= e($slot['location'] ?? '') ?>"></label>
                                <label class="check-label"><input type="checkbox" name="allows_face_to_face" value="1" <?= (bool)$slot['allows_face_to_face'] ? 'checked' : '' ?>> Face-to-Face</label>
                                <label class="check-label"><input type="checkbox" name="allows_online" value="1" <?= (bool)$slot['allows_online'] ? 'checked' : '' ?>> Online</label>
                                <button class="button dark-button" type="submit">Save changes</button>
                            </form>
                        </details>
                        <form method="post" onsubmit="return confirm('Remove this availability?')">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="delete_slot"><input type="hidden" name="slot_id" value="<?= (int)$slot['slot_id'] ?>"><input type="hidden" name="page" value="my-slots">
                            <button class="text-button danger-text" type="submit">Remove</button>
                        </form>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div><?php else: ?><div class="empty-state compact-empty"><h3>Your diary is open</h3><p>Publish a time above to let students request a consultation.</p></div><?php endif; ?>
</section>
<?php endif; ?>
<script>
function confirmConsultationUpdate(form) {
    const status = form.querySelector('[name="new_status"]').value;
    if (status === 'REJECTED') {
        return confirm('Reject this request? The slot will be released and the student will be notified.');
    }
    if (status === 'COMPLETED') {
        return confirm('Mark this consultation as completed? This status cannot be changed.');
    }
    return true;
}
</script>
<?php require __DIR__ . '/layout-bottom.php'; ?>
