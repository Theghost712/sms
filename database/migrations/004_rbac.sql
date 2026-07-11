-- Migration 004: Role-Based Access Control (RBAC)
-- Adds roles, permissions, and role-permission mapping tables

-- Roles table
CREATE TABLE IF NOT EXISTS roles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(255),
    is_system TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'System roles cannot be deleted',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permissions table
CREATE TABLE IF NOT EXISTS permissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255),
    category VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Role-Permission mapping
CREATE TABLE IF NOT EXISTS role_permissions (
    role_id INT NOT NULL,
    permission_id INT NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User-Role mapping (supports multiple roles per user)
CREATE TABLE IF NOT EXISTS user_roles (
    user_id INT NOT NULL,
    role_id INT NOT NULL,
    PRIMARY KEY (user_id, role_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert system roles
INSERT INTO roles (name, description, is_system) VALUES
('Admin', 'Full system access with all permissions', 1),
('Teacher', 'Access to manage students, courses, grades, and attendance', 1),
('Student', 'Basic access to view courses and own grades', 1),
('Parent', 'View-only access to child performance data (future use)', 1),
('Staff', 'Administrative staff with limited management access (future use)', 1);

-- Insert permissions by category
INSERT INTO permissions (name, description, category) VALUES
-- Dashboard
('dashboard.view', 'View dashboard', 'Dashboard'),

-- Student Management
('students.view', 'View student list', 'Students'),
('students.create', 'Create new students', 'Students'),
('students.edit', 'Edit student information', 'Students'),
('students.delete', 'Delete students', 'Students'),

-- Course Management
('courses.view', 'View course list', 'Courses'),
('courses.create', 'Create new courses', 'Courses'),
('courses.edit', 'Edit course information', 'Courses'),
('courses.delete', 'Delete courses', 'Courses'),

-- Enrollment Management
('enrollments.view', 'View enrollments', 'Enrollments'),
('enrollments.manage', 'Manage enrollments (enroll/unenroll)', 'Enrollments'),

-- Grade Management
('grades.view', 'View grades', 'Grades'),
('grades.edit', 'Enter and edit grades', 'Grades'),
('grades.reports', 'View grade reports and analytics', 'Grades'),

-- Attendance
('attendance.view', 'View attendance records', 'Attendance'),
('attendance.mark', 'Mark attendance', 'Attendance'),
('attendance.reports', 'View attendance reports', 'Attendance'),

-- Reports
('reports.view', 'View reports', 'Reports'),
('reports.export', 'Export reports as PDF/CSV', 'Reports'),

-- User Management
('users.view', 'View user list', 'Users'),
('users.manage', 'Manage user accounts and roles', 'Users'),

-- System Settings
('settings.view', 'View system settings', 'Settings'),
('settings.manage', 'Modify system settings', 'Settings'),

-- Activity Logs
('logs.view', 'View activity logs', 'Logs');

-- Assign permissions to Admin (all permissions)
INSERT INTO role_permissions (role_id, permission_id)
SELECT
    (SELECT id FROM roles WHERE name = 'Admin'),
    id
FROM permissions;

-- Assign permissions to Teacher
INSERT INTO role_permissions (role_id, permission_id)
SELECT
    (SELECT id FROM roles WHERE name = 'Teacher'),
    id
FROM permissions
WHERE name IN (
    'dashboard.view',
    'students.view', 'students.create', 'students.edit',
    'courses.view', 'courses.create', 'courses.edit',
    'enrollments.view', 'enrollments.manage',
    'grades.view', 'grades.edit', 'grades.reports',
    'attendance.view', 'attendance.mark', 'attendance.reports',
    'reports.view', 'reports.export'
);

-- Assign permissions to Student
INSERT INTO role_permissions (role_id, permission_id)
SELECT
    (SELECT id FROM roles WHERE name = 'Student'),
    id
FROM permissions
WHERE name IN (
    'dashboard.view',
    'courses.view',
    'grades.view',
    'attendance.view'
);

-- Assign permissions to Staff
INSERT INTO role_permissions (role_id, permission_id)
SELECT
    (SELECT id FROM roles WHERE name = 'Staff'),
    id
FROM permissions
WHERE name IN (
    'dashboard.view',
    'students.view',
    'courses.view',
    'enrollments.view',
    'grades.view',
    'attendance.view',
    'reports.view'
);

-- Assign permissions to Parent
INSERT INTO role_permissions (role_id, permission_id)
SELECT
    (SELECT id FROM roles WHERE name = 'Parent'),
    id
FROM permissions
WHERE name IN (
    'dashboard.view',
    'courses.view',
    'grades.view',
    'grades.reports',
    'attendance.view',
    'attendance.reports'
);

-- Create indexes for performance
CREATE INDEX idx_role_permissions_role ON role_permissions(role_id);
CREATE INDEX idx_role_permissions_permission ON role_permissions(permission_id);
CREATE INDEX idx_user_roles_user ON user_roles(user_id);
CREATE INDEX idx_user_roles_role ON user_roles(role_id);
CREATE INDEX idx_permissions_category ON permissions(category);
