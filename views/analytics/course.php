<?php
/**
 * Course Analytics - Individual course grade distribution
 */
$pageTitle = 'Course Analytics - ' . htmlspecialchars($course['course_name']);
$backUrl = '/?route=analytics';
?>

<?php require VIEW_PATH . '/layouts/theme-head.php'; ?>
<?php require VIEW_PATH . '/layouts/mobile-header.php'; ?>

<div class="page-content">
    <div class="page-header">
        <nav class="breadcrumb">
            <a href="/?route=analytics">Analytics</a>
            <span class="separator">/</span>
            <span class="current"><?= htmlspecialchars($course['course_name']) ?></span>
        </nav>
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

    <!-- Course Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-value"><?= $stats['total'] ?></span>
                <span class="stat-label">Total Students</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-value"><?= $stats['graded'] ?></span>
                <span class="stat-label">Graded</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-value"><?= $stats['average'] !== null ? $stats['average'] . '%' : 'N/A' ?></span>
                <span class="stat-label">Average</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-value"><?= $stats['median'] !== null ? $stats['median'] . '%' : 'N/A' ?></span>
                <span class="stat-label">Median</span>
            </div>
        </div>
    </div>

    <!-- Grade Range -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-value stat-success"><?= $stats['highest'] !== null ? $stats['highest'] . '%' : 'N/A' ?></span>
                <span class="stat-label">Highest</span>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-content">
                <span class="stat-value stat-danger"><?= $stats['lowest'] !== null ? $stats['lowest'] . '%' : 'N/A' ?></span>
                <span class="stat-label">Lowest</span>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="charts-grid">
        <div class="chart-card">
            <h3 class="chart-title">Grade Distribution</h3>
            <canvas id="courseDistributionChart"></canvas>
        </div>

        <div class="chart-card">
            <h3 class="chart-title">Grade Breakdown</h3>
            <div class="grade-breakdown">
                <?php foreach ($distribution as $letter => $count): ?>
                    <?php
                    $total = array_sum($distribution);
                    $percent = $total > 0 ? round(($count / $total) * 100) : 0;
                    ?>
                    <div class="breakdown-item">
                        <div class="breakdown-header">
                            <span class="badge badge-<?= strtolower($letter) ?>"><?= $letter ?></span>
                            <span class="breakdown-count"><?= $count ?> students</span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill badge-<?= strtolower($letter) ?>" style="width: <?= $percent ?>%"></div>
                        </div>
                        <span class="breakdown-percent"><?= $percent ?>%</span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Student Grades -->
    <div class="report-section">
        <h3 class="section-title">Student Grades</h3>
        <?php if (empty($enrollments)): ?>
            <div class="empty-state">
                <p>No students enrolled in this course.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Grade</th>
                            <th>Letter</th>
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
                                <td><?= htmlspecialchars($e['student_name'] ?? 'Unknown') ?></td>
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
                                <td>
                                    <?php if ($grade !== null && $grade < 60): ?>
                                        <span class="text-danger">At Risk</span>
                                    <?php elseif ($grade !== null && $grade >= 90): ?>
                                        <span class="text-success">Excellent</span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require VIEW_PATH . '/layouts/mobile-footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('courseDistributionChart').getContext('2d');
new Chart(ctx, {
    type: 'pie',
    data: {
        labels: ['A', 'B', 'C', 'D', 'F'],
        datasets: [{
            data: [<?= $distribution['A'] ?>, <?= $distribution['B'] ?>, <?= $distribution['C'] ?>, <?= $distribution['D'] ?>, <?= $distribution['F'] ?>],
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

.chart-title {
    font-size: var(--font-size-md);
    font-weight: 600;
    margin-bottom: var(--spacing-md);
    color: var(--text-primary);
}

.stat-success { color: var(--secondary); }
.stat-danger { color: var(--danger); }

.grade-breakdown {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-md);
}

.breakdown-item {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
}

.breakdown-header {
    display: flex;
    align-items: center;
    gap: var(--spacing-sm);
    min-width: 100px;
}

.breakdown-count {
    font-size: var(--font-size-sm);
    color: var(--text-muted);
}

.progress-bar {
    flex: 1;
    height: 8px;
    background: var(--input-border);
    border-radius: 4px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    border-radius: 4px;
    transition: width 0.3s ease;
}

.progress-fill.badge-a { background: #27AE60; }
.progress-fill.badge-b { background: #4A90E2; }
.progress-fill.badge-c { background: #F39C12; }
.progress-fill.badge-d { background: #E67E22; }
.progress-fill.badge-f { background: #E74C3C; }

.breakdown-percent {
    font-size: var(--font-size-sm);
    color: var(--text-secondary);
    min-width: 40px;
    text-align: right;
}

.text-success { color: var(--secondary); }
.text-danger { color: var(--danger); }

@media (max-width: 768px) {
    .charts-grid {
        grid-template-columns: 1fr;
    }

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>
