<?php $pageTitle = 'Manage Enrollments'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <?php include VIEW_PATH . '/layouts/theme-head.php'; ?>
    <title>Enrollments - School Management</title>
</head>
<body class="safe-area-inset">
    <div class="app-container">
        <?php include VIEW_PATH . '/layouts/mobile-header.php'; ?>
        <main class="app-main">
            <div class="content-wrapper">
                <h2 style="margin-bottom:var(--spacing-md);">Manage Enrollments</h2>

                <?php if (!empty($flashMessages['success'])): ?>
                    <div class="toast show" style="position:static;margin-bottom:var(--spacing-sm);opacity:1;border-radius:var(--border-radius);background:var(--secondary);"><?php echo htmlspecialchars($flashMessages['success'][0]); ?></div>
                <?php endif; ?>
                <?php if (!empty($flashMessages['error'])): ?>
                    <div class="toast show" style="position:static;margin-bottom:var(--spacing-sm);opacity:1;border-radius:var(--border-radius);background:var(--danger);"><?php echo htmlspecialchars($flashMessages['error'][0]); ?></div>
                <?php endif; ?>

                <form method="GET" action="/?route=enrollments" class="mobile-form" style="flex-direction:row;gap:var(--spacing-sm);">
                    <div class="form-group" style="flex:1;">
                        <select name="course_id" class="form-input">
                            <option value="">Select Course</option>
                            <?php foreach ($allCourses as $item): ?>
                                <option value="<?php echo $item['course']->getId(); ?>" <?php echo ($course && $course->getId() === $item['course']->getId()) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($item['course']->getCourseName()); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">View</button>
                </form>

                <?php if ($course): ?>
                    <div class="mobile-card" style="margin-top:var(--spacing-md);">
                        <h3><?php echo htmlspecialchars($course->getCourseName()); ?></h3>
                        <p style="color:var(--text-secondary);">Code: <?php echo htmlspecialchars($course->getCourseCode()); ?></p>
                    </div>

                    <h3 style="margin:var(--spacing-md) 0 var(--spacing-sm);">Enrolled Students (<?php echo count($enrollments); ?>)</h3>

                    <div class="table-responsive">
                        <table class="mobile-table">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Email</th>
                                    <th>Grade</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($enrollments as $enrollment): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($enrollment['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars($enrollment['student_email']); ?></td>
                                        <td><?php echo $enrollment['grade'] !== null ? $enrollment['grade'] . '%' : 'N/A'; ?></td>
                                        <td>
                                            <form method="POST" action="/?route=unenroll&id=<?php echo $enrollment['id']; ?>&course_id=<?php echo $course->getId(); ?>" style="display:inline;" onsubmit="return confirm('Remove enrollment?')">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                                                <button type="submit" style="color:var(--danger);text-decoration:none;background:none;border:none;cursor:pointer;padding:0;">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <h3 style="margin:var(--spacing-md) 0 var(--spacing-sm);">Enroll New Student</h3>
                    <form method="POST" action="/?route=enroll" class="mobile-form" style="flex-direction:row;gap:var(--spacing-sm);">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                        <input type="hidden" name="course_id" value="<?php echo $course->getId(); ?>">
                        <div class="form-group" style="flex:1;">
                            <select name="student_id" class="form-input" required>
                                <option value="">Select Student</option>
                                <?php foreach ($students as $student): ?>
                                    <option value="<?php echo $student->getId(); ?>"><?php echo htmlspecialchars($student->getName()); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Enroll</button>
                    </form>
                <?php else: ?>
                    <div class="empty-state" style="margin-top:var(--spacing-xl);">
                        <div class="empty-icon">📋</div>
                        <div class="empty-text">Select a course to manage enrollments</div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
        <?php include VIEW_PATH . '/layouts/sidebar.php'; ?>
        <?php include VIEW_PATH . '/layouts/mobile-footer.php'; ?>
