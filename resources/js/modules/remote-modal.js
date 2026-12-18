import { Modal, Offcanvas } from 'bootstrap';
import { initForms } from './forms';
import { t } from './i18n';

// <button data-remote-modal="/url"> loads server-rendered HTML into the shared modal.
export function initRemoteModals() {
    const modalEl = document.getElementById('remote-modal');
    if (!modalEl) {
        return;
    }

    const modal = Modal.getOrCreateInstance(modalEl);
    const content = modalEl.querySelector('.modal-content');

    document.addEventListener('click', async (event) => {
        const trigger = event.target.closest('[data-remote-modal]');
        if (!trigger) {
            return;
        }

        event.preventDefault();
        content.innerHTML = `<div class="modal-body py-5 text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">${t('Loading…')}</span></div></div>`;
        modal.show();

        try {
            const response = await fetch(trigger.dataset.remoteModal, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' } });
            if (!response.ok) {
                throw new Error(response.statusText);
            }
            content.innerHTML = await response.text();
            initForms(content);
        } catch {
            content.innerHTML = `<div class="modal-body py-5 text-center text-danger">${t('Could not load. Please try again.')}</div>`;
        }
    });
}

// <button data-remote-offcanvas="/url"> loads a form into the shared side drawer.
export function initRemoteOffcanvas() {
    const el = document.getElementById('remote-offcanvas');
    if (!el) {
        return;
    }

    const drawer = Offcanvas.getOrCreateInstance(el);

    document.addEventListener('click', async (event) => {
        const trigger = event.target.closest('[data-remote-offcanvas]');
        if (!trigger) {
            return;
        }

        event.preventDefault();
        el.innerHTML = `<div class="offcanvas-body d-flex align-items-center justify-content-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">${t('Loading…')}</span></div></div>`;
        drawer.show();

        try {
            const response = await fetch(trigger.dataset.remoteOffcanvas, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' } });
            if (!response.ok) {
                throw new Error(response.statusText);
            }
            el.innerHTML = await response.text();
            initForms(el);
            el.querySelector('input:not([type=hidden]), select, textarea')?.focus();
        } catch {
            el.innerHTML = `<div class="offcanvas-body text-danger">${t('Could not load. Please try again.')}</div>`;
        }
    });
}
