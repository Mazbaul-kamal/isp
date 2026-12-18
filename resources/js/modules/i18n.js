// Strings for JS come from <script id="mk-i18n" type="application/json"> rendered by the layout.
let cache = null;

export function t(key) {
    if (cache === null) {
        const el = document.getElementById('mk-i18n');
        cache = el ? JSON.parse(el.textContent) : {};
    }

    return cache[key] ?? key;
}

export function locale() {
    return document.documentElement.lang || 'bn';
}

export function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}
