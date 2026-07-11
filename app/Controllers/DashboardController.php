<?php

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
    private SecurityUtils $security;

    public function __construct(SecurityUtils $security)
    {
        $this->security = $security;
        $this->userRepo = new UserRepository($security);
        $this->courseRepo = new CourseRepository();
        $this->enrollmentRepo = new EnrollmentRepository($security);
        $this->session = new SessionManager();
    }

    public function index(): void
    {
        $user = $this->session->getUser();
        
        $stats = [
            'total_students' => 0,
            'total_teachers' => 0,
            'total_courses' => 0,
            'enrollment_stats' => []
        ];

        try {
            $stats['total_students'] = $this->userRepo->countByRole('Student');
            $stats['total_teachers'] = $this->userRepo->countByRole('Teacher');
            $stats['total_courses'] = $this->courseRepo->countAll();
            $stats['enrollment_stats'] = $this->enrollmentRepo->getStatistics();
        } catch (\Exception $e) {
            error_log('Dashboard stats fetch failed: ' . $e->getMessage());
        }

        $recentEnrollments = [];
        if (($user['role'] ?? '') === 'Student') {
            try {
                $recentEnrollments = $this->enrollmentRepo->getStudentEnrollments((int)$user['id']);
            } catch (\Exception $e) {
                error_log('Dashboard enrollments fetch failed: ' . $e->getMessage());
            }
        }

        $flashMessages = $this->session->getFlash();
        
        require_once VIEW_PATH . '/dashboard/index.php';
    }
}
