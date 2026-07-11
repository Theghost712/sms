<?php
/**
 * Application Constants and Configuration
 */

declare(strict_types=1);

// Environment
define('APP_ENV', getenv('APP_ENV') ?: 'development');
define('APP_DEBUG', getenv('APP_DEBUG') ?: true);

// Database Configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'school_management');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// Encryption Configuration
define('ENCRYPTION_KEY', getenv('ENCRYPTION_KEY') ?: 'Your32ByteSecretKeyHere123456!!');
define('ENCRYPTION_CIPHER', 'aes-256-cbc');

// Security Configuration
define('BCRYPT_COST', 12);
define('SESSION_LIFETIME', 86400);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_TIMEOUT', 900); // 15 minutes

// Application URLs
define('BASE_URL', getenv('BASE_URL') ?: 'http://localhost/school-management');
define('ASSETS_URL', BASE_URL . '/assets');

// Pagination
define('ITEMS_PER_PAGE', 20);
define('MAX_ITEMS_PER_PAGE', 100);

// File Uploads
define('MAX_UPLOAD_SIZE', 5242880); // 5MB
define('ALLOWED_UPLOAD_TYPES', ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx']);
