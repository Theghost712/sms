<?php $pageTitle = 'Manage Grades'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <?php include VIEW_PATH . '/layouts/theme-head.php'; ?>
    <title>Grades - School Management</title>
</head>
<body class="safe-area-inset">
    <div class="app-container">
        <?php include VIEW_PATH . '/layouts/mobile-header.php'; ?>
        <main class="app-main">
            <div class="content-wrapper">
                <h2 style="margin-bottom:var(--spacing-md);">Manage Grades</h2>

                <?php if (!empty($flashMessages['success'])): ?>
                    <div class="toast show" style="position:static;margin-bottom:var(--spacing-sm);opacity:1;border-radius:var(--border-radius);background:var(--secondary);"><?php echo htmlspecialchars($flashMessages['success'][0]); ?></div>
                <?php endif; ?>
                <?php if (!empty($flashMessages['error'])): ?>
                    <div class="toast show" style="position:static;margin-bottom:var(--spacing-sm);opacity:1;border-radius:var(--border-radius);background:var(--danger);"><?php echo htmlspecialchars($flashMessages['error'][0]); ?></div>
                <?php endif; ?>

                <form method="GET" action="/?route=grades" class="mobile-form" style="flex-direction:row;gap:var(--spacing-sm);">
                    <div class="form-group" style="flex:1;">
                        <select name="course_id" class="form-input" required>
                            <option value="">Select Course</option>
                            <?php foreach ($allCourses as $item): ?>
                                <option value="<?php echo $item['course']->getId(); ?>" <?php echo ($course && $course->getId() === $item['course']->getId()) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($item['course']->getCourseName()); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">Load</button>
                </form>

                <?php if ($course && !empty($enrollments)): ?>
                    <div class="mobile-card" style="margin-top:var(--spacing-md);">
                        <h3><?php echo htmlspecialchars($course->getCourseName()); ?></h3>
                    </div>

                    <form method="POST" action="/?route=grades&course_id=<?php echo $course->getId(); ?>">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                        <div class="table-responsive">
                            <table class="mobile-table">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Grade (%)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($enrollments as $enrollment): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($enrollment['student_name']); ?></td>
                                            <td>
                                                <input type="number" name="grades[<?php echo $enrollment['id']; ?>]" value="<?php echo $enrollment['grade'] ?? ''; ?>" min="0" max="100" step="0.5" class="form-input" style="width:90px;">
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <button type="submit" class="btn btn-primary btn-full" style="margin-top:var(--spacing-md);">Save All Grades</button>
                    </form>

                <?php elseif ($course && empty($enrollments)): ?>
                    <div class="empty-state" style="margin-top:var(--spacing-xl);">
                        <div class="empty-icon">📝</div>
                        <div class="empty-text">No students enrolled in this course</div>
                    </div>
                <?php else: ?>
                    <div class="empty-state" style="margin-top:var(--spacing-xl);">
                        <div class="empty-icon">📊</div>
                        <div class="empty-text">Select a course to manage grades</div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
        <?php include VIEW_PATH . '/layouts/sidebar.php'; ?>
        <?php include VIEW_PATH . '/layouts/mobile-footer.php'; ?>
