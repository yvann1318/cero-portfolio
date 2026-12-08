// Spectres du fond (descent.css) : chaque colonne défile à une fraction de la vitesse de la page (data-backdrop-speed),
// du haut au bas du site, donc toute la série défile en descendant. Les quatre calques d'une colonne sont décalés d'un
// quart de motif (data-backdrop-start décale toute la colonne). Mouvement réduit : immobiles.
// La colonne est déplacée d'un bloc (transform, sans redessin) : par animation-timeline quand le navigateur la gère
// (descent.css), sinon ici, à chaque image de défilement.
document.addEventListener('DOMContentLoaded', () => {
    const columns = Array.from(document.querySelectorAll('[data-backdrop-speed]'));
    if (columns.length === 0 || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    // Hauteur d'un motif = largeur de la colonne × rapport du fichier (358 × 2576, backdrop-ink.php).
    const TILE_RATIO = 2576 / 358;
    const LAYERS = [0, 0.25, 0.5, 0.75];
    const timeline = window.CSS && CSS.supports('animation-timeline: scroll()');
    let frame = 0;

    // Trajet = défilement maximal × vitesse : la timeline CSS va de 0 à ce trajet sur toute la hauteur de la page.
    const layout = () => {
        const scrollMax = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
        columns.forEach((column) => {
            const tile = column.offsetWidth * TILE_RATIO;
            const start = Number(column.dataset.backdropStart);
            column.style.setProperty('--travel', `${(scrollMax * Number(column.dataset.backdropSpeed)).toFixed(1)}px`);
            column.style.backgroundPositionY = LAYERS.map((layer) => `${((start + layer) * tile).toFixed(1)}px`).join(', ');
        });
    };

    const render = () => {
        frame = 0;
        columns.forEach((column) => {
            column.style.transform = `translate3d(0, ${(-window.scrollY * Number(column.dataset.backdropSpeed)).toFixed(1)}px, 0)`;
        });
    };

    const schedule = () => {
        if (!frame) {
            frame = requestAnimationFrame(render);
        }
    };

    layout();
    // La page grandit (« Voir plus », images chargées) : le trajet suit.
    new ResizeObserver(layout).observe(document.body);
    window.addEventListener('resize', layout);

    if (!timeline) {
        window.addEventListener('scroll', schedule, { passive: true });
        render();
    }
});
