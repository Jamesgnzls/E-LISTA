# E-LISTA setup and upgrades

## Run the existing local installation

Start Apache and MySQL in XAMPP and open `http://localhost/E-LISTA/`. In VS Code, choose **Open E-LISTA in Chrome** in Run and Debug to open the same URL. If your local E-LISTA database is already set up, sign in directly. For admin access after an upgrade, follow the staff authorization step below.

## Requirements

- XAMPP with Apache, PHP 8.2 or later, and MariaDB 10.4 or later.
- Enable the PHP `mysqli`, `mbstring`, `openssl`, and `curl` extensions. Google sign-in also needs HTTPS access to Google's public certificates from PHP.
- Keep PHP error display disabled in Apache and use an HTTPS URL for deployment outside localhost.

## Fresh XAMPP installation

1. Put the project in `C:\xampp\htdocs\E-LISTA` and start Apache and MySQL in XAMPP. In phpMyAdmin, create an empty database such as `u531175977_elista` with `utf8mb4`, select it, and import `assets/sql/elista_db.sql`. The export contains the service catalog and schema. It contains no seeded clinic accounts, patient records, or appointment records.
2. Copy `setup/config.example.php` to `C:\xampp\elista-config.php`, outside `htdocs`. Set the database name, user, password, and `ELISTA_BASE_URL`. Environment variables override the file. Set `ELISTA_CONFIG` if the private file lives at a different absolute path. Restrict access to the private file to the server and its administrator. Use a dedicated database account for a clinic deployment. The request-time database account needs SELECT, INSERT, UPDATE, and DELETE access to this database. Use a separately authorized MariaDB account for schema changes.
3. Open `http://localhost/E-LISTA/` and register the first staff account. Verify the account with the clinic, then grant administrator access from the project directory in PowerShell.

```powershell
& C:\xampp\php\php.exe setup/clinic.php grant-admin staff@example.com
```

4. Sign out and sign in again. In Dentists, add or activate dentists and set their working days and hours. Booking uses one-hour slots within those hours, Monday through Saturday, with a noon break. In Services, review the bundled catalog and prices before opening booking.

## Upgrade an existing installation

1. Back up the current database to a private file. Verify that the backup succeeded. Replace the database name and password options if your local setup differs.

```powershell
& C:\xampp\mysql\bin\mysqldump.exe -u root --single-transaction --result-file="C:\xampp\elista-before-upgrade.sql" u531175977_elista
```

2. Run the migration from the E-LISTA project directory with a database account that can create and alter tables. For a restricted app account, apply `setup/001-clinic-workflow.sql` using the database administrator in phpMyAdmin, or set migration-time database credentials in the current PowerShell session and clear them afterward.

```powershell
& C:\xampp\php\php.exe setup/clinic.php migrate
```

3. Reauthorize only known staff accounts with `grant-admin`. Legacy role labels alone do not provide administrative access because older versions set those labels from signup or login information. To revoke access, run `setup/clinic.php revoke-admin EMAIL` with the same PHP executable.
4. Review existing patient-account matches. The legacy app matched names or phone numbers, which could link unrelated records. After verifying the account and patient record with the clinic, run this command **before the patient's first sign-in on the upgraded version**. On sign-in, an account without a verified link receives a new patient profile. If it already has a profile, the command preserves both records and refuses the conflicting link. Reconcile that case with the clinic before reassigning history.

```powershell
& C:\xampp\php\php.exe setup/clinic.php link-patient 123 patient@example.com
```

The migration adds the missing profile and password-reset columns, preserves the existing dentist schedules and adds start/end times, adds account linkage, and adds appointment indexes and visit fields. It can be rerun. Visits come from completed appointment records, and next visits come from future pending or approved records. Old `patients.history` and `patients.next_visit` values stay in the database for reconciliation. Review any legacy next-visit values that have no appointment and create the confirmed visit in Appointments. The legacy `testimonials` table is in the bundled export and absent from the checked local database. The application uses `reviews` instead.

## Email and Google sign-in

- Revoke any active SendGrid keys that appeared in source or backups. Issue a new Mail Send key. Set `ELISTA_SENDGRID_API_KEY` and a verified `ELISTA_FROM_EMAIL` privately. Set `ELISTA_BASE_URL` to the clinic's public HTTPS URL so password-reset emails link to the correct host.
- Test SendGrid with an inbox you control. The command reports whether the provider accepted the request. Confirm receipt in the inbox.

```powershell
& C:\xampp\php\php.exe sendgrid_verify.php test-inbox@example.com
```

- Set `ELISTA_GOOGLE_CLIENT_ID` to your Google web client ID. Register the site's origin, including the port if needed, in the Google OAuth client configuration. An existing password account must sign in first and then choose **Link a Google account** from the profile. An existing Google user without a linked subject can recover access through the verified email and then link Google.
- Check `assets/sql`, `setup`, `includes`, and `docs` are denied by Apache before deploying. The project supplies Apache rules for these directories. Keep backups and private settings outside the web root.

## Local acceptance checks

Use test accounts and a database with synthetic records. Book a future slot as a patient and see it as pending. Approve and reschedule it as an admin. Check its status in the patient's profile and the next visit in Patients. After the scheduled start, complete it with the procedure and visit details. Refresh both history views, repeat the completion, and confirm the same completed visit remains. Verify that another patient cannot cancel the visit or access admin screens, and that a second booking cannot claim an occupied slot. Check your real inbox separately for notification delivery.
