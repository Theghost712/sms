<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Utils\SecurityUtils;
use App\Utils\SessionManager;
use App\Utils\Validator;
use App\Utils\ActivityLogger;
use App\Utils\CaptchaUtils;
use App\Utils\EmailUtils;
use App\Utils\SessionFingerprint;
use App\Repositories\LoginAttemptRepository;
use RuntimeException;

class AuthController
{
    private UserRepository $userRepo;
    private SecurityUtils $security;
    private SessionManager $session;
    private ActivityLogger $logger;
    private LoginAttemptRepository $loginAttempts;

    public function __construct(SecurityUtils $security)
    {
        $this->security = $security;
        $this->userRepo = new UserRepository($security);
        $this->session = new SessionManager();
        $this->logger = new ActivityLogger();
        $this->loginAttempts = new LoginAttemptRepository();
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->processLogin();
        } else {
            $this->showLoginForm();
        }
    }

    private function processLogin(): void
    {
        try {
            if (!$this->security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
                throw new RuntimeException('Invalid security token.');
            }

            $validator = new Validator();
            $validator->required('email', $_POST['email'] ?? '')
                      ->email('email', $_POST['email'] ?? '')
                      ->required('password', $_POST['password'] ?? '');

            if (!$validator->passes()) {
                $this->session->setFlash('error', $validator->getFirstError());
                $this->redirect('/?route=login');
                return;
            }

            $email = strtolower(trim($_POST['email']));
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $attempts = $this->loginAttempts->getRecentAttempts($email);

            if ($attempts >= MAX_LOGIN_ATTEMPTS) {
                $lockoutRemaining = $this->loginAttempts->getLockoutRemaining($email);
                if ($lockoutRemaining > 0) {
                    $minutes = (int)ceil($lockoutRemaining / 60);
                    throw new RuntimeException("Account locked. Try again in {$minutes} minute" . ($minutes !== 1 ? 's' : '') . ".");
                }
            }

            if (!CaptchaUtils::verify($_POST['cf-turnstile-response'] ?? '')) {
                throw new RuntimeException('CAPTCHA verification failed. Please try again.');
            }

            $user = $this->userRepo->authenticate($email, $_POST['password']);

            if (!$user) {
                $this->loginAttempts->record($email, $ipAddress);
                $this->logger->log(null, 'LOGIN_FAILED', "Failed login attempt for: {$email} from {$ipAddress}");
                $remainingAttempts = MAX_LOGIN_ATTEMPTS - $this->loginAttempts->getRecentAttempts($email);
                if ($remainingAttempts > 0 && $remainingAttempts <= 3) {
                    throw new RuntimeException("Invalid email or password. {$remainingAttempts} attempt" . ($remainingAttempts !== 1 ? 's' : '') . " remaining before lockout.");
                }
                throw new RuntimeException('Invalid email or password.');
            }

            $this->loginAttempts->clearAttempts($email);
            $this->session->regenerate();
            $this->session->setUser($user->toArray());
            SessionFingerprint::bind();
            $this->security->generateCSRFToken();
            
            $this->logger->log($user->getId(), 'LOGIN', 'User logged in successfully');

            EmailUtils::sendLoginNotification(
                $user->getEmail(),
                $user->getName(),
                $ipAddress,
                $_SERVER['HTTP_USER_AGENT'] ?? ''
            );

            $this->session->setFlash('success', 'Welcome back, ' . $user->getName() . '!');
            $this->redirect('/?route=dashboard');

        } catch (RuntimeException $e) {
            $this->session->setFlash('error', $e->getMessage());
            $this->redirect('/?route=login');
        }
    }

    public function register(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->processRegistration();
        } else {
            $this->showRegistrationForm();
        }
    }

    private function processRegistration(): void
    {
        try {
            if (!$this->security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
                throw new RuntimeException('Invalid security token.');
            }

            $validator = new Validator();
            $validator->required('name', $_POST['name'] ?? '')
                      ->minLength('name', $_POST['name'] ?? '', 2)
                      ->required('email', $_POST['email'] ?? '')
                      ->email('email', $_POST['email'] ?? '')
                      ->required('password', $_POST['password'] ?? '')
                      ->minLength('password', $_POST['password'] ?? '', 8)
                      ->required('role', $_POST['role'] ?? '')
                      ->inList('role', $_POST['role'] ?? '', ALLOWED_REGISTRATION_ROLES);

            if (!$validator->passes()) {
                $this->session->setFlash('error', $validator->getFirstError());
                $this->redirect('/?route=register');
                return;
            }

            if (!CaptchaUtils::verify($_POST['cf-turnstile-response'] ?? '')) {
                throw new RuntimeException('CAPTCHA verification failed. Please try again.');
            }

            $userId = $this->userRepo->create([
                'name' => $_POST['name'],
                'email' => $_POST['email'],
                'password' => $_POST['password'],
                'role' => $_POST['role']
            ]);

            $this->security->generateCSRFToken();
            $this->session->setFlash('success', 'Registration successful! Please login.');
            $this->redirect('/?route=login');

        } catch (RuntimeException $e) {
            $this->session->setFlash('error', $e->getMessage());
            $this->redirect('/?route=register');
        }
    }

    public function logout(): void
    {
        $this->session->destroy();
        $this->redirect('/?route=login');
    }

    private function showLoginForm(): void
    {
        $csrfToken = $this->security->generateCSRFToken();
        $flashMessages = $this->session->getFlash();
        
        require_once VIEW_PATH . '/auth/login.php';
    }

    private function showRegistrationForm(): void
    {
        $csrfToken = $this->security->generateCSRFToken();
        $flashMessages = $this->session->getFlash();
        
        require_once VIEW_PATH . '/auth/register.php';
    }

    private function redirect(string $url): void
    {
        header("Location: {$url}");
        exit;
    }
}
