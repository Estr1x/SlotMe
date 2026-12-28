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
5. Create the first administrator from a terminal in the project directory:

   ```
   cd C:\xampp\htdocs\SlotMe
& 'C:\xampp\php\php.exe' .\scripts\create_admin.php admin@example.edu.my 'Choose-A-Unique-Password-123!' 'System Administrator'
   ```

6. Open `http://localhost/SlotMe/` and sign in with that administrator account. Use the administrator portal to create lecturer and student accounts.

For an existing installation, run the updated `schema.sql` once to create the slot activity log table. The script uses `CREATE TABLE IF NOT EXISTS`, so existing tables and records are left intact.

The configured MySQL account needs access to the `slotme` database. The example XAMPP `root`/blank-password defaults in `config.php` are for a local development installation only; configure a dedicated database account and strong password before deployment.

## Implemented behavior

- Role-checked login/logout, password hashing, and administrator-managed student/lecturer accounts.
- Lecturer slot creation, editing, soft deletion, type/location details, and overlap prevention.
- Student availability browsing/filtering, consultation requests, Individual/Group participant details, status listings, and cancellation.
- InnoDB row locking and an indexed generated column prevent simultaneous duplicate active bookings. Rejected and cancelled requests release the slot while retaining consultation history.
- Lecturer request review, only-valid status transitions, optional rejection reasons, and meeting links for approved online sessions.
- Administrator slot activity log covering slot creation, edits/removal, booking, approval, rejection, cancellation, and completion.
- In-app notifications and upcoming-24-hour reminders on student and lecturer portals.
- Lecturer dashboard counts and responsive layouts for mobile and desktop browsers.

Email delivery is not configured; notifications and reminders are delivered in-app, as permitted by the requirements. University timetable integration, hosted video calls, billing, and native mobile apps are out of scope.
