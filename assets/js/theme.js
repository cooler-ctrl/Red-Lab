/**
 * RedLab appearance preference.
 * The selected theme is kept in this browser and applied before the CSS loads.
 */
(function () {
    'use strict';

    const STORAGE_KEY = 'redlab-theme';
    const root = document.documentElement;

    function getTheme() {
        try {
            return localStorage.getItem(STORAGE_KEY) === 'dark' ? 'dark' : 'light';
        } catch (error) {
            return 'light';
        }
    }

    function applyTheme(theme) {
        root.dataset.theme = theme;
        try {
            localStorage.setItem(STORAGE_KEY, theme);
        } catch (error) {
            // The theme still applies for this page when storage is unavailable.
        }

        const toggle = document.querySelector('.theme-toggle');
        if (toggle) updateToggle(toggle, theme);
    }

    function updateToggle(button, theme) {
        const dark = theme === 'dark';
        button.setAttribute('aria-pressed', String(dark));
        button.setAttribute('aria-label', dark ? 'Kalo te temë të çelët' : 'Kalo te temë të errët');
        button.title = dark ? 'Kalo te tema e çelët' : 'Kalo te tema e errët';
        button.innerHTML = dark
            ? '<i class="fas fa-sun" aria-hidden="true"></i><span class="theme-toggle-label">Tema e çelët</span>'
            : '<i class="fas fa-moon" aria-hidden="true"></i><span class="theme-toggle-label">Tema e errët</span>';
    }

    root.dataset.theme = getTheme();

    document.addEventListener('DOMContentLoaded', function () {
        const editorBar = document.querySelector('.editor-topbar .topbar-right');
        const topbar = document.querySelector('body:not(.editor-page) .topbar-right');
        const publicNav = document.querySelector('.home-nav');
        const authPage = document.querySelector('body.auth-page');
        const host = editorBar || topbar || publicNav || authPage;

        if (!host) return;

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'theme-toggle';
        updateToggle(button, root.dataset.theme || 'light');
        button.addEventListener('click', function () {
            applyTheme(root.dataset.theme === 'dark' ? 'light' : 'dark');
        });

        if (host === authPage) {
            host.appendChild(button);
        } else if (host === publicNav) {
            host.insertBefore(button, host.firstChild);
        } else {
            host.appendChild(button);
        }
    });
})();
