<?php
/**
 * Student Report Card - Print version (opens in new tab)
 * Clean, minimal design for PDF/Print output
 */
$gradeClass = $stats['letter_grade'] !== 'N/A' ? strtolower($stats['letter_grade']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Card - <?= htmlspecialchars($student['name']) ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 12px;
            line-height: 1.5;
            color: #333;
            background: white;
            padding: 20px;
        }

        .report-container {
            max-width: 800px;
            margin: 0 auto;
            border: 2px solid #333;
            padding: 30px;
        }

        .report-header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }

        .school-name {
            font-size: 24px;
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 5px;
        }

        .school-tagline {
            font-size: 11px;
            color: #666;
            font-style: italic;
        }

        .report-title {
            font-size: 18px;
            font-weight: 600;
            margin-top: 15px;
            color: #4A90E2;
        }

        .student-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 25px;
            padding: 15px;
            background: #f8f9fa;
            border: 1px solid #ddd;
        }

        .info-row {
            display: flex;
            gap: 10px;
        }

        .info-label {
            font-weight: 600;
            min-width: 100px;
            color: #555;
        }

        .info-value {
            color: #333;
        }

        .section {
            margin-bottom: 25px;
        }

        .section-title {
            font-size: 14px;
            font-weight: 700;
            color: #1a1a2e;
            border-bottom: 2px solid #4A90E2;
            padding-bottom: 5px;
            margin-bottom: 15px;
        }

        .grades-table {
            width: 100%;
            border-collapse: collapse;
        }

        .grades-table th,
        .grades-table td {
            padding: 10px 15px;
            text-align: left;
            border: 1px solid #ddd;
        }

        .grades-table th {
            background: #4A90E2;
            color: white;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
        }

        .grades-table tr:nth-child(even) {
            background: #f8f9fa;
        }

        .grades-table td:last-child {
            text-align: center;
            font-weight: 600;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 20px;
        }

        .summary-card {
            text-align: center;
            padding: 15px;
            border: 1px solid #ddd;
            background: #f8f9fa;
        }

        .summary-value {
            font-size: 24px;
            font-weight: 700;
            color: #4A90E2;
        }

        .summary-label {
            font-size: 10px;
            color: #666;
            text-transform: uppercase;
        }

        .overall-grade {
            font-size: 36px;
            color: #4A90E2;
        }

        .attendance-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            text-align: center;
        }

        .attendance-item {
            padding: 10px;
            border: 1px solid #ddd;
        }

        .attendance-item.present { border-left: 3px solid #27AE60; }
        .attendance-item.absent { border-left: 3px solid #E74C3C; }
        .attendance-item.late { border-left: 3px solid #F39C12; }

        .remarks {
            padding: 15px;
            background: #f8f9fa;
            border-left: 4px solid #4A90E2;
            font-style: italic;
            margin-bottom: 25px;
        }

        .report-footer {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
        }

        .signature-line {
            text-align: center;
            padding-top: 50px;
            border-top: 1px solid #333;
        }

        .signature-label {
            font-size: 11px;
            color: #666;
            margin-top: 5px;
        }

        .print-actions {
            text-align: center;
            margin-bottom: 20px;
        }

        .print-actions button {
            padding: 10px 30px;
            font-size: 14px;
            cursor: pointer;
            background: #4A90E2;
            color: white;
            border: none;
            border-radius: 5px;
            margin: 0 10px;
        }

        .print-actions button:hover {
            background: #357ABD;
        }

        .print-actions a {
            padding: 10px 30px;
            font-size: 14px;
            text-decoration: none;
            background: #666;
            color: white;
            border-radius: 5px;
            margin: 0 10px;
        }

        @media print {
            .print-actions {
                display: none;
            }

            body {
                padding: 0;
            }

            .report-container {
                border: none;
                padding: 0;
            }
        }

        @page {
            margin: 1cm;
            size: A4;
        }
    </style>
</head>
<body>
    <div class="print-actions">
        <button onclick="window.print()">Print Report Card</button>
        <a href="javascript:window.close()">Close</a>
    </div>

    <div class="report-container">
        <div class="report-header">
            <div class="school-name">School Management System</div>
            <div class="school-tagline">Excellence in Education</div>
            <div class="report-title">Student Report Card</div>
        </div>

        <div class="student-info">
            <div>
                <div class="info-row">
                    <span class="info-label">Student Name:</span>
                    <span class="info-value"><?= htmlspecialchars($student['name']) ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Student ID:</span>
                    <span class="info-value"><?= $student['id'] ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Email:</span>
                    <span class="info-value"><?= htmlspecialchars($student['email']) ?></span>
                </div>
            </div>
            <div>
                <div class="info-row">
                    <span class="info-label">Academic Year:</span>
                    <span class="info-value"><?= $academicYear ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Term:</span>
                    <span class="info-value"><?= $term ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Date Generated:</span>
                    <span class="info-value"><?= date('F j, Y') ?></span>
                </div>
            </div>
        </div>

        <div class="summary-grid">
            <div class="summary-card">
                <div class="summary-value"><?= $stats['total_courses'] ?></div>
                <div class="summary-label">Total Courses</div>
            </div>
            <div class="summary-card">
                <div class="summary-value"><?= $stats['average'] !== null ? $stats['average'] . '%' : 'N/A' ?></div>
                <div class="summary-label">Average Score</div>
            </div>
            <div class="summary-card">
                <div class="summary-value overall-grade"><?= $stats['letter_grade'] ?></div>
                <div class="summary-label">Overall Grade</div>
            </div>
        </div>

        <div class="section">
            <div class="section-title">Course Grades</div>
            <table class="grades-table">
                <thead>
                    <tr>
                        <th>Course Name</th>
                        <th>Course Code</th>
                        <th>Score (%)</th>
                        <th>Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($enrollments as $e): ?>
                        <?php
                        $letterGrade = $e['grade'] !== null ? $this->getLetterGrade((float) $e['grade']) : 'N/A';
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($e['course_name']) ?></td>
                            <td><?= htmlspecialchars($e['course_code']) ?></td>
                            <td><?= $e['grade'] !== null ? number_format((float) $e['grade'], 1) : 'Pending' ?></td>
                            <td><?= $letterGrade ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="section">
            <div class="section-title">Attendance Summary</div>
            <div class="attendance-grid">
                <div class="attendance-item">
                    <div><strong><?= $attendanceStats['total_days'] ?></strong></div>
                    <div>Total Days</div>
                </div>
                <div class="attendance-item present">
                    <div><strong><?= $attendanceStats['present'] ?></strong></div>
                    <div>Present</div>
                </div>
                <div class="attendance-item absent">
                    <div><strong><?= $attendanceStats['absent'] ?></strong></div>
                    <div>Absent</div>
                </div>
                <div class="attendance-item late">
                    <div><strong><?= $attendanceStats['late'] ?></strong></div>
                    <div>Late</div>
                </div>
            </div>
        </div>

        <div class="section">
            <div class="section-title">Remarks</div>
            <div class="remarks">
                <?php if ($stats['average'] !== null): ?>
                    <?php if ($stats['average'] >= 90): ?>
                        Excellent performance! Keep up the outstanding work.
                    <?php elseif ($stats['average'] >= 80): ?>
                        Good performance. Continue striving for excellence.
                    <?php elseif ($stats['average'] >= 70): ?>
                        Satisfactory performance. There is room for improvement.
                    <?php elseif ($stats['average'] >= 60): ?>
                        Below average performance. Additional effort is recommended.
                    <?php else: ?>
                        Unsatisfactory performance. Immediate improvement is required. Please consult with your teachers.
                    <?php endif; ?>
                <?php else: ?>
                    Grades are pending. Please check back later.
                <?php endif; ?>
            </div>
        </div>

        <div class="report-footer">
            <div class="signature-line">
                <div class="signature-label">Class Teacher Signature</div>
            </div>
            <div class="signature-line">
                <div class="signature-label">Principal Signature</div>
            </div>
        </div>
    </div>
</body>
</html>
