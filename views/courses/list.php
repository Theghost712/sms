<?php $pageTitle = 'Courses'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <?php include VIEW_PATH . '/layouts/theme-head.php'; ?>
    <title>Courses - School Management</title>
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
                    <h2>Courses (<?php echo $data['total']; ?>)</h2>
                    <?php if (($_SESSION['user']['role'] ?? '') === 'Admin'): ?>
                        <a href="/?route=course-create" class="btn btn-primary" style="padding:0 var(--spacing-md);font-size:24px;">+</a>
                    <?php endif; ?>
                </div>

                <div class="course-list">
                    <?php foreach ($data['courses'] as $item): ?>
                        <div class="course-card">
                            <div class="course-code"><?php echo htmlspecialchars($item['course']->getCourseCode()); ?></div>
                            <div class="course-name"><?php echo htmlspecialchars($item['course']->getCourseName()); ?></div>
                            <div class="course-stats">
                                <span><?php echo $item['student_count']; ?> students</span>
                                <div>
                                    <?php if (in_array(($_SESSION['user']['role'] ?? ''), ['Admin', 'Teacher'], true)): ?>
                                        <a href="/?route=course-edit&id=<?php echo $item['course']->getId(); ?>" style="color:var(--primary);text-decoration:none;margin-right:var(--spacing-sm);">Edit</a>
                                    <?php endif; ?>
                                    <?php if (($_SESSION['user']['role'] ?? '') === 'Admin'): ?>
                                        <form method="POST" action="/?route=course-delete&id=<?php echo $item['course']->getId(); ?>" style="display:inline;" onsubmit="return confirm('Delete this course?')">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                                            <button type="submit" style="color:var(--danger);text-decoration:none;background:none;border:none;cursor:pointer;padding:0;">Delete</button>
                                        </form>
                                    <?php endif; ?>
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
