<?php
$role = 'ADMIN';
require __DIR__ . '/layout-top.php';
?>
<?php if ($currentPage === 'dashboard'): ?>
<section class="welcome-row">
    <div><p class="section-kicker">ADMIN OVERVIEW</p><h2>Welcome, <?= e($user['name']) ?>.</h2><p>Manage users and monitor SlotMe activity.</p></div>
    <a class="button primary" href="index.php?page=create-account">+ Add an account</a>
</section>
<section class="summary-strip admin-summary" aria-label="Admin dashboard summary">
    <div class="summary-item"><span class="summary-icon olive">◎</span><div><strong><?= $accountCounts['total'] ?></strong><span>all accounts</span></div></div>
    <div class="summary-item"><span class="summary-icon green">S</span><div><strong><?= $accountCounts['students'] ?></strong><span>students</span></div></div>
    <div class="summary-item"><span class="summary-icon lilac">L</span><div><strong><?= $accountCounts['lecturers'] ?></strong><span>lecturers</span></div></div>
    <div class="summary-item"><span class="summary-icon amber">Ⅱ</span><div><strong><?= $accountCounts['inactive'] ?></strong><span>inactive</span></div></div>
</section>
<?php endif; ?>

<section class="welcome-row">
    <?php if ($currentPage === 'create-account'): ?>
        <div><p class="section-kicker">NEW PERSON</p><h2>Access starts with an account.</h2><p>Create a student or lecturer account so they can start using SlotMe.</p></div>
    <?php elseif ($currentPage === 'activity-log'): ?>
        <div><p class="section-kicker">ADMIN ACTIVITY</p><h2>Slot activity log</h2><p>Review slot changes and consultation updates, newest first.</p></div>
    <?php else: ?>
        <div><p class="section-kicker">KEEP THE DIRECTORY IN GOOD SHAPE</p><h2>Manage people with access.</h2><p>Update account details or deactivate and reactivate student and lecturer access.</p></div>
        <a class="button primary" href="index.php?page=create-account">+ Add an account</a>
    <?php endif; ?>
</section>
<?php if ($currentPage === 'accounts'): ?>
<section class="summary-strip admin-summary" aria-label="Account summary">
    <div class="summary-item"><span class="summary-icon olive">◎</span><div><strong><?= $accountCounts['total'] ?></strong><span>all accounts</span></div></div>
    <div class="summary-item"><span class="summary-icon green">S</span><div><strong><?= $accountCounts['students'] ?></strong><span>students</span></div></div>
    <div class="summary-item"><span class="summary-icon lilac">L</span><div><strong><?= $accountCounts['lecturers'] ?></strong><span>lecturers</span></div></div>
    <div class="summary-item"><span class="summary-icon amber">Ⅱ</span><div><strong><?= $accountCounts['inactive'] ?></strong><span>inactive</span></div></div>
</section>
<?php endif; ?>

<?php if ($currentPage === 'create-account'): ?>
<section class="content-section" id="create-account">
    <div class="section-heading"><div><p class="section-kicker">NEW PERSON</p><h2>Create an account</h2></div></div>
    <form method="post" class="slot-editor" id="create-account-form">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="create_account"><input type="hidden" name="page" value="create-account">
        <div class="editor-fields">
            <label>Full name<input name="name" maxlength="100" required placeholder="Their name"></label>
            <label>Email address<input type="email" name="email" maxlength="150" required placeholder="name@example.edu"></label>
            <label>Account type<select name="role" id="new-account-role"><option value="STUDENT">Student</option><option value="LECTURER">Lecturer</option></select></label>
            <label class="student-fields">Student number<input name="student_no" maxlength="20" required></label>
            <label class="lecturer-fields" hidden>Staff number<input name="staff_no" maxlength="20"></label>
            <label class="lecturer-fields" hidden>Office room<input name="office_room" maxlength="50" placeholder="Optional"></label>
            <label>Temporary password<input type="password" name="password" minlength="8" required autocomplete="new-password"></label>
        </div>
        <div class="editor-footer"><p class="form-note">The user can sign in with this email and password.</p><button class="button book-button" type="submit">Create account <span aria-hidden="true">→</span></button></div>
    </form>
