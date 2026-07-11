/**
 * Theme Toggle — Light/Dark Mode Switcher
 *
 * Architecture:
 * - Reads explicit user preference from localStorage ('sms-theme')
 * - Falls back to OS system preference via matchMedia
 * - Sets data-theme attribute on <html> for CSS variable switching
 * - Updates toggle button icon and theme-color meta tag
 * - Persists choice to localStorage for future visits
 * - Listens for OS theme changes when no explicit choice is saved
 *
 * Priority chain: localStorage > OS preference > light default
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'sms-theme';
    var root = document.documentElement;
    var toggleBtn = null;

    /* ------------------------------------------------
       RESOLVE INITIAL THEME
       Priority: localStorage > OS > light
    ------------------------------------------------ */
    function getInitialTheme() {
        var saved = localStorage.getItem(STORAGE_KEY);
        if (saved === 'dark' || saved === 'light') return saved;
        if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
            return 'dark';
        }
        return 'light';
    }

    /* ------------------------------------------------
       APPLY THEME TO DOM + META + BUTTON
    ------------------------------------------------ */
    function applyTheme(theme) {
        root.setAttribute('data-theme', theme);

        var meta = document.getElementById('theme-color-meta');
        if (meta) {
            meta.setAttribute('content', theme === 'dark' ? '#1A1A2E' : '#4A90E2');
        }

        if (toggleBtn) {
            toggleBtn.textContent = theme === 'dark' ? '\u2600\uFE0F' : '\uD83C\uDF19';
            toggleBtn.setAttribute('aria-label', theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
        }
    }

    /* ------------------------------------------------
       TOGGLE: flip and persist
    ------------------------------------------------ */
    function toggleTheme() {
        var current = root.getAttribute('data-theme') || getInitialTheme();
        var next = current === 'dark' ? 'light' : 'dark';
        localStorage.setItem(STORAGE_KEY, next);
        applyTheme(next);
    }

    /* ------------------------------------------------
       OS CHANGE LISTENER
       When user has NOT explicitly chosen, follow OS
    ------------------------------------------------ */
    function watchSystemPreference() {
        if (!window.matchMedia) return;
        var mq = window.matchMedia('(prefers-color-scheme: dark)');

        mq.addEventListener('change', function (e) {
            var saved = localStorage.getItem(STORAGE_KEY);
            if (!saved) {
                applyTheme(e.matches ? 'dark' : 'light');
            }
        });
    }

    /* ------------------------------------------------
       INIT
    ------------------------------------------------ */
    function init() {
        toggleBtn = document.getElementById('themeToggle');

        if (toggleBtn) {
            toggleBtn.addEventListener('click', toggleTheme);
        }

        applyTheme(getInitialTheme());
        watchSystemPreference();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
