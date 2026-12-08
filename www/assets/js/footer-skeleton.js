document.addEventListener('DOMContentLoaded', () => {
    const skeleton = document.querySelector('[data-skeleton]');
    const footer = skeleton ? skeleton.closest('footer') : null;
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');

    if (!skeleton || !footer || calm.matches || !('IntersectionObserver' in window)) {
        return;
    }

    let visible = false;

    // Remontée du crâne (--rise de 0 à 1) : il commence à sortir quand le pied de page entre à l'écran et finit
    // quand il est entièrement visible, c'est-à-dire tout en bas de la page. Remonter la page le fait redescendre.
    let riseFrame = 0;
    const rise = () => {
        riseFrame = 0;
        const box = footer.getBoundingClientRect();
        const travel = Math.min(box.height, window.innerHeight * 0.8);
        const p = Math.min(1, Math.max(0, (window.innerHeight - box.top) / travel));
        skeleton.style.setProperty('--rise', (1 - (1 - p) ** 2).toFixed(4));
    };
    const scheduleRise = () => {
        if (visible && !riseFrame) {
            riseFrame = requestAnimationFrame(rise);
        }
    };
    // Saut direct en bas (touche Fin, lien vers le contact) : l'événement de défilement peut arriver avant que le
    // squelette soit déclaré visible ; on recalcule donc aussi à son arrivée à l'écran.
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        scheduleRise();
    }, { rootMargin: '200px 0px' }).observe(skeleton);

    rise();
    window.addEventListener('scroll', scheduleRise, { passive: true });
    window.addEventListener('resize', scheduleRise);

    // Regard : seulement avec une souris. Milieu des orbites dans le dessin (200, 118 sur 400 × 220) et écart
    // maximal des pupilles en unités du dessin : au-delà, la lueur sortirait de l'orbite.
    if (!window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        return;
    }

    const eyesX = 200 / 400;
    const eyesY = 118 / 220;
    const maxX = 6;
    const maxY = 4.5;
    let pointerX = 0;
    let pointerY = 0;
    let lookFrame = 0;

    const look = () => {
        lookFrame = 0;
        const box = skeleton.getBoundingClientRect();
        const dx = pointerX - (box.left + box.width * eyesX);
        const dy = pointerY - (box.top + box.height * eyesY);
        const distance = Math.hypot(dx, dy) || 1;
        // Regard au maximum à partir de 220 px : près du crâne, les pupilles ne louchent pas.
        const reach = Math.min(1, distance / 220);
        skeleton.style.setProperty('--look-x', `${((dx / distance) * maxX * reach).toFixed(2)}px`);
        skeleton.style.setProperty('--look-y', `${((dy / distance) * maxY * reach).toFixed(2)}px`);
    };

    document.addEventListener('pointermove', (event) => {
        pointerX = event.clientX;
        pointerY = event.clientY;
        if (visible && !lookFrame) {
            lookFrame = requestAnimationFrame(look);
        }
    }, { passive: true });
});