</section>
<?php endif; ?>

<?php if ($currentPage === 'accounts'): ?>
<section class="content-section" id="accounts">
    <div class="section-heading"><div><p class="section-kicker">THE DIRECTORY</p><h2>People with access</h2></div><span class="section-aside"><?= count($users) ?> accounts</span></div>
    <?php if ($users): ?><div class="account-grid">
        <?php foreach ($users as $account): ?>
            <article class="account-card">
                <div class="account-card-head">
                    <div class="student-avatar"><?= e(mb_strtoupper(mb_substr($account['name'], 0, 1))) ?></div>
                    <div class="account-name"><h3><?= e($account['name']) ?></h3><span><?= e(ucfirst(strtolower($account['role']))) ?></span></div>
                    <span class="status <?= (bool)$account['is_active'] ? 'approved' : 'rejected' ?>"><?= (bool)$account['is_active'] ? 'Active' : 'Inactive' ?></span>
                </div>
                <p class="account-email"><?= e($account['email']) ?></p>
                <p class="account-meta">
                    <?php if ($account['role'] === 'STUDENT'): ?>Student number · <?= e($account['student_no']) ?>
                    <?php elseif ($account['role'] === 'LECTURER'): ?>Staff number · <?= e($account['staff_no']) ?><?= $account['office_room'] ? ' · ' . e($account['office_room']) : '' ?>
                    <?php else: ?>System administrator<?php endif; ?>
                </p>
                <div class="account-actions">
                    <details class="edit-details"><summary>Edit account</summary>
                        <form method="post" class="stack compact-form account-edit">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="edit_account"><input type="hidden" name="user_id" value="<?= (int)$account['user_id'] ?>"><input type="hidden" name="page" value="accounts">
                            <label>Full name<input name="name" maxlength="100" value="<?= e($account['name']) ?>" required></label>
                            <label>Email<input type="email" name="email" maxlength="150" value="<?= e($account['email']) ?>" required></label>
                            <?php if ($account['role'] === 'STUDENT'): ?><label>Student number<input name="student_no" maxlength="20" value="<?= e($account['student_no']) ?>" required></label><?php endif; ?>
                            <?php if ($account['role'] === 'LECTURER'): ?>
                                <label>Staff number<input name="staff_no" maxlength="20" value="<?= e($account['staff_no']) ?>" required></label>
                                <label>Office room<input name="office_room" maxlength="50" value="<?= e($account['office_room'] ?? '') ?>"></label>
                            <?php endif; ?>
                            <label>New password <span class="muted">(leave blank to keep current)</span><input type="password" name="new_password" minlength="8" autocomplete="new-password"></label>
                            <button class="button dark-button" type="submit">Save changes</button>
                        </form>
                    </details>
                    <?php if (in_array($account['role'], ['STUDENT', 'LECTURER'], true)): ?>
                        <form method="post" onsubmit="return confirm(this.elements['is_active'].value === '0' ? 'Deactivate this account? The user will no longer be able to log in.' : 'Reactivate this account?')">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>"><input type="hidden" name="action" value="toggle_account"><input type="hidden" name="user_id" value="<?= (int)$account['user_id'] ?>"><input type="hidden" name="page" value="accounts">
                            <input type="hidden" name="is_active" value="<?= (bool)$account['is_active'] ? '0' : '1' ?>">
                            <button class="text-button <?= (bool)$account['is_active'] ? 'danger-text' : '' ?>" type="submit"><?= (bool)$account['is_active'] ? 'Deactivate' : 'Reactivate' ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div><?php else: ?><div class="empty-state"><h3>No accounts yet</h3><p>Create the first student or lecturer account above.</p></div><?php endif; ?>
</section>
<?php endif; ?>

