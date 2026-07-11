<?php $pageTitle = 'Courses'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#4A90E2">
    <title>Courses - School Management</title>
    <link rel="stylesheet" href="/assets/css/mobile-first.css">
    <link rel="stylesheet" href="/assets/css/responsive-components.css">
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
                    <h2>Courses</h2>
                    <a href="/?route=course-create" class="btn btn-primary" style="padding:0 var(--spacing-md);font-size:24px;">+</a>
                </div>

                <div class="course-list">
                    <?php foreach ($data['courses'] as $item): ?>
                        <div class="course-card">
                            <div class="course-code"><?php echo htmlspecialchars($item['course']->getCourseCode()); ?></div>
                            <div class="course-name"><?php echo htmlspecialchars($item['course']->getCourseName()); ?></div>
                            <div class="course-stats">
                                <span><?php echo $item['student_count']; ?> students</span>
                                <div>
                                    <a href="/?route=course-edit&id=<?php echo $item['course']->getId(); ?>" style="color:var(--primary);text-decoration:none;margin-right:var(--spacing-sm);">Edit</a>
                                    <a href="/?route=course-delete&id=<?php echo $item['course']->getId(); ?>" style="color:var(--danger);text-decoration:none;" onclick="return confirm('Delete this course?')">Delete</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($data['pages'] > 1): ?>
                <div style="display:flex;justify-content:center;gap:var(--spacing-sm);margin-top:var(--spacing-md);">
                    <?php for ($i = 1; $i <= $data['pages']; $i++): ?>
                        <a href="/?route=courses&page=<?php echo $i; ?>" class="btn <?php echo $i === $data['current_page'] ? 'btn-primary' : 'btn-secondary'; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>

        <?php include VIEW_PATH . '/layouts/sidebar.php'; ?>
        <?php include VIEW_PATH . '/layouts/mobile-footer.php'; ?>
