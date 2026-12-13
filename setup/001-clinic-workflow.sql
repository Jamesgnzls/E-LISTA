-- 001 Clinic security, scheduling, and visit data (MariaDB 10.4+).
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS gender VARCHAR(10) NOT NULL DEFAULT 'male',
    ADD COLUMN IF NOT EXISTS reset_token VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS reset_expiry DATETIME NULL,
    ADD COLUMN IF NOT EXISTS session_version INT NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS admin_authorized TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS google_subject VARCHAR(255) NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_users_google_subject (google_subject);

ALTER TABLE patients
    ADD COLUMN IF NOT EXISTS gender VARCHAR(10) NOT NULL DEFAULT 'male',
    ADD COLUMN IF NOT EXISTS user_id INT NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_patients_user (user_id),
    ADD FOREIGN KEY IF NOT EXISTS fk_patients_account (user_id) REFERENCES users(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS dentist_schedules (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    dentist_id INT NOT NULL,
    day_of_week VARCHAR(20) NOT NULL,
    CONSTRAINT fk_schedule_dentist FOREIGN KEY (dentist_id) REFERENCES dentists(dentist_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE dentist_schedules
    ADD COLUMN IF NOT EXISTS start_time TIME NOT NULL DEFAULT '08:00:00',
    ADD COLUMN IF NOT EXISTS end_time TIME NOT NULL DEFAULT '18:00:00',
    ADD INDEX IF NOT EXISTS ix_schedule_dentist_day (dentist_id, day_of_week);

ALTER TABLE appointments
    ADD COLUMN IF NOT EXISTS performed_services VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS visit_details TEXT NULL,
    ADD COLUMN IF NOT EXISTS completed_at DATETIME NULL,
    ADD COLUMN IF NOT EXISTS archived TINYINT(1) NOT NULL DEFAULT 0,
    ADD INDEX IF NOT EXISTS ix_appointments_slot (dentist_id, appointment_date, appointment_time, status),
    ADD INDEX IF NOT EXISTS ix_appointments_patient_status (patient_id, status, appointment_date);

ALTER TABLE services ALTER COLUMN name SET DEFAULT '';
