import { csrf } from './i18n';

// Theme: light | dark | auto. Saved per user on the server, and in localStorage for guests.
const media = window.matchMedia('(prefers-color-scheme: dark)');

export function applyTheme(theme) {
    const resolved = theme === 'auto' ? (media.matches ? 'dark' : 'light') : theme;
    document.documentElement.setAttribute('data-bs-theme', resolved);
    document.documentElement.dataset.themePreference = theme;

    document.querySelectorAll('[data-theme-value]').forEach((el) => {
        el.classList.toggle('active', el.dataset.themeValue === theme);
        el.setAttribute('aria-pressed', el.dataset.themeValue === theme ? 'true' : 'false');
    });

    const icon = document.querySelector('[data-theme-icon]');
    if (icon) {
        icon.className = `bi bi-${resolved === 'dark' ? 'moon-stars' : 'sun'}`;
    }
}

export function initTheme() {
    const current = document.documentElement.dataset.themePreference || 'light';
    applyTheme(current);

    media.addEventListener('change', () => {
        if (document.documentElement.dataset.themePreference === 'auto') {
            applyTheme('auto');
        }
    });

    document.querySelectorAll('[data-theme-value]').forEach((el) => {
        el.addEventListener('click', () => {
            const theme = el.dataset.themeValue;
            applyTheme(theme);
            localStorage.setItem('mk-theme', theme);

            const url = document.body.dataset.themeUrl;
            if (url) {
                fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify({ theme }),
                });
            }
        });
    });
}
