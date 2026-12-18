// Sidebar: collapsible on desktop (remembered), slide-in drawer on mobile.
export function initSidebar() {
    const shell = document.querySelector('.app-shell');
    const sidebar = document.querySelector('.app-sidebar');
    const backdrop = document.querySelector('.sidebar-backdrop');

    if (!shell || !sidebar) {
        return;
    }

    if (localStorage.getItem('mk-sidebar-collapsed') === '1') {
        shell.classList.add('sidebar-collapsed');
    }

    const isMobile = () => window.matchMedia('(max-width: 991.98px)').matches;

    const closeMobile = () => {
        sidebar.classList.remove('show');
        backdrop?.classList.remove('show');
    };

    document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (isMobile()) {
                sidebar.classList.toggle('show');
                backdrop?.classList.toggle('show');
                return;
            }

            shell.classList.toggle('sidebar-collapsed');
            localStorage.setItem('mk-sidebar-collapsed', shell.classList.contains('sidebar-collapsed') ? '1' : '0');
        });
    });

    backdrop?.addEventListener('click', closeMobile);
    document.addEventListener('keydown', (e) => e.key === 'Escape' && closeMobile());

    sidebar.querySelector('.sidebar-link.active')?.scrollIntoView({ block: 'nearest' });
}
