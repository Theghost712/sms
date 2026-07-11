<?php
/**
 * Authentication Controller
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Utils\SecurityUtils;
use App\Utils\SessionManager;
use App\Utils\Validator;
use RuntimeException;

class AuthController
{
    private UserRepository $userRepo;
    private SecurityUtils $security;
    private SessionManager $session;

    public function __construct(SecurityUtils $security)
    {
        $this->security = $security;
        $this->userRepo = new UserRepository($security);
        $this->session = new SessionManager();
    }

    /**
     * Handle login
     */
    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->processLogin();
        } else {
            $this->showLoginForm();
        }
    }

    /**
     * Process login form
     */
    private function processLogin(): void
    {
        try {
            // Validate CSRF token
            if (!$this->security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
                throw new RuntimeException('Invalid security token.');
            }

            // Validate input
            $validator = new Validator();
            $validator->required('email', $_POST['email'] ?? '')
                      ->email('email', $_POST['email'] ?? '')
                      ->required('password', $_POST['password'] ?? '');

            if (!$validator->passes()) {
                $this->session->setFlash('error', $validator->getFirstError());
                $this->redirect('/?route=login');
                return;
            }

            // Check login attempts
            $attempts = $this->session->get('login_attempts', 0);
            $lastAttempt = $this->session->get('last_login_attempt', 0);

            if ($attempts >= MAX_LOGIN_ATTEMPTS && (time() - $lastAttempt) < LOGIN_TIMEOUT) {
                $remainingTime = ceil((LOGIN_TIMEOUT - (time() - $lastAttempt)) / 60);
                throw new RuntimeException("Too many attempts. Try again in {$remainingTime} minutes.");
            }

            // Attempt authentication
            $user = $this->userRepo->authenticate(
                $_POST['email'],
                $_POST['password']
            );

            if (!$user) {
                $this->session->set('login_attempts', $attempts + 1);
                $this->session->set('last_login_attempt', time());
                throw new RuntimeException('Invalid email or password.');
            }

            // Login successful
            $this->session->set('login_attempts', 0);
            $this->session->regenerate();
            $this->session->setUser($user->toArray());
            
            $this->session->setFlash('success', 'Welcome back, ' . $user->getName() . '!');
            $this->redirect('/?route=dashboard');

        } catch (RuntimeException $e) {
            $this->session->setFlash('error', $e->getMessage());
            $this->redirect('/?route=login');
        }
    }

    /**
     * Handle registration
     */
    public function register(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->processRegistration();
        } else {
            $this->showRegistrationForm();
        }
    }

    /**
     * Process registration form
     */
    private function processRegistration(): void
    {
        try {
            // Validate CSRF token
            if (!$this->security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
                throw new RuntimeException('Invalid security token.');
            }

            // Validate input
            $validator = new Validator();
            $validator->required('name', $_POST['name'] ?? '')
                      ->minLength('name', $_POST['name'] ?? '', 2)
                      ->required('email', $_POST['email'] ?? '')
                      ->email('email', $_POST['email'] ?? '')
                      ->required('password', $_POST['password'] ?? '')
                      ->minLength('password', $_POST['password'] ?? '', 8)
                      ->required('role', $_POST['role'] ?? '')
                      ->inList('role', $_POST['role'] ?? '', ['Admin', 'Teacher', 'Student']);

            if (!$validator->passes()) {
                $this->session->setFlash('error', $validator->getFirstError());
                $this->redirect('/?route=register');
                return;
            }

            // Create user
            $userId = $this->userRepo->create([
                'name' => $_POST['name'],
                'email' => $_POST['email'],
                'password' => $_POST['password'],
                'role' => $_POST['role']
            ]);

            $this->session->setFlash('success', 'Registration successful! Please login.');
            $this->redirect('/?route=login');

        } catch (RuntimeException $e) {
            $this->session->setFlash('error', $e->getMessage());
            $this->redirect('/?route=register');
        }
    }

    /**
     * Handle logout
     */
    public function logout(): void
    {
        $this->session->destroy();
        $this->redirect('/?route=login');
    }

    /**
     * Show login form
     */
    private function showLoginForm(): void
    {
        $csrfToken = $this->security->generateCSRFToken();
        $flashMessages = $this->session->getFlash();
        
        require_once VIEW_PATH . '/auth/login.php';
    }

    /**
     * Show registration form
     */
    private function showRegistrationForm(): void
    {
        $csrfToken = $this->security->generateCSRFToken();
        $flashMessages = $this->session->getFlash();
        
        require_once VIEW_PATH . '/auth/register.php';
    }

    /**
     * Redirect helper
     */
    private function redirect(string $url): void
    {
        header("Location: {$url}");
        exit;
    }
}
