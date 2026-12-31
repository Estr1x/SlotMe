CREATE DATABASE IF NOT EXISTS slotme
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE slotme;

CREATE TABLE IF NOT EXISTS users (
    user_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('STUDENT', 'LECTURER', 'ADMIN') NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS students (
    user_id INT UNSIGNED NOT NULL,
    student_no VARCHAR(20) NOT NULL,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_students_student_no (student_no),
    CONSTRAINT fk_students_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lecturers (
    user_id INT UNSIGNED NOT NULL,
    staff_no VARCHAR(20) NOT NULL,
    office_room VARCHAR(50) NULL,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_lecturers_staff_no (staff_no),
    CONSTRAINT fk_lecturers_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS consultation_slots (
    slot_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    lecturer_id INT UNSIGNED NOT NULL,
    slot_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    allows_face_to_face BOOLEAN NOT NULL DEFAULT FALSE,
    allows_online BOOLEAN NOT NULL DEFAULT FALSE,
    location VARCHAR(100) NULL,
    is_booked BOOLEAN NOT NULL DEFAULT FALSE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    PRIMARY KEY (slot_id),
    KEY idx_slots_available (is_active, is_booked, slot_date, start_time),
    KEY idx_slots_lecturer_date (lecturer_id, slot_date, start_time),
    CONSTRAINT fk_slots_lecturer FOREIGN KEY (lecturer_id) REFERENCES lecturers (user_id),
    CONSTRAINT chk_slots_time CHECK (end_time > start_time),
    CONSTRAINT chk_slots_type CHECK (allows_face_to_face = TRUE OR allows_online = TRUE)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS consultations (
    consultation_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slot_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    purpose VARCHAR(255) NOT NULL,
    consultation_type ENUM('FACE_TO_FACE', 'ONLINE') NOT NULL,
    participant_type ENUM('INDIVIDUAL', 'GROUP') NOT NULL,
    attendee_count INT UNSIGNED NULL,
    status ENUM('PENDING', 'APPROVED', 'REJECTED', 'COMPLETED', 'CANCELLED') NOT NULL DEFAULT 'PENDING',
    rejection_reason VARCHAR(255) NULL,
    meeting_link VARCHAR(255) NULL,
    active_slot_id INT UNSIGNED GENERATED ALWAYS AS
        (CASE WHEN status IN ('PENDING', 'APPROVED') THEN slot_id ELSE NULL END) STORED,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (consultation_id),
    UNIQUE KEY uq_consultations_active_slot (active_slot_id),
    KEY idx_consultations_student (student_id, status),
    KEY idx_consultations_slot (slot_id),
    CONSTRAINT fk_consultations_slot FOREIGN KEY (slot_id) REFERENCES consultation_slots (slot_id),
    CONSTRAINT fk_consultations_student FOREIGN KEY (student_id) REFERENCES students (user_id),
    CONSTRAINT chk_consultations_attendees CHECK (
        (participant_type = 'GROUP' AND attendee_count IS NOT NULL AND attendee_count >= 2)
        OR (participant_type = 'INDIVIDUAL' AND attendee_count IS NULL)
    )
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS slot_activity_log (
    activity_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    actor_user_id INT UNSIGNED NULL,
    event_type ENUM('SLOT_CREATED', 'SLOT_UPDATED', 'SLOT_REMOVED', 'BOOKED', 'APPROVED', 'REJECTED', 'CANCELLED', 'COMPLETED') NOT NULL,
    slot_id INT UNSIGNED NULL,
    consultation_id INT UNSIGNED NULL,
    slot_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    allows_face_to_face BOOLEAN NOT NULL,
    allows_online BOOLEAN NOT NULL,
    location VARCHAR(100) NULL,
    details TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (activity_id),
    KEY idx_slot_activity_created (created_at, activity_id),
    KEY idx_slot_activity_slot (slot_id, created_at),
    CONSTRAINT fk_slot_activity_actor FOREIGN KEY (actor_user_id) REFERENCES users (user_id) ON DELETE SET NULL,
    CONSTRAINT fk_slot_activity_slot FOREIGN KEY (slot_id) REFERENCES consultation_slots (slot_id) ON DELETE SET NULL,
    CONSTRAINT fk_slot_activity_consultation FOREIGN KEY (consultation_id) REFERENCES consultations (consultation_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
    notification_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    consultation_id INT UNSIGNED NULL,
    type ENUM('REQUESTED', 'APPROVED', 'REJECTED', 'CANCELLED', 'COMPLETED', 'REMINDER') NOT NULL,
    channel ENUM('IN_APP', 'EMAIL') NOT NULL DEFAULT 'IN_APP',
    message VARCHAR(255) NOT NULL,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (notification_id),
    KEY idx_notifications_user_read (user_id, is_read, sent_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_consultation FOREIGN KEY (consultation_id) REFERENCES consultations (consultation_id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE notifications
    MODIFY COLUMN type ENUM('REQUESTED', 'APPROVED', 'REJECTED', 'CANCELLED', 'COMPLETED', 'REMINDER') NOT NULL;
