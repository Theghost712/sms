<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\SessionManager;
use App\Utils\SessionFingerprint;
use App\Repositories\RoleRepository;

class AuthMiddleware
{
    private SessionManager $session;
    private ?RoleRepository $roleRepo = null;

    public function __construct()
    {
        $this->session = new SessionManager();
    }

    private function getRoleRepo(): RoleRepository
    {
        if ($this->roleRepo === null) {
            $this->roleRepo = new RoleRepository();
        }
        return $this->roleRepo;
    }

    public function requireAuth(): void
    {
        if (!$this->session->isLoggedIn()) {
            header('Location: /?route=login');
            exit;
        }

        if ($this->session->isExpired()) {
            $this->session->destroy();
            header('Location: /?route=login');
            exit;
        }

        if ($this->session->isIdle()) {
            $this->session->destroy();
            header('Location: /?route=login');
            exit;
        }

        if (!SessionFingerprint::verify()) {
            $this->session->destroy();
            header('Location: /?route=login');
            exit;
        }

        $this->session->updateActivity();
    }

    public function requireRole(string ...$roles): void
    {
        $this->requireAuth();

        $user = $this->session->getUser();
        if (!$user || !in_array($user['role'], $roles, true)) {
            $this->session->setFlash('error', 'You do not have permission to access this page.');
            header('Location: /?route=dashboard');
            exit;
        }
    }

    /**
     * Require a specific permission for the current user
     */
    public function requirePermission(string $permission): void
    {
        $this->requireAuth();

        $user = $this->session->getUser();
        if (!$user) {
            $this->session->setFlash('error', 'Authentication required.');
            header('Location: /?route=login');
            exit;
        }

        $roleRepo = $this->getRoleRepo();
        if (!$roleRepo->userHasPermission((int) $user['id'], $permission)) {
            $this->session->setFlash('error', 'You do not have permission to access this page.');
            header('Location: /?route=dashboard');
            exit;
        }
    }

    /**
     * Require any of the specified permissions
     */
    public function requireAnyPermission(string ...$permissions): void
    {
        $this->requireAuth();

        $user = $this->session->getUser();
        if (!$user) {
            $this->session->setFlash('error', 'Authentication required.');
            header('Location: /?route=login');
            exit;
        }

        $roleRepo = $this->getRoleRepo();
        if (!$roleRepo->userHasAnyPermission((int) $user['id'], $permissions)) {
            $this->session->setFlash('error', 'You do not have permission to access this page.');
            header('Location: /?route=dashboard');
            exit;
        }
    }

    /**
     * Require all of the specified permissions
     */
    public function requireAllPermissions(string ...$permissions): void
    {
        $this->requireAuth();

        $user = $this->session->getUser();
        if (!$user) {
            $this->session->setFlash('error', 'Authentication required.');
            header('Location: /?route=login');
            exit;
        }

        $roleRepo = $this->getRoleRepo();
        if (!$roleRepo->userHasAllPermissions((int) $user['id'], $permissions)) {
            $this->session->setFlash('error', 'You do not have permission to access this page.');
            header('Location: /?route=dashboard');
            exit;
        }
    }

    /**
     * Check if current user has a permission (non-blocking, for views)
     */
    public function hasPermission(string $permission): bool
    {
        $user = $this->session->getUser();
        if (!$user) return false;

        $roleRepo = $this->getRoleRepo();
        return $roleRepo->userHasPermission((int) $user['id'], $permission);
    }

    /**
     * Check if current user has any of the permissions (non-blocking, for views)
     */
    public function hasAnyPermission(string ...$permissions): bool
    {
        $user = $this->session->getUser();
        if (!$user) return false;

        $roleRepo = $this->getRoleRepo();
        return $roleRepo->userHasAnyPermission((int) $user['id'], $permissions);
    }

    /**
     * Get all permissions for the current user (cached in session)
     */
    public function getUserPermissions(): array
    {
        $user = $this->session->getUser();
        if (!$user) return [];

        $cacheKey = 'user_permissions_' . $user['id'];
        $cached = $_SESSION[$cacheKey] ?? null;

        if ($cached && $cached['expires'] > time()) {
            return $cached['permissions'];
        }

        $roleRepo = $this->getRoleRepo();
        $permissions = $roleRepo->getUserPermissions((int) $user['id']);

        $_SESSION[$cacheKey] = [
            'permissions' => $permissions,
            'expires' => time() + 300 // Cache for 5 minutes
        ];

        return $permissions;
    }

    /**
     * Clear permission cache (call after role/permission changes)
     */
    public function clearPermissionCache(?int $userId = null): void
    {
        if ($userId !== null) {
            unset($_SESSION['user_permissions_' . $userId]);
        } else {
            $user = $this->session->getUser();
            if ($user) {
                unset($_SESSION['user_permissions_' . $user['id']]);
            }
        }
    }

    public function requireAdmin(): void
    {
        $this->requireRole('Admin');
    }

    public function requireAdminOrTeacher(): void
    {
        $this->requireRole('Admin', 'Teacher');
    }

    public function getIdleTimeRemaining(): int
    {
        return $this->session->getIdleTimeRemaining();
    }
}
