import DataTable from 'datatables.net-bs5';
import { t } from './i18n';
import { initForms } from './forms';

const BN_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
const useBangla = () => document.documentElement.lang === 'bn' && document.body.dataset.banglaNumerals === '1';
const digits = (value) => (useBangla() ? String(value).replace(/\d/g, (d) => BN_DIGITS[d]) : String(value));
const group = (n) => digits(new Intl.NumberFormat('en-IN').format(n));

function debounce(fn, wait = 350) {
    let timer;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), wait);
    };
}

function setup(wrapper) {
    const tableEl = wrapper.querySelector('table');
    const columns = JSON.parse(wrapper.dataset.columns);
    const bulk = wrapper.dataset.bulk === '1';
    const filters = () => {
        const values = {};
        wrapper.querySelectorAll('[data-dt-filter]').forEach((el) => {
            if (el.value !== '' && values[el.dataset.dtFilter] === undefined) {
                values[el.dataset.dtFilter] = el.value;
            }
        });
        return values;
    };

    const dtColumns = columns.map((c) => ({
        data: c.data,
        orderable: c.orderable,
        visible: c.visible,
        className: c.className,
    }));

    if (bulk) {
        dtColumns.unshift({
            data: '_id',
            orderable: false,
            className: 'dt-select',
            width: '1%',
            render: (id) => `<input type="checkbox" class="form-check-input" value="${Number(id)}" aria-label="${t('Select row')}">`,
        });
    }

    const table = new DataTable(tableEl, {
        serverSide: true,
        processing: true,
        ajax: {
            url: wrapper.dataset.url,
            data: (d) => {
                d.filters = filters();
            },
            error: () => window.Mkodex?.toast(t('Could not load data. Please refresh.'), 'error'),
        },
        columns: dtColumns,
        order: JSON.parse(wrapper.dataset.order || '[]'),
        pageLength: Number(wrapper.dataset.pageLength || 25),
        lengthMenu: [10, 25, 50, 100],
        searching: true,
        search: { search: wrapper.querySelector('[data-dt-search]')?.value || '' },
        autoWidth: false,
        layout: {
            topStart: null,
            topEnd: null,
            bottomStart: ['pageLength', 'info'],
            bottomEnd: 'paging',
        },
        language: {
            processing: `<div class="d-flex align-items-center gap-2 px-3 py-2"><span class="spinner-border spinner-border-sm text-primary"></span>${t('Loading…')}</div>`,
            lengthMenu: `_MENU_ ${t('per page')}`,
            info: t('Showing _START_ to _END_ of _TOTAL_'),
            infoEmpty: t('No entries'),
            infoFiltered: `(${t('filtered from _MAX_')})`,
            zeroRecords: `<div class="empty-state py-4"><div class="empty-state-icon"><i class="bi bi-search"></i></div><div class="empty-state-title">${t('Nothing found')}</div><div class="empty-state-text">${t('Try a different search or clear the filters.')}</div></div>`,
            emptyTable: `<div class="empty-state py-4"><div class="empty-state-icon"><i class="bi bi-inbox"></i></div><div class="empty-state-title">${t('No records yet')}</div></div>`,
            paginate: { first: '«', last: '»', next: '›', previous: '‹' },
        },
        infoCallback: (settings, start, end, max, total) => {
            if (total === 0) {
                return t('No entries');
            }
            let text = t('Showing _START_ to _END_ of _TOTAL_').replace('_START_', group(start)).replace('_END_', group(end)).replace('_TOTAL_', group(total));
            if (total !== max) {
                text += ` (${t('filtered from _MAX_').replace('_MAX_', group(max))})`;
            }
            return text;
        },
        drawCallback: () => {
            wrapper.querySelectorAll('.dt-paging .page-link, .dt-paging button').forEach((link) => {
                if (/^\d+$/.test(link.textContent.trim())) {
                    link.textContent = digits(link.textContent.trim());
                }
            });
            initForms(tableEl);
            updateBulk();
        },
    });

    // Search
    const search = wrapper.querySelector('[data-dt-search]');
    search?.addEventListener('input', debounce(() => table.search(search.value).draw()));

    // Filters
    // Desktop and mobile (offcanvas) controls share a key: keep them in step.
    wrapper.querySelectorAll('[data-dt-filter]').forEach((el) =>
        el.addEventListener('change', () => {
            wrapper.querySelectorAll(`[data-dt-filter="${el.dataset.dtFilter}"]`).forEach((other) => {
                if (other === el || other.value === el.value) {
                    return;
                }
                if (other._flatpickr) {
                    other._flatpickr.setDate(el._flatpickr ? el._flatpickr.selectedDates : el.value, false);
                }
                other.value = el.value;
            });
            table.draw();
        }),
    );
    wrapper.querySelector('[data-dt-reset]')?.addEventListener('click', () => {
        wrapper.querySelectorAll('[data-dt-filter]').forEach((el) => {
            if (el.tomselect) {
                el.tomselect.clear(true);
            } else if (el._flatpickr) {
                el._flatpickr.clear(false);
            }
            el.value = '';
        });
        if (search) {
            search.value = '';
        }
        table.search('').draw();
    });

    // Column visibility
    wrapper.querySelectorAll('[data-dt-col]').forEach((box) => {
        box.addEventListener('change', () => {
            table.column(Number(box.dataset.dtCol) + (bulk ? 1 : 0)).visible(box.checked);
        });
    });

    // Export: same search + filters + order as the table.
    wrapper.querySelectorAll('[data-dt-export]').forEach((link) => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const params = new URLSearchParams();
            params.set('export', link.dataset.dtExport);
            params.set('q', table.search());
            Object.entries(filters()).forEach(([k, v]) => params.set(`filters[${k}]`, v));
            const order = table.order()[0];
            if (order) {
                params.set('order[0][column]', order[0]);
                params.set('order[0][dir]', order[1]);
            }
            window.location.href = `${wrapper.dataset.url}?${params.toString()}`;
        });
    });

    // Bulk actions
    const bulkBar = wrapper.querySelector('.table-bulk-bar');
    const bulkCount = wrapper.querySelector('[data-bulk-count]');
    const selectAll = wrapper.querySelector('[data-dt-select-all]');

    function selectedIds() {
        return [...tableEl.querySelectorAll('tbody .dt-select input:checked')].map((i) => i.value);
    }

    function updateBulk() {
        if (!bulk) {
            return;
        }
        const ids = selectedIds();
        bulkBar?.classList.toggle('show', ids.length > 0);
        if (bulkCount) {
            bulkCount.textContent = digits(ids.length);
        }
        if (selectAll) {
            const boxes = tableEl.querySelectorAll('tbody .dt-select input');
            selectAll.checked = boxes.length > 0 && ids.length === boxes.length;
            selectAll.indeterminate = ids.length > 0 && ids.length < boxes.length;
        }
    }

    if (bulk) {
        tableEl.addEventListener('change', (e) => e.target.closest('.dt-select') && updateBulk());
        selectAll?.addEventListener('change', () => {
            tableEl.querySelectorAll('tbody .dt-select input').forEach((i) => (i.checked = selectAll.checked));
            updateBulk();
        });

        wrapper.querySelectorAll('[data-bulk-action]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const ids = selectedIds();
                if (!ids.length) {
                    return;
                }
                if (btn.dataset.confirm && !(await window.Mkodex.confirm(btn.dataset.confirm))) {
                    return;
                }
                const form = wrapper.querySelector('[data-bulk-form]');
                form.action = btn.dataset.url;
                form.querySelector('[name="action"]').value = btn.dataset.bulkAction;
                form.querySelectorAll('[name="ids[]"]').forEach((i) => i.remove());
                ids.forEach((id) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ids[]';
                    input.value = id;
                    form.appendChild(input);
                });
                form.submit();
            });
        });
    }

    return table;
}

export function initDataTables() {
    document.querySelectorAll('[data-datatable]').forEach((wrapper) => {
        wrapper.dataTable = setup(wrapper);
    });
}
