import TomSelect from 'tom-select';
import flatpickr from 'flatpickr';
import { Bengali } from 'flatpickr/dist/l10n/bn.js';
import { locale, t } from './i18n';

function initLoadingButtons(root) {
    root.querySelectorAll('form:not([data-no-loading]):not([data-ajax])').forEach((form) => {
        if (form.dataset.loadingBound) {
            return;
        }
        form.dataset.loadingBound = '1';

        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented) {
                return;
            }

            const button = event.submitter ?? form.querySelector('[type="submit"]');
            if (!button || button.dataset.loading !== undefined) {
                return;
            }

            button.dataset.loading = '';
            button.setAttribute('aria-busy', 'true');
            const spinner = document.createElement('span');
            spinner.className = 'spinner-border spinner-border-sm';
            spinner.setAttribute('aria-hidden', 'true');
            button.prepend(spinner);
        });
    });
}

function initSelects(root) {
    root.querySelectorAll('select[data-tom-select]').forEach((el) => {
        if (el.tomselect) {
            return;
        }

        // data-remote="/url" searches the server: the URL gets ?q= and returns [{value, text}].
        const remote = el.dataset.remote;

        new TomSelect(el, {
            plugins: el.multiple ? ['remove_button'] : [],
            allowEmptyOption: true,
            maxOptions: 500,
            ...(remote ? {
                loadThrottle: 300,
                shouldLoad: (query) => query.length >= 2,
                load: (query, callback) => {
                    const url = new URL(remote, window.location.origin);
                    url.searchParams.set('q', query);
                    fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                        .then((response) => response.json())
                        .then(callback)
                        .catch(() => callback());
                },
            } : {}),
            render: {
                no_results: () => `<div class="no-results p-2 text-body-secondary">${t('No results found')}</div>`,
            },
        });
    });
}

function initDates(root) {
    const bn = locale() === 'bn';

    root.querySelectorAll('input[data-datepicker]').forEach((el) => {
        if (el._flatpickr) {
            return;
        }

        const withTime = el.dataset.datepicker === 'datetime';

        flatpickr(el, {
            locale: bn ? Bengali : 'default',
            mode: el.dataset.datepicker === 'range' ? 'range' : 'single',
            enableTime: withTime,
            dateFormat: withTime ? 'Y-m-d H:i' : 'Y-m-d',
            altInput: true,
            altFormat: withTime ? 'd M Y, h:i K' : 'd M Y',
            allowInput: true,
            onChange: () => el.dispatchEvent(new Event('change', { bubbles: true })),
        });
    });
}

// <select data-geo-child="#district" data-geo-url="/geo/divisions/{id}/districts">
function initGeoSelects(root) {
    root.querySelectorAll('select[data-geo-child]').forEach((parent) => {
        parent.addEventListener('change', async () => {
            const child = document.querySelector(parent.dataset.geoChild);
            if (!child) {
                return;
            }

            const reset = (select) => {
                const ts = select.tomselect;
                if (ts) {
                    ts.clear(true);
                    ts.clearOptions();
                }
                select.querySelectorAll('option:not([value=""])').forEach((o) => o.remove());
                select.dispatchEvent(new Event('change'));
            };

            reset(child);

            if (!parent.value) {
                return;
            }

            const response = await fetch(parent.dataset.geoUrl.replace('{id}', parent.value), { headers: { Accept: 'application/json' } });
            const items = await response.json();

            items.forEach((item) => {
                child.add(new Option(item.name, item.id));
                child.tomselect?.addOption({ value: String(item.id), text: item.name });
            });
            child.tomselect?.refreshOptions(false);
        });
    });
}

function initPasswordToggles(root) {
    root.querySelectorAll('[data-password-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.querySelector(btn.dataset.passwordToggle);
            if (!input) {
                return;
            }
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.querySelector('.bi')?.classList.toggle('bi-eye', !show);
            btn.querySelector('.bi')?.classList.toggle('bi-eye-slash', show);
            btn.setAttribute('aria-label', show ? t('Hide password') : t('Show password'));
        });
    });
}

// <input type="file" data-preview="#img"> shows the chosen image before upload.
function initFilePreviews(root) {
    root.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
        input.addEventListener('change', () => {
            const target = document.querySelector(input.dataset.preview);
            const file = input.files?.[0];
            if (target && file && file.type.startsWith('image/')) {
                target.src = URL.createObjectURL(file);
                target.classList.remove('d-none');
            }
        });
    });
}

// Inline validation: clear the error state once the user edits the field.
function initInlineValidation(root) {
    root.querySelectorAll('.is-invalid').forEach((field) => {
        field.addEventListener(
            'input',
            () => {
                field.classList.remove('is-invalid');
                field.closest('.mb-3, .col, [class*="col-"]')?.querySelector('.invalid-feedback')?.classList.add('d-none');
            },
            { once: true },
        );
    });
}

// "Select all" checkbox for a permission group: <input data-check-all="group-key">
function initCheckAll(root) {
    root.querySelectorAll('[data-check-all]').forEach((master) => {
        const items = () => root.querySelectorAll(`[data-check-group="${master.dataset.checkAll}"]`);
        const sync = () => {
            const list = [...items()];
            master.checked = list.length > 0 && list.every((i) => i.checked);
            master.indeterminate = !master.checked && list.some((i) => i.checked);
        };

        master.addEventListener('change', () => items().forEach((i) => (i.checked = master.checked)));
        items().forEach((i) => i.addEventListener('change', sync));
        sync();
    });
}

// "All / None" buttons: <button data-check-set="scope" data-check-value="1|0"> ticks every box inside [data-check-scope="scope"].
function initCheckSets(root) {
    root.querySelectorAll('[data-check-set]').forEach((button) => {
        button.addEventListener('click', () => {
            root.querySelectorAll(`[data-check-scope="${button.dataset.checkSet}"] input[type="checkbox"]`).forEach((box) => {
                box.checked = button.dataset.checkValue === '1';
            });
        });
    });
}

export function initForms(root = document) {
    initLoadingButtons(root);
    initSelects(root);
    initDates(root);
    initGeoSelects(root);
    initPasswordToggles(root);
    initFilePreviews(root);
    initInlineValidation(root);
    initCheckAll(root);
    initCheckSets(root);
}
