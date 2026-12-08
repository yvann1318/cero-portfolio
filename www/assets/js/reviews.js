document.addEventListener('DOMContentLoaded', () => {
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)');

    document.querySelectorAll('[data-carousel]').forEach((carousel) => {
        const track = carousel.querySelector('[data-carousel-track]');
        const controls = carousel.querySelector('[data-carousel-controls]');
        const prev = carousel.querySelector('[data-carousel-prev]');
        const next = carousel.querySelector('[data-carousel-next]');

        if (!track || !controls || !prev || !next) {
            return;
        }

        const items = () => Array.from(track.children);

        // Une « page » = autant de cartes qu'il en tient en entier. On vise directement la carte d'arrivée
        // plutôt qu'une distance : le résultat ne dépend ni de l'aimantation ni d'un défilement encore en cours.
        const step = (direction) => {
            const cards = items();
            if (cards.length < 2) {
                return;
            }
            const origin = cards[0].offsetLeft;
            const cardStep = cards[1].offsetLeft - origin;
            // La dernière carte visible n'a pas d'espacement après elle ; +2 px absorbe les arrondis de largeur.
            const gap = cardStep - cards[0].offsetWidth;
            const perPage = Math.max(1, Math.floor((track.clientWidth + gap + 2) / cardStep));
            const current = Math.round(track.scrollLeft / cardStep);
            const target = Math.min(cards.length - 1, Math.max(0, current + direction * perPage));
            track.scrollTo({ left: cards[target].offsetLeft - origin, behavior: calm.matches ? 'auto' : 'smooth' });
        };

        // Flèches masquées si tout tient à l'écran, grisées en bout de course.
        const update = () => {
            const max = track.scrollWidth - track.clientWidth;
            controls.hidden = max <= 1;
            prev.setAttribute('aria-disabled', String(track.scrollLeft <= 1));
            next.setAttribute('aria-disabled', String(track.scrollLeft >= max - 1));
        };

        prev.addEventListener('click', () => step(-1));
        next.addEventListener('click', () => step(1));

        // Simples lectures de positions : assez légères pour être faites à chaque défilement.
        track.addEventListener('scroll', update, { passive: true });

        if ('ResizeObserver' in window) {
            new ResizeObserver(update).observe(track);
        }

        carousel.classList.add('is-enhanced');
        update();
    });
});
