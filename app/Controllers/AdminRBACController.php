<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\RoleRepository;
use App\Utils\SecurityUtils;
use App\Utils\ActivityLogger;

class AdminRBACController
{
    private RoleRepository $roleRepo;

    public function __construct()
    {
        $this->roleRepo = new RoleRepository();
    }

    /**
     * List all roles with permission counts
     */
    public function roles(): void
    {
        $roles = $this->roleRepo->findAll();
        
        // Get permission count for each role
        foreach ($roles as &$role) {
            $permissions = $this->roleRepo->getRolePermissions((int) $role['id']);
            $role['permission_count'] = count($permissions);
            $role['user_count'] = $this->getRoleUserCount((int) $role['id']);
        }
        unset($role);

        require VIEW_PATH . '/admin/rbac/roles.php';
    }

    /**
     * Show role details and permissions
     */
    public function showRole(int $id): void
    {
        $role = $this->roleRepo->findById($id);
        if (!$role) {
            $session = new \App\Utils\SessionManager();
            $session->setFlash('error', 'Role not found.');
            header('Location: /?route=admin-rbac-roles');
            exit;
        }

        $allPermissions = $this->roleRepo->getPermissionsByCategory();
        $rolePermissions = $this->roleRepo->getRolePermissions($id);
        $rolePermissionIds = array_column($rolePermissions, 'id');
        $userCount = $this->getRoleUserCount($id);

        require VIEW_PATH . '/admin/rbac/role-show.php';
    }

    /**
     * Create new role form
     */
    public function createRole(): void
    {
        $allPermissions = $this->roleRepo->getPermissionsByCategory();
        require VIEW_PATH . '/admin/rbac/role-create.php';
    }

    /**
     * Store new role
     */
    public function storeRole(): void
    {
        $session = new \App\Utils\SessionManager();
        $security = new SecurityUtils();

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $permissionIds = $_POST['permissions'] ?? [];

        // Validate
        if (empty($name)) {
            $session->setFlash('error', 'Role name is required.');
            header('Location: /?route=admin-rbac-role-create');
            exit;
        }

        if (strlen($name) < 2 || strlen($name) > 50) {
            $session->setFlash('error', 'Role name must be 2-50 characters.');
            header('Location: /?route=admin-rbac-role-create');
            exit;
        }

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) {
            $session->setFlash('error', 'Role name must contain only letters, numbers, and underscores.');
            header('Location: /?route=admin-rbac-role-create');
            exit;
        }

        // Check duplicate
        if ($this->roleRepo->findByName($name)) {
            $session->setFlash('error', 'A role with this name already exists.');
            header('Location: /?route=admin-rbac-role-create');
            exit;
        }

        try {
            $roleId = $this->roleRepo->create($name, $description);
            
            if (!empty($permissionIds)) {
                $this->roleRepo->setRolePermissions($roleId, array_map('intval', $permissionIds));
            }

            ActivityLogger::log('role_create', "Created role: {$name}");
            $session->setFlash('success', 'Role created successfully.');
        } catch (\Exception $e) {
            $session->setFlash('error', 'Failed to create role: ' . $e->getMessage());
        }

