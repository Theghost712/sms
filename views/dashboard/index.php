<?php
$pageTitle = 'Dashboard';
$userName = htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <?php include VIEW_PATH . '/layouts/theme-head.php'; ?>
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Dashboard - School Management System</title>
</head>
<body class="safe-area-inset">
    <a href="#main-content" class="skip-to-content">Skip to content</a>
    <div class="app-container">
        <?php include VIEW_PATH . '/layouts/mobile-header.php'; ?>

        <main class="app-main" id="main-content">
            <div class="content-wrapper">
                <?php if (!empty($flashMessages['success'])): ?>
                    <?php foreach ($flashMessages['success'] as $msg): ?>
                        <div class="toast show" style="position:static;margin-bottom:var(--spacing-sm);opacity:1;border-radius:var(--border-radius);background:var(--secondary);"><?php echo htmlspecialchars($msg); ?></div>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php if (!empty($flashMessages['error'])): ?>
                    <?php foreach ($flashMessages['error'] as $msg): ?>
                        <div class="toast show" style="position:static;margin-bottom:var(--spacing-sm);opacity:1;border-radius:var(--border-radius);background:var(--danger);"><?php echo htmlspecialchars($msg); ?></div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div class="mobile-card">
                    <h2>Welcome back, <?php echo $userName; ?>!</h2>
                    <p style="color: var(--text-secondary);">Today is <?php echo date('F j, Y'); ?></p>
                </div>

                <div class="dashboard-grid">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['total_students']; ?></div>
                        <div class="stat-label">Students</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['total_teachers']; ?></div>
                        <div class="stat-label">Teachers</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['total_courses']; ?></div>
                        <div class="stat-label">Courses</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $stats['enrollment_stats']['average_grade'] ?? 'N/A'; ?>%</div>
                        <div class="stat-label">Avg Grade</div>
                    </div>
                </div>

                <?php if ($user['role'] === 'Admin'): ?>
                <div class="mobile-card">
                    <h3>Quick Actions</h3>
                    <div style="display: flex; gap: var(--spacing-sm); margin-top: var(--spacing-sm);">
                        <button class="btn btn-primary" onclick="location.href='/?route=students'">
                            Manage Students
                        </button>
                        <button class="btn btn-secondary" onclick="location.href='/?route=courses'">
                            Manage Courses
                        </button>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($user['role'] === 'Teacher'): ?>
                <div class="mobile-card">
                    <h3>Quick Actions</h3>
                    <div style="display: flex; gap: var(--spacing-sm); margin-top: var(--spacing-sm);">
                        <button class="btn btn-primary" onclick="location.href='/?route=grades'">
                            Enter Grades
                        </button>
                        <button class="btn btn-secondary" onclick="location.href='/?route=courses'">
                            View Courses
                        </button>
                    </div>
                </div>
                <?php endif; ?>

                <?php if (!empty($recentEnrollments)): ?>
                <div class="mobile-card">
                    <h3>My Courses</h3>
                    <div class="list-container">
                        <?php foreach ($recentEnrollments as $enrollment): ?>
                        <div class="list-item">
                            <div class="list-item-content">
                                <div class="list-item-title">
                                    <?php echo htmlspecialchars($enrollment['course_name']); ?>
                                </div>
                                <div class="list-item-subtitle">
                                    Code: <?php echo htmlspecialchars($enrollment['course_code']); ?>
                                    <?php if (isset($enrollment['grade'])): ?>
                                        | Grade: <?php echo $enrollment['grade']; ?>%
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>

        <?php include VIEW_PATH . '/layouts/sidebar.php'; ?>
        <?php include VIEW_PATH . '/layouts/mobile-footer.php'; ?>
