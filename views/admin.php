<?php
$role = 'ADMIN';
require __DIR__ . '/layout-top.php';
?>
<section class="welcome-row">
    <?php if ($currentPage === 'create-account'): ?>
        <div><p class="section-kicker">NEW PERSON</p><h2>Access starts with an account.</h2><p>Create a student or lecturer account so they can start using SlotMe.</p></div>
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
