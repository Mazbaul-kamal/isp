import { Modal } from 'bootstrap';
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
        } catch {
            content.innerHTML = `<div class="modal-body py-5 text-center text-danger">${t('Could not load. Please try again.')}</div>`;
        }
    });
}
