<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\CourseRepository;
use App\Utils\SessionManager;
use App\Utils\Validator;

class CourseController
{
    private CourseRepository $courseRepo;
    private SessionManager $session;

    public function __construct()
    {
        $this->courseRepo = new CourseRepository();
        $this->session = new SessionManager();
    }

    public function index(): void
    {
        if (!$this->session->isLoggedIn()) {
            header('Location: /?route=login');
            exit;
        }

        $page = (int)($_GET['page'] ?? 1);
        $data = $this->courseRepo->getAll($page);
        $flashMessages = $this->session->getFlash();

        require_once VIEW_PATH . '/courses/list.php';
    }

    public function create(): void
    {
        if (!$this->session->isLoggedIn()) {
            header('Location: /?route=login');
            exit;
        }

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
        if (!$this->session->isLoggedIn()) {
            header('Location: /?route=login');
            exit;
        }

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
        if (!$this->session->isLoggedIn()) {
            header('Location: /?route=login');
            exit;
        }

        try {
            $this->courseRepo->delete($id);
            $this->session->setFlash('success', 'Course deleted successfully!');
        } catch (\RuntimeException $e) {
            $this->session->setFlash('error', $e->getMessage());
        }

        header('Location: /?route=courses');
        exit;
    }
}