<style>
    <style>
.activity-page {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
    max-width: 1200px;
    width: 100%;
    margin: 0 auto;
}
.activity-header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 1rem; }
.activity-title-row { display: flex; align-items: center; gap: 0.65rem; }
.activity-title { margin: 0; font-size: 1.75rem; font-weight: 700; color: #102a24; letter-spacing: -0.02em; }
.audit-pill { font-size: 0.72rem; font-weight: 600; padding: 0.25rem 0.6rem; border-radius: 999px; background: #dff5ea; color: #0e6f4f; }
.activity-subtitle { margin: 0.3rem 0 0; font-size: 0.92rem; color: #5c6b66; }
.activity-header-right { display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap; }
.search-box { position: relative; display: flex; align-items: center; }
.search-box .search-icon { position: absolute; left: 0.75rem; color: #7b8a85; pointer-events: none; }
.search-box input {
    width: 310px;
}
.btn-outline { display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.55rem 0.85rem; border: 1px solid #d5ded9; border-radius: 10px; background: #ffffff; color: #102a24; font-size: 0.85rem; font-weight: 500; text-decoration: none; cursor: pointer; }
.btn-outline:hover { background: #f2f6f4; }
.filter-bar { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; }
.filter-label { font-size: 0.8rem; font-weight: 600; color: #5c6b66; text-transform: uppercase; letter-spacing: 0.04em; }
.filter-chips { display: flex; gap: 0.45rem; flex-wrap: wrap; }
.chip { border: 1px solid #d5ded9; background: #ffffff; color: #364944; font-size: 0.8rem; font-weight: 500; padding: 0.35rem 0.75rem; border-radius: 999px; cursor: pointer; }
.chip:hover { border-color: #14453a; color: #102a24; }
.chip.active { background: #102a24; border-color: #102a24; color: #d9f98b; }
.kpi-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 1rem;
    margin-top: 0.25rem;
}
.kpi-card { background: #ffffff; border: 1px solid #e3eae6; border-radius: 14px; padding: 1.1rem 1.25rem; display: flex; flex-direction: column; gap: 0.35rem; box-shadow: 0 1px 2px rgba(16, 42, 36, 0.03); }
.kpi-top { display: flex; justify-content: space-between; align-items: center; }
.kpi-label { font-size: 0.82rem; font-weight: 500; color: #5c6b66; }
.kpi-icon { width: 30px; height: 30px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; }
.kpi-icon-neutral { background: #f1f5f3; color: #364944; }
.kpi-icon-green { background: #e3f7eb; color: #0e6f4f; }
.kpi-icon-blue { background: #e6f2fa; color: #196494; }
.kpi-icon-amber { background: #fef3dc; color: #9a6507; }
.kpi-value { font-size: 1.75rem; font-weight: 700; color: #102a24; line-height: 1.2; }
.kpi-meta { font-size: 0.76rem; color: #7b8a85; }
.kpi-meta-green { display: inline-block; width: fit-content; padding: 0.15rem 0.5rem; border-radius: 999px; background: #e3f7eb; color: #0e6f4f; font-weight: 600; }
.table-card {
    background: #ffffff;
    border: 1px solid #e3eae6;
    border-radius: 14px;
    overflow: hidden;
    width: 100%;
    box-shadow: 0 2px 6px rgba(16, 42, 36, 0.03);
}
.table-card-header { display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.25rem; border-bottom: 1px solid #edf2ef; }
.table-card-title { margin: 0; font-size: 1.05rem; font-weight: 700; color: #102a24; }
.table-count { font-size: 0.82rem; font-weight: 600; color: #5c6b66; }
.table-responsive { width: 100%; overflow-x: auto; }
.activity-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.87rem; }
.activity-table thead th { background: #f6f9f7; color: #52635e; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; padding: 0.85rem 1.1rem; border-bottom: 1px solid #e3eae6; white-space: nowrap; }
.activity-table tbody td { padding: 0.95rem 1.1rem; border-bottom: 1px solid #edf2ef; vertical-align: middle; color: #1a2e29; }
.activity-table tbody tr:last-child td { border-bottom: none; }
.activity-table tbody tr:hover { background: #f8fbf9; }
.cell-nowrap { white-space: nowrap; }
.cell-primary { font-weight: 600; color: #102a24; }
.cell-sub { font-size: 0.78rem; color: #6c7d78; margin-top: 0.15rem; }
.cell-muted { color: #8c9b96; }
.event-badge { display: inline-flex; align-items: center; padding: 0.28rem 0.7rem; border-radius: 999px; font-size: 0.75rem; font-weight: 600; white-space: nowrap; }
.badge-created, .badge-approved { background: #e3f7eb; color: #0e6f4f; }
.badge-completed { background: #e3f2fa; color: #165e8c; }
.badge-booked { background: #fef4d6; color: #8c6200; }
.badge-updated { background: #eef1f0; color: #435450; }
.badge-cancelled, .badge-rejected, .badge-removed { background: #fde8e8; color: #9b2226; }
.person-cell { display: flex; align-items: center; gap: 0.6rem; }
.avatar { width: 32px; height: 32px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: 700; flex-shrink: 0; }
.avatar-dark { background: #102a24; color: #d9f98b; }
.avatar-soft { background: #e8f0ec; color: #102a24; }
.tag-group { display: flex; gap: 0.35rem; flex-wrap: wrap; margin-top: 0.3rem; }
.mini-tag { font-size: 0.7rem; font-weight: 600; padding: 0.15rem 0.45rem; border-radius: 6px; background: #f0f4f2; color: #364944; }
.col-actions { text-align: right; white-space: nowrap; }
.btn-view { border: 1px solid #d5ded9; background: #ffffff; color: #102a24; font-size: 0.78rem; font-weight: 600; padding: 0.4rem 0.75rem; border-radius: 8px; cursor: pointer; }
.btn-view:hover { background: #102a24; border-color: #102a24; color: #ffffff; }
.table-card-footer { padding: 0.85rem 1.25rem; border-top: 1px solid #edf2ef; background: #fafcfb; font-size: 0.8rem; color: #5c6b66; }
.empty-state { text-align: center; padding: 2.5rem 1rem !important; color: #6c7d78; }
.modal-backdrop { position: fixed; inset: 0; background: rgba(16, 42, 36, 0.45); display: flex; align-items: center; justify-content: center; padding: 1rem; z-index: 1000; }
.modal-backdrop[hidden] { display: none; }
.modal-panel { background: #ffffff; border-radius: 14px; width: 100%; max-width: 520px; box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15); overflow: hidden; }
.modal-header { display: flex; justify-content: space-between; align-items: flex-start; padding: 1.15rem 1.25rem; border-bottom: 1px solid #edf2ef; }
.modal-header h3 { margin: 0; font-size: 1.05rem; color: #102a24; }
.modal-close { border: none; background: none; font-size: 1.5rem; line-height: 1; color: #6c7d78; cursor: pointer; }
.modal-body { padding: 1rem 1.25rem 1.25rem; display: flex; flex-direction: column; gap: 0.65rem; }
.detail-row { display: flex; justify-content: space-between; gap: 1rem; padding-bottom: 0.55rem; border-bottom: 1px dashed #e6ece9; font-size: 0.86rem; }
.detail-row:last-child { border-bottom: none; padding-bottom: 0; }
.detail-label { font-weight: 600; color: #5c6b66; white-space: nowrap; }
.detail-value { color: #102a24; text-align: right; }
@media (max-width: 960px) { .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .search-box input { width: 220px; } }
@media (max-width: 560px) { .kpi-grid { grid-template-columns: 1fr; } .search-box, .search-box input { width: 100%; } }
</style>
<?php if ($currentPage === 'activity-log'): ?>
<section class="content-section" id="activity-log">
    <div class="section-heading">
        <span class="activity-total"><strong><?= count($activityLogs) ?></strong> events recorded</span>
    </div>
    <div class="activity-table-wrap" role="region" aria-label="Slot activity records" tabindex="0">
        <table class="activity-table">
            <thead><tr><th>Date</th><th>Time</th><th>Activity</th><th>Slot</th><th>Lecturer name</th><th>Student name</th><th>Consultation type</th></tr></thead>
            <tbody>
                <?php if ($currentPage === 'activity-log'): ?>
<?php
// Calculate summary statistics directly from $activityLogs
$totalEvents = count($activityLogs);
$stats = [
    'SLOT_CREATED' => 0,
    'COMPLETED'    => 0,
    'CANCELLED'    => 0,
];
foreach ($activityLogs as $log) {
    if (isset($stats[$log['event_type']])) {
        $stats[$log['event_type']]++;
    }
}

// Helper for human-readable event labels & badge styles
$eventMeta = [
    'SLOT_CREATED' => ['label' => 'Slot Created',          'class' => 'badge-created'],
    'SLOT_UPDATED' => ['label' => 'Slot Updated',          'class' => 'badge-updated'],
    'SLOT_REMOVED' => ['label' => 'Slot Removed',          'class' => 'badge-removed'],
    'BOOKED'       => ['label' => 'Booked',                'class' => 'badge-booked'],
    'APPROVED'     => ['label' => 'Approved',              'class' => 'badge-approved'],
    'REJECTED'     => ['label' => 'Rejected',              'class' => 'badge-rejected'],
    'CANCELLED'    => ['label' => 'Cancelled',             'class' => 'badge-cancelled'],
    'COMPLETED'    => ['label' => 'Consultation Finished', 'class' => 'badge-completed'],
];

if (!function_exists('slotme_initials')) {
    function slotme_initials(?string $name): string {
        $name = trim((string)$name);
        if ($name === '') return '—';
        $parts = preg_split('/\s+/', $name);
        $first = mb_substr($parts[0], 0, 1);
        $last  = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
        return mb_strtoupper($first . $last);
    }
}

if (!function_exists('slotme_esc')) {
    function slotme_esc(?string $value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
?>

<div class="activity-page">
    <!-- Page Header -->
    <div class="activity-header">
        <div class="activity-header-left">
            <div class="activity-title-row">
            </div>
            <p class="activity-subtitle">Comprehensive audit trail of slot creations, consultation bookings, and status changes.</p>
        </div>

        <div class="activity-header-right">
            <div class="search-box">
                <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="text" id="activitySearch" placeholder="Search activities, lecturers, students, slots..." autocomplete="off">
            </div>
            <a href="index.php?page=activity-log" class="btn-outline" title="Refresh log">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M3 21v-5h5"/></svg>
                Refresh
            </a>
        </div>
    </div>

    <!-- Filter Chips -->
    <div class="filter-bar">
        <span class="filter-label">Event Type</span>
        <div class="filter-chips" id="eventFilterChips">
            <button type="button" class="chip active" data-filter="ALL">All Events</button>
            <button type="button" class="chip" data-filter="SLOT_CREATED">Slot Created</button>
            <button type="button" class="chip" data-filter="BOOKED">Booked</button>
            <button type="button" class="chip" data-filter="APPROVED">Approved</button>
            <button type="button" class="chip" data-filter="COMPLETED">Consultation Finished</button>
            <button type="button" class="chip" data-filter="CANCELLED">Cancelled</button>
            <button type="button" class="chip" data-filter="REJECTED">Rejected</button>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Total Activities Recorded</span>
                <span class="kpi-icon kpi-icon-neutral">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                </span>
            </div>
            <div class="kpi-value"><?= number_format($totalEvents) ?></div>
            <span class="kpi-meta kpi-meta-green">Live audit records</span>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Slots Created</span>
                <span class="kpi-icon kpi-icon-green">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                </span>
            </div>
            <div class="kpi-value"><?= number_format($stats['SLOT_CREATED']) ?></div>
            <span class="kpi-meta">Availability published</span>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Consultations Finished</span>
                <span class="kpi-icon kpi-icon-blue">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </span>
            </div>
            <div class="kpi-value"><?= number_format($stats['COMPLETED']) ?></div>
            <span class="kpi-meta">Completed sessions</span>
        </div>

        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label">Cancelled Events</span>
                <span class="kpi-icon kpi-icon-amber">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" x2="9" y1="9" y2="15"/><line x1="9" x2="15" y1="9" y2="15"/></svg>
                </span>
            </div>
            <div class="kpi-value"><?= number_format($stats['CANCELLED']) ?></div>
            <span class="kpi-meta">
                <?= $totalEvents > 0 ? round(($stats['CANCELLED'] / $totalEvents) * 100, 1) : 0 ?>% of total logs
            </span>
        </div>
    </div>

    <!-- Data Table Card -->
    <div class="table-card">
        <div class="table-card-header">
            <h2 class="table-card-title">Slot Activity</h2>
            <span class="table-count" id="visibleCount"><?= $totalEvents ?> <?= $totalEvents === 1 ? 'event' : 'events' ?> recorded</span>
        </div>

        <div class="table-responsive">
            <table class="activity-table" id="activityTable">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>Event Type</th>
                        <th>Slot Information</th>
                        <th>Lecturer / Actor</th>
                        <th>Student / Participant</th>
                        <th>Consultation Details</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($activityLogs)): ?>
                    <tr>
                        <td colspan="7" class="empty-state">No slot activity has been recorded yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($activityLogs as $log):
                        $createdTs = strtotime((string)$log['created_at']);
                        $dateStr   = $createdTs ? date('M j, Y', $createdTs) : '—';
                        $timeStr   = $createdTs ? date('g:i A', $createdTs) : '—';
                        $isToday   = $createdTs && date('Y-m-d', $createdTs) === date('Y-m-d');

                        $slotDateTs  = !empty($log['slot_date']) ? strtotime((string)$log['slot_date']) : false;
                        $slotDateStr = $slotDateTs ? date('M j, Y', $slotDateTs) : '—';
                        $startStr    = !empty($log['start_time']) ? date('g:i A', strtotime((string)$log['start_time'])) : '';
                        $endStr      = !empty($log['end_time']) ? date('g:i A', strtotime((string)$log['end_time'])) : '';

                        $modes = [];
                        if (!empty($log['allows_face_to_face'])) $modes[] = 'Face-to-Face';
                        if (!empty($log['allows_online']))       $modes[] = 'Online';
                        $modeStr = $modes ? implode(' · ', $modes) : '—';

                        $eventType = (string)($log['event_type'] ?? '');
                        $meta      = $eventMeta[$eventType] ?? ['label' => ucfirst(strtolower(str_replace('_', ' ', $eventType))), 'class' => 'badge-updated'];

                        $lecturerName = $log['lecturer_name'] ?: ($log['actor_name'] ?: '—');
                        $actorRole    = $log['actor_role'] ? ucfirst(strtolower((string)$log['actor_role'])) : 'Lecturer';
                        $studentName  = $log['student_name'] ?: '';
                        $consultType  = !empty($log['consultation_type'])
                            ? ($log['consultation_type'] === 'FACE_TO_FACE' ? 'Face-to-Face' : 'Online')
                            : '';
                        $participantType = !empty($log['participant_type'])
                            ? ucfirst(strtolower((string)$log['participant_type']))
                            : '';
                        $attendees = !empty($log['attendee_count']) ? (int)$log['attendee_count'] : null;

                        $detailPayload = [
                            'id'          => $log['activity_id'],
                            'event'       => $meta['label'],
                            'timestamp'   => "$dateStr at $timeStr",
                            'slot'        => !empty($log['slot_id']) ? "Slot #{$log['slot_id']}" : '—',
                            'schedule'    => "$slotDateStr" . ($startStr ? ", $startStr – $endStr" : ''),
                            'modes'       => $modeStr,
                            'location'    => $log['location'] ?: '—',
                            'lecturer'    => $lecturerName,
                            'actor'       => $log['actor_name'] ? "{$log['actor_name']} ($actorRole)" : '—',
                            'student'     => $studentName ?: 'Not booked yet',
                            'purpose'     => $log['purpose'] ?: '—',
                            'type'        => $consultType ?: '—',
                            'participant' => $participantType ? ($attendees ? "$participantType ($attendees attendees)" : $participantType) : '—',
                            'notes'       => $log['details'] ?: 'No additional notes.',
                        ];
                    ?>
                    <tr class="activity-row" data-event="<?= slotme_esc($eventType) ?>">
                        <!-- Timestamp -->
                        <td class="cell-nowrap">
                            <div class="cell-primary"><?= slotme_esc($dateStr) ?>, <?= slotme_esc($timeStr) ?></div>
                            <div class="cell-sub"><?= $isToday ? 'Today' : slotme_esc(date('l', $createdTs ?: time())) ?></div>
                        </td>

                        <!-- Event Type -->
                        <td class="cell-nowrap">
                            <span class="event-badge <?= slotme_esc($meta['class']) ?>">
                                <?= slotme_esc($meta['label']) ?>
                            </span>
                        </td>

                        <!-- Slot Information -->
                        <td>
                            <div class="cell-primary">
                                <?= !empty($log['slot_id']) ? 'Slot #' . (int)$log['slot_id'] : 'Slot' ?>
                            </div>
                            <div class="cell-sub">
                                <?= slotme_esc($slotDateStr) ?><?= $startStr ? ', ' . slotme_esc("$startStr – $endStr") : '' ?>
                            </div>
                            <div class="cell-sub cell-muted">
                                <?= slotme_esc($modeStr) ?><?= !empty($log['location']) ? ' · ' . slotme_esc($log['location']) : '' ?>
                            </div>
                        </td>

                        <!-- Lecturer / Actor -->
                        <td class="cell-nowrap">
                            <div class="person-cell">
                                <span class="avatar avatar-dark"><?= slotme_esc(slotme_initials($lecturerName)) ?></span>
                                <div>
                                    <div class="cell-primary"><?= slotme_esc($lecturerName) ?></div>
                                    <div class="cell-sub"><?= slotme_esc($actorRole) ?></div>
                                </div>
                            </div>
                        </td>

                        <!-- Student / Participant -->
                        <td class="cell-nowrap">
                            <?php if ($studentName): ?>
                                <div class="person-cell">
                                    <span class="avatar avatar-soft"><?= slotme_esc(slotme_initials($studentName)) ?></span>
                                    <div>
                                        <div class="cell-primary"><?= slotme_esc($studentName) ?></div>
                                        <div class="cell-sub"><?= slotme_esc($participantType ?: 'Student') ?></div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="cell-primary cell-muted">—</div>
                                <div class="cell-sub">Not booked yet</div>
                            <?php endif; ?>
                        </td>

                        <!-- Consultation Details -->
                        <td>
                            <?php if (!empty($log['purpose'])): ?>
                                <div class="cell-primary"><?= slotme_esc($log['purpose']) ?></div>
                                <div class="tag-group">
                                    <?php if ($participantType): ?>
                                        <span class="mini-tag"><?= slotme_esc($participantType) ?></span>
                                    <?php endif; ?>
                                    <?php if ($consultType): ?>
                                        <span class="mini-tag"><?= slotme_esc($consultType) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="cell-primary cell-muted">—</div>
                                <div class="cell-sub"><?= slotme_esc($modeStr) ?></div>
                            <?php endif; ?>
                        </td>

                        <!-- Actions -->
                        <td class="col-actions">
                            <button
                                type="button"
                                class="btn-view"
                                data-details='<?= slotme_esc(json_encode($detailPayload)) ?>'
                                onclick="openActivityModal(this)">
                                View Details
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="table-card-footer">
            <span id="footerSummary">Showing <?= $totalEvents ?> of <?= $totalEvents ?> entries</span>
        </div>
    </div>
</div>

<!-- Details Modal -->
<div class="modal-backdrop" id="activityModal" hidden>
    <div class="modal-panel" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="modal-header">
            <div>
                <h3 id="modalTitle">Activity Details</h3>
                <p id="modalTimestamp" class="cell-sub"></p>
            </div>
            <button type="button" class="modal-close" onclick="closeActivityModal()" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body" id="modalBody"></div>
    </div>
</div>

<script>
(function () {
    const searchInput = document.getElementById('activitySearch');
    const chips = document.querySelectorAll('#eventFilterChips .chip');
    const rows = document.querySelectorAll('#activityTable tbody .activity-row');
    const visibleCount = document.getElementById('visibleCount');
    const footerSummary = document.getElementById('footerSummary');
    let activeFilter = 'ALL';

    function applyFilters() {
        const query = (searchInput.value || '').trim().toLowerCase();
        let shown = 0;

        rows.forEach((row) => {
            const eventType = row.getAttribute('data-event');
            const matchesEvent = activeFilter === 'ALL' || eventType === activeFilter;
            const matchesText = query === '' || row.textContent.toLowerCase().includes(query);
            const show = matchesEvent && matchesText;
            row.style.display = show ? '' : 'none';
            if (show) shown++;
        });

        visibleCount.textContent = shown + (shown === 1 ? ' event' : ' events') + ' recorded';
        footerSummary.textContent = `Showing ${shown} of ${rows.length} entries`;
    }

    searchInput.addEventListener('input', applyFilters);

    chips.forEach((chip) => {
        chip.addEventListener('click', () => {
            chips.forEach((c) => c.classList.remove('active'));
            chip.classList.add('active');
            activeFilter = chip.getAttribute('data-filter');
            applyFilters();
        });
    });

    window.openActivityModal = function (btn) {
        const data = JSON.parse(btn.getAttribute('data-details'));
        const modal = document.getElementById('activityModal');
        document.getElementById('modalTitle').textContent = data.event + ' · ' + data.slot;
        document.getElementById('modalTimestamp').textContent = data.timestamp;

        const fields = [
            ['Schedule', data.schedule],
            ['Allowed Modes', data.modes],
            ['Location', data.location],
            ['Lecturer', data.lecturer],
            ['Triggered By', data.actor],
            ['Student', data.student],
            ['Purpose', data.purpose],
            ['Consultation Type', data.type],
            ['Participant', data.participant],
            ['Notes', data.notes],
        ];

        const body = document.getElementById('modalBody');
        body.innerHTML = fields.map(([label, val]) => `
            <div class="detail-row">
                <span class="detail-label">${label}</span>
                <span class="detail-value">${String(val).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]))}</span>
            </div>
        `).join('');

        modal.hidden = false;
    };

    window.closeActivityModal = function () {
        document.getElementById('activityModal').hidden = true;
    };

    document.getElementById('activityModal').addEventListener('click', (e) => {
        if (e.target.id === 'activityModal') closeActivityModal();
    });
})();
</script>
<?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
<?php if ($currentPage === 'create-account'): ?>
<script>
document.getElementById('new-account-role').addEventListener('change', function () {
    document.querySelectorAll('.student-fields').forEach(function (field) { field.hidden = this.value !== 'STUDENT'; }, this);
    document.querySelectorAll('.lecturer-fields').forEach(function (field) { field.hidden = this.value !== 'LECTURER'; }, this);
    document.querySelector('.student-fields input').required = this.value === 'STUDENT';
    document.querySelector('.lecturer-fields input[name="staff_no"]').required = this.value === 'LECTURER';
});
</script>
<?php endif; ?>
<?php require __DIR__ . '/layout-bottom.php'; ?>
