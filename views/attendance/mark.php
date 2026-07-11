<?php
$pageTitle = 'Attendance';
$userName = htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <?php include VIEW_PATH . '/layouts/theme-head.php'; ?>
    <title>Attendance - School Management</title>
</head>
<body class="safe-area-inset">
    <div class="app-container">
        <?php include VIEW_PATH . '/layouts/mobile-header.php'; ?>
        <main class="app-main">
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

                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:var(--spacing-md);">
                    <h2>Mark Attendance</h2>
                    <a href="/?route=attendance-report" class="btn btn-secondary" style="font-size:var(--font-size-sm);padding:0 var(--spacing-md);">Report</a>
                </div>

                <form method="GET" action="/?route=attendance" style="margin-bottom:var(--spacing-md);">
                    <div style="display:flex;gap:var(--spacing-sm);flex-wrap:wrap;">
                        <div class="form-group" style="flex:1;min-width:120px;">
                            <label class="form-label" for="course_id">Course</label>
                            <select name="course_id" id="course_id" class="form-input" onchange="this.form.submit()">
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?php echo $course['id']; ?>" <?php echo ($selectedCourse == $course['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group" style="flex:1;min-width:120px;">
                            <label class="form-label" for="date">Date</label>
                            <input type="date" name="date" id="date" class="form-input" value="<?php echo htmlspecialchars($selectedDate); ?>" onchange="this.form.submit()">
                        </div>
                    </div>
                </form>

                <?php if (empty($enrolledStudents)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">📋</div>
                        <p class="empty-text">No students enrolled in this course.</p>
                    </div>
                <?php else: ?>
                    <form method="POST" action="/?route=attendance">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                        <input type="hidden" name="course_id" value="<?php echo (int)$selectedCourse; ?>">
                        <input type="hidden" name="date" value="<?php echo htmlspecialchars($selectedDate); ?>">

                        <?php foreach ($enrolledStudents as $student): ?>
                            <?php
                            $studentId = $student['student_id'];
                            $existing = $existingMap[$studentId] ?? null;
                            $currentStatus = $existing['status'] ?? 'present';
                            $studentName = htmlspecialchars($student['student_email'], ENT_QUOTES, 'UTF-8');
                            ?>
                            <div class="mobile-card" style="padding:var(--spacing-sm) var(--spacing-md);">
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:var(--spacing-sm);">
                                    <div style="flex:1;min-width:0;">
                                        <div style="font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?php echo $studentName; ?></div>
                                        <?php if (!empty($existing['remarks'])): ?>
                                            <div style="font-size:var(--font-size-xs);color:var(--text-muted);"><?php echo htmlspecialchars($existing['remarks']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div style="display:flex;gap:4px;flex-shrink:0;">
                                        <label style="cursor:pointer;">
                                            <input type="radio" name="attendance[<?php echo $studentId; ?>][status]" value="present" <?php echo $currentStatus === 'present' ? 'checked' : ''; ?> style="display:none;">
                                            <span class="btn <?php echo $currentStatus === 'present' ? 'btn-primary' : 'btn-secondary'; ?>" style="padding:4px 8px;font-size:var(--font-size-xs);min-height:auto;">P</span>
                                        </label>
                                        <label style="cursor:pointer;">
                                            <input type="radio" name="attendance[<?php echo $studentId; ?>][status]" value="absent" <?php echo $currentStatus === 'absent' ? 'checked' : ''; ?> style="display:none;">
                                            <span class="btn <?php echo $currentStatus === 'absent' ? 'btn-danger' : 'btn-secondary'; ?>" style="padding:4px 8px;font-size:var(--font-size-xs);min-height:auto;">A</span>
                                        </label>
                                        <label style="cursor:pointer;">
                                            <input type="radio" name="attendance[<?php echo $studentId; ?>][status]" value="late" <?php echo $currentStatus === 'late' ? 'checked' : ''; ?> style="display:none;">
                                            <span class="btn <?php echo $currentStatus === 'late' ? 'btn-primary' : 'btn-secondary'; ?>" style="padding:4px 8px;font-size:var(--font-size-xs);min-height:auto;background:<?php echo $currentStatus === 'late' ? 'var(--warning)' : ''; ?>;">L</span>
                                        </label>
                                        <label style="cursor:pointer;">
                                            <input type="radio" name="attendance[<?php echo $studentId; ?>][status]" value="excused" <?php echo $currentStatus === 'excused' ? 'checked' : ''; ?> style="display:none;">
                                            <span class="btn <?php echo $currentStatus === 'excused' ? 'btn-secondary' : 'btn-secondary'; ?>" style="padding:4px 8px;font-size:var(--font-size-xs);min-height:auto;background:<?php echo $currentStatus === 'excused' ? 'var(--gray)' : ''; ?>;">E</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <button type="submit" class="btn btn-primary btn-full" style="margin-top:var(--spacing-md);">
                            Save Attendance
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </main>
        <?php include VIEW_PATH . '/layouts/sidebar.php'; ?>
        <?php include VIEW_PATH . '/layouts/mobile-footer.php'; ?>
