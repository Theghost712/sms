<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\EnrollmentRepository;
use App\Repositories\CourseRepository;
use App\Repositories\UserRepository;
use App\Utils\SecurityUtils;
use App\Utils\SessionManager;
use App\Utils\ActivityLogger;

class EnrollmentController
{
    private EnrollmentRepository $enrollmentRepo;
    private CourseRepository $courseRepo;
    private UserRepository $userRepo;
    private SessionManager $session;
    private ActivityLogger $logger;

    public function __construct(SecurityUtils $crypto)
    {
        $this->enrollmentRepo = new EnrollmentRepository($crypto);
        $this->courseRepo = new CourseRepository();
        $this->userRepo = new UserRepository($crypto);
        $this->session = new SessionManager();
        $this->logger = new ActivityLogger();
    }

    public function manage(): void
    {
        $courseId = (int)($_GET['course_id'] ?? 0);
        $course = $courseId ? $this->courseRepo->findById($courseId) : null;
        $enrollments = $courseId ? $this->enrollmentRepo->getCourseEnrollments($courseId) : [];
        $allCourses = $this->courseRepo->getAll(1, 100)['courses'];
        $students = $this->userRepo->findByRole('Student');

        $flashMessages = $this->session->getFlash();
        require_once VIEW_PATH . '/enrollments/manage.php';
    }

    public function enroll(): void
    {
        $studentId = (int)($_POST['student_id'] ?? 0);
        $courseId = (int)($_POST['course_id'] ?? 0);

        try {
            $this->enrollmentRepo->enroll($studentId, $courseId);
            $userId = $this->session->getUser()['id'] ?? null;
            $this->logger->log($userId, 'STUDENT_ENROLLED', "Enrolled student {$studentId} in course {$courseId}");
            $this->session->setFlash('success', 'Student enrolled successfully!');
        } catch (\RuntimeException $e) {
            $this->session->setFlash('error', $e->getMessage());
        }

        header('Location: /?route=enrollments&course_id=' . $courseId);
        exit;
    }

    public function unenroll(int $id): void
    {
        $courseId = (int)($_GET['course_id'] ?? 0);

        try {
            $this->enrollmentRepo->removeEnrollment($id);
            $userId = $this->session->getUser()['id'] ?? null;
            $this->logger->log($userId, 'ENROLLMENT_REMOVED', "Removed enrollment ID: {$id}");
            $this->session->setFlash('success', 'Enrollment removed.');
        } catch (\RuntimeException $e) {
            $this->session->setFlash('error', $e->getMessage());
        }

        header('Location: /?route=enrollments&course_id=' . $courseId);
        exit;
    }

    public function grades(): void
    {
        $courseId = (int)($_GET['course_id'] ?? 0);
        $course = $courseId ? $this->courseRepo->findById($courseId) : null;
        $enrollments = $courseId ? $this->enrollmentRepo->getCourseEnrollments($courseId) : [];
        $allCourses = $this->courseRepo->getAll(1, 100)['courses'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $grades = $_POST['grades'] ?? [];
            try {
                $this->enrollmentRepo->bulkUpdateGrades($grades);
                $userId = $this->session->getUser()['id'] ?? null;
                $this->logger->log($userId, 'GRADES_UPDATED', "Updated grades for course {$courseId}");
                $this->session->setFlash('success', 'Grades updated successfully!');
                header('Location: /?route=grades&course_id=' . $courseId);
                exit;
            } catch (\RuntimeException $e) {
                $this->session->setFlash('error', $e->getMessage());
            }
        }

        $flashMessages = $this->session->getFlash();
        require_once VIEW_PATH . '/enrollments/grades.php';
    }
}
