<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <?php include VIEW_PATH . '/layouts/theme-head.php'; ?>
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Forgot Password - School Management System</title>
</head>
<body class="safe-area-inset">
    <div class="app-container">
        <div class="login-container">
            <div style="position:absolute;top:12px;right:12px;z-index:10;">
                <button class="theme-toggle" id="themeToggle" aria-label="Toggle theme" style="background:var(--light);">☀️</button>
            </div>
            <div class="login-header">
                <div class="login-logo">🔑</div>
                <h1 class="login-title">Forgot Password</h1>
                <p class="login-subtitle">Enter your email to receive a reset link</p>
            </div>

            <?php if (isset($flashMessages['error'])): ?>
                <?php foreach ($flashMessages['error'] as $error): ?>
                    <div class="alert alert-error">
                        <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if (isset($flashMessages['success'])): ?>
                <?php foreach ($flashMessages['success'] as $success): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <form method="POST" action="/?route=forgot-password" class="mobile-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">

                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input type="email"
                           id="email"
                           name="email"
                           class="form-input"
                           placeholder="Enter your registered email"
                           required
                           autocomplete="email"
                           inputmode="email">
                </div>

                <button type="submit" class="btn btn-primary btn-full">
                    Send Reset Link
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
