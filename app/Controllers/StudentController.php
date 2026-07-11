<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Utils\SecurityUtils;
use App\Utils\SessionManager;
use App\Utils\Validator;

class StudentController
{
    private UserRepository $userRepo;
    private SessionManager $session;
    private SecurityUtils $crypto;

    public function __construct(SecurityUtils $crypto)
    {
        $this->crypto = $crypto;
        $this->userRepo = new UserRepository($crypto);
        $this->session = new SessionManager();
    }

    public function index(): void
    {
        if (!$this->session->isLoggedIn()) {
            header('Location: /?route=login');
            exit;
        }

        $page = (int)($_GET['page'] ?? 1);
        $data = $this->userRepo->getAll($page);
        $students = array_filter($data['users'], fn($u) => $u->isStudent());
        $flashMessages = $this->session->getFlash();

        require_once VIEW_PATH . '/students/list.php';
    }

    public function create(): void
    {
        if (!$this->session->isLoggedIn()) {
            header('Location: /?route=login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $validator = new Validator();
            $validator->required('name', $_POST['name'] ?? '')
                      ->required('email', $_POST['email'] ?? '')
                      ->email('email', $_POST['email'] ?? '')
                      ->required('password', $_POST['password'] ?? '')
                      ->minLength('password', $_POST['password'] ?? '', 8);

            if ($validator->passes()) {
                try {
                    $this->userRepo->create([
                        'name' => $_POST['name'],
                        'email' => $_POST['email'],
                        'password' => $_POST['password'],
                        'role' => 'Student'
                    ]);
                    $this->session->setFlash('success', 'Student created successfully!');
                    header('Location: /?route=students');
                    exit;
                } catch (\RuntimeException $e) {
                    $this->session->setFlash('error', $e->getMessage());
                }
            } else {
                $this->session->setFlash('error', $validator->getFirstError());
            }
        }

        $flashMessages = $this->session->getFlash();
        require_once VIEW_PATH . '/students/create.php';
    }

    public function edit(int $id): void
    {
        if (!$this->session->isLoggedIn()) {
            header('Location: /?route=login');
            exit;
        }

        $user = $this->userRepo->findById($id);

        if (!$user || !$user->isStudent()) {
            $this->session->setFlash('error', 'Student not found.');
            header('Location: /?route=students');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [];
            if (!empty($_POST['name'])) $data['name'] = $_POST['name'];
            if (!empty($_POST['email'])) $data['email'] = $_POST['email'];

            try {
                $this->userRepo->update($id, $data);
                $this->session->setFlash('success', 'Student updated successfully!');
                header('Location: /?route=students');
                exit;
            } catch (\RuntimeException $e) {
                $this->session->setFlash('error', $e->getMessage());
            }
        }

        $flashMessages = $this->session->getFlash();
        require_once VIEW_PATH . '/students/edit.php';
    }

    public function delete(int $id): void
    {
        if (!$this->session->isLoggedIn()) {
            header('Location: /?route=login');
            exit;
        }

        try {
            $this->userRepo->delete($id);
            $this->session->setFlash('success', 'Student deleted successfully!');
        } catch (\RuntimeException $e) {
            $this->session->setFlash('error', $e->getMessage());
        }

        header('Location: /?route=students');
        exit;
    }
}
