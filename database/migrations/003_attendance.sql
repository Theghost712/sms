-- =============================================
-- Migration 003: Attendance Tracking System
-- =============================================

CREATE TABLE IF NOT EXISTS `attendance` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_id` INT NOT NULL,
    `course_id` INT NOT NULL,
    `date` DATE NOT NULL,
    `status` ENUM('present', 'absent', 'late', 'excused') NOT NULL DEFAULT 'present',
    `remarks` VARCHAR(255) DEFAULT NULL,
    `marked_by` INT NOT NULL COMMENT 'Teacher/Admin who marked attendance',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`marked_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uk_attendance_record` (`student_id`, `course_id`, `date`),
    INDEX `idx_date` (`date`),
    INDEX `idx_student_date` (`student_id`, `date`),
    INDEX `idx_course_date` (`course_id`, `date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- View: Attendance summary per student per course
-- =============================================
CREATE OR REPLACE VIEW `attendance_summary` AS
SELECT
    a.student_id,
    a.course_id,
    c.course_name,
    c.course_code,
    u.email AS student_email,
    COUNT(CASE WHEN a.status = 'present' THEN 1 END) AS days_present,
    COUNT(CASE WHEN a.status = 'absent' THEN 1 END) AS days_absent,
    COUNT(CASE WHEN a.status = 'late' THEN 1 END) AS days_late,
    COUNT(CASE WHEN a.status = 'excused' THEN 1 END) AS days_excused,
    COUNT(*) AS total_classes,
    ROUND(
        COUNT(CASE WHEN a.status IN ('present', 'late') THEN 1 END) * 100.0 / NULLIF(COUNT(*), 0),
        1
    ) AS attendance_rate
FROM attendance a
JOIN courses c ON c.id = a.course_id
JOIN users u ON u.id = a.student_id
GROUP BY a.student_id, a.course_id, c.course_name, c.course_code, u.email;

-- =============================================
-- View: At-risk students (attendance < 75%)
-- =============================================
CREATE OR REPLACE VIEW `at_risk_students` AS
SELECT
    a.student_id,
    a.course_id,
    c.course_name,
    c.course_code,
    u.email AS student_email,
    COUNT(*) AS total_classes,
    COUNT(CASE WHEN a.status IN ('present', 'late') THEN 1 END) AS attended,
    ROUND(
        COUNT(CASE WHEN a.status IN ('present', 'late') THEN 1 END) * 100.0 / NULLIF(COUNT(*), 0),
        1
    ) AS attendance_rate
FROM attendance a
JOIN courses c ON c.id = a.course_id
JOIN users u ON u.id = a.student_id
GROUP BY a.student_id, a.course_id, c.course_name, c.course_code, u.email
HAVING attendance_rate < 75 AND total_classes >= 3;
