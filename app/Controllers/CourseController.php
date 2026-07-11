<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\CourseRepository;
use App\Utils\SessionManager;
use App\Utils\Validator;
use App\Utils\ActivityLogger;

class CourseController
{
    private CourseRepository $courseRepo;
    private SessionManager $session;
    private ActivityLogger $logger;

    public function __construct()
    {
        $this->courseRepo = new CourseRepository();
        $this->session = new SessionManager();
        $this->logger = new ActivityLogger();
    }

    public function index(): void
    {
        $page = (int)($_GET['page'] ?? 1);
        $data = $this->courseRepo->getAll($page);
        $flashMessages = $this->session->getFlash();

        require_once VIEW_PATH . '/courses/list.php';
    }

    public function create(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $validator = new Validator();
            $validator->required('course_name', $_POST['course_name'] ?? '')
                      ->required('course_code', $_POST['course_code'] ?? '');

            if ($validator->passes()) {
                try {
                    $this->courseRepo->create([
                        'course_name' => $_POST['course_name'],
                        'course_code' => strtoupper($_POST['course_code'])
                    ]);
                    $userId = $this->session->getUser()['id'] ?? null;
                    $this->logger->log($userId, 'COURSE_CREATED', 'Created course: ' . $_POST['course_code']);
                    $this->session->setFlash('success', 'Course created successfully!');
                    header('Location: /?route=courses');
                    exit;
                } catch (\RuntimeException $e) {
                    $this->session->setFlash('error', $e->getMessage());
                }
            } else {
                $this->session->setFlash('error', $validator->getFirstError());
            }
        }

        $flashMessages = $this->session->getFlash();
        require_once VIEW_PATH . '/courses/create.php';
    }

    public function edit(int $id): void
    {
        $course = $this->courseRepo->findById($id);

        if (!$course) {
            $this->session->setFlash('error', 'Course not found.');
            header('Location: /?route=courses');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $validator = new Validator();
            $validator->required('course_name', $_POST['course_name'] ?? '')
                      ->required('course_code', $_POST['course_code'] ?? '');

            if ($validator->passes()) {
                try {
                    $this->courseRepo->update($id, [
                        'course_name' => $_POST['course_name'],
                        'course_code' => strtoupper($_POST['course_code'])
                    ]);
                    $userId = $this->session->getUser()['id'] ?? null;
                    $this->logger->log($userId, 'COURSE_UPDATED', 'Updated course ID: ' . $id);
                    $this->session->setFlash('success', 'Course updated successfully!');
                    header('Location: /?route=courses');
                    exit;
                } catch (\RuntimeException $e) {
                    $this->session->setFlash('error', $e->getMessage());
                }
            } else {
                $this->session->setFlash('error', $validator->getFirstError());
            }
        }

        $flashMessages = $this->session->getFlash();
        require_once VIEW_PATH . '/courses/edit.php';
    }

    public function delete(int $id): void
    {
        try {
            $this->courseRepo->delete($id);
            $userId = $this->session->getUser()['id'] ?? null;
            $this->logger->log($userId, 'COURSE_DELETED', 'Deleted course ID: ' . $id);
            $this->session->setFlash('success', 'Course deleted successfully!');
        } catch (\RuntimeException $e) {
            $this->session->setFlash('error', $e->getMessage());
        }

        header('Location: /?route=courses');
        exit;
    }
}
