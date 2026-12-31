<?php
$role = 'STUDENT';
require __DIR__ . '/layout-top.php';
$lecturerFilterValue = is_string($_GET['lecturer_id'] ?? null) ? $_GET['lecturer_id'] : '';
$dateFilterValue = is_string($_GET['slot_date'] ?? null) ? $_GET['slot_date'] : '';
$typeFilterValue = is_string($_GET['slot_type'] ?? null) ? $_GET['slot_type'] : '';
?>
<?php if ($currentPage === 'dashboard'): ?>
<section class="welcome-row">
    <div><p class="section-kicker">STUDENT OVERVIEW</p><h2>Welcome, <?= e($user['name']) ?>.</h2><p>Keep track of your consultation requests and upcoming sessions.</p></div>
    <a class="button primary" href="index.php?page=slots">Find a slot</a>
</section>
<section class="summary-strip" aria-label="Student dashboard summary">
    <div class="summary-item"><span class="summary-icon olive">◷</span><div><strong><?= count($availableSlots) ?></strong><span>open slots</span></div></div>
    <div class="summary-item"><span class="summary-icon amber">…</span><div><strong><?= $counts['PENDING'] ?></strong><span>awaiting reply</span></div></div>
    <div class="summary-item"><span class="summary-icon green">✓</span><div><strong><?= $counts['APPROVED'] ?></strong><span>approved</span></div></div>
    <div class="summary-item"><span class="summary-icon lilac">↗</span><div><strong><?= count($reminders) ?></strong><span>upcoming today</span></div></div>
</section>
<?php endif; ?>

<section class="welcome-row">
    <?php if ($currentPage === 'slots'): ?>
        <div><p class="section-kicker">MAKE TIME FOR THE BIG QUESTIONS</p><h2>Good conversations start here.</h2><p>Browse a lecturer's open hours and book a time to talk through your next step.</p></div>
        <div class="today-stamp"><span>TODAY</span><strong><?= e(date('j')) ?></strong><small><?= e(date('M Y')) ?></small></div>
    <?php else: ?>
        <div><p class="section-kicker">YOUR CONSULTATION HISTORY</p><h2>Stay in the loop.</h2><p>Check request status, meeting details, and any notes from your lecturers.</p></div>
    <?php endif; ?>
</section>

<?php if ($reminders): ?>
<section class="notice reminder">
    <span class="notice-mark">↗</span><div><strong>You have a consultation coming up</strong>
    <?php foreach ($reminders as $reminder): ?><p><?= e(date('D, M j · g:i a', strtotime($reminder['slot_date'] . ' ' . $reminder['start_time']))) ?> · <?= e($reminder['lecturer_name']) ?></p><?php endforeach; ?></div>
</section>
<?php endif; ?>

<section class="summary-strip" aria-label="Consultation summary">
    <div class="summary-item"><span class="summary-icon olive">◷</span><div>
        <?php if ($currentPage === 'slots'): ?><strong><?= count($availableSlots) ?></strong><span>open times</span>
        <?php else: ?><strong><?= count($consultations) ?></strong><span>total requests</span><?php endif; ?>
    </div></div>
    <div class="summary-item"><span class="summary-icon amber">…</span><div><strong><?= $counts['PENDING'] ?></strong><span>awaiting reply</span></div></div>
    <div class="summary-item"><span class="summary-icon green">✓</span><div><strong><?= $counts['APPROVED'] ?></strong><span>approved</span></div></div>
    <div class="summary-item"><span class="summary-icon lilac">↗</span><div><strong><?= $counts['COMPLETED'] ?></strong><span>completed</span></div></div>
</section>

