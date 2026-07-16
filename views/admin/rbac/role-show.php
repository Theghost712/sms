<?php
/**
 * Role Detail View
 */
$pageTitle = 'Role: ' . htmlspecialchars($role['name']);
$backUrl = '/?route=admin-rbac-roles';
?>

<?php require VIEW_PATH . '/layouts/theme-head.php'; ?>
<?php require VIEW_PATH . '/layouts/mobile-header.php'; ?>

<div class="page-content">
    <div class="page-header">
        <div>
            <nav class="breadcrumb">
                <a href="/?route=admin-rbac-roles">Roles</a>
                <span class="separator">/</span>
                <span class="current"><?= htmlspecialchars($role['name']) ?></span>
            </nav>
            <h1 class="page-title"><?= htmlspecialchars($role['name']) ?></h1>
            <p class="page-subtitle"><?= htmlspecialchars($role['description'] ?? '') ?></p>
        </div>
        <div class="header-actions">
            <?php if (!$role['is_system']): ?>
                <a href="/?route=admin-rbac-role-edit&id=<?= $role['id'] ?>" class="btn btn-primary">Edit Role</a>
            <?php endif; ?>
            <span class="badge badge-info"><?= $userCount ?> users</span>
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

    <div class="permissions-grid">
        <?php foreach ($allPermissions as $category => $perms): ?>
            <div class="permission-category">
                <h3 class="category-title"><?= htmlspecialchars($category) ?></h3>
                <div class="permission-list">
                    <?php foreach ($perms as $perm): ?>
                        <div class="permission-item <?= in_array($perm['id'], $rolePermissionIds) ? 'permission-granted' : 'permission-denied' ?>">
                            <span class="permission-icon">
                                <?php if (in_array($perm['id'], $rolePermissionIds)): ?>
                                    <svg class="icon text-success" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" fill="currentColor"/></svg>
                                <?php else: ?>
                                    <svg class="icon text-muted" viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z" fill="currentColor"/></svg>
                                <?php endif; ?>
                            </span>
                            <div class="permission-details">
                                <span class="permission-name"><?= htmlspecialchars($perm['name']) ?></span>
                                <span class="permission-desc"><?= htmlspecialchars($perm['description']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require VIEW_PATH . '/layouts/mobile-footer.php'; ?>
