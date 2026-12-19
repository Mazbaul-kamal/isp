// Registers the collector service worker on pages that ask for it (body[data-sw]).
export function initServiceWorker() {
    const url = document.body.dataset.sw;

    if (!url || !('serviceWorker' in navigator)) {
        return;
    }

    navigator.serviceWorker.register(url, { scope: document.body.dataset.swScope || '/' }).catch(() => {
        // The app works without it; only the offline page is lost.
    });
}

// <select data-autosubmit> / <input data-autosubmit> submit their form when changed.
export function initAutoSubmit(root = document) {
    root.querySelectorAll('[data-autosubmit]').forEach((field) => {
        field.addEventListener('change', () => field.form?.requestSubmit());
    });
}
