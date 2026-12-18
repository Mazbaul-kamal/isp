import Swal from 'sweetalert2';
import { t } from './i18n';

export function confirmDialog(text, { danger = true, confirmText = null } = {}) {
    return Swal.fire({
        title: t('Are you sure?'),
        text,
        icon: danger ? 'warning' : 'question',
        showCancelButton: true,
        confirmButtonText: confirmText ?? t('Yes, continue'),
        cancelButtonText: t('Cancel'),
        reverseButtons: true,
        focusCancel: danger,
        buttonsStyling: false,
        customClass: {
            confirmButton: `btn ${danger ? 'btn-danger' : 'btn-primary'} ms-2`,
            cancelButton: 'btn btn-white',
        },
    }).then((result) => result.isConfirmed);
}

// Any <form data-confirm="..."> asks before submitting.
export function initConfirm() {
    document.addEventListener(
        'submit',
        (event) => {
            const form = event.target;

            if (!(form instanceof HTMLFormElement) || !form.dataset.confirm || form.dataset.confirmed === '1') {
                return;
            }

            event.preventDefault();
            event.stopImmediatePropagation();

            confirmDialog(form.dataset.confirm, { danger: form.dataset.confirmTone !== 'neutral' }).then((ok) => {
                if (ok) {
                    form.dataset.confirmed = '1';
                    form.requestSubmit();
                }
            });
        },
        true,
    );
}
