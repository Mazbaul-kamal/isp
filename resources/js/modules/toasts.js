import { Toast } from 'bootstrap';

const ICONS = {
    success: 'check-circle-fill text-success',
    error: 'x-circle-fill text-danger',
    warning: 'exclamation-triangle-fill text-warning',
    info: 'info-circle-fill text-info',
};

function stack() {
    let el = document.querySelector('.toast-stack');

    if (!el) {
        el = document.createElement('div');
        el.className = 'toast-stack';
        el.setAttribute('aria-live', 'polite');
        document.body.appendChild(el);
    }

    return el;
}

export function toast(message, type = 'success') {
    const el = document.createElement('div');
    el.className = 'toast align-items-center';
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');

    const body = document.createElement('div');
    body.className = 'd-flex align-items-start gap-2 p-3';

    const icon = document.createElement('i');
    icon.className = `toast-icon bi bi-${ICONS[type] ?? ICONS.info}`;

    const text = document.createElement('div');
    text.className = 'flex-grow-1';
    text.textContent = message;

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn-close btn-close-sm ms-2';
    close.setAttribute('data-bs-dismiss', 'toast');
    close.setAttribute('aria-label', 'Close');

    body.append(icon, text, close);
    el.appendChild(body);
    stack().appendChild(el);

    const instance = new Toast(el, { delay: type === 'error' ? 8000 : 4500 });
    el.addEventListener('hidden.bs.toast', () => el.remove());
    instance.show();
}

// Flash messages rendered by the server as <script id="mk-flash" type="application/json">.
export function initToasts() {
    const el = document.getElementById('mk-flash');

    if (!el) {
        return;
    }

    const flash = JSON.parse(el.textContent);
    Object.entries(flash).forEach(([type, message]) => message && toast(message, type));
}
