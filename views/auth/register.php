<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#4A90E2">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Register - School Management System</title>
    <link rel="stylesheet" href="/assets/css/mobile-first.css">
    <link rel="stylesheet" href="/assets/css/responsive-components.css">
</head>
<body class="safe-area-inset">
    <div class="app-container">
        <div class="login-container">
            <div class="login-header">
                <div class="login-logo">📚</div>
                <h1 class="login-title">Create Account</h1>
                <p class="login-subtitle">Join the School Management System</p>
            </div>

            <?php if (isset($flashMessages['error'])): ?>
                <?php foreach ($flashMessages['error'] as $error): ?>
                    <div class="alert alert-error">
                        <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <form method="POST" action="/?route=register" class="mobile-form">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                
                <div class="form-group">
                    <label class="form-label" for="name">Full Name</label>
                    <input type="text" 
                           id="name" 
                           name="name" 
                           class="form-input" 
                           placeholder="Enter your full name"
                           required 
                           autocomplete="name">
                </div>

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
                           placeholder="Minimum 8 characters"
                           required 
                           autocomplete="new-password"
                           minlength="8">
                </div>

                <div class="form-group">
                    <label class="form-label" for="role">Role</label>
                    <select id="role" name="role" class="form-input" required>
                        <option value="">Select your role</option>
                        <option value="Student">Student</option>
                        <option value="Teacher">Teacher</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary btn-full">
                    Create Account
                </button>

                <div style="text-align: center; margin-top: var(--spacing-md);">
                    <a href="/?route=login" style="color: var(--primary); text-decoration: none;">
                        Already have an account? Sign in
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="/assets/js/mobile-gestures.js"></script>
</body>
</html>
