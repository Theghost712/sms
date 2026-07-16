<?php
/**
 * Student Report Card - Screen view
 */
$gradeClass = $stats['letter_grade'] !== 'N/A' ? strtolower($stats['letter_grade']) : '';
$backUrl = '/?route=report-cards';
?>

<?php require VIEW_PATH . '/layouts/theme-head.php'; ?>
<?php require VIEW_PATH . '/layouts/mobile-header.php'; ?>

<div class="page-content">
    <div class="page-header">
        <nav class="breadcrumb">
            <a href="/?route=report-cards">Report Cards</a>
            <span class="separator">/</span>
            <span class="current"><?= htmlspecialchars($student['name']) ?></span>
        </nav>
        <div class="header-actions">
            <a href="/?route=report-card-print&id=<?= $student['id'] ?>" class="btn btn-outline" target="_blank">
                <svg class="icon" viewBox="0 0 24 24"><path d="M19 8H5c-1.66 0-3 1.34-3 3v6h4v4h12v-4h4v-6c0-1.66-1.34-3-3-3zm-3 11H8v-5h8v5zm3-7c-.55 0-1-.45-1-1s.45-1 1-1 1 .45 1 1-.45 1-1 1zm-1-9H6v4h12V3z" fill="currentColor"/></svg>
                Print Report Card
            </a>
        </div>
    </div>

    <?php if (!empty($_SESSION['flash_messages'])): ?>
        <?php foreach ($_SESSION['flash_messages'] as $type => $messages): ?>
            <?php foreach ($messages as $message): ?>
                <div class="alert alert-<?= $type ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <?php unset($_SESSION['flash_messages']); ?>
    <?php endif; ?>

    <!-- Student Info Card -->
    <div class="report-card-header">
        <div class="student-details">
            <h2><?= htmlspecialchars($student['name']) ?></h2>
            <p class="text-muted"><?= htmlspecialchars($student['email']) ?></p>
            <p class="text-muted">Student ID: <?= $student['id'] ?></p>
        </div>
        <div class="academic-info">
            <div class="info-item">
                <span class="info-label">Academic Year</span>
                <span class="info-value"><?= $academicYear ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Term</span>
                <span class="info-value"><?= $term ?></span>
            </div>
        </div>
    </div>

    <!-- Overall Performance -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon stat-primary">
                <svg class="icon" viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2z" fill="currentColor"/></svg>
            </div>
            <div class="stat-content">
                <span class="stat-value"><?= $stats['total_courses'] ?></span>
                <span class="stat-label">Total Courses</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-success">
                <svg class="icon" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z" fill="currentColor"/></svg>
            </div>
            <div class="stat-content">
                <span class="stat-value"><?= $stats['graded_courses'] ?></span>
                <span class="stat-label">Graded</span>
            </div>
        </div>

        <div class="stat-card stat-highlight <?= $gradeClass ?>">
            <div class="stat-content">
                <span class="stat-value stat-large"><?= $stats['letter_grade'] ?></span>
                <span class="stat-label">Overall Grade</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-value"><?= $stats['average'] !== null ? $stats['average'] . '%' : 'N/A' ?></span>
                <span class="stat-label">Average Score</span>
            </div>
        </div>
    </div>

    <!-- Grades Table -->
    <div class="report-section">
        <h3 class="section-title">Course Grades</h3>
        <?php if (empty($enrollments)): ?>
            <div class="empty-state">
                <p>No course enrollments found.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Code</th>
                            <th>Grade</th>
                            <th>Letter</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enrollments as $e): ?>
                            <?php
                            $letterGrade = $e['grade'] !== null ? $this->getLetterGrade((float) $e['grade']) : 'N/A';
                            $gradeBadge = $letterGrade !== 'N/A' ? strtolower($letterGrade) : '';
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($e['course_name']) ?></td>
                                <td><?= htmlspecialchars($e['course_code']) ?></td>
                                <td>
                                    <?php if ($e['grade'] !== null): ?>
                                        <?= number_format((float) $e['grade'], 1) ?>%
                                    <?php else: ?>
                                        <span class="text-muted">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($letterGrade !== 'N/A'): ?>
                                        <span class="badge badge-<?= $gradeBadge ?>"><?= $letterGrade ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">N/A</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Attendance Summary -->
    <div class="report-section">
        <h3 class="section-title">Attendance Summary</h3>
        <div class="attendance-grid">
            <div class="attendance-stat">
                <span class="attendance-value"><?= $attendanceStats['total_days'] ?></span>
                <span class="attendance-label">Total Days</span>
            </div>
            <div class="attendance-stat present">
                <span class="attendance-value"><?= $attendanceStats['present'] ?></span>
                <span class="attendance-label">Present</span>
            </div>
            <div class="attendance-stat absent">
                <span class="attendance-value"><?= $attendanceStats['absent'] ?></span>
                <span class="attendance-label">Absent</span>
            </div>
            <div class="attendance-stat late">
                <span class="attendance-value"><?= $attendanceStats['late'] ?></span>
                <span class="attendance-label">Late</span>
            </div>
            <div class="attendance-stat rate">
                <span class="attendance-value"><?= $attendanceStats['attendance_rate'] ?>%</span>
                <span class="attendance-label">Attendance Rate</span>
            </div>
        </div>
    </div>

    <!-- Grade Scale Reference -->
    <div class="report-section">
        <h3 class="section-title">Grade Scale</h3>
        <div class="grade-scale">
            <div class="grade-item"><span class="badge badge-a">A</span> 90-100% (Excellent)</div>
            <div class="grade-item"><span class="badge badge-b">B</span> 80-89% (Good)</div>
            <div class="grade-item"><span class="badge badge-c">C</span> 70-79% (Average)</div>
            <div class="grade-item"><span class="badge badge-d">D</span> 60-69% (Below Average)</div>
            <div class="grade-item"><span class="badge badge-f">F</span> Below 60% (Failing)</div>
        </div>
    </div>

    <!-- Remarks -->
    <div class="report-section">
        <h3 class="section-title">Remarks</h3>
        <div class="remarks-box">
            <?php if ($stats['average'] !== null): ?>
                <?php if ($stats['average'] >= 90): ?>
                    <p>Excellent performance! Keep up the outstanding work.</p>
                <?php elseif ($stats['average'] >= 80): ?>
                    <p>Good performance. Continue striving for excellence.</p>
                <?php elseif ($stats['average'] >= 70): ?>
                    <p>Satisfactory performance. There is room for improvement.</p>
                <?php elseif ($stats['average'] >= 60): ?>
                    <p>Below average performance. Additional effort is recommended.</p>
                <?php else: ?>
                    <p>Unsatisfactory performance. Immediate improvement is required. Please consult with your teachers.</p>
                <?php endif; ?>
            <?php else: ?>
                <p>Grades are pending. Please check back later.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require VIEW_PATH . '/layouts/mobile-footer.php'; ?>

