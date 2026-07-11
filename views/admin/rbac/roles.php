<?php
/**
 * Roles List View
 */
$user = $_SESSION['user'] ?? [];
$pageTitle = 'Manage Roles';
?>

<?php require VIEW_PATH . '/layouts/theme-head.php'; ?>
<?php require VIEW_PATH . '/layouts/mobile-header.php'; ?>

<div class="page-content">
    <div class="page-header">
        <div>
            <h1 class="page-title">Roles & Permissions</h1>
            <p class="page-subtitle">Manage system roles and their permissions</p>
        </div>
        <a href="/?route=admin-rbac-role-create" class="btn btn-primary">
            <svg class="icon" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" fill="none"/></svg>
            Add Role
        </a>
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

    <div class="card-grid">
        <?php foreach ($roles as $role): ?>
            <div class="card <?= $role['is_system'] ? 'card-system' : '' ?>">
                <div class="card-header">
                    <h3 class="card-title">
                        <?= htmlspecialchars($role['name']) ?>
                        <?php if ($role['is_system']): ?>
                            <span class="badge badge-info">System</span>
                        <?php endif; ?>
                    </h3>
                </div>
                <div class="card-body">
                    <p class="text-muted"><?= htmlspecialchars($role['description'] ?? '') ?></p>
                    <div class="role-stats">
                        <span class="stat-item">
                            <svg class="icon" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z" fill="currentColor"/></svg>
                            <?= $role['permission_count'] ?> permissions
                        </span>
                        <span class="stat-item">
                            <svg class="icon" viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z" fill="currentColor"/></svg>
                            <?= $role['user_count'] ?> users
                        </span>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="/?route=admin-rbac-role-show&id=<?= $role['id'] ?>" class="btn btn-sm btn-outline">View</a>
                    <?php if (!$role['is_system']): ?>
                        <a href="/?route=admin-rbac-role-edit&id=<?= $role['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                        <form method="POST" action="/?route=admin-rbac-role-delete&id=<?= $role['id'] ?>" class="inline-form" onsubmit="return confirm('Delete this role? Users with this role will lose its permissions.')">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="section-actions">
        <a href="/?route=admin-rbac-permissions" class="btn btn-outline">View All Permissions</a>
        <a href="/?route=admin-rbac-users" class="btn btn-outline">Manage User Roles</a>
    </div>
</div>

<?php require VIEW_PATH . '/layouts/mobile-footer.php'; ?>
