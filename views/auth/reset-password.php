<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <?php include VIEW_PATH . '/layouts/theme-head.php'; ?>
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Reset Password - School Management System</title>
</head>
<body class="safe-area-inset">
    <div class="app-container">
        <div class="login-container">
            <div style="position:absolute;top:12px;right:12px;z-index:10;">
                <button class="theme-toggle" id="themeToggle" aria-label="Toggle theme" style="background:var(--light);">☀️</button>
            </div>
            <div class="login-header">
                <div class="login-logo">🔐</div>
                <h1 class="login-title">Reset Password</h1>
                <p class="login-subtitle">Enter your new password</p>
            </div>

            <?php if (isset($flashMessages['error'])): ?>
                <?php foreach ($flashMessages['error'] as $error): ?>
                    <div class="alert alert-error">
                        <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <form method="POST" action="/?route=reset-password" class="mobile-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

                <div class="form-group">
                    <label class="form-label" for="password">New Password</label>
                    <input type="password"
                           id="password"
                           name="password"
                           class="form-input"
                           placeholder="Minimum 8 characters"
                           required
                           autocomplete="new-password"
                           minlength="8">
                </div>

                <button type="submit" class="btn btn-primary btn-full">
                    Reset Password
                </button>

                <div style="text-align: center; margin-top: var(--spacing-md);">
                    <a href="/?route=login" style="color: var(--primary); text-decoration: none;">
                        Back to Login
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="<?php echo asset('/assets/js/app.js'); ?>"></script>
    <script src="<?php echo asset('/assets/js/theme-toggle.js'); ?>"></script>
</body>
</html>
