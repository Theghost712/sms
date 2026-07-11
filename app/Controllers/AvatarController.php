<?php
/**
 * AvatarController - Handles profile photo upload and deletion via AJAX.
 *
 * Endpoints (called via index.php routing):
 *   POST /?route=avatar-upload  — Upload a new profile photo (multipart/form-data)
 *   POST /?route=avatar-delete  — Delete current profile photo (JSON body)
 *
 * Both endpoints:
 *   - Require authentication (enforced by index.php route guard)
 *   - Require CSRF token validation
 *   - Return JSON responses for AJAX consumption
 *
 * Security controls:
 *   - Only Student, Teacher, and Admin roles can upload
 *   - Users can only upload/modify their OWN photo
 *   - All validation happens in FileUploadHandler (defense-in-depth)
 *   - Old files are automatically cleaned up when replacing
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Services\FileUploadHandler;
use App\Repositories\UserRepository;
use App\Utils\SecurityUtils;
use App\Utils\SessionManager;
use App\Utils\ActivityLogger;

class AvatarController
{
    private UserRepository $userRepo;
    private SecurityUtils $security;
    private SessionManager $session;
    private ActivityLogger $logger;

    public function __construct(SecurityUtils $security)
    {
        $this->security = $security;
        $this->userRepo = new UserRepository($security);
        $this->session  = new SessionManager();
        $this->logger   = new ActivityLogger();
    }

    /**
     * POST /?route=avatar-upload
     *
     * Accepts multipart/form-data with:
     *   - file field: "avatar" (JPEG or PNG, max 2MB)
     *   - hidden field: "csrf_token"
     *
     * Returns JSON:
     *   { success: true, avatar_url: "/uploads/avatars/student_83_xxx.jpg", message: "..." }
     *   { success: false, error: "..." }
     */
    public function upload(): void
    {
        header('Content-Type: application/json');

        try {
            // ── Authentication check ────────────────────────────────────────
            $user = $this->session->getUser();
            if (!$user) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required.']);
                exit;
            }

            // ── CSRF validation ─────────────────────────────────────────────
            $csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!$this->security->validateCSRFToken($csrfToken)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Invalid security token. Please refresh and try again.']);
                exit;
            }

            // ── Method validation ───────────────────────────────────────────
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
                exit;
            }

            // ── File presence check ─────────────────────────────────────────
            if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] === UPLOAD_ERR_NO_FILE) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'No file was selected. Please choose a photo.']);
                exit;
            }

            $userId = (int)$user['id'];
            $role   = $user['role'] ?? 'Student';

            // ── Role authorization (Students, Teachers, and Admins) ─────────
            $allowedRoles = ['Student', 'Teacher', 'Admin'];
            if (!in_array($role, $allowedRoles, true)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Your account role does not allow photo uploads.']);
                exit;
            }

            error_log("[AvatarController] Upload initiated by user {$userId} ({$role})");

            // ── Delete old photo if replacing ───────────────────────────────
            $uploader = new FileUploadHandler();
            $existingUser = $this->userRepo->findById($userId);
            if ($existingUser && !empty($existingUser->getProfilePhoto())) {
                $oldPath = $existingUser->getProfilePhoto();
                $uploader->deleteFile($oldPath);
                error_log("[AvatarController] Old photo removed: {$oldPath}");
            }

            // ── Process upload through security pipeline ────────────────────
            $relativePath = $uploader->processUpload($_FILES['avatar'], $userId, $role);

            // ── Update database ─────────────────────────────────────────────
            $this->userRepo->update($userId, ['profile_photo' => $relativePath]);

            // ── Update session cache so the UI reflects the new photo ────────
            $updatedUser = $this->userRepo->findById($userId);
            if ($updatedUser) {
                $this->session->setUser($updatedUser->toArray());
            }

            // ── Audit log ───────────────────────────────────────────────────
            $this->logger->log($userId, 'AVATAR_UPLOADED', 'User uploaded a new profile photo: ' . basename($relativePath));

            // ── Return success response ─────────────────────────────────────
            $avatarUrl = $uploader->getPublicUrl($relativePath) . '?v=' . time();

            // Log the full pipeline for debugging
            foreach ($uploader->getLog() as $entry) {
                error_log($entry);
            }

            echo json_encode([
                'success'    => true,
                'avatar_url' => $avatarUrl,
                'message'    => 'Profile photo uploaded successfully!',
            ]);

        } catch (\RuntimeException $e) {
            error_log("[AvatarController] Upload failed: " . $e->getMessage());
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);

        } catch (\Throwable $e) {
            error_log("[AvatarController] Unexpected error: " . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'An unexpected error occurred. Please try again.']);
        }

        exit;
    }

    /**
     * POST /?route=avatar-delete
     *
     * Accepts JSON body: { csrf_token: "..." }
     *
     * Returns JSON:
     *   { success: true, message: "..." }
     *   { success: false, error: "..." }
     */
    public function delete(): void
    {
        header('Content-Type: application/json');

        try {
            // ── Authentication check ────────────────────────────────────────
            $user = $this->session->getUser();
            if (!$user) {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Authentication required.']);
                exit;
            }

            // ── CSRF validation (accept from POST body or header) ───────────
            $input = json_decode(file_get_contents('php://input'), true) ?? [];
            $csrfToken = $input['csrf_token'] ?? $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!$this->security->validateCSRFToken($csrfToken)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Invalid security token.']);
                exit;
            }

            // ── Method validation ───────────────────────────────────────────
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
                exit;
            }

            $userId = (int)$user['id'];

            // ── Find and delete current photo ───────────────────────────────
            $existingUser = $this->userRepo->findById($userId);
            if (!$existingUser || empty($existingUser->getProfilePhoto())) {
                echo json_encode(['success' => true, 'message' => 'No photo to remove.']);
                exit;
            }

            $oldPath = $existingUser->getProfilePhoto();
            $uploader = new FileUploadHandler();
            $deleted = $uploader->deleteFile($oldPath);

            // ── Update database (set to null) ───────────────────────────────
            $this->userRepo->update($userId, ['profile_photo' => null]);

            // ── Update session cache ────────────────────────────────────────
            $updatedUser = $this->userRepo->findById($userId);
            if ($updatedUser) {
                $this->session->setUser($updatedUser->toArray());
            }

            // ── Audit log ───────────────────────────────────────────────────
            $this->logger->log($userId, 'AVATAR_DELETED', 'User deleted their profile photo');

            echo json_encode([
                'success' => true,
                'message' => 'Profile photo removed successfully.',
            ]);

        } catch (\Throwable $e) {
            error_log("[AvatarController] Delete error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Failed to remove photo. Please try again.']);
        }

        exit;
    }
}
