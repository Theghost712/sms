<?php
/**
 * Session Manager
 * Handles user sessions and flash messages
 */

declare(strict_types=1);

namespace App\Utils;

class SessionManager
{
    /**
     * Set session value
     */
    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    /**
     * Get session value
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Check if session key exists
     */
    public function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    /**
     * Remove session key
     */
    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Set flash message (one-time session message)
     */
    public function setFlash(string $type, string $message): void
    {
        $_SESSION['flash_messages'][$type][] = $message;
    }

    /**
     * Get and clear flash messages
     */
    public function getFlash(string $type = null): array
    {
        $flash = $_SESSION['flash_messages'] ?? [];
        
        if ($type !== null) {
            $messages = $flash[$type] ?? [];
            unset($_SESSION['flash_messages'][$type]);
            return $messages;
        }
        
        unset($_SESSION['flash_messages']);
        return $flash;
    }

    /**
     * Set logged in user data
     */
    public function setUser(array $user): void
    {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role']
        ];
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
    }

    /**
     * Get current user data
     */
    public function getUser(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /**
     * Check if user is logged in
     */
    public function isLoggedIn(): bool
    {
        return $_SESSION['logged_in'] ?? false;
    }

    /**
     * Check if user has specific role
     */
    public function hasRole(string $role): bool
    {
        return ($_SESSION['user']['role'] ?? '') === $role;
    }

    /**
     * Check if user has a specific permission (uses cached permissions)
     */
    public function hasPermission(string $permission): bool
    {
        $user = $this->getUser();
        if (!$user) return false;

        $cacheKey = 'user_permissions_' . $user['id'];
        $cached = $_SESSION[$cacheKey] ?? null;

        if ($cached && $cached['expires'] > time()) {
            foreach ($cached['permissions'] as $p) {
                if ($p['name'] === $permission) return true;
            }
            return false;
        }

        // Fallback: load from DB
        $roleRepo = new \App\Repositories\RoleRepository();
        return $roleRepo->userHasPermission((int) $user['id'], $permission);
    }

    /**
     * Check if user has any of the specified permissions
     */
    public function hasAnyPermission(string ...$permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) return true;
        }
        return false;
    }

    /**
     * Get all permission names for the current user
     */
    public function getPermissionNames(): array
    {
        $user = $this->getUser();
        if (!$user) return [];

        $cacheKey = 'user_permissions_' . $user['id'];
        $cached = $_SESSION[$cacheKey] ?? null;

        if ($cached && $cached['expires'] > time()) {
            return array_column($cached['permissions'], 'name');
        }

        return [];
    }

    /**
     * Check if session is expired (absolute timeout - 8 hours)
     */
    public function isExpired(): bool
    {
        if (!isset($_SESSION['login_time'])) {
            return true;
        }
        
        return (time() - $_SESSION['login_time']) > SESSION_LIFETIME;
    }

    /**
     * Check if session is idle (no activity for 30 minutes)
     */
    public function isIdle(): bool
    {
        if (!isset($_SESSION['last_activity'])) {
            return true;
        }
        
        return (time() - $_SESSION['last_activity']) > IDLE_TIMEOUT;
    }

    /**
     * Update last activity timestamp
     */
    public function updateActivity(): void
    {
        $_SESSION['last_activity'] = time();
    }

    /**
     * Get seconds until idle timeout
     */
    public function getIdleTimeRemaining(): int
    {
        if (!isset($_SESSION['last_activity'])) {
            return 0;
        }
        
        $elapsed = time() - $_SESSION['last_activity'];
        return max(0, IDLE_TIMEOUT - $elapsed);
    }

    /**
     * Destroy session (logout)
     */
    public function destroy(): void
    {
        $_SESSION = [];
        
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        
        session_destroy();
    }

    /**
     * Regenerate session ID (prevent session fixation)
     */
    public function regenerate(): void
    {
        session_regenerate_id(true);
    }
}
