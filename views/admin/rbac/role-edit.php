<?php
/**
 * Edit Role View
 */
$pageTitle = 'Edit Role: ' . htmlspecialchars($role['name']);
$backUrl = '/?route=admin-rbac-roles';
?>

<?php require VIEW_PATH . '/layouts/theme-head.php'; ?>
<?php require VIEW_PATH . '/layouts/mobile-header.php'; ?>

<div class="page-content">
    <div class="page-header">
        <nav class="breadcrumb">
            <a href="/?route=admin-rbac-roles">Roles</a>
            <span class="separator">/</span>
            <span class="current">Edit <?= htmlspecialchars($role['name']) ?></span>
        </nav>
        <h1 class="page-title">Edit Role</h1>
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

    <form method="POST" action="/?route=admin-rbac-role-update&id=<?= $role['id'] ?>" class="form-card">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

        <div class="form-group">
            <label for="name" class="form-label">Role Name *</label>
            <input type="text" id="name" name="name" class="form-input" required
                   value="<?= htmlspecialchars($role['name']) ?>"
                   pattern="[a-zA-Z0-9_]+" minlength="2" maxlength="50">
        </div>

        <div class="form-group">
            <label for="description" class="form-label">Description</label>
            <textarea id="description" name="description" class="form-input" rows="3"><?= htmlspecialchars($role['description'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label class="form-label">Permissions</label>
            <div class="permissions-grid">
                <?php foreach ($allPermissions as $category => $perms): ?>
                    <div class="permission-category">
                        <h3 class="category-title">
                            <?php
                            $allChecked = true;
                            foreach ($perms as $perm) {
                                if (!in_array($perm['id'], $rolePermissionIds)) {
                                    $allChecked = false;
                                    break;
                                }
                            }
                            ?>
                            <input type="checkbox" class="category-toggle" id="cat-<?= md5($category) ?>" <?= $allChecked ? 'checked' : '' ?>>
                            <label for="cat-<?= md5($category) ?>"><?= htmlspecialchars($category) ?></label>
                        </h3>
                        <div class="permission-list">
                            <?php foreach ($perms as $perm): ?>
                                <label class="permission-checkbox">
                                    <input type="checkbox" name="permissions[]" value="<?= $perm['id'] ?>"
                                           <?= in_array($perm['id'], $rolePermissionIds) ? 'checked' : '' ?>>
                                    <span class="permission-name"><?= htmlspecialchars($perm['name']) ?></span>
                                    <span class="permission-desc"><?= htmlspecialchars($perm['description']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-actions">
            <a href="/?route=admin-rbac-roles" class="btn btn-outline">Cancel</a>
            <button type="submit" class="btn btn-primary">Update Role</button>
        </div>
    </form>
</div>

<?php require VIEW_PATH . '/layouts/mobile-footer.php'; ?>

<script>
document.querySelectorAll('.category-toggle').forEach(toggle => {
    toggle.addEventListener('change', function() {
        const category = this.closest('.permission-category');
        category.querySelectorAll('input[name="permissions[]"]')
            .forEach(cb => cb.checked = this.checked);
    });
});
</script>
