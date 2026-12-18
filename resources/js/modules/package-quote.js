// <select data-package-quote="/subscribers/1/package/quote" data-quote-target="#quote">
// shows the pro-rata amount for the chosen package (works inside the remote drawer too).
export function initPackageQuote() {
    document.addEventListener('change', async (event) => {
        const select = event.target.closest('select[data-package-quote]');
        if (!select) {
            return;
        }

        const target = document.querySelector(select.dataset.quoteTarget);
        if (!target) {
            return;
        }

        const show = (text) => {
            target.textContent = text;
            target.classList.toggle('d-none', !text);
        };

        if (!select.value) {
            show('');
            return;
        }

        try {
            const response = await fetch(`${select.dataset.packageQuote}?package_id=${encodeURIComponent(select.value)}`, { headers: { Accept: 'application/json' } });
            const data = await response.json();
            show(response.ok ? data.label : '');
        } catch {
            show('');
        }
    });
}
