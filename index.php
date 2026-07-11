<?php
/**
 * School Management System - Front Controller
 */

declare(strict_types=1);

require_once __DIR__ . '/config/bootstrap.php';

use App\Utils\SecurityUtils;
use App\Utils\SessionManager;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\CourseController;
use App\Controllers\StudentController;
use App\Controllers\EnrollmentController;
use App\Controllers\ProfileController;
use App\Controllers\ForgotPasswordController;
use App\Controllers\AttendanceController;
use App\Controllers\AdminRBACController;
use App\Controllers\ReportCardController;
use App\Controllers\AnalyticsController;
use App\Controllers\AvatarController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;

try {
    $security = new SecurityUtils();
    $session = new SessionManager();
    $auth = new AuthMiddleware();
    $csrf = new CsrfMiddleware();

    $route = $_GET['route'] ?? 'login';
    $method = $_SERVER['REQUEST_METHOD'];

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

        case 'forgot-password':
            $controller = new ForgotPasswordController($security);
            if ($method === 'POST') {
                $controller->process();
            } else {
                $controller->showForm();
            }
            break;

        case 'reset-password':
            $controller = new ForgotPasswordController($security);
            if ($method === 'POST') {
                $controller->processReset();
            } else {
                $controller->showResetForm();
            }
            break;

        case 'dashboard':
            $auth->requireAuth();
            $controller = new DashboardController($security);
            $controller->index();
            break;

        case 'courses':
            $auth->requireAuth();
            $controller = new CourseController();
            $controller->index();
            break;

        case 'course-create':
            $auth->requireAdminOrTeacher();
            $controller = new CourseController();
            $controller->create();
            break;

        case 'course-edit':
            $auth->requireAdminOrTeacher();
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                header('Location: /?route=courses');
                exit;
            }
            $controller = new CourseController();
            $controller->edit($id);
            break;

        case 'course-delete':
            $auth->requireAdmin();
            if ($method !== 'POST') {
                header('Location: /?route=courses');
                exit;
            }
            $csrf->validate();
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                header('Location: /?route=courses');
                exit;
            }
            $controller = new CourseController();
            $controller->delete($id);
            break;

        case 'students':
            $auth->requireAdminOrTeacher();
            $controller = new StudentController($security);
            $controller->index();
            break;

        case 'student-create':
            $auth->requireAdmin();
            $controller = new StudentController($security);
            $controller->create();
            break;

        case 'student-edit':
            $auth->requireAdmin();
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                header('Location: /?route=students');
                exit;
            }
            $controller = new StudentController($security);
            $controller->edit($id);
            break;

        case 'student-delete':
            $auth->requireAdmin();
            if ($method !== 'POST') {
                header('Location: /?route=students');
                exit;
            }
            $csrf->validate();
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                header('Location: /?route=students');
                exit;
            }
            $controller = new StudentController($security);
            $controller->delete($id);
            break;

        case 'enrollments':
            $auth->requireAdminOrTeacher();
            $controller = new EnrollmentController($security);
            $controller->manage();
            break;

        case 'enroll':
            $auth->requireAdminOrTeacher();
            if ($method !== 'POST') {
                header('Location: /?route=enrollments');
                exit;
            }
            $csrf->validate();
            $controller = new EnrollmentController($security);
            $controller->enroll();
            break;

        case 'unenroll':
            $auth->requireAdminOrTeacher();
            if ($method !== 'POST') {
                header('Location: /?route=enrollments');
                exit;
            }
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                header('Location: /?route=enrollments');
                exit;
            }
            $controller = new EnrollmentController($security);
            $controller->unenroll($id);
            break;

        case 'grades':
            $auth->requireAdminOrTeacher();
            $controller = new EnrollmentController($security);
            $controller->grades();
            break;

        case 'attendance':
            $auth->requireAdminOrTeacher();
            $controller = new AttendanceController();
            if ($method === 'POST') {
                $controller->store();
            } else {
                $controller->index();
            }
            break;

        case 'attendance-report':
            $auth->requireAdminOrTeacher();
            $controller = new AttendanceController();
            $controller->report();
            break;

        case 'profile':
            $auth->requireAuth();
            $controller = new ProfileController($security);
            $controller->index();
            break;

        case 'heartbeat':
            header('Content-Type: application/json');
            if ($session->isLoggedIn() && !$session->isExpired() && !$session->isIdle()) {
                $session->updateActivity();
                echo json_encode([
                    'status' => 'ok',
                    'idle_remaining' => $session->getIdleTimeRemaining()
                ]);
            } else {
                http_response_code(401);
                echo json_encode(['status' => 'expired']);
            }
            exit;

        // RBAC Management Routes (Admin only)
        case 'admin-rbac-roles':
            $auth->requireAdmin();
            $controller = new AdminRBACController();
            $controller->roles();
            break;

        case 'admin-rbac-role-show':
            $auth->requireAdmin();
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                header('Location: /?route=admin-rbac-roles');
                exit;
            }
            $controller = new AdminRBACController();
            $controller->showRole($id);
            break;

        case 'admin-rbac-role-create':
            $auth->requireAdmin();
            $controller = new AdminRBACController();
            $controller->createRole();
            break;

        case 'admin-rbac-role-store':
            $auth->requireAdmin();
            if ($method !== 'POST') {
                header('Location: /?route=admin-rbac-roles');
                exit;
            }
            $csrf->validate();
            $controller = new AdminRBACController();
            $controller->storeRole();
            break;

        case 'admin-rbac-role-edit':
            $auth->requireAdmin();
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                header('Location: /?route=admin-rbac-roles');
                exit;
            }
            $controller = new AdminRBACController();
            $controller->editRole($id);
            break;

        case 'admin-rbac-role-update':
            $auth->requireAdmin();
            if ($method !== 'POST') {
                header('Location: /?route=admin-rbac-roles');
                exit;
            }
            $csrf->validate();
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                header('Location: /?route=admin-rbac-roles');
                exit;
            }
            $controller = new AdminRBACController();
            $controller->updateRole($id);
            break;

        case 'admin-rbac-role-delete':
            $auth->requireAdmin();
            if ($method !== 'POST') {
                header('Location: /?route=admin-rbac-roles');
                exit;
            }
            $csrf->validate();
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                header('Location: /?route=admin-rbac-roles');
                exit;
            }
            $controller = new AdminRBACController();
            $controller->deleteRole($id);
            break;

        case 'admin-rbac-permissions':
            $auth->requireAdmin();
            $controller = new AdminRBACController();
            $controller->permissions();
            break;

        case 'admin-rbac-users':
            $auth->requireAdmin();
            $controller = new AdminRBACController();
            $controller->userRoles();
            break;

        case 'admin-rbac-update-user-roles':
            $auth->requireAdmin();
            if ($method !== 'POST') {
                header('Location: /?route=admin-rbac-users');
                exit;
            }
            $csrf->validate();
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                header('Location: /?route=admin-rbac-users');
                exit;
            }
            $controller = new AdminRBACController();
            $controller->updateUserRoles($id);
            break;

        // Report Card Routes
        case 'report-cards':
            $auth->requireAnyPermission('reports.view', 'grades.reports');
            $controller = new ReportCardController();
            $controller->index();
            break;

        case 'my-report-card':
            $auth->requireAuth();
            $controller = new ReportCardController();
            $controller->myReport();
            break;

        case 'report-card':
            $auth->requireAnyPermission('reports.view', 'grades.reports');
            $controller = new ReportCardController();
            $controller->studentReport();
            break;

        case 'report-card-print':
            $auth->requireAnyPermission('reports.view', 'grades.reports');
            $controller = new ReportCardController();
            $controller->printReport();
            break;

        // Analytics Routes
        case 'analytics':
            $auth->requireAnyPermission('reports.view', 'grades.reports');
            $controller = new AnalyticsController();
            $controller->index();
            break;

        case 'student-analytics':
            $auth->requireAnyPermission('reports.view', 'grades.reports');
            $controller = new AnalyticsController();
            $controller->studentAnalytics();
            break;

        case 'course-analytics':
            $auth->requireAnyPermission('reports.view', 'grades.reports');
            $controller = new AnalyticsController();
            $controller->courseAnalytics();
            break;

        case 'chart-data':
            $auth->requireAnyPermission('reports.view', 'grades.reports');
            $controller = new AnalyticsController();
            $controller->chartData();
            break;

        // Profile Photo Upload Routes (Student, Teacher, Admin)
        case 'avatar-upload':
            $auth->requireAuth();
            $controller = new AvatarController($security);
            $controller->upload();
            break;

        case 'avatar-delete':
            $auth->requireAuth();
            $controller = new AvatarController($security);
            $controller->delete();
            break;

        default:
            header('Location: /?route=login');
            exit;
    }

} catch (Exception $e) {
    error_log('Application error: ' . $e->getMessage());

    if (APP_DEBUG) {
        echo "Error: " . htmlspecialchars($e->getMessage());
    } else {
        echo "An error occurred. Please try again later.";
    }
}
