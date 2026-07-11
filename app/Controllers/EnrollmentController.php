<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\EnrollmentRepository;
use App\Repositories\CourseRepository;
use App\Repositories\UserRepository;
use App\Utils\SecurityUtils;
use App\Utils\SessionManager;
use App\Utils\Validator;

class EnrollmentController
{
    private EnrollmentRepository $enrollmentRepo;
    private CourseRepository $courseRepo;
    private UserRepository $userRepo;
    private SessionManager $session;

    public function __construct(SecurityUtils $crypto)
    {
        $this->enrollmentRepo = new EnrollmentRepository();
        $this->courseRepo = new CourseRepository();
        $this->userRepo = new UserRepository($crypto);
        $this->session = new SessionManager();
    }

    public function manage(): void
    {
        if (!$this->session->isLoggedIn()) {
            header('Location: /?route=login');
            exit;
        }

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
        if (!$this->session->isLoggedIn()) {
            header('Location: /?route=login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $studentId = (int)($_POST['student_id'] ?? 0);
            $courseId = (int)($_POST['course_id'] ?? 0);

            try {
                $this->enrollmentRepo->enroll($studentId, $courseId);
                $this->session->setFlash('success', 'Student enrolled successfully!');
            } catch (\RuntimeException $e) {
                $this->session->setFlash('error', $e->getMessage());
            }
        }

        header('Location: /?route=enrollments&course_id=' . ($_POST['course_id'] ?? 0));
        exit;
    }

    public function unenroll(int $id): void
    {
        if (!$this->session->isLoggedIn()) {
            header('Location: /?route=login');
            exit;
        }

        try {
            $this->enrollmentRepo->removeEnrollment($id);
            $this->session->setFlash('success', 'Enrollment removed.');
        } catch (\RuntimeException $e) {
            $this->session->setFlash('error', $e->getMessage());
        }

        header('Location: /?route=enrollments&course_id=' . ($_GET['course_id'] ?? 0));
        exit;
    }

    public function grades(): void
    {
        if (!$this->session->isLoggedIn()) {
            header('Location: /?route=login');
            exit;
        }

        $courseId = (int)($_GET['course_id'] ?? 0);
        $course = $courseId ? $this->courseRepo->findById($courseId) : null;
        $enrollments = $courseId ? $this->enrollmentRepo->getCourseEnrollments($courseId) : [];
        $allCourses = $this->courseRepo->getAll(1, 100)['courses'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $grades = $_POST['grades'] ?? [];
            try {
                $this->enrollmentRepo->bulkUpdateGrades($grades);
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
