<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\SecurityUtils;
use App\Utils\SessionManager;

class CsrfMiddleware
{
    private SecurityUtils $security;
    private SessionManager $session;

    public function __construct()
    {
        $this->security = new SecurityUtils();
        $this->session = new SessionManager();
    }

    public function validate(): void
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

        if (!$this->security->validateCSRFToken($token)) {
            $this->session->setFlash('error', 'Invalid security token. Please try again.');
            header('Location: ' . $_SERVER['REQUEST_URI']);
            exit;
        }
    }
}
