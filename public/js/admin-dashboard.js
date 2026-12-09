document.addEventListener('DOMContentLoaded', () => {
    const button = document.querySelector('[data-sidebar-toggle]');
    const closeButton = document.querySelector('[data-sidebar-close]');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    if (!sidebar) return;
    const setOpen = open => {
        if (window.matchMedia('(min-width: 901px)').matches) {
            document.body.classList.toggle('sidebar-collapsed', !open);
        } else {
            document.body.classList.remove('sidebar-collapsed');
            sidebar.classList.toggle('is-open', open);
            if (overlay) overlay.hidden = !open;
        }
        button?.setAttribute('aria-expanded', String(open));
    };
    button?.addEventListener('click', () => {
        const desktop = window.matchMedia('(min-width: 901px)').matches;
        const open = desktop ? document.body.classList.contains('sidebar-collapsed') : !sidebar.classList.contains('is-open');
        setOpen(open);
    });
    closeButton?.addEventListener('click', () => setOpen(false));
    overlay?.addEventListener('click', () => setOpen(false));
    document.querySelectorAll('.nav-disclosure-toggle').forEach(toggle => {
        toggle.addEventListener('click', () => {
            const panel = document.getElementById(toggle.getAttribute('aria-controls'));
            if (!panel) return;
            const expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!expanded));
            panel.hidden = expanded;
            toggle.closest('.nav-disclosure')?.classList.toggle('is-open', !expanded);
        });
    });
    document.addEventListener('click', (event) => {
        if (!sidebar.classList.contains('is-open')) return;
        if (sidebar.contains(event.target) || button?.contains(event.target)) return;
        setOpen(false);
    });
});
