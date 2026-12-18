import { t } from './i18n';

// <select data-profile-loader="/routers/__ID__/profiles" data-profile-list="#datalist">
// fills a <datalist> with the PPPoE/hotspot profiles read live from the chosen router.
export function initRouterProfiles(root = document) {
    root.querySelectorAll('select[data-profile-loader]').forEach((select) => {
        const list = document.querySelector(select.dataset.profileList);
        const status = select.parentElement.querySelector('[data-profile-status]');

        select.addEventListener('change', async () => {
            if (!list || !select.value) {
                return;
            }

            status.textContent = t('Loading…');
            status.classList.remove('text-danger');

            try {
                const response = await fetch(select.dataset.profileLoader.replace('__ID__', select.value), { headers: { Accept: 'application/json' } });
                const data = await response.json();
                if (!response.ok) {
                    throw new Error(data.message || t('Something went wrong'));
                }

                list.replaceChildren(...data.profiles.map((name) => new Option(name, name)));
                status.textContent = t(':count profiles loaded. Start typing in Profile name to pick one.').replace(':count', data.profiles.length);
            } catch (error) {
                status.textContent = error.message;
                status.classList.add('text-danger');
            }
        });
    });
}
