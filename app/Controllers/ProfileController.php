<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Utils\SecurityUtils;
use App\Utils\SessionManager;
use App\Utils\Validator;
use App\Utils\ActivityLogger;

class ProfileController
{
    private UserRepository $userRepo;
    private SecurityUtils $security;
    private SessionManager $session;
    private ActivityLogger $logger;

    public function __construct(SecurityUtils $security)
    {
        $this->security = $security;
        $this->userRepo = new UserRepository($security);
        $this->session = new SessionManager();
        $this->logger = new ActivityLogger();
    }

    public function index(): void
    {
        $user = $this->session->getUser();
        $userObj = $this->userRepo->findById($user['id']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';

            if ($action === 'update_profile') {
                $validator = new Validator();
                $validator->required('name', $_POST['name'] ?? '')
                          ->minLength('name', $_POST['name'] ?? '', 2)
                          ->required('email', $_POST['email'] ?? '')
                          ->email('email', $_POST['email'] ?? '');

                if ($validator->passes()) {
                    try {
                        $this->userRepo->update($user['id'], [
                            'name' => $_POST['name'],
                            'email' => $_POST['email']
                        ]);
                        $updatedUser = $this->userRepo->findById($user['id']);
                        $this->session->setUser($updatedUser->toArray());
                        $this->logger->log($user['id'], 'PROFILE_UPDATED', 'User updated their profile');
                        $this->session->setFlash('success', 'Profile updated successfully!');
                    } catch (\RuntimeException $e) {
                        $this->session->setFlash('error', $e->getMessage());
                    }
                } else {
                    $this->session->setFlash('error', $validator->getFirstError());
                }
            } elseif ($action === 'change_password') {
                $validator = new Validator();
                $validator->required('current_password', $_POST['current_password'] ?? '')
                          ->required('new_password', $_POST['new_password'] ?? '')
                          ->minLength('new_password', $_POST['new_password'] ?? '', 8);

                if ($validator->passes()) {
                    if (!$this->security->verifyPassword($_POST['current_password'], $userObj->getPassword())) {
                        $this->session->setFlash('error', 'Current password is incorrect.');
                    } else {
                        $newHash = $this->security->hashPassword($_POST['new_password']);
                        $this->userRepo->update($user['id'], ['password' => $newHash]);
                        $this->logger->log($user['id'], 'PASSWORD_CHANGED', 'User changed their password');
                        $this->session->setFlash('success', 'Password changed successfully!');
                    }
                } else {
                    $this->session->setFlash('error', $validator->getFirstError());
                }
            }

            header('Location: /?route=profile');
            exit;
        }

        $flashMessages = $this->session->getFlash();
        require_once VIEW_PATH . '/profile/index.php';
    }
}
