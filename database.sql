CREATE DATABASE IF NOT EXISTS consultation_system_db;
USE consultation_system_db;

-- Drop existing tables if re-importing
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS consultation_slots;
DROP TABLE IF EXISTS users;

-- 1. Users Table (Supports Student, Lecturer, Administrator & UC-17 Deactivate/Reactivate)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'lecturer', 'admin') NOT NULL DEFAULT 'student',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Consultation Slots Table (Supports UC-09, UC-10, UC-14 Consultation Type Info)
CREATE TABLE consultation_slots (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lecturer_id INT NOT NULL,
    slot_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    consultation_type ENUM('Face-to-Face', 'Online') NOT NULL DEFAULT 'Face-to-Face',
    location VARCHAR(255) DEFAULT NULL,
    meeting_link VARCHAR(255) DEFAULT NULL,
    is_booked TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lecturer_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Bookings Table (Supports UC-05, UC-06, UC-07, UC-08, UC-11, UC-12, UC-13)
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slot_id INT NOT NULL,
    student_id INT NOT NULL,
    topic VARCHAR(255) NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
    rejection_reason VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (slot_id) REFERENCES consultation_slots(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Notifications Table (Supports UC-18 Receive Notifications)
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample Users (Default password for all accounts: password)
INSERT INTO users (name, email, password, role, is_active) VALUES
('System Administrator', 'admin@uum.edu.my', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
('Dr. Ahmad Faizal', 'ahmad@uum.edu.my', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'lecturer', 1),
('Dr. Siti Aminah', 'siti@uum.edu.my', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'lecturer', 1),
('Ali Bin Abu', 'ali@student.uum.edu.my', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1),
('Nurul Aina', 'aina@student.uum.edu.my', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 1);

-- Sample Consultation Slots
INSERT INTO consultation_slots (lecturer_id, slot_date, start_time, end_time, consultation_type, location, meeting_link, is_booked) VALUES
(2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:00:00', '10:30:00', 'Face-to-Face', 'Room 3.14, SOC Building', NULL, 0),
(2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '11:00:00', '11:30:00', 'Online', NULL, 'https://meet.google.com/abc-defg-hij', 0),
(3, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '14:00:00', '14:30:00', 'Face-to-Face', 'Room 2.08, SOC Building', NULL, 0),
(3, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '09:30:00', '10:00:00', 'Online', NULL, 'https://zoom.us/j/9876543210', 0);

-- Sample Welcome Notifications
INSERT INTO notifications (user_id, title, message, is_read) VALUES
(4, 'Welcome to Consultation System', 'You can now search available consultation slots and submit booking requests.', 0),
(2, 'Lecturer Portal Ready', 'Create Face-to-Face or Online consultation slots for students to book.', 0);