<style>
.report-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: var(--spacing-lg);
    background: var(--surface-elevated);
    padding: var(--spacing-lg);
    border-radius: var(--border-radius);
    box-shadow: var(--card-shadow);
    margin-bottom: var(--spacing-lg);
    flex-wrap: wrap;
}

.student-details h2 {
    font-size: var(--font-size-xxl);
    margin-bottom: var(--spacing-xs);
}

.academic-info {
    display: flex;
    gap: var(--spacing-lg);
}

.info-item {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.info-label {
    font-size: var(--font-size-xs);
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.info-value {
    font-size: var(--font-size-md);
    font-weight: 600;
    color: var(--text-primary);
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: var(--spacing-md);
    margin-bottom: var(--spacing-lg);
}

.stat-card {
    background: var(--surface-elevated);
    padding: var(--spacing-md);
    border-radius: var(--border-radius);
    box-shadow: var(--card-shadow);
    display: flex;
    align-items: center;
    gap: var(--spacing-md);
}

.stat-highlight {
    justify-content: center;
    text-align: center;
    background: var(--primary-50);
}

.stat-highlight .stat-large {
    font-size: 36px;
    font-weight: 700;
}

.stat-highlight.badge-a { background: rgba(46, 204, 113, 0.1); color: var(--secondary); }
.stat-highlight.badge-b { background: rgba(74, 144, 226, 0.1); color: var(--primary); }
.stat-highlight.badge-c { background: rgba(243, 156, 18, 0.1); color: var(--warning); }
.stat-highlight.badge-d { background: rgba(243, 156, 18, 0.15); color: var(--warning-dark); }
.stat-highlight.badge-f { background: rgba(231, 76, 60, 0.1); color: var(--danger); }

.stat-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.stat-primary { background: var(--primary-50); color: var(--primary); }
.stat-success { background: rgba(46, 204, 113, 0.1); color: var(--secondary); }

.stat-content {
    display: flex;
    flex-direction: column;
}

.stat-value {
    font-size: var(--font-size-xl);
    font-weight: 700;
    color: var(--text-primary);
}

.stat-label {
    font-size: var(--font-size-xs);
    color: var(--text-muted);
}

.report-section {
    background: var(--surface-elevated);
    padding: var(--spacing-lg);
    border-radius: var(--border-radius);
    box-shadow: var(--card-shadow);
    margin-bottom: var(--spacing-lg);
}

.section-title {
    font-size: var(--font-size-lg);
    font-weight: 600;
    margin-bottom: var(--spacing-md);
    color: var(--text-primary);
}

.attendance-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
    gap: var(--spacing-md);
    text-align: center;
}

.attendance-stat {
    padding: var(--spacing-md);
    border-radius: var(--border-radius);
    background: var(--primary-50);
}

.attendance-stat.present { background: rgba(46, 204, 113, 0.1); }
.attendance-stat.absent { background: rgba(231, 76, 60, 0.1); }
.attendance-stat.late { background: rgba(243, 156, 18, 0.1); }
.attendance-stat.rate { background: rgba(74, 144, 226, 0.1); }

.attendance-value {
    display: block;
    font-size: var(--font-size-xl);
    font-weight: 700;
    color: var(--text-primary);
}

.attendance-label {
    font-size: var(--font-size-xs);
    color: var(--text-muted);
}

.grade-scale {
    display: flex;
    flex-wrap: wrap;
    gap: var(--spacing-md);
}

.grade-item {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
    font-size: var(--font-size-sm);
    color: var(--text-secondary);
}

.badge-a { background: rgba(46, 204, 113, 0.15); color: var(--secondary); }
.badge-b { background: rgba(74, 144, 226, 0.15); color: var(--primary); }
.badge-c { background: rgba(243, 156, 18, 0.15); color: var(--warning); }
.badge-d { background: rgba(243, 156, 18, 0.2); color: var(--warning-dark); }
.badge-f { background: rgba(231, 76, 60, 0.15); color: var(--danger); }

.remarks-box {
    padding: var(--spacing-md);
    background: var(--primary-50);
    border-radius: var(--border-radius);
    border-left: 4px solid var(--primary);
    font-style: italic;
    color: var(--text-secondary);
}

@media (max-width: 768px) {
    .report-card-header {
        flex-direction: column;
    }

    .academic-info {
        flex-direction: column;
        gap: var(--spacing-sm);
    }

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .stat-highlight {
        grid-column: span 2;
    }
}
</style>
