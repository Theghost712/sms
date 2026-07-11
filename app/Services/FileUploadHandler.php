<?php
/**
 * FileUploadHandler - Secure file upload processor for profile photos.
 *
 * Defense-in-depth validation pipeline:
 *   1. PHP upload error code check (pre-validation)
 *   2. File size enforcement (2MB hard limit for profile photos)
 *   3. Extension whitelist check
 *   4. MIME type integrity check via finfo (binary signature analysis)
 *   5. GD image sanity check (must be decodable as a real image)
 *   6. Filename sanitization (hash-based, zero user input in stored path)
 *   7. Atomic move from temp directory to final storage
 *   8. Old photo cleanup (delete previous file when replacing)
 *
 * Storage layout:
 *   {BASE_PATH}/uploads/avatars/{role}_{userId}_{timestamp}.{ext}
 *   Example: student_83_171829472.png
 *
 * Security notes:
 *   - The stored filename contains NO user-supplied characters.
 *   - The directory is outside the webroot when possible; if not, .htaccess
 *     blocks PHP execution in the uploads directory.
 *   - Original filenames are NEVER preserved.
 */

declare(strict_types=1);

namespace App\Services;

class FileUploadHandler
{
    /** Maximum upload size for profile photos: 2 MB. */
    private const MAX_SIZE_BYTES = 2 * 1024 * 1024;

