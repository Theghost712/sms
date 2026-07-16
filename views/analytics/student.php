<?php
/**
 * Student Analytics - Individual student grade trends
 */
$pageTitle = 'Student Analytics - ' . htmlspecialchars($student['name']);
$backUrl = '/?route=analytics';
?>

<?php require VIEW_PATH . '/layouts/theme-head.php'; ?>
<?php require VIEW_PATH . '/layouts/mobile-header.php'; ?>

<div class="page-content">
    <div class="page-header">
        <nav class="breadcrumb">
            <a href="/?route=analytics">Analytics</a>
            <span class="separator">/</span>
            <span class="current"><?= htmlspecialchars($student['name']) ?></span>
        </nav>
        <div class="header-actions">
            <a href="/?route=report-card&id=<?= $student['id'] ?>" class="btn btn-outline">View Report Card</a>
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

    <!-- Student Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-value"><?= $avgGrade !== null ? $avgGrade . '%' : 'N/A' ?></span>
                <span class="stat-label">Average Grade</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-value"><?= count($enrollments) ?></span>
                <span class="stat-label">Enrolled Courses</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-value"><?= $attendanceStats['rate'] ?>%</span>
                <span class="stat-label">Attendance Rate</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-value"><?= $attendanceStats['total'] ?></span>
                <span class="stat-label">Total Days</span>
            </div>
        </div>
    </div>

    <!-- Grade Chart -->
    <?php if (!empty($courseGrades)): ?>
    <div class="chart-card">
        <h3 class="chart-title">Course Grades</h3>
        <canvas id="studentGradesChart"></canvas>
    </div>
    <?php endif; ?>

    <!-- Course List -->
    <div class="report-section">
        <h3 class="section-title">Enrolled Courses</h3>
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
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enrollments as $e): ?>
                            <?php
                            $grade = $e['grade'] !== null ? (float) $e['grade'] : null;
                            $letter = $grade !== null ? match(true) {
                                $grade >= 90 => 'A',
                                $grade >= 80 => 'B',
                                $grade >= 70 => 'C',
                                $grade >= 60 => 'D',
                                default => 'F',
                            } : null;
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($e['course_name']) ?></td>
                                <td><?= htmlspecialchars($e['course_code']) ?></td>
                                <td>
                                    <?php if ($grade !== null): ?>
                                        <?= number_format($grade, 1) ?>%
                                    <?php else: ?>
                                        <span class="text-muted">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($letter): ?>
                                        <span class="badge badge-<?= strtolower($letter) ?>"><?= $letter ?></span>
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

    <!-- Attendance Breakdown -->
    <div class="report-section">
        <h3 class="section-title">Attendance Breakdown</h3>
        <div class="attendance-grid">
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
        </div>
    </div>
</div>

<?php require VIEW_PATH . '/layouts/mobile-footer.php'; ?>

<?php if (!empty($courseGrades)): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('studentGradesChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: [<?= implode(',', array_map(fn($g) => "'" . addslashes($g['course']) . "'", $courseGrades)) ?>],
        datasets: [{
            label: 'Grade',
            data: [<?= implode(',', array_map(fn($g) => $g['grade'], $courseGrades)) ?>],
            backgroundColor: [<?= implode(',', array_map(fn($g) => $g['grade'] >= 60 ? "'#27AE60'" : "'#E74C3C'", $courseGrades)) ?>],
            borderRadius: 4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        scales: {
            y: {
                beginAtZero: true,
                max: 100
            }
        },
        plugins: {
            legend: {
                display: false
            }
        }
    }
});
</script>
<?php endif; ?>

<style>
.chart-card {
    background: var(--surface-elevated);
    border-radius: var(--border-radius);
    box-shadow: var(--card-shadow);
    padding: var(--spacing-lg);
    margin-bottom: var(--spacing-lg);
}

.chart-title {
    font-size: var(--font-size-md);
    font-weight: 600;
    margin-bottom: var(--spacing-md);
    color: var(--text-primary);
}

.attendance-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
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

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>
