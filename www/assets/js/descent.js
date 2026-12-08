// Secours de « la descente » pour les navigateurs sans animations liées au défilement (Firefox, anciens
// Safari) : les apparitions se déclenchent une fois, à l'arrivée à l'écran.
document.addEventListener('DOMContentLoaded', () => {
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (calm || (window.CSS && CSS.supports('animation-timeline: view()')) || !('IntersectionObserver' in window)) {
        return;
    }

    const targets = document.querySelectorAll('.reveal');
    document.documentElement.classList.add('descent-fallback');

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { rootMargin: '0px 0px -12% 0px' });

    targets.forEach((target) => observer.observe(target));
});