        header('Location: /?route=admin-rbac-roles');
        exit;
    }

    /**
     * Edit role form
     */
    public function editRole(int $id): void
    {
        $role = $this->roleRepo->findById($id);
        if (!$role) {
            $session = new \App\Utils\SessionManager();
            $session->setFlash('error', 'Role not found.');
            header('Location: /?route=admin-rbac-roles');
            exit;
        }

        if ($role['is_system']) {
            $session = new \App\Utils\SessionManager();
            $session->setFlash('error', 'System roles cannot be edited.');
            header('Location: /?route=admin-rbac-roles');
            exit;
        }

        $allPermissions = $this->roleRepo->getPermissionsByCategory();
        $rolePermissions = $this->roleRepo->getRolePermissions($id);
        $rolePermissionIds = array_column($rolePermissions, 'id');

        require VIEW_PATH . '/admin/rbac/role-edit.php';
    }

    /**
     * Update role
     */
    public function updateRole(int $id): void
    {
        $session = new \App\Utils\SessionManager();

        $role = $this->roleRepo->findById($id);
        if (!$role) {
            $session->setFlash('error', 'Role not found.');
            header('Location: /?route=admin-rbac-roles');
            exit;
        }

        if ($role['is_system']) {
            $session->setFlash('error', 'System roles cannot be edited.');
            header('Location: /?route=admin-rbac-roles');
            exit;
        }

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $permissionIds = $_POST['permissions'] ?? [];

        if (empty($name)) {
            $session->setFlash('error', 'Role name is required.');
            header("Location: /?route=admin-rbac-role-edit&id={$id}");
            exit;
        }

        try {
            $this->roleRepo->update($id, $name, $description);
            $this->roleRepo->setRolePermissions($id, array_map('intval', $permissionIds));

            // Clear permission cache for all users with this role
            $this->clearCacheForRole($id);

            ActivityLogger::log('role_update', "Updated role: {$name}");
            $session->setFlash('success', 'Role updated successfully.');
        } catch (\Exception $e) {
            $session->setFlash('error', 'Failed to update role: ' . $e->getMessage());
        }

        header('Location: /?route=admin-rbac-roles');
        exit;
    }

    /**
     * Delete role
     */
    public function deleteRole(int $id): void
    {
        $session = new \App\Utils\SessionManager();

        $role = $this->roleRepo->findById($id);
        if (!$role) {
            $session->setFlash('error', 'Role not found.');
            header('Location: /?route=admin-rbac-roles');
            exit;
        }

        if ($role['is_system']) {
            $session->setFlash('error', 'System roles cannot be deleted.');
            header('Location: /?route=admin-rbac-roles');
            exit;
        }

        try {
            $this->roleRepo->delete($id);
            ActivityLogger::log('role_delete', "Deleted role: {$role['name']}");
            $session->setFlash('success', 'Role deleted successfully.');
        } catch (\Exception $e) {
            $session->setFlash('error', 'Failed to delete role: ' . $e->getMessage());
        }

        header('Location: /?route=admin-rbac-roles');
        exit;
    }

    /**
     * Permissions overview
     */
    public function permissions(): void
    {
        $permissionsByCategory = $this->roleRepo->getPermissionsByCategory();
        $roles = $this->roleRepo->findAll();

        // Build a matrix of role -> permissions
        $rolePermissions = [];
        foreach ($roles as $role) {
            $perms = $this->roleRepo->getRolePermissions((int) $role['id']);
            $rolePermissions[$role['id']] = array_column($perms, 'id');
        }

        require VIEW_PATH . '/admin/rbac/permissions.php';
    }

    /**
     * User role assignment page
     */
    public function userRoles(): void
    {
        // Get all users with pagination
        $page = (int) ($_GET['page'] ?? 1);
        $perPage = 20;
        $offset = ($page - 1) * $perPage;
        
        $db = \App\Database\DatabaseConnection::getInstance()->getConnection();
        $totalStmt = $db->query('SELECT COUNT(*) FROM users');
        $total = (int) $totalStmt->fetchColumn();
        $totalPages = (int) ceil($total / $perPage);
        
        $stmt = $db->prepare('SELECT id, name, email, role FROM users ORDER BY id LIMIT ? OFFSET ?');
        $stmt->execute([$perPage, $offset]);
        $users = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        
        // Decrypt names
        $security = new SecurityUtils();
        foreach ($users as &$user) {
            if (!empty($user['name'])) {
                try {
                    $user['name'] = $security->decrypt($user['name']);
                } catch (\Exception $e) {
                    $user['name'] = 'Encrypted';
                }
            }
            $user['rbac_roles'] = $this->roleRepo->getUserRoles((int) $user['id']);
        }
        unset($user);

        $allRoles = $this->roleRepo->findAll();

        require VIEW_PATH . '/admin/rbac/user-roles.php';
    }

    /**
     * Update user roles
     */
    public function updateUserRoles(int $userId): void
    {
        $session = new \App\Utils\SessionManager();
        $roleIds = $_POST['roles'] ?? [];

        try {
            $this->roleRepo->setUserRoles($userId, array_map('intval', $roleIds));
            
            // Clear permission cache for this user
            $authMiddleware = new \App\Middleware\AuthMiddleware();
            $authMiddleware->clearPermissionCache($userId);

            ActivityLogger::log('user_roles_update', "Updated roles for user ID: {$userId}");
            $session->setFlash('success', 'User roles updated successfully.');
        } catch (\Exception $e) {
            $session->setFlash('error', 'Failed to update user roles: ' . $e->getMessage());
        }

        header('Location: /?route=admin-rbac-users');
        exit;
    }

    /**
     * Get user count for a role
     */
    private function getRoleUserCount(int $roleId): int
    {
        $db = \App\Database\DatabaseConnection::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT COUNT(*) FROM user_roles WHERE role_id = ?');
        $stmt->execute([$roleId]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Clear permission cache for all users with a specific role
     */
    private function clearCacheForRole(int $roleId): void
    {
        $db = \App\Database\DatabaseConnection::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT user_id FROM user_roles WHERE role_id = ?');
        $stmt->execute([$roleId]);
        $userIds = $stmt->fetchAll(\PDO::FETCH_COLUMN);

        $authMiddleware = new \App\Middleware\AuthMiddleware();
        foreach ($userIds as $userId) {
            $authMiddleware->clearPermissionCache((int) $userId);
        }
    }
}
