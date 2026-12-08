document.addEventListener('DOMContentLoaded', () => {
    const opening = document.querySelector('[data-opening]');
    const stage = opening ? opening.querySelector('[data-opening-stage]') : null;
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');
    const root = document.documentElement;

    if (!opening || !stage) {
        return;
    }

    const clamp = (value) => Math.min(1, Math.max(0, value));
    const segment = (p, from, to) => clamp((p - from) / (to - from));
    const easeOut = (t) => 1 - (1 - t) ** 3;
    // Départ et arrivée en douceur : appliquée à l'exposant du zoom, la plongée garde une vitesse perçue régulière.
    const easeInOut = (t) => (1 - Math.cos(Math.PI * t)) / 2;
    // Zoom final : la pupille (32 px de rayon au repos) couvre alors un écran de plus de 3 800 px de diagonale.
    const PLUNGE_ZOOM = 60;
    // Lissage : la scène rattrape le défilement en ~120 ms au lieu de sauter d'un cran de molette à l'autre.
    const SMOOTHING_MS = 120;

    let frame = 0;
    let shown = 0;
    let lastTime = 0;

    // Progression 0 → 1 : de l'œil fermé au premier défilement jusqu'à l'accueil entièrement révélé.
    const progress = () => {
        const pinTop = parseFloat(getComputedStyle(stage).top) || 0;
        const distance = opening.offsetHeight - stage.offsetHeight;
        return distance > 0 ? clamp((pinTop - opening.getBoundingClientRect().top) / distance) : 1;
    };

    // Chronologie de la scène, en fractions de la progression : la pupille se dilate, la plongée, puis l'accueil élément par élément.
    const timeline = {
        dilate: [0, 0.16],
        plunge: [0.08, 0.6],
        veil: [0.55, 0.66],
        backdrop: [0.58, 0.72],
        kicker: [0.62, 0.7],
        name: [0.64, 0.78],
        bars: [0.74, 0.81],
        tagline: [0.78, 0.87],
        actions: [0.83, 0.92],
        instagram: [0.88, 0.97],
        chrome: [0.86, 1],
    };
    const revealed = ['backdrop', 'kicker', 'name', 'bars', 'tagline', 'actions', 'instagram'];

    const render = (time = performance.now()) => {
        frame = 0;
        const target = progress();
        const elapsed = lastTime ? Math.min(100, time - lastTime) : 16;
        lastTime = time;
        shown += (target - shown) * (1 - Math.exp(-elapsed / SMOOTHING_MS));
        if (Math.abs(target - shown) < 0.0005) {
            shown = target;
            lastTime = 0;
        } else {
            frame = requestAnimationFrame(render);
        }

        const p = shown;
        const at = (step) => segment(p, ...timeline[step]);
        const chrome = easeOut(at('chrome'));

        opening.style.setProperty('--dilate', easeOut(at('dilate')).toFixed(4));
        // Zoom exponentiel : la vitesse donne l'impression de tomber dans la pupille plutôt que de l'agrandir.
        opening.style.setProperty('--plunge', (PLUNGE_ZOOM ** easeInOut(at('plunge'))).toFixed(3));
        opening.style.setProperty('--veil', (1 - at('veil')).toFixed(4));
        revealed.forEach((step) => {
            opening.style.setProperty(`--r-${step}`, easeOut(at(step)).toFixed(4));
        });
        root.style.setProperty('--opening-chrome', chrome.toFixed(4));
        opening.classList.toggle('is-started', p > 0.01);
        opening.classList.toggle('is-done', p >= 1);
        root.classList.toggle('opening-chrome-hidden', chrome < 0.05);
    };

    const schedule = () => {
        if (!frame) {
            frame = requestAnimationFrame(render);
        }
    };

    const endOfScene = () => window.scrollY + opening.getBoundingClientRect().top
        - (parseFloat(getComputedStyle(stage).top) || 0)
        + opening.offsetHeight - stage.offsetHeight;

    // Clavier : un lien de l'accueil qui reçoit le focus sous l'œil fait sauter à la fin de la scène, pour être visible.
    // Saut à l'image suivante : le navigateur fait d'abord défiler vers l'élément focalisé, ce qui annulerait le saut.
    stage.addEventListener('focusin', () => {
        requestAnimationFrame(() => {
            if (progress() < 1) {
                window.scrollTo({ top: endOfScene(), behavior: 'instant' });
                shown = 1;
                schedule();
            }
        });
    });

    const enable = () => {
        opening.classList.add('is-live');
        root.classList.add('has-opening');
        root.classList.remove('opening-pending');
        // Arrivée au milieu de la scène (rechargement) : pas de rattrapage depuis le début.
        shown = progress();
        render();
        window.addEventListener('scroll', schedule, { passive: true });
        window.addEventListener('resize', schedule);
    };

    const disable = () => {
        window.removeEventListener('scroll', schedule);
        window.removeEventListener('resize', schedule);
        opening.classList.remove('is-live', 'is-started', 'is-done');
        root.classList.remove('has-opening', 'opening-chrome-hidden', 'opening-pending');
        opening.removeAttribute('style');
        root.style.removeProperty('--opening-chrome');
    };

    calm.addEventListener('change', () => (calm.matches ? disable() : enable()));

    if (!calm.matches) {
        enable();
    }
});
