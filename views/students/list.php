<?php $pageTitle = 'Students'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <?php include VIEW_PATH . '/layouts/theme-head.php'; ?>
    <title>Students - School Management</title>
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
                    <h2>Students (<?php echo $data['total']; ?>)</h2>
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
                            <?php foreach ($data['users'] as $student): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($student->getName()); ?></td>
                                    <td><?php echo htmlspecialchars($student->getEmail()); ?></td>
                                    <td>
                                        <a href="/?route=student-edit&id=<?php echo $student->getId(); ?>" style="color:var(--primary);text-decoration:none;margin-right:var(--spacing-sm);">Edit</a>
                                        <form method="POST" action="/?route=student-delete&id=<?php echo $student->getId(); ?>" style="display:inline;" onsubmit="return confirm('Delete this student?')">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                                            <button type="submit" style="color:var(--danger);text-decoration:none;background:none;border:none;cursor:pointer;padding:0;">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($data['pages'] > 1): ?>
                <div style="display:flex;justify-content:center;gap:var(--spacing-sm);margin-top:var(--spacing-md);">
                    <?php for ($i = 1; $i <= $data['pages']; $i++): ?>
                        <a href="/?route=students&page=<?php echo $i; ?>" class="btn <?php echo $i === $data['current_page'] ? 'btn-primary' : 'btn-secondary'; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
        <?php include VIEW_PATH . '/layouts/sidebar.php'; ?>
        <?php include VIEW_PATH . '/layouts/mobile-footer.php'; ?>
