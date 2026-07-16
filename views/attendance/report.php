<?php
$pageTitle = 'Attendance Report';
$backUrl = '/?route=attendance';
$userName = htmlspecialchars($user['name'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <?php include VIEW_PATH . '/layouts/theme-head.php'; ?>
    <title>Attendance Report - School Management</title>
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
                    <h2>Attendance Report</h2>
                    <a href="/?route=attendance" class="btn btn-secondary" style="font-size:var(--font-size-sm);padding:0 var(--spacing-md);">Mark</a>
                </div>

                <form method="GET" action="/?route=attendance-report" style="margin-bottom:var(--spacing-md);">
                    <input type="hidden" name="route" value="attendance-report">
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
                        <div class="form-group" style="flex:1;min-width:100px;">
                            <label class="form-label" for="from_date">From</label>
                            <input type="date" name="from_date" id="from_date" class="form-input" value="<?php echo htmlspecialchars($fromDate); ?>" onchange="this.form.submit()">
                        </div>
                        <div class="form-group" style="flex:1;min-width:100px;">
                            <label class="form-label" for="to_date">To</label>
                            <input type="date" name="to_date" id="to_date" class="form-input" value="<?php echo htmlspecialchars($toDate); ?>" onchange="this.form.submit()">
                        </div>
                    </div>
                </form>

                <?php if (empty($report)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">📊</div>
                        <p class="empty-text">No attendance data found for this period.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="mobile-table">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>P</th>
                                    <th>A</th>
                                    <th>L</th>
                                    <th>E</th>
                                    <th>Total</th>
                                    <th>Rate</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($report as $row): ?>
                                    <?php
                                    $rate = $row['attendance_rate'] ?? 0;
                                    $rateClass = $rate >= 75 ? 'color:var(--secondary)' : ($rate >= 50 ? 'color:var(--warning)' : 'color:var(--danger)');
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['student_email']); ?></td>
                                        <td><?php echo $row['days_present']; ?></td>
                                        <td style="color:var(--danger);"><?php echo $row['days_absent']; ?></td>
                                        <td style="color:var(--warning);"><?php echo $row['days_late']; ?></td>
                                        <td><?php echo $row['days_excused']; ?></td>
                                        <td><?php echo $row['total_classes']; ?></td>
                                        <td style="<?php echo $rateClass; ?>;font-weight:700;"><?php echo $rate; ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php
                    $totalPresent = array_sum(array_column($report, 'days_present'));
                    $totalAbsent = array_sum(array_column($report, 'days_absent'));
                    $totalLate = array_sum(array_column($report, 'days_late'));
                    $totalAll = array_sum(array_column($report, 'total_classes'));
                    $overallRate = $totalAll > 0 ? round($totalPresent * 100 / $totalAll, 1) : 0;
                    ?>
                    <div class="mobile-card" style="margin-top:var(--spacing-md);">
                        <h3 style="margin-bottom:var(--spacing-sm);">Summary</h3>
                        <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:var(--spacing-sm);">
                            <div>
                                <div style="font-size:var(--font-size-xs);color:var(--text-muted);">Overall Rate</div>
                                <div style="font-weight:700;font-size:var(--font-size-lg);<?php echo $overallRate >= 75 ? 'color:var(--secondary)' : 'color:var(--danger)'; ?>"><?php echo $overallRate; ?>%</div>
                            </div>
                            <div>
                                <div style="font-size:var(--font-size-xs);color:var(--text-muted);">Total Records</div>
                                <div style="font-weight:700;font-size:var(--font-size-lg);"><?php echo $totalAll; ?></div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
        <?php include VIEW_PATH . '/layouts/sidebar.php'; ?>
        <?php include VIEW_PATH . '/layouts/mobile-footer.php'; ?>
