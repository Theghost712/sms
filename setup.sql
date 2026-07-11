-- School Management System Database Setup
-- Compatible with MySQL 5.7+ and MariaDB 10.2+

CREATE DATABASE IF NOT EXISTS school_management 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE school_management;

-- Users table with encrypted name storage
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARBINARY(512) NOT NULL COMMENT 'AES-256-CBC encrypted name',
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL COMMENT 'Bcrypt hashed password',
    role ENUM('Admin', 'Teacher', 'Student') NOT NULL DEFAULT 'Student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC;

-- Courses table
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_name VARCHAR(255) NOT NULL,
    course_code VARCHAR(50) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_course_code (course_code),
    INDEX idx_course_name (course_name)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC;

-- Enrollments table
CREATE TABLE enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    grade DECIMAL(5,2) DEFAULT NULL COMMENT 'Grade percentage (0-100)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE ON UPDATE CASCADE,
    UNIQUE KEY uk_enrollment (student_id, course_id),
    INDEX idx_student (student_id),
    INDEX idx_course (course_id),
    INDEX idx_grade (grade),
    CONSTRAINT chk_grade CHECK (grade IS NULL OR (grade >= 0 AND grade <= 100))
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC;

-- Login attempts tracking table
CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_time (email, attempted_at),
    INDEX idx_ip_time (ip_address, attempted_at)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC;

-- Activity log table
CREATE TABLE activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_action (user_id, action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC;

-- Insert default admin user (password: Admin@123)
-- IMPORTANT: Change this password immediately after first login!
INSERT INTO users (name, email, password, role) 
VALUES (
    AES_ENCRYPT('System Admin', 'Your32ByteSecretKeyHere123456!!', 
    CONCAT(
        CHAR(FLOOR(RAND() * 256)), CHAR(FLOOR(RAND() * 256)), 
        CHAR(FLOOR(RAND() * 256)), CHAR(FLOOR(RAND() * 256)),
        CHAR(FLOOR(RAND() * 256)), CHAR(FLOOR(RAND() * 256)), 
        CHAR(FLOOR(RAND() * 256)), CHAR(FLOOR(RAND() * 256)),
        CHAR(FLOOR(RAND() * 256)), CHAR(FLOOR(RAND() * 256)), 
        CHAR(FLOOR(RAND() * 256)), CHAR(FLOOR(RAND() * 256)),
        CHAR(FLOOR(RAND() * 256)), CHAR(FLOOR(RAND() * 256)), 
        CHAR(FLOOR(RAND() * 256)), CHAR(FLOOR(RAND() * 256))
    )),
    'admin@school.com',
    '$2y$12$LJ3m4ys3Lk0TSwHCpNqrOeWm.XM.I6BlvOCEFvxDiqEsOFtrO4WKu',
    'Admin'
);

-- Sample courses
INSERT INTO courses (course_name, course_code) VALUES
('Mathematics 101', 'MATH101'),
('English Literature', 'ENG101'),
('Computer Science Basics', 'CS101'),
('Physics Fundamentals', 'PHY101'),
('World History', 'HIST101');

-- Create view for enrollment statistics
CREATE VIEW enrollment_statistics AS
SELECT 
    c.id as course_id,
    c.course_name,
    c.course_code,
    COUNT(e.id) as enrolled_students,
    AVG(e.grade) as average_grade,
    MAX(e.grade) as highest_grade,
    MIN(e.grade) as lowest_grade
FROM courses c
LEFT JOIN enrollments e ON c.id = e.course_id
GROUP BY c.id, c.course_name, c.course_code;

-- Stored procedure for clean enrollment
DELIMITER $$
CREATE PROCEDURE enroll_student(
    IN p_student_id INT,
    IN p_course_id INT
)
BEGIN
    DECLARE student_exists INT;
    DECLARE course_exists INT;
    
    -- Check if student exists
    SELECT COUNT(*) INTO student_exists FROM users 
    WHERE id = p_student_id AND role = 'Student';
    
    IF student_exists = 0 THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Student not found or invalid role';
    END IF;
    
    -- Check if course exists
    SELECT COUNT(*) INTO course_exists FROM courses WHERE id = p_course_id;
    
    IF course_exists = 0 THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Course not found';
    END IF;
    
    -- Insert enrollment
    INSERT INTO enrollments (student_id, course_id) 
    VALUES (p_student_id, p_course_id);
    
END$$
DELIMITER ;
