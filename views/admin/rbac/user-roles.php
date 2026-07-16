<?php
/**
 * User Roles Management View
 */
$pageTitle = 'Manage User Roles';
$backUrl = '/?route=admin-rbac-roles';
?>

<?php require VIEW_PATH . '/layouts/theme-head.php'; ?>
<?php require VIEW_PATH . '/layouts/mobile-header.php'; ?>

<div class="page-content">
    <div class="page-header">
        <nav class="breadcrumb">
            <a href="/?route=admin-rbac-roles">Roles & Permissions</a>
            <span class="separator">/</span>
            <span class="current">User Roles</span>
        </nav>
        <h1 class="page-title">Manage User Roles</h1>
        <p class="page-subtitle">Assign roles to users</p>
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
                    <th>User</th>
                    <th>Email</th>
                    <th>Legacy Role</th>
                    <th>RBAC Roles</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= htmlspecialchars($user['name']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><span class="badge badge-<?= strtolower($user['role']) ?>"><?= $user['role'] ?></span></td>
                        <td>
                            <?php if (!empty($user['rbac_roles'])): ?>
                                <?php foreach ($user['rbac_roles'] as $rbacRole): ?>
                                    <span class="badge badge-outline"><?= htmlspecialchars($rbacRole['name']) ?></span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="text-muted">No RBAC roles</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline edit-roles-btn"
                                    data-user-id="<?= $user['id'] ?>"
                                    data-user-name="<?= htmlspecialchars($user['name']) ?>"
                                    data-current-roles='<?= json_encode(array_column($user['rbac_roles'], 'id')) ?>'>
                                Edit Roles
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="/?route=admin-rbac-users&page=<?= $page - 1 ?>" class="btn btn-sm btn-outline">Previous</a>
            <?php endif; ?>
            <span class="page-info">Page <?= $page ?> of <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?>
                <a href="/?route=admin-rbac-users&page=<?= $page + 1 ?>" class="btn btn-sm btn-outline">Next</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Edit Roles Modal -->
<div id="rolesModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Edit Roles for <span id="modalUserName"></span></h2>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <form method="POST" id="rolesForm">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <div class="modal-body">
                <div class="form-group">
                    <?php foreach ($allRoles as $role): ?>
                        <label class="permission-checkbox">
                            <input type="checkbox" name="roles[]" value="<?= $role['id'] ?>" class="role-checkbox">
                            <span class="permission-name"><?= htmlspecialchars($role['name']) ?></span>
                            <span class="permission-desc"><?= htmlspecialchars($role['description'] ?? '') ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Roles</button>
            </div>
        </form>
    </div>
</div>

<?php require VIEW_PATH . '/layouts/mobile-footer.php'; ?>

<script>
const modal = document.getElementById('rolesModal');
const form = document.getElementById('rolesForm');

document.querySelectorAll('.edit-roles-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const userId = this.dataset.userId;
        const userName = this.dataset.userName;
        const currentRoles = JSON.parse(this.dataset.currentRoles || '[]');
        
        document.getElementById('modalUserName').textContent = userName;
        form.action = '/?route=admin-rbac-update-user-roles&id=' + userId;
        
        document.querySelectorAll('.role-checkbox').forEach(cb => {
            cb.checked = currentRoles.includes(parseInt(cb.value));
        });
        
        modal.style.display = 'flex';
    });
});

function closeModal() {
    modal.style.display = 'none';
}

modal.addEventListener('click', function(e) {
    if (e.target === modal) closeModal();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && modal.style.display === 'flex') closeModal();
});
</script>