<?php if ($currentPage === 'slots'): ?>
<section class="content-section" id="find-slots">
    <div class="section-heading">
        <div><p class="section-kicker">THE OPEN DIARY</p><h2>Find a time</h2></div>
        <span class="section-aside"><?= count($availableSlots) ?> slots to explore</span>
    </div>
    <form method="get" class="filter-panel">
        <input type="hidden" name="page" value="slots">
        <label>Lecturer<select name="lecturer_id"><option value="">Anyone</option><?php foreach ($lecturers as $lecturer): ?>
            <option value="<?= (int)$lecturer['user_id'] ?>" <?= $lecturerFilterValue === (string)$lecturer['user_id'] ? 'selected' : '' ?>><?= e($lecturer['name']) ?></option>
        <?php endforeach; ?></select></label>
        <label>On or after<input type="date" name="slot_date" value="<?= e($dateFilterValue) ?>"></label>
        <label>Format<select name="slot_type"><option value="">Any format</option>
            <option value="FACE_TO_FACE" <?= $typeFilterValue === 'FACE_TO_FACE' ? 'selected' : '' ?>>Face-to-Face</option>
            <option value="ONLINE" <?= $typeFilterValue === 'ONLINE' ? 'selected' : '' ?>>Online</option>
        </select></label>
        <div class="filter-actions"><button class="button primary" type="submit">Apply filters</button><a class="button quiet" href="index.php?page=slots">Clear</a></div>
    </form>

    <?php if ($availableSlots): ?><div class="slot-grid">
        <?php foreach ($availableSlots as $slot): ?>
            <article class="slot-card">
                <div class="date-tile"><span><?= e(date('D', strtotime($slot['slot_date']))) ?></span><strong><?= e(date('j', strtotime($slot['slot_date']))) ?></strong><small><?= e(date('M', strtotime($slot['slot_date']))) ?></small></div>
                <div class="slot-content">
                    <div class="slot-title-row"><div><span class="micro-label">LECTURER</span><h3><?= e($slot['lecturer_name']) ?></h3></div>
                        <div class="type-tags"><?php if ((bool)$slot['allows_face_to_face']): ?><span class="badge">In person</span><?php endif; ?><?php if ((bool)$slot['allows_online']): ?><span class="badge blue">Online</span><?php endif; ?></div>
                    </div>
                    <p class="slot-time"><?= e(date('g:i a', strtotime($slot['start_time']))) ?> <span>to</span> <?= e(date('g:i a', strtotime($slot['end_time']))) ?></p>
                    <?php if ((bool)$slot['allows_face_to_face'] && $slot['location']): ?><p class="slot-location"><span aria-hidden="true">⌖</span> <?= e($slot['location']) ?></p><?php endif; ?>
                    <form method="post" class="request-form" onsubmit="return confirm('Send this consultation request? The slot will be held while the lecturer reviews it.')">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="book"><input type="hidden" name="slot_id" value="<?= (int)$slot['slot_id'] ?>"><input type="hidden" name="page" value="slots">
                        <label>What would you like to discuss?<input name="purpose" maxlength="255" required placeholder="Add a short topic"></label>
                        <div class="request-fields">
                            <label>Format<select name="consultation_type" required>
                                <?php if ((bool)$slot['allows_face_to_face']): ?><option value="FACE_TO_FACE">Face-to-Face</option><?php endif; ?>
                                <?php if ((bool)$slot['allows_online']): ?><option value="ONLINE">Online</option><?php endif; ?>
                            </select></label>
                            <label>Session type<select name="participant_type" required onchange="this.form.querySelector('.attendee-field').hidden=this.value!=='GROUP'">
                                <option value="INDIVIDUAL">Individual</option><option value="GROUP">Group</option>
                            </select></label>
                        </div>
                        <label class="attendee-field" hidden>Approximate attendees<input type="number" name="attendee_count" min="2" max="500" placeholder="At least 2"></label>
                        <button type="submit" class="button book-button">Request this time <span aria-hidden="true">→</span></button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div><?php else: ?>
        <div class="empty-state"><span class="empty-illustration">◷</span><h3>No open times just now</h3><p>Try changing the lecturer, date, or format filters.</p></div>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($currentPage === 'consultations'): ?>
<section class="content-section" id="my-consultations">
    <div class="section-heading"><div><p class="section-kicker">YOUR HISTORY</p><h2>My consultations</h2></div><span class="section-aside"><?= count($consultations) ?> total</span></div>
    <?php if ($consultations): ?><div class="consultation-list">
        <?php foreach ($consultations as $consultation): ?>
            <article class="consultation-card">
                <div class="consultation-date"><span><?= e(date('M', strtotime($consultation['slot_date']))) ?></span><strong><?= e(date('j', strtotime($consultation['slot_date']))) ?></strong></div>
                <div class="consultation-main">
                    <div class="consultation-heading"><div><span class="micro-label">WITH <?= e(mb_strtoupper($consultation['lecturer_name'])) ?></span><h3><?= e($consultation['purpose']) ?></h3></div><span class="status <?= e(strtolower($consultation['status'])) ?>"><?= e(ucfirst(strtolower($consultation['status']))) ?></span></div>
                    <p class="consultation-meta"><?= e(date('l, M j', strtotime($consultation['slot_date']))) ?> · <?= e(date('g:i a', strtotime($consultation['start_time']))) ?>–<?= e(date('g:i a', strtotime($consultation['end_time']))) ?> <span>·</span> <?= e(consultation_type_label($consultation['consultation_type'])) ?> <span>·</span> <?= e(ucfirst(strtolower($consultation['participant_type']))) ?><?= $consultation['attendee_count'] ? ' (' . (int)$consultation['attendee_count'] . ')' : '' ?></p>
                    <?php if ($consultation['status'] === 'APPROVED' && $consultation['consultation_type'] === 'ONLINE' && $consultation['meeting_link']): ?><a class="detail-link" href="<?= e($consultation['meeting_link']) ?>" target="_blank" rel="noopener noreferrer">Join online consultation ↗</a><?php endif; ?>
                    <?php if ($consultation['consultation_type'] === 'FACE_TO_FACE' && $consultation['location']): ?><p class="inline-detail">Location: <?= e($consultation['location']) ?></p><?php endif; ?>
                    <?php if ($consultation['rejection_reason']): ?><p class="inline-detail">Lecturer's note: <?= e($consultation['rejection_reason']) ?></p><?php endif; ?>
                </div>
                <?php if (in_array($consultation['status'], ['PENDING', 'APPROVED'], true)): ?>
                    <form method="post" onsubmit="return confirm('Cancel this consultation? The slot will become available to other students.')">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="cancel"><input type="hidden" name="consultation_id" value="<?= (int)$consultation['consultation_id'] ?>"><input type="hidden" name="page" value="consultations">
                        <button class="button outline-danger" type="submit">Cancel</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div><?php else: ?><div class="empty-state compact-empty"><h3>Your list is clear</h3><p>Booked times and their status will show up here.</p></div><?php endif; ?>
</section>
<?php endif; ?>
<?php require __DIR__ . '/layout-bottom.php'; ?>
