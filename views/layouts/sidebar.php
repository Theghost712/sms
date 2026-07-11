<?php
/**
 * Sidebar Navigation - Permission-based rendering
 * Uses has_permission() helper from bootstrap.php
 */
$currentRoute = $_GET['route'] ?? '';
$user = $_SESSION['user'] ?? [];
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h2>Menu</h2>
        <button class="close-btn" onclick="toggleSidebar()">&times;</button>
    </div>
    <nav class="sidebar-nav">
        <a href="/?route=dashboard" class="sidebar-item <?= $currentRoute === 'dashboard' ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
            Dashboard
        </a>

        <?php if (has_permission('courses.view')): ?>
        <a href="/?route=courses" class="sidebar-item <?= $currentRoute === 'courses' ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
            Courses
        </a>
        <?php endif; ?>

        <?php if (has_any_permission('students.view', 'students.create')): ?>
        <a href="/?route=students" class="sidebar-item <?= $currentRoute === 'students' ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
            Students
        </a>
        <?php endif; ?>

        <?php if (has_any_permission('enrollments.view', 'enrollments.manage')): ?>
        <a href="/?route=enrollments" class="sidebar-item <?= $currentRoute === 'enrollments' ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2z"/></svg>
            Enrollments
        </a>
        <?php endif; ?>

        <?php if (has_any_permission('grades.view', 'grades.edit')): ?>
        <a href="/?route=grades" class="sidebar-item <?= $currentRoute === 'grades' ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V5h14v14z"/></svg>
            Grades
        </a>
        <?php endif; ?>

        <?php if (has_any_permission('attendance.view', 'attendance.mark')): ?>
        <a href="/?route=attendance" class="sidebar-item <?= $currentRoute === 'attendance' ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24"><path d="M19 3h-1V1h-2v2H8V1H6v2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11z"/><path d="M9 10H7v2h2v-2zm4 0h-2v2h2v-2zm4 0h-2v2h2v-2z"/></svg>
            Attendance
        </a>
        <?php endif; ?>

        <?php if (has_permission('reports.view')): ?>
        <a href="/?route=reports" class="sidebar-item <?= $currentRoute === 'reports' ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zM9 17H7v-7h2v7zm4 0h-2V7h2v10zm4 0h-2v-4h2v4z"/></svg>
            Reports
        </a>
        <a href="/?route=report-cards" class="sidebar-item <?= $currentRoute === 'report-cards' || strpos($currentRoute, 'report-card') === 0 ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg>
            Report Cards
        </a>
        <a href="/?route=analytics" class="sidebar-item <?= strpos($currentRoute, 'analytics') === 0 || strpos($currentRoute, 'student-analytics') === 0 || strpos($currentRoute, 'course-analytics') === 0 ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24"><path d="M3.5 18.49l6-6.01 4 4L22 6.92l-1.41-1.41-7.09 7.97-4-4L2 16.99z"/></svg>
            Analytics
        </a>
        <?php endif; ?>

        <?php if (has_permission('users.manage')): ?>
        <a href="/?route=admin-rbac-roles" class="sidebar-item <?= strpos($currentRoute, 'admin-rbac') === 0 ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16l-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"/></svg>
            Roles & Permissions
        </a>
        <?php endif; ?>

        <a href="/?route=profile" class="sidebar-item <?= $currentRoute === 'profile' ? 'active' : '' ?>">
            <svg class="nav-icon" viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
            Profile
        </a>

        <a href="/?route=logout" class="sidebar-item">
            <svg class="nav-icon" viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
            Logout
        </a>
    </nav>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
