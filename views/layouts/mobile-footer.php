<?php
/**
 * Mobile Footer Navigation - Permission-based rendering
 * Also serves as the JS footer include for all authenticated views
 */
$currentRoute = $_GET['route'] ?? '';
?>
    <nav class="bottom-nav">
        <div class="nav-items">
            <a href="/?route=dashboard" class="nav-item <?= $currentRoute === 'dashboard' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
                <span class="nav-label">Home</span>
            </a>

            <?php if (has_permission('courses.view')): ?>
            <a href="/?route=courses" class="nav-item <?= $currentRoute === 'courses' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/></svg>
                <span class="nav-label">Courses</span>
            </a>
            <?php endif; ?>

            <?php if (has_any_permission('attendance.view', 'attendance.mark')): ?>
            <a href="/?route=attendance" class="nav-item <?= $currentRoute === 'attendance' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><path d="M19 3h-1V1h-2v2H8V1H6v2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11z"/><path d="M9 10H7v2h2v-2zm4 0h-2v2h2v-2zm4 0h-2v2h2v-2z"/></svg>
                <span class="nav-label">Attend</span>
            </a>
            <?php endif; ?>

            <?php if (has_any_permission('grades.view', 'grades.edit')): ?>
            <a href="/?route=grades" class="nav-item <?= $currentRoute === 'grades' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V5h14v14z"/></svg>
                <span class="nav-label">Grades</span>
            </a>
            <?php endif; ?>
        </div>
    </nav>

    <script src="<?= asset('/assets/js/mobile-gestures.js') ?>"></script>
    <script src="<?= asset('/assets/js/app.js') ?>"></script>
    <script src="<?= asset('/assets/js/theme-toggle.js') ?>"></script>
    <script src="<?= asset('/assets/js/session-timeout.js') ?>"></script>
</body>
</html>
