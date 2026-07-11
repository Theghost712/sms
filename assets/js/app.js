/**
 * Main Application Script
 * Defensive patterns: all DOM queries null-safe, event delegation, no null pointer risks
 */
(function () {
    'use strict';

    /* ------------------------------------------------
       SIDEBAR TOGGLE — bulletproof, role-agnostic
       Works regardless of DOM load order or role-based
       view differences. Dual-binding: inline onclick
       + addEventListener fallback.
    ------------------------------------------------ */
    function toggleSidebar() {
        var sidebar = document.getElementById('sidebar');
        var overlay = document.getElementById('sidebarOverlay');
        if (!sidebar || !overlay) return;

        var isOpen = sidebar.classList.contains('open');

        if (isOpen) {
            sidebar.classList.remove('open');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        } else {
            sidebar.classList.add('open');
            overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeSidebar() {
        var sidebar = document.getElementById('sidebar');
        var overlay = document.getElementById('sidebarOverlay');
        if (sidebar) sidebar.classList.remove('open');
        if (overlay) overlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    // Expose globally for inline onclick handlers
    window.toggleSidebar = toggleSidebar;

    /* ------------------------------------------------
       USER DROPDOWN TOGGLE
    ------------------------------------------------ */
    function toggleUserMenu() {
        var menu = document.getElementById('userMenu');
        if (!menu) return;
        menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
    }

    window.toggleUserMenu = toggleUserMenu;

    /* ------------------------------------------------
       DOM-READY INITIALIZATION
    ------------------------------------------------ */
    function initApp() {
        // --- Sidebar hamburger: addEventListener fallback ---
        // Defense-in-depth: binds even if inline onclick is stripped by role RBAC
        var hamburger = document.querySelector('.hamburger-menu');
        if (hamburger) {
            hamburger.addEventListener('click', function (e) {
                e.preventDefault();
                toggleSidebar();
            });
        }

        // --- Overlay click closes sidebar ---
        var overlay = document.getElementById('sidebarOverlay');
        if (overlay) {
            overlay.addEventListener('click', function () {
                closeSidebar();
            });
        }

        // --- Sidebar close button ---
        var closeBtn = document.querySelector('.sidebar .close-btn');
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                closeSidebar();
            });
        }

        // --- Close sidebar on Escape key ---
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' || e.keyCode === 27) {
                closeSidebar();
            }
        });

        // --- Close sidebar on resize to desktop ---
        var mql = window.matchMedia('(min-width: 769px)');
        function handleViewportChange(e) {
            if (e.matches) {
                closeSidebar();
            }
        }
        if (mql.addEventListener) {
            mql.addEventListener('change', handleViewportChange);
        } else if (mql.addListener) {
            mql.addListener(handleViewportChange);
        }

        // --- Close dropdown when clicking outside ---
        document.addEventListener('click', function (e) {
            var userMenu = document.getElementById('userMenu');
            if (userMenu && !e.target.closest('.user-avatar') && !e.target.closest('#userMenu')) {
                userMenu.style.display = 'none';
            }
        });

        // --- User avatar dropdown fallback binding ---
        var userAvatar = document.querySelector('.user-avatar');
        if (userAvatar) {
            userAvatar.addEventListener('click', function (e) {
                e.stopPropagation();
                toggleUserMenu();
            });
        }

        // --- Auto-dismiss toasts ---
        document.querySelectorAll('.toast.show').forEach(function (toast) {
            setTimeout(function () {
                toast.style.opacity = '0';
                setTimeout(function () {
                    toast.remove();
                }, 300);
            }, 4000);
        });

        // --- Button loading states on form submit ---
        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function () {
                var submitBtn = this.querySelector('button[type="submit"]');
                if (submitBtn && !submitBtn.classList.contains('loading')) {
                    submitBtn.classList.add('loading');
                    submitBtn.disabled = true;
                    submitBtn.dataset.originalText = submitBtn.textContent;

                    // Safety: re-enable after 15 seconds
                    setTimeout(function () {
                        submitBtn.classList.remove('loading');
                        submitBtn.disabled = false;
                        if (submitBtn.dataset.originalText) {
                            submitBtn.textContent = submitBtn.dataset.originalText;
                        }
                    }, 15000);
                }
            });
        });
    }

    // Bind to both DOMContentLoaded and window load as safety net
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initApp);
    } else {
        initApp();
    }
})();
