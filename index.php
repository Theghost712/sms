<?php
/**
 * School Management System - Front Controller
 * Mobile-First Responsive Application
 */

declare(strict_types=1);

// Load bootstrap
require_once __DIR__ . '/config/bootstrap.php';

use App\Utils\SecurityUtils;
use App\Utils\SessionManager;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\CourseController;
use App\Controllers\StudentController;
use App\Controllers\EnrollmentController;

try {
    // Initialize core services
    $security = new SecurityUtils();
    $session = new SessionManager();
    
    // Parse route
    $route = $_GET['route'] ?? 'login';
    
    // Route handling
    switch ($route) {
        case 'login':
            $controller = new AuthController($security);
            $controller->login();
            break;
            
        case 'register':
            $controller = new AuthController($security);
            $controller->register();
            break;
            
        case 'logout':
            $controller = new AuthController($security);
            $controller->logout();
            break;
            
        case 'dashboard':
            if (!$session->isLoggedIn()) {
                header('Location: /?route=login');
                exit;
            }
            $controller = new DashboardController($security);
            $controller->index();
            break;
            
        case 'courses':
            if (!$session->isLoggedIn()) {
                header('Location: /?route=login');
                exit;
            }
            // Course controller to be implemented
            require_once VIEW_PATH . '/courses/list.php';
            break;
            
        case 'students':
            if (!$session->isLoggedIn()) {
                header('Location: /?route=login');
                exit;
            }
            // Student controller to be implemented
            require_once VIEW_PATH . '/students/list.php';
            break;
            
        default:
            header('Location: /?route=login');
            exit;
    }
    
} catch (Exception $e) {
    error_log('Application error: ' . $e->getMessage());
    
    if (defined('APP_DEBUG') && APP_DEBUG) {
        echo "Error: " . htmlspecialchars($e->getMessage());
    } else {
        echo "An error occurred. Please try again later.";
    }
}
