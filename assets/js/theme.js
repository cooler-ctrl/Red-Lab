/**
 * RedLab appearance preference.
 * Defaults to dark theme and persists the choice in localStorage.
 */
(function () {
    'use strict';

    const STORAGE_KEY = 'redlab-theme';
    const root = document.documentElement;

    function getTheme() {
        try {
            return localStorage.getItem(STORAGE_KEY) === 'light' ? 'light' : 'dark';
        } catch (error) {
            return 'dark';
        }
    }

    function applyTheme(theme) {
        root.dataset.theme = theme;
        try {
            localStorage.setItem(STORAGE_KEY, theme);
        } catch (error) {
            // Theme still applies for the current session when storage is unavailable.
        }

        document.querySelectorAll('.theme-toggle').forEach((toggle) => {
            updateToggle(toggle, theme);
        });
    }

    function updateToggle(button, theme) {
        const dark = theme === 'dark';
        const label = dark ? 'Switch to light theme' : 'Switch to dark theme';
        button.setAttribute('aria-pressed', String(dark));
        button.setAttribute('aria-label', label);
        button.title = label;

        if (button.dataset.iconStyle === 'lucide') {
            button.innerHTML = dark
                ? '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>'
                : '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>';
            return;
        }

        button.innerHTML = dark
            ? '<i class="fas fa-sun" aria-hidden="true"></i>'
            : '<i class="fas fa-moon" aria-hidden="true"></i>';
    }

    root.dataset.theme = getTheme();

    document.addEventListener('DOMContentLoaded', function () {
        const existingToggles = document.querySelectorAll('.theme-toggle');
        if (existingToggles.length > 0) {
            existingToggles.forEach((button) => {
                updateToggle(button, root.dataset.theme || 'dark');
                button.addEventListener('click', function () {
                    applyTheme(root.dataset.theme === 'dark' ? 'light' : 'dark');
                });
            });
            return;
        }

        const editorBar = document.querySelector('.editor-topbar .topbar-right');
        const topbar = document.querySelector('body:not(.editor-page) .topbar-right');
        const publicNav = document.querySelector('.home-nav');
        const authPage = document.querySelector('body.auth-page');
        const host = editorBar || topbar || publicNav || authPage;

        if (!host) return;

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'theme-toggle';
        updateToggle(button, root.dataset.theme || 'dark');
        button.addEventListener('click', function () {
            applyTheme(root.dataset.theme === 'dark' ? 'light' : 'dark');
        });

        if (host === publicNav) {
            host.insertBefore(button, host.firstChild);
        } else {
            host.appendChild(button);
        }
    });
})();
