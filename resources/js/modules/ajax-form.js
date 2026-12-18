import { Offcanvas, Modal } from 'bootstrap';
import { csrf, t } from './i18n';
import { toast } from './toasts';

function clearErrors(form) {
    form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
    form.querySelectorAll('[data-ajax-error]').forEach((el) => el.remove());
}

function fieldFor(form, key) {
    // "roles.0" → roles[] ; "address.city" → address[city]
    const parts = key.split('.');
    const candidates = [key, parts[0] + parts.slice(1).map((p) => `[${p}]`).join(''), `${parts[0]}[]`];
    for (const name of candidates) {
        const el = form.querySelector(`[name="${CSS.escape(name)}"]`);
        if (el) {
            return el;
        }
    }
    return null;
}

function showErrors(form, errors) {
    let first = null;
    Object.entries(errors).forEach(([key, messages]) => {
        const field = fieldFor(form, key);
        if (!field) {
            toast(messages[0], 'error');
            return;
        }
        field.classList.add('is-invalid');
        const feedback = document.createElement('div');
        feedback.className = 'invalid-feedback d-block';
        feedback.dataset.ajaxError = '';
        feedback.textContent = messages[0];
        const anchor = field.closest('.input-group') ?? field.tomselect?.wrapper ?? field;
        anchor.insertAdjacentElement('afterend', feedback);
        first ??= field;
    });
    first?.focus();
}

export function reloadTables() {
    document.querySelectorAll('[data-datatable]').forEach((w) => w.dataTable?.ajax.reload(null, false));
}

// <form data-ajax> submits with fetch: inline validation errors, toast on success,
// closes its offcanvas/modal and refreshes tables (or follows "redirect").
export function initAjaxForms() {
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.dataset.ajax === undefined || event.defaultPrevented) {
            return;
        }

        event.preventDefault();
        clearErrors(form);

        const button = event.submitter ?? form.querySelector('[type="submit"]');
        button?.setAttribute('disabled', 'disabled');
        const spinner = document.createElement('span');
        spinner.className = 'spinner-border spinner-border-sm';
        button?.prepend(spinner);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
            });
            const data = await response.json().catch(() => ({}));

            if (response.status === 422 && data.errors) {
                showErrors(form, data.errors);
                return;
            }

            if (!response.ok) {
                toast(data.message || t('Something went wrong'), 'error');
                return;
            }

            if (data.redirect) {
                window.location.href = data.redirect;
                return;
            }

            toast(data.message || t('Saved'), 'success');
            const offcanvas = form.closest('.offcanvas');
            const modal = form.closest('.modal');
            if (offcanvas) {
                Offcanvas.getInstance(offcanvas)?.hide();
            }
            if (modal) {
                Modal.getInstance(modal)?.hide();
            }
            reloadTables();
            form.dispatchEvent(new CustomEvent('ajax:success', { detail: data, bubbles: true }));
        } catch {
            toast(t('Could not save. Check your connection and try again.'), 'error');
        } finally {
            button?.removeAttribute('disabled');
            spinner.remove();
        }
    });
}
