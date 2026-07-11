<?php
/**
 * Application Constants and Configuration
 */

declare(strict_types=1);

// Environment
define('APP_ENV', getenv('APP_ENV') ?: 'development');
define('APP_DEBUG', filter_var(getenv('APP_DEBUG') ?: '1', FILTER_VALIDATE_BOOLEAN));

// Database Configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'school_management');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// Encryption Configuration
$encKey = getenv('ENCRYPTION_KEY');
if ($encKey === false || $encKey === '') {
    if (APP_ENV === 'production') {
        throw new RuntimeException('ENCRYPTION_KEY environment variable must be set in production.');
    }
    $encKey = 'dev-only-key-32bytes-padding!!';
}
define('ENCRYPTION_KEY', $encKey);
define('ENCRYPTION_CIPHER', 'aes-256-cbc');

// Security Configuration
define('BCRYPT_COST', 12);
define('SESSION_LIFETIME', 86400);
define('IDLE_TIMEOUT', 1800); // 30 minutes
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT', 900); // 15 minutes

// Application URLs
define('BASE_URL', getenv('BASE_URL') ?: 'http://localhost/sms');
define('ASSETS_URL', BASE_URL . '/assets');

// Pagination
define('ITEMS_PER_PAGE', 20);
define('MAX_ITEMS_PER_PAGE', 100);

// File Uploads
define('MAX_UPLOAD_SIZE', 5242880); // 5MB
define('ALLOWED_UPLOAD_TYPES', ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx']);

// Profile Photo Upload Configuration
define('PHOTO_MAX_SIZE', 2 * 1024 * 1024); // 2MB
define('PHOTO_ALLOWED_MIME', ['image/jpeg', 'image/png']);
define('PHOTO_ALLOWED_EXT', ['jpg', 'jpeg', 'png']);
define('PHOTO_WIDTH', 400);  // Passport width in pixels
define('PHOTO_HEIGHT', 500); // Passport height in pixels (4:5 ratio)

// Registration - allowed roles for self-registration (Admin can only be created by existing Admin)
define('ALLOWED_REGISTRATION_ROLES', ['Student', 'Teacher']);

// Cloudflare Turnstile CAPTCHA
define('TURNSTILE_SITE_KEY', getenv('TURNSTILE_SITE_KEY') ?: '');
define('TURNSTILE_SECRET_KEY', getenv('TURNSTILE_SECRET_KEY') ?: '');
define('TURNSTILE_ENABLED', TURNSTILE_SECRET_KEY !== '');

// Email Configuration
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: 'School Management System');
define('MAIL_FROM_EMAIL', getenv('MAIL_FROM_EMAIL') ?: 'noreply@school.com');
define('SMTP_HOST', getenv('SMTP_HOST') ?: '');
define('SMTP_PORT', getenv('SMTP_PORT') ?: '587');
define('SMTP_USER', getenv('SMTP_USER') ?: '');
define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
