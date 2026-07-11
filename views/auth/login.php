<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <?php include VIEW_PATH . '/layouts/theme-head.php'; ?>
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>Login - School Management System</title>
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
                <h1 class="login-title">School Manager</h1>
                <p class="login-subtitle">Sign in to your account</p>
            </div>

            <?php if (!empty($flashMessages['error'])): ?>
                <?php foreach ($flashMessages['error'] as $error): ?>
                    <div class="alert alert-error" style="animation:shakeX 0.4s ease;">
                        <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if (!empty($flashMessages['success'])): ?>
                <?php foreach ($flashMessages['success'] as $success): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <form method="POST" action="/?route=login" class="mobile-form" id="loginForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                <input type="hidden" name="cf-turnstile-response" id="turnstileToken" value="">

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

                <?php if (defined('TURNSTILE_ENABLED') && TURNSTILE_ENABLED): ?>
                <div class="form-group" style="margin-bottom: var(--spacing-sm);">
                    <div class="cf-turnstile" 
                         data-sitekey="<?php echo htmlspecialchars(TURNSTILE_SITE_KEY); ?>" 
                         data-theme="auto"
                         data-callback="onTurnstileSuccess"
                         data-error-callback="onTurnstileError"
                         data-expired-callback="onTurnstileExpired"
                         data-timeout-callback="onTurnstileTimeout"></div>
                    <div id="turnstileStatus" style="font-size:12px;margin-top:4px;text-align:center;display:none;"></div>
                </div>
                <?php endif; ?>

                <button type="submit" class="btn btn-primary btn-full" id="loginBtn" <?php if (defined('TURNSTILE_ENABLED') && TURNSTILE_ENABLED): ?>disabled<?php endif; ?>>
                    <span id="btnText">Sign In</span>
                    <span id="btnLoading" style="display:none;">
                        <span class="spinner-small"></span> Signing in...
                    </span>
                </button>

                <?php if (defined('TURNSTILE_ENABLED') && TURNSTILE_ENABLED): ?>
                <p id="turnstileHint" style="text-align:center;font-size:12px;color:var(--text-secondary);margin-top:var(--spacing-xs);">
                    Please complete the security verification above
                </p>
                <?php endif; ?>

                <div style="text-align: center; margin-top: var(--spacing-sm);">
                    <a href="/?route=forgot-password" style="color: var(--danger); text-decoration: none; font-size: var(--font-size-sm);">
                        Forgot Password?
                    </a>
                </div>

                <div style="text-align: center; margin-top: var(--spacing-sm);">
                    <a href="/?route=register" style="color: var(--primary); text-decoration: none;">
                        Don't have an account? Register here
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="<?= asset('/assets/js/mobile-gestures.js') ?>"></script>
    <script src="<?= asset('/assets/js/theme-toggle.js') ?>"></script>

    <?php if (defined('TURNSTILE_ENABLED') && TURNSTILE_ENABLED): ?>
    <script>
    (function() {
        'use strict';

        var loginBtn   = document.getElementById('loginBtn');
        var btnText    = document.getElementById('btnText');
        var btnLoading = document.getElementById('btnLoading');
        var statusEl   = document.getElementById('turnstileStatus');
        var hintEl     = document.getElementById('turnstileHint');
        var tokenInput = document.getElementById('turnstileToken');
        var form       = document.getElementById('loginForm');
        var tokenReady = false;
        var tokenValue = '';

        window.onTurnstileSuccess = function(token) {
            tokenReady = true;
            tokenValue = token;
            tokenInput.value = token;
            loginBtn.disabled = false;
            if (statusEl) { statusEl.style.display = 'none'; }
            if (hintEl) { hintEl.textContent = 'Verification complete ✓'; hintEl.style.color = 'var(--secondary)'; }
        };

        window.onTurnstileError = function() {
            tokenReady = false;
            tokenValue = '';
            tokenInput.value = '';
            loginBtn.disabled = true;
            if (statusEl) { statusEl.textContent = 'Verification failed — please refresh the page'; statusEl.style.color = 'var(--danger)'; statusEl.style.display = 'block'; }
            if (hintEl) { hintEl.textContent = 'Verification failed — please refresh the page'; hintEl.style.color = 'var(--danger)'; }
        };

        window.onTurnstileExpired = function() {
            tokenReady = false;
            tokenValue = '';
            tokenInput.value = '';
            loginBtn.disabled = true;
            if (statusEl) { statusEl.textContent = 'Verification expired — please complete again'; statusEl.style.color = '#b45309'; statusEl.style.display = 'block'; }
            if (hintEl) { hintEl.textContent = 'Verification expired — please complete again'; hintEl.style.color = '#b45309'; }
            if (typeof turnstile !== 'undefined') { turnstile.render('.cf-turnstile', { sitekey: '<?php echo htmlspecialchars(TURNSTILE_SITE_KEY); ?>' }); }
        };

        window.onTurnstileTimeout = function() {
            onTurnstileError();
            if (statusEl) { statusEl.textContent = 'Verification timed out — please refresh the page'; statusEl.style.display = 'block'; }
        };

        form.addEventListener('submit', function(e) {
            if (!tokenReady || !tokenInput.value) {
                e.preventDefault();
                if (hintEl) { hintEl.textContent = 'Please complete the security verification first'; hintEl.style.color = 'var(--danger)'; hintEl.style.fontWeight = 'bold'; }
                return false;
            }
            loginBtn.disabled = true;
            btnText.style.display = 'none';
            btnLoading.style.display = 'inline-flex';
        });

        setTimeout(function() {
            if (!tokenReady && typeof window._turnstileFailed !== 'undefined') {
                if (statusEl) { statusEl.textContent = 'Security verification could not load — please refresh the page'; statusEl.style.color = 'var(--danger)'; statusEl.style.display = 'block'; }
            }
        }, 8000);
    })();
    </script>
    <?php endif; ?>
</body>
</html>
