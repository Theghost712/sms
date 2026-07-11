<?php $pageTitle = 'Students'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Students - School Management</title>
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
                    <h2>Students</h2>
                    <a href="/?route=student-create" class="btn btn-primary" style="padding:0 var(--spacing-md);font-size:24px;">+</a>
                </div>

                <div class="table-responsive">
                    <table class="mobile-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($student->getName()); ?></td>
                                    <td><?php echo htmlspecialchars($student->getEmail()); ?></td>
                                    <td>
                                        <a href="/?route=student-edit&id=<?php echo $student->getId(); ?>" style="color:var(--primary);text-decoration:none;margin-right:var(--spacing-sm);">Edit</a>
                                        <a href="/?route=student-delete&id=<?php echo $student->getId(); ?>" style="color:var(--danger);text-decoration:none;" onclick="return confirm('Delete this student?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
        <?php include VIEW_PATH . '/layouts/sidebar.php'; ?>
        <?php include VIEW_PATH . '/layouts/mobile-footer.php'; ?>
