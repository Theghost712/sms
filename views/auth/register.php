<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <?php include VIEW_PATH . '/layouts/theme-head.php'; ?>
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title>Register - School Management System</title>
    <?php if (defined('TURNSTILE_ENABLED') && TURNSTILE_ENABLED): ?>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer
            onerror="window._turnstileFailed=true"></script>
    <?php endif; ?>
</head>
<body class="safe-area-inset">
    <div class="app-container">
        <div class="login-container">
            <div style="position:absolute;top:12px;right:12px;z-index:10;">
                <button class="theme-toggle" id="themeToggle" aria-label="Toggle theme" style="background:var(--light);">☀️</button>
            </div>
            <div class="login-header">
                <div class="login-logo">📚</div>
                <h1 class="login-title">Create Account</h1>
                <p class="login-subtitle">Join the School Management System</p>
            </div>

            <?php if (!empty($flashMessages['error'])): ?>
                <?php foreach ($flashMessages['error'] as $error): ?>
                    <div class="alert alert-error" style="animation:shakeX 0.4s ease;">
                        <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <form method="POST" action="/?route=register" class="mobile-form" id="registerForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                <input type="hidden" name="cf-turnstile-response" id="turnstileToken" value="">
                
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
                    </select>
                </div>

                <?php if (defined('TURNSTILE_ENABLED') && TURNSTILE_ENABLED): ?>
                <div class="form-group" style="margin-bottom: var(--spacing-sm);">
                    <div class="cf-turnstile" 
                         data-sitekey="<?php echo htmlspecialchars(TURNSTILE_SITE_KEY); ?>" 
                         data-theme="auto"
                         data-callback="onTurnstileSuccess"
                         data-error-callback="onTurnstileError"
                         data-expired-callback="onTurnstileExpired"></div>
                    <div id="turnstileStatus" style="font-size:12px;margin-top:4px;text-align:center;display:none;"></div>
                </div>
                <?php endif; ?>

                <button type="submit" class="btn btn-primary btn-full" id="submitBtn" <?php if (defined('TURNSTILE_ENABLED') && TURNSTILE_ENABLED): ?>disabled<?php endif; ?>>
                    <span id="btnText">Create Account</span>
                    <span id="btnLoading" style="display:none;">
                        <span class="spinner-small"></span> Creating account...
                    </span>
                </button>

                <?php if (defined('TURNSTILE_ENABLED') && TURNSTILE_ENABLED): ?>
                <p id="turnstileHint" style="text-align:center;font-size:12px;color:var(--text-secondary);margin-top:var(--spacing-xs);">
                    Please complete the security verification above
                </p>
                <?php endif; ?>

                <div style="text-align: center; margin-top: var(--spacing-md);">
                    <a href="/?route=login" style="color: var(--primary); text-decoration: none;">
                        Already have an account? Sign in
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="<?php echo asset('/assets/js/mobile-gestures.js'); ?>"></script>
    <script src="<?php echo asset('/assets/js/theme-toggle.js'); ?>"></script>

    <?php if (defined('TURNSTILE_ENABLED') && TURNSTILE_ENABLED): ?>
    <script>
    (function() {
        'use strict';
        var submitBtn  = document.getElementById('submitBtn');
        var btnText    = document.getElementById('btnText');
        var btnLoading = document.getElementById('btnLoading');
        var statusEl   = document.getElementById('turnstileStatus');
        var hintEl     = document.getElementById('turnstileHint');
        var tokenInput = document.getElementById('turnstileToken');
        var form       = document.getElementById('registerForm');
        var tokenReady = false;

        window.onTurnstileSuccess = function(token) {
            tokenReady = true;
            tokenInput.value = token;
            submitBtn.disabled = false;
            if (statusEl) statusEl.style.display = 'none';
            if (hintEl) { hintEl.textContent = 'Verification complete ✓'; hintEl.style.color = 'var(--secondary)'; }
        };
        window.onTurnstileError = function() {
            tokenReady = false; tokenInput.value = ''; submitBtn.disabled = true;
            if (statusEl) { statusEl.textContent = 'Verification failed — please refresh'; statusEl.style.color = 'var(--danger)'; statusEl.style.display = 'block'; }
        };
        window.onTurnstileExpired = function() {
            tokenReady = false; tokenInput.value = ''; submitBtn.disabled = true;
            if (statusEl) { statusEl.textContent = 'Verification expired — please complete again'; statusEl.style.color = '#b45309'; statusEl.style.display = 'block'; }
        };
        form.addEventListener('submit', function(e) {
            if (!tokenReady || !tokenInput.value) { e.preventDefault(); if (hintEl) { hintEl.textContent = 'Please complete the security verification first'; hintEl.style.color = 'var(--danger)'; } return false; }
            submitBtn.disabled = true; btnText.style.display = 'none'; btnLoading.style.display = 'inline-flex';
        });
    })();
    </script>
    <?php endif; ?>
</body>
</html>
