import { Modal } from 'bootstrap';
import { t } from './i18n';

// Ctrl+K / ⌘K: jump to any page the user may open, or search records.
export function initCommandPalette() {
    const el = document.getElementById('command-palette');
    if (!el) {
        return;
    }

    const modal = Modal.getOrCreateInstance(el);
    const input = el.querySelector('.command-input');
    const list = el.querySelector('.command-results');
    const url = el.dataset.url;
    let pages = [];
    let records = [];
    let active = 0;
    let timer;

    const escape = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

    function items() {
        const q = input.value.trim().toLowerCase();
        const matchedPages = pages.filter((p) => !q || p.label.toLowerCase().includes(q) || (p.label_en ?? '').toLowerCase().includes(q) || p.group.toLowerCase().includes(q));
        return [...matchedPages.map((p) => ({ ...p, group: t('Pages') })), ...records];
    }

    function render() {
        const all = items();
        active = Math.min(active, Math.max(all.length - 1, 0));

        if (!all.length) {
            list.innerHTML = `<div class="text-center text-body-secondary py-4">${t('No results found')}</div>`;
            return;
        }

        let html = '';
        let lastGroup = null;
        all.forEach((item, i) => {
            if (item.group !== lastGroup) {
                html += `<div class="command-group">${escape(item.group)}</div>`;
                lastGroup = item.group;
            }
            html += `<a class="command-item${i === active ? ' active' : ''}" href="${escape(item.url)}" data-index="${i}">
                <i class="bi bi-${escape(item.icon)}"></i><span class="flex-grow-1">${escape(item.label)}</span>
                ${item.hint ? `<small class="text-body-tertiary">${escape(item.hint)}</small>` : ''}</a>`;
        });
        list.innerHTML = html;
        list.querySelector('.command-item.active')?.scrollIntoView({ block: 'nearest' });
    }

    async function load(q = '') {
        const response = await fetch(`${url}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' } });
        if (response.ok) {
            const data = await response.json();
            pages = data.pages;
            records = data.records;
            render();
        }
    }

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            modal.show();
        }
    });

    document.querySelectorAll('[data-command-palette]').forEach((btn) => btn.addEventListener('click', () => modal.show()));

    el.addEventListener('shown.bs.modal', () => {
        input.value = '';
        active = 0;
        records = [];
        input.focus();
        load();
    });

    input.addEventListener('input', () => {
        active = 0;
        render();
        clearTimeout(timer);
        timer = setTimeout(() => load(input.value.trim()), 250);
    });

    input.addEventListener('keydown', (e) => {
        const count = items().length;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            active = (active + 1) % Math.max(count, 1);
            render();
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            active = (active - 1 + count) % Math.max(count, 1);
            render();
        } else if (e.key === 'Enter') {
            e.preventDefault();
            const item = items()[active];
            if (item) {
                window.location.href = item.url;
            }
        }
    });
}
