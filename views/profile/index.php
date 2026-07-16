<?php $pageTitle = 'Profile';
$backUrl = '/?route=dashboard'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <?php include VIEW_PATH . '/layouts/theme-head.php'; ?>
    <title>Profile - School Management</title>
</head>
<body class="safe-area-inset">
    <div class="app-container">
        <?php include VIEW_PATH . '/layouts/mobile-header.php'; ?>
        <main class="app-main">
            <div class="content-wrapper">
                <h2 style="margin-bottom:var(--spacing-md);">My Profile</h2>

                <?php if (!empty($flashMessages['success'])): ?>
                    <div class="toast show" style="position:static;margin-bottom:var(--spacing-sm);opacity:1;border-radius:var(--border-radius);background:var(--secondary);"><?php echo htmlspecialchars($flashMessages['success'][0]); ?></div>
                <?php endif; ?>
                <?php if (!empty($flashMessages['error'])): ?>
                    <div class="toast show" style="position:static;margin-bottom:var(--spacing-sm);opacity:1;border-radius:var(--border-radius);background:var(--danger);"><?php echo htmlspecialchars($flashMessages['error'][0]); ?></div>
                <?php endif; ?>

                <div class="mobile-card">
                    <div style="display:flex;align-items:center;gap:var(--spacing-md);margin-bottom:var(--spacing-md);">
                        <div class="user-avatar" style="width:60px;height:60px;font-size:24px;">
                            <?php echo htmlspecialchars(substr($userObj->getName(), 0, 1)); ?>
                        </div>
                        <div>
                            <h3><?php echo htmlspecialchars($userObj->getName()); ?></h3>
                            <p style="color:var(--text-secondary);"><?php echo htmlspecialchars($userObj->getEmail()); ?></p>
                            <span style="font-size:var(--font-size-xs);background:var(--primary);color:white;padding:2px 8px;border-radius:12px;"><?php echo htmlspecialchars($userObj->getRole()); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Profile Photo Upload Card -->
                <div class="mobile-card" style="margin-top:var(--spacing-md);">
                    <h3 style="margin-bottom:var(--spacing-md);">Profile Photo</h3>

                    <input type="hidden" id="csrf-token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">

                    <!-- Current Photo Display -->
                    <div class="avatar-upload-wrapper">
                        <div id="avatar-preview" class="avatar-preview-circle">
                            <?php
                            $photoPath = $userObj->getProfilePhoto();
                            $photoUrl = '';
                            if (!empty($photoPath)) {
                                $photoUrl = BASE_URL . $photoPath . '?v=' . time();
                            }
                            ?>
                            <?php if (!empty($photoUrl)): ?>
                                <img src="<?php echo htmlspecialchars($photoUrl); ?>" alt="Profile Photo" id="avatar-image" class="avatar-preview-img">
                            <?php else: ?>
                                <div id="avatar-placeholder" class="avatar-preview-placeholder">
                                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                                        <circle cx="12" cy="7" r="4"/>
                                    </svg>
                                    <span style="font-size:11px;margin-top:4px;">No photo</span>
                                </div>
                                <img src="" alt="Profile Photo" id="avatar-image" class="avatar-preview-img" style="display:none;">
                            <?php endif; ?>
                        </div>

                        <!-- Drag & Drop Zone -->
                        <div id="drop-zone" class="avatar-drop-zone" tabindex="0" role="button" aria-label="Upload profile photo. Click or drag a file here.">
                            <input type="file" id="avatar-input" name="avatar" accept="image/jpeg,image/png" class="sr-only" aria-label="Select a JPEG or PNG image">
                            <div class="drop-zone-content">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                    <circle cx="8.5" cy="8.5" r="1.5"/>
                                    <polyline points="21 15 16 10 5 21"/>
                                </svg>
                                <span class="drop-zone-text"><strong>Click to upload</strong> or drag & drop</span>
                                <span class="drop-zone-hint">JPEG or PNG &middot; Max 2MB &middot; Auto-cropped to passport size (400&times;500)</span>
                            </div>
                        </div>
                    </div>

                    <!-- Status Messages -->
                    <div id="upload-status" class="avatar-upload-status" style="display:none;"></div>

                    <!-- Action Buttons -->
                    <div id="upload-actions" style="display:none; margin-top:var(--spacing-sm); gap:var(--spacing-xs); display:none;">
                        <button type="button" id="btn-upload-confirm" class="btn btn-primary" disabled>
                            <span class="btn-text">Upload Photo</span>
                            <span class="btn-loading" style="display:none;">
                                <span class="spinner-small"></span> Processing...
                            </span>
                        </button>
                        <button type="button" id="btn-upload-cancel" class="btn btn-secondary">Cancel</button>
                    </div>

                    <?php if (!empty($photoUrl)): ?>
                    <button type="button" id="btn-delete-photo" class="btn btn-danger" style="margin-top:var(--spacing-sm);">
                        Remove Photo
                    </button>
                    <?php endif; ?>
                </div>

                <div class="mobile-card" style="margin-top:var(--spacing-md);">
                    <h3 style="margin-bottom:var(--spacing-md);">Update Profile</h3>
                    <form method="POST" action="/?route=profile" class="mobile-form">
                        <input type="hidden" name="action" value="update_profile">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                        <div class="form-group">
                            <label class="form-label" for="name">Full Name</label>
                            <input type="text" id="name" name="name" class="form-input" value="<?php echo htmlspecialchars($userObj->getName()); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="email">Email Address</label>
                            <input type="email" id="email" name="email" class="form-input" value="<?php echo htmlspecialchars($userObj->getEmail()); ?>" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-full">Update Profile</button>
                    </form>
                </div>

                <div class="mobile-card" style="margin-top:var(--spacing-md);">
                    <h3 style="margin-bottom:var(--spacing-md);">Change Password</h3>
                    <form method="POST" action="/?route=profile" class="mobile-form">
                        <input type="hidden" name="action" value="change_password">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
                        <div class="form-group">
                            <label class="form-label" for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" class="form-input" required minlength="8">
                        </div>
                        <button type="submit" class="btn btn-primary btn-full">Change Password</button>
                    </form>
                </div>
            </div>
        </main>
        <?php include VIEW_PATH . '/layouts/sidebar.php'; ?>
        <script src="<?php echo asset('/assets/js/avatar-upload.js'); ?>"></script>
        <?php include VIEW_PATH . '/layouts/mobile-footer.php'; ?>
