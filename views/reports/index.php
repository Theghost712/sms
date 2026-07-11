<?php
/**
 * Report Cards Index - List all students
 */
$pageTitle = 'Report Cards';
?>

<?php require VIEW_PATH . '/layouts/theme-head.php'; ?>
<?php require VIEW_PATH . '/layouts/mobile-header.php'; ?>

<div class="page-content">
    <div class="page-header">
        <div>
            <h1 class="page-title">Report Cards</h1>
            <p class="page-subtitle">View and generate student report cards</p>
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

    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Courses</th>
                    <th>Average</th>
                    <th>Grade</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $student): ?>
                    <tr>
                        <td>
                            <div class="student-info">
                                <strong><?= htmlspecialchars($student['name']) ?></strong>
                                <small class="text-muted"><?= htmlspecialchars($student['email']) ?></small>
                            </div>
                        </td>
                        <td><?= $student['course_count'] ?></td>
                        <td>
                            <?php if ($student['avg_grade'] !== null): ?>
                                <?= $student['avg_grade'] ?>%
                            <?php else: ?>
                                <span class="text-muted">No grades</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($student['avg_grade'] !== null): ?>
                                <span class="badge badge-<?= strtolower($student['letter_grade']) ?>">
                                    <?= $student['letter_grade'] ?>
                                </span>
                            <?php else: ?>
                                <span class="text-muted">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="/?route=report-card&id=<?= $student['id'] ?>" class="btn btn-sm btn-outline">View</a>
                            <a href="/?route=report-card-print&id=<?= $student['id'] ?>" class="btn btn-sm btn-outline" target="_blank">Print</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="/?route=report-cards&page=<?= $page - 1 ?>" class="btn btn-sm btn-outline">Previous</a>
            <?php endif; ?>
            <span class="page-info">Page <?= $page ?> of <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?>
                <a href="/?route=report-cards&page=<?= $page + 1 ?>" class="btn btn-sm btn-outline">Next</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php require VIEW_PATH . '/layouts/mobile-footer.php'; ?>
