<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#4A90E2">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>Login - School Management System</title>
    <link rel="stylesheet" href="/assets/css/mobile-first.css">
    <link rel="stylesheet" href="/assets/css/responsive-components.css">
</head>
<body class="safe-area-inset">
    <div class="app-container">
        <div class="login-container">
            <div class="login-header">
                <div class="login-logo">📚</div>
                <h1 class="login-title">School Manager</h1>
                <p class="login-subtitle">Sign in to your account</p>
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

            <form method="POST" action="/?route=login" class="mobile-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                
                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input type="email" 
                           id="email" 
                           name="email" 
                           class="form-input" 
                           placeholder="Enter your email"
                           required 
                           autocomplete="email"
                           inputmode="email">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" 
                           id="password" 
                           name="password" 
                           class="form-input" 
                           placeholder="Enter your password"
                           required 
                           autocomplete="current-password">
                </div>

                <button type="submit" class="btn btn-primary btn-full">
                    Sign In
                </button>

                <div style="text-align: center; margin-top: var(--spacing-md);">
                    <a href="/?route=register" style="color: var(--primary); text-decoration: none;">
                        Don't have an account? Register here
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="/assets/js/mobile-gestures.js"></script>
</body>
</html>
