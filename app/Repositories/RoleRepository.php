<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Database\DatabaseConnection;
use PDO;

class RoleRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = DatabaseConnection::getInstance()->getConnection();
    }

    public function findAll(): array
    {
        $stmt = $this->db->query('SELECT * FROM roles ORDER BY id');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findByName(string $name): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM roles WHERE name = ?');
        $stmt->execute([$name]);
        $role = $stmt->fetch(PDO::FETCH_ASSOC);
        return $role ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM roles WHERE id = ?');
        $stmt->execute([$id]);
        $role = $stmt->fetch(PDO::FETCH_ASSOC);
        return $role ?: null;
    }

    public function create(string $name, string $description = '', bool $isSystem = false): int
    {
        $stmt = $this->db->prepare('INSERT INTO roles (name, description, is_system) VALUES (?, ?, ?)');
        $stmt->execute([$name, $description, $isSystem ? 1 : 0]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name, string $description): bool
    {
        $stmt = $this->db->prepare('UPDATE roles SET name = ?, description = ? WHERE id = ? AND is_system = 0');
        return $stmt->execute([$name, $description, $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM roles WHERE id = ? AND is_system = 0');
        return $stmt->execute([$id]);
    }

    /**
     * Get all permissions for a role
     */
    public function getRolePermissions(int $roleId): array
    {
        $stmt = $this->db->prepare('
            SELECT p.*
            FROM permissions p
            INNER JOIN role_permissions rp ON p.id = rp.permission_id
            WHERE rp.role_id = ?
            ORDER BY p.category, p.name
        ');
        $stmt->execute([$roleId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get all permissions for a user (across all their roles)
     */
    public function getUserPermissions(int $userId): array
    {
        $stmt = $this->db->prepare('
            SELECT DISTINCT p.name, p.description, p.category
            FROM permissions p
            INNER JOIN role_permissions rp ON p.id = rp.permission_id
            INNER JOIN user_roles ur ON rp.role_id = ur.role_id
            WHERE ur.user_id = ?
            ORDER BY p.category, p.name
        ');
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Check if a user has a specific permission
     */
    public function userHasPermission(int $userId, string $permissionName): bool
    {
        $stmt = $this->db->prepare('
            SELECT COUNT(*)
            FROM permissions p
            INNER JOIN role_permissions rp ON p.id = rp.permission_id
            INNER JOIN user_roles ur ON rp.role_id = ur.role_id
            WHERE ur.user_id = ? AND p.name = ?
        ');
        $stmt->execute([$userId, $permissionName]);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Check if a user has any of the specified permissions
     */
    public function userHasAnyPermission(int $userId, array $permissionNames): bool
    {
        if (empty($permissionNames)) return false;
        
        $placeholders = implode(',', array_fill(0, count($permissionNames), '?'));
        $stmt = $this->db->prepare("
            SELECT COUNT(DISTINCT p.id)
            FROM permissions p
            INNER JOIN role_permissions rp ON p.id = rp.permission_id
            INNER JOIN user_roles ur ON rp.role_id = ur.role_id
            WHERE ur.user_id = ? AND p.name IN ($placeholders)
        ");
        $params = array_merge([$userId], $permissionNames);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Check if a user has all specified permissions
     */
    public function userHasAllPermissions(int $userId, array $permissionNames): bool
    {
        if (empty($permissionNames)) return true;
        
        $placeholders = implode(',', array_fill(0, count($permissionNames), '?'));
        $stmt = $this->db->prepare("
            SELECT COUNT(DISTINCT p.id)
            FROM permissions p
            INNER JOIN role_permissions rp ON p.id = rp.permission_id
            INNER JOIN user_roles ur ON rp.role_id = ur.role_id
            WHERE ur.user_id = ? AND p.name IN ($placeholders)
        ");
        $params = array_merge([$userId], $permissionNames);
        $stmt->execute($params);
        return $stmt->fetchColumn() === count($permissionNames);
    }

    /**
     * Get all permissions
     */
    public function getAllPermissions(): array
    {
        $stmt = $this->db->query('SELECT * FROM permissions ORDER BY category, name');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get permissions grouped by category
     */
    public function getPermissionsByCategory(): array
    {
        $permissions = $this->getAllPermissions();
        $grouped = [];
        foreach ($permissions as $permission) {
            $grouped[$permission['category']][] = $permission;
        }
        return $grouped;
    }

    /**
     * Set permissions for a role
     */
    public function setRolePermissions(int $roleId, array $permissionIds): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('DELETE FROM role_permissions WHERE role_id = ?');
            $stmt->execute([$roleId]);
            
            if (!empty($permissionIds)) {
                $stmt = $this->db->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)');
                foreach ($permissionIds as $permissionId) {
                    $stmt->execute([$roleId, (int) $permissionId]);
                }
            }
            
            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Assign a role to a user
     */
    public function assignRoleToUser(int $userId, int $roleId): bool
    {
        try {
            $stmt = $this->db->prepare('INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (?, ?)');
            return $stmt->execute([$userId, $roleId]);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Remove a role from a user
     */
    public function removeRoleFromUser(int $userId, int $roleId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM user_roles WHERE user_id = ? AND role_id = ?');
        return $stmt->execute([$userId, $roleId]);
    }

    /**
     * Set all roles for a user
     */
    public function setUserRoles(int $userId, array $roleIds): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('DELETE FROM user_roles WHERE user_id = ?');
            $stmt->execute([$userId]);
            
            if (!empty($roleIds)) {
                $stmt = $this->db->prepare('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)');
                foreach ($roleIds as $roleId) {
                    $stmt->execute([$userId, (int) $roleId]);
                }
            }
            
            $this->db->commit();
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Get all roles for a user
     */
    public function getUserRoles(int $userId): array
    {
        $stmt = $this->db->prepare('
            SELECT r.*
            FROM roles r
            INNER JOIN user_roles ur ON r.id = ur.role_id
            WHERE ur.user_id = ?
            ORDER BY r.name
        ');
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Initialize user_roles from existing role ENUM column
     * Run once during migration
     */
    public function migrateExistingRoles(): int
    {
        $count = 0;
        $stmt = $this->db->query('SELECT id, role FROM users');
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($users as $user) {
            $role = $this->findByName($user['role']);
            if ($role) {
                $this->assignRoleToUser((int) $user['id'], (int) $role['id']);
                $count++;
            }
        }
        
        return $count;
    }

    /**
     * Get role counts for dashboard stats
     */
    public function getRoleCounts(): array
    {
        $stmt = $this->db->query('
            SELECT r.name, COUNT(ur.user_id) as count
            FROM roles r
            LEFT JOIN user_roles ur ON r.id = ur.role_id
            GROUP BY r.id, r.name
            ORDER BY r.name
        ');
        $result = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        return $result;
    }

    /**
     * Get total permission count
     */
    public function getPermissionCount(): int
    {
        $stmt = $this->db->query('SELECT COUNT(*) FROM permissions');
        return (int) $stmt->fetchColumn();
    }
}
