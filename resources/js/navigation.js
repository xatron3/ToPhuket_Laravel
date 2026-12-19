// Primary navigation: mobile drawer plus desktop mega menus. Supports hover,
// click, keyboard focus, Escape and outside-click dismissal.

export function initNavigation() {
    const nav = document.getElementById('main-nav');

    if (!nav) return;

    const drawerToggle = document.querySelector('.nav-toggle');
    const items = Array.from(nav.querySelectorAll('[data-mega-item]'));
    const isMobile = () => window.matchMedia('(max-width: 1023px)').matches;

    let keyboardNavigation = false;
    let wasMobile = isMobile();

    const setPanel = (item, open) => {
        const panel = item.querySelector('[data-mega-panel]');
        const button = item.querySelector('[data-mega-toggle]');

        if (!panel) return;

        panel.classList.toggle('hidden', !open);
        item.dataset.open = open ? 'true' : 'false';
        button?.setAttribute('aria-expanded', open ? 'true' : 'false');
        button?.querySelector('i')?.classList.toggle('rotate-180', open);
    };

    const closeAllPanels = (except = null) => {
        items.forEach((item) => {
            if (item !== except) setPanel(item, false);
        });
    };

    const setDrawer = (open) => {
        if (!drawerToggle) return;

        nav.classList.toggle('hidden', !open);
        drawerToggle.setAttribute('aria-expanded', open ? 'true' : 'false');

        const icon = drawerToggle.querySelector('i');

        if (icon) {
            icon.classList.toggle('fa-bars', !open);
            icon.classList.toggle('fa-xmark', open);
        }

        if (!open) closeAllPanels();
    };

    if (drawerToggle) {
        drawerToggle.addEventListener('click', () => {
            setDrawer(nav.classList.contains('hidden'));
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Tab') keyboardNavigation = true;
    });

    document.addEventListener('pointerdown', () => {
        keyboardNavigation = false;
    }, true);

    items.forEach((item) => {
        const button = item.querySelector('[data-mega-toggle]');

        button?.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();

            const open = item.dataset.open !== 'true';

            closeAllPanels(item);
            setPanel(item, open);
        });

        // Desktop: hover and keyboard focus open the mega panel.
        item.addEventListener('mouseenter', () => {
            if (isMobile()) return;

            closeAllPanels(item);
            setPanel(item, true);
        });

        item.addEventListener('mouseleave', () => {
            if (isMobile()) return;

            setPanel(item, false);
        });

        item.addEventListener('focusin', () => {
            if (isMobile() || !keyboardNavigation) return;

            closeAllPanels(item);
            setPanel(item, true);
        });

        item.addEventListener('focusout', (event) => {
            if (isMobile()) return;
            if (event.relatedTarget instanceof Node && item.contains(event.relatedTarget)) return;

            setPanel(item, false);
        });
    });

    // Following a link on mobile closes the drawer.
    nav.addEventListener('click', (event) => {
        if (event.target.closest('a') && isMobile()) {
            setDrawer(false);
        }
    });

    document.addEventListener('click', (event) => {
        if (!nav.contains(event.target)) closeAllPanels();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;

        const openItem = items.find((item) => item.dataset.open === 'true');

        if (openItem) {
            const button = openItem.querySelector('[data-mega-toggle]');

            setPanel(openItem, false);
            button?.focus();

            return;
        }

        if (drawerToggle && !nav.classList.contains('hidden')) {
            setDrawer(false);
            drawerToggle.focus();
        }
    });

    // Switching between desktop and mobile layouts resets any open panels.
    window.addEventListener('resize', () => {
        const mobile = isMobile();

        if (mobile === wasMobile) return;

        wasMobile = mobile;
        closeAllPanels();
    });
}
