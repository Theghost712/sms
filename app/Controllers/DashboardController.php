<?php
/**
 * Dashboard Controller
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Repositories\CourseRepository;
use App\Repositories\EnrollmentRepository;
use App\Utils\SecurityUtils;
use App\Utils\SessionManager;

class DashboardController
{
    private UserRepository $userRepo;
    private CourseRepository $courseRepo;
    private EnrollmentRepository $enrollmentRepo;
    private SessionManager $session;

    public function __construct(SecurityUtils $security)
    {
        $this->userRepo = new UserRepository($security);
        $this->courseRepo = new CourseRepository();
        $this->enrollmentRepo = new EnrollmentRepository();
        $this->session = new SessionManager();
    }

    /**
     * Dashboard index
     */
    public function index(): void
    {
        // Check authentication
        if (!$this->session->isLoggedIn()) {
            header('Location: /?route=login');
            exit;
        }

        $user = $this->session->getUser();
        
        // Get statistics
        $stats = [
            'total_students' => $this->userRepo->countByRole('Student'),
            'total_teachers' => $this->userRepo->countByRole('Teacher'),
            'total_courses' => $this->courseRepo->countAll(),
            'enrollment_stats' => $this->enrollmentRepo->getStatistics()
        ];

        // Get recent enrollments
        $recentEnrollments = [];
        if ($user['role'] === 'Student') {
            $recentEnrollments = $this->enrollmentRepo->getStudentEnrollments($user['id']);
        }

        $flashMessages = $this->session->getFlash();
        
        require_once VIEW_PATH . '/dashboard/index.php';
    }
}
