import '@fontsource/inter/400.css';
import '@fontsource/inter/500.css';
import '@fontsource/inter/600.css';
import '@fontsource/inter/700.css';
import '@fontsource/hind-siliguri/bengali-400.css';
import '@fontsource/hind-siliguri/bengali-500.css';
import '@fontsource/hind-siliguri/bengali-600.css';
import '@fontsource/hind-siliguri/bengali-700.css';
import 'bootstrap-icons/font/bootstrap-icons.css';
import 'tom-select/dist/css/tom-select.bootstrap5.css';
import 'flatpickr/dist/flatpickr.css';
import 'datatables.net-bs5/css/dataTables.bootstrap5.css';

import * as bootstrap from 'bootstrap';
import Alpine from 'alpinejs';

import { initTheme } from './modules/theme';
import { initSidebar } from './modules/sidebar';
import { initToasts, toast } from './modules/toasts';
import { initConfirm, confirmDialog } from './modules/confirm';
import { initForms } from './modules/forms';
import { initDataTables } from './modules/datatable';
import { initCommandPalette } from './modules/command-palette';
import { initRemoteModals, initRemoteOffcanvas } from './modules/remote-modal';
import { initAjaxForms } from './modules/ajax-form';
import { initRouterProfiles } from './modules/router-profiles';
import { initPackageQuote } from './modules/package-quote';
import { initServiceWorker, initAutoSubmit } from './modules/pwa';

window.bootstrap = bootstrap;
window.Mkodex = { toast, confirm: confirmDialog };

window.Alpine = Alpine;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    initSidebar();
    initToasts();
    initConfirm();
    initForms(document);
    initDataTables();
    initCommandPalette();
    initRemoteModals();
    initRemoteOffcanvas();
    initAjaxForms();
    initRouterProfiles();
    // FilePond is only loaded on pages with upload fields.
    if (document.querySelector('input[data-filepond]')) {
        import('./modules/uploads').then(({ initUploads }) => initUploads(document));
    }
    initPackageQuote();
    initAutoSubmit();
    initServiceWorker();

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));
});

const dashboard = document.querySelector('[data-office-dashboard]');
if (dashboard) {
    import('./modules/dashboard').then(({initDashboard}) => initDashboard(dashboard));
}
