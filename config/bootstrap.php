<?php
/**
 * Application Bootstrap
 * Initializes autoloading, session, and environment
 */

declare(strict_types=1);

// Define base path
define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('VIEW_PATH', BASE_PATH . '/views');
define('ASSET_PATH', BASE_PATH . '/assets');
define('CONFIG_PATH', BASE_PATH . '/config');

// Load environment variables from .env file
$envFile = BASE_PATH . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) continue;
        if (!str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (!array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
            putenv("{$key}={$value}");
        }
    }
}

// Load constants
require_once CONFIG_PATH . '/constants.php';

// Autoloader registration
spl_autoload_register(function (string $className): void {
    $prefix = 'App\\';
    $baseDir = APP_PATH . '/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $className, $len) !== 0) {
        return;
    }
    
    $relativeClass = substr($className, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    
    if (file_exists($file)) {
        require_once $file;
    }
});

// Security headers — must run BEFORE session_start() which sends Set-Cookie
\App\Middleware\SecurityHeadersMiddleware::send();

// Initialize session securely
// SameSite=Lax (NOT Strict) — Strict causes browsers to DROP the session cookie
// during POST→redirect→GET cycles, especially behind Cloudflare proxies.
// Lax still blocks cross-site POST (CSRF protection) while allowing same-site redirects.
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_secure'   => isset($_SERVER['HTTPS']),
        'cookie_httponly'  => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode'  => true,
        'cookie_lifetime'  => 86400,
        'gc_maxlifetime'   => 86400,
        'sid_length'       => 48,
        'sid_bits_per_character' => 6,
    ]);
}

// Ensure session has an ID (strict mode rejects uninitialized IDs)
if (empty(session_id())) {
    session_regenerate_id(true);
}

// CSRF Token Lifecycle — single source of truth
// Only generate if: (a) not set yet, OR (b) set but empty (corrupted)
if (!isset($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    error_log("[CSRF] Token initialized: " . substr($_SESSION['csrf_token'], 0, 8) . "... session=" . session_id());
}

// Set timezone
date_default_timezone_set('UTC');

// Error handling based on environment
if (defined('APP_ENV') && APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// Custom error handler
set_error_handler(function ($severity, $message, $file, $line) {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new \ErrorException($message, 0, $severity, $file, $line);
});

/**
 * Global permission check helper for views
 * Usage: <?php if (has_permission('students.create')): ?>
 */
function has_permission(string $permission): bool
{
    $session = new \App\Utils\SessionManager();
    return $session->hasPermission($permission);
}

/**
 * Global role check helper for views (backward compatible)
 * Usage: <?php if (has_role('Admin')): ?>
 */
function has_role(string $role): bool
{
    $session = new \App\Utils\SessionManager();
    return $session->hasRole($role);
}

/**
 * Check if user has any of the specified permissions
 */
function has_any_permission(string ...$permissions): bool
{
    $session = new \App\Utils\SessionManager();
    return $session->hasAnyPermission(...$permissions);
}

/**
 * Get current user data
 */
function current_user(): ?array
{
    $session = new \App\Utils\SessionManager();
    return $session->getUser();
}

/**
 * Cache-busting asset URL helper
 * Appends file modification time as query string so browsers fetch fresh copies.
 *
 * Usage in views:
 *   <link rel="stylesheet" href="<?= asset('/assets/css/mobile-first.css') ?>">
 *   <script src="<?= asset('/assets/js/app.js') ?>"></script>
 *
 * Output example:
 *   /assets/css/mobile-first.css?v=1720800000
 */
function asset(string $path): string
{
    $fullPath = BASE_PATH . $path;
    if (file_exists($fullPath)) {
        return $path . '?v=' . filemtime($fullPath);
    }
    return $path;
}
