<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Utils\SecurityUtils;
use App\Utils\SessionManager;
use App\Utils\Validator;
use App\Database\DatabaseConnection;
use RuntimeException;
use PDO;

class ForgotPasswordController
{
    private UserRepository $userRepo;
    private SecurityUtils $security;
    private SessionManager $session;
    private PDO $db;

    public function __construct(SecurityUtils $security)
    {
        $this->security = $security;
        $this->userRepo = new UserRepository($security);
        $this->session = new SessionManager();
        $this->db = DatabaseConnection::getInstance()->getConnection();
    }

    public function showForm(): void
    {
        $csrfToken = $this->security->generateCSRFToken();
        $flashMessages = $this->session->getFlash();
        require_once VIEW_PATH . '/auth/forgot-password.php';
    }

    public function process(): void
    {
        try {
            if (!$this->security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
                throw new RuntimeException('Invalid security token.');
            }

            $validator = new Validator();
            $validator->required('email', $_POST['email'] ?? '')
                      ->email('email', $_POST['email'] ?? '');

            if (!$validator->passes()) {
                $this->session->setFlash('error', $validator->getFirstError());
                $this->redirect('/?route=forgot-password');
                return;
            }

            $email = $_POST['email'];
            $user = $this->userRepo->findByEmail($email);

            if ($user) {
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', time() + 3600);

                $this->db->prepare(
                    "DELETE FROM password_reset_tokens WHERE email = :email"
                )->execute([':email' => $email]);

                $this->db->prepare(
                    "INSERT INTO password_reset_tokens (email, token, expires_at) VALUES (:email, :token, :expires_at)"
                )->execute([
                    ':email' => $email,
                    ':token' => hash('sha256', $token),
                    ':expires_at' => $expires
                ]);

                $resetUrl = BASE_URL . '/?route=reset-password&token=' . $token;
                error_log("Password reset link for {$email}: {$resetUrl}");
            }

            $this->session->setFlash('success', 'If an account with that email exists, a reset link has been generated. Check the server log for the link.');
            $this->redirect('/?route=forgot-password');

        } catch (RuntimeException $e) {
            $this->session->setFlash('error', $e->getMessage());
            $this->redirect('/?route=forgot-password');
        }
    }

    public function showResetForm(): void
    {
        $token = $_GET['token'] ?? '';
        if (empty($token)) {
            $this->session->setFlash('error', 'Invalid reset link.');
            $this->redirect('/?route=login');
            return;
        }

        $tokenHash = hash('sha256', $token);
        $stmt = $this->db->prepare(
            "SELECT * FROM password_reset_tokens WHERE token = :token AND expires_at > NOW() AND used = 0"
        );
        $stmt->execute([':token' => $tokenHash]);
        $resetToken = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$resetToken) {
            $this->session->setFlash('error', 'This reset link is invalid or has expired.');
            $this->redirect('/?route=login');
            return;
        }

        $csrfToken = $this->security->generateCSRFToken();
        $flashMessages = $this->session->getFlash();
        require_once VIEW_PATH . '/auth/reset-password.php';
    }

    public function processReset(): void
    {
        try {
            if (!$this->security->validateCSRFToken($_POST['csrf_token'] ?? '')) {
                throw new RuntimeException('Invalid security token.');
            }

            $token = $_POST['token'] ?? '';
            if (empty($token)) {
                throw new RuntimeException('Invalid reset request.');
            }

            $validator = new Validator();
            $validator->required('password', $_POST['password'] ?? '')
                      ->minLength('password', $_POST['password'] ?? '', 8);

            if (!$validator->passes()) {
                $this->session->setFlash('error', $validator->getFirstError());
                $this->redirect('/?route=reset-password&token=' . urlencode($token));
                return;
            }

            $tokenHash = hash('sha256', $token);
            $stmt = $this->db->prepare(
                "SELECT * FROM password_reset_tokens WHERE token = :token AND expires_at > NOW() AND used = 0"
            );
            $stmt->execute([':token' => $tokenHash]);
            $resetToken = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$resetToken) {
                throw new RuntimeException('This reset link is invalid or has expired.');
            }

            $newPasswordHash = $this->security->hashPassword($_POST['password']);

            $this->userRepo->updatePasswordByEmail($resetToken['email'], $newPasswordHash);

            $this->db->prepare(
                "UPDATE password_reset_tokens SET used = 1 WHERE token = :token"
            )->execute([':token' => $tokenHash]);

            $this->security->generateCSRFToken();
            $this->session->setFlash('success', 'Password reset successful! Please login with your new password.');
            $this->redirect('/?route=login');

        } catch (RuntimeException $e) {
            $this->session->setFlash('error', $e->getMessage());
            $this->redirect('/?route=login');
        }
    }

    private function redirect(string $url): void
    {
        header("Location: {$url}");
        exit;
    }
}
