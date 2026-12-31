# SlotMe

SlotMe is a responsive PHP/MySQL student consultation booking system. It implements the student, lecturer, and administrator use cases in the D1 requirements, using the D2 user/slot/consultation/notification data model.

## Requirements

- PHP 8.1+ with `pdo_mysql` and `mbstring`
- MySQL 8.0.16+ (InnoDB and enforced `CHECK` constraints)
- Apache or another PHP-enabled web server

## Install with XAMPP

1. Place this folder in `C:\xampp\htdocs\SlotMe`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Import `schema.sql` in phpMyAdmin (or run `mysql -u root -p < schema.sql`).
4. Configure the database connection in `config.php`, or set `SLOTME_DB_HOST`, `SLOTME_DB_PORT`, `SLOTME_DB_NAME`, `SLOTME_DB_USER`, and `SLOTME_DB_PASSWORD` in the Apache environment.
5. To enable real email notifications, run this in PowerShell on the computer hosting XAMPP. Replace the Gmail address and App Password with the account that will send notifications:

   ```powershell
   [Environment]::SetEnvironmentVariable("SLOTME_EMAIL_ENABLED", "true", "User")
   [Environment]::SetEnvironmentVariable("SLOTME_EMAIL_FROM", "example@gmail.com", "User")
   [Environment]::SetEnvironmentVariable("SLOTME_SMTP_HOST", "smtp.gmail.com", "User")
   [Environment]::SetEnvironmentVariable("SLOTME_SMTP_PORT", "587", "User")
   [Environment]::SetEnvironmentVariable("SLOTME_SMTP_USERNAME", "example@gmail.com", "User")
   [Environment]::SetEnvironmentVariable("SLOTME_SMTP_PASSWORD", "examplePass", "User")
   [Environment]::SetEnvironmentVariable("SLOTME_SMTP_ENCRYPTION", "starttls", "User")
   [Environment]::SetEnvironmentVariable("SLOTME_EMAIL_TRANSPORT", "smtp", "User")
   ```

   Use a Gmail App Password instead of the normal Gmail password. Completely close XAMPP, reopen it, and restart Apache after setting these variables.

   For another SMTP provider, replace `SLOTME_SMTP_HOST`, `SLOTME_SMTP_PORT`, `SLOTME_SMTP_USERNAME`, `SLOTME_SMTP_PASSWORD`, and `SLOTME_SMTP_ENCRYPTION` with that provider's settings. Set `SLOTME_EMAIL_TRANSPORT=mail` only if the server's PHP `mail()` configuration will be used instead of SMTP.
6. Create the first administrator from a terminal in the project directory:

   ```
   cd C:\xampp\htdocs\SlotMe
& 'C:\xampp\php\php.exe' .\scripts\create_admin.php admin@example.edu.my 'Choose-A-Unique-Password-123!' 'System Administrator'
   ```

7. Open `http://localhost/SlotMe/` and sign in with that administrator account. Use the administrator portal to create lecturer and student accounts.

8. (boleh ignore)
Schedule `C:\xampp\php\php.exe C:\xampp\htdocs\SlotMe\scripts\send_reminders.php` periodically to check for due reminders (for example, every 15 minutes with Windows Task Scheduler). The script sends only two reminders per recipient per approved consultation: one "Today" reminder and one "One-hour" reminder. Repeated scheduler runs do not send duplicates.

For an existing installation, run the updated `schema.sql` once to create the slot activity log table. The script uses `CREATE TABLE IF NOT EXISTS`, so existing tables and records are left intact.

The configured MySQL account needs access to the `slotme` database. The example XAMPP `root`/blank-password defaults in `config.php` are for a local development installation only; configure a dedicated database account and strong password before deployment.

## Implemented behavior

- Role-checked login/logout, password hashing, and administrator-managed student/lecturer accounts.
- Lecturer slot creation, editing, soft deletion, type/location details, and overlap prevention.
- Student availability browsing/filtering, consultation requests, Individual/Group participant details, status listings, and cancellation.
- InnoDB row locking and an indexed generated column prevent simultaneous duplicate active bookings. Rejected and cancelled requests release the slot while retaining consultation history.
- Lecturer request review, only-valid status transitions, optional rejection reasons, and meeting links for approved online sessions.
- Administrator slot activity log covering slot creation, edits/removal, booking, approval, rejection, cancellation, and completion.
- In-app and real email notifications for requests, approvals, rejections, cancellations, completions, today reminders, and one-hour-before reminders.
- Lecturer dashboard counts and responsive layouts for mobile and desktop browsers.

Email delivery is disabled by default. Configure SMTP or PHP `mail()` environment variables above to enable it. University timetable integration, hosted video calls, billing, and native mobile apps are out of scope.
