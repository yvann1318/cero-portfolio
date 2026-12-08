document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('[data-nav-toggle]');
    const nav = document.querySelector('[data-site-nav]');
    const navList = nav ? nav.querySelector('.nav-list') : null;

    if (!toggle || !nav || !navList) {
        return;
    }

    toggle.addEventListener('click', () => {
        const isOpen = navList.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    navList.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            navList.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
        });
    });
});
