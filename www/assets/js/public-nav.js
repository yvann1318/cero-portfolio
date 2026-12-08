document.addEventListener('DOMContentLoaded', () => {
    const header = document.querySelector('[data-public-header]');
    const toggle = header ? header.querySelector('[data-menu-toggle]') : null;

    if (!header || !toggle) {
        return;
    }

    const links = Array.from(header.querySelectorAll('[data-spy]'));
    const sigil = header.querySelector('.brand-sigil');
    const closers = Array.from(header.querySelectorAll('[data-menu-close]'));
    const outside = document.querySelectorAll('main, footer');
    const desktop = window.matchMedia('(min-width: 56rem)');

    const setMenu = (open) => {
        header.classList.toggle('is-menu-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        document.documentElement.classList.toggle('has-menu-open', open);
        outside.forEach((element) => {
            element.inert = open;
        });
    };

    toggle.addEventListener('click', () => {
        setMenu(toggle.getAttribute('aria-expanded') !== 'true');
    });

    [...links, ...closers, sigil].forEach((link) => {
        if (link) {
            link.addEventListener('click', () => setMenu(false));
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && header.classList.contains('is-menu-open')) {
            setMenu(false);
            toggle.focus();
        }
    });

    desktop.addEventListener('change', () => setMenu(false));

    const sections = links
        .map((link) => document.querySelector(`section[id="${link.dataset.spy}"]`))
        .filter((section) => section !== null);

    if (sections.length > 0) {
        // Bande de 1 % au milieu de l'écran : la section qui la traverse est la section courante.
        const spy = new IntersectionObserver((entries) => {
            entries
                .filter((entry) => entry.isIntersecting)
                .forEach((entry) => {
                    links.forEach((link) => {
                        if (link.dataset.spy === entry.target.id) {
                            link.setAttribute('aria-current', 'location');
                        } else {
                            link.removeAttribute('aria-current');
                        }
                    });
                });
        }, { rootMargin: '-45% 0px -54% 0px' });

        sections.forEach((section) => spy.observe(section));
    }

    const iris = header.querySelector('[data-eye-iris]');
    const eye = iris ? iris.closest('svg') : null;
    const canTrack = window.matchMedia('(hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference)');

    if (!iris || !eye || !canTrack.matches) {
        return;
    }

    let pointerX = 0;
    let pointerY = 0;
    let frame = 0;

    document.addEventListener('pointermove', (event) => {
        pointerX = event.clientX;
        pointerY = event.clientY;

        if (frame) {
            return;
        }

        frame = requestAnimationFrame(() => {
            frame = 0;
            const box = eye.getBoundingClientRect();
            const dx = pointerX - (box.left + box.width / 2);
            const dy = pointerY - (box.top + box.height / 2);
            const distance = Math.hypot(dx, dy) || 1;
            // Le regard ne s'écarte au maximum qu'au-delà de 180 px : pas de strabisme près de l'œil.
            const reach = Math.min(1, distance / 180);
            iris.style.setProperty('--look-x', `${(dx / distance) * 5 * reach}px`);
            iris.style.setProperty('--look-y', `${(dy / distance) * 3 * reach}px`);
        });
    }, { passive: true });
});