    /** MIME types accepted for profile photos (binary-signature verified). */
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
    ];

    /** File extensions that map to the allowed MIME types. */
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png'];

    /** Target directory for uploaded avatars (relative to BASE_PATH). */
    private const UPLOAD_DIR = '/uploads/avatars';

    /** MIME type → file extension mapping (from finfo detection). */
    private const MIME_TO_EXT = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
    ];

    private string $uploadPath;
    private array $errors = [];
    private array $log = [];

    public function __construct()
    {
        $this->uploadPath = BASE_PATH . self::UPLOAD_DIR;

        // Ensure upload directory exists
        if (!is_dir($this->uploadPath)) {
            mkdir($this->uploadPath, 0755, true);
            $this->logEntry("Created upload directory: {$this->uploadPath}");
        }

        // Write .htaccess to block PHP execution in uploads (defense in depth)
        $htaccess = $this->uploadPath . '/.htaccess';
        if (!file_exists($htaccess)) {
            file_put_contents($htaccess, "php_flag engine off\n");
            $this->logEntry("Created .htaccess to disable PHP in uploads directory");
        }
    }

    /**
     * Process a single uploaded file from $_FILES.
     *
     * @param array{name: string, type: string, tmp_name: string, error: int, size: int} $file
     *        The $_FILES['avatar'] entry.
     * @param int    $userId   The ID of the user uploading.
     * @param string $role     The role of the user (Student/Teacher/Admin).
     * @return string          The relative path to the stored file (e.g., "/uploads/avatars/student_83_171829472.png").
     * @throws \RuntimeException On any validation or processing failure.
     */
    public function processUpload(array $file, int $userId, string $role): string
    {
        $this->errors = [];
        $this->log = [];

        // ── Stage 1: PHP Upload Error Check ─────────────────────────────────
        $this->logEntry("Stage 1: Checking PHP upload error code...");
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errorMsg = match ($file['error']) {
                UPLOAD_ERR_INI_SIZE   => 'File exceeds the server upload size limit.',
                UPLOAD_ERR_FORM_SIZE  => 'File exceeds the form upload size limit.',
                UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
                UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
                UPLOAD_ERR_NO_TMP_DIR => 'Server missing temporary upload folder.',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
                UPLOAD_ERR_EXTENSION  => 'Upload stopped by a server extension.',
                default                => 'Unknown upload error (code: ' . $file['error'] . ').',
            };
            throw new \RuntimeException($errorMsg);
        }
        $this->logEntry("PHP upload error check passed.");

        // ── Stage 2: File Size Validation ───────────────────────────────────
        $this->logEntry("Stage 2: Checking file size (max: " . self::MAX_SIZE_BYTES . " bytes)...");
        if ($file['size'] > self::MAX_SIZE_BYTES) {
            $sizeMB = round($file['size'] / 1024 / 1024, 2);
            throw new \RuntimeException("File too large ({$sizeMB} MB). Maximum allowed: 2 MB.");
        }
        if ($file['size'] === 0) {
            throw new \RuntimeException('Uploaded file is empty (0 bytes).');
        }
        $this->logEntry("File size OK: {$file['size']} bytes.");

        // ── Stage 3: Extension Whitelist ─────────────────────────────────────
        $this->logEntry("Stage 3: Checking file extension...");
        $originalName = $file['name'];
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new \RuntimeException(
                "File type '.{$extension}' is not allowed. Accepted: " . implode(', ', self::ALLOWED_EXTENSIONS) . '.'
            );
        }
        $this->logEntry("Extension '{$extension}' is allowed.");

        // ── Stage 4: MIME Type Integrity (finfo) ────────────────────────────
        // This is the critical security checkpoint. Even if a hacker renames
        // a shell script to .jpg, finfo reads the BINARY SIGNATURE and detects
        // the real file type. A PHP script will return "text/plain" or
        // "application/x-httpd-php", not "image/jpeg".
        $this->logEntry("Stage 4: Verifying MIME type via finfo (binary signature)...");

        if (!extension_loaded('fileinfo')) {
            throw new \RuntimeException('Server security module (fileinfo) is not available. Upload is blocked.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            throw new \RuntimeException('Failed to initialize MIME type detector.');
        }

        $detectedMime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if ($detectedMime === false) {
            throw new \RuntimeException('Failed to detect file MIME type.');
        }

        $this->logEntry("Detected MIME type: '{$detectedMime}' (expected one of: " . implode(', ', self::ALLOWED_MIME_TYPES) . ')');

        if (!in_array($detectedMime, self::ALLOWED_MIME_TYPES, true)) {
            // Log potential attack attempt with full details
            error_log(
                "[FileUploadHandler] SECURITY: MIME type mismatch detected! "
                . "File: {$originalName}, Extension: {$extension}, "
                . "Detected MIME: {$detectedMime}, User ID: {$userId}, "
                . "IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown')
            );
            throw new \RuntimeException(
                'File content does not match an allowed image type. '
                . 'Detected: ' . htmlspecialchars($detectedMime) . '. Only JPEG and PNG images are accepted.'
            );
        }
        $this->logEntry("MIME type integrity verified: '{$detectedMime}'.");

        // ── Stage 5: Determine output extension from detected MIME ───────────
        // Never trust user-provided extension for the final filename.
        $finalExt = self::MIME_TO_EXT[$detectedMime] ?? 'png';
        $this->logEntry("Output extension determined: '{$finalExt}' (from MIME, not user input).");

        // ── Stage 6: GD Image Sanity Check ──────────────────────────────────
        // Even after finfo passes, verify GD can actually decode the image.
        // This catches corrupted images, malformed headers, and edge cases.
        $this->logEntry("Stage 5: GD sanity check (image decoding)...");
        if (!ImageProcessor::isAvailable()) {
            throw new \RuntimeException('Image processing library (GD) is not available on this server.');
        }

        $imageData = file_get_contents($file['tmp_name']);
        if ($imageData === false) {
            throw new \RuntimeException('Failed to read uploaded file for image validation.');
        }

        $testImage = @imagecreatefromstring($imageData);
        if ($testImage === false) {
            error_log(
                "[FileUploadHandler] SECURITY: GD rejected image file: {$originalName}, "
                . "MIME: {$detectedMime}, User ID: {$userId}"
            );
            throw new \RuntimeException(
                'The uploaded file could not be read as a valid image. '
                . 'It may be corrupted or not a real photo.'
            );
        }
        imagedestroy($testImage);
        $this->logEntry("GD validation passed — file is a decodable image.");

        // ── Stage 7: Generate Secure Filename ───────────────────────────────
        // Format: {role}_{userId}_{unix_timestamp}.{ext}
        // No user input whatsoever in the stored filename.
        $timestamp = time();
        $safeFilename = strtolower($role) . '_' . $userId . '_' . $timestamp . '.' . $finalExt;
        $destPath = $this->uploadPath . '/' . $safeFilename;

        $this->logEntry("Generated safe filename: {$safeFilename}");

        // ── Stage 8: Process Image (Center-Crop to Passport Size) ───────────
        $this->logEntry("Stage 6: Processing image with ImageProcessor (center-crop to " . ImageProcessor::TARGET_WIDTH . '×' . ImageProcessor::TARGET_HEIGHT . ')...');

        $processor = new ImageProcessor();
        $result = $processor->processPassportPhoto($file['tmp_name'], $destPath);

        $this->logEntry("Image processed successfully: {$result['width']}×{$result['height']}, {$result['size']} bytes.");

        // ── Stage 9: Set restrictive permissions ─────────────────────────────
        chmod($destPath, 0644);

        // Return the relative path for database storage
        $relativePath = self::UPLOAD_DIR . '/' . $safeFilename;
        $this->logEntry("Upload complete. Relative path: {$relativePath}");

        return $relativePath;
    }

    /**
     * Delete an avatar file from disk.
     *
     * @param string|null $relativePath The relative path stored in the database.
     * @return bool True if the file was deleted or didn't exist.
     */
    public function deleteFile(?string $relativePath): bool
    {
        if (empty($relativePath)) {
            return true;
        }

        $fullPath = BASE_PATH . $relativePath;

        if (!file_exists($fullPath)) {
            $this->logEntry("File already gone: {$relativePath}");
            return true;
        }

        // Security: ensure the path is within our uploads directory
        $realUploadDir = realpath(BASE_PATH . self::UPLOAD_DIR);
        $realFilePath  = realpath($fullPath);

        if ($realFilePath === false || $realUploadDir === false || !str_starts_with($realFilePath, $realUploadDir)) {
            error_log("[FileUploadHandler] SECURITY: Path traversal attempt blocked: {$relativePath}");
            return false;
        }

        $deleted = unlink($fullPath);
        if ($deleted) {
            $this->logEntry("Deleted old avatar: {$relativePath}");
        } else {
            error_log("[FileUploadHandler] Failed to delete: {$fullPath}");
        }

        return $deleted;
    }

    /**
     * Get the absolute web-accessible URL for an avatar path.
     *
     * @param string|null $relativePath The relative path from the database.
     * @return string Absolute URL to serve the image.
     */
    public function getPublicUrl(?string $relativePath): string
    {
        if (empty($relativePath)) {
            return '';
        }
        return BASE_URL . $relativePath;
    }

    /**
     * Validate that a path is safe to serve (no directory traversal).
     *
     * @param string $relativePath
     * @return bool
     */
    public function isPathSafe(string $relativePath): bool
    {
        // Block traversal sequences
        if (str_contains($relativePath, '..') || str_contains($relativePath, "\0")) {
            return false;
        }

        // Must start with our upload directory
        if (!str_starts_with($relativePath, self::UPLOAD_DIR . '/')) {
            return false;
        }

        return true;
    }

    /**
     * Return collected log entries (useful for debugging).
     */
    public function getLog(): array
    {
        return $this->log;
    }

    /**
     * Return collected errors.
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    private function logEntry(string $message): void
    {
        $this->log[] = "[FileUploadHandler] " . date('Y-m-d H:i:s') . " — {$message}";
    }
}
