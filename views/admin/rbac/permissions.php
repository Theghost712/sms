<?php
/**
 * Permissions Matrix View
 */
$pageTitle = 'Permissions Matrix';
$backUrl = '/?route=admin-rbac-roles';
?>

<?php require VIEW_PATH . '/layouts/theme-head.php'; ?>
<?php require VIEW_PATH . '/layouts/mobile-header.php'; ?>

<div class="page-content">
    <div class="page-header">
        <nav class="breadcrumb">
            <a href="/?route=admin-rbac-roles">Roles & Permissions</a>
            <span class="separator">/</span>
            <span class="current">Permissions</span>
        </nav>
        <h1 class="page-title">Permissions Matrix</h1>
        <p class="page-subtitle">Overview of all permissions across roles</p>
    </div>

    <div class="table-responsive">
        <table class="table permissions-table">
            <thead>
                <tr>
                    <th>Permission</th>
                    <?php foreach ($roles as $role): ?>
                        <th class="text-center"><?= htmlspecialchars($role['name']) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($permissionsByCategory as $category => $perms): ?>
                    <tr class="category-row">
                        <td colspan="<?= count($roles) + 1 ?>" class="category-header">
                            <?= htmlspecialchars($category) ?>
                        </td>
                    </tr>
                    <?php foreach ($perms as $perm): ?>
                        <tr>
                            <td>
                                <div class="permission-info">
                                    <span class="permission-name"><?= htmlspecialchars($perm['name']) ?></span>
                                    <span class="permission-desc"><?= htmlspecialchars($perm['description']) ?></span>
                                </div>
                            </td>
                            <?php foreach ($roles as $role): ?>
                                <td class="text-center">
                                    <?php if (in_array($perm['id'], $rolePermissions[$role['id']] ?? [])): ?>
                                        <svg class="icon text-success" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" fill="currentColor"/></svg>
                                    <?php else: ?>
                                        <svg class="icon text-muted" viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z" fill="currentColor"/></svg>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="section-actions">
        <a href="/?route=admin-rbac-roles" class="btn btn-outline">Back to Roles</a>
    </div>
</div>

<?php require VIEW_PATH . '/layouts/mobile-footer.php'; ?>
