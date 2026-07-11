<?php
/**
 * Analytics Dashboard - Grade trends, distributions, and insights
 */
$pageTitle = 'Analytics';
?>

<?php require VIEW_PATH . '/layouts/theme-head.php'; ?>
<?php require VIEW_PATH . '/layouts/mobile-header.php'; ?>

<div class="page-content">
    <div class="page-header">
        <div>
            <h1 class="page-title">Analytics Dashboard</h1>
            <p class="page-subtitle">Grade trends, distributions, and student insights</p>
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

    <!-- Overall Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon stat-primary">
                <svg class="icon" viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5z" fill="currentColor"/></svg>
            </div>
            <div class="stat-content">
                <span class="stat-value"><?= $overallStats['students'] ?></span>
                <span class="stat-label">Students</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-success">
                <svg class="icon" viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5" stroke="currentColor" fill="none"/></svg>
            </div>
            <div class="stat-content">
                <span class="stat-value"><?= $overallStats['courses'] ?></span>
                <span class="stat-label">Courses</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon stat-warning">
                <svg class="icon" viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2z" fill="currentColor"/></svg>
            </div>
            <div class="stat-content">
                <span class="stat-value"><?= $overallStats['enrollments'] ?></span>
                <span class="stat-label">Enrollments</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-value"><?= $overallStats['average_grade'] !== null ? $overallStats['average_grade'] . '%' : 'N/A' ?></span>
                <span class="stat-label">Average Grade</span>
            </div>
        </div>
    </div>

    <!-- Charts Grid -->
    <div class="charts-grid">
        <!-- Grade Distribution -->
        <div class="chart-card">
            <h3 class="chart-title">Grade Distribution</h3>
            <canvas id="gradeDistributionChart"></canvas>
        </div>

        <!-- Top Performing Courses -->
        <div class="chart-card">
            <h3 class="chart-title">Top Performing Courses</h3>
            <canvas id="topCoursesChart"></canvas>
        </div>

        <!-- Attendance Trends -->
        <div class="chart-card chart-wide">
            <h3 class="chart-title">Attendance Trends (6 months)</h3>
            <canvas id="attendanceTrendsChart"></canvas>
        </div>
    </div>

    <!-- At-Risk Students -->
    <div class="report-section">
        <h3 class="section-title">
            <svg class="icon" viewBox="0 0 24 24"><path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z" fill="currentColor"/></svg>
            At-Risk Students (Average < 60%)
        </h3>
        <?php if (empty($atRiskStudents)): ?>
            <div class="empty-state">
                <p>No at-risk students identified. Great job!</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Average</th>
                            <th>Courses</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($atRiskStudents as $student): ?>
                            <tr>
                                <td><?= htmlspecialchars($student['name'] ?? $student['email']) ?></td>
                                <td>
                                    <span class="badge badge-f"><?= number_format($student['avg_grade'], 1) ?>%</span>
                                </td>
                                <td><?= $student['course_count'] ?></td>
                                <td>
                                    <a href="/?route=student-analytics&id=<?= $student['id'] ?>" class="btn btn-sm btn-outline">View Details</a>
                                    <a href="/?route=report-card&id=<?= $student['id'] ?>" class="btn btn-sm btn-outline">Report Card</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Top Courses Table -->
    <div class="report-section">
        <h3 class="section-title">Course Performance Overview</h3>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Course</th>
                        <th>Code</th>
                        <th>Average</th>
                        <th>Students</th>
                        <th>Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topCourses as $course): ?>
                        <?php
                        $avg = round((float) $course['avg_grade'], 1);
                        $letter = match(true) {
                            $avg >= 90 => 'A',
                            $avg >= 80 => 'B',
                            $avg >= 70 => 'C',
                            $avg >= 60 => 'D',
                            default => 'F',
                        };
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($course['course_name']) ?></td>
                            <td><?= htmlspecialchars($course['course_code']) ?></td>
                            <td><?= $avg ?>%</td>
                            <td><?= $course['student_count'] ?></td>
                            <td><span class="badge badge-<?= strtolower($letter) ?>"><?= $letter ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require VIEW_PATH . '/layouts/mobile-footer.php'; ?>

<!-- Chart.js from CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
// Grade Distribution Chart
const gradeDistCtx = document.getElementById('gradeDistributionChart').getContext('2d');
new Chart(gradeDistCtx, {
    type: 'doughnut',
    data: {
        labels: ['A (90-100)', 'B (80-89)', 'C (70-79)', 'D (60-69)', 'F (<60)'],
        datasets: [{
            data: [<?= $gradeDistribution['A'] ?>, <?= $gradeDistribution['B'] ?>, <?= $gradeDistribution['C'] ?>, <?= $gradeDistribution['D'] ?>, <?= $gradeDistribution['F'] ?>],
            backgroundColor: ['#27AE60', '#4A90E2', '#F39C12', '#E67E22', '#E74C3C'],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Top Courses Chart
const topCoursesCtx = document.getElementById('topCoursesChart').getContext('2d');
new Chart(topCoursesCtx, {
    type: 'bar',
    data: {
        labels: [<?= implode(',', array_map(fn($c) => "'" . addslashes($c['course_code']) . "'", $topCourses)) ?>],
        datasets: [{
            label: 'Average Grade',
            data: [<?= implode(',', array_map(fn($c) => round((float) $c['avg_grade'], 1), $topCourses)) ?>],
            backgroundColor: '#4A90E2',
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

// Attendance Trends Chart
const attendanceCtx = document.getElementById('attendanceTrendsChart').getContext('2d');
new Chart(attendanceCtx, {
    type: 'line',
    data: {
        labels: [<?= implode(',', array_map(fn($t) => "'" . $t['month'] . "'", $attendanceTrends)) ?>],
        datasets: [
            {
                label: 'Present',
                data: [<?= implode(',', array_map(fn($t) => $t['present'], $attendanceTrends)) ?>],
                borderColor: '#27AE60',
                backgroundColor: 'rgba(39, 174, 96, 0.1)',
                fill: true,
                tension: 0.3
            },
            {
                label: 'Absent',
                data: [<?= implode(',', array_map(fn($t) => $t['absent'], $attendanceTrends)) ?>],
                borderColor: '#E74C3C',
                backgroundColor: 'rgba(231, 76, 60, 0.1)',
                fill: true,
                tension: 0.3
            },
            {
                label: 'Late',
                data: [<?= implode(',', array_map(fn($t) => $t['late'], $attendanceTrends)) ?>],
                borderColor: '#F39C12',
                backgroundColor: 'rgba(243, 156, 18, 0.1)',
                fill: true,
                tension: 0.3
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
</script>

<style>
.charts-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: var(--spacing-lg);
    margin-bottom: var(--spacing-lg);
}

.chart-card {
    background: var(--surface-elevated);
    border-radius: var(--border-radius);
    box-shadow: var(--card-shadow);
    padding: var(--spacing-lg);
}

.chart-wide {
    grid-column: span 2;
}

.chart-title {
    font-size: var(--font-size-md);
    font-weight: 600;
    margin-bottom: var(--spacing-md);
    color: var(--text-primary);
}

.stat-warning {
    background: rgba(243, 156, 18, 0.1);
    color: var(--warning);
}

.report-section .section-title {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
}

.report-section .section-title .icon {
    width: 20px;
    height: 20px;
    color: var(--danger);
}

@media (max-width: 768px) {
    .charts-grid {
        grid-template-columns: 1fr;
    }

    .chart-wide {
        grid-column: span 1;
    }

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>
