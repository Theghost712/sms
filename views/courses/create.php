<?php $pageTitle = 'Create Course';
$backUrl = '/?route=courses'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <?php include VIEW_PATH . '/layouts/theme-head.php'; ?>
    <title>Create Course - School Management</title>
</head>
<body class="safe-area-inset">
    <div class="app-container">
        <?php include VIEW_PATH . '/layouts/mobile-header.php'; ?>
        <main class="app-main">
            <div class="content-wrapper">
                <h2 style="margin-bottom:var(--spacing-md);">Create Course</h2>

                <?php if (!empty($flashMessages['error'])): ?>
                    <div class="toast show" style="position:static;margin-bottom:var(--spacing-sm);opacity:1;border-radius:var(--border-radius);background:var(--danger);"><?php echo htmlspecialchars($flashMessages['error'][0]); ?></div>
                <?php endif; ?>

                <form method="POST" action="/?route=course-create" class="mobile-form">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                    <div class="form-group">
                        <label class="form-label" for="course_name">Course Name</label>
                        <input type="text" id="course_name" name="course_name" class="form-input" placeholder="e.g. Mathematics 101" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="course_code">Course Code</label>
                        <input type="text" id="course_code" name="course_code" class="form-input" placeholder="e.g. MATH101" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-full">Create Course</button>
                    <a href="/?route=courses" class="btn btn-secondary btn-full" style="text-align:center;">Cancel</a>
                </form>
            </div>
        </main>
        <?php include VIEW_PATH . '/layouts/sidebar.php'; ?>
        <?php include VIEW_PATH . '/layouts/mobile-footer.php'; ?>
